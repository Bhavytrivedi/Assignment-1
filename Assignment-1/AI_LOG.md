# AI Usage Log — MementoWall

This log records the real development interactions, design decisions, errors discovered during implementation and testing, and how each issue was resolved and verified.

---

### 1. Environment & PHP Extension Inspection
- **Prompt / Task:** Inspect the local XAMPP PHP 8.2 and MariaDB environment before building image validation and QR generation.
- **Suggestion / Approach:** Checked installed PHP extensions (`pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `gd`).
- **What Happened / Issue Detected:** Initially considered standard GD re-encoding (`imagecreatefromjpeg`) and server-side GD QR generation. Inspection showed **`gd` is disabled (`gd=0`)** in this XAMPP `php.ini`.
- **Correction & Verification:** Replaced GD-dependent image calls with core `finfo_file(FILEINFO_MIME_TYPE)` magic-byte inspection + built-in `getimagesize()` verification, and built an offline ISO/IEC 18004 QR encoder in JavaScript (`assets/js/qrcode.js`). Verified with `php -r` and automated upload tests (`T10`, `T11`).

### 2. Database Schema Compatibility & Migration
- **Prompt / Task:** Initialize `mementowall_db` with full support for visitors, events, photos, slideshow settings, and activity logs.
- **Suggestion / Approach:** Inspection showed `mementowall_db` already existed from an earlier minimal table set (0 photos, 0 visitors, 1 admin row). Running a destructive `DROP DATABASE` would have erased the existing admin record.
- **Correction & Verification:** Ran idempotent `ALTER TABLE ... ADD COLUMN IF NOT EXISTS` and `CREATE TABLE IF NOT EXISTS` statements, then verified columns, foreign keys (`fk_photos_event`), and unique keys (`uq_photos_uuid`) via `SHOW CREATE TABLE photos`.

### 3. PowerShell Input Redirection Error During Seed Import
- **Prompt / Task:** Import `database/seed.sql` into MariaDB from PowerShell.
- **What Was Wrong:** Attempted `mysql.exe -u root < database/seed.sql`, which failed in Windows PowerShell (`The '<' operator is reserved for future use`).
- **Correction & Verification:** Replaced `<` with pipeline input (`Get-Content database/seed.sql | mysql.exe -u root`) and verified seeded rows with `SELECT event_uuid, name, theme, status FROM events`.

### 4. Bug Found by Automated Test T19 — Single-UUID Fallback in Admin Moderation APIs
- **Prompt / Task:** Implement `api/admin/approve.php`, `api/admin/update-photo-status.php`, and `api/admin/delete.php` to accept both bulk (`photo_uuids`) and single-photo (`photo_uuid`) JSON payloads.
- **What Was Wrong (Real Bug):** The initial code wrote:
  ```php
  $uuids = $body['photo_uuids'] ?? [];
  if (!is_array($uuids) && !empty($body['photo_uuid'])) {
      $uuids = [$body['photo_uuid']];
  }
  ```
  When a caller sent `{ "photo_uuid": "..." }` without `photo_uuids`, `$uuids` defaulted to `[]` (which IS an array), so `!is_array($uuids)` evaluated to `false` and the API returned `422 Please select at least one valid photo`.
- **How Detected:** Automated integration test `T19` failed on the first run (`21 passed, 1 failed`).
- **Correction & Verification:** Changed the fallback to `$uuids = $body['photo_uuids'] ?? null; if (!is_array($uuids)) { $uuids = !empty($body['photo_uuid']) ? [$body['photo_uuid']] : []; }` in all three endpoints, then re-ran `tests/run_tests.php` — all **22/22 tests passed**.

### 5. Local Port Selection & Server Verification
- **Prompt / Task:** Start a local PHP server directly from `c:\Assignment-1` for live execution and testing.
- **What Happened:** Port `8080` and `8090` were already occupied by existing system processes (`LISTENING`).
- **Correction & Verification:** Checked open ports with `netstat -ano`, started PHP 8.2.12 built-in server on `http://127.0.0.1:8100`, and verified HTTP 200 responses across all pages and APIs.

### 6. Offline Privacy-Preserving QR Code Design
- **Prompt / Task:** Render QR codes for the Memory Passport return link without leaking visitor tokens to third-party QR URL services.
- **Decision:** Rejected external QR image APIs and built `assets/js/qrcode.js` (Reed-Solomon ECC Level M, Byte Mode, 8-mask penalty scoring) rendering crisp inline `<svg>` and downloadable `<canvas>` PNG passes locally.

### 7. Protected Media Storage & Access Control
- **Prompt / Task:** Prevent direct browsing or PHP execution inside `storage/uploads/` while allowing authorized slideshow, owner, and admin viewing.
- **Decision:** Locked `storage/uploads/` with `.htaccess` (`Require all denied`, `php_flag engine off`) and routed all image reads through `photo.php?id=<photo_uuid>`, verifying `status = 'approved' AND consent = 1`, visitor token ownership, or admin session. Verified via `T13`, `T14`, `T15`.

### 8. Responsive UI & Reduced-Motion Support
- **Prompt / Task:** Ensure mobile uploaders (`360–430px`), desktop/tablet consoles, and 16:9 TV slideshows work cleanly without horizontal overflow or distracting motion.
- **Decision:** Structured separate modular stylesheets (`main.css`, `upload.css`, `slideshow.css`, `memories.css`, `admin.css`) with CSS variables for 8 themes and `@media (prefers-reduced-motion: reduce)` overrides.
