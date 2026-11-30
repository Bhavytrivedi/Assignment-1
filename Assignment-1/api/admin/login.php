<?php
/**
 * Admin Login & First-Run Setup API
 * POST /api/admin/login.php
 * Supports action=login (default) and action=setup (only permitted when zero admin accounts exist).
 */

require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/database.php';
require_once dirname(__DIR__, 2) . '/includes/helpers.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

send_security_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

$body = read_json_body();
require_csrf_api($body);

if (!check_rate_limit('admin_login', 10, 300)) {
    json_error('Too many login attempts. Please wait 5 minutes before trying again.', 429);
}

$action = (string) ($body['action'] ?? $_POST['action'] ?? 'login');
$username = trim((string) ($body['username'] ?? $_POST['username'] ?? ''));
$password = (string) ($body['password'] ?? $_POST['password'] ?? '');

if ($action === 'setup') {
    if (admin_account_count() > 0) {
        json_error('Admin account setup is locked because an administrator already exists.', 403);
    }
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
        json_error('Username must be 3–50 characters (letters, numbers, _, ., -).', 422);
    }
    if (strlen($password) < 8) {
        json_error('Password must be at least 8 characters long.', 422);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = db()->prepare('INSERT INTO admin_users (username, password_hash) VALUES (:u, :h)');
    $stmt->execute([':u' => $username, ':h' => $hash]);
    $adminId = (int) db()->lastInsertId();

    login_admin($adminId, $username);
    log_activity('admin', $username, 'admin_setup', 'Initial administrator account created');

    json_response(true, 'Administrator account created and signed in.', [
        'username' => $username,
        'redirect' => app_url('admin/dashboard.php'),
    ], 201);
}

if ($username === '' || $password === '') {
    json_error('Please enter both username and password.', 422);
}

$stmt = db()->prepare('SELECT id, username, password_hash FROM admin_users WHERE username = :u LIMIT 1');
$stmt->execute([':u' => $username]);
$admin = $stmt->fetch();

if (!$admin || !password_verify($password, $admin['password_hash'])) {
    log_activity('system', $username !== '' ? $username : 'unknown', 'failed_admin_login', 'Invalid credentials');
    json_error('Invalid username or password.', 401);
}

login_admin((int) $admin['id'], $admin['username']);
log_activity('admin', $admin['username'], 'admin_login', 'Signed into Control Room');

json_response(true, 'Signed in successfully.', [
    'username' => $admin['username'],
    'redirect' => app_url('admin/dashboard.php'),
]);
