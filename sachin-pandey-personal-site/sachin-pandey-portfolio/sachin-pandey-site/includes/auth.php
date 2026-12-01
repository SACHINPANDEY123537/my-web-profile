<?php
/**
 * Admin authentication.
 * Passwords are stored with password_hash() and checked with password_verify().
 */

require_once __DIR__ . '/functions.php';

function current_admin(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function admin_count(): int
{
    try {
        return (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Attempt a login. Returns true on success.
 * Uses a constant-time-ish flow: password_verify() runs even when the user
 * does not exist, so timing does not reveal valid usernames.
 */
function attempt_login(string $username, string $password): bool
{
    $username = trim($username);

    if ($username === '' || $password === '') {
        return false;
    }

    $stmt = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    // Dummy hash keeps the timing consistent when the user does not exist.
    $hash = $admin['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    if (!password_verify($password, $hash) || !$admin) {
        return false;
    }

    // Re-hash if PHP's default cost has changed
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
        $upd->execute([$newHash, $admin['id']]);
    }

    session_regenerate_id(true);

    $_SESSION['admin'] = [
        'id'       => (int) $admin['id'],
        'username' => $admin['username'],
        'since'    => time(),
    ];

    $upd = db()->prepare('UPDATE admins SET last_login = NOW() WHERE id = ?');
    $upd->execute([$admin['id']]);

    return true;
}

function logout_admin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Redirect to the login page unless an admin session exists. */
function require_login(): void
{
    $admin = current_admin();

    if (!$admin) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? null;
        redirect('admin/login.php');
    }

    // Expire idle sessions
    if (isset($admin['since']) && (time() - (int) $admin['since']) > SESSION_LIFETIME) {
        logout_admin();
        redirect('admin/login.php?expired=1');
    }
    $_SESSION['admin']['since'] = time();
}

/** Simple brute-force throttle: 5 failed attempts per 10 minutes per session. */
function login_throttled(): bool
{
    $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'first' => time()];

    if (time() - $attempts['first'] > 600) {
        $_SESSION['login_attempts'] = ['count' => 0, 'first' => time()];
        return false;
    }

    return $attempts['count'] >= 5;
}

function register_failed_login(): void
{
    $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'first' => time()];
    $attempts['count']++;
    $_SESSION['login_attempts'] = $attempts;
}

function clear_login_attempts(): void
{
    unset($_SESSION['login_attempts']);
}
