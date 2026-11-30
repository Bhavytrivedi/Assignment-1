# Testing Report — MementoWall

## Test Environment
- **PHP:** `PHP 8.2.12 (cli)` (`C:\xampp\php\php.exe`)
- **Database:** `10.4.32-MariaDB` (`mementowall_db`)
- **Server:** Local PHP Development Server (`http://127.0.0.1:8100`)
- **Automated Suite:** `C:\xampp\php\php.exe tests/run_tests.php http://127.0.0.1:8100`
- **PHP Syntax Lint:** `php -l` across all 38 `.php` files in the repository

---

## Automated Integration & Security Test Matrix

| Test ID | Feature | Test Scenario | Steps | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **T01** | Visitor Upload Page | Page load & CSRF issuance | `GET /index.php` | HTTP 200 with 64-char CSRF meta token | HTTP 200, valid 64-char CSRF token | Pass |
| **T02** | Live Slideshow | Slideshow page render | `GET /display.php` | HTTP 200, no PHP fatal errors | HTTP 200, clean HTML | Pass |
| **T03** | Memory Timeline | Timeline page render | `GET /memories.php` | HTTP 200, no PHP fatal errors | HTTP 200, clean HTML | Pass |
| **T04** | Memory Passport | Passport page render | `GET /visitor-pass.php` | HTTP 200, no PHP fatal errors | HTTP 200, clean HTML | Pass |
| **T05** | Admin Login | Login page render | `GET /admin/login.php` | HTTP 200, login form rendered | HTTP 200, clean HTML | Pass |
| **T06** | Admin API Auth | Unauthenticated API access | `GET /api/admin/stats.php` without cookie | HTTP 401 Unauthorized JSON | HTTP 401 returned | Pass |
| **T07** | Admin Page Auth | Unauthenticated page redirect | `GET /admin/dashboard.php` without cookie | HTTP 302 redirect to `admin/login.php` | HTTP 302 redirect | Pass |
| **T08** | CSRF Protection | Upload without CSRF token | `POST /api/upload.php` omitting `X-CSRF-Token` | HTTP 403 Forbidden | HTTP 403 returned | Pass |
| **T09** | Privacy Consent | Upload without consent | `POST /api/upload.php` with `consent=0` | HTTP 422 Validation Error | HTTP 422 returned | Pass |
| **T10** | Upload Security | MIME-spoofed PHP file as `.jpg` | `POST /api/upload.php` with PHP code named `shell.jpg` | Rejected via `finfo` + `getimagesize` (422) | HTTP 422 rejected | Pass |
| **T11** | Photo Upload | Valid PNG upload + Passport | `POST /api/upload.php` with valid PNG + consent | HTTP 201, UUID filename stored, 64-char token issued | HTTP 201, token & `photo_uuid` created | Pass |
| **T12** | Returning Visitor | Second upload using passport token | `POST /api/upload.php` passing `visitor_token` | Attached to same `visitor_uuid`, `total_photos = 2`, `is_returning = true` | Same `visitor_uuid`, count `2`, `is_returning = true` | Pass |
| **T13** | Moderation Gate | Pending photo excluded from wall | `GET /api/photos.php` before approval | Newly uploaded pending photo absent | Absent from public feed | Pass |
| **T14** | Path Traversal | Traversal payload in `photo.php` | `GET /photo.php?id=../../includes/config.php` | HTTP 400 Invalid photo reference | HTTP 400 returned | Pass |
| **T15** | Access Control | Owner accesses own pending photo | `GET /photo.php?id=<uuid>&token=<token>` | HTTP 200 image bytes | HTTP 200 returned | Pass |
| **T16** | XSS Prevention | HTML script tag in visitor name | Upload name `QA <script>alert(1)</script> Visitor`, load `memories.php` | Script tag escaped, never executable | Escaped cleanly (`&lt;script&gt;`) | Pass |
| **T17** | Admin Auth | Wrong admin password | `POST /api/admin/login.php` with invalid password | HTTP 401 Invalid credentials | HTTP 401 returned | Pass |
| **T18** | Admin Auth | Valid admin login | `POST /api/admin/login.php` with valid QA admin | HTTP 200, session regenerated | HTTP 200, authenticated | Pass |
| **T19** | Moderation Flow | Approve photo -> Live Wall | `POST /api/admin/approve.php` then `GET /api/photos.php` | Initially failed due to `photo_uuids ?? []` bug; fixed and retested -> HTTP 200 & photo appears in feed | HTTP 200, visible in `api/photos.php` | Pass |
| **T20** | Event Management | Admin creates active event | `POST /api/admin/events.php` `action=create` | HTTP 201 with `event_uuid` | HTTP 201 returned | Pass |
| **T21** | Cleanup & Delete | Admin deletes event & visitor | `POST /api/admin/events.php` (`delete`) & `visitors.php` (`delete_visitor`) | HTTP 200, DB rows & disk files removed | HTTP 200, cleaned | Pass |
| **T22** | Token Validation | Invalid visitor token on memories API | `GET /api/memories.php?token=aaaa...` | HTTP 401 rejected | HTTP 401 returned | Pass |

---

## PHP Syntax & Browser UI Verification

| Check ID | Scope | Steps | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **L01** | All 38 PHP files | `php -l` across project | Zero syntax errors | 38/38 files passed `No syntax errors detected` | Pass |
| **UI01** | Browser UI Verification (Desktop & Mobile) | Attempted automated Chrome verification via browser subagent | Clean layout, no horizontal overflow, zero console errors | Chrome DevTools MCP server unavailable in environment; manual browser verification recommended on `http://127.0.0.1:8100` | Not tested |
