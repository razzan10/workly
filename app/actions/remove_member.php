<?php

require_once __DIR__ . '/../helpers/project_auth.php';

startSession();
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/workly/public/projects.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Invalid security token.');
    redirect('/workly/public/projects.php');
}

$user = currentUser();

$projectId = filter_var($_POST['project_id'] ?? null, FILTER_VALIDATE_INT);
$memberId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);

if (!$projectId || $projectId < 1 || !$memberId || $memberId < 1) {
    setFlash('error', 'Invalid member information.');
    redirect('/workly/public/projects.php');
}

$access = requireProjectAdmin($projectId);

if ((int) $memberId === (int) $access['owner_id']) {
    setFlash('error', 'The project owner cannot be removed.');
    redirect('/workly/public/project_detail.php?id=' . $projectId);
}

if ((int) $memberId === (int) $user['id']) {
    setFlash('error', 'You cannot remove yourself using this action.');
    redirect('/workly/public/project_detail.php?id=' . $projectId);
}

try {
    $check = $pdo->prepare("
        SELECT u.name, pm.role
        FROM project_members pm
        INNER JOIN users u ON u.id = pm.user_id
        WHERE pm.project_id = :project_id
        AND pm.user_id = :user_id
        LIMIT 1
    ");

    $check->execute([
        'project_id' => $projectId,
        'user_id' => $memberId
    ]);

    $member = $check->fetch();

    if (!$member) {
        setFlash('error', 'Member not found.');
        redirect('/workly/public/project_detail.php?id=' . $projectId);
    }

    if ($access['user_role'] === 'admin' && $member['role'] !== 'member') {
        setFlash('error', 'Admins can only remove regular members.');
        redirect('/workly/public/project_detail.php?id=' . $projectId);
    }

    $pdo->beginTransaction();

    $delete = $pdo->prepare("
        DELETE FROM project_members
        WHERE project_id = :project_id
        AND user_id = :user_id
    ");

    $delete->execute([
        'project_id' => $projectId,
        'user_id' => $memberId
    ]);

    $unassign = $pdo->prepare("
        UPDATE tasks
        SET assigned_to = NULL
        WHERE project_id = :project_id
        AND assigned_to = :user_id
    ");

    $unassign->execute([
        'project_id' => $projectId,
        'user_id' => $memberId
    ]);

    $activity = $pdo->prepare("
        INSERT INTO activity_logs (user_id, project_id, action, description)
        VALUES (:user_id, :project_id, :action, :description)
    ");

    $activity->execute([
        'user_id' => $user['id'],
        'project_id' => $projectId,
        'action' => 'member_removed',
        'description' => 'removed ' . $member['name'] . ' from the project'
    ]);

    $pdo->commit();

    setFlash('success', 'Member removed successfully.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    setFlash('error', 'Failed to remove member.');
}

redirect('/workly/public/project_detail.php?id=' . $projectId);
