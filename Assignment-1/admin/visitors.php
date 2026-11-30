<?php
require_once dirname(__DIR__) . '/includes/admin_partials.php';
render_admin_shell_start('Visitors', 'visitors');
?>

<div class="admin-header">
  <div>
    <h1>Visitor Passports</h1>
    <p style="margin:4px 0 0;color:var(--text-secondary);">Manage returning visitor identities, inspect contributed photos, or revoke/remove passes.</p>
  </div>
  <input class="form-control" type="search" id="mw-vis-search" placeholder="Search visitor name or UUID..." style="width:270px;padding:9px 12px;">
</div>

<div class="table-wrap">
  <table class="data-table">
    <thead>
      <tr>
        <th>Visitor</th>
        <th>Status</th>
        <th>Photos (Live / Pending)</th>
        <th>First Visit</th>
        <th>Latest Visit</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody id="mw-visitors-tbody"></tbody>
  </table>
</div>

<div class="modal-backdrop" id="mw-visitor-modal" role="dialog" aria-modal="true">
  <div class="modal-dialog" style="max-width:740px;max-height:86vh;overflow:auto;">
    <div class="modal-header">
      <h3 class="modal-title" id="mw-vis-modal-title">Visitor Memories</h3>
      <button type="button" class="btn btn-secondary btn-sm" id="mw-vis-modal-close">Close</button>
    </div>
    <div id="mw-vis-modal-meta" style="font-size:0.86rem;color:var(--text-secondary);margin-bottom:14px;"></div>
    <div class="mod-grid" id="mw-vis-modal-photos"></div>
  </div>
</div>

<?php
render_admin_shell_end("window.MementoAdmin?.initVisitors();");
