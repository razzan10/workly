<?php

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/project_auth.php';

startSession();
requireLogin();

$user = currentUser();

$projectId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$projectId || $projectId < 1) {
    setFlash('error', 'Invalid project.');
    redirect('/workly/public/projects.php');
}

$access = requireProjectAdmin($projectId);

$stmt = $pdo->prepare("
    SELECT *
    FROM projects
    WHERE id = :id
    LIMIT 1
");

$stmt->execute(['id' => $projectId]);

$project = $stmt->fetch();

if (!$project) {
    setFlash('error', 'Project not found or access denied.');
    redirect('/workly/public/projects.php');
}

$error = getFlash('error');

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Project - Workly</title>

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
                    <h2>Edit Project</h2>
                    <p>Update your project information.</p>
                </div>

                <a href="projects.php" class="btn btn-light btn-sm">
                    <i class="bi bi-arrow-left"></i> Back
                </a>

            </section>

            <div class="content-card">

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form action="../app/actions/update_project.php" method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrfToken()) ?>">

                    <input
                        type="hidden"
                        name="project_id"
                        value="<?= (int) $project['id'] ?>">

                    <div class="mb-3">

                        <label class="form-label">Project Name</label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            maxlength="150"
                            value="<?= e($project['name']) ?>"
                            required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Description</label>

                        <textarea
                            name="description"
                            class="form-control"
                            rows="4"><?= e($project['description'] ?? '') ?></textarea>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">Status</label>

                            <select name="status" class="form-select">

                                <option
                                    value="active"
                                    <?= $project['status'] === 'active' ? 'selected' : '' ?>>
                                    Active
                                </option>

                                <option
                                    value="completed"
                                    <?= $project['status'] === 'completed' ? 'selected' : '' ?>>
                                    Completed
                                </option>

                                <option
                                    value="archived"
                                    <?= $project['status'] === 'archived' ? 'selected' : '' ?>>
                                    Archived
                                </option>

                            </select>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">Deadline</label>

                            <input
                                type="date"
                                name="deadline"
                                class="form-control"
                                value="<?= e($project['deadline'] ?? '') ?>">

                        </div>

                    </div>

                    <button type="submit" class="btn-primary-custom">
                        <i class="bi bi-save me-1"></i>
                        Save Changes
                    </button>

                </form>

            </div>

        </main>

    </div>

    <script src="assets/js/app.js"></script>

</body>

</html>