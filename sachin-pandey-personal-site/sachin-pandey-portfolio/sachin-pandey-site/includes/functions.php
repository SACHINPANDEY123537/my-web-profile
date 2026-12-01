<?php
/**
 * Shared helpers: escaping, CSRF, flash messages, settings, uploads.
 * Every page includes this file first.
 */

require_once __DIR__ . '/db.php';

/* ---------------------------------------------------------------------------
 * Session
 * ------------------------------------------------------------------------- */
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

/* ---------------------------------------------------------------------------
 * Output escaping — use this on EVERY value printed into HTML
 * ------------------------------------------------------------------------- */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape then convert newlines to paragraphs. */
function e_paragraphs(?string $text): string
{
    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }
    $parts = preg_split('/\R{2,}/', $text);
    $out = '';
    foreach ($parts as $p) {
        $out .= '<p>' . nl2br(e($p)) . '</p>';
    }
    return $out;
}

/* ---------------------------------------------------------------------------
 * Request helpers
 * ------------------------------------------------------------------------- */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, $default = '')
{
    return $_POST[$key] ?? $default;
}

function query(string $key, $default = '')
{
    return $_GET[$key] ?? $default;
}

function post_int(string $key, int $default = 0): int
{
    return isset($_POST[$key]) ? (int) $_POST[$key] : $default;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/* ---------------------------------------------------------------------------
 * Redirects
 * ------------------------------------------------------------------------- */
function redirect(string $path): void
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . rtrim(BASE_URL, '/') . '/' . ltrim($path, '/'));
    }
    exit;
}

/* ---------------------------------------------------------------------------
 * CSRF protection
 * ------------------------------------------------------------------------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify the CSRF token on a POST request.
 * Returns true when valid; otherwise aborts with 419.
 */
function csrf_verify(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    $known = $_SESSION['csrf_token'] ?? '';

    if (!is_string($sent) || $known === '' || !hash_equals($known, $sent)) {
        http_response_code(419);
        if (wants_json()) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'errors' => [['message' => 'Your session expired. Please reload the page and try again.']]]);
            exit;
        }
        die('Security check failed (CSRF). Please go back, reload the page and try again.');
    }
    return true;
}

function wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xhr    = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return stripos($accept, 'application/json') !== false || strtolower($xhr) === 'xmlhttprequest';
}

/* ---------------------------------------------------------------------------
 * Flash messages (survive one redirect)
 * ------------------------------------------------------------------------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

/* ---------------------------------------------------------------------------
 * Site settings (key/value table, cached per request)
 * ------------------------------------------------------------------------- */
function settings_all(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    try {
        foreach (db()->query('SELECT setting_key, setting_value FROM site_settings') as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        $cache = [];
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $all = settings_all();
    return isset($all[$key]) && $all[$key] !== null ? (string) $all[$key] : $default;
}

function setting_save(string $key, string $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
}

/* ---------------------------------------------------------------------------
 * Profile (single row)
 * ------------------------------------------------------------------------- */
function profile(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $row = db()->query('SELECT * FROM profile WHERE id = 1')->fetch();
    $cache = $row ?: [
        'full_name' => 'Sachin Pandey',
        'tagline'   => '',
        'short_intro' => '',
        'about_text'  => '',
        'location'    => '',
        'email'       => '',
        'phone'       => '',
        'whatsapp'    => '',
        'profile_image' => 'assets/profile-placeholder.svg',
        'cv_file'     => null,
        'availability' => '',
    ];
    return $cache;
}

/* ---------------------------------------------------------------------------
 * Text helpers
 * ------------------------------------------------------------------------- */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'item';
}

function excerpt(?string $text, int $limit = 160): string
{
    $text = trim(preg_replace('/\s+/', ' ', (string) $text));
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return mb_substr($text, 0, $limit - 1) . '…';
}

/** "HTML, CSS, JavaScript" -> ['HTML','CSS','JavaScript'] */
function split_list(?string $value): array
{
    if (!$value) {
        return [];
    }
    $parts = preg_split('/\s*,\s*/', trim($value));
    return array_values(array_filter($parts, static fn($p) => $p !== ''));
}

function format_date(?string $datetime, string $format = 'd M Y, H:i'): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '';
}

/* ---------------------------------------------------------------------------
 * File uploads — validated by real MIME type, not just extension
 * ------------------------------------------------------------------------- */

/**
 * @return array{0:bool,1:string} [success, filename-or-error]
 */
function upload_image(array $file, string $subdir = 'projects'): array
{
    return upload_file($file, $subdir, [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
        'image/svg+xml' => 'svg',
    ], MAX_IMAGE_BYTES);
}

/**
 * @return array{0:bool,1:string} [success, filename-or-error]
 */
function upload_pdf(array $file, string $subdir = 'cv'): array
{
    return upload_file($file, $subdir, [
        'application/pdf' => 'pdf',
    ], MAX_PDF_BYTES);
}

function upload_file(array $file, string $subdir, array $allowed, int $maxBytes): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return [false, 'Invalid upload.'];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return [false, 'No file was selected.'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return [false, 'The file is larger than the server allows.'];
        default:
            return [false, 'Upload failed (error code ' . (int) $file['error'] . ').'];
    }

    if ($file['size'] <= 0 || $file['size'] > $maxBytes) {
        return [false, 'File must be smaller than ' . round($maxBytes / 1048576, 1) . ' MB.'];
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        return [false, 'Invalid upload source.'];
    }

    // Detect the real MIME type from file contents
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);

    if (!isset($allowed[$mime])) {
        return [false, 'Unsupported file type (' . e((string) $mime) . '). Allowed: ' . implode(', ', array_values($allowed)) . '.'];
    }

    $ext      = $allowed[$mime];
    $dir      = rtrim(UPLOAD_DIR, '/') . '/' . $subdir;

    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return [false, 'Could not create the upload directory.'];
    }

    $filename = date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    $target   = $dir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return [false, 'Could not save the uploaded file.'];
    }

    @chmod($target, 0644);

    return [true, $subdir . '/' . $filename];
}

/**
 * Delete an uploaded file. Only touches files inside /uploads.
 */
function delete_upload(?string $relativePath): void
{
    if (!$relativePath) {
        return;
    }
    $relativePath = str_replace(['..', "\0"], '', $relativePath);
    // Accept both "uploads/profile/x.jpg" and "profile/x.jpg"
    $relativePath = preg_replace('#^uploads/#', '', $relativePath);
    $full = rtrim(UPLOAD_DIR, '/') . '/' . ltrim($relativePath, '/');
    if (is_file($full)) {
        @unlink($full);
    }
}

/** Public URL for a stored image path (uploads/... or assets/...). */
function media_url(?string $path, string $fallback = 'assets/profile-placeholder.svg'): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return $fallback;
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    if (strpos($path, 'uploads/') === 0) {
        return UPLOAD_URL . '/' . ltrim(substr($path, strlen('uploads/')), '/');
    }
    // Absolute path so the same helper works from /admin/ subpages too
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}
