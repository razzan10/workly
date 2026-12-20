<?php

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function redirect($url)
{
    header("Location: $url");
    exit;
}

function setFlash($type, $message)
{
    $_SESSION['flash'][$type] = $message;
}

function getFlash($type)
{
    if (isset($_SESSION['flash'][$type])) {
        $message = $_SESSION['flash'][$type];

        unset($_SESSION['flash'][$type]);

        return $message;
    }

    return null;
}

function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token)
{
    if (
        empty($_SESSION['csrf_token']) ||
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        return false;
    }

    return true;
}


/**
 * Validate positive integer ID.
 */
function validateId($value)
{
    $id = filter_var($value, FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {
        return null;
    }

    return $id;
}

/**
 * Validate date using YYYY-MM-DD format.
 */
function validateDate($value)
{
    if ($value === null || $value === '') {
        return null;
    }

    if (!is_string($value)) {
        return false;
    }

    $date = DateTime::createFromFormat('!Y-m-d', $value);

    if (!$date || $date->format('Y-m-d') !== $value) {
        return false;
    }

    return $value;
}


function validateEnum($value, array $allowedValues)
{
    return in_array($value, $allowedValues, true);
}

function cleanInput($value)
{
    return trim((string) $value);
}


function validateRequiredText($value, $maxLength = 255)
{
    $value = cleanInput($value);

    if ($value === '' || mb_strlen($value) > $maxLength) {
        return false;
    }

    return $value;
}
