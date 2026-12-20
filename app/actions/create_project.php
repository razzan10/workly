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
    redirect('/workly/public/create_project.php');
}

$user = currentUser();

$name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
$description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
$status = is_string($_POST['status'] ?? null) ? $_POST['status'] : 'active';
$deadline = is_string($_POST['deadline'] ?? null) ? trim($_POST['deadline']) : '';

$errors = [];

if ($name === '') {
    $errors[] = 'Project name is required.';
}

if (mb_strlen($name) > 150) {
    $errors[] = 'Project name cannot exceed 150 characters.';
}

if (!in_array($status, ['active', 'completed', 'archived'], true)) {
    $errors[] = 'Invalid project status.';
}

if ($deadline !== '') {
    $date = DateTime::createFromFormat('!Y-m-d', $deadline);

    if (!$date || $date->format('Y-m-d') !== $deadline) {
        $errors[] = 'Invalid project deadline.';
    }
}

if (!empty($errors)) {
    setFlash('error', implode(' ', $errors));
    redirect('/workly/public/create_project.php');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO projects (
            user_id,
            name,
            description,
            status,
            deadline
        )
        VALUES (
            :user_id,
            :name,
            :description,
            :status,
            :deadline
        )
    ");

    $stmt->execute([
        'user_id' => $user['id'],
        'name' => $name,
        'description' => $description !== '' ? $description : null,
        'status' => $status,
        'deadline' => $deadline !== '' ? $deadline : null
    ]);

    $projectId = $pdo->lastInsertId();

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
        'action' => 'project_created',
        'description' => 'created a new project: ' . $name
    ]);

    $pdo->commit();

    setFlash('success', 'Project created successfully.');

    redirect('/workly/public/projects.php');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    setFlash('error', 'Failed to create project.');
    redirect('/workly/public/create_project.php');
}
