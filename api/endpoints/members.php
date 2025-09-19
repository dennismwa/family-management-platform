<?php
/**
 * Members API Endpoints
 * Handles all member-related operations for family management system
 */

// Require family access authentication
Auth::requireFamilyAccess();

// Route HTTP methods to appropriate handlers
switch ($method) {
    case 'GET':
        if ($id) {
            handleGetMember();
        } else {
            handleGetMembers();
        }
        break;
        
    case 'POST':
        if ($action === 'invite') {
            handleInviteMember();
        } else {
            handleAddMember();
        }
        break;
        
    case 'PUT':
    case 'PATCH':
        handleUpdateMember();
        break;
        
    case 'DELETE':
        handleRemoveMember();
        break;
        
    default:
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

/**
 * Get all family members with filtering and pagination
 */
function handleGetMembers() {
    try {
        $familyId = $_SESSION['family_id'];
        
        // Extract and validate query parameters
        $role = $_GET['role'] ?? 'all';
        $groupId = $_GET['group_id'] ?? null;
        $search = $_GET['search'] ?? '';
        $limit = min((int)($_GET['limit'] ?? 50), 100);
        $offset = (int)($_GET['offset'] ?? 0);
        
        // Build WHERE conditions
        $whereConditions = ['fm.family_id = ?', 'fm.is_active = 1'];
        $params = [$familyId];
        
        // Apply role filtering
        if ($role !== 'all') {
            $whereConditions[] = 'fm.role = ?';
            $params[] = $role;
        }
        
        // Apply group filtering
        if ($groupId) {
            $whereConditions[] = 'EXISTS (SELECT 1 FROM group_members gm WHERE gm.user_id = u.id AND gm.group_id = ?)';
            $params[] = $groupId;
        }
        
        // Apply search filtering
        if ($search) {
            $whereConditions[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)';
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        // Main query to fetch members with all related data
        $query = "
            SELECT 
                u.*, 
                fm.role, 
                fm.relationship, 
                fm.joined_date,
                fr.birth_date, 
                fr.birth_place, 
                fr.current_address, 
                fr.occupation,
                fr.education, 
                fr.marital_status, 
                fr.spouse_name, 
                fr.children_count,
                fr.emergency_contact_name, 
                fr.emergency_contact_phone, 
                fr.achievements,
                fr.hobbies, 
                fr.social_media,
                GROUP_CONCAT(DISTINCT fg.group_name) as groups
            FROM users u
            JOIN family_members fm ON u.id = fm.user_id
            LEFT JOIN family_registry fr ON u.id = fr.user_id AND fr.family_id = fm.family_id
            LEFT JOIN group_members gm ON u.id = gm.user_id
            LEFT JOIN family_groups fg ON gm.group_id = fg.id
            WHERE $whereClause
            GROUP BY u.id
            ORDER BY u.first_name, u.last_name
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $limit;
        $params[] = $offset;
        
        $members = fetchAll($query, $params);
        
        // Format the response data
        foreach ($members as &$member) {
            $member['groups'] = $member['groups'] ? explode(',', $member['groups']) : [];
            if ($member['social_media']) {
                $member['social_media'] = json_decode($member['social_media'], true);
            }
        }
        
        jsonResponse([
            'success' => true,
            'members' => $members,
            'pagination' => [
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => count($members) === $limit
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Get members error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to fetch members'], 500);
    }
}

/**
 * Get a single family member by ID
 */
function handleGetMember() {
    global $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        
        $query = "
            SELECT 
                u.*, 
                fm.role, 
                fm.relationship, 
                fm.joined_date,
                fr.birth_date, 
                fr.birth_place, 
                fr.current_address, 
                fr.occupation,
                fr.education, 
                fr.marital_status, 
                fr.spouse_name, 
                fr.children_count,
                fr.emergency_contact_name, 
                fr.emergency_contact_phone, 
                fr.achievements,
                fr.hobbies, 
                fr.social_media, 
                fr.medical_info,
                GROUP_CONCAT(DISTINCT fg.group_name) as groups
            FROM users u
            JOIN family_members fm ON u.id = fm.user_id
            LEFT JOIN family_registry fr ON u.id = fr.user_id AND fr.family_id = fm.family_id
            LEFT JOIN group_members gm ON u.id = gm.user_id
            LEFT JOIN family_groups fg ON gm.group_id = fg.id
            WHERE u.id = ? AND fm.family_id = ?
            GROUP BY u.id
        ";
        
        $member = fetchOne($query, [$id, $familyId]);
        
        if (!$member) {
            jsonResponse(['success' => false, 'message' => 'Member not found'], 404);
        }
        
        // Format the response data
        $member['groups'] = $member['groups'] ? explode(',', $member['groups']) : [];
        if ($member['social_media']) {
            $member['social_media'] = json_decode($member['social_media'], true);
        }
        
        // Remove sensitive data if not authorized
        $currentUserId = $_SESSION['user_id'];
        $userRole = $_SESSION['user_role'];
        
        if ($currentUserId != $id && !in_array($userRole, ['admin', 'manager'])) {
            unset($member['medical_info']);
            unset($member['emergency_contact_name']);
            unset($member['emergency_contact_phone']);
        }
        
        jsonResponse([
            'success' => true,
            'member' => $member
        ]);
        
    } catch (Exception $e) {
        error_log("Get member error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to fetch member'], 500);
    }
}

/**
 * Send invitation to join the family
 */
function handleInviteMember() {
    global $input;
    
    // Check permissions
    Auth::requireRole(['admin', 'manager']);
    
    // Validate required fields
    if (empty($input['email'])) {
        jsonResponse(['success' => false, 'message' => 'Email address is required'], 400);
    }
    
    if (!validateEmail($input['email'])) {
        jsonResponse(['success' => false, 'message' => 'Invalid email address'], 400);
    }
    
    try {
        $familyId = $_SESSION['family_id'];
        $inviterId = $_SESSION['user_id'];
        
        // Check if user already exists
        $existingUser = fetchOne("SELECT id FROM users WHERE email = ?", [$input['email']]);
        
        if ($existingUser) {
            // Check if already a family member
            $existingMember = fetchOne("
                SELECT id FROM family_members 
                WHERE user_id = ? AND family_id = ?
            ", [$existingUser['id'], $familyId]);
            
            if ($existingMember) {
                jsonResponse(['success' => false, 'message' => 'User is already a family member'], 400);
            }
        }
        
        // Generate invitation token and expiration
        $invitationToken = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
        
        // Store invitation in database
        $query = "
            INSERT INTO family_invitations (
                family_id, inviter_id, email, relationship, message,
                invitation_token, expires_at, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ";
        
        $params = [
            $familyId,
            $inviterId,
            $input['email'],
            $input['relationship'] ?? null,
            $input['message'] ?? null,
            $invitationToken,
            $expiresAt
        ];
        
        executeQuery($query, $params);
        $invitationId = getLastInsertId();
        
        // Get family and inviter information for email
        $family = fetchOne("SELECT family_name FROM families WHERE id = ?", [$familyId]);
        $inviter = fetchOne("SELECT first_name, last_name FROM users WHERE id = ?", [$inviterId]);
        
        // Build invitation URL and email content
        $invitationUrl = APP_URL . "/join?token=" . $invitationToken;
        $subject = "You're invited to join " . $family['family_name'] . " - " . APP_NAME;
        
        $message = generateInvitationEmailTemplate($inviter, $family, $input, $invitationUrl, $expiresAt);
        
        // Send invitation email
        if (sendEmail($input['email'], $subject, $message)) {
            // Log the activity
            Auth::logActivity(
                $inviterId, 
                $familyId, 
                'invite', 
                'member', 
                $invitationId, 
                "Invited {$input['email']} to join family"
            );
            
            jsonResponse([
                'success' => true,
                'message' => 'Invitation sent successfully',
                'invitation_id' => $invitationId
            ], 201);
        } else {
            jsonResponse(['success' => false, 'message' => 'Failed to send invitation email'], 500);
        }
        
    } catch (Exception $e) {
        error_log("Invite member error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to send invitation'], 500);
    }
}

/**
 * Add a new member directly to the family
 */
function handleAddMember() {
    global $input;
    
    // Check permissions
    Auth::requireRole(['admin', 'manager']);
    
    // Validate required fields
    $required = ['first_name', 'last_name', 'email'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            jsonResponse(['success' => false, 'message' => "Field '$field' is required"], 400);
        }
    }
    
    if (!validateEmail($input['email'])) {
        jsonResponse(['success' => false, 'message' => 'Invalid email address'], 400);
    }
    
    try {
        $familyId = $_SESSION['family_id'];
        $addedBy = $_SESSION['user_id'];
        
        // Check if user already exists
        $existingUser = fetchOne("SELECT id FROM users WHERE email = ?", [$input['email']]);
        
        if ($existingUser) {
            // Check if already a family member
            $existingMember = fetchOne("
                SELECT id FROM family_members 
                WHERE user_id = ? AND family_id = ?
            ", [$existingUser['id'], $familyId]);
            
            if ($existingMember) {
                jsonResponse(['success' => false, 'message' => 'User is already a family member'], 400);
            }
            
            $userId = $existingUser['id'];
            
        } else {
            // Create new user account
            $userId = createNewUserAccount($input, $familyId);
        }
        
        // Add user to family members
        $memberRole = validateMemberRole($input['role'] ?? 'member');
        
        $query = "
            INSERT INTO family_members (
                family_id, user_id, role, relationship, joined_date, added_by
            ) VALUES (?, ?, ?, ?, NOW(), ?)
        ";
        
        executeQuery($query, [
            $familyId,
            $userId,
            $memberRole,
            $input['relationship'] ?? null,
            $addedBy
        ]);
        
        // Update family member count
        executeQuery("UPDATE families SET total_members = total_members + 1 WHERE id = ?", [$familyId]);
        
        // Create registry entry if additional info provided
        createRegistryEntryIfNeeded($input, $familyId, $userId);
        
        // Log the activity
        Auth::logActivity(
            $addedBy, 
            $familyId, 
            'add', 
            'member', 
            $userId, 
            "Added {$input['first_name']} {$input['last_name']} to family"
        );
        
        jsonResponse([
            'success' => true,
            'message' => 'Member added successfully',
            'user_id' => $userId
        ], 201);
        
    } catch (Exception $e) {
        error_log("Add member error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to add member'], 500);
    }
}

/**
 * Update an existing family member
 */
function handleUpdateMember() {
    global $input, $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        $currentUserId = $_SESSION['user_id'];
        $userRole = $_SESSION['user_role'];
        
        // Check permissions
        if ($currentUserId != $id && !in_array($userRole, ['admin', 'manager'])) {
            jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
        }
        
        // Verify member exists in family
        $member = fetchOne("
            SELECT fm.*, u.email 
            FROM family_members fm 
            JOIN users u ON fm.user_id = u.id 
            WHERE fm.user_id = ? AND fm.family_id = ?
        ", [$id, $familyId]);
        
        if (!$member) {
            jsonResponse(['success' => false, 'message' => 'Member not found'], 404);
        }
        
        // Validate role change permissions
        validateRoleChangePermissions($input, $member, $userRole, $currentUserId, $id);
        
        // Update user basic information
        updateUserBasicInfo($input, $id);
        
        // Update family member information
        updateFamilyMemberInfo($input, $id, $familyId);
        
        // Update registry information
        updateRegistryInfo($input, $id, $familyId);
        
        // Handle profile image upload
        handleProfileImageUpload($id);
        
        // Log the activity
        Auth::logActivity($currentUserId, $familyId, 'update', 'member', $id, 'Updated member profile');
        
        jsonResponse([
            'success' => true,
            'message' => 'Member updated successfully'
        ]);
        
    } catch (Exception $e) {
        error_log("Update member error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to update member'], 500);
    }
}

/**
 * Remove a family member
 */
function handleRemoveMember() {
    global $id;
    
    // Only admins can remove members
    Auth::requireRole(['admin']);
    
    try {
        $familyId = $_SESSION['family_id'];
        $currentUserId = $_SESSION['user_id'];
        
        // Cannot remove yourself
        if ($currentUserId == $id) {
            jsonResponse(['success' => false, 'message' => 'Cannot remove yourself from the family'], 400);
        }
        
        // Verify member exists
        $member = fetchOne("
            SELECT fm.*, u.first_name, u.last_name 
            FROM family_members fm 
            JOIN users u ON fm.user_id = u.id 
            WHERE fm.user_id = ? AND fm.family_id = ?
        ", [$id, $familyId]);
        
        if (!$member) {
            jsonResponse(['success' => false, 'message' => 'Member not found'], 404);
        }
        
        // Check if member has important family data
        $hasContributions = fetchOne("SELECT COUNT(*) as count FROM contribution_records WHERE user_id = ?", [$id])['count'];
        $hasEvents = fetchOne("SELECT COUNT(*) as count FROM family_events WHERE organizer_id = ?", [$id])['count'];
        
        if ($hasContributions > 0 || $hasEvents > 0) {
            // Soft removal - deactivate instead of delete
            executeQuery("UPDATE family_members SET is_active = 0 WHERE user_id = ? AND family_id = ?", [$id, $familyId]);
            executeQuery("UPDATE users SET is_active = 0 WHERE id = ?", [$id]);
            $message = 'Member deactivated successfully (has existing family data)';
        } else {
            // Hard removal
            performHardRemoval($id, $familyId);
            $message = 'Member removed successfully';
        }
        
        // Update family member count
        executeQuery("UPDATE families SET total_members = total_members - 1 WHERE id = ?", [$familyId]);
        
        // Log the activity
        Auth::logActivity(
            $currentUserId, 
            $familyId, 
            'remove', 
            'member', 
            $id, 
            "Removed {$member['first_name']} {$member['last_name']} from family"
        );
        
        jsonResponse([
            'success' => true,
            'message' => $message
        ]);
        
    } catch (Exception $e) {
        error_log("Remove member error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to remove member'], 500);
    }
}

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================

/**
 * Generate invitation email template
 */
function generateInvitationEmailTemplate($inviter, $family, $input, $invitationUrl, $expiresAt) {
    $relationshipSection = $input['relationship'] 
        ? "<p><strong>Relationship:</strong> {$input['relationship']}</p>" 
        : "";
    
    $messageSection = $input['message'] 
        ? "<div style='background: white; padding: 15px; border-left: 4px solid #3B82F6; margin: 20px 0;'>
               <p><strong>Personal Message:</strong></p>
               <p style='font-style: italic;'>{$input['message']}</p>
           </div>" 
        : "";
    
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='text-align: center; margin-bottom: 30px;'>
                <h1 style='color: #3B82F6;'>" . APP_NAME . "</h1>
            </div>
            
            <div style='background: #f8fafc; padding: 30px; border-radius: 10px; margin-bottom: 30px;'>
                <h2 style='color: #1f2937; margin-bottom: 20px;'>You're Invited to Join a Family!</h2>
                
                <p><strong>{$inviter['first_name']} {$inviter['last_name']}</strong> has invited you to join the <strong>{$family['family_name']}</strong> family on " . APP_NAME . ".</p>
                
                $relationshipSection
                $messageSection
                
                <p>" . APP_NAME . " helps families stay connected by organizing contributions, planning events, sharing memories, and managing family information all in one place.</p>
            </div>
            
            <div style='text-align: center; margin: 30px 0;'>
                <a href='$invitationUrl' style='background: #3B82F6; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;'>Accept Invitation</a>
            </div>
            
            <div style='background: #f3f4f6; padding: 20px; border-radius: 8px; margin-top: 30px;'>
                <p style='margin: 0; font-size: 14px; color: #6b7280;'>
                    This invitation will expire on " . date('F j, Y', strtotime($expiresAt)) . ".<br>
                    If you're having trouble with the button above, copy and paste this link into your browser:<br>
                    <a href='$invitationUrl' style='color: #3B82F6; word-break: break-all;'>$invitationUrl</a>
                </p>
            </div>
            
            <div style='text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb;'>
                <p style='margin: 0; color: #6b7280; font-size: 14px;'>
                    Best regards,<br>
                    The " . APP_NAME . " Team
                </p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Create a new user account with temporary password
 */
function createNewUserAccount($input, $familyId) {
    $tempPassword = generateRandomString(12);
    $passwordHash = Auth::hashPassword($tempPassword);
    $username = strtolower($input['first_name'] . '.' . $input['last_name']) . rand(100, 999);
    
    $query = "
        INSERT INTO users (
            username, email, password_hash, first_name, last_name,
            phone, date_of_birth, gender, family_id, role, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'member', NOW())
    ";
    
    $params = [
        $username,
        $input['email'],
        $passwordHash,
        $input['first_name'],
        $input['last_name'],
        $input['phone'] ?? null,
        $input['date_of_birth'] ?? null,
        $input['gender'] ?? null,
        $familyId
    ];
    
    executeQuery($query, $params);
    $userId = getLastInsertId();
    
    // Send welcome email with temporary password
    sendWelcomeEmail($input, $tempPassword);
    
    return $userId;
}

/**
 * Send welcome email to new user
 */
function sendWelcomeEmail($input, $tempPassword) {
    $subject = "Welcome to " . APP_NAME;
    $welcomeMessage = "
    <html>
    <body>
        <h2>Welcome to " . APP_NAME . "!</h2>
        <p>Hi {$input['first_name']},</p>
        <p>You have been added to a family account. Here are your login details:</p>
        <p><strong>Email:</strong> {$input['email']}<br>
           <strong>Temporary Password:</strong> $tempPassword</p>
        <p>Please log in and change your password as soon as possible.</p>
        <p><a href='" . APP_URL . "/login'>Login to Your Account</a></p>
        <p>Best regards,<br>The " . APP_NAME . " Team</p>
    </body>
    </html>";
    
    sendEmail($input['email'], $subject, $welcomeMessage);
}

/**
 * Validate and normalize member role
 */
function validateMemberRole($role) {
    $validRoles = ['admin', 'manager', 'member', 'viewer'];
    return in_array($role, $validRoles) ? $role : 'member';
}

/**
 * Create registry entry if additional information is provided
 */
function createRegistryEntryIfNeeded($input, $familyId, $userId) {
    if (empty($input['birth_date']) && empty($input['occupation']) && empty($input['current_address'])) {
        return;
    }
    
    $registryQuery = "
        INSERT INTO family_registry (
            family_id, user_id, birth_date, current_address, occupation,
            education, marital_status, spouse_name, last_updated
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ";
    
    executeQuery($registryQuery, [
        $familyId,
        $userId,
        $input['birth_date'] ?? null,
        $input['current_address'] ?? null,
        $input['occupation'] ?? null,
        $input['education'] ?? null,
        $input['marital_status'] ?? null,
        $input['spouse_name'] ?? null
    ]);
}

/**
 * Validate role change permissions
 */
function validateRoleChangePermissions($input, $member, $userRole, $currentUserId, $id) {
    if (!isset($input['role']) || $input['role'] === $member['role']) {
        return;
    }
    
    if ($userRole !== 'admin') {
        jsonResponse(['success' => false, 'message' => 'Only admins can change member roles'], 403);
    }
    
    if ($input['role'] === 'admin' && $currentUserId === $id) {
        jsonResponse(['success' => false, 'message' => 'Cannot change your own admin role'], 400);
    }
}

/**
 * Update user basic information
 */
function updateUserBasicInfo($input, $id) {
    $userUpdates = [];
    $userParams = [];
    $userFields = ['first_name', 'last_name', 'phone', 'date_of_birth', 'gender'];
    
    foreach ($userFields as $field) {
        if (isset($input[$field])) {
            $userUpdates[] = "$field = ?";
            $userParams[] = $input[$field];
        }
    }
    
    if (!empty($userUpdates)) {
        $userParams[] = $id;
        $query = "UPDATE users SET " . implode(', ', $userUpdates) . " WHERE id = ?";
        executeQuery($query, $userParams);
    }
}

/**
 * Update family member information
 */
function updateFamilyMemberInfo($input, $id, $familyId) {
    $memberUpdates = [];
    $memberParams = [];
    $memberFields = ['role', 'relationship'];
    
    foreach ($memberFields as $field) {
        if (isset($input[$field])) {
            $memberUpdates[] = "$field = ?";
            $memberParams[] = $input[$field];
        }
    }
    
    if (!empty($memberUpdates)) {
        $memberParams[] = $id;
        $memberParams[] = $familyId;
        $query = "UPDATE family_members SET " . implode(', ', $memberUpdates) . " WHERE user_id = ? AND family_id = ?";
        executeQuery($query, $memberParams);
    }
}

/**
 * Update registry information
 */
function updateRegistryInfo($input, $id, $familyId) {
    $registryUpdates = [];
    $registryParams = [];
    $registryFields = [
        'birth_date', 'birth_place', 'current_address', 'occupation', 'education',
        'marital_status', 'spouse_name', 'children_count', 'emergency_contact_name',
        'emergency_contact_phone', 'achievements', 'hobbies', 'medical_info'
    ];
    
    foreach ($registryFields as $field) {
        if (isset($input[$field])) {
            $registryUpdates[] = "$field = ?";
            $registryParams[] = $input[$field];
        }
    }
    
    if (empty($registryUpdates)) {
        return;
    }
    
    // Check if registry entry exists
    $registryExists = fetchOne("SELECT id FROM family_registry WHERE user_id = ? AND family_id = ?", [$id, $familyId]);
    
    if ($registryExists) {
        $registryUpdates[] = "last_updated = NOW()";
        $registryParams[] = $id;
        $registryParams[] = $familyId;
        $query = "UPDATE family_registry SET " . implode(', ', $registryUpdates) . " WHERE user_id = ? AND family_id = ?";
    } else {
        $registryUpdates[] = "family_id = ?";
        $registryUpdates[] = "user_id = ?";
        $registryUpdates[] = "last_updated = NOW()";
        $registryParams[] = $familyId;
        $registryParams[] = $id;
        $query = "INSERT INTO family_registry SET " . implode(', ', $registryUpdates);
    }
    
    executeQuery($query, $registryParams);
}

/**
 * Handle profile image upload
 */
function handleProfileImageUpload($id) {
    if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
        return;
    }
    
    $upload = uploadFile($_FILES['profile_image'], 'profiles', ALLOWED_IMAGE_TYPES);
    if (!$upload['success']) {
        return;
    }
    
    // Delete old profile image
    $oldImage = fetchOne("SELECT profile_image FROM users WHERE id = ?", [$id])['profile_image'];
    if ($oldImage) {
        deleteFile('profiles/' . $oldImage);
    }
    
    executeQuery("UPDATE users SET profile_image = ? WHERE id = ?", [$upload['filename'], $id]);
}

/**
 * Perform hard removal of member
 */
function performHardRemoval($id, $familyId) {
    executeQuery("DELETE FROM family_members WHERE user_id = ? AND family_id = ?", [$id, $familyId]);
    executeQuery("DELETE FROM family_registry WHERE user_id = ? AND family_id = ?", [$id, $familyId]);
    
    // Check if user is in any other families
    $otherFamilies = fetchOne("SELECT COUNT(*) as count FROM family_members WHERE user_id = ?", [$id])['count'];
    
    if ($otherFamilies === 0) {
        // Remove user completely if not in other families
        executeQuery("DELETE FROM users WHERE id = ?", [$id]);
    }
}

?>