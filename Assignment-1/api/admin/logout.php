<?php
/**
 * Admin Logout API
 * POST /api/admin/logout.php
 */

require_once dirname(__DIR__, 2) . '/includes/config.php';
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
$admin = require_admin_api();

log_activity('admin', $admin['username'], 'admin_logout', 'Signed out of Control Room');
logout_admin();

json_response(true, 'Signed out.', [
    'redirect' => app_url('admin/login.php'),
]);
