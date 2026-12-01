<?php
/**
 * Admin login.
 */

require_once dirname(__DIR__) . '/includes/auth.php';

// No admin exists yet -> send to first-run setup
if (admin_count() === 0) {
    redirect('admin/setup.php');
}

// Already signed in
if (current_admin()) {
    redirect('admin/index.php');
}

$error = '';
$username = '';

if (is_post()) {
    csrf_verify();

    $username = trim((string) post('username'));
    $password = (string) post('password');

    if (login_throttled()) {
        $error = 'Too many failed attempts. Please wait 10 minutes and try again.';
    } elseif (attempt_login($username, $password)) {
        clear_login_attempts();
        $target = $_SESSION['redirect_after_login'] ?? null;
        unset($_SESSION['redirect_after_login']);
        if ($target && strpos($target, 'admin/') !== false) {
            header('Location: ' . $target);
            exit;
        }
        redirect('admin/index.php');
    } else {
        register_failed_login();
        $error = 'Incorrect username or password.';
    }
}

if (isset($_GET['expired'])) {
    $error = 'Your session expired. Please sign in again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Admin Login · <?= e(profile()['full_name']) ?></title>
<meta name="robots" content="noindex, nofollow" />
<link rel="icon" href="../favicon.svg" type="image/svg+xml" />
<link rel="stylesheet" href="assets/admin.css" />
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-head">
      <span class="side-mark" aria-hidden="true">SP</span>
      <h1>Admin Login</h1>
      <p><?= e(profile()['full_name']) ?> · Portfolio Manager</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-err"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" class="form-grid" autocomplete="on">
      <?= csrf_field() ?>

      <div class="field">
        <label for="username">Username</label>
        <input class="input" id="username" name="username" type="text"
               value="<?= e($username) ?>" required autofocus autocomplete="username" />
      </div>

      <div class="field">
        <label for="password">Password</label>
        <input class="input" id="password" name="password" type="password"
               required autocomplete="current-password" />
      </div>

      <button class="btn btn-primary btn-block" type="submit">Sign in</button>
    </form>

    <p style="margin:18px 0 0;text-align:center;font-size:.78rem;color:var(--text-faint);">
      <a href="../index.php" style="color:var(--text-dim);">← Back to website</a>
    </p>
  </div>
</div>
</body>
</html>
