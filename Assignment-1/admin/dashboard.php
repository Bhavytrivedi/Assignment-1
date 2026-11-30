<?php
require_once dirname(__DIR__) . '/includes/admin_partials.php';
render_admin_shell_start('Dashboard', 'dashboard');
?>

<div class="admin-header">
  <div>
    <h1>Control Room Dashboard</h1>
    <p style="margin:4px 0 0;color:var(--text-secondary);">Real-time overview of visitor stories, moderation queue, and the Live Memory Wall.</p>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a class="btn btn-primary btn-sm" href="<?= e(app_url('admin/photos.php?status=pending')) ?>">Review Pending Queue</a>
    <a class="btn btn-secondary btn-sm" href="<?= e(app_url('display.php')) ?>" target="_blank" rel="noopener">Launch Live Wall</a>
  </div>
</div>

<section class="kpi-grid" id="mw-kpi-grid">
  <div class="kpi-card"><div class="kpi-label">Total Visitors</div><div class="kpi-value" id="kpi-total-visitors">—</div></div>
  <div class="kpi-card"><div class="kpi-label">Returning Visitors</div><div class="kpi-value" id="kpi-returning-visitors">—</div></div>
  <div class="kpi-card"><div class="kpi-label">Pending Approval</div><div class="kpi-value" id="kpi-pending-photos" style="color:var(--warning);">—</div></div>
  <div class="kpi-card"><div class="kpi-label">Approved on Wall</div><div class="kpi-value" id="kpi-approved-photos" style="color:var(--success);">—</div></div>
  <div class="kpi-card"><div class="kpi-label">Total Photos</div><div class="kpi-value" id="kpi-total-photos">—</div></div>
  <div class="kpi-card"><div class="kpi-label">Today's Uploads</div><div class="kpi-value" id="kpi-today-uploads">—</div></div>
  <div class="kpi-card"><div class="kpi-label">Active Events</div><div class="kpi-value" id="kpi-active-events">—</div></div>
  <div class="kpi-card"><div class="kpi-label">Slideshow Status</div><div class="kpi-value" id="kpi-slideshow-status" style="font-size:1.3rem;">—</div></div>
</section>

<div class="admin-panels-grid">
  <section class="admin-panel">
    <div class="toolbar">
      <h2 style="margin:0;font-family:var(--font-display);font-size:1.2rem;">Recent Uploads</h2>
      <a class="btn btn-secondary btn-sm" href="<?= e(app_url('admin/photos.php')) ?>">View All Photos</a>
    </div>
    <div id="mw-dash-recent-photos" class="mod-grid"></div>
  </section>

  <div style="display:flex;flex-direction:column;gap:18px;">
    <section class="admin-panel">
      <h2 style="margin:0 0 12px;font-family:var(--font-display);font-size:1.2rem;">Remote Slideshow Controls</h2>
      <p style="margin:0 0 14px;font-size:0.86rem;color:var(--text-secondary);">
        Commands dispatch to connected TV/projector displays on the next 5-second sync without refreshing the screen.
      </p>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" class="btn btn-secondary btn-sm js-remote-cmd" data-cmd="previous">Previous</button>
        <button type="button" class="btn btn-primary btn-sm js-remote-cmd" data-cmd="play">Play</button>
        <button type="button" class="btn btn-secondary btn-sm js-remote-cmd" data-cmd="pause">Pause</button>
        <button type="button" class="btn btn-secondary btn-sm js-remote-cmd" data-cmd="next">Next</button>
        <button type="button" class="btn btn-gold btn-sm js-remote-cmd" data-cmd="celebrate">Trigger Arrival Sparkle</button>
      </div>
    </section>

    <section class="admin-panel">
      <h2 style="margin:0 0 12px;font-family:var(--font-display);font-size:1.2rem;">Recent Activity</h2>
      <div id="mw-dash-activity" style="display:flex;flex-direction:column;gap:10px;font-size:0.86rem;"></div>
    </section>
  </div>
</div>

<?php
render_admin_shell_end("window.MementoAdmin?.initDashboard();");
