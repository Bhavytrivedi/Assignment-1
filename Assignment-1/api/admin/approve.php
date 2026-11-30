<?php
/**
 * Admin Photo Approval Shortcut API (Single or Bulk)
 * POST /api/admin/approve.php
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
    json_error('Please select at least one valid photo.', 422);
}

$placeholders = implode(',', array_fill(0, count($validUuids), '?'));
$stmt = db()->prepare(
    "UPDATE photos SET status = 'approved', approved_at = NOW()
     WHERE photo_uuid IN ({$placeholders}) AND consent = 1"
);
$stmt->execute($validUuids);
$affected = $stmt->rowCount();

bump_slideshow_version();
log_activity('admin', $admin['username'], 'approved_photos', "Approved {$affected} photo(s)");

json_response(true, "Approved {$affected} photo(s) for the Live Memory Wall.", [
    'approved_count' => $affected,
]);
