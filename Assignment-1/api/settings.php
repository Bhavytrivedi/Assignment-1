<?php
/**
 * Public Slideshow Settings & Active Event Feed
 * GET /api/settings.php
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/functions.php';

send_security_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed.', 405);
}

$settings = get_slideshow_settings();
$events = $settings['events_enabled'] ? get_active_events() : [];

json_response(true, 'Settings retrieved.', [
    'settings' => $settings,
    'themes' => VALID_THEMES,
    'active_events' => $events,
]);
