<?php

require_once __DIR__ . '/../app/helpers/project_auth.php';

startSession();
requireLogin();

$user = currentUser();
$userId = $user['id'];

$hasProjectParam = isset($_GET['project_id']) && $_GET['project_id'] !== '';
$projectId = null;
$project = null;

if ($hasProjectParam) {
    $projectId = filter_input(INPUT_GET, 'project_id', FILTER_VALIDATE_INT);

    if (!$projectId || $projectId < 1) {
        setFlash('error', 'Invalid project.');
        redirect('/workly/public/projects.php');
    }

    $access = requireProjectAccess($projectId);

    // Ambil project
    $stmt = $pdo->prepare("
        SELECT id, name
        FROM projects
        WHERE id = :id
    ");

    $stmt->execute(['id' => $projectId]);
    $project = $stmt->fetch();

    if (!$project) {
        setFlash('error', 'Project not found or access denied.');
        redirect('/workly/public/projects.php');
    }

    // Ambil activity logs untuk project ini
    $stmt = $pdo->prepare("
        SELECT
            a.*,
            u.name AS user_name,
            p.name AS project_name
        FROM activity_logs a
        LEFT JOIN users u ON u.id = a.user_id
        LEFT JOIN projects p ON p.id = a.project_id
        WHERE a.project_id = :project_id
        ORDER BY a.created_at DESC, a.id DESC
        LIMIT 100
    ");

    $stmt->execute(['project_id' => $projectId]);
    $activities = $stmt->fetchAll();
} else {
    // Ambil activity logs lintas semua project yang dapat diakses user
    $stmt = $pdo->prepare("
        SELECT DISTINCT
            a.*,
            u.name AS user_name,
            p.name AS project_name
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
        LIMIT 100
    ");

    $stmt->execute([
        'member_id' => $userId,
        'self_id' => $userId,
        'owner_id' => $userId,
        'member_filter' => $userId
    ]);
    $activities = $stmt->fetchAll();
}

function activityIcon($action)
{
    return match ($action) {
        'project_created' => 'bi-folder-plus',
        'project_updated' => 'bi-folder-check',
        'project_deleted' => 'bi-folder-x',
        'member_added' => 'bi-person-plus',
        'member_removed' => 'bi-person-dash',
        'member_role_updated' => 'bi-person-gear',
        'task_created' => 'bi-plus-circle',
        'task_updated' => 'bi-pencil-square',
        'task_deleted' => 'bi-trash',
        'comment_created' => 'bi-chat-dots',
        'comment_deleted' => 'bi-chat-left',
        default => 'bi-activity'
    };
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Activities - Workly</title>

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

                <div class="page-heading mb-4">

                    <div>
                        <?php if ($project): ?>
                            <a href="project_detail.php?id=<?= (int) $projectId ?>"
                                class="text-decoration-none small">
                                <i class="bi bi-arrow-left"></i>
                                Back to Project
                            </a>
                        <?php else: ?>
                            <a href="dashboard.php"
                                class="text-decoration-none small">
                                <i class="bi bi-arrow-left"></i>
                                Back to Dashboard
                            </a>
                        <?php endif; ?>

                        <h3 class="mt-2">Activity Timeline</h3>

                        <p class="text-muted">
                            <?php if ($project): ?>
                                Recent activities in <?= e($project['name']) ?>
                            <?php else: ?>
                                Recent activities across your workspace
                            <?php endif; ?>
                        </p>
                    </div>

                </div>

                <div class="content-card">

                    <?php if (empty($activities)): ?>

                        <div class="text-center py-5">

                            <i class="bi bi-clock-history fs-1 text-muted"></i>

                            <h5 class="mt-3">No activities yet</h5>

                            <p class="text-muted">
                                Project activities will appear here.
                            </p>

                        </div>

                    <?php else: ?>

                        <div class="d-flex flex-column gap-4">

                            <?php foreach ($activities as $activity): ?>

                                <div class="d-flex gap-3">

                                    <div
                                        class="rounded-circle bg-light d-flex align-items-center justify-content-center"
                                        style="width: 42px; height: 42px; min-width: 42px;">

                                        <i class="bi <?= e(activityIcon($activity['action'])) ?> fs-5"></i>

                                    </div>

                                    <div class="flex-grow-1">

                                        <div class="fw-semibold">
                                            <?= e($activity['user_name'] ?? 'Deleted User') ?>
                                        </div>

                                        <p class="mb-1">
                                            <?= e($activity['description']) ?>
                                        </p>

                                        <small class="text-muted">
                                            <i class="bi bi-clock"></i>
                                            <?= e($activity['created_at']) ?>
                                            <?php if (!$project && !empty($activity['project_name'])): ?>
                                                <span class="mx-1">·</span>
                                                <i class="bi bi-folder2"></i>
                                                <?= e($activity['project_name']) ?>
                                            <?php endif; ?>
                                        </small>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </main>

    </div>

    <script src="assets/js/app.js"></script>

</body>

</html>