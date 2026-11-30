<?php
/**
 * Admin Visitor Management API
 * GET  /api/admin/visitors.php?q=...&uuid=...
 * POST /api/admin/visitors.php -> revoke | activate | delete_visitor
 */

require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/database.php';
require_once dirname(__DIR__, 2) . '/includes/helpers.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

send_security_headers();
$admin = require_admin_api();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $detailUuid = trim((string) ($_GET['uuid'] ?? ''));
    if ($detailUuid !== '') {
        if (!is_valid_uuid($detailUuid)) {
            json_error('Invalid visitor UUID.', 422);
        }
        $vStmt = db()->prepare(
            'SELECT id, visitor_uuid, name, status, created_at, last_visit
             FROM visitors WHERE visitor_uuid = :uuid LIMIT 1'
        );
        $vStmt->execute([':uuid' => $detailUuid]);
        $visitor = $vStmt->fetch();
        if (!$visitor) {
            json_error('Visitor not found.', 404);
        }

        $pStmt = db()->prepare(
            'SELECT p.photo_uuid, p.original_filename, p.caption, p.status, p.consent, p.uploaded_at, e.name AS event_name
             FROM photos p
             LEFT JOIN events e ON e.id = p.event_id
             WHERE p.visitor_id = :vid
             ORDER BY p.uploaded_at DESC'
        );
        $pStmt->execute([':vid' => (int) $visitor['id']]);
        $photos = $pStmt->fetchAll();
        foreach ($photos as &$p) {
            $p['url'] = app_url('photo.php?id=' . $p['photo_uuid']);
            $p['consent'] = (bool) $p['consent'];
        }
        unset($p);

        json_response(true, 'Visitor details loaded.', [
            'visitor' => [
                'visitor_uuid' => $visitor['visitor_uuid'],
                'name' => $visitor['name'],
                'status' => $visitor['status'],
                'created_at' => $visitor['created_at'],
                'last_visit' => $visitor['last_visit'],
            ],
            'photos' => $photos,
        ]);
    }

    $q = trim((string) ($_GET['q'] ?? ''));
    $params = [];
    $where = '1=1';
    if ($q !== '') {
        $where = '(v.name LIKE :q1 OR v.visitor_uuid LIKE :q2)';
        $params[':q1'] = '%' . $q . '%';
        $params[':q2'] = '%' . $q . '%';
    }

    $stmt = db()->prepare(
        "SELECT v.visitor_uuid, v.name, v.status, v.created_at, v.last_visit,
                COUNT(p.id) AS total_photos,
                SUM(CASE WHEN p.status = 'approved' THEN 1 ELSE 0 END) AS approved_photos,
                SUM(CASE WHEN p.status = 'pending' THEN 1 ELSE 0 END) AS pending_photos
         FROM visitors v
         LEFT JOIN photos p ON p.visitor_id = v.id
         WHERE {$where}
         GROUP BY v.id
         ORDER BY v.last_visit DESC
         LIMIT 200"
    );
    $stmt->execute($params);
    $visitors = $stmt->fetchAll();

    foreach ($visitors as &$v) {
        $v['total_photos'] = (int) $v['total_photos'];
        $v['approved_photos'] = (int) $v['approved_photos'];
        $v['pending_photos'] = (int) $v['pending_photos'];
    }
    unset($v);

    json_response(true, 'Visitors loaded.', [
        'visitors' => $visitors,
        'count' => count($visitors),
    ]);
}

if ($method === 'POST') {
    $body = read_json_body();
    require_csrf_api($body);

    $action = (string) ($body['action'] ?? '');
    $uuid = (string) ($body['visitor_uuid'] ?? '');

    if (!is_valid_uuid($uuid)) {
        json_error('Invalid visitor UUID.', 422);
    }

    $pdo = db();
    $vStmt = $pdo->prepare('SELECT id, name FROM visitors WHERE visitor_uuid = :uuid LIMIT 1');
    $vStmt->execute([':uuid' => $uuid]);
    $visitor = $vStmt->fetch();
    if (!$visitor) {
        json_error('Visitor not found.', 404);
    }

    if ($action === 'revoke' || $action === 'activate') {
        $newStatus = $action === 'revoke' ? 'revoked' : 'active';
        $upd = $pdo->prepare('UPDATE visitors SET status = :status WHERE id = :id');
        $upd->execute([':status' => $newStatus, ':id' => (int) $visitor['id']]);
        bump_slideshow_version();
        log_activity('admin', $admin['username'], 'visitor_' . $newStatus, "Visitor {$visitor['name']} set to {$newStatus}");

        json_response(true, "Visitor token status updated to {$newStatus}.", ['status' => $newStatus]);
    }

    if ($action === 'delete_visitor') {
        $pStmt = $pdo->prepare('SELECT stored_filename FROM photos WHERE visitor_id = :vid');
        $pStmt->execute([':vid' => (int) $visitor['id']]);
        $files = $pStmt->fetchAll();

        $del = $pdo->prepare('DELETE FROM visitors WHERE id = :id');
        $del->execute([':id' => (int) $visitor['id']]);

        foreach ($files as $f) {
            delete_stored_photo_file($f['stored_filename']);
        }
        bump_slideshow_version();
        log_activity('admin', $admin['username'], 'deleted_visitor', "Deleted visitor {$visitor['name']} and " . count($files) . ' photo(s)');

        json_response(true, 'Visitor and all associated photos permanently deleted.', []);
    }

    json_error('Unsupported visitor action.', 400);
}

json_error('Method not allowed.', 405);
