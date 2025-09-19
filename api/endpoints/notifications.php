<?php
/**
 * Notifications API Endpoints
 */

Auth::requireAuth();

switch ($method) {
    case 'GET':
        if ($id) {
            handleGetNotification();
        } else {
            handleGetNotifications();
        }
        break;
        
    case 'POST':
        if ($action === 'read') {
            handleMarkAsRead();
        } elseif ($action === 'read-all') {
            handleMarkAllAsRead();
        } else {
            handleCreateNotification();
        }
        break;
        
    case 'DELETE':
        handleDeleteNotification();
        break;
        
    default:
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

function handleGetNotifications() {
    try {
        $userId = $_SESSION['user_id'];
        $familyId = $_SESSION['family_id'];
        $limit = min((int)($_GET['limit'] ?? 20), 50);
        $offset = (int)($_GET['offset'] ?? 0);
        $unreadOnly = isset($_GET['unread_only']) && $_GET['unread_only'] === 'true';
        
        $whereConditions = ['user_id = ?'];
        $params = [$userId];
        
        if ($familyId) {
            $whereConditions[] = 'family_id = ?';
            $params[] = $familyId;
        }
        
        if ($unreadOnly) {
            $whereConditions[] = 'is_read = 0';
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        $query = "
            SELECT *, 
                   CASE 
                       WHEN created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR) THEN CONCAT(TIMESTAMPDIFF(MINUTE, created_at, NOW()), ' min ago')
                       WHEN created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) THEN CONCAT(TIMESTAMPDIFF(HOUR, created_at, NOW()), ' hr ago')
                       WHEN created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK) THEN CONCAT(TIMESTAMPDIFF(DAY, created_at, NOW()), ' days ago')
                       ELSE DATE_FORMAT(created_at, '%M %d, %Y')
                   END as time_ago
            FROM notifications 
            WHERE $whereClause
            ORDER BY created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $limit;
        $params[] = $offset;
        
        $notifications = fetchAll($query, $params);
        
        // Get unread count
        $unreadCount = fetchOne("
            SELECT COUNT(*) as count FROM notifications 
            WHERE user_id = ? AND is_read = 0" . ($familyId ? " AND family_id = ?" : ""),
            $familyId ? [$userId, $familyId] : [$userId]
        )['count'];
        
        jsonResponse([
            'success' => true,
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
            'pagination' => [
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => count($notifications) === $limit
            ]
        ]);
        
    } catch (Exception $e) {
        
         error_log("Get notifications error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to fetch notifications'], 500);
    }
}

function handleGetNotification() {
    global $id;
    
    try {
        $userId = $_SESSION['user_id'];
        
        $notification = fetchOne("
            SELECT *, 
                   CASE 
                       WHEN created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR) THEN CONCAT(TIMESTAMPDIFF(MINUTE, created_at, NOW()), ' min ago')
                       WHEN created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) THEN CONCAT(TIMESTAMPDIFF(HOUR, created_at, NOW()), ' hr ago')
                       WHEN created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK) THEN CONCAT(TIMESTAMPDIFF(DAY, created_at, NOW()), ' days ago')
                       ELSE DATE_FORMAT(created_at, '%M %d, %Y')
                   END as time_ago
            FROM notifications 
            WHERE id = ? AND user_id = ?
        ", [$id, $userId]);
        
        if (!$notification) {
            jsonResponse(['success' => false, 'message' => 'Notification not found'], 404);
        }
        
        // Mark as read if not already read
        if (!$notification['is_read']) {
            executeQuery("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ?", [$id]);
            $notification['is_read'] = 1;
            $notification['read_at'] = date('Y-m-d H:i:s');
        }
        
        jsonResponse([
            'success' => true,
            'notification' => $notification
        ]);
        
    } catch (Exception $e) {
        error_log("Get notification error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to fetch notification'], 500);
    }
}

function handleMarkAsRead() {
    global $id;
    
    try {
        $userId = $_SESSION['user_id'];
        
        $notification = fetchOne("SELECT id FROM notifications WHERE id = ? AND user_id = ?", [$id, $userId]);
        
        if (!$notification) {
            jsonResponse(['success' => false, 'message' => 'Notification not found'], 404);
        }
        
        executeQuery("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ?", [$id]);
        
        jsonResponse([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
        
    } catch (Exception $e) {
        error_log("Mark notification as read error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to mark notification as read'], 500);
    }
}

function handleMarkAllAsRead() {
    try {
        $userId = $_SESSION['user_id'];
        $familyId = $_SESSION['family_id'];
        
        $whereConditions = ['user_id = ?', 'is_read = 0'];
        $params = [$userId];
        
        if ($familyId) {
            $whereConditions[] = 'family_id = ?';
            $params[] = $familyId;
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        executeQuery("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE $whereClause", $params);
        
        jsonResponse([
            'success' => true,
            'message' => 'All notifications marked as read'
        ]);
        
    } catch (Exception $e) {
        error_log("Mark all notifications as read error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to mark all notifications as read'], 500);
    }
}

function handleCreateNotification() {
    global $input;
    
    Auth::requireRole(['admin', 'manager']);
    
    $required = ['user_id', 'notification_type', 'title', 'message'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            jsonResponse(['success' => false, 'message' => "Field '$field' is required"], 400);
        }
    }
    
    try {
        $familyId = $_SESSION['family_id'];
        $senderId = $_SESSION['user_id'];
        
        // Verify target user is in the same family
        $targetUser = fetchOne("
            SELECT u.id, u.email, u.first_name 
            FROM users u 
            JOIN family_members fm ON u.id = fm.user_id 
            WHERE u.id = ? AND fm.family_id = ?
        ", [$input['user_id'], $familyId]);
        
        if (!$targetUser) {
            jsonResponse(['success' => false, 'message' => 'Target user not found in family'], 404);
        }
        
        $notificationId = createNotification(
            $input['user_id'],
            $familyId,
            $input['notification_type'],
            $input['title'],
            $input['message'],
            $input['related_id'] ?? null
        );
        
        if ($notificationId) {
            // Log activity
            Auth::logActivity($senderId, $familyId, 'send_notification', 'notification', $notificationId, 
                             "Sent notification to {$targetUser['first_name']}");
            
            jsonResponse([
                'success' => true,
                'message' => 'Notification sent successfully',
                'notification_id' => $notificationId
            ], 201);
        } else {
            jsonResponse(['success' => false, 'message' => 'Failed to create notification'], 500);
        }
        
    } catch (Exception $e) {
        error_log("Create notification error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to create notification'], 500);
    }
}

function handleDeleteNotification() {
    global $id;
    
    try {
        $userId = $_SESSION['user_id'];
        
        $notification = fetchOne("SELECT id FROM notifications WHERE id = ? AND user_id = ?", [$id, $userId]);
        
        if (!$notification) {
            jsonResponse(['success' => false, 'message' => 'Notification not found'], 404);
        }
        
        executeQuery("DELETE FROM notifications WHERE id = ?", [$id]);
        
        jsonResponse([
            'success' => true,
            'message' => 'Notification deleted successfully'
        ]);
        
    } catch (Exception $e) {
        error_log("Delete notification error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to delete notification'], 500);
    }
}
?>
       