<?php
/**
 * Admin Event Management API
 * GET  /api/admin/events.php
 * POST /api/admin/events.php -> create | update | toggle | delete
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
    $stmt = db()->query(
        "SELECT e.event_uuid, e.name, e.description, e.theme, e.start_date, e.end_date, e.status, e.created_at,
                COUNT(p.id) AS photo_count
         FROM events e
         LEFT JOIN photos p ON p.event_id = e.id
         GROUP BY e.id
         ORDER BY CASE WHEN e.status = 'active' THEN 0 ELSE 1 END, e.created_at DESC"
    );
    $events = $stmt->fetchAll();
    foreach ($events as &$ev) {
        $ev['photo_count'] = (int) $ev['photo_count'];
    }
    unset($ev);

    json_response(true, 'Events loaded.', [
        'events' => $events,
        'themes' => VALID_THEMES,
    ]);
}

if ($method === 'POST') {
    $body = read_json_body();
    require_csrf_api($body);
    $action = (string) ($body['action'] ?? 'create');

    if ($action === 'create' || $action === 'update') {
        $name = mb_substr(trim((string) ($body['name'] ?? '')), 0, 120, 'UTF-8');
        $description = mb_substr(trim((string) ($body['description'] ?? '')), 0, 500, 'UTF-8');
        $theme = (string) ($body['theme'] ?? 'midnight');
        $startDate = trim((string) ($body['start_date'] ?? '')) ?: null;
        $endDate = trim((string) ($body['end_date'] ?? '')) ?: null;
        $status = ($body['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if (mb_strlen($name, 'UTF-8') < 2) {
            json_error('Event name must be at least 2 characters.', 422);
        }
        if (!array_key_exists($theme, VALID_THEMES)) {
            json_error('Invalid event theme selected.', 422);
        }

        if ($action === 'create') {
            $uuid = generate_uuid_v4();
            $stmt = db()->prepare(
                'INSERT INTO events (event_uuid, name, description, theme, start_date, end_date, status)
                 VALUES (:uuid, :name, :desc, :theme, :start_date, :end_date, :status)'
            );
            $stmt->execute([
                ':uuid' => $uuid,
                ':name' => $name,
                ':desc' => $description !== '' ? $description : null,
                ':theme' => $theme,
                ':start_date' => $startDate,
                ':end_date' => $endDate,
                ':status' => $status,
            ]);
            bump_slideshow_version();
            log_activity('admin', $admin['username'], 'created_event', $name);

            json_response(true, 'Event created successfully.', ['event_uuid' => $uuid], 201);
        }

        $uuid = (string) ($body['event_uuid'] ?? '');
        if (!is_valid_uuid($uuid)) {
            json_error('Invalid event UUID.', 422);
        }

        $stmt = db()->prepare(
            'UPDATE events
             SET name = :name, description = :desc, theme = :theme, start_date = :start_date, end_date = :end_date, status = :status
             WHERE event_uuid = :uuid'
        );
        $stmt->execute([
            ':name' => $name,
            ':desc' => $description !== '' ? $description : null,
            ':theme' => $theme,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':status' => $status,
            ':uuid' => $uuid,
        ]);
        bump_slideshow_version();
        log_activity('admin', $admin['username'], 'updated_event', $name);

        json_response(true, 'Event updated successfully.', ['event_uuid' => $uuid]);
    }

    if ($action === 'toggle') {
        $uuid = (string) ($body['event_uuid'] ?? '');
        if (!is_valid_uuid($uuid)) {
            json_error('Invalid event UUID.', 422);
        }
        $stmt = db()->prepare(
            "UPDATE events SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE event_uuid = :uuid"
        );
        $stmt->execute([':uuid' => $uuid]);
        bump_slideshow_version();
        log_activity('admin', $admin['username'], 'toggled_event', $uuid);
        json_response(true, 'Event status updated.', []);
    }

    if ($action === 'delete') {
        $uuid = (string) ($body['event_uuid'] ?? '');
        if (!is_valid_uuid($uuid)) {
            json_error('Invalid event UUID.', 422);
        }
        $stmt = db()->prepare('DELETE FROM events WHERE event_uuid = :uuid');
        $stmt->execute([':uuid' => $uuid]);
        bump_slideshow_version();
        log_activity('admin', $admin['username'], 'deleted_event', $uuid);
        json_response(true, 'Event deleted (existing photos remain preserved without event tag).', []);
    }

    json_error('Unsupported event action.', 400);
}

json_error('Method not allowed.', 405);
