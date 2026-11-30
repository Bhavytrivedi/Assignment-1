<?php
/**
 * Automated Integration & Security Test Suite for MementoWall.
 * Usage: php tests/run_tests.php http://127.0.0.1:8080
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8080', '/');
$cookieJar = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mw_test_cookies_' . getmypid() . '.txt';
@unlink($cookieJar);

$results = [];
$passed = 0;
$failed = 0;

function record_test(string $id, string $name, bool $ok, string $detail = ''): void
{
    global $results, $passed, $failed;
    $results[] = compact('id', 'name', 'ok', 'detail');
    if ($ok) {
        $passed++;
        echo "[PASS] {$id} {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $failed++;
        echo "[FAIL] {$id} {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
}

function http_req(string $method, string $url, array $opts = []): array
{
    global $cookieJar;
    $ch = curl_init($url);
    $headers = $opts['headers'] ?? [];

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_COOKIEJAR => $cookieJar,
        CURLOPT_COOKIEFILE => $cookieJar,
        CURLOPT_TIMEOUT => 15,
    ]);

    if (isset($opts['post'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $opts['post']);
    }
    if ($headers !== []) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }

    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    return [
        'status' => $status,
        'body' => is_string($body) ? $body : '',
        'json' => is_string($body) ? json_decode($body, true) : null,
        'error' => $err,
    ];
}

// Create a valid 1x1 PNG binary in temp folder
$tmpPng = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mw_valid_' . getmypid() . '.png';
$pngBytes = base64_decode(
    'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAYAAABytg0kAAAAEklEQVR42mP8z8BQz0AEwKQAAH3ABAE6m2zXAAAAAElFTkSuQmCC'
);
file_put_contents($tmpPng, $pngBytes);

$tmpFake = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mw_fake_' . getmypid() . '.jpg';
file_put_contents($tmpFake, "<?php echo 'malicious'; ?>");

$testAdminUser = 'qa_test_admin_' . substr((string) getmypid(), -4);
$testAdminPass = 'QaSecurePass!2026';

// Provision temporary QA admin user in DB for authenticated tests
$pdo = db();
$pdo->prepare('INSERT INTO admin_users (username, password_hash) VALUES (:u, :h)')
    ->execute([':u' => $testAdminUser, ':h' => password_hash($testAdminPass, PASSWORD_DEFAULT)]);

$createdVisitorUuid = null;
$createdPhotoUuid = null;
$createdEventUuid = null;

try {
    // T1: Public pages return 200 and extract CSRF token
    $indexRes = http_req('GET', "{$baseUrl}/index.php");
    preg_match('/<meta name="csrf-token" content="([a-f0-9]+)"/', $indexRes['body'], $m);
    $csrf = $m[1] ?? '';
    record_test('T01', 'Visitor page renders HTTP 200 with CSRF token', $indexRes['status'] === 200 && strlen($csrf) === 64);

    foreach (['display.php', 'memories.php', 'visitor-pass.php', 'admin/login.php'] as $idx => $page) {
        $r = http_req('GET', "{$baseUrl}/{$page}");
        record_test('T0' . ($idx + 2), "Page {$page} renders HTTP 200", $r['status'] === 200 && !str_contains($r['body'], 'Fatal error'));
    }

    // T06: Unauthenticated admin API access blocked (401)
    $unauthStats = http_req('GET', "{$baseUrl}/api/admin/stats.php");
    record_test('T06', 'Admin stats endpoint rejects unauthenticated request (401)', $unauthStats['status'] === 401);

    // T07: Protected admin page redirects to login
    $unauthPage = http_req('GET', "{$baseUrl}/admin/dashboard.php");
    record_test('T07', 'Admin dashboard redirects when unauthenticated (302)', $unauthPage['status'] === 302);

    // T08: Upload without CSRF rejected (403)
    $noCsrf = http_req('POST', "{$baseUrl}/api/upload.php", [
        'post' => ['visitor_name' => 'QA Tester', 'consent' => '1'],
    ]);
    record_test('T08', 'Upload without CSRF token rejected (403)', $noCsrf['status'] === 403);

    // T09: Upload without consent rejected (422)
    $noConsent = http_req('POST', "{$baseUrl}/api/upload.php", [
        'headers' => ["X-CSRF-Token: {$csrf}"],
        'post' => [
            'visitor_name' => 'QA Tester',
            'consent' => '0',
            'photos[0]' => new CURLFile($tmpPng, 'image/png', 'test.png'),
        ],
    ]);
    record_test('T09', 'Upload without display consent rejected (422)', $noConsent['status'] === 422);

    // T10: Spoofed PHP file with .jpg extension rejected (422)
    $spoofRes = http_req('POST', "{$baseUrl}/api/upload.php", [
        'headers' => ["X-CSRF-Token: {$csrf}"],
        'post' => [
            'visitor_name' => 'QA Tester',
            'consent' => '1',
            'photos[0]' => new CURLFile($tmpFake, 'image/jpeg', 'shell.jpg'),
        ],
    ]);
    record_test('T10', 'MIME-spoofed PHP file disguised as .jpg rejected (422)', $spoofRes['status'] === 422);

    // T11: Valid PNG upload succeeds (201) and issues Memory Passport token
    $uploadRes = http_req('POST', "{$baseUrl}/api/upload.php", [
        'headers' => ["X-CSRF-Token: {$csrf}"],
        'post' => [
            'visitor_name' => 'QA <script>alert(1)</script> Visitor',
            'caption' => 'Automated QA memory snapshot',
            'consent' => '1',
            'photos[0]' => new CURLFile($tmpPng, 'image/png', 'memory1.png'),
        ],
    ]);
    $visitorToken = $uploadRes['json']['data']['visitor']['token'] ?? '';
    $createdVisitorUuid = $uploadRes['json']['data']['visitor']['visitor_uuid'] ?? null;
    $createdPhotoUuid = $uploadRes['json']['data']['photos'][0]['photo_uuid'] ?? null;
    record_test(
        'T11',
        'Valid photo upload succeeds (201) and creates Memory Passport token',
        $uploadRes['status'] === 201 && strlen($visitorToken) === 64 && is_string($createdPhotoUuid)
    );

    // T12: Returning visitor upload links to SAME visitor_uuid
    $retRes = http_req('POST', "{$baseUrl}/api/upload.php", [
        'headers' => ["X-CSRF-Token: {$csrf}"],
        'post' => [
            'visitor_name' => 'QA Returning Visitor',
            'visitor_token' => $visitorToken,
            'caption' => 'Second returning memory',
            'consent' => '1',
            'photos[0]' => new CURLFile($tmpPng, 'image/png', 'memory2.png'),
        ],
    ]);
    $retUuid = $retRes['json']['data']['visitor']['visitor_uuid'] ?? '';
    $retTotal = (int) ($retRes['json']['data']['visitor']['total_photos'] ?? 0);
    record_test(
        'T12',
        'Returning visitor upload attaches to same visitor identity',
        $retRes['status'] === 201 && $retUuid === $createdVisitorUuid && $retTotal === 2 && ($retRes['json']['data']['is_returning'] ?? false) === true
    );

    // T13: Pending photo is NOT exposed in public slideshow API
    $pubFeed = http_req('GET', "{$baseUrl}/api/photos.php");
    $pubUuids = array_column($pubFeed['json']['data']['photos'] ?? [], 'photo_uuid');
    record_test('T13', 'Pending photos stay hidden from public slideshow feed', !in_array($createdPhotoUuid, $pubUuids, true));

    // T14: Path traversal / invalid UUID rejected on photo.php (400)
    $travRes = http_req('GET', "{$baseUrl}/photo.php?id=../../includes/config.php");
    record_test('T14', 'Path traversal attempt on photo.php rejected (400)', $travRes['status'] === 400);

    // T15: Pending photo accessible to owning visitor token (200)
    $ownerPhotoRes = http_req('GET', "{$baseUrl}/photo.php?id=" . urlencode((string) $createdPhotoUuid) . '&token=' . urlencode($visitorToken));
    record_test('T15', 'Pending photo accessible to owning visitor passport (200)', $ownerPhotoRes['status'] === 200);

    // T16: XSS escaping check on memories.php
    $memPage = http_req('GET', "{$baseUrl}/memories.php?token=" . urlencode($visitorToken));
    record_test('T16', 'Visitor name XSS payload escaped cleanly in HTML', $memPage['status'] === 200 && !str_contains($memPage['body'], '<script>alert(1)</script>'));

    // T17: Admin wrong password rejected (401)
    $loginPage = http_req('GET', "{$baseUrl}/admin/login.php");
    preg_match('/<meta name="csrf-token" content="([a-f0-9]+)"/', $loginPage['body'], $lm);
    $adminCsrf = $lm[1] ?? $csrf;

    $badLogin = http_req('POST', "{$baseUrl}/api/admin/login.php", [
        'headers' => ['Content-Type: application/json', "X-CSRF-Token: {$adminCsrf}"],
        'post' => json_encode(['username' => $testAdminUser, 'password' => 'WrongPass123']),
    ]);
    record_test('T17', 'Admin login rejects wrong password (401)', $badLogin['status'] === 401);

    // T18: Admin valid login succeeds (200)
    $goodLogin = http_req('POST', "{$baseUrl}/api/admin/login.php", [
        'headers' => ['Content-Type: application/json', "X-CSRF-Token: {$adminCsrf}"],
        'post' => json_encode(['username' => $testAdminUser, 'password' => $testAdminPass]),
    ]);
    record_test('T18', 'Admin login succeeds with valid credentials (200)', $goodLogin['status'] === 200 && ($goodLogin['json']['success'] ?? false) === true);

    // Refresh CSRF after session_regenerate_id on login
    $dashPage = http_req('GET', "{$baseUrl}/admin/dashboard.php");
    preg_match('/<meta name="csrf-token" content="([a-f0-9]+)"/', $dashPage['body'], $dm);
    $adminCsrf = $dm[1] ?? $adminCsrf;

    // T19: Admin approves photo -> appears in public slideshow API
    $appRes = http_req('POST', "{$baseUrl}/api/admin/approve.php", [
        'headers' => ['Content-Type: application/json', "X-CSRF-Token: {$adminCsrf}"],
        'post' => json_encode(['photo_uuid' => $createdPhotoUuid]),
    ]);
    $pubFeedAfter = http_req('GET', "{$baseUrl}/api/photos.php");
    $pubUuidsAfter = array_column($pubFeedAfter['json']['data']['photos'] ?? [], 'photo_uuid');
    record_test(
        'T19',
        'Admin photo approval makes photo visible on Live Wall API',
        $appRes['status'] === 200 && in_array($createdPhotoUuid, $pubUuidsAfter, true)
    );

    // T20: Admin slideshow remote command & event creation
    $evCreate = http_req('POST', "{$baseUrl}/api/admin/events.php", [
        'headers' => ['Content-Type: application/json', "X-CSRF-Token: {$adminCsrf}"],
        'post' => json_encode(['action' => 'create', 'name' => 'QA Test Event', 'theme' => 'college', 'status' => 'active']),
    ]);
    $createdEventUuid = $evCreate['json']['data']['event_uuid'] ?? null;
    record_test('T20', 'Admin creates event successfully (201)', $evCreate['status'] === 201 && is_string($createdEventUuid));

    // T21: Admin deletes event + deletes test visitor (cleans up uploaded files)
    $evDel = http_req('POST', "{$baseUrl}/api/admin/events.php", [
        'headers' => ['Content-Type: application/json', "X-CSRF-Token: {$adminCsrf}"],
        'post' => json_encode(['action' => 'delete', 'event_uuid' => $createdEventUuid]),
    ]);
    $visDel = http_req('POST', "{$baseUrl}/api/admin/visitors.php", [
        'headers' => ['Content-Type: application/json', "X-CSRF-Token: {$adminCsrf}"],
        'post' => json_encode(['action' => 'delete_visitor', 'visitor_uuid' => $createdVisitorUuid]),
    ]);
    record_test('T21', 'Admin deletes test event & visitor cleanly (200)', $evDel['status'] === 200 && $visDel['status'] === 200);

    // T22: Invalid visitor token rejected on memories API (401)
    $badTok = http_req('GET', "{$baseUrl}/api/memories.php?token=" . str_repeat('a', 64));
    record_test('T22', 'Invalid visitor token rejected on memories API (401)', $badTok['status'] === 401);
} finally {
    // Ensure temporary QA admin & test rows are always cleaned up
    $pdo->prepare('DELETE FROM admin_users WHERE username = :u')->execute([':u' => $testAdminUser]);
    if ($createdVisitorUuid) {
        $pdo->prepare('DELETE FROM visitors WHERE visitor_uuid = :u')->execute([':u' => $createdVisitorUuid]);
    }
    if ($createdEventUuid) {
        $pdo->prepare('DELETE FROM events WHERE event_uuid = :u')->execute([':u' => $createdEventUuid]);
    }
    @unlink($tmpPng);
    @unlink($tmpFake);
    @unlink($cookieJar);
}

echo PHP_EOL . "Summary: {$passed} passed, {$failed} failed (Total " . count($results) . ")." . PHP_EOL;
exit($failed > 0 ? 1 : 0);
