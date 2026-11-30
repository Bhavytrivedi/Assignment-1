<?php
/**
 * Application Configuration & Constants.
 * Reads optional .env values and falls back to safe XAMPP local defaults.
 */

if (defined('APP_CONFIG_LOADED')) {
    return;
}
define('APP_CONFIG_LOADED', true);

define('APP_ROOT', dirname(__DIR__));
define('STORAGE_UPLOAD_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads');
define('STORAGE_LOG_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs');
define('STORAGE_RATELIMIT_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'ratelimit');

// Load .env file if present without exposing secrets
$envPath = APP_ROOT . DIRECTORY_SEPARATOR . '.env';
$envMap = [];
if (is_file($envPath) && is_readable($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $eqPos));
            $val = trim(substr($trimmed, $eqPos + 1));
            $val = trim($val, "\"'");
            $envMap[$key] = $val;
        }
    }
}

$localConfig = [];
$localConfigPath = __DIR__ . DIRECTORY_SEPARATOR . 'config.local.php';
if (is_file($localConfigPath)) {
    $loaded = require $localConfigPath;
    if (is_array($loaded)) {
        $localConfig = $loaded;
    }
}

function app_env(string $key, mixed $default = null): mixed
{
    global $envMap, $localConfig;
    if (array_key_exists($key, $localConfig)) {
        return $localConfig[$key];
    }
    if (array_key_exists($key, $envMap)) {
        return $envMap[$key];
    }
    $val = getenv($key);
    return ($val !== false) ? $val : $default;
}

define('APP_NAME', (string) app_env('APP_NAME', 'MementoWall'));
define('APP_TAGLINE', (string) app_env('APP_TAGLINE', 'Every visitor becomes part of the story.'));
define('APP_DEBUG', filter_var(app_env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));

define('DB_HOST', (string) app_env('DB_HOST', '127.0.0.1'));
define('DB_PORT', (string) app_env('DB_PORT', '3306'));
define('DB_NAME', (string) app_env('DB_NAME', 'mementowall_db'));
define('DB_USER', (string) app_env('DB_USER', 'root'));
define('DB_PASS', (string) app_env('DB_PASS', ''));

define('MAX_FILE_SIZE_BYTES', max(1048576, (int) app_env('MAX_FILE_SIZE_BYTES', 5242880)));
define('MAX_FILES_PER_SESSION', max(1, min(20, (int) app_env('MAX_FILES_PER_SESSION', 10))));
define('DEFAULT_SLIDESHOW_DURATION', max(3, min(60, (int) app_env('DEFAULT_SLIDESHOW_DURATION', 10))));
define('REQUIRE_APPROVAL', filter_var(app_env('REQUIRE_APPROVAL', 'true'), FILTER_VALIDATE_BOOLEAN));
define('RETENTION_DAYS', max(1, (int) app_env('RETENTION_DAYS', 90)));

define('VISITOR_COOKIE_NAME', 'mw_visitor_token');
define('VISITOR_COOKIE_DAYS', 90);

define('ALLOWED_IMAGE_MIMES', [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
]);

define('ALLOWED_IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp']);

define('VALID_THEMES', [
    'midnight'    => ['label' => 'Midnight',    'tagline' => 'Deep navy & warm gold'],
    'wedding'     => ['label' => 'Wedding',     'tagline' => 'Ivory glow & champagne'],
    'birthday'    => ['label' => 'Birthday',    'tagline' => 'Vibrant coral & violet'],
    'college'     => ['label' => 'College',     'tagline' => 'Electric blue & campus spirit'],
    'corporate'   => ['label' => 'Corporate',   'tagline' => 'Slate clarity & crisp blue'],
    'festival'    => ['label' => 'Festival',    'tagline' => 'Amber warmth & radiant dusk'],
    'celebration' => ['label' => 'Celebration', 'tagline' => 'Starlight gold & royal plum'],
    'minimal'     => ['label' => 'Minimal',     'tagline' => 'Gallery charcoal & clean white'],
]);

define('VALID_MODES', ['cinematic', 'collage', 'grid', 'spotlight']);
define('VALID_TRANSITIONS', ['fade', 'slide', 'zoom']);
define('VALID_PHOTO_STATUSES', ['pending', 'approved', 'rejected', 'hidden']);

// Ensure safe error behavior in non-debug mode
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
if (is_dir(STORAGE_LOG_DIR) && is_writable(STORAGE_LOG_DIR)) {
    ini_set('error_log', STORAGE_LOG_DIR . DIRECTORY_SEPARATOR . 'php-error.log');
}
