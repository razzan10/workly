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

// Hanya owner/admin
requireProjectAdmin($projectId);

$user = currentUser();

try {

    $pdo->beginTransaction();

    // Catat aktivitas sebelum task dihapus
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
        'action' => 'task_deleted',
        'description' => "Deleted task: {$task['title']}"
    ]);

    $stmt = $pdo->prepare("
        DELETE FROM tasks
        WHERE id = :id
        AND project_id = :project_id
    ");

    $stmt->execute([
        'id' => $taskId,
        'project_id' => $projectId
    ]);

    $pdo->commit();

    setFlash('success', 'Task deleted successfully.');

    redirect("/workly/public/tasks.php?project_id={$projectId}");
} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    setFlash('error', 'Failed to delete task.');
    redirect("/workly/public/tasks.php?project_id={$projectId}");
}
