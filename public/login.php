<?php

require_once __DIR__ . '/../app/helpers/auth.php';

startSession();

guestOnly();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/actions/login.php';
}

$error = getFlash('error');
$success = getFlash('success');

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Workly</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="auth-body">

    <div class="auth-shell">

        <aside class="auth-brand-panel">
            <div class="auth-logo">
                <div class="auth-logo-icon">
                    <i class="bi bi-kanban-fill"></i>
                </div>
                <span>Workly</span>
            </div>

            <div class="auth-brand-content">
                <h2>Manage projects and tasks with clarity.</h2>
                <p>
                    Organize your team's work, track deadlines, and stay on top of every update in one clean workspace.
                </p>
            </div>

            <ul class="auth-features">
                <li>
                    <span class="feature-icon"><i class="bi bi-folder2-open"></i></span>
                    <span>Structured projects with progress tracking</span>
                </li>
                <li>
                    <span class="feature-icon"><i class="bi bi-people"></i></span>
                    <span>Role-based team collaboration</span>
                </li>
                <li>
                    <span class="feature-icon"><i class="bi bi-clock-history"></i></span>
                    <span>Real-time task discussions and activity logs</span>
                </li>
            </ul>
        </aside>

        <section class="auth-form-panel">

            <div class="auth-mobile-logo">
                <div class="brand-icon">
                    <i class="bi bi-kanban-fill"></i>
                </div>
                <span>Workly</span>
            </div>

            <div class="auth-header">
                <h1>Welcome back</h1>
                <p>Sign in to continue managing your projects.</p>
            </div>

            <?php if ($error): ?>
                <div class="auth-alert auth-alert-error" role="alert">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="auth-alert auth-alert-success" role="status">
                    <i class="bi bi-check-circle-fill"></i>
                    <span><?= e($success) ?></span>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>">

                <div class="auth-field">
                    <label for="email">Email Address</label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-envelope input-icon"></i>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="auth-input"
                            placeholder="you@example.com"
                            maxlength="150"
                            autocomplete="email"
                            required>
                    </div>
                </div>

                <div class="auth-field">
                    <label for="password">Password</label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-lock input-icon"></i>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="auth-input has-toggle"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required>
                        <button
                            type="button"
                            class="auth-toggle-pw"
                            data-toggle-password="password"
                            aria-label="Toggle password visibility">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="auth-submit">
                    <span>Sign In</span>
                    <i class="bi bi-arrow-right"></i>
                </button>

            </form>

            <p class="auth-footer">
                Don't have an account?
                <a href="register.php">Create one</a>
            </p>

        </section>

    </div>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.getAttribute('data-toggle-password'));
                const icon = btn.querySelector('i');
                if (!input || !icon) return;
                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        });
    </script>

</body>

</html>
