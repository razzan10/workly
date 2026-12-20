<?php

require_once __DIR__ . '/../app/helpers/auth.php';

startSession();

if (isLoggedIn()) {
    redirect('/workly/public/dashboard.php');
}

redirect('/workly/public/login.php');