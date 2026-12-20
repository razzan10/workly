<?php

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';

startSession();
requireLogin();

$user = currentUser();

$stmt = $pdo->prepare("
    SELECT
        p.*,
        owner.name AS owner_name,

        CASE
            WHEN p.user_id = :owner_check THEN 'owner'
            ELSE pm.role
        END AS user_role,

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

    INNER JOIN users owner
        ON owner.id = p.user_id

    LEFT JOIN project_members pm
        ON pm.project_id = p.id
        AND pm.user_id = :member_check

    WHERE p.user_id = :owner_filter
    OR pm.user_id = :member_filter

    ORDER BY p.created_at DESC
");

$stmt->execute([
    'owner_check' => $user['id'],
    'member_check' => $user['id'],
    'owner_filter' => $user['id'],
    'member_filter' => $user['id']
]);

$projects = $stmt->fetchAll();

$success = getFlash('success');
$error = getFlash('error');

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Projects - Workly</title>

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

            <section class="page-heading">

                <div>
                    <h2>My Projects</h2>
                    <p>Manage and organize all your projects.</p>
                </div>

                <a href="create_project.php" class="btn-primary-custom">
                    <i class="bi bi-plus-lg me-1"></i>
                    New Project
                </a>

            </section>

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

            <div class="row g-3">

                <?php if (empty($projects)): ?>

                    <div class="col-12">
                        <div class="content-card empty-state">

                            <i class="bi bi-folder2-open fs-1 d-block mb-3"></i>

                            <h6>No projects yet</h6>

                            <p>Create your first project to get started.</p>

                            <a href="create_project.php" class="btn-primary-custom">
                                Create Project
                            </a>

                        </div>
                    </div>

                <?php else: ?>

                    <?php foreach ($projects as $project): ?>

                        <?php
                        $total = (int) $project['total_tasks'];
                        $completed = (int) $project['completed_tasks'];

                        $progress = $total > 0
                            ? round(($completed / $total) * 100)
                            : 0;
                        ?>

                        <div class="col-md-6 col-xl-4">

                            <div class="content-card h-100">

                                <div class="d-flex justify-content-between align-items-start mb-3">

                                    <div class="stat-icon icon-purple">
                                        <i class="bi bi-folder2"></i>
                                    </div>

                                    <span class="badge text-bg-light">
                                        <?= e(ucfirst($project['status'])) ?>
                                    </span>

                                </div>

                                <h6 class="fw-bold">
                                    <a href="project_detail.php?id=<?= (int) $project['id'] ?>" class="text-decoration-none">
                                        <?= e($project['name']) ?>
                                    </a>
                                </h6>

                                <div class="mb-2">
                                    <span class="badge text-bg-light">
                                        <?= e(ucfirst($project['user_role'])) ?>
                                    </span>

                                    <?php if ($project['user_role'] !== 'owner'): ?>
                                        <small class="text-secondary ms-1">
                                            Owner: <?= e($project['owner_name']) ?>
                                        </small>
                                    <?php endif; ?>
                                </div>

                                <p class="text-secondary small">
                                    <?= e(($project['description'] ?? '') !== '' ? $project['description'] : 'No description provided.') ?>
                                </p>

                                <div class="d-flex justify-content-between small mb-2">

                                    <span class="text-secondary">
                                        Progress
                                    </span>

                                    <strong><?= $progress ?>%</strong>

                                </div>

                                <div class="progress mb-3" style="height: 6px;">
                                    <div
                                        class="progress-bar"
                                        style="width: <?= $progress ?>%"></div>
                                </div>

                                <div class="d-flex justify-content-between text-secondary small mb-3">

                                    <span>
                                        <?= $completed ?>/<?= $total ?> tasks
                                    </span>

                                    <span>
                                        <?= $project['deadline']
                                            ? date('d M Y', strtotime($project['deadline']))
                                            : 'No deadline'
                                        ?>
                                    </span>

                                </div>

                                <div class="d-flex gap-2">

                                    <a
                                        href="project_detail.php?id=<?= (int) $project['id'] ?>"
                                        class="btn btn-outline-secondary btn-sm flex-fill">
                                        <i class="bi bi-eye"></i> Open
                                    </a>

                                    <?php if (in_array($project['user_role'], ['owner', 'admin'], true)): ?>

                                        <a
                                            href="edit_project.php?id=<?= (int) $project['id'] ?>"
                                            class="btn btn-outline-primary btn-sm flex-fill">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>

                                    <?php endif; ?>

                                    <?php if ($project['user_role'] === 'owner'): ?>

                                        <form
                                            action="../app/actions/delete_project.php"
                                            method="POST"
                                            class="flex-fill"
                                            onsubmit="return confirm('Are you sure you want to delete this project and its related data?')">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrfToken()) ?>">

                                            <input
                                                type="hidden"
                                                name="project_id"
                                                value="<?= (int) $project['id'] ?>">

                                            <button
                                                type="submit"
                                                class="btn btn-outline-danger btn-sm w-100">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </main>

    </div>

    <script src="assets/js/app.js"></script>

</body>

</html>