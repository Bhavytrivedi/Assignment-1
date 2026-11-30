<?php
/**
 * Admin Slideshow Settings & Remote Control API
 * GET  /api/admin/settings.php
 * POST /api/admin/settings.php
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
    json_response(true, 'Slideshow settings loaded.', [
        'settings' => get_slideshow_settings(),
        'themes' => VALID_THEMES,
    ]);
}

if ($method === 'POST') {
    $body = read_json_body();
    require_csrf_api($body);

    $current = get_slideshow_settings();

    // Handle quick remote command triggers (next, previous, play, pause, celebrate)
    if (!empty($body['command'])) {
        $cmd = (string) $body['command'];
        $allowedCmds = ['play', 'pause', 'next', 'previous', 'celebrate'];
        if (!in_array($cmd, $allowedCmds, true)) {
            json_error('Unsupported slideshow command.', 422);
        }

        $newStatus = $current['status'];
        if ($cmd === 'play') {
            $newStatus = 'playing';
        } elseif ($cmd === 'pause') {
            $newStatus = 'paused';
        }

        $stmt = db()->prepare(
            'UPDATE slideshow_settings
             SET status = :status, command_action = :cmd, command_seq = command_seq + 1, version = version + 1
             WHERE id = 1'
        );
        $stmt->execute([
            ':status' => $newStatus,
            ':cmd' => $cmd,
        ]);

        log_activity('admin', $admin['username'], 'slideshow_command', "Sent command: {$cmd}");
        json_response(true, 'Slideshow command dispatched.', [
            'settings' => get_slideshow_settings(),
        ]);
    }

    $mode = in_array($body['mode'] ?? '', VALID_MODES, true) ? $body['mode'] : $current['mode'];
    $theme = array_key_exists($body['theme'] ?? '', VALID_THEMES) ? $body['theme'] : $current['theme'];
    $duration = isset($body['photo_duration'])
        ? max(3, min(60, (int) $body['photo_duration']))
        : $current['photo_duration'];
    $transition = in_array($body['transition'] ?? '', VALID_TRANSITIONS, true)
        ? $body['transition']
        : $current['transition'];

    $showNames = array_key_exists('show_names', $body) ? (int) (bool) $body['show_names'] : (int) $current['show_names'];
    $showCaptions = array_key_exists('show_captions', $body) ? (int) (bool) $body['show_captions'] : (int) $current['show_captions'];
    $shuffle = array_key_exists('shuffle', $body) ? (int) (bool) $body['shuffle'] : (int) $current['shuffle'];
    $loopOn = array_key_exists('loop_on', $body) ? (int) (bool) $body['loop_on'] : (int) $current['loop_on'];
    $celebrateNew = array_key_exists('celebrate_new', $body) ? (int) (bool) $body['celebrate_new'] : (int) $current['celebrate_new'];
    $eventsEnabled = array_key_exists('events_enabled', $body) ? (int) (bool) $body['events_enabled'] : (int) $current['events_enabled'];
    $status = (($body['status'] ?? $current['status']) === 'paused') ? 'paused' : 'playing';

    $stmt = db()->prepare(
        'UPDATE slideshow_settings SET
            mode = :mode,
            theme = :theme,
            photo_duration = :duration,
            transition = :transition,
            show_names = :show_names,
            show_captions = :show_captions,
            shuffle = :shuffle,
            loop_on = :loop_on,
            celebrate_new = :celebrate_new,
            events_enabled = :events_enabled,
            status = :status,
            version = version + 1
         WHERE id = 1'
    );

    $stmt->execute([
        ':mode' => $mode,
        ':theme' => $theme,
        ':duration' => $duration,
        ':transition' => $transition,
        ':show_names' => $showNames,
        ':show_captions' => $showCaptions,
        ':shuffle' => $shuffle,
        ':loop_on' => $loopOn,
        ':celebrate_new' => $celebrateNew,
        ':events_enabled' => $eventsEnabled,
        ':status' => $status,
    ]);

    log_activity('admin', $admin['username'], 'updated_settings', "Mode={$mode}, Theme={$theme}, Duration={$duration}s");

    json_response(true, 'Slideshow settings saved.', [
        'settings' => get_slideshow_settings(),
    ]);
}

json_error('Method not allowed.', 405);
