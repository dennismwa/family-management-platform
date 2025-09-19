<?php
/**
 * Helper Functions
 * Family Management Platform
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

// General utility functions
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function generateRandomString($length = 10) {
    return substr(str_shuffle(str_repeat($x='0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length/strlen($x)) )),1,$length);
}

function formatCurrency($amount, $currency = 'KES') {
    $symbols = [
        'KES' => 'KSh',
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£'
    ];
    
    $symbol = $symbols[$currency] ?? $currency;
    return $symbol . ' ' . number_format($amount, 2);
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' min ago';
    if ($time < 86400) return floor($time/3600) . ' hr ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    return floor($time/31536000) . ' years ago';
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePhone($phone) {
    return preg_match('/^(\+254|0)[17]\d{8}$/', $phone);
}

function getClientIP() {
    $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 
               'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($ipKeys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// File handling functions
function uploadFile($file, $directory, $allowedTypes = null) {
    try {
        if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
            throw new Exception('No file uploaded');
        }
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File upload error: ' . $file['error']);
        }
        
        if ($file['size'] > MAX_FILE_SIZE) {
            throw new Exception('File too large. Maximum size: ' . formatBytes(MAX_FILE_SIZE));
        }
        
        $fileInfo = pathinfo($file['name']);
        $extension = strtolower($fileInfo['extension']);
        
        if ($allowedTypes && !in_array($extension, $allowedTypes)) {
            throw new Exception('File type not allowed');
        }
        
        $fileName = uniqid() . '_' . time() . '.' . $extension;
        $uploadPath = UPLOAD_PATH . $directory . '/';
        
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }
        
        $fullPath = $uploadPath . $fileName;
        
        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            throw new Exception('Failed to move uploaded file');
        }
        
        return [
            'success' => true,
            'filename' => $fileName,
            'path' => $directory . '/' . $fileName,
            'size' => $file['size'],
            'type' => $file['type']
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

function deleteFile($filePath) {
    $fullPath = UPLOAD_PATH . $filePath;
    if (file_exists($fullPath)) {
        return unlink($fullPath);
    }
    return false;
}

function formatBytes($size, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
        $size /= 1024;
    }
    
    return round($size, $precision) . ' ' . $units[$i];
}

function resizeImage($source, $destination, $maxWidth = 800, $maxHeight = 600, $quality = 90) {
    try {
        $imageInfo = getimagesize($source);
        if (!$imageInfo) {
            throw new Exception('Invalid image file');
        }
        
        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $type = $imageInfo[2];
        
        // Calculate new dimensions
        $ratio = min($maxWidth / $width, $maxHeight / $height);
        $newWidth = intval($width * $ratio);
        $newHeight = intval($height * $ratio);
        
        // Create image resources
        switch ($type) {
            case IMAGETYPE_JPEG:
                $sourceImage = imagecreatefromjpeg($source);
                break;
            case IMAGETYPE_PNG:
                $sourceImage = imagecreatefrompng($source);
                break;
            case IMAGETYPE_GIF:
                $sourceImage = imagecreatefromgif($source);
                break;
            default:
                throw new Exception('Unsupported image type');
        }
        
        $destImage = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preserve transparency for PNG and GIF
        if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
            imagealphablending($destImage, false);
            imagesavealpha($destImage, true);
            $transparent = imagecolorallocatealpha($destImage, 255, 255, 255, 127);
            imagefilledrectangle($destImage, 0, 0, $newWidth, $newHeight, $transparent);
        }
        
        imagecopyresampled($destImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        // Save the resized image
        switch ($type) {
            case IMAGETYPE_JPEG:
                imagejpeg($destImage, $destination, $quality);
                break;
            case IMAGETYPE_PNG:
                imagepng($destImage, $destination, intval($quality / 10 - 1));
                break;
            case IMAGETYPE_GIF:
                imagegif($destImage, $destination);
                break;
        }
        
        imagedestroy($sourceImage);
        imagedestroy($destImage);
        
        return true;
        
    } catch (Exception $e) {
        error_log("Image resize error: " . $e->getMessage());
        return false;
    }
}

// Email functions
function sendEmail($to, $subject, $message, $isHtml = true) {
    try {
        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        
        // Recipients
        $mail->setFrom(FROM_EMAIL, FROM_NAME);
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML($isHtml);
        $mail->Subject = $subject;
        $mail->Body = $message;
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("Email error: " . $mail->ErrorInfo);
        return false;
    }
}

// Notification functions
function createNotification($userId, $familyId, $type, $title, $message, $relatedId = null) {
    try {
        $query = "INSERT INTO notifications (user_id, family_id, notification_type, title, 
                 message, related_id, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())";
        
        executeQuery($query, [$userId, $familyId, $type, $title, $message, $relatedId]);
        
        // Check user's notification preferences
        $user = fetchOne("SELECT email, phone, first_name FROM users WHERE id = ?", [$userId]);
        
        if ($user) {
            // Send email notification
            $emailSubject = APP_NAME . " - " . $title;
            $emailBody = "
            <html>
            <body>
                <h2>$title</h2>
                <p>Hi {$user['first_name']},</p>
                <p>$message</p>
                <p><a href='" . APP_URL . "/dashboard' style='background: #3B82F6; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;'>View in App</a></p>
                <p>Best regards,<br>The " . APP_NAME . " Team</p>
            </body>
            </html>";
            
            sendEmail($user['email'], $emailSubject, $emailBody);
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("Notification error: " . $e->getMessage());
        return false;
    }
}

function sendWhatsAppMessage($phone, $message) {
    try {
        $url = "https://graph.facebook.com/v17.0/" . WHATSAPP_PHONE_ID . "/messages";
        
        $data = [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'text',
            'text' => ['body' => $message]
        ];
        
        $headers = [
            'Authorization: Bearer ' . WHATSAPP_TOKEN,
            'Content-Type: application/json'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpCode === 200;
        
    } catch (Exception $e) {
        error_log("WhatsApp error: " . $e->getMessage());
        return false;
    }
}

// M-Pesa functions
function initiateMpesaPayment($phone, $amount, $reference, $description) {
    try {
        // Get access token
        $token = getMpesaAccessToken();
        if (!$token) {
            throw new Exception('Failed to get M-Pesa access token');
        }
        
        $url = 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
        $timestamp = date('YmdHis');
        $password = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);
        
        $data = [
            'BusinessShortCode' => MPESA_SHORTCODE,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => $amount,
            'PartyA' => $phone,
            'PartyB' => MPESA_SHORTCODE,
            'PhoneNumber' => $phone,
            'CallBackURL' => MPESA_CALLBACK_URL,
            'AccountReference' => $reference,
            'TransactionDesc' => $description
        ];
        
        $headers = [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
        
    } catch (Exception $e) {
        error_log("M-Pesa payment error: " . $e->getMessage());
        return false;
    }
}

function getMpesaAccessToken() {
    try {
        $url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
        $credentials = base64_encode(MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET);
        
        $headers = [
            'Authorization: Basic ' . $credentials,
            'Content-Type: application/json'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $data = json_decode($response, true);
        return $data['access_token'] ?? false;
        
    } catch (Exception $e) {
        error_log("M-Pesa token error: " . $e->getMessage());
        return false;
    }
}

// Report generation functions
function generateFinancialReport($familyId, $dateFrom, $dateTo) {
    try {
        // Get contributions data
        $contributions = fetchAll("
            SELECT c.*, 
                   SUM(cr.amount) as total_collected,
                   COUNT(cr.id) as total_transactions
            FROM contributions c
            LEFT JOIN contribution_records cr ON c.id = cr.contribution_id AND cr.payment_status = 'completed'
            WHERE c.family_id = ? AND c.created_at BETWEEN ? AND ?
            GROUP BY c.id
            ORDER BY c.created_at DESC
        ", [$familyId, $dateFrom, $dateTo]);
        
        // Get transaction summary
        $summary = fetchOne("
            SELECT 
                COUNT(*) as total_transactions,
                SUM(amount) as total_amount,
                AVG(amount) as avg_amount
            FROM contribution_records cr
            JOIN contributions c ON cr.contribution_id = c.id
            WHERE c.family_id = ? AND cr.payment_date BETWEEN ? AND ? AND cr.payment_status = 'completed'
        ", [$familyId, $dateFrom, $dateTo]);
        
        // Get payment method breakdown
        $paymentMethods = fetchAll("
            SELECT 
                cr.payment_method,
                COUNT(*) as count,
                SUM(cr.amount) as total
            FROM contribution_records cr
            JOIN contributions c ON cr.contribution_id = c.id
            WHERE c.family_id = ? AND cr.payment_date BETWEEN ? AND ? AND cr.payment_status = 'completed'
            GROUP BY cr.payment_method
        ", [$familyId, $dateFrom, $dateTo]);
        
        return [
            'contributions' => $contributions,
            'summary' => $summary,
            'payment_methods' => $paymentMethods,
            'period' => ['from' => $dateFrom, 'to' => $dateTo]
        ];
        
    } catch (Exception $e) {
        error_log("Report generation error: " . $e->getMessage());
        return false;
    }
}

// Data validation functions
function validateContributionData($data) {
    $errors = [];
    
    if (empty($data['title'])) {
        $errors[] = 'Title is required';
    }
    
    if (empty($data['target_amount']) || !is_numeric($data['target_amount']) || $data['target_amount'] <= 0) {
        $errors[] = 'Valid target amount is required';
    }
    
    if (!empty($data['deadline']) && strtotime($data['deadline']) < time()) {
        $errors[] = 'Deadline must be in the future';
    }
    
    return $errors;
}

function validateEventData($data) {
    $errors = [];
    
    if (empty($data['event_name'])) {
        $errors[] = 'Event name is required';
    }
    
    if (empty($data['event_date'])) {
        $errors[] = 'Event date is required';
    } elseif (strtotime($data['event_date']) < time()) {
        $errors[] = 'Event date must be in the future';
    }
    
    if (!empty($data['max_attendees']) && (!is_numeric($data['max_attendees']) || $data['max_attendees'] < 1)) {
        $errors[] = 'Valid maximum attendees number is required';
    }
    
    return $errors;
}

// Cache functions
function getCache($key) {
    $cacheFile = LOGS_PATH . 'cache_' . md5($key) . '.json';
    
    if (file_exists($cacheFile)) {
        $data = json_decode(file_get_contents($cacheFile), true);
        if ($data && $data['expires'] > time()) {
            return $data['value'];
        }
        unlink($cacheFile);
    }
    
    return false;
}

function setCache($key, $value, $ttl = 3600) {
    $cacheFile = LOGS_PATH . 'cache_' . md5($key) . '.json';
    $data = [
        'value' => $value,
        'expires' => time() + $ttl
    ];
    
    return file_put_contents($cacheFile, json_encode($data)) !== false;
}

function clearCache($pattern = '*') {
    $files = glob(LOGS_PATH . 'cache_*.json');
    foreach ($files as $file) {
        unlink($file);
    }
}

// Security functions
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function rateLimitCheck($identifier, $limit = 10, $window = 60) {
    $cacheKey = 'rate_limit_' . $identifier;
    $attempts = getCache($cacheKey) ?: 0;
    
    if ($attempts >= $limit) {
        return false;
    }
    
    setCache($cacheKey, $attempts + 1, $window);
    return true;
}

// Theme and UI functions
function getFamilyTheme($familyId) {
    $theme = fetchOne("SELECT primary_color, secondary_color, accent_color FROM families WHERE id = ?", [$familyId]);
    
    if (!$theme) {
        return [
            'primary_color' => '#3B82F6',
            'secondary_color' => '#10B981',
            'accent_color' => '#F59E0B'
        ];
    }
    
    return $theme;
}

function generateThemeCSS($theme) {
    return "
    :root {
        --primary-color: {$theme['primary_color']};
        --secondary-color: {$theme['secondary_color']};
        --accent-color: {$theme['accent_color']};
        --primary-rgb: " . hexToRgb($theme['primary_color']) . ";
        --secondary-rgb: " . hexToRgb($theme['secondary_color']) . ";
        --accent-rgb: " . hexToRgb($theme['accent_color']) . ";
    }
    ";
}

function hexToRgb($hex) {
    $hex = str_replace('#', '', $hex);
    
    if (strlen($hex) == 3) {
        $r = hexdec($hex[0] . $hex[0]);
        $g = hexdec($hex[1] . $hex[1]);
        $b = hexdec($hex[2] . $hex[2]);
    } else {
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
    }
    
    return "$r, $g, $b";
}
?>