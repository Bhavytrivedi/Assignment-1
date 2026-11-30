<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/partials.php';

send_security_headers();

$settings = get_slideshow_settings();
$activeEvents = $settings['events_enabled'] ? get_active_events() : [];
$returningVisitor = find_visitor_from_request();
$visitorToken = null;
$visitorStats = null;

if ($returningVisitor !== null) {
    $visitorToken = $returningVisitor['raw_token'];
    set_visitor_cookie($visitorToken);
    $visitorStats = get_visitor_stats((int) $returningVisitor['id']);
}

$primaryEventName = $activeEvents[0]['name'] ?? 'The Living Memory Wall';

render_public_head('Share Your Memories', $settings['theme'], ['assets/css/upload.css']);
render_public_nav('upload', $visitorToken);
?>

<main class="container hero-shell">
  <?php if ($returningVisitor !== null && $visitorStats !== null): ?>
    <section class="returning-banner" aria-label="Returning visitor">
      <div>
        <strong>Welcome back, <?= e($returningVisitor['name']) ?></strong>
        <div style="font-size:0.86rem;color:var(--text-secondary);">
          Your Memory Passport is active — <?= (int) $visitorStats['total_photos'] ?> total photo(s)
          (<?= (int) $visitorStats['approved_photos'] ?> live, <?= (int) $visitorStats['pending_photos'] ?> pending).
          New uploads connect automatically to your story.
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-secondary btn-sm" href="<?= e(app_url('memories.php?token=' . urlencode($visitorToken))) ?>">View My Timeline</a>
        <a class="btn btn-secondary btn-sm" href="<?= e(app_url('visitor-pass.php?token=' . urlencode($visitorToken))) ?>">Memory Passport</a>
        <button class="btn btn-secondary btn-sm" id="mw-forget-visitor-btn" type="button">Switch Visitor</button>
      </div>
    </section>
  <?php endif; ?>

  <div class="hero-grid">
    <!-- Left Hero Storytelling Column -->
    <section>
      <div class="hero-eyebrow">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 3l2.6 5.3 5.9.9-4.2 4.1 1 5.8L12 16.3 6.7 19.1l1-5.8L3.5 9.2l5.9-.9L12 3z"/></svg>
        <span>Now Collecting Moments • <?= e($primaryEventName) ?></span>
      </div>

      <h1 class="hero-title">
        Every visitor becomes <span class="accent-gradient">part of the story.</span>
      </h1>

      <p class="hero-lead">
        Capture candid smiles, behind-the-scenes laughter, and unforgettable highlights. Your photographs join a curated, live big-screen memory wall and stay connected to your personal Memory Passport.
      </p>

      <div class="hero-highlights">
        <div class="highlight-pill">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="18" x2="12" y2="21"/></svg>
          <div>
            <strong>Live Shared Display</strong>
            <span>Approved photos appear automatically on the venue TV &amp; projector wall.</span>
          </div>
        </div>

        <div class="highlight-pill">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M15 9h3M15 13h3M6 16c1-2 5-2 6 0"/></svg>
          <div>
            <strong>Memory Passport</strong>
            <span>Get a private QR keepsake to return anytime and link future uploads.</span>
          </div>
        </div>

        <div class="highlight-pill">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          <div>
            <strong>Consent &amp; Moderation</strong>
            <span>Explicit consent is required and every photo is reviewed before public display.</span>
          </div>
        </div>

        <div class="highlight-pill">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
          <div>
            <strong>Multi-Photo Fast Upload</strong>
            <span>Drop up to <?= MAX_FILES_PER_SESSION ?> JPG, PNG, or WEBP photos (up to <?= e(format_bytes(MAX_FILE_SIZE_BYTES)) ?> each).</span>
          </div>
        </div>
      </div>

      <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <a class="btn btn-secondary" href="<?= e(app_url('display.php')) ?>" target="_blank" rel="noopener">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg>
          Open Live Memory Wall
        </a>
        <a class="btn btn-secondary" href="<?= e(app_url('visitor-pass.php')) ?>">
          Find Existing Passport
        </a>
      </div>
    </section>

    <!-- Right Interactive Upload Card -->
    <section class="glass-card upload-panel" id="mw-upload-card">
      <div id="mw-form-panel">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:16px;">
          <div>
            <h2 style="margin:0;font-family:var(--font-display);font-size:1.35rem;">Contribute Memories</h2>
            <p style="margin:2px 0 0;font-size:0.86rem;color:var(--text-muted);">
              Photos may be featured on the shared event display after approval.
            </p>
          </div>
          <span class="badge badge-approved">Secure Upload</span>
        </div>

        <div class="form-alert error" id="mw-form-alert" role="alert">
          <span id="mw-form-alert-msg"></span>
          <button type="button" class="btn btn-secondary btn-sm" id="mw-retry-btn" style="display:none;">Retry</button>
        </div>

        <form id="mw-upload-form" novalidate>
          <input type="hidden" id="mw-visitor-token" value="<?= e($visitorToken ?? '') ?>">

          <div class="form-group">
            <label class="form-label" for="mw-visitor-name">Your Name <span style="color:var(--accent-gold);">*</span></label>
            <input
              class="form-control"
              type="text"
              id="mw-visitor-name"
              name="visitor_name"
              maxlength="80"
              placeholder="e.g. Aarav Patel"
              value="<?= e($returningVisitor['name'] ?? '') ?>"
              required
            >
          </div>

          <?php if ($settings['events_enabled'] && count($activeEvents) > 0): ?>
            <div class="form-group">
              <label class="form-label" for="mw-event-select">Event</label>
              <select class="form-control" id="mw-event-select" name="event_uuid">
                <option value="">General Memory Wall (No specific event)</option>
                <?php foreach ($activeEvents as $idx => $ev): ?>
                  <option value="<?= e($ev['event_uuid']) ?>" <?= $idx === 0 ? 'selected' : '' ?>>
                    <?= e($ev['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="form-group">
            <label class="form-label" for="mw-caption">Memory Caption (Optional)</label>
            <input
              class="form-control"
              type="text"
              id="mw-caption"
              name="caption"
              maxlength="240"
              placeholder="Add a short story, shoutout, or moment note..."
            >
          </div>

          <div class="form-group" style="margin-bottom:8px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <label class="form-label" for="mw-photo-input">Select Photos <span style="color:var(--accent-gold);">*</span></label>
              <span class="form-hint" id="mw-selected-counter">0 / <?= MAX_FILES_PER_SESSION ?> selected</span>
            </div>

            <div class="dropzone" id="mw-dropzone">
              <input type="file" id="mw-photo-input" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
              <div class="dropzone-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
              </div>
              <strong style="display:block;font-size:0.95rem;">Drag &amp; drop photos here, or tap to browse</strong>
              <span class="form-hint">JPG, PNG, or WEBP • Max <?= e(format_bytes(MAX_FILE_SIZE_BYTES)) ?> per photo • Up to <?= MAX_FILES_PER_SESSION ?> photos</span>
            </div>

            <div class="preview-grid" id="mw-preview-grid" aria-live="polite"></div>
          </div>

          <label class="consent-box" for="mw-consent">
            <input type="checkbox" id="mw-consent" name="consent" value="1">
            <span>
              <strong>Public Display Consent:</strong> I confirm I have permission to share these photos and consent to displaying them on the MementoWall event screen and gallery. You may remove your photos anytime via your Memory Passport.
            </span>
          </label>

          <button type="submit" class="btn btn-primary" id="mw-submit-btn" style="width:100%;">
            Upload Memories
          </button>

          <div class="progress-wrap" id="mw-progress-wrap">
            <div class="progress-track">
              <div class="progress-fill" id="mw-progress-fill"></div>
            </div>
            <div class="progress-label">
              <span id="mw-progress-text">Uploading...</span>
              <span id="mw-progress-pct">0%</span>
            </div>
          </div>
        </form>
      </div>

      <!-- Success State & Instant Memory Passport -->
      <div class="success-panel" id="mw-success-panel" aria-live="polite">
        <div class="success-check">
          <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <h2 style="margin:0 0 6px;font-family:var(--font-display);">
          Thank you, <span id="mw-success-name">Friend</span>!
        </h2>
        <p style="margin:0 0 6px;color:var(--text-secondary);">
          <strong id="mw-success-count">0</strong> photo(s) added to your story.
        </p>
        <p id="mw-success-status-note" style="margin:0;font-size:0.86rem;color:var(--text-muted);"></p>

        <div class="passport-card">
          <div class="passport-top">
            <div>
              <div style="font-size:0.72rem;letter-spacing:0.12em;color:var(--accent-gold);font-weight:700;">MEMENTOWALL • MEMORY PASSPORT</div>
              <div id="mw-pass-visitor-name" style="font-family:var(--font-display);font-size:1.3rem;font-weight:700;margin-top:2px;"></div>
            </div>
            <span class="badge badge-approved">Active Pass</span>
          </div>

          <div class="passport-body">
            <div>
              <p style="margin:0 0 10px;font-size:0.84rem;color:var(--text-secondary);">
                Scan this QR code or save your personal pass link to view your timeline and link future uploads.
              </p>
              <div class="passport-stats">
                <div class="passport-stat">
                  <strong id="mw-pass-total">0</strong>
                  <span>Total</span>
                </div>
                <div class="passport-stat">
                  <strong id="mw-pass-approved">0</strong>
                  <span>Live</span>
                </div>
                <div class="passport-stat">
                  <strong id="mw-pass-pending">0</strong>
                  <span>Pending</span>
                </div>
              </div>
            </div>

            <div class="passport-qr-box" id="mw-success-qr"></div>
          </div>
        </div>

        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:16px;">
          <a class="btn btn-primary" id="mw-open-passport-btn" href="#">Open Full Passport</a>
          <a class="btn btn-secondary" id="mw-open-memories-btn" href="#">View My Timeline</a>
          <button type="button" class="btn btn-secondary" id="mw-copy-pass-link">Copy Return Link</button>
          <button type="button" class="btn btn-secondary" id="mw-upload-more-btn">Upload More Photos</button>
        </div>
      </div>
    </section>
  </div>
</main>

<script>
window.MW_UPLOAD_CONFIG = {
  maxFileBytes: <?= (int) MAX_FILE_SIZE_BYTES ?>,
  maxFiles: <?= (int) MAX_FILES_PER_SESSION ?>,
  uploadEndpoint: <?= json_encode(app_url('api/upload.php')) ?>,
  visitorsEndpoint: <?= json_encode(app_url('api/visitors.php')) ?>
};
</script>

<?php
render_public_footer(['assets/js/qrcode.js', 'assets/js/upload.js']);
