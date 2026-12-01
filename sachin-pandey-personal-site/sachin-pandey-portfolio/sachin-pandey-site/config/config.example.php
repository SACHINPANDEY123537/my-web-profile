<?php
/**
 * ============================================================================
 *  CONFIGURATION TEMPLATE
 * ============================================================================
 *  Copy this file to config/config.php and fill in your own values:
 *
 *      cp config/config.example.php config/config.php
 *
 *  config/config.php is blocked from web access by config/.htaccess and is
 *  listed in .gitignore. NEVER commit real credentials.
 * ============================================================================
 */

// ---- Database -------------------------------------------------------------
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'sachin_portfolio');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default is an empty password

// ---- Application ----------------------------------------------------------
// Base URL, no trailing slash.
//   Local XAMPP:  http://localhost/sachin-pandey-site
//   Production:   https://yourdomain.com.np
define('BASE_URL', 'http://localhost/sachin-pandey-site');

define('ROOT_PATH', dirname(__DIR__));

define('UPLOAD_DIR', ROOT_PATH . '/uploads');
define('UPLOAD_URL', BASE_URL . '/uploads');

// ---- Uploads --------------------------------------------------------------
define('MAX_IMAGE_BYTES', 3 * 1024 * 1024);   // 3 MB
define('MAX_PDF_BYTES',   5 * 1024 * 1024);   // 5 MB

// ---- Security -------------------------------------------------------------
// true only while debugging locally. Must be false in production.
define('APP_DEBUG', false);

define('SESSION_NAME', 'sp_admin_session');
define('SESSION_LIFETIME', 60 * 60 * 2);      // 2 hours

// ---- Timezone -------------------------------------------------------------
date_default_timezone_set('Asia/Kathmandu');
