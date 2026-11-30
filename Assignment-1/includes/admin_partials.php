<?php
/**
 * Shared Admin Control Room Shell & Layout Partials.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

function render_admin_shell_start(string $title, string $activeKey): array
{
    $admin = require_admin_page();
    $settings = get_slideshow_settings();
    $csrf = csrf_token();
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($settings['theme']) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e($csrf) ?>">
  <title><?= e($title) ?> — <?= e(APP_NAME) ?> Admin</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(app_url('assets/images/logo.svg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/main.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/admin.css')) ?>">
</head>
<body>
<div class="admin-shell">
  <aside class="admin-sidebar">
    <a class="brand" href="<?= e(app_url('admin/dashboard.php')) ?>">
      <img src="<?= e(app_url('assets/images/logo.svg')) ?>" alt="MementoWall">
      <span>
        <?= e(APP_NAME) ?>
        <span class="brand-sub">Control Room</span>
      </span>
    </a>

    <nav class="admin-nav" aria-label="Admin navigation">
      <a class="admin-nav-link <?= $activeKey === 'dashboard' ? 'active' : '' ?>" href="<?= e(app_url('admin/dashboard.php')) ?>">Dashboard</a>
      <a class="admin-nav-link <?= $activeKey === 'photos' ? 'active' : '' ?>" href="<?= e(app_url('admin/photos.php')) ?>">Photo Moderation</a>
      <a class="admin-nav-link <?= $activeKey === 'visitors' ? 'active' : '' ?>" href="<?= e(app_url('admin/visitors.php')) ?>">Visitors</a>
      <a class="admin-nav-link <?= $activeKey === 'events' ? 'active' : '' ?>" href="<?= e(app_url('admin/events.php')) ?>">Events &amp; Themes</a>
      <a class="admin-nav-link <?= $activeKey === 'settings' ? 'active' : '' ?>" href="<?= e(app_url('admin/settings.php')) ?>">Slideshow Control</a>
      <a class="admin-nav-link" href="<?= e(app_url('display.php')) ?>" target="_blank" rel="noopener">Open Live Wall &nearr;</a>
      <a class="admin-nav-link" href="<?= e(app_url('index.php')) ?>" target="_blank" rel="noopener">Visitor Upload &nearr;</a>
    </nav>

    <div style="margin-top:auto;padding-top:14px;border-top:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between;gap:10px;">
      <div style="font-size:0.84rem;">
        <div style="color:var(--text-muted);">Signed in as</div>
        <strong><?= e($admin['username']) ?></strong>
      </div>
      <form method="POST" action="<?= e(app_url('admin/logout.php')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-secondary btn-sm">Logout</button>
      </form>
    </div>
  </aside>

  <main class="admin-main">
<?php
    return $admin;
}

function render_admin_shell_end(string $pageScript = ''): void
{
    ?>
  </main>
</div>
<script src="<?= e(app_url('assets/js/main.js')) ?>"></script>
<script src="<?= e(app_url('assets/js/admin.js')) ?>"></script>
<?php if ($pageScript !== ''): ?>
  <script><?= $pageScript ?></script>
<?php endif; ?>
</body>
</html>
<?php
}
