<?php
session_start();

// Database Configuration (moved up to be available for site settings)
define('DB_HOST', 'localhost');
define('DB_NAME', 'car_rental_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// Include database class
require_once __DIR__ . '/database.php';

// Site settings cache
$_SITE_SETTINGS_CACHE = null;

// Get all site settings from database (with caching)
function getAllSiteSettings() {
    global $_SITE_SETTINGS_CACHE;
    
    if ($_SITE_SETTINGS_CACHE !== null) {
        return $_SITE_SETTINGS_CACHE;
    }
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT setting_key, setting_value FROM site_settings";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $_SITE_SETTINGS_CACHE = [];
        foreach ($results as $row) {
            $_SITE_SETTINGS_CACHE[$row['setting_key']] = $row['setting_value'];
        }
        
        return $_SITE_SETTINGS_CACHE;
    } catch (Exception $e) {
        return [];
    }
}

// Get site settings from database
function getSiteSetting($key, $default = '') {
    $settings = getAllSiteSettings();
    return isset($settings[$key]) ? $settings[$key] : $default;
}

// Clear site settings cache (call this after updating settings)
function clearSiteSettingsCache() {
    global $_SITE_SETTINGS_CACHE;
    $_SITE_SETTINGS_CACHE = null;
}

// Site Configuration Functions (dynamic from database)
function getSiteName() {
    return getSiteSetting('site_name', 'RentCar Pro');
}

function getAdminEmail() {
    return getSiteSetting('contact_email', 'admin@rentcarpro.com');
}

// Static configuration
define('SITE_URL', 'http://localhost/CAR%20RENTAL/');

// For backward compatibility, define constants but they won't update dynamically
// Use getSiteName() and getAdminEmail() functions for dynamic values
define('SITE_NAME', getSiteSetting('site_name', 'RentCar Pro'));
define('ADMIN_EMAIL', getSiteSetting('contact_email', 'admin@rentcarpro.com'));

// Payment Gateway Configuration
define('RAZORPAY_KEY_ID', '');
define('RAZORPAY_KEY_SECRET', '');
define('STRIPE_PUBLISHABLE_KEY', '');
define('STRIPE_SECRET_KEY', '');
define('PAYPAL_CLIENT_ID', '');
define('PAYPAL_CLIENT_SECRET', '');

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');

// File Upload Configuration
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('UPLOAD_PATH', 'uploads/');
define('CAR_IMAGES_PATH', 'uploads/cars/');

// Pagination
define('CARS_PER_PAGE', 12);
define('BOOKINGS_PER_PAGE', 10);

// Currency and Tax
define('CURRENCY_SYMBOL', '₹');
define('DEFAULT_TAX_RATE', 18); // GST 18%

// Security
define('PASSWORD_MIN_LENGTH', 6);
define('SESSION_TIMEOUT', 3600); // 1 hour

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Include database connection
require_once 'database.php';

// Helper Functions
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function redirect($url) {
    header("Location: " . SITE_URL . $url);
    exit();
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['admin_id']);
}

function format_currency($amount) {
    // Handle null, empty, or non-numeric values
    $amount = is_numeric($amount) ? (float)$amount : 0.0;
    return CURRENCY_SYMBOL . number_format($amount, 2);
}

function generate_booking_id() {
    return 'BK' . date('Ymd') . rand(1000, 9999);
}
?>
