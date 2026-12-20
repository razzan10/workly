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
$role = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';

if (!$projectId || $projectId < 1 || !$memberId || $memberId < 1 || !in_array($role, ['admin', 'member'], true)) {
    setFlash('error', 'Invalid member information.');
    redirect('/workly/public/projects.php');
}

$access = requireProjectAdmin($projectId);

if ($access['user_role'] !== 'owner') {
    setFlash('error', 'Only the project owner can change member roles.');
    redirect('/workly/public/project_detail.php?id=' . $projectId);
}

if ((int) $memberId === (int) $access['owner_id']) {
    setFlash('error', 'The project owner role cannot be changed.');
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

    if ($member['role'] === $role) {
        redirect('/workly/public/project_detail.php?id=' . $projectId);
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        UPDATE project_members
        SET role = :role
        WHERE project_id = :project_id
        AND user_id = :user_id
    ");

    $stmt->execute([
        'role' => $role,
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
        'action' => 'member_role_updated',
        'description' => 'changed ' . $member['name'] . ' role to ' . $role
    ]);

    $pdo->commit();

    setFlash('success', 'Member role updated successfully.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    setFlash('error', 'Failed to update member role.');
}

redirect('/workly/public/project_detail.php?id=' . $projectId);
