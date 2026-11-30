<?php
/**
 * Visitor Memory Passport API
 * GET  /api/visitors.php?token=... -> Retrieve visitor passport summary
 * POST /api/visitors.php -> Regenerate or revoke visitor token (requires CSRF + valid token)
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
        json_error('No active Memory Passport found for that token.', 404);
    }

    $stats = get_visitor_stats((int) $visitor['id']);
    $rawToken = $visitor['raw_token'];

    json_response(true, 'Memory Passport loaded.', [
        'visitor' => [
            'visitor_uuid' => $visitor['visitor_uuid'],
            'name' => $visitor['name'],
            'created_at' => $visitor['created_at'],
            'last_visit' => $visitor['last_visit'],
            'total_photos' => $stats['total_photos'],
            'approved_photos' => $stats['approved_photos'],
            'pending_photos' => $stats['pending_photos'],
            'passport_url' => app_url('visitor-pass.php?token=' . $rawToken),
            'memories_url' => app_url('memories.php?token=' . $rawToken),
        ],
    ]);
}

if ($method === 'POST') {
    $body = read_json_body();
    require_csrf_api($body);

    $action = (string) ($body['action'] ?? $_POST['action'] ?? '');
    $rawToken = (string) ($body['token'] ?? $_POST['token'] ?? ($_COOKIE[VISITOR_COOKIE_NAME] ?? ''));
    $visitor = find_visitor_by_token($rawToken);

    if ($visitor === null) {
        json_error('Invalid or revoked visitor token.', 404);
    }

    if ($action === 'regenerate') {
        $newToken = generate_visitor_token();
        $newHash = hash_visitor_token($newToken);

        $stmt = db()->prepare('UPDATE visitors SET token_hash = :hash, last_visit = NOW() WHERE id = :id');
        $stmt->execute([
            ':hash' => $newHash,
            ':id' => (int) $visitor['id'],
        ]);

        set_visitor_cookie($newToken);
        log_activity('visitor', $visitor['name'], 'regenerated_token', 'Visitor rotated their Memory Passport token');

        json_response(true, 'Your Memory Passport token has been regenerated. Please save your new pass.', [
            'token' => $newToken,
            'passport_url' => app_url('visitor-pass.php?token=' . $newToken),
            'memories_url' => app_url('memories.php?token=' . $newToken),
        ]);
    }

    if ($action === 'revoke') {
        $stmt = db()->prepare("UPDATE visitors SET status = 'revoked' WHERE id = :id");
        $stmt->execute([':id' => (int) $visitor['id']]);
        clear_visitor_cookie();
        bump_slideshow_version();
        log_activity('visitor', $visitor['name'], 'revoked_token', 'Visitor revoked their Memory Passport');

        json_response(true, 'Your Memory Passport token has been revoked.', []);
    }

    if ($action === 'forget_browser') {
        clear_visitor_cookie();
        json_response(true, 'Browser session cleared. You can return anytime using your Memory Passport link.', []);
    }

    json_error('Unsupported action.', 400);
}

json_error('Method not allowed.', 405);
