<?php
/**
 * Session Initialization & CSRF Protection Helpers.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (PHP_SAPI === 'cli') {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_name('MEMENTOWALL_SESS');
    session_start();
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $submittedToken = null): bool
{
    start_secure_session();
    $expected = $_SESSION['_csrf_token'] ?? '';
    if (!is_string($expected) || $expected === '') {
        return false;
    }

    if ($submittedToken === null) {
        $submittedToken = $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $_POST['csrf_token']
            ?? null;
    }

    if (!is_string($submittedToken) || $submittedToken === '') {
        return false;
    }

    return hash_equals($expected, $submittedToken);
}

function require_csrf_api(?array $jsonBody = null): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? $_POST['csrf_token']
        ?? ($jsonBody['csrf_token'] ?? null);

    if (!verify_csrf(is_string($token) ? $token : null)) {
        json_error('Security token is missing or expired. Please refresh and try again.', 403);
    }
}
