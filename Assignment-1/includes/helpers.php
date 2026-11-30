<?php
/**
 * General Security, Formatting, JSON, and Rate-Limiting Helpers.
 */

require_once __DIR__ . '/config.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_response(bool $success, string $message, array $data = [], int $statusCode = 200): never
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }

    $payload = [
        'success' => $success,
        'message' => $message,
    ];
    if ($data !== [] || $success) {
        $payload['data'] = $data;
    }

    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $statusCode = 400, array $extra = []): never
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
    }
    $payload = array_merge([
        'success' => false,
        'message' => $message,
    ], $extra);

    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function generate_uuid_v4(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function generate_visitor_token(): string
{
    return bin2hex(random_bytes(32)); // 64 hex chars = 256 bits entropy
}

function hash_visitor_token(string $rawToken): string
{
    return hash('sha256', $rawToken);
}

function is_valid_token_format(?string $token): bool
{
    return is_string($token) && (bool) preg_match('/^[a-f0-9]{64}$/i', $token);
}

function is_valid_uuid(?string $uuid): bool
{
    return is_string($uuid) && (bool) preg_match(
        '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
        $uuid
    );
}

function normalize_visitor_name(string $name): string
{
    $clean = preg_replace('/\s+/u', ' ', trim($name)) ?? '';
    return mb_substr($clean, 0, 80, 'UTF-8');
}

function normalize_caption(?string $caption): ?string
{
    if ($caption === null) {
        return null;
    }
    $clean = preg_replace('/\s+/u', ' ', trim($caption)) ?? '';
    if ($clean === '') {
        return null;
    }
    return mb_substr($clean, 0, 240, 'UTF-8');
}

function get_client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

/**
 * Simple file-backed fixed-window rate limiter to protect login & uploads.
 */
function check_rate_limit(string $bucket, int $maxAttempts, int $windowSeconds): bool
{
    if (!is_dir(STORAGE_RATELIMIT_DIR)) {
        @mkdir(STORAGE_RATELIMIT_DIR, 0750, true);
    }

    $key = hash('sha256', $bucket . '|' . get_client_ip());
    $file = STORAGE_RATELIMIT_DIR . DIRECTORY_SEPARATOR . $key . '.json';
    $now = time();

    $fh = @fopen($file, 'c+');
    if ($fh === false) {
        return true; // Fail open if directory isn't writable rather than breaking app
    }

    flock($fh, LOCK_EX);
    $raw = stream_get_contents($fh);
    $records = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
    if (!is_array($records)) {
        $records = [];
    }

    $cutoff = $now - $windowSeconds;
    $records = array_values(array_filter($records, static fn ($ts) => is_int($ts) && $ts > $cutoff));

    if (count($records) >= $maxAttempts) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return false;
    }

    $records[] = $now;
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($records));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);

    return true;
}

function set_visitor_cookie(string $rawToken): void
{
    if (headers_sent()) {
        return;
    }
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    setcookie(VISITOR_COOKIE_NAME, $rawToken, [
        'expires' => time() + (VISITOR_COOKIE_DAYS * 86400),
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clear_visitor_cookie(): void
{
    if (headers_sent()) {
        return;
    }
    setcookie(VISITOR_COOKIE_NAME, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / 1048576, 2) . ' MB';
}

function base_url_path(): string
{
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    // Normalize /admin or /api/admin back to app root
    $scriptDir = preg_replace('#/(api(/admin)?|admin)$#', '', $scriptDir) ?? '';
    return rtrim($scriptDir, '/');
}

function app_url(string $relativePath = ''): string
{
    $base = base_url_path();
    $rel = ltrim($relativePath, '/');
    return ($base === '' ? '' : $base) . '/' . $rel;
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
}
