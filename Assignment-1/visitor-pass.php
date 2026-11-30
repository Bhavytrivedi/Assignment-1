<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/partials.php';

send_security_headers();

$settings = get_slideshow_settings();
$visitor = find_visitor_from_request();
$rawToken = $visitor['raw_token'] ?? null;

if ($visitor !== null && $rawToken !== null) {
    set_visitor_cookie($rawToken);
    $stats = get_visitor_stats((int) $visitor['id']);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $passportUrl = $scheme . '://' . $host . app_url('visitor-pass.php?token=' . urlencode($rawToken));
    $memoriesUrl = app_url('memories.php?token=' . urlencode($rawToken));
    $uploadUrl = app_url('index.php?token=' . urlencode($rawToken));
} else {
    $stats = null;
    $passportUrl = null;
    $memoriesUrl = null;
    $uploadUrl = app_url('index.php');
}

render_public_head('Memory Passport', $settings['theme'], ['assets/css/upload.css']);
render_public_nav('passport', $rawToken);
?>

<main class="container" style="padding-top:38px;padding-bottom:48px;">
  <?php if ($visitor !== null && $stats !== null): ?>
    <div style="text-align:center;max-width:680px;margin:0 auto 20px;">
      <span class="badge badge-approved">Verified Visitor Identity</span>
      <h1 style="font-family:var(--font-display);margin:10px 0 8px;">Your MementoWall Memory Passport</h1>
      <p style="color:var(--text-secondary);margin:0;">
        Keep this digital pass to revisit your uploaded memories, add more photos under the same identity, or manage your token.
      </p>
    </div>

    <section class="passport-card" aria-label="Digital Memory Passport">
      <div class="passport-top">
        <div style="display:flex;align-items:center;gap:12px;">
          <img src="<?= e(app_url('assets/images/logo.svg')) ?>" alt="MementoWall" style="width:38px;height:38px;border-radius:10px;">
          <div>
            <div style="font-size:0.72rem;letter-spacing:0.12em;color:var(--accent-gold);font-weight:700;">MEMENTOWALL • MEMORY PASSPORT</div>
            <div style="font-family:var(--font-display);font-size:1.4rem;font-weight:700;"><?= e($visitor['name']) ?></div>
          </div>
        </div>
        <span class="badge badge-active">Active</span>
      </div>

      <div class="passport-body">
        <div>
          <div style="font-size:0.84rem;color:var(--text-secondary);line-height:1.7;">
            <div><strong>Pass ID:</strong> <code><?= e(substr($visitor['visitor_uuid'], 0, 13)) ?>...</code></div>
            <div><strong>First Visit:</strong> <?= e(date('M j, Y • g:i A', strtotime($visitor['created_at']))) ?></div>
            <div><strong>Latest Visit:</strong> <?= e(date('M j, Y • g:i A', strtotime($visitor['last_visit']))) ?></div>
          </div>

          <div class="passport-stats">
            <div class="passport-stat">
              <strong><?= (int) $stats['total_photos'] ?></strong>
              <span>Memories</span>
            </div>
            <div class="passport-stat">
              <strong><?= (int) $stats['approved_photos'] ?></strong>
              <span>On Wall</span>
            </div>
            <div class="passport-stat">
              <strong><?= (int) $stats['pending_photos'] ?></strong>
              <span>Pending</span>
            </div>
          </div>
        </div>

        <div class="passport-qr-box" id="mw-passport-qr"></div>
      </div>

      <div style="margin-top:18px;padding-top:14px;border-top:1px solid rgba(255,255,255,0.1);font-size:0.78rem;color:var(--text-muted);">
        Your QR code contains only a randomized non-personal return link — no email, phone, or internal database IDs.
      </div>
    </section>

    <div class="no-print" style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;max-width:720px;margin:20px auto 0;">
      <a class="btn btn-primary" href="<?= e($memoriesUrl) ?>">Open My Memory Timeline</a>
      <a class="btn btn-secondary" href="<?= e($uploadUrl) ?>">Upload More Memories</a>
      <button type="button" class="btn btn-secondary" id="mw-copy-passport-btn">Copy Return Link</button>
      <button type="button" class="btn btn-secondary" id="mw-download-passport-btn">Download PNG Pass</button>
      <button type="button" class="btn btn-secondary" id="mw-print-passport-btn">Print Pass</button>
      <button type="button" class="btn btn-secondary" id="mw-regen-token-btn">Regenerate Token</button>
      <button type="button" class="btn btn-danger" id="mw-revoke-token-btn">Revoke Pass</button>
    </div>

    <script>
      window.MW_PASSPORT_CONFIG = {
        rawToken: <?= json_encode($rawToken) ?>,
        passportUrl: <?= json_encode($passportUrl) ?>,
        visitorName: <?= json_encode($visitor['name']) ?>,
        totalPhotos: <?= (int) $stats['total_photos'] ?>,
        firstVisit: <?= json_encode(date('M j, Y', strtotime($visitor['created_at']))) ?>,
        latestVisit: <?= json_encode(date('M j, Y', strtotime($visitor['last_visit']))) ?>,
        visitorsEndpoint: <?= json_encode(app_url('api/visitors.php')) ?>
      };
    </script>
  <?php else: ?>
    <section class="glass-card" style="max-width:560px;margin:20px auto;padding:28px;">
      <h1 style="margin:0 0 8px;font-family:var(--font-display);font-size:1.6rem;">Access Your Memory Passport</h1>
      <p style="margin:0 0 20px;color:var(--text-secondary);">
        Already uploaded photos on another device? Paste your Memory Passport token or open your saved return link to reconnect to your memories.
      </p>

      <form method="GET" action="<?= e(app_url('visitor-pass.php')) ?>">
        <div class="form-group">
          <label class="form-label" for="mw-lookup-token">Memory Passport Token</label>
          <input
            class="form-control"
            type="text"
            id="mw-lookup-token"
            name="token"
            placeholder="Paste your 64-character passport token..."
            required
          >
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <button class="btn btn-primary" type="submit">Open My Passport</button>
          <a class="btn btn-secondary" href="<?= e(app_url('index.php')) ?>">Upload First Memory</a>
        </div>
      </form>
    </section>
  <?php endif; ?>
</main>

<?php
render_public_footer(['assets/js/qrcode.js', 'assets/js/passport.js']);
