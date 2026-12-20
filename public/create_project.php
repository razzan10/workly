<?php

require_once __DIR__ . '/../app/helpers/auth.php';

startSession();
requireLogin();

$user = currentUser();
$error = getFlash('error');

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Project - Workly</title>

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

            <div class="page-heading">

                <div>
                    <h2>Create Project</h2>
                    <p>Set up a new project for your workspace.</p>
                </div>

                <a href="projects.php" class="btn btn-light btn-sm">
                    <i class="bi bi-arrow-left"></i> Back
                </a>

            </div>

            <div class="content-card">

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form action="../app/actions/create_project.php" method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrfToken()) ?>">

                    <div class="mb-3">
                        <label class="form-label">Project Name</label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            maxlength="150"
                            placeholder="Enter project name"
                            required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>

                        <textarea
                            name="description"
                            class="form-control"
                            rows="4"
                            placeholder="Describe your project..."></textarea>
                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>

                            <select name="status" class="form-select">
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Deadline</label>

                            <input
                                type="date"
                                name="deadline"
                                class="form-control">
                        </div>

                    </div>

                    <button type="submit" class="btn-primary-custom">
                        <i class="bi bi-plus-lg me-1"></i>
                        Create Project
                    </button>

                </form>

            </div>

        </main>

    </div>

    <script src="assets/js/app.js"></script>

</body>

</html>