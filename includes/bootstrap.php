<?php

/**
 * Shared bootstrap: secure session, CSRF, escaping, remember-me tokens and
 * login throttling. Every page includes this file first.
 */

require_once __DIR__ . '/../config.php';

const REMEMBER_COOKIE = 'remember';
const REMEMBER_DAYS = 30;
const LOGIN_MAX_FAILURES = 5;
const LOGIN_LOCK_MINUTES = 15;

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443);
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function send_security_headers(): void
{
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $token = $_POST['csrf_token'] ?? '';

    return is_string($token) && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function is_logged_in(): bool
{
    return ($_SESSION['loggedin'] ?? false) === true && !empty($_SESSION['user_id']);
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

/**
 * Marks the session as authenticated and rotates its id (prevents fixation).
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['loggedin'] = true;
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];
    unset($_SESSION['csrf_token']);
}

function set_remember_cookie(string $value, int $expires): void
{
    setcookie(REMEMBER_COOKIE, $value, [
        'expires' => $expires,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Issues a "selector:validator" remember-me token. Only a SHA-256 hash of the
 * validator is stored, so a leaked database cannot be replayed as cookies.
 */
function issue_remember_token(Database $db, int $userId): void
{
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $expires = time() + REMEMBER_DAYS * 86400;

    $db->insert('user_tokens', [
        'user_id' => $userId,
        'selector' => $selector,
        'validator_hash' => hash('sha256', $validator),
        'expires_at' => date('Y-m-d H:i:s', $expires),
    ]);

    set_remember_cookie($selector . ':' . $validator, $expires);
}

function forget_remember_token(Database $db): void
{
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';

    if (is_string($cookie) && str_contains($cookie, ':')) {
        [$selector] = explode(':', $cookie, 2);
        $db->delete('user_tokens', 'selector = ?', [$selector], 's');
    }

    set_remember_cookie('', time() - 3600);
}

/**
 * Logs the visitor in from a valid remember-me cookie. The token is single-use:
 * it is deleted and a fresh one is issued. A known selector with a wrong
 * validator suggests a stolen cookie, so every token of that user is revoked.
 */
function login_from_remember_cookie(Database $db): bool
{
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';

    if (!is_string($cookie) || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $cookie, $m)) {
        return false;
    }

    [, $selector, $validator] = $m;
    $db->delete('user_tokens', 'expires_at < NOW()');
    $rows = $db->select('user_tokens', 'id, user_id, validator_hash', 'selector = ?', [$selector], 's');

    if (!$rows) {
        set_remember_cookie('', time() - 3600);
        return false;
    }

    $token = $rows[0];

    if (!hash_equals($token['validator_hash'], hash('sha256', $validator))) {
        $db->delete('user_tokens', 'user_id = ?', [$token['user_id']], 'i');
        set_remember_cookie('', time() - 3600);
        return false;
    }

    $db->delete('user_tokens', 'id = ?', [$token['id']], 'i');
    $users = $db->select('users', 'id, username', 'id = ?', [$token['user_id']], 'i');

    if (!$users) {
        set_remember_cookie('', time() - 3600);
        return false;
    }

    login_user($users[0]);
    issue_remember_token($db, (int) $users[0]['id']);

    return true;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function login_is_locked(Database $db, string $username): bool
{
    $rows = $db->select(
        'login_attempts',
        'COUNT(*) AS failures',
        'username = ? AND ip = ? AND attempted_at > NOW() - INTERVAL ' . LOGIN_LOCK_MINUTES . ' MINUTE',
        [$username, client_ip()],
        'ss'
    );

    return (int) $rows[0]['failures'] >= LOGIN_MAX_FAILURES;
}

function record_login_failure(Database $db, string $username): void
{
    $db->insert('login_attempts', ['username' => $username, 'ip' => client_ip()]);
}

function clear_login_failures(Database $db, string $username): void
{
    $db->delete('login_attempts', 'username = ? AND ip = ?', [$username, client_ip()], 'ss');
}

start_secure_session();
send_security_headers();
