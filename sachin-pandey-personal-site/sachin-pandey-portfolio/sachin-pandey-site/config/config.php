<?php
/**
 * ============================================================================
 *  DATABASE / ENVIRONMENT CONFIGURATION
 * ============================================================================
 *  This file is blocked from web access by .htaccess in this folder.
 *  Never commit real production credentials to a public repository.
 *
 *  XAMPP defaults are pre-filled — they work out of the box on a fresh install.
 *  Change DB_USER / DB_PASS before deploying to a real host.
 * ============================================================================
 */

// ---- Database -------------------------------------------------------------
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'sachin_portfolio');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default is an empty password

// ---- Application ----------------------------------------------------------
// Base URL of the site, no trailing slash. Used for links and redirects.
define('BASE_URL', 'http://localhost/sachin-pandey-site');

// Absolute filesystem path to the project root.
define('ROOT_PATH', dirname(__DIR__));

// Where uploaded files are stored (relative to the project root).
define('UPLOAD_DIR', ROOT_PATH . '/uploads');
define('UPLOAD_URL', BASE_URL . '/uploads');

// ---- Uploads --------------------------------------------------------------
define('MAX_IMAGE_BYTES', 3 * 1024 * 1024);   // 3 MB
define('MAX_PDF_BYTES',   5 * 1024 * 1024);   // 5 MB

// ---- Security -------------------------------------------------------------
// Set to true only while debugging locally. Never true in production.
define('APP_DEBUG', false);

// Session cookie hardening
define('SESSION_NAME', 'sp_admin_session');
define('SESSION_LIFETIME', 60 * 60 * 2);      // 2 hours

// ---- Timezone -------------------------------------------------------------
date_default_timezone_set('Asia/Kathmandu');
