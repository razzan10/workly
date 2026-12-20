<?php

require_once __DIR__ . '/../app/helpers/project_auth.php';

startSession();
requireLogin();

$user = currentUser();

$taskId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$taskId || $taskId < 1) {
    setFlash('error', 'Invalid task.');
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

$access = requireProjectAccess($projectId);

// Ambil project
$stmt = $pdo->prepare("
    SELECT *
    FROM projects
    WHERE id = :id
");

$stmt->execute(['id' => $projectId]);
$project = $stmt->fetch();

if (!$project) {
    setFlash('error', 'Project not found.');
    redirect('/workly/public/projects.php');
}

// Owner + members sebagai pilihan assignee
$stmt = $pdo->prepare("
    SELECT id, name
    FROM users
    WHERE id = :owner_id

    UNION

    SELECT u.id, u.name
    FROM project_members pm
    INNER JOIN users u ON u.id = pm.user_id
    WHERE pm.project_id = :project_id

    ORDER BY name ASC
");

$stmt->execute([
    'owner_id' => $project['user_id'],
    'project_id' => $projectId
]);

$members = $stmt->fetchAll();
$error = getFlash('error');

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Task - Workly</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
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
                        <h3>Edit Task</h3>
                        <p class="text-muted">
                            Update task in <?= e($project['name']) ?>.
                        </p>
                    </div>
                </div>

                <div class="content-card">

                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <?= e($error) ?>
                        </div>
                    <?php endif; ?>

                    <form action="../app/actions/update_task.php" method="POST">

                        <input type="hidden"
                            name="csrf_token"
                            value="<?= e(csrfToken()) ?>">

                        <input type="hidden"
                            name="task_id"
                            value="<?= $task['id'] ?>">

                        <div class="mb-3">
                            <label class="form-label">Task Title</label>

                            <input
                                type="text"
                                name="title"
                                class="form-control"
                                maxlength="150"
                                value="<?= e($task['title']) ?>"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>

                            <textarea
                                name="description"
                                class="form-control"
                                rows="4"><?= e($task['description']) ?></textarea>
                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Assignee</label>

                                <select name="assigned_to" class="form-select">

                                    <option value="">Unassigned</option>

                                    <?php foreach ($members as $member): ?>

                                        <option
                                            value="<?= $member['id'] ?>"
                                            <?= (int) $task['assigned_to'] === (int) $member['id'] ? 'selected' : '' ?>>
                                            <?= e($member['name']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>

                                <select name="status" class="form-select">

                                    <option value="todo"
                                        <?= $task['status'] === 'todo' ? 'selected' : '' ?>>
                                        To Do
                                    </option>

                                    <option value="in_progress"
                                        <?= $task['status'] === 'in_progress' ? 'selected' : '' ?>>
                                        In Progress
                                    </option>

                                    <option value="done"
                                        <?= $task['status'] === 'done' ? 'selected' : '' ?>>
                                        Done
                                    </option>

                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Priority</label>

                                <select name="priority" class="form-select">

                                    <option value="low"
                                        <?= $task['priority'] === 'low' ? 'selected' : '' ?>>
                                        Low
                                    </option>

                                    <option value="medium"
                                        <?= $task['priority'] === 'medium' ? 'selected' : '' ?>>
                                        Medium
                                    </option>

                                    <option value="high"
                                        <?= $task['priority'] === 'high' ? 'selected' : '' ?>>
                                        High
                                    </option>

                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Due Date</label>

                                <input
                                    type="date"
                                    name="due_date"
                                    class="form-control"
                                    value="<?= e($task['due_date'] ?? '') ?>">
                            </div>

                        </div>

                        <div class="d-flex gap-2 mt-3">

                            <button type="submit" class="btn btn-primary-custom">
                                Save Changes
                            </button>

                            <a href="tasks.php?project_id=<?= $projectId ?>"
                                class="btn btn-light">
                                Cancel
                            </a>

                        </div>

                    </form>

                </div>

            </div>

        </main>

    </div>

    <script src="assets/js/app.js"></script>

</body>

</html>