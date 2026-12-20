<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/workly/public/login.php');
}

startSession();

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Invalid security token. Please try again.');
    redirect('/workly/public/login.php');
}

$email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

if ($email === '' || $password === '') {
    setFlash('error', 'Email and password are required.');
    redirect('/workly/public/login.php');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setFlash('error', 'Invalid email or password.');
    redirect('/workly/public/login.php');
}

try {

    $stmt = $pdo->prepare(
        "SELECT id, name, email, password
         FROM users
         WHERE email = :email
         LIMIT 1"
    );

    $stmt->execute([
        'email' => $email
    ]);

    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        setFlash('error', 'Invalid email or password.');
        redirect('/workly/public/login.php');
    }

    session_regenerate_id(true);

    unset($_SESSION['csrf_token']);

    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email']
    ];

    $_SESSION['last_activity'] = time();

    setFlash('success', 'Welcome back, ' . $user['name'] . '!');

    redirect('/workly/public/dashboard.php');
} catch (PDOException $e) {

    error_log($e->getMessage());

    setFlash('error', 'Something went wrong. Please try again.');
    redirect('/workly/public/login.php');
}
