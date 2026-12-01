<?php
/**
 * First-run setup — creates the first admin account.
 * Permanently disabled once an admin exists.
 */

require_once dirname(__DIR__) . '/includes/auth.php';

if (admin_count() > 0) {
    ?>
    <!DOCTYPE html>
    <html lang="en"><head><meta charset="utf-8"><title>Setup complete</title>
    <link rel="stylesheet" href="assets/admin.css"></head>
    <body><div class="login-wrap"><div class="login-card">
      <div class="login-head"><span class="side-mark">SP</span><h1>Setup already complete</h1></div>
      <div class="alert alert-info">
        An administrator account already exists. For security, this setup page is now
        disabled. Sign in with your existing credentials.
      </div>
      <a class="btn btn-primary btn-block" href="login.php">Go to login</a>
    </div></div></body></html>
    <?php
    exit;
}

$errors = [];
$username = '';
$email = '';

if (is_post()) {
    csrf_verify();

    $username = trim((string) post('username'));
    $email    = trim((string) post('email'));
    $password = (string) post('password');
    $confirm  = (string) post('confirm');

    if (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
        $errors[] = 'Username must be 3–60 characters: letters, numbers, dot, dash or underscore.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address (or leave it blank).';
    }
    if (strlen($password) < 10) {
        $errors[] = 'Password must be at least 10 characters long.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one letter and one number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO admins (username, password_hash, email) VALUES (?, ?, ?)'
            );
            $stmt->execute([
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $email !== '' ? $email : null,
            ]);

            flash('ok', 'Admin account created. Please sign in.');
            redirect('admin/login.php');
        } catch (Throwable $e) {
            $errors[] = APP_DEBUG
                ? 'Database error: ' . $e->getMessage()
                : 'Could not create the account. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>First-run Setup · <?= e(profile()['full_name']) ?></title>
<meta name="robots" content="noindex, nofollow" />
<link rel="icon" href="../favicon.svg" type="image/svg+xml" />
<link rel="stylesheet" href="assets/admin.css" />
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-head">
      <span class="side-mark" aria-hidden="true">SP</span>
      <h1>Create your admin account</h1>
      <p>This page works only once, then disables itself.</p>
    </div>

    <?php foreach ($errors as $err): ?>
    <div class="alert alert-err"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" class="form-grid">
      <?= csrf_field() ?>

      <div class="field">
        <label for="username">Username</label>
        <input class="input" id="username" name="username" type="text"
               value="<?= e($username) ?>" required autofocus autocomplete="username" />
      </div>

      <div class="field">
        <label for="email">Email <span class="hint">(optional, for your records)</span></label>
        <input class="input" id="email" name="email" type="email"
               value="<?= e($email) ?>" autocomplete="email" />
      </div>

      <div class="field">
        <label for="password">Password</label>
        <input class="input" id="password" name="password" type="password"
               required minlength="10" autocomplete="new-password" />
        <span class="hint">At least 10 characters, including a letter and a number.</span>
      </div>

      <div class="field">
        <label for="confirm">Confirm password</label>
        <input class="input" id="confirm" name="confirm" type="password"
               required minlength="10" autocomplete="new-password" />
      </div>

      <button class="btn btn-primary btn-block" type="submit">Create account</button>
    </form>
  </div>
</div>
</body>
</html>
