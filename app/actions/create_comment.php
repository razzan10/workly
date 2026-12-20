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

$taskId = filter_var($_POST['task_id'] ?? null, FILTER_VALIDATE_INT);
$comment = is_string($_POST['comment'] ?? null) ? trim($_POST['comment']) : '';

if (!$taskId || $taskId < 1) {
    setFlash('error', 'Invalid task ID.');
    redirect('/workly/public/projects.php');
}

// Ambil task
$stmt = $pdo->prepare("
    SELECT id, project_id, title
    FROM tasks
    WHERE id = :id
");

$stmt->execute(['id' => $taskId]);
$task = $stmt->fetch();

if (!$task) {
    setFlash('error', 'Task not found.');
    redirect('/workly/public/projects.php');
}

$projectId = $task['project_id'];

// Pastikan user anggota project
requireProjectAccess($projectId);

if ($comment === '' || mb_strlen($comment) > 2000) {
    setFlash('error', 'Comment must be between 1 and 2000 characters.');
    redirect("/workly/public/task_detail.php?id={$taskId}");
}

$user = currentUser();

try {

    $pdo->beginTransaction();

    // Simpan komentar
    $stmt = $pdo->prepare("
        INSERT INTO task_comments (
            task_id,
            user_id,
            comment
        )
        VALUES (
            :task_id,
            :user_id,
            :comment
        )
    ");

    $stmt->execute([
        'task_id' => $taskId,
        'user_id' => $user['id'],
        'comment' => $comment
    ]);

    // Simpan activity log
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
        'action' => 'comment_created',
        'description' => "Commented on task: {$task['title']}"
    ]);

    $pdo->commit();

    setFlash('success', 'Comment added successfully.');

    redirect("/workly/public/task_detail.php?id={$taskId}");
} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    setFlash('error', 'Failed to add comment.');
    redirect("/workly/public/task_detail.php?id={$taskId}");
}
