<?php
/**
 * API Router
 * Family Management Platform
 */

require_once '../config/config.php';

// Set CORS headers
setCorsHeaders();

// Get request data
$method = $_SERVER['REQUEST_METHOD'];
$endpoint = $_GET['endpoint'] ?? '';
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? '';

// Parse JSON input for POST/PUT requests
$input = [];
if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $input = json_decode($rawInput, true) ?? [];
    }
    // Merge with $_POST for form data
    $input = array_merge($_POST, $input);
}

// Route the request
try {
    switch ($endpoint) {
        case 'auth':
            require_once 'endpoints/auth.php';
            break;
            
        case 'families':
            require_once 'endpoints/families.php';
            break;
            
        case 'members':
            require_once 'endpoints/members.php';
            break;
            
        case 'contributions':
            require_once 'endpoints/contributions.php';
            break;
            
        case 'events':
            require_once 'endpoints/events.php';
            break;
            
        case 'media':
            require_once 'endpoints/media.php';
            break;
            
        case 'messages':
            require_once 'endpoints/messages.php';
            break;
            
        case 'notifications':
            require_once 'endpoints/notifications.php';
            break;
            
        case 'announcements':
            require_once 'endpoints/announcements.php';
            break;
            
        case 'reports':
            require_once 'endpoints/reports.php';
            break;
            
        case 'payments':
            require_once 'endpoints/payments.php';
            break;
            
        case 'mpesa':
            require_once 'endpoints/mpesa.php';
            break;
            
        case 'settings':
            require_once 'endpoints/settings.php';
            break;
            
        case 'upload':
            require_once 'endpoints/upload.php';
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Endpoint not found'], 404);
    }
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Internal server error'], 500);
}
?>