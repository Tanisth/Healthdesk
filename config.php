<?php
// HealthDesk Configuration File

// Database Configuration
define('DB_HOST', 'sql100.infinityfree.com');
define('DB_USER', 'if0_41642845');
define('DB_PASS', 'BlH75h2NvKHMq');
define('DB_NAME', 'if0_41642845_healthdesk');

// Site Configuration
define('SITE_NAME', 'HealthDesk');
define('SITE_URL', 'http://healthdesk.free.nf/HealthDesk');
define('ADMIN_EMAIL', 'admin@healthdesk.com');

// Session Configuration
define('SESSION_NAME', 'healthdesk_session');
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_name(SESSION_NAME);

// Error Reporting
error_reporting(0);
ini_set('display_errors', 0);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>