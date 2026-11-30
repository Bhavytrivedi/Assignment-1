<?php
/**
 * Secure Photo Delivery Endpoint.
 * Serves images from protected storage/uploads/ only after verifying:
 * - Photo exists and valid UUID
 * - Access rights: (approved + consent) OR valid owning visitor token OR authenticated admin
 * - Optional ?download=1 forces safe attachment filename
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$photoUuid = $_GET['id'] ?? '';
if (!is_valid_uuid($photoUuid)) {
    http_response_code(400);
    exit('Invalid photo reference.');
}

$stmt = db()->prepare(
    'SELECT p.stored_filename, p.original_filename, p.mime_type, p.file_size,
            p.status, p.consent, p.visitor_id
     FROM photos p
     WHERE p.photo_uuid = :uuid
     LIMIT 1'
);
$stmt->execute([':uuid' => $photoUuid]);
$photo = $stmt->fetch();

if (!$photo) {
    http_response_code(404);
    exit('Photo not found.');
}

$isPublicVisible = ($photo['status'] === 'approved' && (int) $photo['consent'] === 1);
$isAdmin = is_admin_logged_in();
$isOwner = false;

if (!$isPublicVisible && !$isAdmin) {
    $visitor = find_visitor_from_request();
    if ($visitor !== null && (int) $visitor['id'] === (int) $photo['visitor_id']) {
        $isOwner = true;
    }
}

if (!$isPublicVisible && !$isAdmin && !$isOwner) {
    http_response_code(403);
    exit('Access denied.');
}

$safeFilename = basename((string) $photo['stored_filename']);
$filePath = STORAGE_UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeFilename;

if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit('Image file unavailable.');
}

$mime = array_key_exists($photo['mime_type'], ALLOWED_IMAGE_MIMES)
    ? $photo['mime_type']
    : 'application/octet-stream';

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . (string) filesize($filePath));
header('Cache-Control: private, max-age=300');

if (!empty($_GET['download']) && $_GET['download'] === '1') {
    $ext = ALLOWED_IMAGE_MIMES[$mime] ?? 'jpg';
    $downloadName = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) $photo['original_filename']);
    if ($downloadName === '' || !str_contains($downloadName, '.')) {
        $downloadName = 'mementowall-' . $photoUuid . '.' . $ext;
    }
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
} else {
    header('Content-Disposition: inline; filename="' . $safeFilename . '"');
}

readfile($filePath);
exit;
