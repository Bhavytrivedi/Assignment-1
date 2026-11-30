<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

send_security_headers();

$settings = get_slideshow_settings();
$activeEvents = $settings['events_enabled'] ? get_active_events() : [];
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($settings['theme']) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Live Memory Wall — <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(app_url('assets/images/logo.svg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/main.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/slideshow.css')) ?>">
</head>
<body class="wall-body">

<div class="wall-topbar">
  <div class="wall-brand-pill">
    <img src="<?= e(app_url('assets/images/logo.svg')) ?>" alt="MementoWall">
    <div>
      <strong style="font-family:var(--font-display);"><?= e(APP_NAME) ?></strong>
      <span id="mw-wall-event-title" style="color:var(--text-muted);margin-left:8px;">All Approved Memories</span>
    </div>
  </div>

  <div class="wall-status-pill">
    <span class="live-dot" id="mw-live-dot"></span>
    <span id="mw-live-label">Connecting...</span>
    <span style="color:var(--text-muted);">|</span>
    <span id="mw-wall-counter" style="font-weight:600;">0 / 0</span>
  </div>
</div>

<div class="arrival-banner" id="mw-arrival-banner" role="status" aria-live="polite"></div>
<div class="confetti-layer" id="mw-confetti-layer" aria-hidden="true"></div>

<main class="wall-stage">
  <div class="wall-ambient-bg" id="mw-ambient-bg"></div>
  <div class="wall-vignette"></div>
  <div class="wall-content" id="mw-wall-content">
    <div class="wall-empty">
      <div class="skeleton" style="height:28px;width:65%;margin:0 auto 12px;"></div>
      <div class="skeleton" style="height:16px;width:85%;margin:0 auto;"></div>
    </div>
  </div>
</main>

<div class="wall-controls" id="mw-wall-controls" aria-label="Slideshow controls">
  <button type="button" class="btn btn-secondary btn-sm" id="mw-ctrl-prev" title="Previous (Left Arrow)">Prev</button>
  <button type="button" class="btn btn-primary btn-sm" id="mw-ctrl-play" title="Play / Pause (Space)">Pause</button>
  <button type="button" class="btn btn-secondary btn-sm" id="mw-ctrl-next" title="Next (Right Arrow)">Next</button>

  <select class="wall-select" id="mw-ctrl-mode" aria-label="Display mode">
    <option value="cinematic">Cinematic</option>
    <option value="collage">Memory Collage</option>
    <option value="grid">Gallery Grid</option>
    <option value="spotlight">Spotlight</option>
  </select>

  <select class="wall-select" id="mw-ctrl-theme" aria-label="Event theme">
    <?php foreach (VALID_THEMES as $key => $info): ?>
      <option value="<?= e($key) ?>"><?= e($info['label']) ?></option>
    <?php endforeach; ?>
  </select>

  <select class="wall-select" id="mw-ctrl-duration" aria-label="Slide duration">
    <option value="5">5s</option>
    <option value="8">8s</option>
    <option value="10">10s</option>
    <option value="15">15s</option>
    <option value="20">20s</option>
    <option value="30">30s</option>
  </select>

  <select class="wall-select" id="mw-ctrl-transition" aria-label="Transition style">
    <option value="fade">Fade</option>
    <option value="slide">Slide</option>
    <option value="zoom">Zoom</option>
  </select>

  <?php if ($settings['events_enabled'] && count($activeEvents) > 0): ?>
    <select class="wall-select" id="mw-ctrl-event" aria-label="Filter by event">
      <option value="">All Events</option>
      <?php foreach ($activeEvents as $ev): ?>
        <option value="<?= e($ev['event_uuid']) ?>"><?= e($ev['name']) ?></option>
      <?php endforeach; ?>
    </select>
  <?php endif; ?>

  <button type="button" class="wall-toggle-btn" id="mw-ctrl-shuffle">Shuffle</button>
  <button type="button" class="wall-toggle-btn" id="mw-ctrl-loop">Loop</button>
  <button type="button" class="wall-toggle-btn" id="mw-ctrl-names">Names</button>
  <button type="button" class="wall-toggle-btn" id="mw-ctrl-captions">Captions</button>
  <button type="button" class="btn btn-secondary btn-sm" id="mw-ctrl-fullscreen" title="Fullscreen (F)">Fullscreen</button>
  <button type="button" class="btn btn-secondary btn-sm" id="mw-ctrl-hide" title="Hide controls (double-click to show)">Hide</button>
  <a class="btn btn-secondary btn-sm" href="<?= e(app_url('index.php')) ?>">Upload</a>
</div>

<script>
window.MW_WALL_CONFIG = {
  photosEndpoint: <?= json_encode(app_url('api/photos.php')) ?>,
  uploadUrl: <?= json_encode(app_url('index.php')) ?>,
  initialSettings: <?= json_encode($settings) ?>
};
</script>
<script src="<?= e(app_url('assets/js/main.js')) ?>"></script>
<script src="<?= e(app_url('assets/js/slideshow.js')) ?>"></script>
</body>
</html>
