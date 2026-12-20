<?php

require_once __DIR__ . '/../helpers/project_auth.php';

startSession();
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/workly/public/projects.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Invalid security token.');
    redirect('/workly/public/projects.php');
}

$commentId = filter_var(
    $_POST['comment_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$commentId || $commentId < 1) {
    setFlash('error', 'Invalid comment ID.');
    redirect('/workly/public/projects.php');
}

// Ambil komentar beserta informasi task
$stmt = $pdo->prepare("
    SELECT
        c.id,
        c.user_id,
        c.comment,
        t.id AS task_id,
        t.project_id,
        t.title AS task_title
    FROM task_comments c
    INNER JOIN tasks t ON t.id = c.task_id
    WHERE c.id = :id
");

$stmt->execute(['id' => $commentId]);
$comment = $stmt->fetch();

if (!$comment) {
    setFlash('error', 'Comment not found.');
    redirect('/workly/public/projects.php');
}

$projectId = $comment['project_id'];
$taskId = $comment['task_id'];

requireProjectAccess($projectId);

$user = currentUser();

// Hanya pemilik komentar
if ((int) $comment['user_id'] !== (int) $user['id']) {
    setFlash('error', 'You can only delete your own comments.');
    redirect("/workly/public/task_detail.php?id={$taskId}");
}

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        DELETE FROM task_comments
        WHERE id = :id
        AND user_id = :user_id
    ");

    $stmt->execute([
        'id' => $commentId,
        'user_id' => $user['id']
    ]);

    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (
            user_id,
            project_id,
            action,
            description
        )
        VALUES (
            :user_id,
            :project_id,
            :action,
            :description
        )
    ");

    $stmt->execute([
        'user_id' => $user['id'],
        'project_id' => $projectId,
        'action' => 'comment_deleted',
        'description' => "Deleted a comment on task: {$comment['task_title']}"
    ]);

    $pdo->commit();

    setFlash('success', 'Comment deleted successfully.');

    redirect("/workly/public/task_detail.php?id={$taskId}");
} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    setFlash('error', 'Failed to delete comment.');
    redirect("/workly/public/task_detail.php?id={$taskId}");
}
