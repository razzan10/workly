<?php

require_once __DIR__ . '/functions.php';

function startSession()
{

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    session_name('WORKLY_SESSID');

    $isSecure = !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/workly/',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

function isLoggedIn()
{
    return isset($_SESSION['user']);
}

function requireLogin()
{
    if (!isLoggedIn()) {
        setFlash('error', 'Please login first.');
        redirect('/workly/public/login.php');
    }

    $timeout = 1800;

    if (isset($_SESSION['last_activity'])) {
        $inactiveTime = time() - $_SESSION['last_activity'];

        if ($inactiveTime > $timeout) {
            resetSession();

            setFlash(
                'error',
                'Your session has expired. Please login again.'
            );

            redirect('/workly/public/login.php');
        }
    }

    $_SESSION['last_activity'] = time();
}

function guestOnly()
{

    if (isLoggedIn()) {
        redirect('/workly/public/dashboard.php');
    }
}

function currentUser()
{
    return $_SESSION['user'] ?? null;
}


function resetSession()
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function logoutUser()
{

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax'
            ]
        );

        unset($_COOKIE[session_name()]);
    }

    session_destroy();
}
