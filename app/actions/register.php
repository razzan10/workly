<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/workly/public/register.php');
}

startSession();

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Invalid security token. Please try again.');
    redirect('/workly/public/register.php');
}

$name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
$email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
$confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

if ($name === '' || $email === '' || $password === '' || $confirmPassword === '') {
    setFlash('error', 'All fields are required.');
    redirect('/workly/public/register.php');
}

if (mb_strlen($name) > 100) {
    setFlash('error', 'Name is too long.');
    redirect('/workly/public/register.php');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    setFlash('error', 'Invalid email address.');
    redirect('/workly/public/register.php');
}

if (strlen($password) < 8) {
    setFlash('error', 'Password must be at least 8 characters.');
    redirect('/workly/public/register.php');
}

if ($password !== $confirmPassword) {
    setFlash('error', 'Passwords do not match.');
    redirect('/workly/public/register.php');
}

try {

    $stmt = $pdo->prepare(
        "SELECT id FROM users WHERE email = :email"
    );

    $stmt->execute([
        'email' => $email
    ]);

    if ($stmt->fetch()) {
        setFlash('error', 'Email is already registered.');
        redirect('/workly/public/register.php');
    }

    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    $stmt = $pdo->prepare(
        "INSERT INTO users (name, email, password)
         VALUES (:name, :email, :password)"
    );

    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'password' => $hashedPassword
    ]);

    setFlash('success', 'Registration successful! You can now login.');

    redirect('/workly/public/login.php');
} catch (PDOException $e) {

    if ($e->getCode() === '23000') {
        setFlash('error', 'Email is already registered.');
        redirect('/workly/public/register.php');
    }

    error_log($e->getMessage());

    setFlash('error', 'Something went wrong. Please try again.');
    redirect('/workly/public/register.php');
}
