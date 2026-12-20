<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/workly/public/projects.php');
}

startSession();
requireLogin();

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Invalid security token.');
    redirect('/workly/public/projects.php');
}

$user = currentUser();

$projectId = filter_var(
    $_POST['project_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$projectId || $projectId < 1) {
    setFlash('error', 'Invalid project.');
    redirect('/workly/public/projects.php');
}

try {

    // Verify ownership and get project name
    $check = $pdo->prepare("
        SELECT name
        FROM projects
        WHERE id = :id AND user_id = :user_id
        LIMIT 1
    ");

    $check->execute([
        'id' => $projectId,
        'user_id' => $user['id']
    ]);

    $project = $check->fetch();

    if (!$project) {
        setFlash('error', 'Project not found or access denied.');
        redirect('/workly/public/projects.php');
    }

    $pdo->beginTransaction();

    // Save activity before deleting the project
    $activity = $pdo->prepare("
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

    $activity->execute([
        'user_id' => $user['id'],
        'project_id' => $projectId,
        'action' => 'project_deleted',
        'description' => 'deleted project: ' . $project['name']
    ]);

    // Delete project
    $delete = $pdo->prepare("
        DELETE FROM projects
        WHERE id = :id AND user_id = :user_id
    ");

    $delete->execute([
        'id' => $projectId,
        'user_id' => $user['id']
    ]);

    $pdo->commit();

    setFlash('success', 'Project deleted successfully.');

    redirect('/workly/public/projects.php');
} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    setFlash('error', 'Failed to delete project.');

    redirect('/workly/public/projects.php');
}
