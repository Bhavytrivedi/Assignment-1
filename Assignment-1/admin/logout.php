<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $admin = current_admin();
    if ($admin !== null) {
        log_activity('admin', $admin['username'], 'admin_logout', 'Signed out via form');
    }
    logout_admin();
}

header('Location: ' . app_url('admin/login.php'));
exit;
