# Project Assumptions — MementoWall

Every architectural, functional, and operational assumption made in MementoWall is documented below along with its rationale, implementation, and limitations.

---

### 1. Maximum Photo File Size (5 MB)
- **Assumption:** Each uploaded photo is capped at `5 MB` (`5,242,880` bytes).
- **Why necessary:** Prevents memory exhaustion, keeps multi-photo uploads responsive on event Wi-Fi, and fits comfortably under XAMPP's default `upload_max_filesize` (`40M`).
- **Implementation:** Enforced on the frontend in `assets/js/upload.js` for immediate feedback and independently enforced on the backend in `includes/functions.php` (`validate_uploaded_image()`). Configurable via `.env` (`MAX_FILE_SIZE_BYTES`).
- **Limitation:** High-resolution DSLR RAW/large JPEG exports above 5 MB must be resized before upload.

### 2. Maximum Photos Per Upload Session (10 Photos)
- **Assumption:** A visitor may upload up to `10` photos in a single submission.
- **Why necessary:** Prevents accidental browser crashes, request timeouts, and spam floods while allowing generous event sharing.
- **Implementation:** Enforced in `assets/js/upload.js` and `api/upload.php` via `MAX_FILES_PER_SESSION`.
- **Limitation:** Visitors with more than 10 photos can submit a second batch immediately using their active Memory Passport.

### 3. Supported Image Formats (JPG, JPEG, PNG, WEBP)
- **Assumption:** Only `image/jpeg`, `image/png`, and `image/webp` images are accepted.
- **Why necessary:** Eliminates risky formats such as SVG (which can embed `<script>` tags), PHP scripts, or exotic formats unsupported across browsers.
- **Implementation:** Backend checks extension allowlist, inspects magic bytes using `finfo_file(FILEINFO_MIME_TYPE)`, and verifies image structure & dimensions using `getimagesize()`. Note: PHP `gd` is not enabled by default in this XAMPP build, so validation avoids GD-only functions.
- **Limitation:** HEIC/HEIF photos from iOS must be converted to JPEG/PNG by the browser or device before upload.

### 4. Slideshow Default Duration (10 Seconds) & Polling Interval (5 Seconds)
- **Assumption:** Slides advance every `10` seconds by default (`3–60s` configurable), and `display.php` polls `api/photos.php` every `5` seconds.
- **Why necessary:** 10 seconds gives venue audiences enough time to read captions without rushing; 5-second JSON polling detects newly approved photos quickly without WebSockets or heavy server load.
- **Implementation:** Stored in `slideshow_settings.photo_duration` and polled via `fetch()` in `assets/js/slideshow.js`.
- **Limitation:** Up to a 5-second delay between moderator approval and appearance on the TV screen.

### 5. Moderation Gate Before Public Display
- **Assumption:** Uploaded photos default to `pending` (`REQUIRE_APPROVAL=true`) and do not appear on `display.php` or the public `memories.php` wall until an admin approves them.
- **Why necessary:** Public event projectors require protection against accidental, inappropriate, or off-topic uploads.
- **Implementation:** `api/upload.php` inserts `status = 'pending'`; `api/photos.php` and `photo.php` strictly filter `status = 'approved' AND consent = 1`.
- **Limitation:** Requires an active moderator during the event (can be toggled to auto-approve via `.env` `REQUIRE_APPROVAL=false` if desired).

### 6. Explicit Display Consent
- **Assumption:** Visitors must actively check the public display consent checkbox prior to every upload batch.
- **Why necessary:** Displaying people's photos on large screens and galleries requires clear, auditable consent.
- **Implementation:** `api/upload.php` rejects requests unless `consent` validates truthy, recording `consent = 1` and `consent_at = NOW()`. Admin approval queries also require `consent = 1`.
- **Limitation:** Consent applies to the event wall and gallery until the visitor revokes or deletes their photos.

### 7. Cryptographic Memory Passport Instead of Name-Only Identity
- **Assumption:** Visitor names are non-unique display labels; returning-visitor identity uses a UUID + 256-bit random token stored only as a SHA-256 hash (`token_hash`) in MySQL, paired with an `HttpOnly` cookie and QR return URL.
- **Why necessary:** Two different guests named "Aarav" must never see or overwrite each other's photos.
- **Implementation:** `includes/helpers.php` generates `bin2hex(random_bytes(32))` and hashes with `hash('sha256', ...)`.
- **Limitation:** If a visitor clears cookies and loses their QR/return link, they can start a new passport, though an admin can still view or manage existing records.

### 8. Offline Client-Side QR Code Generation
- **Assumption:** QR codes for Memory Passports are generated locally in the browser (`assets/js/qrcode.js`) as crisp SVG/Canvas graphics.
- **Why necessary:** Sending visitor tokens to an external QR API leaks private return links to third parties and fails if the venue lacks internet access.
- **Implementation:** `LocalQR` encodes the passport URL in ISO/IEC 18004 Byte Mode (ECC-M) completely offline.
- **Limitation:** Extremely long custom domains/paths exceeding QR Version 10 Byte capacity are unsupported (standard local and production URLs fit easily).

### 9. Concurrent Uploads & File Isolation
- **Assumption:** Multiple visitors may upload simultaneously from mobile phones at the same event.
- **Why necessary:** Simultaneous uploads must never overwrite files or leave orphaned database records.
- **Implementation:** Every photo receives a fresh `photo_uuid` (UUID v4) filename inside `storage/uploads/` and is committed inside a PDO database transaction that unlinks moved files if any DB insert fails.
- **Limitation:** Relies on local filesystem capacity; very large events should monitor disk space.

### 10. Events Are Optional & Deletable Without Losing Photos
- **Assumption:** Events help organize multi-day or multi-room gatherings, but visitors can still upload if events are disabled or unselected.
- **Why necessary:** Single-event setups should work immediately without mandatory event tagging.
- **Implementation:** `photos.event_id` is nullable with `ON DELETE SET NULL`, and `slideshow_settings.events_enabled` toggles event selection.

### 11. Photo Retention & Visitor Self-Removal
- **Assumption:** Photos are retained for a documented default window (`RETENTION_DAYS=90`, informational policy) and visitors can delete their own photos anytime via `memories.php` or revoke their entire Memory Passport via `visitor-pass.php`.
- **Why necessary:** Respects visitor privacy and removal requests without manual database intervention.
- **Implementation:** `api/memories.php` verifies passport ownership before deleting DB rows and unlinking files; `api/visitors.php` supports `revoke` and `regenerate`.
