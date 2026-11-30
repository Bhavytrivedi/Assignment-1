# System Architecture — MementoWall

## 1. Technology Stack Rationale

MementoWall uses **HTML5, CSS3, Vanilla ES6+ JavaScript, PHP 8.2+, and MySQL/MariaDB (PDO)** running on XAMPP.
- **Why Vanilla JS + CSS3 instead of React/Bootstrap?** Zero build step, instant Apache/XAMPP compatibility, clean separation of CSS design tokens (`main.css`) and page controllers, and full control over TV slideshow animations and offline SVG QR generation.
- **Why PHP 8.2 + PDO?** Native support for `finfo`, `getimagesize()`, cryptographic `random_bytes()`, `password_hash()`, sessions, and parameterized prepared statements (`ATTR_EMULATE_PREPARES = false`).
- **Why MySQL InnoDB?** Relational integrity between `visitors`, `events`, `photos`, and `slideshow_settings` with `ON DELETE CASCADE` / `ON DELETE SET NULL` constraints and indexed status queries.

---

## 2. High-Level Architecture Diagram

```mermaid
flowchart LR
    subgraph Clients["Client Surfaces"]
        V["Visitor Browser (index.php / visitor-pass.php / memories.php)"]
        TV["TV / Projector Display (display.php)"]
        AD["Admin Control Room (admin/*.php)"]
    end

    subgraph PHP["PHP 8.2 Application Layer"]
        PUBAPI["Public JSON APIs (/api/upload, photos, settings, visitors, memories, events)"]
        ADMAPI["Protected Admin APIs (/api/admin/*)"]
        IMG["Secure Media Gate (photo.php)"]
        CORE["Core Includes (config, database, csrf, auth, helpers, functions)"]
    end

    subgraph Storage["Persistence Layer"]
        DB[("MySQL / MariaDB (mementowall_db)")]
        FS["Protected Uploads (storage/uploads/ + .htaccess deny)"]
    end

    V -->|Multipart Upload + CSRF + Token| PUBAPI
    V -->|QR / Token Timeline| PUBAPI
    TV -->|5s JSON Poll| PUBAPI
    AD -->|Session + CSRF| ADMAPI
    TV -->|Approved Image Fetch| IMG
    V -->|Owned / Approved Image Fetch| IMG
    AD -->|Moderation Image Fetch| IMG

    PUBAPI --> CORE
    ADMAPI --> CORE
    IMG --> CORE
    CORE -->|PDO Prepared Statements| DB
    PUBAPI -->|UUID Filenames| FS
    IMG -->|Read Verified File| FS
```

---

## 3. Component Responsibilities

| Layer | Files | Responsibility |
| :--- | :--- | :--- |
| **Visitor Experience** | `index.php`, `visitor-pass.php`, `memories.php`, `assets/js/upload.js`, `passport.js`, `memories.js`, `qrcode.js` | Multi-photo drag-and-drop upload, returning-visitor cookie/token recognition, offline QR Memory Passport, date-grouped timeline, lightbox, self-removal |
| **Live Memory Wall** | `display.php`, `assets/js/slideshow.js`, `assets/css/slideshow.css` | 16:9 theater display, 4 modes (`cinematic`, `collage`, `grid`, `spotlight`), 8 themes, auto-hiding controls, 5s polling, arrival celebration |
| **Admin Control Room** | `admin/*.php`, `assets/js/admin.js`, `assets/css/admin.css` | Login/first-run setup, dashboard KPIs, single/bulk photo moderation, visitor token management, event & theme configuration, remote wall controls |
| **API & Media Gate** | `api/*.php`, `api/admin/*.php`, `photo.php` | Consistent JSON responses, request/MIME validation, session & CSRF enforcement, safe binary photo delivery |
| **Core Library** | `includes/*.php` | `.env` loading, PDO singleton, UUID/token generation, rate limiting, activity logging |

---

## 4. Database Schema Design

- **`visitors`**: `id` (PK), `visitor_uuid` (UNIQUE), `name`, `token_hash` (CHAR(64) UNIQUE), `status` (`active` / `revoked`), `created_at`, `last_visit`, `updated_at`.
- **`events`**: `id` (PK), `event_uuid` (UNIQUE), `name`, `description`, `theme`, `start_date`, `end_date`, `status` (`active` / `inactive`), timestamps.
- **`photos`**: `id` (PK), `photo_uuid` (UNIQUE), `visitor_id` (FK -> `visitors.id` CASCADE), `event_id` (FK -> `events.id` SET NULL), `stored_filename` (UNIQUE), `original_filename`, `mime_type`, `file_size`, `caption`, `consent`, `consent_at`, `status` (`pending`/`approved`/`rejected`/`hidden`), `uploaded_at`, `approved_at`, `updated_at`.
- **`admin_users`**: `id` (PK), `username` (UNIQUE), `password_hash`, timestamps.
- **`slideshow_settings`**: Single-row (`id = 1`) wall configuration (`mode`, `theme`, `photo_duration`, `transition`, `show_names`, `show_captions`, `shuffle`, `loop_on`, `celebrate_new`, `events_enabled`, `status`, `command_action`, `command_seq`, `version`, `updated_at`).
- **`activity_logs`**: Audit trail (`actor_type`, `actor_label`, `action`, `details`, `created_at`).

---

## 5. Key Data & Security Flows

### Visitor Identification & Memory Passport
1. On first upload, `api/upload.php` creates a `visitor_uuid` and a 64-hex-character random token (`random_bytes(32)`).
2. Only `hash('sha256', $rawToken)` is stored in `visitors.token_hash`.
3. The raw token is returned once in the upload response, set in an `HttpOnly; SameSite=Lax` cookie (`mw_visitor_token`), and embedded into the Memory Passport return URL (`visitor-pass.php?token=...`) rendered locally as a QR code.
4. Returning visitors are automatically matched by hashed token, linking new uploads to their existing `visitors.id`.

### Photo Upload, Consent & Moderation Flow
1. Frontend validates file type, count, and size (`5 MB`) for UX.
2. `api/upload.php` verifies CSRF, rate limit, consent (`consent = 1`), active event UUID, and each file via extension allowlist + `finfo` magic-byte MIME + `getimagesize()`.
3. Files are moved into `storage/uploads/<photo_uuid>.<ext>` inside a PDO transaction. `.htaccess` blocks direct HTTP execution/access to `storage/uploads/`.
4. `photo.php?id=<photo_uuid>` checks whether the photo is `approved AND consent = 1` (public), owned by the requesting visitor token, or requested by an authenticated admin before streaming bytes with `X-Content-Type-Options: nosniff`.

### Live Slideshow Synchronization
1. `display.php` polls `api/photos.php` every 5 seconds.
2. When `settings.version` or `command_seq` increments (after admin moderation or remote control changes), the wall updates theme, mode, playback state, and photo list without a page reload.
3. Newly arrived `photo_uuid` entries trigger a subtle arrival banner and reduced-motion-safe confetti animation.
