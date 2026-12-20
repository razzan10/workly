<?php

require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/config/database.php';

startSession();
requireLogin();

$user = currentUser();
$userId = $user['id'];

$success = getFlash('success');
$error = getFlash('error');

// Total projects (owned or member)
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT p.id)
    FROM projects p
    LEFT JOIN project_members pm
        ON pm.project_id = p.id
        AND pm.user_id = :member_id
    WHERE p.user_id = :owner_id
    OR pm.user_id = :member_filter
");
$stmt->execute([
    'member_id' => $userId,
    'owner_id' => $userId,
    'member_filter' => $userId
]);
$totalProjects = $stmt->fetchColumn();

// Total tasks (owned or member projects)
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT t.id)
    FROM tasks t
    INNER JOIN projects p ON t.project_id = p.id
    LEFT JOIN project_members pm
        ON pm.project_id = p.id
        AND pm.user_id = :member_id
    WHERE p.user_id = :owner_id
    OR pm.user_id = :member_filter
");
$stmt->execute([
    'member_id' => $userId,
    'owner_id' => $userId,
    'member_filter' => $userId
]);
$totalTasks = $stmt->fetchColumn();

// Tasks in progress
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT t.id)
    FROM tasks t
    INNER JOIN projects p ON t.project_id = p.id
    LEFT JOIN project_members pm
        ON pm.project_id = p.id
        AND pm.user_id = :member_id
    WHERE (p.user_id = :owner_id OR pm.user_id = :member_filter)
    AND t.status = 'in_progress'
");
$stmt->execute([
    'member_id' => $userId,
    'owner_id' => $userId,
    'member_filter' => $userId
]);
$inProgressTasks = $stmt->fetchColumn();

// Completed tasks
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT t.id)
    FROM tasks t
    INNER JOIN projects p ON t.project_id = p.id
    LEFT JOIN project_members pm
        ON pm.project_id = p.id
        AND pm.user_id = :member_id
    WHERE (p.user_id = :owner_id OR pm.user_id = :member_filter)
    AND t.status = 'done'
");
$stmt->execute([
    'member_id' => $userId,
    'owner_id' => $userId,
    'member_filter' => $userId
]);
$completedTasks = $stmt->fetchColumn();

// Recent tasks
$stmt = $pdo->prepare("
    SELECT DISTINCT
        t.id,
        t.title,
        t.status,
        t.created_at,
        p.name AS project_name
    FROM tasks t
    INNER JOIN projects p ON t.project_id = p.id
    LEFT JOIN project_members pm
        ON pm.project_id = p.id
        AND pm.user_id = :member_id
    WHERE p.user_id = :owner_id
    OR pm.user_id = :member_filter
    ORDER BY t.created_at DESC, t.id DESC
    LIMIT 5
");
$stmt->execute([
    'member_id' => $userId,
    'owner_id' => $userId,
    'member_filter' => $userId
]);
$recentTasks = $stmt->fetchAll();

// Recent activity
$stmt = $pdo->prepare("
    SELECT DISTINCT
        a.id,
        a.action,
        a.description,
        a.created_at,
        u.name AS user_name
    FROM activity_logs a
    LEFT JOIN users u ON u.id = a.user_id
    LEFT JOIN projects p ON p.id = a.project_id
    LEFT JOIN project_members pm
        ON pm.project_id = p.id
        AND pm.user_id = :member_id
    WHERE a.user_id = :self_id
    OR p.user_id = :owner_id
    OR pm.user_id = :member_filter
    ORDER BY a.created_at DESC, a.id DESC
    LIMIT 5
");
$stmt->execute([
    'member_id' => $userId,
    'self_id' => $userId,
    'owner_id' => $userId,
    'member_filter' => $userId
]);
$activities = $stmt->fetchAll();

function formatStatus($status)
{
    return match ($status) {
        'todo' => 'To Do',
        'in_progress' => 'In Progress',
        'done' => 'Completed',
        default => 'Unknown'
    };
}

function statusClass($status)
{
    return match ($status) {
        'todo' => 'status-todo',
        'in_progress' => 'status-progress',
        'done' => 'status-done',
        default => ''
    };
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - Workly</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <div class="app-layout">

        <?php require_once __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">

            <?php require_once __DIR__ . '/partials/navbar.php'; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= e($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <section class="page-heading">

                <div>
                    <h2>Overview</h2>

                    <p>
                        Here's what's happening with your workspace today.
                    </p>
                </div>

                <a href="create_project.php" class="btn-primary-custom">
                    <i class="bi bi-plus-lg me-1"></i>
                    New Project
                </a>

            </section>

            <!-- Statistics -->

            <section class="stats-grid">

                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-label">Total Projects</span>

                        <div class="stat-icon icon-purple">
                            <i class="bi bi-folder"></i>
                        </div>
                    </div>

                    <div class="stat-number">
                        <?= $totalProjects ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-label">Total Tasks</span>

                        <div class="stat-icon icon-blue">
                            <i class="bi bi-list-task"></i>
                        </div>
                    </div>

                    <div class="stat-number">
                        <?= $totalTasks ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-label">In Progress</span>

                        <div class="stat-icon icon-orange">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                    </div>

                    <div class="stat-number">
                        <?= $inProgressTasks ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-label">Completed Tasks</span>

                        <div class="stat-icon icon-green">
                            <i class="bi bi-check-circle"></i>
                        </div>
                    </div>

                    <div class="stat-number">
                        <?= $completedTasks ?>
                    </div>
                </div>

            </section>

            <!-- Main Content -->

            <section class="content-grid">

                <!-- Recent Tasks -->

                <div class="content-card">

                    <div class="card-heading">
                        <h6>Recent Tasks</h6>

                        <a href="tasks.php">View all</a>
                    </div>

                    <?php if (empty($recentTasks)): ?>

                        <div class="empty-state">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>

                            No tasks yet. Create your first project!
                        </div>

                    <?php else: ?>

                        <?php foreach ($recentTasks as $task): ?>

                            <div class="task-item">

                                <div>
                                    <div class="task-title">
                                        <a href="task_detail.php?id=<?= (int) $task['id'] ?>" class="text-decoration-none">
                                            <?= e($task['title']) ?>
                                        </a>
                                    </div>

                                    <div class="task-project">
                                        <?= e($task['project_name']) ?>
                                    </div>
                                </div>

                                <span class="status <?= statusClass($task['status']) ?>">
                                    <?= formatStatus($task['status']) ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

                <!-- Recent Activity -->

                <div class="content-card">

                    <div class="card-heading">
                        <h6>Recent Activity</h6>

                        <a href="activities.php">View all</a>
                    </div>

                    <?php if (empty($activities)): ?>

                        <div class="empty-state">
                            <i class="bi bi-activity fs-2 d-block mb-2"></i>

                            No recent activity.
                        </div>

                    <?php else: ?>

                        <?php foreach ($activities as $activity): ?>

                            <div class="activity-item">

                                <div class="activity-dot"></div>

                                <div>

                                    <div class="activity-description">
                                        <strong>
                                            <?= e($activity['user_name'] ?? 'Unknown user') ?>
                                        </strong>

                                        <?= e($activity['description'] ?? $activity['action']) ?>
                                    </div>

                                    <div class="activity-time">
                                        <?= date(
                                            'd M Y, H:i',
                                            strtotime($activity['created_at'])
                                        ) ?>
                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </section>

            <!-- Logout -->

            <div class="mt-4 text-end">

                <form action="logout.php" method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrfToken()) ?>">

                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-box-arrow-right me-1"></i>
                        Logout
                    </button>

                </form>

            </div>

        </main>

    </div>

    <script src="assets/js/app.js"></script>

</body>

</html>