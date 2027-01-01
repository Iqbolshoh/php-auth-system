<?php

require_once __DIR__ . '/../includes/bootstrap.php';

// Logout is a POST with a CSRF token, so a foreign page cannot log users out.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    redirect('../');
}

forget_remember_token(new Database());

$_SESSION = [];
$params = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
session_destroy();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

redirect('../login/');
