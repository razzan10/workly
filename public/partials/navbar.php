<header class="topbar">

    <div class="topbar-left">

        <button type="button" class="sidebar-toggle" id="sidebarToggle">
            <i class="bi bi-list"></i>
        </button>

        <div>
            <?php
            $pageTitles = [
                'dashboard.php' => ['Dashboard', 'Welcome to your workspace'],
                'projects.php' => ['My Projects', 'Manage your projects'],
                'create_project.php' => ['Create Project', 'Set up a new project'],
                'edit_project.php' => ['Edit Project', 'Update project details'],
                'project_detail.php' => ['Project Details', 'Project overview and team'],
                'add_member.php' => ['Add Member', 'Invite a teammate'],
                'tasks.php' => ['Tasks', 'Manage and track tasks'],
                'create_task.php' => ['Create Task', 'Add a new task'],
                'edit_task.php' => ['Edit Task', 'Update task details'],
                'task_detail.php' => ['Task Details', 'Task info and discussion'],
                'activities.php' => ['Activity Timeline', 'Recent workspace activity'],
            ];
            $currentScript = basename($_SERVER['PHP_SELF']);
            [$navTitle, $navSubtitle] = $pageTitles[$currentScript] ?? ['Dashboard', 'Welcome to your workspace'];
            ?>
            <h5><?= e($navTitle) ?></h5>
            <small><?= e($navSubtitle) ?></small>
        </div>

    </div>

    <div class="topbar-right">

        <div class="topbar-date">
            <i class="bi bi-calendar-event"></i>
            <?= date('d M Y') ?>
        </div>

        <div class="topbar-profile">
            <div class="user-avatar">
                <?= e(mb_strtoupper(mb_substr($user['name'] ?? '', 0, 1))) ?>
            </div>

            <span><?= e($user['name'] ?? '') ?></span>
        </div>

    </div>

</header>