<?php

require_once __DIR__ . '/../app/helpers/auth.php';

startSession();
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Invalid security token. Please try again.');
    redirect('dashboard.php');
}

resetSession();
setFlash('success', 'You have successfully logged out.');

redirect('login.php');
