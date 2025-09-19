<?php
/**
 * Authentication API Endpoints
 */

switch ($method) {
    case 'POST':
        switch ($action) {
            case 'login':
                handleLogin();
                break;
                
            case 'register':
                handleRegister();
                break;
                
            case 'logout':
                handleLogout();
                break;
                
            case 'verify-email':
                handleVerifyEmail();
                break;
                
            case 'forgot-password':
                handleForgotPassword();
                break;
                
            case 'reset-password':
                handleResetPassword();
                break;
                
            case 'change-password':
                handleChangePassword();
                break;
                
            case 'refresh-token':
                handleRefreshToken();
                break;
                
            default:
                jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
        }
        break;
        
    case 'GET':
        switch ($action) {
            case 'user':
                handleGetUser();
                break;
                
            case 'check-session':
                handleCheckSession();
                break;
                
            default:
                jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
        }
        break;
        
    default:
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

function handleLogin() {
    global $input;
    
    if (empty($input['email']) || empty($input['password'])) {
        jsonResponse(['success' => false, 'message' => 'Email and password are required'], 400);
    }
    
    // Rate limiting
    $clientIP = getClientIP();
    if (!rateLimitCheck('login_' . $clientIP, 5, 300)) {
        jsonResponse(['success' => false, 'message' => 'Too many login attempts. Please try again later.'], 429);
    }
    
    $result = Auth::login($input['email'], $input['password']);
    
    if ($result['success']) {
        jsonResponse($result, 200);
    } else {
        jsonResponse($result, 401);
    }
}

function handleRegister() {
    global $input;
    
    $required = ['username', 'email', 'password', 'first_name', 'last_name'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            jsonResponse(['success' => false, 'message' => "Field '$field' is required"], 400);
        }
    }
    
    // Rate limiting
    $clientIP = getClientIP();
    if (!rateLimitCheck('register_' . $clientIP, 3, 3600)) {
        jsonResponse(['success' => false, 'message' => 'Too many registration attempts. Please try again later.'], 429);
    }
    
    $result = Auth::register($input);
    
    if ($result['success']) {
        jsonResponse($result, 201);
    } else {
        jsonResponse($result, 400);
    }
}

function handleLogout() {
    if (!Auth::isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'Not logged in'], 401);
    }
    
    Auth::logout();
    jsonResponse(['success' => true, 'message' => 'Logged out successfully']);
}

function handleVerifyEmail() {
    global $input;
    
    if (empty($input['token'])) {
        jsonResponse(['success' => false, 'message' => 'Verification token is required'], 400);
    }
    
    try {
        $user = fetchOne("SELECT id FROM users WHERE email_verification_token = ? AND email_verified = 0", 
                        [$input['token']]);
        
        if (!$user) {
            jsonResponse(['success' => false, 'message' => 'Invalid or expired verification token'], 400);
        }
        
        executeQuery("UPDATE users SET email_verified = 1, email_verification_token = NULL WHERE id = ?", 
                    [$user['id']]);
        
        jsonResponse(['success' => true, 'message' => 'Email verified successfully']);
        
    } catch (Exception $e) {
        error_log("Email verification error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Verification failed'], 500);
    }
}

function handleForgotPassword() {
    global $input;
    
    if (empty($input['email'])) {
        jsonResponse(['success' => false, 'message' => 'Email is required'], 400);
    }
    
    // Rate limiting
    $clientIP = getClientIP();
    if (!rateLimitCheck('forgot_password_' . $clientIP, 3, 3600)) {
        jsonResponse(['success' => false, 'message' => 'Too many password reset attempts. Please try again later.'], 429);
    }
    
    try {
        $user = fetchOne("SELECT * FROM users WHERE email = ? AND is_active = 1", [$input['email']]);
        
        if ($user) {
            $resetToken = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            executeQuery("UPDATE users SET password_reset_token = ?, password_reset_expires = ? WHERE id = ?", 
                        [$resetToken, $expiry, $user['id']]);
            
            $resetUrl = APP_URL . "/reset-password?token=" . $resetToken;
            
            $subject = "Password Reset - " . APP_NAME;
            $message = "
            <html>
            <body>
                <h2>Password Reset Request</h2>
                <p>Hi {$user['first_name']},</p>
                <p>You requested a password reset for your " . APP_NAME . " account. Click the link below to reset your password:</p>
                <p><a href='$resetUrl' style='background: #3B82F6; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;'>Reset Password</a></p>
                <p>This link will expire in 1 hour.</p>
                <p>If you didn't request this, please ignore this email.</p>
                <p>Best regards,<br>The " . APP_NAME . " Team</p>
            </body>
            </html>";
            
            sendEmail($user['email'], $subject, $message);
        }
        
        // Always return success to prevent email enumeration
        jsonResponse(['success' => true, 'message' => 'If the email exists, a password reset link has been sent']);
        
    } catch (Exception $e) {
        error_log("Forgot password error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Password reset failed'], 500);
    }
}

function handleResetPassword() {
    global $input;
    
    if (empty($input['token']) || empty($input['password'])) {
        jsonResponse(['success' => false, 'message' => 'Token and password are required'], 400);
    }
    
    if (strlen($input['password']) < 8) {
        jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters long'], 400);
    }
    
    try {
        $user = fetchOne("SELECT id FROM users WHERE password_reset_token = ? AND password_reset_expires > NOW()", 
                        [$input['token']]);
        
        if (!$user) {
            jsonResponse(['success' => false, 'message' => 'Invalid or expired reset token'], 400);
        }
        
        $passwordHash = Auth::hashPassword($input['password']);
        
        executeQuery("UPDATE users SET password_hash = ?, password_reset_token = NULL, password_reset_expires = NULL WHERE id = ?", 
                    [$passwordHash, $user['id']]);
        
        jsonResponse(['success' => true, 'message' => 'Password reset successfully']);
        
    } catch (Exception $e) {
        error_log("Reset password error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Password reset failed'], 500);
    }
}

function handleChangePassword() {
    Auth::requireAuth();
    global $input;
    
    if (empty($input['current_password']) || empty($input['new_password'])) {
        jsonResponse(['success' => false, 'message' => 'Current and new passwords are required'], 400);
    }
    
    if (strlen($input['new_password']) < 8) {
        jsonResponse(['success' => false, 'message' => 'New password must be at least 8 characters long'], 400);
    }
    
    try {
        $user = fetchOne("SELECT password_hash FROM users WHERE id = ?", [$_SESSION['user_id']]);
        
        if (!Auth::verifyPassword($input['current_password'], $user['password_hash'])) {
            jsonResponse(['success' => false, 'message' => 'Current password is incorrect'], 400);
        }
        
        $newPasswordHash = Auth::hashPassword($input['new_password']);
        
        executeQuery("UPDATE users SET password_hash = ? WHERE id = ?", 
                    [$newPasswordHash, $_SESSION['user_id']]);
        
        Auth::logActivity($_SESSION['user_id'], $_SESSION['family_id'], 'password_change', 'user', $_SESSION['user_id'], 'Password changed');
        
        jsonResponse(['success' => true, 'message' => 'Password changed successfully']);
        
    } catch (Exception $e) {
        error_log("Change password error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Password change failed'], 500);
    }
}

function handleRefreshToken() {
    Auth::requireAuth();
    
    try {
        $token = Auth::generateJWT($_SESSION['user_id'], $_SESSION['family_id']);
        
        jsonResponse([
            'success' => true,
            'token' => $token,
            'expires_in' => SESSION_LIFETIME
        ]);
        
    } catch (Exception $e) {
        error_log("Token refresh error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Token refresh failed'], 500);
    }
}

function handleGetUser() {
    Auth::requireAuth();
    
    try {
        $user = Auth::getCurrentUser();
        
        if (!$user) {
            jsonResponse(['success' => false, 'message' => 'User not found'], 404);
        }
        
        // Remove sensitive data
        unset($user['password_hash']);
        unset($user['email_verification_token']);
        unset($user['password_reset_token']);
        
        jsonResponse([
            'success' => true,
            'user' => $user
        ]);
        
    } catch (Exception $e) {
        error_log("Get user error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to get user data'], 500);
    }
}

function handleCheckSession() {
    if (Auth::isLoggedIn()) {
        $user = Auth::getCurrentUser();
        
        jsonResponse([
            'success' => true,
            'authenticated' => true,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'role' => $user['role'],
                'family_id' => $user['family_id'],
                'family_name' => $user['family_name']
            ]
        ]);
    } else {
        jsonResponse([
            'success' => true,
            'authenticated' => false
        ]);
    }
}
?>