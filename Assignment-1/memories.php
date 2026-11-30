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

$groupedPhotos = [];
$stats = null;
$publicPhotos = [];

if ($visitor !== null && $rawToken !== null) {
    set_visitor_cookie($rawToken);
    $stats = get_visitor_stats((int) $visitor['id']);

    $stmt = db()->prepare(
        'SELECT p.photo_uuid, p.original_filename, p.caption, p.status, p.consent,
                p.file_size, p.uploaded_at, e.name AS event_name
         FROM photos p
         LEFT JOIN events e ON e.id = p.event_id
         WHERE p.visitor_id = :vid
         ORDER BY p.uploaded_at DESC, p.id DESC'
    );
    $stmt->execute([':vid' => (int) $visitor['id']]);
    $rows = $stmt->fetchAll();

    foreach ($rows as $row) {
        $dateKey = date('F j, Y', strtotime($row['uploaded_at']));
        $groupedPhotos[$dateKey][] = $row;
    }
} else {
    // Public approved highlights (consented & approved only)
    $pubStmt = db()->query(
        "SELECT p.photo_uuid, p.caption, p.uploaded_at, v.name AS visitor_name, e.name AS event_name
         FROM photos p
         INNER JOIN visitors v ON v.id = p.visitor_id
         LEFT JOIN events e ON e.id = p.event_id
         WHERE p.status = 'approved' AND p.consent = 1 AND v.status = 'active'
         ORDER BY COALESCE(p.approved_at, p.uploaded_at) DESC
         LIMIT 36"
    );
    $publicPhotos = $pubStmt->fetchAll();
}

render_public_head('Memory Timeline', $settings['theme'], ['assets/css/memories.css']);
render_public_nav('memories', $rawToken);
?>

<main class="container" style="padding-bottom:48px;">
  <?php if ($visitor !== null && $stats !== null): ?>
    <section class="memories-hero">
      <div>
        <span class="badge badge-approved">Personal Memory Timeline</span>
        <h1 style="margin:8px 0 6px;font-family:var(--font-display);font-size:clamp(1.7rem,3.4vw,2.4rem);">
          <?= e($visitor['name']) ?>'s Memories
        </h1>
        <p style="margin:0;color:var(--text-secondary);">
          Every moment you contributed is connected here under your Memory Passport.
        </p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a class="btn btn-primary" href="<?= e(app_url('index.php?token=' . urlencode($rawToken))) ?>">Upload More Memories</a>
        <a class="btn btn-secondary" href="<?= e(app_url('visitor-pass.php?token=' . urlencode($rawToken))) ?>">View Passport &amp; QR</a>
      </div>
    </section>

    <section class="visitor-summary-strip">
      <div class="summary-tile">
        <strong><?= (int) $stats['total_photos'] ?></strong>
        <span>Total Uploaded</span>
      </div>
      <div class="summary-tile">
        <strong><?= (int) $stats['approved_photos'] ?></strong>
        <span>Live on Wall</span>
      </div>
      <div class="summary-tile">
        <strong><?= e(date('M j, Y', strtotime($visitor['created_at']))) ?></strong>
        <span>First Visit</span>
      </div>
      <div class="summary-tile">
        <strong><?= e(date('M j, Y • g:i A', strtotime($visitor['last_visit']))) ?></strong>
        <span>Latest Visit</span>
      </div>
    </section>

    <?php if (empty($groupedPhotos)): ?>
      <div class="glass-card" style="padding:36px;text-align:center;">
        <h2 style="margin:0 0 8px;font-family:var(--font-display);">No photos in your timeline yet</h2>
        <p style="margin:0 0 18px;color:var(--text-secondary);">Upload your first snapshot to begin building your story.</p>
        <a class="btn btn-primary" href="<?= e(app_url('index.php?token=' . urlencode($rawToken))) ?>">Upload Photos</a>
      </div>
    <?php else: ?>
      <?php foreach ($groupedPhotos as $dateLabel => $items): ?>
        <section class="timeline-group">
          <h2 class="timeline-date-heading"><?= e($dateLabel) ?></h2>
          <div class="story-grid">
            <?php foreach ($items as $item):
                $photoUrl = app_url('photo.php?id=' . urlencode($item['photo_uuid']) . '&token=' . urlencode($rawToken));
                $downloadUrl = app_url('photo.php?id=' . urlencode($item['photo_uuid']) . '&download=1&token=' . urlencode($rawToken));
                $statusClass = 'badge-' . $item['status'];
                $metaLine = date('g:i A', strtotime($item['uploaded_at'])) . ($item['event_name'] ? ' • ' . $item['event_name'] : '');
            ?>
              <article class="story-card">
                <div
                  class="story-card-media js-open-lightbox"
                  data-url="<?= e($photoUrl) ?>"
                  data-download-url="<?= e($downloadUrl) ?>"
                  data-caption="<?= e($item['caption'] ?: $item['original_filename']) ?>"
                  data-meta="<?= e($metaLine) ?>"
                >
                  <img src="<?= e($photoUrl) ?>" alt="<?= e($item['caption'] ?: 'Uploaded memory') ?>" loading="lazy">
                  <span class="badge <?= e($statusClass) ?> story-card-badge"><?= e($item['status']) ?></span>
                </div>
                <div class="story-card-body">
                  <div style="font-weight:600;font-size:0.95rem;">
                    <?= e($item['caption'] ?: $item['original_filename']) ?>
                  </div>
                  <div style="font-size:0.8rem;color:var(--text-muted);">
                    <?= e($metaLine) ?> • <?= e(format_bytes((int) $item['file_size'])) ?>
                  </div>
                  <div class="story-card-actions">
                    <a class="btn btn-secondary btn-sm" href="<?= e($downloadUrl) ?>">Download</a>
                    <button
                      type="button"
                      class="btn btn-danger btn-sm js-delete-own-photo"
                      data-uuid="<?= e($item['photo_uuid']) ?>"
                    >Remove</button>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>

  <?php else: ?>
    <section class="memories-hero">
      <div>
        <span class="badge badge-approved">Community Memory Wall</span>
        <h1 style="margin:8px 0 6px;font-family:var(--font-display);font-size:clamp(1.7rem,3.4vw,2.4rem);">
          Shared Memory Gallery
        </h1>
        <p style="margin:0;color:var(--text-secondary);">
          Browse approved memories from the event, or enter your Memory Passport token to see your personal timeline.
        </p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a class="btn btn-primary" href="<?= e(app_url('index.php')) ?>">Add Your Memories</a>
        <a class="btn btn-secondary" href="<?= e(app_url('visitor-pass.php')) ?>">Enter Passport Token</a>
      </div>
    </section>

    <?php if (empty($publicPhotos)): ?>
      <div class="glass-card" style="padding:36px;text-align:center;">
        <h2 style="margin:0 0 8px;font-family:var(--font-display);">No approved public memories yet</h2>
        <p style="margin:0 0 18px;color:var(--text-secondary);">
          Be the first to share a photo — once approved by the moderator, it will appear here and on the Live Wall.
        </p>
        <a class="btn btn-primary" href="<?= e(app_url('index.php')) ?>">Share First Photo</a>
      </div>
    <?php else: ?>
      <div class="story-grid">
        <?php foreach ($publicPhotos as $pub):
            $photoUrl = app_url('photo.php?id=' . urlencode($pub['photo_uuid']));
            $downloadUrl = app_url('photo.php?id=' . urlencode($pub['photo_uuid']) . '&download=1');
            $metaLine = $pub['visitor_name'] . ' • ' . date('M j, Y', strtotime($pub['uploaded_at'])) . ($pub['event_name'] ? ' • ' . $pub['event_name'] : '');
        ?>
          <article class="story-card">
            <div
              class="story-card-media js-open-lightbox"
              data-url="<?= e($photoUrl) ?>"
              data-download-url="<?= e($downloadUrl) ?>"
              data-caption="<?= e($pub['caption'] ?: ('Shared by ' . $pub['visitor_name'])) ?>"
              data-meta="<?= e($metaLine) ?>"
            >
              <img src="<?= e($photoUrl) ?>" alt="<?= e($pub['caption'] ?: $pub['visitor_name']) ?>" loading="lazy">
            </div>
            <div class="story-card-body">
              <div style="font-weight:700;font-family:var(--font-display);"><?= e($pub['visitor_name']) ?></div>
              <?php if (!empty($pub['caption'])): ?>
                <div style="font-size:0.9rem;color:var(--text-secondary);"><?= e($pub['caption']) ?></div>
              <?php endif; ?>
              <div style="font-size:0.78rem;color:var(--text-muted);margin-top:auto;">
                <?= e(date('M j, Y • g:i A', strtotime($pub['uploaded_at']))) ?>
                <?= $pub['event_name'] ? ' • ' . e($pub['event_name']) : '' ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</main>

<!-- Fullscreen Lightbox -->
<div class="lightbox-backdrop" id="mw-lightbox" role="dialog" aria-modal="true" aria-label="Photo lightbox">
  <div class="lightbox-inner">
    <img id="mw-lb-img" src="" alt="Full size memory">
    <div class="lightbox-bar">
      <div>
        <div id="mw-lb-caption" style="font-weight:700;font-family:var(--font-display);font-size:1.1rem;"></div>
        <div id="mw-lb-meta" style="font-size:0.84rem;color:var(--text-muted);"></div>
      </div>
      <div style="display:flex;gap:10px;">
        <a class="btn btn-secondary btn-sm" id="mw-lb-download" href="#" download>Download</a>
        <button type="button" class="btn btn-primary btn-sm" id="mw-lb-close">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
window.MW_MEMORIES_CONFIG = {
  rawToken: <?= json_encode($rawToken) ?>,
  memoriesEndpoint: <?= json_encode(app_url('api/memories.php')) ?>
};
</script>

<?php
render_public_footer(['assets/js/memories.js']);
