<?php
/**
 * Internship Portal Configuration File
 * Contains all configuration settings and constants
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'internship_portal');
define('DB_USER', 'root'); // Change this for production
define('DB_PASS', '');     // Change this for production
define('DB_CHARSET', 'utf8mb4');

// Site Configuration
define('SITE_NAME', 'InternConnect');
define('SITE_URL', 'http://localhost/internship-portal');
define('SITE_EMAIL', 'info@internconnect.com');
define('ADMIN_EMAIL', 'admin@internconnect.com');

// Security Configuration
define('HASH_ALGO', PASSWORD_DEFAULT);
define('SESSION_LIFETIME', 3600); // 1 hour
define('REMEMBER_ME_DURATION', 2592000); // 30 days
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 900); // 15 minutes

// File Upload Configuration
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('RESUME_UPLOAD_PATH', __DIR__ . '/uploads/resumes/');
define('LOGO_UPLOAD_PATH', __DIR__ . '/uploads/company-logos/');
define('PROFILE_UPLOAD_PATH', __DIR__ . '/uploads/profiles/');
define('ALLOWED_RESUME_TYPES', ['pdf', 'doc', 'docx']);
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);

// Email Configuration (SMTP)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_ENCRYPTION', 'tls');

// Pagination Configuration
define('INTERNSHIPS_PER_PAGE', 12);
define('APPLICATIONS_PER_PAGE', 10);
define('REVIEWS_PER_PAGE', 8);
define('USERS_PER_PAGE', 15);

// Application States
define('APPLICATION_STATES', [
    'applied' => 'Applied',
    'under_review' => 'Under Review', 
    'shortlisted' => 'Shortlisted',
    'accepted' => 'Accepted',
    'rejected' => 'Rejected',
    'withdrawn' => 'Withdrawn',
    'completed' => 'Completed'
]);

define('INTERNSHIP_STATES', [
    'pending' => 'Pending Approval',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'expired' => 'Expired',
    'closed' => 'Closed'
]);

// User Roles
define('USER_ROLES', [
    'student' => 'Student',
    'company' => 'Company',
    'admin' => 'Administrator'
]);

// Timezone Configuration
date_default_timezone_set('America/New_York');

// Error Reporting (Disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

// Autoload Functions
function autoload_includes($class_name) {
    $file = __DIR__ . '/includes/' . strtolower($class_name) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
}

spl_autoload_register('autoload_includes');

// Security Headers Function
function set_security_headers() {
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\'; style-src \'self\' \'unsafe-inline\'; img-src \'self\' data:; font-src \'self\';');
}

// Helper Functions
function get_base_url() {
    return SITE_URL;
}

function is_production() {
    return $_SERVER['SERVER_NAME'] !== 'localhost';
}

function get_upload_url($path) {
    return SITE_URL . '/uploads/' . ltrim($path, '/');
}

// Environment-specific configurations
if (is_production()) {
    // Production settings
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/logs/error.log');
} else {
    // Development settings
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Create necessary directories
$upload_dirs = [
    RESUME_UPLOAD_PATH,
    LOGO_UPLOAD_PATH,
    PROFILE_UPLOAD_PATH,
    __DIR__ . '/logs/'
];

foreach ($upload_dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        file_put_contents($dir . '.htaccess', 'deny from all');
    }
}

?>