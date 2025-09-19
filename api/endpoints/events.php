<?php
/**
 * Events API Endpoints
 */

Auth::requireFamilyAccess();

switch ($method) {
    case 'GET':
        if ($id) {
            handleGetEvent();
        } else {
            handleGetEvents();
        }
        break;
        
    case 'POST':
        if ($action === 'rsvp') {
            handleRSVP();
        } else {
            handleCreateEvent();
        }
        break;
        
    case 'PUT':
    case 'PATCH':
        handleUpdateEvent();
        break;
        
    case 'DELETE':
        handleDeleteEvent();
        break;
        
    default:
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

function handleGetEvents() {
    try {
        $familyId = $_SESSION['family_id'];
        $status = $_GET['status'] ?? 'all';
        $type = $_GET['type'] ?? 'all';
        $limit = min((int)($_GET['limit'] ?? 50), 100);
        $offset = (int)($_GET['offset'] ?? 0);
        
        $whereConditions = ['e.family_id = ?'];
        $params = [$familyId];
        
        // Status filtering
        if ($status !== 'all') {
            switch ($status) {
                case 'upcoming':
                    $whereConditions[] = 'e.event_date > NOW()';
                    break;
                case 'ongoing':
                    $whereConditions[] = 'e.event_date <= NOW() AND (e.end_date IS NULL OR e.end_date >= NOW())';
                    break;
                case 'completed':
                    $whereConditions[] = 'e.event_date < NOW() AND (e.end_date IS NULL OR e.end_date < NOW())';
                    break;
            }
        }
        
        // Type filtering
        if ($type !== 'all') {
            $whereConditions[] = 'e.event_type = ?';
            $params[] = $type;
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        $query = "
            SELECT e.*, 
                   u.first_name as organizer_first_name, 
                   u.last_name as organizer_last_name,
                   COUNT(ea.id) as attendees_count,
                   COUNT(CASE WHEN ea.rsvp_status = 'attending' THEN 1 END) as confirmed_attendees
            FROM family_events e
            JOIN users u ON e.organizer_id = u.id
            LEFT JOIN event_attendees ea ON e.id = ea.event_id
            WHERE $whereClause AND e.status != 'cancelled'
            GROUP BY e.id
            ORDER BY e.event_date ASC
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $limit;
        $params[] = $offset;
        
        $events = fetchAll($query, $params);
        
        // Get RSVP status for current user
        $userId = $_SESSION['user_id'];
        foreach ($events as &$event) {
            $rsvp = fetchOne("
                SELECT rsvp_status FROM event_attendees 
                WHERE event_id = ? AND user_id = ?
            ", [$event['id'], $userId]);
            
            $event['user_rsvp_status'] = $rsvp ? $rsvp['rsvp_status'] : null;
        }
        
        jsonResponse([
            'success' => true,
            'events' => $events,
            'pagination' => [
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => count($events) === $limit
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Get events error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to fetch events'], 500);
    }
}

function handleGetEvent() {
    global $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        $query = "
            SELECT e.*, 
                   u.first_name as organizer_first_name, 
                   u.last_name as organizer_last_name,
                   COUNT(ea.id) as attendees_count
            FROM family_events e
            JOIN users u ON e.organizer_id = u.id
            LEFT JOIN event_attendees ea ON e.id = ea.event_id
            WHERE e.id = ? AND e.family_id = ?
            GROUP BY e.id
        ";
        
        $event = fetchOne($query, [$id, $familyId]);
        
        if (!$event) {
            jsonResponse(['success' => false, 'message' => 'Event not found'], 404);
        }
        
        // Get attendees list
        $attendees = fetchAll("
            SELECT ea.*, u.first_name, u.last_name, u.profile_image
            FROM event_attendees ea
            JOIN users u ON ea.user_id = u.id
            WHERE ea.event_id = ?
            ORDER BY ea.rsvp_date DESC
        ", [$id]);
        
        // Get user's RSVP status
        $userRsvp = fetchOne("
            SELECT * FROM event_attendees 
            WHERE event_id = ? AND user_id = ?
        ", [$id, $userId]);
        
        $event['attendees'] = $attendees;
        $event['user_rsvp'] = $userRsvp;
        
        jsonResponse([
            'success' => true,
            'event' => $event
        ]);
        
    } catch (Exception $e) {
        error_log("Get event error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to fetch event'], 500);
    }
}

function handleCreateEvent() {
    global $input;
    
    // Validate required fields
    $errors = validateEventData($input);
    if (!empty($errors)) {
        jsonResponse(['success' => false, 'message' => implode(', ', $errors)], 400);
    }
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        $query = "
            INSERT INTO family_events (
                family_id, event_name, description, event_type, event_date, 
                end_date, location, address, organizer_id, max_attendees, 
                budget, status, is_public, requires_rsvp, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'planning', ?, ?, NOW())
        ";
        
        $params = [
            $familyId,
            $input['event_name'],
            $input['description'] ?? null,
            $input['event_type'],
            $input['event_date'],
            $input['end_date'] ?? null,
            $input['location'] ?? null,
            $input['address'] ?? null,
            $userId,
            $input['max_attendees'] ?? null,
            $input['budget'] ?? 0,
            isset($input['is_public']) ? 1 : 0,
            isset($input['requires_rsvp']) ? 1 : 0
        ];
        
        executeQuery($query, $params);
        $eventId = getLastInsertId();
        
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['image'], 'events', ALLOWED_IMAGE_TYPES);
            if ($upload['success']) {
                executeQuery("UPDATE family_events SET image = ? WHERE id = ?", 
                           [$upload['filename'], $eventId]);
            }
        }
        
        // Auto-RSVP the organizer as attending
        executeQuery("
            INSERT INTO event_attendees (event_id, user_id, rsvp_status, rsvp_date) 
            VALUES (?, ?, 'attending', NOW())
        ", [$eventId, $userId]);
        
        // Update attendees count
        executeQuery("
            UPDATE family_events SET current_attendees = current_attendees + 1 
            WHERE id = ?
        ", [$eventId]);
        
        // Log activity
        Auth::logActivity($userId, $familyId, 'create', 'event', $eventId, 
                         'Created event: ' . $input['event_name']);
        
        // Send notifications to family members
        $members = fetchAll("SELECT user_id FROM family_members WHERE family_id = ? AND user_id != ?", 
                          [$familyId, $userId]);
        
        foreach ($members as $member) {
            createNotification(
                $member['user_id'],
                $familyId,
                'event',
                'New Event Created',
                "A new event '{$input['event_name']}' has been planned",
                $eventId
            );
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'Event created successfully',
            'event_id' => $eventId
        ], 201);
        
    } catch (Exception $e) {
        error_log("Create event error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to create event'], 500);
    }
}

function handleRSVP() {
    global $input, $id;
    
    if (empty($input['rsvp_status'])) {
        jsonResponse(['success' => false, 'message' => 'RSVP status is required'], 400);
    }
    
    $validStatuses = ['attending', 'not_attending', 'maybe', 'pending'];
    if (!in_array($input['rsvp_status'], $validStatuses)) {
        jsonResponse(['success' => false, 'message' => 'Invalid RSVP status'], 400);
    }
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        // Verify event exists and is in the same family
        $event = fetchOne("
            SELECT * FROM family_events 
            WHERE id = ? AND family_id = ? AND status != 'cancelled'
        ", [$id, $familyId]);
        
        if (!$event) {
            jsonResponse(['success' => false, 'message' => 'Event not found or cancelled'], 404);
        }
        
        // Check if event is full (if max_attendees is set)
        if ($input['rsvp_status'] === 'attending' && $event['max_attendees']) {
            $currentAttendees = fetchOne("
                SELECT COUNT(*) as count FROM event_attendees 
                WHERE event_id = ? AND rsvp_status = 'attending'
            ", [$id])['count'];
            
            if ($currentAttendees >= $event['max_attendees']) {
                jsonResponse(['success' => false, 'message' => 'Event is full'], 400);
            }
        }
        
        // Check if user already has an RSVP
        $existingRsvp = fetchOne("
            SELECT id FROM event_attendees 
            WHERE event_id = ? AND user_id = ?
        ", [$id, $userId]);
        
        if ($existingRsvp) {
            // Update existing RSVP
            $query = "
                UPDATE event_attendees 
                SET rsvp_status = ?, guests_count = ?, dietary_requirements = ?, 
                    notes = ?, rsvp_date = NOW()
                WHERE id = ?
            ";
            
            $params = [
                $input['rsvp_status'],
                $input['guests_count'] ?? 0,
                $input['dietary_requirements'] ?? null,
                $input['notes'] ?? null,
                $existingRsvp['id']
            ];
            
            executeQuery($query, $params);
        } else {
            // Create new RSVP
            $query = "
                INSERT INTO event_attendees (
                    event_id, user_id, rsvp_status, guests_count, 
                    dietary_requirements, notes, rsvp_date
                ) VALUES (?, ?, ?, ?, ?, ?, NOW())
            ";
            
            $params = [
                $id,
                $userId,
                $input['rsvp_status'],
                $input['guests_count'] ?? 0,
                $input['dietary_requirements'] ?? null,
                $input['notes'] ?? null
            ];
            
            executeQuery($query, $params);
        }
        
        // Update event attendees count
        $attendingCount = fetchOne("
            SELECT COUNT(*) as count FROM event_attendees 
            WHERE event_id = ? AND rsvp_status = 'attending'
        ", [$id])['count'];
        
        executeQuery("UPDATE family_events SET current_attendees = ? WHERE id = ?", 
                    [$attendingCount, $id]);
        
        // Log activity
        Auth::logActivity($userId, $familyId, 'rsvp', 'event', $id, 
                         "RSVP'd {$input['rsvp_status']} to {$event['event_name']}");
        
        // Notify event organizer (if not the same user)
        if ($event['organizer_id'] != $userId) {
            createNotification(
                $event['organizer_id'],
                $familyId,
                'event',
                'New RSVP Received',
                "Someone RSVP'd {$input['rsvp_status']} to '{$event['event_name']}'",
                $id
            );
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'RSVP submitted successfully',
            'rsvp_status' => $input['rsvp_status']
        ]);
        
    } catch (Exception $e) {
        error_log("RSVP error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to submit RSVP'], 500);
    }
}

function handleUpdateEvent() {
    global $input, $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        // Check if user can edit this event
        $event = fetchOne("
            SELECT * FROM family_events 
            WHERE id = ? AND family_id = ? AND (organizer_id = ? OR ? IN (
                SELECT user_id FROM family_members 
                WHERE family_id = ? AND role IN ('admin', 'manager')
            ))
        ", [$id, $familyId, $userId, $userId, $familyId]);
        
        if (!$event) {
            jsonResponse(['success' => false, 'message' => 'Event not found or access denied'], 404);
        }
        
        // Build update query dynamically
        $updates = [];
        $params = [];
        
        $allowedFields = [
            'event_name', 'description', 'event_type', 'event_date', 'end_date',
            'location', 'address', 'max_attendees', 'budget', 'status', 'is_public', 'requires_rsvp'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                if (in_array($field, ['is_public', 'requires_rsvp'])) {
                    $updates[] = "$field = ?";
                    $params[] = isset($input[$field]) && $input[$field] ? 1 : 0;
                } else {
                    $updates[] = "$field = ?";
                    $params[] = $input[$field];
                }
            }
        }
        
        if (empty($updates)) {
            jsonResponse(['success' => false, 'message' => 'No valid fields to update'], 400);
        }
        
        $updates[] = 'updated_at = NOW()';
        $params[] = $id;
        
        $query = "UPDATE family_events SET " . implode(', ', $updates) . " WHERE id = ?";
        executeQuery($query, $params);
        
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['image'], 'events', ALLOWED_IMAGE_TYPES);
            if ($upload['success']) {
                // Delete old image if exists
                if ($event['image']) {
                    deleteFile('events/' . $event['image']);
                }
                executeQuery("UPDATE family_events SET image = ? WHERE id = ?", 
                           [$upload['filename'], $id]);
            }
        }
        
        // Log activity
        Auth::logActivity($userId, $familyId, 'update', 'event', $id, 
                         'Updated event: ' . ($input['event_name'] ?? $event['event_name']));
        
        // Notify attendees of major changes
        if (isset($input['event_date']) || isset($input['location']) || isset($input['event_name'])) {
            $attendees = fetchAll("
                SELECT DISTINCT user_id FROM event_attendees 
                WHERE event_id = ? AND user_id != ?
            ", [$id, $userId]);
            
            foreach ($attendees as $attendee) {
                createNotification(
                    $attendee['user_id'],
                    $familyId,
                    'event',
                    'Event Updated',
                    "The event '{$event['event_name']}' has been updated",
                    $id
                );
            }
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'Event updated successfully'
        ]);
        
    } catch (Exception $e) {
        error_log("Update event error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to update event'], 500);
    }
}

function handleDeleteEvent() {
    global $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        // Check if user can delete this event
        $event = fetchOne("
            SELECT * FROM family_events 
            WHERE id = ? AND family_id = ? AND (organizer_id = ? OR ? IN (
                SELECT user_id FROM family_members 
                WHERE family_id = ? AND role = 'admin'
            ))
        ", [$id, $familyId, $userId, $userId, $familyId]);
        
        if (!$event) {
            jsonResponse(['success' => false, 'message' => 'Event not found or access denied'], 404);
        }
        
        // Check if event has attendees
        $hasAttendees = fetchOne("
            SELECT COUNT(*) as count FROM event_attendees 
            WHERE event_id = ? AND rsvp_status = 'attending'
        ", [$id])['count'];
        
        if ($hasAttendees > 0) {
            // Soft delete - mark as cancelled instead of hard delete
            executeQuery("UPDATE family_events SET status = 'cancelled' WHERE id = ?", [$id]);
            
            // Notify all attendees
            $attendees = fetchAll("
                SELECT DISTINCT user_id FROM event_attendees 
                WHERE event_id = ? AND user_id != ?
            ", [$id, $userId]);
            
            foreach ($attendees as $attendee) {
                createNotification(
                    $attendee['user_id'],
                    $familyId,
                    'event',
                    'Event Cancelled',
                    "The event '{$event['event_name']}' has been cancelled",
                    $id
                );
            }
            
            $message = 'Event cancelled successfully';
        } else {
            // Hard delete if no attendees
            executeQuery("DELETE FROM family_events WHERE id = ?", [$id]);
            
            // Delete associated image
            if ($event['image']) {
                deleteFile('events/' . $event['image']);
            }
            
            $message = 'Event deleted successfully';
        }
        
        // Log activity
        Auth::logActivity($userId, $familyId, 'delete', 'event', $id, 
                         'Deleted event: ' . $event['event_name']);
        
        jsonResponse([
            'success' => true,
            'message' => $message
        ]);
        
    } catch (Exception $e) {
        error_log("Delete event error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to delete event'], 500);
    }
}
?>