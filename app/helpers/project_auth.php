<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

function getProjectAccess($projectId, $userId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.user_id AS owner_id,
            p.name,
            CASE
                WHEN p.user_id = :owner_check THEN 'owner'
                ELSE pm.role
            END AS user_role
        FROM projects p
        LEFT JOIN project_members pm
            ON pm.project_id = p.id
            AND pm.user_id = :member_check
        WHERE p.id = :project_id
        AND (
            p.user_id = :owner_filter
            OR pm.user_id = :member_filter
        )
        LIMIT 1
    ");

    $stmt->execute([
        'owner_check' => $userId,
        'member_check' => $userId,
        'project_id' => $projectId,
        'owner_filter' => $userId,
        'member_filter' => $userId
    ]);

    return $stmt->fetch() ?: null;
}

function requireProjectAccess($projectId)
{
    $user = currentUser();

    $access = getProjectAccess($projectId, $user['id']);

    if (!$access) {
        setFlash('error', 'Project not found or access denied.');
        redirect('/workly/public/projects.php');
    }

    return $access;
}

function requireProjectAdmin($projectId)
{
    $access = requireProjectAccess($projectId);

    if (!in_array($access['user_role'], ['owner', 'admin'], true)) {
        setFlash('error', 'You do not have permission to manage this project.');
        redirect('/workly/public/projects.php');
    }

    return $access;
}
