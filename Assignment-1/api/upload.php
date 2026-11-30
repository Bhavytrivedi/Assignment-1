<?php
/**
 * Photo Upload & Visitor Identity API
 * POST /api/upload.php
 * Supports new visitors and returning visitors (via token/cookie), multi-photo upload,
 * atomic transactions, strict fileinfo + getimagesize validation, and CSRF verification.
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/functions.php';

send_security_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed. Use POST.', 405);
}

require_csrf_api();

if (!check_rate_limit('upload', 25, 300)) {
    json_error('Too many upload requests. Please wait a few minutes and try again.', 429);
}

// Handle cases where PHP silently drops $_POST/$_FILES due to post_max_size overflow
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    json_error('Upload request exceeds server size limits.', 413);
}

$consentRaw = $_POST['consent'] ?? '';
$consent = filter_var($consentRaw, FILTER_VALIDATE_BOOLEAN);
if (!$consent) {
    json_error('Display consent is required before uploading photos.', 422);
}

$caption = normalize_caption($_POST['caption'] ?? null);
$requestedToken = $_POST['visitor_token'] ?? ($_COOKIE[VISITOR_COOKIE_NAME] ?? null);
$visitorNameInput = normalize_visitor_name((string) ($_POST['visitor_name'] ?? ''));

$settings = get_slideshow_settings();
$eventId = null;
$eventUuid = trim((string) ($_POST['event_uuid'] ?? ''));
$selectedEventName = null;

if ($settings['events_enabled'] && $eventUuid !== '') {
    if (!is_valid_uuid($eventUuid)) {
        json_error('Invalid event selection.', 422);
    }
    $evStmt = db()->prepare("SELECT id, name FROM events WHERE event_uuid = :uuid AND status = 'active' LIMIT 1");
    $evStmt->execute([':uuid' => $eventUuid]);
    $eventRow = $evStmt->fetch();
    if (!$eventRow) {
        json_error('Selected event is no longer active.', 422);
    }
    $eventId = (int) $eventRow['id'];
    $selectedEventName = $eventRow['name'];
}

// Normalize $_FILES['photos'] array
if (empty($_FILES['photos'])) {
    json_error('Please select at least one photo to upload.', 422);
}

$rawFiles = $_FILES['photos'];
$normalizedFiles = [];
if (is_array($rawFiles['name'])) {
    $count = count($rawFiles['name']);
    for ($i = 0; $i < $count; $i++) {
        if (($rawFiles['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $normalizedFiles[] = [
            'name' => $rawFiles['name'][$i],
            'type' => $rawFiles['type'][$i] ?? '',
            'tmp_name' => $rawFiles['tmp_name'][$i] ?? '',
            'error' => $rawFiles['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $rawFiles['size'][$i] ?? 0,
        ];
    }
} else {
    if (($rawFiles['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $normalizedFiles[] = $rawFiles;
    }
}

if (count($normalizedFiles) === 0) {
    json_error('Please select at least one valid photo.', 422);
}

if (count($normalizedFiles) > MAX_FILES_PER_SESSION) {
    json_error('You can upload at most ' . MAX_FILES_PER_SESSION . ' photos per session.', 422);
}

// Identify returning visitor or require name for new visitor
$existingVisitor = null;
if (is_string($requestedToken) && trim($requestedToken) !== '') {
    $existingVisitor = find_visitor_by_token($requestedToken);
}

if ($existingVisitor === null && mb_strlen($visitorNameInput, 'UTF-8') < 2) {
    json_error('Please enter your name (at least 2 characters).', 422);
}

if (!is_dir(STORAGE_UPLOAD_DIR)) {
    @mkdir(STORAGE_UPLOAD_DIR, 0750, true);
}
if (!is_writable(STORAGE_UPLOAD_DIR)) {
    json_error('Upload storage is not writable on the server.', 500);
}

// Validate every file before committing DB or storing permanently
$validatedItems = [];
$rejectedItems = [];

foreach ($normalizedFiles as $idx => $file) {
    $check = validate_uploaded_image($file);
    if (!$check['ok']) {
        $rejectedItems[] = [
            'file' => mb_substr(basename((string) ($file['name'] ?? 'Photo #' . ($idx + 1))), 0, 120, 'UTF-8'),
            'reason' => $check['error'],
        ];
        continue;
    }

    $photoUuid = generate_uuid_v4();
    $storedFilename = $photoUuid . '.' . $check['extension'];
    $validatedItems[] = [
        'tmp_name' => $file['tmp_name'],
        'photo_uuid' => $photoUuid,
        'stored_filename' => $storedFilename,
        'original_filename' => $check['original_name'],
        'mime_type' => $check['mime'],
        'file_size' => $check['size'],
    ];
}

if (count($validatedItems) === 0) {
    json_error(
        $rejectedItems[0]['reason'] ?? 'None of the selected files passed image validation.',
        422,
        ['rejected' => $rejectedItems]
    );
}

$pdo = db();
$movedFiles = [];
$rawVisitorToken = null;
$isReturning = false;

try {
    $pdo->beginTransaction();

    if ($existingVisitor !== null) {
        $isReturning = true;
        $visitorId = (int) $existingVisitor['id'];
        $visitorUuid = $existingVisitor['visitor_uuid'];
        $visitorName = $visitorNameInput !== '' && mb_strlen($visitorNameInput, 'UTF-8') >= 2
            ? $visitorNameInput
            : $existingVisitor['name'];
        $rawVisitorToken = strtolower((string) $requestedToken);

        $upd = $pdo->prepare('UPDATE visitors SET name = :name, last_visit = NOW() WHERE id = :id');
        $upd->execute([':name' => $visitorName, ':id' => $visitorId]);
    } else {
        $visitorUuid = generate_uuid_v4();
        $rawVisitorToken = generate_visitor_token();
        $tokenHash = hash_visitor_token($rawVisitorToken);
        $visitorName = $visitorNameInput;

        $insVisitor = $pdo->prepare(
            "INSERT INTO visitors (visitor_uuid, name, token_hash, status, created_at, last_visit)
             VALUES (:uuid, :name, :hash, 'active', NOW(), NOW())"
        );
        $insVisitor->execute([
            ':uuid' => $visitorUuid,
            ':name' => $visitorName,
            ':hash' => $tokenHash,
        ]);
        $visitorId = (int) $pdo->lastInsertId();
    }

    $initialStatus = REQUIRE_APPROVAL ? 'pending' : 'approved';
    $approvedAtExpr = REQUIRE_APPROVAL ? 'NULL' : 'NOW()';

    $insPhoto = $pdo->prepare(
        "INSERT INTO photos (
            photo_uuid, visitor_id, event_id, stored_filename, original_filename,
            mime_type, file_size, caption, consent, consent_at, status, uploaded_at, approved_at
         ) VALUES (
            :photo_uuid, :visitor_id, :event_id, :stored_filename, :original_filename,
            :mime_type, :file_size, :caption, 1, NOW(), :status, NOW(), {$approvedAtExpr}
         )"
    );

    $uploadedPhotos = [];
    foreach ($validatedItems as $item) {
        $destPath = STORAGE_UPLOAD_DIR . DIRECTORY_SEPARATOR . $item['stored_filename'];
        if (!move_uploaded_file($item['tmp_name'], $destPath)) {
            throw new RuntimeException('Failed to store uploaded image on disk.');
        }
        $movedFiles[] = $destPath;

        $insPhoto->execute([
            ':photo_uuid' => $item['photo_uuid'],
            ':visitor_id' => $visitorId,
            ':event_id' => $eventId,
            ':stored_filename' => $item['stored_filename'],
            ':original_filename' => $item['original_filename'],
            ':mime_type' => $item['mime_type'],
            ':file_size' => $item['file_size'],
            ':caption' => $caption,
            ':status' => $initialStatus,
        ]);

        $uploadedPhotos[] = [
            'photo_uuid' => $item['photo_uuid'],
            'original_filename' => $item['original_filename'],
            'status' => $initialStatus,
            'url' => app_url('photo.php?id=' . $item['photo_uuid']),
        ];
    }

    if (!REQUIRE_APPROVAL) {
        bump_slideshow_version();
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($movedFiles as $path) {
        if (is_file($path)) {
            @unlink($path);
        }
    }
    error_log('Upload error: ' . $e->getMessage());
    json_error('Could not save your memories right now. Please try again.', 500);
}

set_visitor_cookie($rawVisitorToken);
log_activity(
    'visitor',
    $visitorName,
    'uploaded_photos',
    count($uploadedPhotos) . ' photo(s)' . ($selectedEventName ? ' for ' . $selectedEventName : '')
);

$stats = get_visitor_stats($visitorId);

json_response(true, count($uploadedPhotos) . ' memory photo(s) uploaded successfully.', [
    'is_returning' => $isReturning,
    'requires_approval' => REQUIRE_APPROVAL,
    'visitor' => [
        'visitor_uuid' => $visitorUuid,
        'name' => $visitorName,
        'token' => $rawVisitorToken,
        'total_photos' => $stats['total_photos'],
        'approved_photos' => $stats['approved_photos'],
        'pending_photos' => $stats['pending_photos'],
        'passport_url' => app_url('visitor-pass.php?token=' . $rawVisitorToken),
        'memories_url' => app_url('memories.php?token=' . $rawVisitorToken),
    ],
    'uploaded_count' => count($uploadedPhotos),
    'photos' => $uploadedPhotos,
    'rejected' => $rejectedItems,
], 201);
