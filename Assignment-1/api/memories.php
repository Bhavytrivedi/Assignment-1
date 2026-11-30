<?php
/**
 * Visitor Memories Timeline & Self-Removal API
 * GET  /api/memories.php?token=... -> Visitor's own photos + public approved highlights
 * POST /api/memories.php -> Visitor deletes one of their own photos (action=delete_photo)
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/functions.php';

send_security_headers();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $visitor = find_visitor_from_request();
    if ($visitor === null) {
        json_error('Memory Passport token is required or invalid.', 401);
    }

    $stmt = db()->prepare(
        'SELECT p.photo_uuid, p.original_filename, p.caption, p.status, p.consent,
                p.file_size, p.uploaded_at, p.approved_at, e.name AS event_name
         FROM photos p
         LEFT JOIN events e ON e.id = p.event_id
         WHERE p.visitor_id = :vid
         ORDER BY p.uploaded_at DESC, p.id DESC'
    );
    $stmt->execute([':vid' => (int) $visitor['id']]);
    $rows = $stmt->fetchAll();

    $photos = array_map(static function (array $row) use ($visitor): array {
        $tokenQuery = '&token=' . urlencode($visitor['raw_token']);
        return [
            'photo_uuid' => $row['photo_uuid'],
            'original_filename' => $row['original_filename'],
            'caption' => $row['caption'],
            'status' => $row['status'],
            'consent' => (bool) $row['consent'],
            'file_size' => (int) $row['file_size'],
            'file_size_label' => format_bytes((int) $row['file_size']),
            'event_name' => $row['event_name'],
            'uploaded_at' => $row['uploaded_at'],
            'approved_at' => $row['approved_at'],
            'url' => app_url('photo.php?id=' . $row['photo_uuid'] . $tokenQuery),
            'download_url' => app_url('photo.php?id=' . $row['photo_uuid'] . '&download=1' . $tokenQuery),
        ];
    }, $rows);

    $stats = get_visitor_stats((int) $visitor['id']);

    json_response(true, 'Visitor memories loaded.', [
        'visitor' => [
            'visitor_uuid' => $visitor['visitor_uuid'],
            'name' => $visitor['name'],
            'created_at' => $visitor['created_at'],
            'last_visit' => $visitor['last_visit'],
            'total_photos' => $stats['total_photos'],
            'approved_photos' => $stats['approved_photos'],
            'pending_photos' => $stats['pending_photos'],
        ],
        'photos' => $photos,
    ]);
}

if ($method === 'POST') {
    $body = read_json_body();
    require_csrf_api($body);

    $action = (string) ($body['action'] ?? '');
    $photoUuid = (string) ($body['photo_uuid'] ?? '');
    $rawToken = (string) ($body['token'] ?? ($_COOKIE[VISITOR_COOKIE_NAME] ?? ''));
    $visitor = find_visitor_by_token($rawToken);

    if ($visitor === null) {
        json_error('Valid Memory Passport token required.', 401);
    }

    if ($action !== 'delete_photo' || !is_valid_uuid($photoUuid)) {
        json_error('Invalid removal request.', 422);
    }

    $pdo = db();
    $findStmt = $pdo->prepare(
        'SELECT id, stored_filename, status FROM photos WHERE photo_uuid = :uuid AND visitor_id = :vid LIMIT 1'
    );
    $findStmt->execute([
        ':uuid' => $photoUuid,
        ':vid' => (int) $visitor['id'],
    ]);
    $photo = $findStmt->fetch();

    if (!$photo) {
        json_error('Photo not found under your Memory Passport.', 404);
    }

    $delStmt = $pdo->prepare('DELETE FROM photos WHERE id = :id');
    $delStmt->execute([':id' => (int) $photo['id']]);
    delete_stored_photo_file($photo['stored_filename']);

    if ($photo['status'] === 'approved') {
        bump_slideshow_version();
    }

    log_activity('visitor', $visitor['name'], 'deleted_own_photo', 'Removed photo ' . $photoUuid);

    json_response(true, 'Your photo has been permanently removed.', [
        'photo_uuid' => $photoUuid,
    ]);
}

json_error('Method not allowed.', 405);
