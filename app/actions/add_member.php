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
$email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
$role = is_string($_POST['role'] ?? null) ? $_POST['role'] : 'member';

if (!$projectId || $projectId < 1) {
    setFlash('error', 'Invalid project.');
    redirect('/workly/public/projects.php');
}

$access = requireProjectAdmin($projectId);

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setFlash('error', 'Please enter a valid email address.');
    redirect('/workly/public/add_member.php?id=' . $projectId);
}

if (!in_array($role, ['admin', 'member'], true)) {
    setFlash('error', 'Invalid member role.');
    redirect('/workly/public/add_member.php?id=' . $projectId);
}

try {
    $stmt = $pdo->prepare("
        SELECT id, name
        FROM users
        WHERE email = :email
        LIMIT 1
    ");

    $stmt->execute(['email' => $email]);
    $member = $stmt->fetch();

    if (!$member) {
        setFlash('error', 'No Workly account found with that email.');
        redirect('/workly/public/add_member.php?id=' . $projectId);
    }

    if ((int) $member['id'] === (int) $access['owner_id']) {
        setFlash('error', 'The project owner already has full access.');
        redirect('/workly/public/project_detail.php?id=' . $projectId);
    }

    $check = $pdo->prepare("
        SELECT id
        FROM project_members
        WHERE project_id = :project_id
        AND user_id = :user_id
        LIMIT 1
    ");

    $check->execute([
        'project_id' => $projectId,
        'user_id' => $member['id']
    ]);

    if ($check->fetch()) {
        setFlash('error', 'This user is already a project member.');
        redirect('/workly/public/add_member.php?id=' . $projectId);
    }

    // Admins cannot invite another admin.
    if ($access['user_role'] === 'admin' && $role === 'admin') {
        setFlash('error', 'Only the owner can assign the admin role.');
        redirect('/workly/public/add_member.php?id=' . $projectId);
    }

    $pdo->beginTransaction();

    $insert = $pdo->prepare("
        INSERT INTO project_members (project_id, user_id, role)
        VALUES (:project_id, :user_id, :role)
    ");

    $insert->execute([
        'project_id' => $projectId,
        'user_id' => $member['id'],
        'role' => $role
    ]);

    $activity = $pdo->prepare("
        INSERT INTO activity_logs (user_id, project_id, action, description)
        VALUES (:user_id, :project_id, :action, :description)
    ");

    $activity->execute([
        'user_id' => $user['id'],
        'project_id' => $projectId,
        'action' => 'member_added',
        'description' => 'added ' . $member['name'] . ' as a ' . $role
    ]);

    $pdo->commit();

    setFlash('success', 'Member added successfully.');
    redirect('/workly/public/project_detail.php?id=' . $projectId);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($e->getCode() === '23000') {
        setFlash('error', 'This user is already a project member.');
        redirect('/workly/public/add_member.php?id=' . $projectId);
    }

    error_log($e->getMessage());

    setFlash('error', 'Failed to add member.');
    redirect('/workly/public/add_member.php?id=' . $projectId);
}
