<?php
/**
 * Contributions API Endpoints
 */

Auth::requireFamilyAccess();

switch ($method) {
    case 'GET':
        if ($id) {
            handleGetContribution();
        } else {
            handleGetContributions();
        }
        break;
        
    case 'POST':
        if ($action === 'contribute') {
            handleMakeContribution();
        } else {
            handleCreateContribution();
        }
        break;
        
    case 'PUT':
    case 'PATCH':
        handleUpdateContribution();
        break;
        
    case 'DELETE':
        handleDeleteContribution();
        break;
        
    default:
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

function handleGetContributions() {
    try {
        $familyId = $_SESSION['family_id'];
        $status = $_GET['status'] ?? 'all';
        $type = $_GET['type'] ?? 'all';
        $limit = min((int)($_GET['limit'] ?? 20), 100);
        $offset = (int)($_GET['offset'] ?? 0);
        
        $whereConditions = ['c.family_id = ?'];
        $params = [$familyId];
        
        if ($status !== 'all') {
            $whereConditions[] = 'c.status = ?';
            $params[] = $status;
        }
        
        if ($type !== 'all') {
            $whereConditions[] = 'c.contribution_type = ?';
            $params[] = $type;
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        $query = "
            SELECT c.*, 
                   u.first_name as creator_first_name, 
                   u.last_name as creator_last_name,
                   COALESCE(SUM(cr.amount), 0) as raised_amount,
                   COUNT(DISTINCT cr.user_id) as contributors_count,
                   COUNT(cr.id) as total_contributions
            FROM contributions c
            JOIN users u ON c.created_by = u.id
            LEFT JOIN contribution_records cr ON c.id = cr.contribution_id AND cr.payment_status = 'completed'
            WHERE $whereClause
            GROUP BY c.id
            ORDER BY c.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $limit;
        $params[] = $offset;
        
        $contributions = fetchAll($query, $params);
        
        // Calculate progress percentage for each contribution
        foreach ($contributions as &$contribution) {
            $contribution['progress_percentage'] = $contribution['target_amount'] > 0 
                ? min(($contribution['raised_amount'] / $contribution['target_amount']) * 100, 100)
                : 0;
        }
        
        jsonResponse([
            'success' => true,
            'contributions' => $contributions,
            'pagination' => [
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => count($contributions) === $limit
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Get contributions error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to fetch contributions'], 500);
    }
}

function handleGetContribution() {
    global $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        
        $query = "
            SELECT c.*, 
                   u.first_name as creator_first_name, 
                   u.last_name as creator_last_name,
                   COALESCE(SUM(cr.amount), 0) as raised_amount,
                   COUNT(DISTINCT cr.user_id) as contributors_count
            FROM contributions c
            JOIN users u ON c.created_by = u.id
            LEFT JOIN contribution_records cr ON c.id = cr.contribution_id AND cr.payment_status = 'completed'
            WHERE c.id = ? AND c.family_id = ?
            GROUP BY c.id
        ";
        
        $contribution = fetchOne($query, [$id, $familyId]);
        
        if (!$contribution) {
            jsonResponse(['success' => false, 'message' => 'Contribution not found'], 404);
        }
        
        $contribution['progress_percentage'] = $contribution['target_amount'] > 0 
            ? min(($contribution['raised_amount'] / $contribution['target_amount']) * 100, 100)
            : 0;
        
        // Get contribution records
        $records = fetchAll("
            SELECT cr.*, u.first_name, u.last_name, u.profile_image
            FROM contribution_records cr
            JOIN users u ON cr.user_id = u.id
            WHERE cr.contribution_id = ? AND cr.payment_status = 'completed'
            ORDER BY cr.payment_date DESC
        ", [$id]);
        
        $contribution['records'] = $records;
        
        jsonResponse([
            'success' => true,
            'contribution' => $contribution
        ]);
        
    } catch (Exception $e) {
        error_log("Get contribution error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to fetch contribution'], 500);
    }
}

function handleCreateContribution() {
    global $input;
    
    // Validate required fields
    $errors = validateContributionData($input);
    if (!empty($errors)) {
        jsonResponse(['success' => false, 'message' => implode(', ', $errors)], 400);
    }
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        $query = "
            INSERT INTO contributions (
                family_id, title, description, target_amount, currency, 
                deadline, contribution_type, created_by, is_recurring, 
                recurring_period, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ";
        
        $params = [
            $familyId,
            $input['title'],
            $input['description'] ?? null,
            $input['target_amount'],
            $input['currency'] ?? 'KES',
            $input['deadline'] ?? null,
            $input['contribution_type'] ?? 'general',
            $userId,
            isset($input['is_recurring']) ? 1 : 0,
            $input['recurring_period'] ?? null
        ];
        
        executeQuery($query, $params);
        $contributionId = getLastInsertId();
        
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['image'], 'contributions', ALLOWED_IMAGE_TYPES);
            if ($upload['success']) {
                executeQuery("UPDATE contributions SET image = ? WHERE id = ?", 
                           [$upload['filename'], $contributionId]);
            }
        }
        
        // Log activity
        Auth::logActivity($userId, $familyId, 'create', 'contribution', $contributionId, 
                         'Created contribution: ' . $input['title']);
        
        // Send notifications to family members
        $members = fetchAll("SELECT user_id FROM family_members WHERE family_id = ? AND user_id != ?", 
                          [$familyId, $userId]);
        
        foreach ($members as $member) {
            createNotification(
                $member['user_id'],
                $familyId,
                'contribution',
                'New Contribution Created',
                "A new contribution '{$input['title']}' has been created",
                $contributionId
            );
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'Contribution created successfully',
            'contribution_id' => $contributionId
        ], 201);
        
    } catch (Exception $e) {
        error_log("Create contribution error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to create contribution'], 500);
    }
}

function handleMakeContribution() {
    global $input, $id;
    
    if (empty($input['amount']) || $input['amount'] <= 0) {
        jsonResponse(['success' => false, 'message' => 'Valid amount is required'], 400);
    }
    
    if (empty($input['payment_method'])) {
        jsonResponse(['success' => false, 'message' => 'Payment method is required'], 400);
    }
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        // Verify contribution exists and is active
        $contribution = fetchOne("
            SELECT * FROM contributions 
            WHERE id = ? AND family_id = ? AND status = 'active'
        ", [$id, $familyId]);
        
        if (!$contribution) {
            jsonResponse(['success' => false, 'message' => 'Contribution not found or inactive'], 404);
        }
        
        $paymentMethod = $input['payment_method'];
        $amount = (float)$input['amount'];
        $currency = $input['currency'] ?? 'KES';
        $notes = $input['notes'] ?? null;
        
        // Create contribution record
        $query = "
            INSERT INTO contribution_records (
                contribution_id, user_id, amount, currency, payment_method,
                payment_reference, payment_status, notes, payment_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ";
        
        $paymentStatus = 'pending';
        $paymentReference = null;
        
        // Handle different payment methods
        if ($paymentMethod === 'mpesa') {
            $phone = $input['phone'] ?? '';
            if (empty($phone)) {
                jsonResponse(['success' => false, 'message' => 'Phone number required for M-Pesa'], 400);
            }
            
            $mpesaResult = initiateMpesaPayment(
                $phone,
                $amount,
                'CONTRIB_' . $id . '_' . time(),
                "Contribution to " . $contribution['title']
            );
            
            if ($mpesaResult && isset($mpesaResult['CheckoutRequestID'])) {
                $paymentReference = $mpesaResult['CheckoutRequestID'];
                $paymentStatus = 'pending';
            } else {
                jsonResponse(['success' => false, 'message' => 'M-Pesa payment initiation failed'], 400);
            }
            
        } elseif ($paymentMethod === 'manual') {
            // Manual payments need admin approval
            $paymentStatus = 'pending';
            $paymentReference = 'MANUAL_' . time();
            
        } elseif ($paymentMethod === 'cash') {
            // Cash payments are marked as completed but may need verification
            $paymentStatus = 'completed';
            $paymentReference = 'CASH_' . time();
        }
        
        $params = [
            $id,
            $userId,
            $amount,
            $currency,
            $paymentMethod,
            $paymentReference,
            $paymentStatus,
            $notes
        ];
        
        executeQuery($query, $params);
        $recordId = getLastInsertId();
        
        // Update contribution current amount if payment is completed
        if ($paymentStatus === 'completed') {
            executeQuery("UPDATE contributions SET current_amount = current_amount + ? WHERE id = ?", 
                        [$amount, $id]);
        }
        
        // Log activity
        Auth::logActivity($userId, $familyId, 'contribute', 'contribution', $id, 
                         "Contributed {$currency} {$amount} to {$contribution['title']}");
        
        // Notify contribution creator
        if ($contribution['created_by'] != $userId) {
            createNotification(
                $contribution['created_by'],
                $familyId,
                'contribution',
                'New Contribution Received',
                "Someone contributed {$currency} {$amount} to '{$contribution['title']}'",
                $id
            );
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'Contribution submitted successfully',
            'record_id' => $recordId,
            'payment_reference' => $paymentReference,
            'status' => $paymentStatus
        ], 201);
        
    } catch (Exception $e) {
        error_log("Make contribution error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to process contribution'], 500);
    }
}

function handleUpdateContribution() {
    global $input, $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        // Check if user can edit this contribution
        $contribution = fetchOne("
            SELECT * FROM contributions 
            WHERE id = ? AND family_id = ? AND (created_by = ? OR ? IN (
                SELECT user_id FROM family_members 
                WHERE family_id = ? AND role IN ('admin', 'manager')
            ))
        ", [$id, $familyId, $userId, $userId, $familyId]);
        
        if (!$contribution) {
            jsonResponse(['success' => false, 'message' => 'Contribution not found or access denied'], 404);
        }
        
        // Build update query dynamically
        $updates = [];
        $params = [];
        
        $allowedFields = ['title', 'description', 'target_amount', 'deadline', 'status'];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updates[] = "$field = ?";
                $params[] = $input[$field];
            }
        }
        
        if (empty($updates)) {
            jsonResponse(['success' => false, 'message' => 'No valid fields to update'], 400);
        }
        
        $updates[] = 'updated_at = NOW()';
        $params[] = $id;
        
        $query = "UPDATE contributions SET " . implode(', ', $updates) . " WHERE id = ?";
        executeQuery($query, $params);
        
        // Log activity
        Auth::logActivity($userId, $familyId, 'update', 'contribution', $id, 
                         'Updated contribution: ' . ($input['title'] ?? $contribution['title']));
        
        jsonResponse([
            'success' => true,
            'message' => 'Contribution updated successfully'
        ]);
        
    } catch (Exception $e) {
        error_log("Update contribution error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to update contribution'], 500);
    }
}

function handleDeleteContribution() {
    global $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        // Check if user can delete this contribution
        $contribution = fetchOne("
            SELECT * FROM contributions 
            WHERE id = ? AND family_id = ? AND (created_by = ? OR ? IN (
                SELECT user_id FROM family_members 
                WHERE family_id = ? AND role = 'admin'
            ))
        ", [$id, $familyId, $userId, $userId, $familyId]);
        
        if (!$contribution) {
            jsonResponse(['success' => false, 'message' => 'Contribution not found or access denied'], 404);
        }
        
        // Check if there are any completed contributions
        $hasContributions = fetchOne("
            SELECT COUNT(*) as count FROM contribution_records 
            WHERE contribution_id = ? AND payment_status = 'completed'
        ", [$id])['count'];
        
        if ($hasContributions > 0) {
            // Soft delete - mark as cancelled instead of hard delete
            executeQuery("UPDATE contributions SET status = 'cancelled' WHERE id = ?", [$id]);
            $message = 'Contribution cancelled successfully';
        } else {
            // Hard delete if no contributions made
            executeQuery("DELETE FROM contributions WHERE id = ?", [$id]);
            $message = 'Contribution deleted successfully';
        }
        
        // Log activity
        Auth::logActivity($userId, $familyId, 'delete', 'contribution', $id, 
                         'Deleted contribution: ' . $contribution['title']);
        
        jsonResponse([
            'success' => true,
            'message' => $message
        ]);
        
    } catch (Exception $e) {
        error_log("Delete contribution error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to delete contribution'], 500);
    }
}
?>