<?php
/**
 * Simple autoloader for the Family Management Platform
 * This replaces Composer's autoloader with a basic implementation
 * for the JWT, PHPMailer and other libraries
 */

// Firebase JWT Library (simplified implementation)
if (!class_exists('Firebase\JWT\JWT')) {
    class_alias('SimpleJWT', 'Firebase\JWT\JWT');
    class_alias('SimpleJWTKey', 'Firebase\JWT\Key');
}

// Simple JWT implementation
class SimpleJWT {
    public static function encode($payload, $key, $alg = 'HS256') {
        $header = json_encode(['typ' => 'JWT', 'alg' => $alg]);
        $payload = json_encode($payload);
        
        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        
        $signature = hash_hmac('sha256', $base64Header . "." . $base64Payload, $key, true);
        $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64Header . "." . $base64Payload . "." . $base64Signature;
    }
    
    public static function decode($jwt, $key) {
        $parts = explode('.', $jwt);
        if (count($parts) != 3) {
            throw new Exception('Invalid JWT format');
        }
        
        list($base64Header, $base64Payload, $base64Signature) = $parts;
        
        $header = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $base64Header)), true);
        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $base64Payload)), true);
        
        $expectedSignature = hash_hmac('sha256', $base64Header . "." . $base64Payload, $key->getKey(), true);
        $actualSignature = base64_decode(str_replace(['-', '_'], ['+', '/'], $base64Signature));
        
        if (!hash_equals($expectedSignature, $actualSignature)) {
            throw new Exception('Invalid signature');
        }
        
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            throw new Exception('Token expired');
        }
        
        return (object) $payload;
    }
}

class SimpleJWTKey {
    private $key;
    
    public function __construct($key, $alg) {
        $this->key = $key;
    }
    
    public function getKey() {
        return $this->key;
    }
}

// PHPMailer namespace compatibility
if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    // Create namespace structure
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        class_alias('SimplePHPMailer', 'PHPMailer\PHPMailer\PHPMailer');
    }
    if (!class_exists('PHPMailer\PHPMailer\SMTP')) {
        class_alias('SimpleSMTP', 'PHPMailer\PHPMailer\SMTP');
    }
}

// Simple PHPMailer implementation
class SimplePHPMailer {
    const ENCRYPTION_STARTTLS = 'tls';
    const ENCRYPTION_SMTPS = 'ssl';
    
    public $Host;
    public $Port;
    public $SMTPAuth;
    public $Username;
    public $Password;
    public $SMTPSecure;
    public $Subject;
    public $Body;
    public $ErrorInfo = '';
    
    private $fromAddress;
    private $fromName;
    private $toAddresses = [];
    private $isHTML = true;
    
    public function __construct($exceptions = false) {
        // Constructor
    }
    
    public function isSMTP() {
        // Set to use SMTP
    }
    
    public function isHTML($isHtml = true) {
        $this->isHTML = $isHtml;
    }
    
    public function setFrom($address, $name = '') {
        $this->fromAddress = $address;
        $this->fromName = $name;
    }
    
    public function addAddress($address, $name = '') {
        $this->toAddresses[] = ['address' => $address, 'name' => $name];
    }
    
    public function send() {
        // Simple mail implementation
        $to = implode(', ', array_column($this->toAddresses, 'address'));
        $subject = $this->Subject;
        $message = $this->Body;
        
        $headers = [];
        $headers[] = 'From: ' . ($this->fromName ? $this->fromName . ' <' . $this->fromAddress . '>' : $this->fromAddress);
        $headers[] = 'Reply-To: ' . $this->fromAddress;
        $headers[] = 'X-Mailer: PHP/' . phpversion();
        
        if ($this->isHTML) {
            $headers[] = 'Content-type: text/html; charset=UTF-8';
        } else {
            $headers[] = 'Content-type: text/plain; charset=UTF-8';
        }
        
        $headerString = implode("\r\n", $headers);
        
        try {
            return mail($to, $subject, $message, $headerString);
        } catch (Exception $e) {
            $this->ErrorInfo = $e->getMessage();
            return false;
        }
    }
}

class SimpleSMTP {
    // SMTP constants and methods if needed
}

// Create missing directories if they don't exist
$requiredDirs = [
    __DIR__ . '/../uploads',
    __DIR__ . '/../uploads/profiles',
    __DIR__ . '/../uploads/families',
    __DIR__ . '/../uploads/media',
    __DIR__ . '/../uploads/media/thumbs',
    __DIR__ . '/../uploads/events',
    __DIR__ . '/../uploads/albums',
    __DIR__ . '/../uploads/documents',
    __DIR__ . '/../logs'
];

foreach ($requiredDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        
        // Add index.php to prevent directory listing
        file_put_contents($dir . '/index.php', '<?php header("HTTP/1.1 403 Forbidden"); exit("Access denied"); ?>');
    }
}

// Create .gitignore files for upload directories
$gitignoreContent = "*\n!.gitignore\n!index.php";
foreach ($requiredDirs as $dir) {
    if (!file_exists($dir . '/.gitignore')) {
        file_put_contents($dir . '/.gitignore', $gitignoreContent);
    }
}

// Success message
if (defined('APP_NAME')) {
    error_log(APP_NAME . " autoloader loaded successfully");
}
?>