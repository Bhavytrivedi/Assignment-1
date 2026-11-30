<?php
/**
 * Admin Authentication & Session Guard Helpers.
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

function is_admin_logged_in(): bool
{
    start_secure_session();
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

function current_admin(): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }
    return [
        'id' => (int) $_SESSION['admin_id'],
        'username' => (string) $_SESSION['admin_username'],
    ];
}

function login_admin(int $adminId, string $username): void
{
    start_secure_session();
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_username'] = $username;
    $_SESSION['admin_logged_in_at'] = time();
}

function logout_admin(): void
{
    start_secure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'] ?? '',
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();
}

function require_admin_page(): array
{
    if (!is_admin_logged_in()) {
        header('Location: ' . app_url('admin/login.php'));
        exit;
    }
    return current_admin();
}

function require_admin_api(): array
{
    if (!is_admin_logged_in()) {
        json_error('Admin authentication required.', 401);
    }
    return current_admin();
}

function admin_account_count(): int
{
    $stmt = db()->query('SELECT COUNT(*) FROM admin_users');
    return (int) $stmt->fetchColumn();
}
