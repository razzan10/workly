<?php

require_once __DIR__ . '/../helpers/project_auth.php';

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

$name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
$description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
$status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
$deadline = is_string($_POST['deadline'] ?? null) ? trim($_POST['deadline']) : '';

if (!$projectId || $projectId < 1) {
    setFlash('error', 'Invalid project.');
    redirect('/workly/public/projects.php');
}

$access = requireProjectAdmin($projectId);

if (
    $name === '' ||
    mb_strlen($name) > 150 ||
    !in_array($status, ['active', 'completed', 'archived'], true)
) {
    setFlash('error', 'Please provide valid project information.');
    redirect('/workly/public/edit_project.php?id=' . $projectId);
}

if ($deadline !== '') {
    $date = DateTime::createFromFormat('!Y-m-d', $deadline);

    if (!$date || $date->format('Y-m-d') !== $deadline) {
        setFlash('error', 'Invalid project deadline.');
        redirect('/workly/public/edit_project.php?id=' . $projectId);
    }
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        UPDATE projects
        SET
            name = :name,
            description = :description,
            status = :status,
            deadline = :deadline
        WHERE id = :id
    ");

    $stmt->execute([
        'name' => $name,
        'description' => $description !== '' ? $description : null,
        'status' => $status,
        'deadline' => $deadline !== '' ? $deadline : null,
        'id' => $projectId
    ]);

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
        'action' => 'project_updated',
        'description' => 'updated project: ' . $name
    ]);

    $pdo->commit();

    setFlash('success', 'Project updated successfully.');

    redirect('/workly/public/projects.php');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    setFlash('error', 'Failed to update project.');

    redirect('/workly/public/edit_project.php?id=' . $projectId);
}
