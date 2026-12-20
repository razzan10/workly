<?php

require_once __DIR__ . '/../app/helpers/project_auth.php';

startSession();
requireLogin();

$taskId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$taskId || $taskId < 1) {
    setFlash('error', 'Invalid task.');
    redirect('/workly/public/projects.php');
}

// Ambil task
$stmt = $pdo->prepare("
    SELECT
        t.*,
        u.name AS assignee_name,
        p.name AS project_name
    FROM tasks t
    INNER JOIN projects p ON p.id = t.project_id
    LEFT JOIN users u ON u.id = t.assigned_to
    WHERE t.id = :id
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

// Ambil komentar
$stmt = $pdo->prepare("
    SELECT
        c.*,
        u.name AS user_name
    FROM task_comments c
    LEFT JOIN users u ON u.id = c.user_id
    WHERE c.task_id = :task_id
    ORDER BY c.created_at ASC, c.id ASC
");

$stmt->execute(['task_id' => $taskId]);

$comments = $stmt->fetchAll();

$user = currentUser();

$success = getFlash('success');
$error = getFlash('error');

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($task['title']) ?> - Workly</title>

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

                <div class="page-heading mb-4">

                    <div>
                        <a href="tasks.php?project_id=<?= (int) $projectId ?>"
                            class="text-decoration-none small">
                            <i class="bi bi-arrow-left"></i>
                            Back to Tasks
                        </a>

                        <h3 class="mt-2"><?= e($task['title']) ?></h3>

                        <p class="text-muted">
                            Project: <?= e($task['project_name']) ?>
                        </p>
                    </div>

                </div>

                <div class="row g-4">

                    <!-- Task Information -->
                    <div class="col-lg-7">

                        <div class="content-card">

                            <h5 class="mb-3">Task Information</h5>

                            <p>
                                <?= nl2br(e(($task['description'] ?? '') !== '' ? $task['description'] : 'No description provided.')) ?>
                            </p>

                            <hr>

                            <div class="row g-3">

                                <div class="col-md-6">
                                    <small class="text-muted">Assignee</small>

                                    <div class="fw-semibold">
                                        <?= e($task['assignee_name'] ?? 'Unassigned') ?>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <small class="text-muted">Status</small>

                                    <div class="fw-semibold">
                                        <?= e(ucwords(str_replace('_', ' ', $task['status']))) ?>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <small class="text-muted">Priority</small>

                                    <div class="fw-semibold">
                                        <?= e(ucfirst($task['priority'])) ?>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <small class="text-muted">Due Date</small>

                                    <div class="fw-semibold">
                                        <?= e($task['due_date'] ?: 'No deadline') ?>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <small class="text-muted">Created</small>

                                    <div class="fw-semibold">
                                        <?= e($task['created_at']) ?>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <small class="text-muted">Last Updated</small>

                                    <div class="fw-semibold">
                                        <?= e($task['updated_at']) ?>
                                    </div>
                                </div>

                            </div>

                            <hr>

                            <a href="edit_task.php?id=<?= $taskId ?>"
                                class="btn btn-primary-custom">
                                <i class="bi bi-pencil"></i>
                                Edit Task
                            </a>

                        </div>

                    </div>

                    <!-- Comments -->
                    <div class="col-lg-5">

                        <div class="content-card">

                            <h5 class="mb-4">
                                <i class="bi bi-chat-dots"></i>
                                Discussion (<?= count($comments) ?>)
                            </h5>

                            <?php if (empty($comments)): ?>

                                <p class="text-muted text-center py-3">
                                    No comments yet. Start the discussion!
                                </p>

                            <?php else: ?>

                                <div class="d-flex flex-column gap-3">

                                    <?php foreach ($comments as $comment): ?>

                                        <div class="border rounded p-3">

                                            <div class="d-flex justify-content-between align-items-start">

                                                <strong>
                                                    <?= e($comment['user_name'] ?? 'Deleted User') ?>
                                                </strong>

                                                <?php if ((int) $comment['user_id'] === (int) $user['id']): ?>

                                                    <form
                                                        action="../app/actions/delete_comment.php"
                                                        method="POST"
                                                        onsubmit="return confirm('Delete this comment?')">

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= e(csrfToken()) ?>">

                                                        <input
                                                            type="hidden"
                                                            name="comment_id"
                                                            value="<?= $comment['id'] ?>">

                                                        <button type="submit"
                                                            class="btn btn-sm text-danger">
                                                            <i class="bi bi-trash"></i>
                                                        </button>

                                                    </form>

                                                <?php endif; ?>

                                            </div>

                                            <p class="mt-2 mb-2">
                                                <?= nl2br(e($comment['comment'])) ?>
                                            </p>

                                            <small class="text-muted">
                                                <?= e($comment['created_at']) ?>
                                            </small>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                            <?php endif; ?>

                            <hr class="my-4">

                            <form action="../app/actions/create_comment.php"
                                method="POST">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e(csrfToken()) ?>">

                                <input
                                    type="hidden"
                                    name="task_id"
                                    value="<?= $taskId ?>">

                                <div class="mb-3">

                                    <label class="form-label">
                                        Write a comment
                                    </label>

                                    <textarea
                                        name="comment"
                                        class="form-control"
                                        rows="4"
                                        maxlength="2000"
                                        placeholder="Share your thoughts..."
                                        required></textarea>

                                </div>

                                <button type="submit"
                                    class="btn btn-primary-custom w-100">

                                    <i class="bi bi-send"></i>
                                    Send Comment

                                </button>

                            </form>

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