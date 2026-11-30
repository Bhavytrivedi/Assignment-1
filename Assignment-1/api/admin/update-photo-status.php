<?php
/**
 * Admin Photo Status Update API (Single or Bulk)
 * POST /api/admin/update-photo-status.php
 * Body: { photo_uuids: [...], status: "approved"|"rejected"|"hidden"|"pending" }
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

$status = (string) ($body['status'] ?? '');
if (!in_array($status, VALID_PHOTO_STATUSES, true)) {
    json_error('Invalid target photo status.', 422);
}

$uuids = $body['photo_uuids'] ?? null;
if (!is_array($uuids)) {
    $uuids = !empty($body['photo_uuid']) ? [$body['photo_uuid']] : [];
}

$validUuids = array_values(array_unique(array_filter(
    $uuids,
    static fn ($u) => is_string($u) && is_valid_uuid($u)
)));

if (count($validUuids) === 0) {
    json_error('No valid photos selected.', 422);
}

$placeholders = implode(',', array_fill(0, count($validUuids), '?'));
$pdo = db();

// Never approve photos without explicit consent
if ($status === 'approved') {
    $sql = "UPDATE photos
            SET status = ?, approved_at = NOW()
            WHERE photo_uuid IN ({$placeholders}) AND consent = 1";
} else {
    $sql = "UPDATE photos
            SET status = ?, approved_at = NULL
            WHERE photo_uuid IN ({$placeholders})";
}

$stmt = $pdo->prepare($sql);
$stmt->execute(array_merge([$status], $validUuids));
$affected = $stmt->rowCount();

bump_slideshow_version();
log_activity('admin', $admin['username'], 'photo_status_' . $status, "Updated {$affected} photo(s) to {$status}");

json_response(true, "Updated {$affected} photo(s) to {$status}.", [
    'updated_count' => $affected,
    'status' => $status,
]);
