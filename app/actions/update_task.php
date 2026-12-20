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
    SELECT *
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

// Pastikan user punya akses ke project
$access = requireProjectAccess($projectId);

$title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
$description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
$status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
$priority = is_string($_POST['priority'] ?? null) ? $_POST['priority'] : '';

$assignedTo = is_string($_POST['assigned_to'] ?? null) ? trim($_POST['assigned_to']) : (isset($_POST['assigned_to']) && $_POST['assigned_to'] !== '' ? false : '');
$dueDate = is_string($_POST['due_date'] ?? null) ? trim($_POST['due_date']) : '';

$allowedStatuses = ['todo', 'in_progress', 'done'];
$allowedPriorities = ['low', 'medium', 'high'];

if ($title === '' || mb_strlen($title) > 150) {
    setFlash('error', 'Task title must be between 1 and 150 characters.');
    redirect("/workly/public/edit_task.php?id={$taskId}");
}

if (!in_array($status, $allowedStatuses, true)) {
    setFlash('error', 'Invalid task status.');
    redirect("/workly/public/edit_task.php?id={$taskId}");
}

if (!in_array($priority, $allowedPriorities, true)) {
    setFlash('error', 'Invalid task priority.');
    redirect("/workly/public/edit_task.php?id={$taskId}");
}

// Validasi tanggal
if ($dueDate !== '') {
    $date = DateTime::createFromFormat('!Y-m-d', $dueDate);

    if (!$date || $date->format('Y-m-d') !== $dueDate) {
        setFlash('error', 'Invalid due date.');
        redirect("/workly/public/edit_task.php?id={$taskId}");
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
        redirect("/workly/public/edit_task.php?id={$taskId}");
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
        AND user_id = :member_id

        LIMIT 1
    ");

    $stmt->execute([
        'project_id' => $projectId,
        'owner_id' => $assignedTo,
        'member_project_id' => $projectId,
        'member_id' => $assignedTo
    ]);

    if (!$stmt->fetch()) {
        setFlash('error', 'Assignee is not a project member.');
        redirect("/workly/public/edit_task.php?id={$taskId}");
    }
}

$user = currentUser();

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        UPDATE tasks
        SET
            assigned_to = :assigned_to,
            title = :title,
            description = :description,
            status = :status,
            priority = :priority,
            due_date = :due_date
        WHERE id = :id
        AND project_id = :project_id
    ");

    $stmt->execute([
        'assigned_to' => $assignedTo,
        'title' => $title,
        'description' => $description !== '' ? $description : null,
        'status' => $status,
        'priority' => $priority,
        'due_date' => $dueDate,
        'id' => $taskId,
        'project_id' => $projectId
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
        'action' => 'task_updated',
        'description' => "Updated task: {$title}"
    ]);

    $pdo->commit();

    setFlash('success', 'Task updated successfully.');

    redirect("/workly/public/tasks.php?project_id={$projectId}");
} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    setFlash('error', 'Failed to update task.');
    redirect("/workly/public/edit_task.php?id={$taskId}");
}
