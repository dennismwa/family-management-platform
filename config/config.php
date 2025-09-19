<?php
/**
 * Main Configuration File
 * Family Management Platform
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// Application settings
define('APP_NAME', 'Family Connect');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'https://family.zuri.co.ke/'); // Change this to your domain
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('LOGS_PATH', BASE_PATH . '/logs/');

// Security settings
define('JWT_SECRET', 'your-super-secret-jwt-key-change-this-in-production');
define('ENCRYPTION_KEY', 'your-32-character-encryption-key-here');
define('SESSION_LIFETIME', 3600 * 24 * 7); // 7 days

// File upload settings
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_VIDEO_TYPES', ['mp4', 'avi', 'mov', 'wmv']);
define('ALLOWED_DOCUMENT_TYPES', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt']);

// Email settings
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('FROM_EMAIL', 'noreply@yourfamily.com');
define('FROM_NAME', 'Family Connect');

// M-Pesa settings (Safaricom)
define('MPESA_CONSUMER_KEY', 'your-consumer-key');
define('MPESA_CONSUMER_SECRET', 'your-consumer-secret');
define('MPESA_SHORTCODE', '174379'); // Test shortcode
define('MPESA_PASSKEY', 'your-passkey');
define('MPESA_CALLBACK_URL', APP_URL . '/api/mpesa/callback');

// WhatsApp API settings (using WhatsApp Business API)
define('WHATSAPP_TOKEN', 'your-whatsapp-token');
define('WHATSAPP_PHONE_ID', 'your-phone-number-id');

// Timezone
date_default_timezone_set('Africa/Nairobi');

// Include required files
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Auto-create required directories
$directories = [
    UPLOAD_PATH,
    UPLOAD_PATH . 'profiles/',
    UPLOAD_PATH . 'families/',
    UPLOAD_PATH . 'media/',
    UPLOAD_PATH . 'documents/',
    LOGS_PATH
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// CORS headers for API
function setCorsHeaders() {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
    
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}

// JSON response helper
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

// Error handler
function customErrorHandler($errno, $errstr, $errfile, $errline) {
    $error = date('Y-m-d H:i:s') . " - Error: $errstr in $errfile on line $errline" . PHP_EOL;
    error_log($error, 3, LOGS_PATH . 'app_errors.log');
    
    if ($errno === E_ERROR || $errno === E_CORE_ERROR || $errno === E_COMPILE_ERROR) {
        die('A critical error occurred. Please contact support.');
    }
}

set_error_handler('customErrorHandler');
?>