<?php
/**
 * Public Slideshow Photos API
 * GET /api/photos.php
 * Returns approved, consented photos only. Supports ?event=<event_uuid> and ?since_id=<num>.
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/functions.php';

send_security_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed.', 405);
}

$eventUuid = trim((string) ($_GET['event'] ?? ''));
$params = [];
$where = "p.status = 'approved' AND p.consent = 1 AND v.status = 'active'";

if ($eventUuid !== '') {
    if (!is_valid_uuid($eventUuid)) {
        json_error('Invalid event filter.', 422);
    }
    $where .= ' AND e.event_uuid = :event_uuid';
    $params[':event_uuid'] = $eventUuid;
}

$sql = "
    SELECT
        p.id AS seq_id,
        p.photo_uuid,
        p.caption,
        p.uploaded_at,
        p.approved_at,
        v.name AS visitor_name,
        v.visitor_uuid,
        e.name AS event_name,
        e.event_uuid,
        (SELECT COUNT(*) FROM photos p2 WHERE p2.visitor_id = v.id AND p2.status = 'approved' AND p2.consent = 1) AS visitor_memory_count
    FROM photos p
    INNER JOIN visitors v ON v.id = p.visitor_id
    LEFT JOIN events e ON e.id = p.event_id
    WHERE {$where}
    ORDER BY COALESCE(p.approved_at, p.uploaded_at) DESC, p.id DESC
    LIMIT 200
";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$photos = array_map(static function (array $row): array {
    return [
        'seq_id' => (int) $row['seq_id'],
        'photo_uuid' => $row['photo_uuid'],
        'url' => app_url('photo.php?id=' . $row['photo_uuid']),
        'caption' => $row['caption'],
        'visitor_name' => $row['visitor_name'],
        'visitor_memory_count' => (int) $row['visitor_memory_count'],
        'event_name' => $row['event_name'],
        'uploaded_at' => $row['uploaded_at'],
        'approved_at' => $row['approved_at'],
    ];
}, $rows);

$settings = get_slideshow_settings();

json_response(true, 'Approved slideshow photos loaded.', [
    'photos' => $photos,
    'count' => count($photos),
    'settings' => $settings,
]);
