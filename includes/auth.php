<?php
/**
 * Authentication Functions
 * Family Management Platform
 */

require_once __DIR__ . '/../vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Auth {
    
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID);
    }
    
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public static function generateJWT($userId, $familyId = null) {
        $payload = [
            'iss' => APP_URL,
            'aud' => APP_URL,
            'iat' => time(),
            'exp' => time() + SESSION_LIFETIME,
            'user_id' => $userId,
            'family_id' => $familyId
        ];
        
        return JWT::encode($payload, JWT_SECRET, 'HS256');
    }
    
    public static function verifyJWT($token) {
        try {
            return JWT::decode($token, new Key(JWT_SECRET, 'HS256'));
        } catch (Exception $e) {
            return false;
        }
    }
    
    public static function login($email, $password) {
        try {
            $query = "SELECT u.*, f.id as family_id, f.family_name, f.family_code 
                     FROM users u 
                     LEFT JOIN families f ON u.family_id = f.id 
                     WHERE u.email = ? AND u.is_active = 1";
            
            $user = fetchOne($query, [$email]);
            
            if (!$user || !self::verifyPassword($password, $user['password_hash'])) {
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
            
            if (!$user['email_verified']) {
                return ['success' => false, 'message' => 'Please verify your email first'];
            }
            
            // Update last login
            executeQuery("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);
            
            // Generate JWT token
            $token = self::generateJWT($user['id'], $user['family_id']);
            
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['family_id'] = $user['family_id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['token'] = $token;
            
            // Log activity
            self::logActivity($user['id'], $user['family_id'], 'login', 'user', $user['id'], 'User logged in');
            
            return [
                'success' => true,
                'token' => $token,
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'first_name' => $user['first_name'],
                    'last_name' => $user['last_name'],
                    'role' => $user['role'],
                    'family_id' => $user['family_id'],
                    'family_name' => $user['family_name'],
                    'family_code' => $user['family_code']
                ]
            ];
            
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed. Please try again.'];
        }
    }
    
    public static function register($data) {
        try {
            // Validate required fields
            $required = ['username', 'email', 'password', 'first_name', 'last_name'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    return ['success' => false, 'message' => "Field '$field' is required"];
                }
            }
            
            // Check if user already exists
            $existing = fetchOne("SELECT id FROM users WHERE email = ? OR username = ?", 
                               [$data['email'], $data['username']]);
            
            if ($existing) {
                return ['success' => false, 'message' => 'User already exists with this email or username'];
            }
            
            // Hash password
            $passwordHash = self::hashPassword($data['password']);
            
            // Insert user
            $query = "INSERT INTO users (username, email, password_hash, first_name, last_name, 
                     phone, date_of_birth, gender, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $params = [
                $data['username'],
                $data['email'],
                $passwordHash,
                $data['first_name'],
                $data['last_name'],
                $data['phone'] ?? null,
                $data['date_of_birth'] ?? null,
                $data['gender'] ?? null
            ];
            
            executeQuery($query, $params);
            $userId = getLastInsertId();
            
            // Send verification email
            self::sendVerificationEmail($userId, $data['email'], $data['first_name']);
            
            return [
                'success' => true,
                'message' => 'Registration successful! Please check your email for verification.',
                'user_id' => $userId
            ];
            
        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }
    }
    
    public static function getCurrentUser() {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        
        $query = "SELECT u.*, f.family_name, f.family_code, f.primary_color, f.secondary_color 
                 FROM users u 
                 LEFT JOIN families f ON u.family_id = f.id 
                 WHERE u.id = ? AND u.is_active = 1";
        
        return fetchOne($query, [$_SESSION['user_id']]);
    }
    
    public static function requireAuth() {
        if (!self::isLoggedIn()) {
            if (isAjaxRequest()) {
                jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
            } else {
                header('Location: /login');
                exit();
            }
        }
    }
    
    public static function requireFamilyAccess() {
        self::requireAuth();
        
        if (!isset($_SESSION['family_id']) || empty($_SESSION['family_id'])) {
            if (isAjaxRequest()) {
                jsonResponse(['success' => false, 'message' => 'Family access required'], 403);
            } else {
                header('Location: /join-family');
                exit();
            }
        }
    }
    
    public static function requireRole($allowedRoles) {
        self::requireAuth();
        
        if (!in_array($_SESSION['user_role'], (array)$allowedRoles)) {
            if (isAjaxRequest()) {
                jsonResponse(['success' => false, 'message' => 'Insufficient permissions'], 403);
            } else {
                header('Location: /dashboard');
                exit();
            }
        }
    }
    
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    public static function hasFamily() {
        return isset($_SESSION['family_id']) && !empty($_SESSION['family_id']);
    }
    
    public static function logout() {
        if (self::isLoggedIn()) {
            self::logActivity($_SESSION['user_id'], $_SESSION['family_id'] ?? null, 
                            'logout', 'user', $_SESSION['user_id'], 'User logged out');
        }
        
        session_destroy();
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    public static function sendVerificationEmail($userId, $email, $firstName) {
        $verificationToken = bin2hex(random_bytes(32));
        
        // Store verification token
        executeQuery("UPDATE users SET email_verification_token = ? WHERE id = ?", 
                    [$verificationToken, $userId]);
        
        $verificationUrl = APP_URL . "/verify-email?token=" . $verificationToken;
        
        $subject = "Verify Your Email - " . APP_NAME;
        $message = "
        <html>
        <body>
            <h2>Welcome to " . APP_NAME . "!</h2>
            <p>Hi $firstName,</p>
            <p>Thank you for registering with " . APP_NAME . ". Please click the link below to verify your email address:</p>
            <p><a href='$verificationUrl' style='background: #3B82F6; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;'>Verify Email</a></p>
            <p>If the button doesn't work, copy and paste this link into your browser:</p>
            <p>$verificationUrl</p>
            <p>Best regards,<br>The " . APP_NAME . " Team</p>
        </body>
        </html>";
        
        return sendEmail($email, $subject, $message);
    }
    
    public static function logActivity($userId, $familyId, $action, $entityType, $entityId, $description) {
        try {
            $query = "INSERT INTO activity_logs (family_id, user_id, action, entity_type, entity_id, 
                     description, ip_address, user_agent, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $params = [
                $familyId,
                $userId,
                $action,
                $entityType,
                $entityId,
                $description,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ];
            
            executeQuery($query, $params);
        } catch (Exception $e) {
            error_log("Activity log error: " . $e->getMessage());
        }
    }
    
    public static function createFamily($userId, $familyData) {
        try {
            $familyCode = strtoupper(substr(md5(uniqid()), 0, 8));
            
            // Insert family
            $query = "INSERT INTO families (family_name, family_code, description, admin_id, 
                     primary_color, secondary_color, accent_color, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $params = [
                $familyData['family_name'],
                $familyCode,
                $familyData['description'] ?? null,
                $userId,
                $familyData['primary_color'] ?? '#3B82F6',
                $familyData['secondary_color'] ?? '#10B981',
                $familyData['accent_color'] ?? '#F59E0B'
            ];
            
            executeQuery($query, $params);
            $familyId = getLastInsertId();
            
            // Update user's family_id
            executeQuery("UPDATE users SET family_id = ?, role = 'admin' WHERE id = ?", 
                        [$familyId, $userId]);
            
            // Add user as family member
            executeQuery("INSERT INTO family_members (family_id, user_id, role, joined_date) 
                         VALUES (?, ?, 'admin', NOW())", [$familyId, $userId]);
            
            // Update session
            $_SESSION['family_id'] = $familyId;
            $_SESSION['user_role'] = 'admin';
            
            self::logActivity($userId, $familyId, 'create', 'family', $familyId, 'Family created');
            
            return [
                'success' => true,
                'family_id' => $familyId,
                'family_code' => $familyCode,
                'message' => 'Family created successfully!'
            ];
            
        } catch (Exception $e) {
            error_log("Create family error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to create family. Please try again.'];
        }
    }
    
    public static function joinFamily($userId, $familyCode) {
        try {
            // Find family
            $family = fetchOne("SELECT * FROM families WHERE family_code = ? AND is_active = 1", 
                              [$familyCode]);
            
            if (!$family) {
                return ['success' => false, 'message' => 'Invalid family code'];
            }
            
            // Check if already a member
            $existing = fetchOne("SELECT id FROM family_members WHERE family_id = ? AND user_id = ?", 
                               [$family['id'], $userId]);
            
            if ($existing) {
                return ['success' => false, 'message' => 'You are already a member of this family'];
            }
            
            // Update user's family_id
            executeQuery("UPDATE users SET family_id = ? WHERE id = ?", [$family['id'], $userId]);
            
            // Add as family member
            executeQuery("INSERT INTO family_members (family_id, user_id, role, joined_date) 
                         VALUES (?, ?, 'member', NOW())", [$family['id'], $userId]);
            
            // Update family member count
            executeQuery("UPDATE families SET total_members = total_members + 1 WHERE id = ?", 
                        [$family['id']]);
            
            // Update session
            $_SESSION['family_id'] = $family['id'];
            
            self::logActivity($userId, $family['id'], 'join', 'family', $family['id'], 'User joined family');
            
            return [
                'success' => true,
                'family_id' => $family['id'],
                'family_name' => $family['family_name'],
                'message' => 'Successfully joined ' . $family['family_name'] . '!'
            ];
            
        } catch (Exception $e) {
            error_log("Join family error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to join family. Please try again.'];
        }
    }
}
?>