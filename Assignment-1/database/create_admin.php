<?php
/**
 * CLI-only utility to create or update an admin account safely.
 * Usage: php database/create_admin.php <username> <password>
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be executed from the command line.');
}

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';

if ($argc < 3) {
    fwrite(STDERR, "Usage: php database/create_admin.php <username> <password>\n");
    exit(1);
}

$username = trim($argv[1]);
$password = $argv[2];

if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
    fwrite(STDERR, "Error: Username must be 3-50 alphanumeric/underscore/dot/hyphen characters.\n");
    exit(1);
}

if (strlen($password) < 8) {
    fwrite(STDERR, "Error: Password must be at least 8 characters long.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$pdo = db();

$stmt = $pdo->prepare(
    'INSERT INTO admin_users (username, password_hash)
     VALUES (:username, :hash)
     ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)'
);
$stmt->execute([
    ':username' => $username,
    ':hash' => $hash,
]);

fwrite(STDOUT, "Admin user '{$username}' configured successfully.\n");
