<aside class="sidebar" id="sidebar">

    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-kanban-fill"></i>
        </div>

        <span>Workly</span>
    </div>

    <div class="sidebar-menu">

        <p class="menu-label">WORKSPACE</p>

        <a
            href="dashboard.php"
            class="menu-item <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-grid"></i>
            <span>Dashboard</span>
        </a>

        <a
            href="projects.php"
            class="menu-item <?= in_array(basename($_SERVER['PHP_SELF']), [
                                    'projects.php',
                                    'create_project.php',
                                    'edit_project.php',
                                    'project_detail.php',
                                    'add_member.php'
                                ]) ? 'active' : '' ?>">
            <i class="bi bi-folder"></i>
            <span>My Projects</span>
        </a>

        <a
            href="tasks.php"
            class="menu-item <?= in_array(basename($_SERVER['PHP_SELF']), [
                                    'tasks.php',
                                    'create_task.php',
                                    'edit_task.php',
                                    'task_detail.php'
                                ]) ? 'active' : '' ?>">
            <i class="bi bi-check2-square"></i>
            <span>My Tasks</span>
        </a>

        <a
            href="activities.php"
            class="menu-item <?= basename($_SERVER['PHP_SELF']) === 'activities.php' ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i>
            <span>Activity</span>
        </a>

    </div>

    <div class="sidebar-bottom">
        <div class="sidebar-user">
            <div class="user-avatar">
                <?= e(mb_strtoupper(mb_substr($user['name'] ?? '', 0, 1))) ?>
            </div>

            <div class="user-info">
                <strong><?= e($user['name'] ?? '') ?></strong>
                <small>Workspace Member</small>
            </div>
        </div>
    </div>

</aside>