# MementoWall — The Living Memory Wall

**"Every visitor becomes part of the story."**

MementoWall is a full-stack PHP + MySQL digital memory wall built for events, college gatherings, celebrations, weddings, and community occasions. Visitors scan or open the web app, upload photos with explicit public-display consent, receive a cryptographic **Memory Passport** (with an offline-generated QR code), and see their approved memories appear live on a large-screen TV/projector slideshow.

> **Status:** Running locally (not deployed to a public server).
> **GitHub Repository:** https://github.com/Bhavytrivedi/Assignment-1

---

## Problem Statement

Shared event photo collection is often fragmented across messaging apps, lacks explicit public-display consent tracking, loses track of returning visitors without forcing account signups, and gives event organizers no moderation gate before photos appear on a venue screen. MementoWall solves this with a consent-first upload flow, passwordless returning-visitor **Memory Passports**, live big-screen presentation modes, and a protected Admin Control Room.

---

## Key Features

- **Visitor Photo Upload (`index.php`)**: Drag-and-drop & click-to-select multi-photo uploader (JPG, JPEG, PNG, WEBP up to 5 MB each, max 10 per session), image preview cards, real XHR upload progress bar, retry on failure, event tagging, and explicit consent checkbox.
- **Memory Passport (`visitor-pass.php`)**: Passwordless visitor identity backed by a UUID and a 256-bit random token stored as a SHA-256 hash (`token_hash`). Includes a locally rendered SVG QR code (no third-party QR API tracking), PNG keepsake download, print view, token regeneration, and token revocation.
- **Visitor Memory Timeline (`memories.php`)**: Date-grouped timeline of a visitor's uploaded photos with moderation status badges, full-screen lightbox, original download, and visitor self-removal. Also displays approved community highlights when opened without a passport token.
- **Live Memory Wall (`display.php`)**: 16:9 TV/projector presentation mode with 4 layouts (**Cinematic**, **Memory Collage**, **Gallery Grid**, **Spotlight**), 8 visual themes (**Midnight**, **Wedding**, **Birthday**, **College**, **Corporate**, **Festival**, **Celebration**, **Minimal**), transitions (`fade`, `slide`, `zoom`), auto-hiding controls, 5-second non-reloading JSON polling, and **Live Memory Arrival** subtle celebration banners.
- **Admin Control Room (`admin/`)**: Session-authenticated dashboard (`admin/login.php`, `admin/dashboard.php`), single/bulk photo moderation (`admin/photos.php`), visitor passport search/revocation/deletion (`admin/visitors.php`), event & theme management (`admin/events.php`), and remote slideshow controls (`admin/settings.php`).
- **Security & Privacy**: PDO prepared statements (`ATTR_EMULATE_PREPARES = false`), HTML output escaping (`htmlspecialchars`), CSRF tokens (`hash_equals`), strict `finfo` + `getimagesize()` image validation, protected `storage/uploads/` (`.htaccess` deny + `photo.php` gated delivery), rate limiting, and `prefers-reduced-motion` support.

---

## Technology Stack

- **Frontend:** HTML5, CSS3 (custom design system + 8 CSS variable themes), Vanilla ES6+ JavaScript, Fetch & XMLHttpRequest APIs, inline SVG icons, local JS QR encoder (`assets/js/qrcode.js`)
- **Backend:** PHP 8.2+, PHP Sessions, PDO, JSON REST-style endpoints
- **Database:** MySQL / MariaDB (`mementowall_db`) with InnoDB foreign keys & indexes
- **Local Server:** XAMPP (Apache, MySQL/MariaDB, PHP 8.2) or PHP built-in development server

---

## Project Structure

```text
Assignment-1/
├── index.php                  # Visitor upload landing page
├── display.php                # 16:9 Live Memory Wall slideshow
├── memories.php               # Visitor timeline & public gallery + lightbox
├── visitor-pass.php           # Digital Memory Passport & QR keepsake
├── photo.php                  # Access-controlled image delivery endpoint
├── admin/                     # Protected Admin Control Room pages
│   ├── index.php
│   ├── login.php              # Admin login & first-run setup (locks after 1st admin)
│   ├── logout.php
│   ├── dashboard.php
│   ├── photos.php
│   ├── visitors.php
│   ├── events.php
│   └── settings.php
├── api/                       # JSON API endpoints
│   ├── upload.php
│   ├── photos.php
│   ├── settings.php
│   ├── visitors.php
│   ├── memories.php
│   ├── events.php
│   └── admin/
│       ├── login.php
│       ├── logout.php
│       ├── stats.php
│       ├── photos.php
│       ├── approve.php
│       ├── delete.php
│       ├── update-photo-status.php
│       ├── visitors.php
│       ├── events.php
│       └── settings.php
├── assets/
│   ├── css/                   # main.css, upload.css, slideshow.css, memories.css, admin.css
│   ├── js/                    # main.js, qrcode.js, upload.js, slideshow.js, memories.js, passport.js, admin.js
│   └── images/                # logo.svg
├── includes/                  # config.php, database.php, helpers.php, csrf.php, auth.php, functions.php, partials.php
├── database/
│   ├── schema.sql             # Full relational schema
│   ├── seed.sql               # Optional sample event categories
│   └── create_admin.php       # CLI-only admin account helper
├── storage/uploads/           # Protected photo storage (.htaccess denied)
├── tests/run_tests.php        # Automated CLI HTTP & security test suite
├── .env.example
├── .gitignore
├── ARCHITECTURE.md
├── ASSUMPTIONS.md
├── AI_LOG.md
└── TESTING.md
```

---

## Local Setup & Installation (XAMPP)

### 1. Requirements
- XAMPP with **PHP 8.2+** and **MySQL / MariaDB**
- PHP extensions enabled: `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `json` (`gd` is **not** required)

### 2. Database Setup
1. Start **MySQL** (and **Apache** if serving via `htdocs`) in the XAMPP Control Panel.
2. Open phpMyAdmin (`http://localhost/phpmyadmin`) or MySQL CLI and import:
   - `database/schema.sql` (creates `mementowall_db` and all tables)
   - *(Optional)* `database/seed.sql` (adds sample active/inactive event categories; does not add fake photos)

### 3. Configuration
1. Copy `.env.example` to `.env` if you want custom database credentials or limits:
   ```ini
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=mementowall_db
   DB_USER=root
   DB_PASS=
   ```
2. Default limits (`MAX_FILE_SIZE_BYTES=5242880`, `MAX_FILES_PER_SESSION=10`, `DEFAULT_SLIDESHOW_DURATION=10`) work out of the box.

### 4. Running Locally
**Option A — PHP Built-in Server (Directly from `c:\Assignment-1`):**
```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8100 -t c:\Assignment-1
```
Then open:
- **Visitor Upload:** `http://127.0.0.1:8100/index.php`
- **Live Memory Wall:** `http://127.0.0.1:8100/display.php`
- **Memory Timeline:** `http://127.0.0.1:8100/memories.php`
- **Memory Passport:** `http://127.0.0.1:8100/visitor-pass.php`
- **Admin Control Room:** `http://127.0.0.1:8100/admin/login.php`

**Option B — XAMPP Apache (`htdocs`):**
Copy or clone the folder to `C:\xampp\htdocs\mementowall` and open `http://localhost/mementowall/`.

### 5. Admin Account Setup
- **Fresh database:** Visit `admin/login.php` in your browser; when zero admin accounts exist, it automatically presents a one-time **Create Admin Account** screen that locks after creating the first administrator.
- **CLI method (anytime):**
  ```powershell
  C:\xampp\php\php.exe database/create_admin.php <username> <password>
  ```

---

## Testing

Start the local PHP server and run the automated integration & security test suite:
```powershell
C:\xampp\php\php.exe tests/run_tests.php http://127.0.0.1:8100
```
See [TESTING.md](TESTING.md) for the complete test matrix and verified results.

---

## Known Limitations
- **Local-only runtime:** Currently configured for local XAMPP/PHP server use; HTTPS `Secure` cookies activate automatically when served over TLS.
- **Polling vs WebSockets:** `display.php` uses lightweight 5-second JSON polling rather than WebSockets to stay strictly within standard XAMPP Apache + PHP capabilities without Node.js or background daemons.
- **Rate limiting:** Uses file-backed IP buckets in `storage/ratelimit/`, suitable for single-server event deployments.
