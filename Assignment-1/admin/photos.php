<?php
require_once dirname(__DIR__) . '/includes/admin_partials.php';
render_admin_shell_start('Photo Moderation', 'photos');
$events = db()->query('SELECT event_uuid, name FROM events ORDER BY created_at DESC')->fetchAll();
$initialStatus = $_GET['status'] ?? 'all';
?>

<div class="admin-header">
  <div>
    <h1>Photo Moderation Queue</h1>
    <p style="margin:4px 0 0;color:var(--text-secondary);">Only photos with explicit visitor consent and <strong>Approved</strong> status appear on the Live Wall.</p>
  </div>
</div>

<section class="admin-panel" style="margin-bottom:18px;">
  <div class="toolbar" style="margin-bottom:0;">
    <div class="toolbar-group">
      <select class="form-control" id="mw-mod-status" style="width:auto;padding:9px 12px;">
        <option value="all" <?= $initialStatus === 'all' ? 'selected' : '' ?>>All Statuses</option>
        <option value="pending" <?= $initialStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
        <option value="approved" <?= $initialStatus === 'approved' ? 'selected' : '' ?>>Approved</option>
        <option value="rejected" <?= $initialStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        <option value="hidden" <?= $initialStatus === 'hidden' ? 'selected' : '' ?>>Hidden</option>
      </select>

      <select class="form-control" id="mw-mod-event" style="width:auto;padding:9px 12px;">
        <option value="">All Events</option>
        <?php foreach ($events as $ev): ?>
          <option value="<?= e($ev['event_uuid']) ?>"><?= e($ev['name']) ?></option>
        <?php endforeach; ?>
      </select>

      <input class="form-control" type="search" id="mw-mod-search" placeholder="Search visitor or caption..." style="width:230px;padding:9px 12px;">
    </div>

    <div class="toolbar-group">
      <label style="display:inline-flex;align-items:center;gap:6px;font-size:0.86rem;cursor:pointer;">
        <input type="checkbox" id="mw-mod-select-all"> Select All
      </label>
      <button type="button" class="btn btn-primary btn-sm" id="mw-bulk-approve">Approve Selected</button>
      <button type="button" class="btn btn-secondary btn-sm" id="mw-bulk-reject">Reject Selected</button>
      <button type="button" class="btn btn-danger btn-sm" id="mw-bulk-delete">Delete Selected</button>
    </div>
  </div>
</section>

<div class="mod-grid" id="mw-mod-grid"></div>

<!-- Preview Modal -->
<div class="modal-backdrop" id="mw-mod-preview-modal" role="dialog" aria-modal="true">
  <div class="modal-dialog" style="max-width:680px;">
    <div class="modal-header">
      <h3 class="modal-title" id="mw-prev-visitor">Photo Preview</h3>
      <button type="button" class="btn btn-secondary btn-sm" id="mw-prev-close">Close</button>
    </div>
    <img id="mw-prev-img" src="" alt="Preview" style="width:100%;max-height:55vh;object-fit:contain;border-radius:10px;background:#070b14;">
    <div id="mw-prev-details" style="margin-top:12px;font-size:0.88rem;color:var(--text-secondary);"></div>
  </div>
</div>

<?php
render_admin_shell_end("window.MementoAdmin?.initPhotos();");
