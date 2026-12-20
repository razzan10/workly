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

$projectId = filter_var($_POST['project_id'] ?? null, FILTER_VALIDATE_INT);

if (!$projectId || $projectId < 1) {
    setFlash('error', 'Invalid project ID.');
    redirect('/workly/public/projects.php');
}

// Pastikan user merupakan anggota project
$access = requireProjectAccess($projectId);

$title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
$description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';

$status = is_string($_POST['status'] ?? null) ? $_POST['status'] : 'todo';
$priority = is_string($_POST['priority'] ?? null) ? $_POST['priority'] : 'medium';

$assignedTo = is_string($_POST['assigned_to'] ?? null) ? trim($_POST['assigned_to']) : (isset($_POST['assigned_to']) && $_POST['assigned_to'] !== '' ? false : '');
$dueDate = is_string($_POST['due_date'] ?? null) ? trim($_POST['due_date']) : '';

$allowedStatuses = ['todo', 'in_progress', 'done'];
$allowedPriorities = ['low', 'medium', 'high'];

if ($title === '' || mb_strlen($title) > 150) {
    setFlash('error', 'Task title must be between 1 and 150 characters.');
    redirect("/workly/public/create_task.php?project_id={$projectId}");
}

if (!in_array($status, $allowedStatuses, true)) {
    setFlash('error', 'Invalid task status.');
    redirect("/workly/public/create_task.php?project_id={$projectId}");
}

if (!in_array($priority, $allowedPriorities, true)) {
    setFlash('error', 'Invalid task priority.');
    redirect("/workly/public/create_task.php?project_id={$projectId}");
}

// Validasi tanggal
if ($dueDate !== '') {
    $date = DateTime::createFromFormat('!Y-m-d', $dueDate);

    if (!$date || $date->format('Y-m-d') !== $dueDate) {
        setFlash('error', 'Invalid due date.');
        redirect("/workly/public/create_task.php?project_id={$projectId}");
    }
} else {
    $dueDate = null;
}

// Validasi assignee
if ($assignedTo === '') {
    $assignedTo = null;
} else {
    $assignedTo = filter_var($assignedTo, FILTER_VALIDATE_INT);

    if (!$assignedTo || $assignedTo < 1) {
        setFlash('error', 'Invalid assignee.');
        redirect("/workly/public/create_task.php?project_id={$projectId}");
    }

    $stmt = $pdo->prepare("
        SELECT user_id AS id
        FROM projects
        WHERE id = :project_id
        AND user_id = :owner_id

        UNION

        SELECT user_id AS id
        FROM project_members
        WHERE project_id = :member_project_id
        AND user_id = :member_user_id

        LIMIT 1
    ");

    $stmt->execute([
        'project_id' => $projectId,
        'owner_id' => $assignedTo,
        'member_project_id' => $projectId,
        'member_user_id' => $assignedTo
    ]);

    if (!$stmt->fetch()) {
        setFlash('error', 'Assignee is not a project member.');
        redirect("/workly/public/create_task.php?project_id={$projectId}");
    }
}

$user = currentUser();

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO tasks (
            project_id,
            assigned_to,
            title,
            description,
            status,
            priority,
            due_date
        )
        VALUES (
            :project_id,
            :assigned_to,
            :title,
            :description,
            :status,
            :priority,
            :due_date
        )
    ");

    $stmt->execute([
        'project_id' => $projectId,
        'assigned_to' => $assignedTo,
        'title' => $title,
        'description' => $description !== '' ? $description : null,
        'status' => $status,
        'priority' => $priority,
        'due_date' => $dueDate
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
        'action' => 'task_created',
        'description' => "Created task: {$title}"
    ]);

    $pdo->commit();

    setFlash('success', 'Task created successfully.');

    redirect("/workly/public/tasks.php?project_id={$projectId}");
} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    setFlash('error', 'Failed to create task.');
    redirect("/workly/public/create_task.php?project_id={$projectId}");
}
