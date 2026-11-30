<?php
require_once dirname(__DIR__) . '/includes/admin_partials.php';
render_admin_shell_start('Slideshow Control', 'settings');
$settings = get_slideshow_settings();
?>

<div class="admin-header">
  <div>
    <h1>Slideshow &amp; Wall Control</h1>
    <p style="margin:4px 0 0;color:var(--text-secondary);">Live wall settings apply automatically to connected TVs and projectors within 5 seconds.</p>
  </div>
  <a class="btn btn-secondary btn-sm" href="<?= e(app_url('display.php')) ?>" target="_blank" rel="noopener">Preview Live Wall &nearr;</a>
</div>

<div class="admin-panels-grid">
  <section class="admin-panel">
    <h2 style="margin:0 0 14px;font-family:var(--font-display);font-size:1.2rem;">Presentation Settings</h2>
    <form id="mw-settings-form">
      <div class="form-group">
        <label class="form-label" for="mw-set-mode">Slideshow Mode</label>
        <select class="form-control" id="mw-set-mode">
          <option value="cinematic" <?= $settings['mode'] === 'cinematic' ? 'selected' : '' ?>>Cinematic (Full-screen single memory)</option>
          <option value="collage" <?= $settings['mode'] === 'collage' ? 'selected' : '' ?>>Memory Collage (Multi-photo composition)</option>
          <option value="grid" <?= $settings['mode'] === 'grid' ? 'selected' : '' ?>>Gallery Grid (Clean memory tiles)</option>
          <option value="spotlight" <?= $settings['mode'] === 'spotlight' ? 'selected' : '' ?>>Spotlight (Featured center + thumbnail rail)</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="mw-set-theme">Wall &amp; Site Theme</label>
        <select class="form-control" id="mw-set-theme">
          <?php foreach (VALID_THEMES as $key => $info): ?>
            <option value="<?= e($key) ?>" <?= $settings['theme'] === $key ? 'selected' : '' ?>>
              <?= e($info['label']) ?> — <?= e($info['tagline']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group">
          <label class="form-label" for="mw-set-duration">Slide Duration (seconds)</label>
          <input class="form-control" type="number" id="mw-set-duration" min="3" max="60" value="<?= (int) $settings['photo_duration'] ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="mw-set-transition">Transition Style</label>
          <select class="form-control" id="mw-set-transition">
            <option value="fade" <?= $settings['transition'] === 'fade' ? 'selected' : '' ?>>Fade</option>
            <option value="slide" <?= $settings['transition'] === 'slide' ? 'selected' : '' ?>>Slide</option>
            <option value="zoom" <?= $settings['transition'] === 'zoom' ? 'selected' : '' ?>>Zoom</option>
          </select>
        </div>
      </div>

      <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:18px;">
        <label class="switch-row"><span>Show Visitor Names on Wall</span><input type="checkbox" id="mw-set-names" <?= $settings['show_names'] ? 'checked' : '' ?>></label>
        <label class="switch-row"><span>Show Photo Captions</span><input type="checkbox" id="mw-set-captions" <?= $settings['show_captions'] ? 'checked' : '' ?>></label>
        <label class="switch-row"><span>Shuffle Playback Order</span><input type="checkbox" id="mw-set-shuffle" <?= $settings['shuffle'] ? 'checked' : '' ?>></label>
        <label class="switch-row"><span>Loop Slideshow Continuously</span><input type="checkbox" id="mw-set-loop" <?= $settings['loop_on'] ? 'checked' : '' ?>></label>
        <label class="switch-row"><span>Celebrate New Memory Arrivals</span><input type="checkbox" id="mw-set-celebrate" <?= $settings['celebrate_new'] ? 'checked' : '' ?>></label>
        <label class="switch-row"><span>Enable Event Selection for Visitors</span><input type="checkbox" id="mw-set-events" <?= $settings['events_enabled'] ? 'checked' : '' ?>></label>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">Save &amp; Sync Slideshow Settings</button>
    </form>
  </section>

  <div style="display:flex;flex-direction:column;gap:18px;">
    <section class="admin-panel">
      <h2 style="margin:0 0 12px;font-family:var(--font-display);font-size:1.2rem;">Live Playback Remote</h2>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" class="btn btn-secondary btn-sm js-remote-cmd" data-cmd="previous">Previous Slide</button>
        <button type="button" class="btn btn-primary btn-sm js-remote-cmd" data-cmd="play">Play Wall</button>
        <button type="button" class="btn btn-secondary btn-sm js-remote-cmd" data-cmd="pause">Pause Wall</button>
        <button type="button" class="btn btn-secondary btn-sm js-remote-cmd" data-cmd="next">Next Slide</button>
        <button type="button" class="btn btn-gold btn-sm js-remote-cmd" data-cmd="celebrate">Trigger Celebration</button>
      </div>
    </section>

    <section class="admin-panel">
      <h2 style="margin:0 0 12px;font-family:var(--font-display);font-size:1.2rem;">System Policy &amp; Limits</h2>
      <div style="font-size:0.88rem;color:var(--text-secondary);line-height:1.75;">
        <div><strong>Max Photo Size:</strong> <?= e(format_bytes(MAX_FILE_SIZE_BYTES)) ?></div>
        <div><strong>Max Photos Per Session:</strong> <?= (int) MAX_FILES_PER_SESSION ?></div>
        <div><strong>Moderation Gate:</strong> <?= REQUIRE_APPROVAL ? 'Enabled (Pending until approved)' : 'Auto-Approve' ?></div>
        <div><strong>Configured Retention Note:</strong> <?= (int) RETENTION_DAYS ?> days</div>
      </div>
    </section>
  </div>
</div>

<?php
render_admin_shell_end("window.MementoAdmin?.initSettings();");
