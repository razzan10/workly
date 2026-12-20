<?php

require_once __DIR__ . '/../app/helpers/project_auth.php';

startSession();
requireLogin();

$user = currentUser();

$projectId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if (!$projectId || $projectId < 1) {
    setFlash('error', 'Invalid project.');
    redirect('projects.php');
}

$access = requireProjectAdmin($projectId);

$error = getFlash('error');

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Member - Workly</title>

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
                    <h2>Add Member</h2>
                    <p>Invite an existing Workly user to your project.</p>
                </div>

                <a href="project_detail.php?id=<?= $projectId ?>" class="btn btn-light btn-sm">
                    Back
                </a>
            </section>

            <div class="content-card">

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form action="../app/actions/add_member.php" method="POST">

                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="project_id" value="<?= $projectId ?>">

                    <div class="mb-3">
                        <label class="form-label">Member Email</label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            placeholder="example@email.com"
                            required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role</label>

                        <select name="role" class="form-select">
                            <option value="member">Member</option>
                            <?php if ($access['user_role'] === 'owner'): ?>
                                <option value="admin">Admin</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn-primary-custom">
                        <i class="bi bi-person-plus"></i>
                        Add to Project
                    </button>

                </form>

            </div>

        </main>

    </div>

    <script src="assets/js/app.js"></script>

</body>

</html>