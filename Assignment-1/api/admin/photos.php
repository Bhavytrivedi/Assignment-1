<?php
/**
 * Admin Photo Moderation Listing API
 * GET /api/admin/photos.php?status=...&event=...&q=...
 */

require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/database.php';
require_once dirname(__DIR__, 2) . '/includes/helpers.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

send_security_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed.', 405);
}

require_admin_api();

$status = trim((string) ($_GET['status'] ?? 'all'));
$eventUuid = trim((string) ($_GET['event'] ?? ''));
$search = trim((string) ($_GET['q'] ?? ''));

$conditions = ['1=1'];
$params = [];

if ($status !== 'all' && in_array($status, VALID_PHOTO_STATUSES, true)) {
    $conditions[] = 'p.status = :status';
    $params[':status'] = $status;
}

if ($eventUuid !== '' && is_valid_uuid($eventUuid)) {
    $conditions[] = 'e.event_uuid = :event_uuid';
    $params[':event_uuid'] = $eventUuid;
}

if ($search !== '') {
    $conditions[] = '(v.name LIKE :q1 OR p.caption LIKE :q2 OR p.original_filename LIKE :q3)';
    $like = '%' . $search . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}

$whereSql = implode(' AND ', $conditions);
$stmt = db()->prepare(
    "SELECT p.photo_uuid, p.original_filename, p.mime_type, p.file_size, p.caption,
            p.consent, p.consent_at, p.status, p.uploaded_at, p.approved_at,
            v.visitor_uuid, v.name AS visitor_name, v.status AS visitor_status,
            e.event_uuid, e.name AS event_name
     FROM photos p
     INNER JOIN visitors v ON v.id = p.visitor_id
     LEFT JOIN events e ON e.id = p.event_id
     WHERE {$whereSql}
     ORDER BY CASE WHEN p.status = 'pending' THEN 0 ELSE 1 END, p.uploaded_at DESC, p.id DESC
     LIMIT 300"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$photos = array_map(static function (array $row): array {
    return [
        'photo_uuid' => $row['photo_uuid'],
        'original_filename' => $row['original_filename'],
        'mime_type' => $row['mime_type'],
        'file_size' => (int) $row['file_size'],
        'file_size_label' => format_bytes((int) $row['file_size']),
        'caption' => $row['caption'],
        'consent' => (bool) $row['consent'],
        'consent_at' => $row['consent_at'],
        'status' => $row['status'],
        'uploaded_at' => $row['uploaded_at'],
        'approved_at' => $row['approved_at'],
        'visitor_uuid' => $row['visitor_uuid'],
        'visitor_name' => $row['visitor_name'],
        'visitor_status' => $row['visitor_status'],
        'event_uuid' => $row['event_uuid'],
        'event_name' => $row['event_name'],
        'url' => app_url('photo.php?id=' . $row['photo_uuid']),
    ];
}, $rows);

json_response(true, 'Admin photos retrieved.', [
    'photos' => $photos,
    'count' => count($photos),
]);
