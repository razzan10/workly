<?php

require_once __DIR__ . '/../app/helpers/project_auth.php';

startSession();
requireLogin();

$user = currentUser();

$projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$projectId || $projectId < 1) {
    redirect('/workly/public/projects.php');
}

// Pastikan user memiliki akses ke project
$access = requireProjectAccess($projectId);

// Ambil informasi project
$stmt = $pdo->prepare("
    SELECT
        p.*,
        owner.name AS owner_name,
        (
            SELECT COUNT(*)
            FROM tasks t
            WHERE t.project_id = p.id
        ) AS total_tasks,
        (
            SELECT COUNT(*)
            FROM tasks t
            WHERE t.project_id = p.id
            AND t.status = 'done'
        ) AS completed_tasks
    FROM projects p
    INNER JOIN users owner ON owner.id = p.user_id
    WHERE p.id = :id
");

$stmt->execute(['id' => $projectId]);

$project = $stmt->fetch();

if (!$project) {
    redirect('/workly/public/projects.php');
}

// Hitung progress
$totalTasks = (int) $project['total_tasks'];
$completedTasks = (int) $project['completed_tasks'];

$progress = $totalTasks > 0
    ? round(($completedTasks / $totalTasks) * 100)
    : 0;

// Ambil daftar anggota project
$stmt = $pdo->prepare("
    SELECT
        pm.id AS membership_id,
        pm.user_id,
        pm.role,
        pm.joined_at,
        u.name,
        u.email
    FROM project_members pm
    INNER JOIN users u ON u.id = pm.user_id
    WHERE pm.project_id = :project_id
    ORDER BY pm.joined_at ASC
");

$stmt->execute(['project_id' => $projectId]);

$members = $stmt->fetchAll();

// Role user saat ini
$userRole = $access['user_role'];

$isOwner = $userRole === 'owner';

$canManageMembers = in_array(
    $userRole,
    ['owner', 'admin'],
    true
);

// Ambil task terbaru
$stmt = $pdo->prepare("
    SELECT
        t.*,
        u.name AS assignee_name,
        CASE
            WHEN t.due_date < CURDATE()
                AND t.status != 'done'
            THEN 1
            ELSE 0
        END AS is_overdue
    FROM tasks t
    LEFT JOIN users u ON u.id = t.assigned_to
    WHERE t.project_id = :project_id
    ORDER BY t.created_at DESC, t.id DESC
    LIMIT 5
");

$stmt->execute(['project_id' => $projectId]);

$recentTasks = $stmt->fetchAll();

// Ambil jumlah task berdasarkan status
$stmt = $pdo->prepare("
    SELECT
        status,
        COUNT(*) AS total
    FROM tasks
    WHERE project_id = :project_id
    GROUP BY status
");

$stmt->execute(['project_id' => $projectId]);

$statusCounts = [
    'todo' => 0,
    'in_progress' => 0,
    'done' => 0
];

foreach ($stmt->fetchAll() as $row) {
    $statusCounts[$row['status']] = (int) $row['total'];
}

// Flash messages
$success = getFlash('success');
$error = getFlash('error');

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        <?= e($project['name']) ?> - Workly
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.css"
        rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

    <div class="app-layout">

        <?php include __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">

            <?php include __DIR__ . '/partials/navbar.php'; ?>

            <div class="container-fluid py-4">

                <!-- Flash Messages -->

                <?php if ($success): ?>

                    <div class="alert alert-success alert-dismissible fade show">

                        <?= e($success) ?>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"></button>

                    </div>

                <?php endif; ?>

                <?php if ($error): ?>

                    <div class="alert alert-danger alert-dismissible fade show">

                        <?= e($error) ?>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"></button>

                    </div>

                <?php endif; ?>


                <!-- Page Heading -->

                <div class="mb-4">

                    <a href="projects.php"
                        class="text-decoration-none small">

                        <i class="bi bi-arrow-left"></i>
                        Back to Projects

                    </a>

                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mt-3">

                        <div>

                            <div class="d-flex align-items-center gap-2 flex-wrap">

                                <h3 class="mb-0">
                                    <?= e($project['name']) ?>
                                </h3>

                                <?php if ($isOwner): ?>

                                    <span class="badge text-bg-primary">
                                        Owner
                                    </span>

                                <?php elseif ($userRole === 'admin'): ?>

                                    <span class="badge text-bg-info">
                                        Admin
                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-secondary">
                                        Member
                                    </span>

                                <?php endif; ?>

                            </div>

                            <p class="text-muted mt-2 mb-0">

                                <?= e(($project['description'] ?? '') !== '' ? $project['description'] : 'No project description.') ?>

                            </p>

                        </div>

                        <div class="d-flex gap-2 flex-wrap">

                            <a
                                href="tasks.php?project_id=<?= $projectId ?>"
                                class="btn btn-primary-custom">

                                <i class="bi bi-list-task"></i>
                                Manage Tasks

                            </a>

                            <a
                                href="activities.php?project_id=<?= $projectId ?>"
                                class="btn btn-outline-secondary">

                                <i class="bi bi-clock-history"></i>
                                Activity Timeline

                            </a>

                            <?php if ($canManageMembers): ?>

                                <a
                                    href="add_member.php?id=<?= $projectId ?>"
                                    class="btn btn-outline-primary">

                                    <i class="bi bi-person-plus"></i>
                                    Add Member

                                </a>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <!-- Project Statistics -->

                <div class="row g-3 mb-4">

                    <div class="col-md-4">

                        <div class="content-card h-100">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>

                                    <small class="text-muted">
                                        Total Tasks
                                    </small>

                                    <h3 class="mt-2 mb-0">
                                        <?= $totalTasks ?>
                                    </h3>

                                </div>

                                <div class="stat-icon icon-purple">
                                    <i class="bi bi-list-task"></i>
                                </div>

                            </div>

                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="content-card h-100">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>

                                    <small class="text-muted">
                                        Completed Tasks
                                    </small>

                                    <h3 class="mt-2 mb-0">
                                        <?= $completedTasks ?>
                                    </h3>

                                </div>

                                <div class="stat-icon icon-purple">
                                    <i class="bi bi-check-circle"></i>
                                </div>

                            </div>

                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="content-card h-100">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>

                                    <small class="text-muted">
                                        Team Members
                                    </small>

                                    <h3 class="mt-2 mb-0">
                                        <?= count($members) + 1 ?>
                                    </h3>

                                </div>

                                <div class="stat-icon icon-purple">
                                    <i class="bi bi-people"></i>
                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                <div class="row g-4">

                    <!-- Left Column -->

                    <div class="col-lg-7">


                        <!-- Project Overview -->

                        <div class="content-card mb-4">

                            <div class="d-flex justify-content-between align-items-center mb-3">

                                <h5 class="mb-0">
                                    Project Overview
                                </h5>

                                <span class="fw-semibold">
                                    <?= $progress ?>%
                                </span>

                            </div>

                            <div class="progress"
                                style="height: 10px;">

                                <div
                                    class="progress-bar"
                                    role="progressbar"
                                    style="width: <?= $progress ?>%;"
                                    aria-valuenow="<?= $progress ?>"
                                    aria-valuemin="0"
                                    aria-valuemax="100"></div>

                            </div>

                            <div class="d-flex justify-content-between mt-3">

                                <small class="text-muted">
                                    <?= $completedTasks ?> completed
                                </small>

                                <small class="text-muted">
                                    <?= $totalTasks ?> total tasks
                                </small>

                            </div>

                            <hr>

                            <div class="row g-3">

                                <div class="col-md-6">

                                    <small class="text-muted">
                                        Project Owner
                                    </small>

                                    <div class="fw-semibold mt-1">

                                        <i class="bi bi-person-circle"></i>

                                        <?= e($project['owner_name']) ?>

                                    </div>

                                </div>

                                <div class="col-md-6">

                                    <small class="text-muted">
                                        Project Status
                                    </small>

                                    <div class="mt-1">

                                        <?php
                                        $projectStatusClasses = [
                                            'active' => 'success',
                                            'completed' => 'primary',
                                            'archived' => 'secondary'
                                        ];
                                        ?>

                                        <span class="badge text-bg-<?= $projectStatusClasses[$project['status']] ?? 'secondary' ?>">
                                            <?= e(ucfirst($project['status'])) ?>
                                        </span>

                                    </div>

                                </div>

                                <div class="col-md-6">

                                    <small class="text-muted">
                                        Deadline
                                    </small>

                                    <div class="fw-semibold mt-1">

                                        <i class="bi bi-calendar-event"></i>

                                        <?= e($project['deadline'] ?: 'No deadline') ?>

                                    </div>

                                </div>

                                <div class="col-md-6">

                                    <small class="text-muted">
                                        Created At
                                    </small>

                                    <div class="fw-semibold mt-1">

                                        <i class="bi bi-clock"></i>

                                        <?= e($project['created_at']) ?>

                                    </div>

                                </div>

                            </div>

                            <?php if (in_array($userRole, ['owner', 'admin'], true)): ?>

                                <hr>

                                <a
                                    href="edit_project.php?id=<?= $projectId ?>"
                                    class="btn btn-outline-primary">

                                    <i class="bi bi-pencil"></i>
                                    Edit Project

                                </a>

                            <?php endif; ?>

                        </div>


                        <!-- Recent Tasks -->

                        <div class="content-card">

                            <div class="d-flex justify-content-between align-items-center mb-4">

                                <h5 class="mb-0">
                                    Recent Tasks
                                </h5>

                                <a
                                    href="tasks.php?project_id=<?= $projectId ?>"
                                    class="text-decoration-none small">
                                    View All
                                    <i class="bi bi-arrow-right"></i>
                                </a>

                            </div>

                            <?php if (empty($recentTasks)): ?>

                                <div class="text-center py-4">

                                    <i class="bi bi-clipboard-x fs-1 text-muted"></i>

                                    <h6 class="mt-3">
                                        No tasks yet
                                    </h6>

                                    <p class="text-muted mb-3">
                                        Start organizing your project.
                                    </p>

                                    <a
                                        href="create_task.php?project_id=<?= $projectId ?>"
                                        class="btn btn-primary-custom">
                                        Create First Task
                                    </a>

                                </div>

                            <?php else: ?>

                                <div class="d-flex flex-column gap-3">

                                    <?php foreach ($recentTasks as $task): ?>

                                        <div class="d-flex justify-content-between align-items-center gap-3 border-bottom pb-3">

                                            <div class="flex-grow-1">

                                                <a
                                                    href="task_detail.php?id=<?= (int) $task['id'] ?>"
                                                    class="fw-semibold text-decoration-none">
                                                    <?= e($task['title']) ?>
                                                </a>

                                                <div class="small text-muted mt-1">

                                                    <i class="bi bi-person"></i>

                                                    <?= e($task['assignee_name'] ?? 'Unassigned') ?>

                                                    <?php if ($task['due_date']): ?>

                                                        <span class="mx-1">·</span>

                                                        <i class="bi bi-calendar"></i>

                                                        <?= e($task['due_date']) ?>

                                                    <?php endif; ?>

                                                </div>

                                            </div>

                                            <div class="text-end">

                                                <?php
                                                $taskStatusClasses = [
                                                    'todo' => 'secondary',
                                                    'in_progress' => 'primary',
                                                    'done' => 'success'
                                                ];
                                                ?>

                                                <span class="badge text-bg-<?= $taskStatusClasses[$task['status']] ?? 'secondary' ?>">
                                                    <?= e(ucwords(str_replace('_', ' ', $task['status']))) ?>
                                                </span>

                                                <?php if ($task['is_overdue']): ?>

                                                    <div class="mt-1">
                                                        <span class="badge text-bg-danger">
                                                            Overdue
                                                        </span>
                                                    </div>

                                                <?php endif; ?>

                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>


                    <!-- Right Column -->

                    <div class="col-lg-5">


                        <!-- Task Status Summary -->

                        <div class="content-card mb-4">

                            <h5 class="mb-4">
                                Task Status
                            </h5>

                            <div class="d-flex justify-content-between mb-3">

                                <span>
                                    <i class="bi bi-circle text-secondary"></i>
                                    To Do
                                </span>

                                <strong>
                                    <?= $statusCounts['todo'] ?>
                                </strong>

                            </div>

                            <div class="d-flex justify-content-between mb-3">

                                <span>
                                    <i class="bi bi-circle-half text-primary"></i>
                                    In Progress
                                </span>

                                <strong>
                                    <?= $statusCounts['in_progress'] ?>
                                </strong>

                            </div>

                            <div class="d-flex justify-content-between">

                                <span>
                                    <i class="bi bi-check-circle text-success"></i>
                                    Done
                                </span>

                                <strong>
                                    <?= $statusCounts['done'] ?>
                                </strong>

                            </div>

                        </div>


                        <!-- Team Members -->

                        <div class="content-card">

                            <div class="d-flex justify-content-between align-items-center mb-4">

                                <h5 class="mb-0">
                                    Team Members
                                </h5>

                                <?php if ($canManageMembers): ?>

                                    <a
                                        href="add_member.php?id=<?= $projectId ?>"
                                        class="btn btn-sm btn-outline-primary">

                                        <i class="bi bi-plus-lg"></i>

                                    </a>

                                <?php endif; ?>

                            </div>


                            <!-- Owner -->

                            <div class="d-flex align-items-center gap-3 mb-3">

                                <div class="user-avatar">
                                    <?= e(mb_strtoupper(mb_substr($project['owner_name'], 0, 1))) ?>
                                </div>

                                <div class="flex-grow-1">

                                    <div class="fw-semibold">
                                        <?= e($project['owner_name']) ?>
                                    </div>

                                    <small class="text-muted">
                                        Project Owner
                                    </small>

                                </div>

                                <span class="badge text-bg-primary">
                                    Owner
                                </span>

                            </div>


                            <hr>


                            <!-- Members -->

                            <?php if (empty($members)): ?>

                                <div class="text-center py-3">

                                    <i class="bi bi-people fs-2 text-muted"></i>

                                    <p class="text-muted mt-2 mb-0">
                                        No additional members yet.
                                    </p>

                                </div>

                            <?php else: ?>

                                <div class="d-flex flex-column gap-3">

                                    <?php foreach ($members as $member): ?>

                                        <div class="d-flex align-items-center gap-3">

                                            <div class="user-avatar">

                                                <?= e(mb_strtoupper(mb_substr($member['name'], 0, 1))) ?>

                                            </div>

                                            <div class="flex-grow-1">

                                                <div class="fw-semibold">
                                                    <?= e($member['name']) ?>
                                                </div>

                                                <small class="text-muted">
                                                    <?= e($member['email']) ?>
                                                </small>

                                            </div>


                                            <!-- Member Role -->

                                            <?php if ($isOwner): ?>

                                                <form
                                                    action="../app/actions/update_member_role.php"
                                                    method="POST">

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= e(csrfToken()) ?>">

                                                    <input
                                                        type="hidden"
                                                        name="project_id"
                                                        value="<?= $projectId ?>">

                                                    <input
                                                        type="hidden"
                                                        name="user_id"
                                                        value="<?= (int) $member['user_id'] ?>">

                                                    <select
                                                        name="role"
                                                        class="form-select form-select-sm"
                                                        onchange="this.form.submit()">

                                                        <option
                                                            value="member"
                                                            <?= $member['role'] === 'member' ? 'selected' : '' ?>>
                                                            Member
                                                        </option>

                                                        <option
                                                            value="admin"
                                                            <?= $member['role'] === 'admin' ? 'selected' : '' ?>>
                                                            Admin
                                                        </option>

                                                    </select>

                                                </form>

                                            <?php else: ?>

                                                <span class="badge text-bg-<?= $member['role'] === 'admin' ? 'info' : 'secondary' ?>">
                                                    <?= e(ucfirst($member['role'])) ?>
                                                </span>

                                            <?php endif; ?>


                                            <!-- Remove Member -->

                                            <?php if (
                                                (int) $member['user_id'] !== (int) $user['id'] &&
                                                ($isOwner || ($userRole === 'admin' && $member['role'] === 'member'))
                                            ): ?>

                                                <form
                                                    action="../app/actions/remove_member.php"
                                                    method="POST"
                                                    onsubmit="return confirm('Remove this member from the project?')">

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= e(csrfToken()) ?>">

                                                    <input
                                                        type="hidden"
                                                        name="project_id"
                                                        value="<?= $projectId ?>">

                                                    <input
                                                        type="hidden"
                                                        name="user_id"
                                                        value="<?= (int) $member['user_id'] ?>">

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-outline-danger">

                                                        <i class="bi bi-person-x"></i>

                                                    </button>

                                                </form>

                                            <?php endif; ?>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </div>

        </main>

    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>

</body>

</html>