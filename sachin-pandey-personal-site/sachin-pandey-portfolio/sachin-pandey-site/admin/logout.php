<?php
/**
 * Admin logout — destroys the session and returns to the login page.
 */

require_once dirname(__DIR__) . '/includes/auth.php';

logout_admin();

redirect('admin/login.php');
