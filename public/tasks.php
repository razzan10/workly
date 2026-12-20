<?php

require_once __DIR__ . '/../app/helpers/project_auth.php';

startSession();
requireLogin();

$user = currentUser();
$userId = $user['id'];

$hasProjectParam = isset($_GET['project_id']) && $_GET['project_id'] !== '';
$projectId = null;
$project = null;
$projectAccess = null;

if ($hasProjectParam) {
    $projectId = filter_input(INPUT_GET, 'project_id', FILTER_VALIDATE_INT);

    if (!$projectId || $projectId < 1) {
        setFlash('error', 'Invalid project.');
        redirect('/workly/public/projects.php');
    }

    $projectAccess = requireProjectAccess($projectId);

    // Ambil informasi project
    $stmt = $pdo->prepare("
        SELECT *
        FROM projects
        WHERE id = :id
    ");

    $stmt->execute(['id' => $projectId]);
    $project = $stmt->fetch();

    if (!$project) {
        redirect('/workly/public/projects.php');
    }
}

// Filter
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$priority = is_string($_GET['priority'] ?? null) ? $_GET['priority'] : '';

$allowedStatuses = ['todo', 'in_progress', 'done'];
$allowedPriorities = ['low', 'medium', 'high'];

$conditions = [];
$params = [];

if ($projectId) {
    $conditions[] = 't.project_id = :project_id';
    $params['project_id'] = $projectId;
} else {
    $conditions[] = '(p.user_id = :owner_id OR pm.user_id = :member_filter)';
    $params['member_id'] = $userId;
    $params['owner_id'] = $userId;
    $params['member_filter'] = $userId;
}

if ($search !== '') {
    $conditions[] = "t.title LIKE :search ESCAPE '\\\\'";
    $params['search'] = '%' . addcslashes($search, '\\%_') . '%';
}

if (in_array($status, $allowedStatuses, true)) {
    $conditions[] = 't.status = :status';
    $params['status'] = $status;
}

if (in_array($priority, $allowedPriorities, true)) {
    $conditions[] = 't.priority = :priority';
    $params['priority'] = $priority;
}

$whereClause = implode(' AND ', $conditions);

// Ambil task
if ($projectId) {
    $sql = "
        SELECT
            t.*,
            u.name AS assignee_name,
            p.name AS project_name,
            :user_role AS user_role,
            CASE
                WHEN t.due_date < CURDATE()
                    AND t.status != 'done'
                THEN 1
                ELSE 0
            END AS is_overdue
        FROM tasks t
        INNER JOIN projects p ON p.id = t.project_id
        LEFT JOIN users u ON u.id = t.assigned_to
        WHERE {$whereClause}
        ORDER BY
            CASE
                WHEN t.status = 'done' THEN 2
                WHEN t.due_date < CURDATE() THEN 0
                ELSE 1
            END,
            t.due_date IS NULL ASC,
            t.due_date ASC,
            t.created_at DESC
    ";
    $params['user_role'] = $projectAccess['user_role'];
} else {
    $sql = "
        SELECT DISTINCT
            t.*,
            u.name AS assignee_name,
            p.name AS project_name,
            CASE
                WHEN p.user_id = :owner_check THEN 'owner'
                ELSE pm.role
            END AS user_role,
            CASE
                WHEN t.due_date < CURDATE()
                    AND t.status != 'done'
                THEN 1
                ELSE 0
            END AS is_overdue
        FROM tasks t
        INNER JOIN projects p ON p.id = t.project_id
        LEFT JOIN project_members pm
            ON pm.project_id = p.id
            AND pm.user_id = :member_id
        LEFT JOIN users u ON u.id = t.assigned_to
        WHERE {$whereClause}
        ORDER BY
            CASE
                WHEN t.status = 'done' THEN 2
                WHEN t.due_date < CURDATE() THEN 0
                ELSE 1
            END,
            t.due_date IS NULL ASC,
            t.due_date ASC,
            t.created_at DESC
    ";
    $params['owner_check'] = $userId;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$tasks = $stmt->fetchAll();

$success = getFlash('success');
$error = getFlash('error');

function statusLabel($status)
{
    return match ($status) {
        'todo' => 'To Do',
        'in_progress' => 'In Progress',
        'done' => 'Done',
        default => 'Unknown'
    };
}

function priorityLabel($priority)
{
    return ucfirst($priority);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasks - Workly</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.css" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <div class="app-layout">

        <?php include __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">

            <?php include __DIR__ . '/partials/navbar.php'; ?>

            <div class="container-fluid py-4">

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= e($success) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= e($error) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-3">

                    <div>
                        <?php if ($project): ?>
                            <a href="project_detail.php?id=<?= (int) $projectId ?>"
                                class="text-decoration-none small">
                                <i class="bi bi-arrow-left"></i> Back to Project
                            </a>

                            <h3 class="mt-2 mb-1">Tasks</h3>

                            <p class="text-muted mb-0">
                                Manage tasks for <?= e($project['name']) ?>
                            </p>
                        <?php else: ?>
                            <h3 class="mb-1">My Tasks</h3>

                            <p class="text-muted mb-0">
                                All tasks across your projects
                            </p>
                        <?php endif; ?>
                    </div>

                    <?php if ($project): ?>
                        <a href="create_task.php?project_id=<?= (int) $projectId ?>"
                            class="btn btn-primary-custom">
                            <i class="bi bi-plus-lg"></i>
                            Create Task
                        </a>
                    <?php endif; ?>

                </div>

                <div class="content-card mt-4">

                    <form method="GET" class="row g-3 mb-4">

                        <?php if ($project): ?>
                            <input type="hidden"
                                name="project_id"
                                value="<?= (int) $projectId ?>">
                        <?php endif; ?>

                        <div class="col-md-4">
                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Search task..."
                                value="<?= e($search) ?>">
                        </div>

                        <div class="col-md-3">
                            <select name="status" class="form-select">
                                <option value="">All Status</option>
                                <option value="todo" <?= $status === 'todo' ? 'selected' : '' ?>>
                                    To Do
                                </option>
                                <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>>
                                    In Progress
                                </option>
                                <option value="done" <?= $status === 'done' ? 'selected' : '' ?>>
                                    Done
                                </option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <select name="priority" class="form-select">
                                <option value="">All Priority</option>
                                <option value="low" <?= $priority === 'low' ? 'selected' : '' ?>>
                                    Low
                                </option>
                                <option value="medium" <?= $priority === 'medium' ? 'selected' : '' ?>>
                                    Medium
                                </option>
                                <option value="high" <?= $priority === 'high' ? 'selected' : '' ?>>
                                    High
                                </option>
                            </select>
                        </div>

                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary-custom">
                                <i class="bi bi-funnel"></i> Filter
                            </button>
                        </div>

                    </form>

                    <?php if (empty($tasks)): ?>

                        <div class="text-center py-5">
                            <i class="bi bi-clipboard-x fs-1 text-muted"></i>
                            <h5 class="mt-3">No tasks found</h5>
                            <p class="text-muted">
                                Create a task or adjust your filters.
                            </p>
                        </div>

                    <?php else: ?>

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead>
                                    <tr>
                                        <th>Task</th>
                                        <?php if (!$project): ?>
                                            <th>Project</th>
                                        <?php endif; ?>
                                        <th>Assignee</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Due Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($tasks as $task): ?>

                                        <tr>

                                            <td>
                                                <a href="task_detail.php?id=<?= (int) $task['id'] ?>"
                                                    class="fw-semibold text-decoration-none">
                                                    <?= e($task['title']) ?>
                                                </a>

                                                <?php if (!empty($task['description'])): ?>
                                                    <div class="small text-muted">
                                                        <?= e($task['description']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>

                                            <?php if (!$project): ?>
                                                <td>
                                                    <a href="project_detail.php?id=<?= (int) $task['project_id'] ?>"
                                                        class="text-decoration-none small">
                                                        <?= e($task['project_name']) ?>
                                                    </a>
                                                </td>
                                            <?php endif; ?>

                                            <td>
                                                <?= e($task['assignee_name'] ?? 'Unassigned') ?>
                                            </td>

                                            <td>
                                                <?php
                                                $statusClasses = [
                                                    'todo' => 'secondary',
                                                    'in_progress' => 'primary',
                                                    'done' => 'success'
                                                ];
                                                ?>

                                                <span class="badge text-bg-<?= $statusClasses[$task['status']] ?? 'secondary' ?>">
                                                    <?= e(statusLabel($task['status'])) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?php
                                                $priorityClasses = [
                                                    'low' => 'success',
                                                    'medium' => 'warning',
                                                    'high' => 'danger'
                                                ];
                                                ?>

                                                <span class="badge text-bg-<?= $priorityClasses[$task['priority']] ?? 'secondary' ?>">
                                                    <?= e(priorityLabel($task['priority'])) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?php if ($task['due_date']): ?>

                                                    <?= e($task['due_date']) ?>

                                                    <?php if ($task['is_overdue']): ?>
                                                        <div>
                                                            <span class="badge text-bg-danger">
                                                                Overdue
                                                            </span>
                                                        </div>
                                                    <?php endif; ?>

                                                <?php else: ?>
                                                    <span class="text-muted">No deadline</span>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <div class="d-flex gap-2">

                                                    <a href="edit_task.php?id=<?= (int) $task['id'] ?>"
                                                        class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>

                                                    <?php if (in_array($task['user_role'], ['owner', 'admin'], true)): ?>

                                                        <form
                                                            action="../app/actions/delete_task.php"
                                                            method="POST"
                                                            onsubmit="return confirm('Delete this task?')">

                                                            <input type="hidden"
                                                                name="csrf_token"
                                                                value="<?= e(csrfToken()) ?>">

                                                            <input type="hidden"
                                                                name="task_id"
                                                                value="<?= (int) $task['id'] ?>">

                                                            <button type="submit"
                                                                class="btn btn-sm btn-outline-danger">
                                                                <i class="bi bi-trash"></i>
                                                            </button>

                                                        </form>

                                                    <?php endif; ?>

                                                </div>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </main>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>

</body>

</html>