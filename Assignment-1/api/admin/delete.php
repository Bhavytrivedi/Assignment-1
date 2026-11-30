<?php
/**
 * Admin Photo Deletion API (Single or Bulk)
 * POST /api/admin/delete.php
 * Deletes database records and unlinks stored image files cleanly.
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
$admin = require_admin_api();

$uuids = $body['photo_uuids'] ?? null;
if (!is_array($uuids)) {
    $uuids = !empty($body['photo_uuid']) ? [$body['photo_uuid']] : [];
}
$validUuids = array_values(array_unique(array_filter(
    $uuids,
    static fn ($u) => is_string($u) && is_valid_uuid($u)
)));

if (count($validUuids) === 0) {
    json_error('Please select at least one valid photo to delete.', 422);
}

$pdo = db();
$placeholders = implode(',', array_fill(0, count($validUuids), '?'));

$findStmt = $pdo->prepare("SELECT id, stored_filename FROM photos WHERE photo_uuid IN ({$placeholders})");
$findStmt->execute($validUuids);
$rows = $findStmt->fetchAll();

if (count($rows) === 0) {
    json_error('Matching photos were not found.', 404);
}

$delStmt = $pdo->prepare("DELETE FROM photos WHERE photo_uuid IN ({$placeholders})");
$delStmt->execute($validUuids);
$deletedCount = $delStmt->rowCount();

foreach ($rows as $row) {
    delete_stored_photo_file($row['stored_filename']);
}

bump_slideshow_version();
log_activity('admin', $admin['username'], 'deleted_photos', "Permanently deleted {$deletedCount} photo(s)");

json_response(true, "Deleted {$deletedCount} photo(s) permanently.", [
    'deleted_count' => $deletedCount,
]);
