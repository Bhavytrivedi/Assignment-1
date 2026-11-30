<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

send_security_headers();

if (is_admin_logged_in()) {
    header('Location: ' . app_url('admin/dashboard.php'));
    exit;
}

$needsSetup = admin_account_count() === 0;
$settings = get_slideshow_settings();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($settings['theme']) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e($csrf) ?>">
  <title><?= $needsSetup ? 'Admin Setup' : 'Admin Login' ?> — <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(app_url('assets/images/logo.svg')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/main.css')) ?>">
</head>
<body style="display:grid;place-items:center;padding:20px;">

<main class="glass-card" style="width:100%;max-width:440px;padding:30px;">
  <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;">
    <img src="<?= e(app_url('assets/images/logo.svg')) ?>" alt="MementoWall" style="width:40px;height:40px;border-radius:10px;">
    <div>
      <h1 style="margin:0;font-family:var(--font-display);font-size:1.45rem;">
        <?= $needsSetup ? 'Create Admin Account' : 'Admin Control Room' ?>
      </h1>
      <div style="font-size:0.84rem;color:var(--text-muted);"><?= e(APP_NAME) ?> Moderation &amp; Wall Console</div>
    </div>
  </div>

  <?php if ($needsSetup): ?>
    <p style="font-size:0.88rem;color:var(--text-secondary);margin-top:0;">
      No administrator account exists yet. Create your initial admin account below (this setup form locks permanently once created).
    </p>
  <?php endif; ?>

  <div id="mw-login-error" style="display:none;padding:10px 12px;border-radius:8px;background:rgba(239,68,68,0.16);border:1px solid rgba(239,68,68,0.45);color:#fecaca;font-size:0.86rem;margin-bottom:14px;"></div>

  <form id="mw-admin-login-form" data-action="<?= $needsSetup ? 'setup' : 'login' ?>">
    <div class="form-group">
      <label class="form-label" for="mw-admin-user">Username</label>
      <input class="form-control" type="text" id="mw-admin-user" name="username" autocomplete="username" required>
    </div>

    <div class="form-group">
      <label class="form-label" for="mw-admin-pass">Password</label>
      <input class="form-control" type="password" id="mw-admin-pass" name="password" autocomplete="<?= $needsSetup ? 'new-password' : 'current-password' ?>" required>
      <?php if ($needsSetup): ?>
        <span class="form-hint">Minimum 8 characters. Stored using bcrypt/Argon2 password hashing.</span>
      <?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary" id="mw-login-submit" style="width:100%;">
      <?= $needsSetup ? 'Create Admin & Sign In' : 'Sign In to Control Room' ?>
    </button>
  </form>

  <div style="margin-top:18px;padding-top:14px;border-top:1px solid var(--border-subtle);display:flex;justify-content:space-between;font-size:0.82rem;color:var(--text-muted);">
    <a href="<?= e(app_url('index.php')) ?>">&larr; Back to Visitor Upload</a>
    <a href="<?= e(app_url('display.php')) ?>">Live Wall</a>
  </div>
</main>

<script src="<?= e(app_url('assets/js/main.js')) ?>"></script>
<script>
document.getElementById('mw-admin-login-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.currentTarget;
  const errBox = document.getElementById('mw-login-error');
  const submitBtn = document.getElementById('mw-login-submit');
  errBox.style.display = 'none';
  submitBtn.disabled = true;

  try {
    const res = await MementoWall.apiJson(<?= json_encode(app_url('api/admin/login.php')) ?>, {
      method: 'POST',
      body: JSON.stringify({
        action: form.dataset.action,
        username: document.getElementById('mw-admin-user').value.trim(),
        password: document.getElementById('mw-admin-pass').value
      })
    });
    window.location.href = res.data.redirect;
  } catch (err) {
    errBox.textContent = err.message;
    errBox.style.display = 'block';
    submitBtn.disabled = false;
  }
});
</script>
</body>
</html>
