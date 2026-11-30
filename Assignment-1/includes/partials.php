<?php
/**
 * Shared HTML Head, Navigation, and Footer Partials for Public Pages.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

function render_public_head(string $title, string $theme = 'midnight', array $extraCss = []): void
{
    $csrf = csrf_token();
    $fullTitle = $title . ' — ' . APP_NAME;
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e($csrf) ?>">
  <title><?= e($fullTitle) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(app_url('assets/images/logo.svg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/main.css')) ?>">
  <?php foreach ($extraCss as $cssPath): ?>
    <link rel="stylesheet" href="<?= e(app_url($cssPath)) ?>">
  <?php endforeach; ?>
</head>
<body>
<?php
}

function render_public_nav(string $activePage = 'upload', ?string $visitorToken = null): void
{
    $passHref = $visitorToken ? app_url('visitor-pass.php?token=' . urlencode($visitorToken)) : app_url('visitor-pass.php');
    $memHref = $visitorToken ? app_url('memories.php?token=' . urlencode($visitorToken)) : app_url('memories.php');
    $uploadHref = $visitorToken ? app_url('index.php?token=' . urlencode($visitorToken)) : app_url('index.php');
    ?>
<header class="site-header">
  <div class="container nav-bar">
    <a class="brand" href="<?= e($uploadHref) ?>">
      <img src="<?= e(app_url('assets/images/logo.svg')) ?>" alt="MementoWall Logo">
      <span>
        <?= e(APP_NAME) ?>
        <span class="brand-sub"><?= e(APP_TAGLINE) ?></span>
      </span>
    </a>

    <button class="nav-toggle" id="mw-nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
      </svg>
    </button>

    <nav class="nav-links" id="mw-nav-links" aria-label="Main Navigation">
      <a class="nav-link <?= $activePage === 'upload' ? 'active' : '' ?>" href="<?= e($uploadHref) ?>">Share Memories</a>
      <a class="nav-link <?= $activePage === 'memories' ? 'active' : '' ?>" href="<?= e($memHref) ?>">Memory Timeline</a>
      <a class="nav-link <?= $activePage === 'passport' ? 'active' : '' ?>" href="<?= e($passHref) ?>">Memory Passport</a>
      <a class="nav-link" href="<?= e(app_url('display.php')) ?>" target="_blank" rel="noopener">Live Wall</a>
      <a class="nav-link" href="<?= e(app_url('admin/login.php')) ?>">Admin</a>
    </nav>
  </div>
</header>
<?php
}

function render_public_footer(array $extraJs = []): void
{
    ?>
<footer class="site-footer">
  <div class="container footer-inner">
    <div>
      <strong><?= e(APP_NAME) ?></strong> — <?= e(APP_TAGLINE) ?>
    </div>
    <div>
      Photos are stored securely and displayed only with explicit consent and moderation approval.
    </div>
  </div>
</footer>
<script src="<?= e(app_url('assets/js/main.js')) ?>"></script>
<?php foreach ($extraJs as $jsPath): ?>
  <script src="<?= e(app_url($jsPath)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
