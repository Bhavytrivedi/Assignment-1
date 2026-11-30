<?php
require_once dirname(__DIR__) . '/includes/admin_partials.php';
render_admin_shell_start('Events & Themes', 'events');
?>

<div class="admin-header">
  <div>
    <h1>Events &amp; Themes</h1>
    <p style="margin:4px 0 0;color:var(--text-secondary);">Create occasions for visitors to tag photos into and pair them with curated visual themes.</p>
  </div>
</div>

<div class="admin-panels-grid">
  <section class="admin-panel">
    <h2 style="margin:0 0 14px;font-family:var(--font-display);font-size:1.2rem;" id="mw-event-form-title">Create New Event</h2>
    <form id="mw-event-form">
      <input type="hidden" id="mw-ev-uuid" value="">
      <div class="form-group">
        <label class="form-label" for="mw-ev-name">Event Name</label>
        <input class="form-control" type="text" id="mw-ev-name" maxlength="120" required placeholder="e.g. Convocation Night 2026">
      </div>
      <div class="form-group">
        <label class="form-label" for="mw-ev-theme">Event Theme</label>
        <select class="form-control" id="mw-ev-theme">
          <?php foreach (VALID_THEMES as $key => $info): ?>
            <option value="<?= e($key) ?>"><?= e($info['label']) ?> — <?= e($info['tagline']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label" for="mw-ev-desc">Description (Optional)</label>
        <textarea class="form-control" id="mw-ev-desc" rows="2" maxlength="500"></textarea>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group">
          <label class="form-label" for="mw-ev-start">Start Date</label>
          <input class="form-control" type="date" id="mw-ev-start">
        </div>
        <div class="form-group">
          <label class="form-label" for="mw-ev-end">End Date</label>
          <input class="form-control" type="date" id="mw-ev-end">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label" for="mw-ev-status">Status</label>
        <select class="form-control" id="mw-ev-status">
          <option value="active">Active (Visible to Visitors)</option>
          <option value="inactive">Inactive</option>
        </select>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary" id="mw-ev-submit">Save Event</button>
        <button type="button" class="btn btn-secondary" id="mw-ev-reset" style="display:none;">Cancel Edit</button>
      </div>
    </form>
  </section>

  <section class="admin-panel">
    <h2 style="margin:0 0 14px;font-family:var(--font-display);font-size:1.2rem;">Configured Events</h2>
    <div id="mw-events-list" style="display:flex;flex-direction:column;gap:12px;"></div>
  </section>
</div>

<?php
render_admin_shell_end("window.MementoAdmin?.initEvents();");
