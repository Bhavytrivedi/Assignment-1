<?php
/**
 * Admin Dashboard Statistics & Recent Activity API
 * GET /api/admin/stats.php
 */

require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/database.php';
require_once dirname(__DIR__, 2) . '/includes/helpers.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

send_security_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed.', 405);
}

require_admin_api();

$pdo = db();

$photoStats = $pdo->query(
    "SELECT
        COUNT(*) AS total_photos,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_photos,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved_photos,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_photos,
        SUM(CASE WHEN status = 'hidden' THEN 1 ELSE 0 END) AS hidden_photos,
        SUM(CASE WHEN DATE(uploaded_at) = CURDATE() THEN 1 ELSE 0 END) AS today_uploads
     FROM photos"
)->fetch() ?: [];

$visitorStats = $pdo->query(
    "SELECT
        COUNT(*) AS total_visitors,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_visitors,
        SUM(CASE WHEN TIMESTAMPDIFF(MINUTE, created_at, last_visit) >= 1 OR (SELECT COUNT(*) FROM photos p WHERE p.visitor_id = visitors.id) > 1 THEN 1 ELSE 0 END) AS returning_visitors
     FROM visitors"
)->fetch() ?: [];

$activeEventsCount = (int) $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'active'")->fetchColumn();

$recentPhotos = $pdo->query(
    "SELECT p.photo_uuid, p.original_filename, p.caption, p.status, p.consent, p.uploaded_at,
            v.name AS visitor_name, e.name AS event_name
     FROM photos p
     INNER JOIN visitors v ON v.id = p.visitor_id
     LEFT JOIN events e ON e.id = p.event_id
     ORDER BY p.uploaded_at DESC, p.id DESC
     LIMIT 6"
)->fetchAll();

foreach ($recentPhotos as &$p) {
    $p['url'] = app_url('photo.php?id=' . $p['photo_uuid']);
    $p['consent'] = (bool) $p['consent'];
}
unset($p);

$recentLogs = $pdo->query(
    'SELECT actor_type, actor_label, action, details, created_at
     FROM activity_logs
     ORDER BY id DESC
     LIMIT 10'
)->fetchAll();

json_response(true, 'Dashboard stats loaded.', [
    'stats' => [
        'total_visitors' => (int) ($visitorStats['total_visitors'] ?? 0),
        'active_visitors' => (int) ($visitorStats['active_visitors'] ?? 0),
        'returning_visitors' => (int) ($visitorStats['returning_visitors'] ?? 0),
        'total_photos' => (int) ($photoStats['total_photos'] ?? 0),
        'pending_photos' => (int) ($photoStats['pending_photos'] ?? 0),
        'approved_photos' => (int) ($photoStats['approved_photos'] ?? 0),
        'rejected_photos' => (int) ($photoStats['rejected_photos'] ?? 0),
        'hidden_photos' => (int) ($photoStats['hidden_photos'] ?? 0),
        'today_uploads' => (int) ($photoStats['today_uploads'] ?? 0),
        'active_events' => $activeEventsCount,
    ],
    'slideshow' => get_slideshow_settings(),
    'recent_photos' => $recentPhotos,
    'recent_logs' => $recentLogs,
]);
