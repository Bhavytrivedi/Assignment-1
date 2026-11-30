<?php
/**
 * Domain Functions for Visitors, Photos, Events, Slideshow Settings, and Logs.
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helpers.php';

function log_activity(string $actorType, string $actorLabel, string $action, ?string $details = null): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO activity_logs (actor_type, actor_label, action, details)
             VALUES (:actor_type, :actor_label, :action, :details)'
        );
        $stmt->execute([
            ':actor_type' => $actorType,
            ':actor_label' => mb_substr($actorLabel, 0, 80, 'UTF-8'),
            ':action' => mb_substr($action, 0, 60, 'UTF-8'),
            ':details' => $details !== null ? mb_substr($details, 0, 255, 'UTF-8') : null,
        ]);
    } catch (Throwable $e) {
        error_log('Activity log insert failed: ' . $e->getMessage());
    }
}

function get_slideshow_settings(): array
{
    $pdo = db();
    $row = $pdo->query('SELECT * FROM slideshow_settings WHERE id = 1 LIMIT 1')->fetch();

    if (!$row) {
        $pdo->exec(
            "INSERT IGNORE INTO slideshow_settings (id, mode, theme, photo_duration, transition, show_names, show_captions, shuffle, loop_on, celebrate_new, events_enabled, status, command_seq, version)
             VALUES (1, 'cinematic', 'midnight', 10, 'fade', 1, 1, 0, 1, 1, 1, 'playing', 0, 1)"
        );
        $row = $pdo->query('SELECT * FROM slideshow_settings WHERE id = 1 LIMIT 1')->fetch();
    }

    return [
        'mode' => in_array($row['mode'] ?? '', VALID_MODES, true) ? $row['mode'] : 'cinematic',
        'theme' => array_key_exists($row['theme'] ?? '', VALID_THEMES) ? $row['theme'] : 'midnight',
        'photo_duration' => max(3, min(60, (int) ($row['photo_duration'] ?? DEFAULT_SLIDESHOW_DURATION))),
        'transition' => in_array($row['transition'] ?? '', VALID_TRANSITIONS, true) ? $row['transition'] : 'fade',
        'show_names' => (bool) ($row['show_names'] ?? 1),
        'show_captions' => (bool) ($row['show_captions'] ?? 1),
        'shuffle' => (bool) ($row['shuffle'] ?? 0),
        'loop_on' => (bool) ($row['loop_on'] ?? 1),
        'celebrate_new' => (bool) ($row['celebrate_new'] ?? 1),
        'events_enabled' => (bool) ($row['events_enabled'] ?? 1),
        'status' => ($row['status'] ?? 'playing') === 'paused' ? 'paused' : 'playing',
        'command_action' => $row['command_action'] ?? null,
        'command_seq' => (int) ($row['command_seq'] ?? 0),
        'version' => (int) ($row['version'] ?? 1),
    ];
}

function bump_slideshow_version(): void
{
    db()->exec('UPDATE slideshow_settings SET version = version + 1 WHERE id = 1');
}

function get_active_events(): array
{
    $stmt = db()->query(
        "SELECT event_uuid, name, description, theme, start_date, end_date, status
         FROM events
         WHERE status = 'active'
         ORDER BY start_date ASC, created_at DESC"
    );
    return $stmt->fetchAll();
}

function resolve_effective_theme(?array $settings = null): string
{
    $settings = $settings ?? get_slideshow_settings();
    return $settings['theme'];
}

function find_visitor_by_token(?string $rawToken): ?array
{
    if (!is_valid_token_format($rawToken)) {
        return null;
    }

    $hash = hash_visitor_token(strtolower($rawToken));
    $stmt = db()->prepare(
        "SELECT id, visitor_uuid, name, status, created_at, last_visit
         FROM visitors
         WHERE token_hash = :hash AND status = 'active'
         LIMIT 1"
    );
    $stmt->execute([':hash' => $hash]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function find_visitor_from_request(): ?array
{
    $candidates = [
        $_GET['token'] ?? null,
        $_POST['visitor_token'] ?? null,
        $_SERVER['HTTP_X_VISITOR_TOKEN'] ?? null,
        $_COOKIE[VISITOR_COOKIE_NAME] ?? null,
    ];

    foreach ($candidates as $candidate) {
        if (is_string($candidate) && is_valid_token_format($candidate)) {
            $visitor = find_visitor_by_token($candidate);
            if ($visitor !== null) {
                $visitor['raw_token'] = strtolower($candidate);
                return $visitor;
            }
        }
    }

    return null;
}

function get_visitor_stats(int $visitorId): array
{
    $stmt = db()->prepare(
        "SELECT
            COUNT(*) AS total_photos,
            SUM(CASE WHEN status = 'approved' AND consent = 1 THEN 1 ELSE 0 END) AS approved_photos,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_photos
         FROM photos
         WHERE visitor_id = :vid"
    );
    $stmt->execute([':vid' => $visitorId]);
    $counts = $stmt->fetch() ?: [];

    return [
        'total_photos' => (int) ($counts['total_photos'] ?? 0),
        'approved_photos' => (int) ($counts['approved_photos'] ?? 0),
        'pending_photos' => (int) ($counts['pending_photos'] ?? 0),
    ];
}

function delete_stored_photo_file(string $storedFilename): void
{
    $safeName = basename($storedFilename);
    if ($safeName === '' || $safeName === '.' || $safeName === '..') {
        return;
    }
    $path = STORAGE_UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (is_file($path)) {
        @unlink($path);
    }
}

function validate_uploaded_image(array $file): array
{
    $errCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($errCode !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds the server upload limit.',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds the form size limit.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temporary upload folder is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to save uploaded file on server.',
            UPLOAD_ERR_EXTENSION => 'Upload was stopped by a PHP extension.',
        ];
        return ['ok' => false, 'error' => $messages[$errCode] ?? 'Unknown upload error.'];
    }

    $tmpPath = $file['tmp_name'] ?? '';
    if (!is_string($tmpPath) || $tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'Invalid upload source.'];
    }

    $size = filesize($tmpPath);
    if ($size === false || $size <= 0) {
        return ['ok' => false, 'error' => 'Uploaded file is empty.'];
    }
    if ($size > MAX_FILE_SIZE_BYTES) {
        return ['ok' => false, 'error' => 'Photo exceeds maximum size of ' . format_bytes(MAX_FILE_SIZE_BYTES) . '.'];
    }

    // Extension allowlist check (never trust extension alone, but enforce allowlist)
    $origName = (string) ($file['name'] ?? 'photo');
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_EXTENSIONS, true)) {
        return ['ok' => false, 'error' => 'Unsupported file extension. Allowed: JPG, JPEG, PNG, WEBP.'];
    }

    // Real MIME inspection via fileinfo magic bytes
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo !== false ? finfo_file($finfo, $tmpPath) : false;
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    if (!is_string($detectedMime) || !array_key_exists($detectedMime, ALLOWED_IMAGE_MIMES)) {
        return ['ok' => false, 'error' => 'File content does not match a supported image format (JPG, PNG, WEBP).'];
    }

    // Verify image header & dimensions with getimagesize()
    $imgInfo = @getimagesize($tmpPath);
    if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
        return ['ok' => false, 'error' => 'Image appears corrupted or unreadable.'];
    }

    $infoMime = $imgInfo['mime'] ?? '';
    if ($infoMime !== $detectedMime) {
        return ['ok' => false, 'error' => 'Image header verification failed.'];
    }

    return [
        'ok' => true,
        'mime' => $detectedMime,
        'extension' => ALLOWED_IMAGE_MIMES[$detectedMime],
        'size' => (int) $size,
        'width' => (int) $imgInfo[0],
        'height' => (int) $imgInfo[1],
        'original_name' => mb_substr(basename($origName), 0, 255, 'UTF-8'),
    ];
}
