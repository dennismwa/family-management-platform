<?php
/**
 * Media API Endpoints
 */

Auth::requireFamilyAccess();

switch ($method) {
    case 'GET':
        if ($action === 'albums') {
            handleGetAlbums();
        } elseif ($id) {
            handleGetMedia();
        } else {
            handleGetAllMedia();
        }
        break;
        
    case 'POST':
        if ($action === 'upload') {
            handleUploadMedia();
        } elseif ($action === 'albums') {
            handleCreateAlbum();
        } elseif ($action === 'like') {
            handleLikeMedia();
        } elseif ($action === 'view') {
            handleIncrementView();
        } else {
            jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
        }
        break;
        
    case 'PUT':
    case 'PATCH':
        handleUpdateMedia();
        break;
        
    case 'DELETE':
        handleDeleteMedia();
        break;
        
    default:
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

function handleGetAllMedia() {
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        $type = $_GET['type'] ?? 'all';
        $albumId = $_GET['album_id'] ?? null;
        $limit = min((int)($_GET['limit'] ?? 50), 100);
        $offset = (int)($_GET['offset'] ?? 0);
        
        $whereConditions = ['fm.family_id = ?', 'fm.is_public = 1'];
        $params = [$familyId];
        
        // Type filtering
        if ($type !== 'all') {
            $whereConditions[] = 'fm.file_type = ?';
            $params[] = $type;
        }
        
        // Album filtering
        if ($albumId) {
            $whereConditions[] = 'fm.album_id = ?';
            $params[] = $albumId;
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        $query = "
            SELECT fm.*, 
                   u.first_name, u.last_name,
                   CONCAT(u.first_name, ' ', u.last_name) as uploader_name,
                   ma.album_name,
                   CASE WHEN ml.user_id IS NOT NULL THEN 1 ELSE 0 END as user_liked
            FROM family_media fm
            JOIN users u ON fm.uploaded_by = u.id
            LEFT JOIN media_albums ma ON fm.album_id = ma.id
            LEFT JOIN media_likes ml ON fm.id = ml.media_id AND ml.user_id = ?
            WHERE $whereClause
            ORDER BY fm.upload_date DESC
            LIMIT ? OFFSET ?
        ";
        
        $params = array_merge([$userId], $params, [$limit, $offset]);
        $media = fetchAll($query, $params);
        
        jsonResponse([
            'success' => true,
            'media' => $media,
            'pagination' => [
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => count($media) === $limit
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Get media error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to fetch media'], 500);
    }
}

function handleGetMedia() {
    global $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        $query = "
            SELECT fm.*, 
                   u.first_name, u.last_name,
                   CONCAT(u.first_name, ' ', u.last_name) as uploader_name,
                   ma.album_name,
                   CASE WHEN ml.user_id IS NOT NULL THEN 1 ELSE 0 END as user_liked
            FROM family_media fm
            JOIN users u ON fm.uploaded_by = u.id
            LEFT JOIN media_albums ma ON fm.album_id = ma.id
            LEFT JOIN media_likes ml ON fm.id = ml.media_id AND ml.user_id = ?
            WHERE fm.id = ? AND fm.family_id = ?
        ";
        
        $media = fetchOne($query, [$userId, $id, $familyId]);
        
        if (!$media) {
            jsonResponse(['success' => false, 'message' => 'Media not found'], 404);
        }
        
        jsonResponse([
            'success' => true,
            'media' => $media
        ]);
        
    } catch (Exception $e) {
        error_log("Get media error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to fetch media'], 500);
    }
}

function handleGetAlbums() {
    try {
        $familyId = $_SESSION['family_id'];
        
        $query = "
            SELECT ma.*, 
                   u.first_name, u.last_name,
                   CONCAT(u.first_name, ' ', u.last_name) as creator_name,
                   COUNT(fm.id) as media_count
            FROM media_albums ma
            JOIN users u ON ma.created_by = u.id
            LEFT JOIN family_media fm ON ma.id = fm.album_id
            WHERE ma.family_id = ? AND ma.is_public = 1
            GROUP BY ma.id
            ORDER BY ma.created_at DESC
        ";
        
        $albums = fetchAll($query, [$familyId]);
        
        jsonResponse([
            'success' => true,
            'albums' => $albums
        ]);
        
    } catch (Exception $e) {
        error_log("Get albums error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to fetch albums'], 500);
    }
}

function handleUploadMedia() {
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        if (empty($_FILES['files'])) {
            jsonResponse(['success' => false, 'message' => 'No files uploaded'], 400);
        }
        
        $uploadedFiles = [];
        $errors = [];
        
        // Handle multiple files
        $files = $_FILES['files'];
        $fileCount = is_array($files['name']) ? count($files['name']) : 1;
        
        for ($i = 0; $i < $fileCount; $i++) {
            $file = [
                'name' => is_array($files['name']) ? $files['name'][$i] : $files['name'],
                'type' => is_array($files['type']) ? $files['type'][$i] : $files['type'],
                'tmp_name' => is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'],
                'error' => is_array($files['error']) ? $files['error'][$i] : $files['error'],
                'size' => is_array($files['size']) ? $files['size'][$i] : $files['size']
            ];
            
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = "File {$file['name']}: Upload error {$file['error']}";
                continue;
            }
            
            // Determine file type
            $fileType = 'document';
            if (strpos($file['type'], 'image/') === 0) {
                $fileType = 'image';
            } elseif (strpos($file['type'], 'video/') === 0) {
                $fileType = 'video';
            }
            
            // Set allowed types based on file type
            $allowedTypes = [];
            if ($fileType === 'image') {
                $allowedTypes = ALLOWED_IMAGE_TYPES;
            } elseif ($fileType === 'video') {
                $allowedTypes = ALLOWED_VIDEO_TYPES;
            } else {
                $allowedTypes = ALLOWED_DOCUMENT_TYPES;
            }
            
            $upload = uploadFile($file, 'media', $allowedTypes);
            
            if (!$upload['success']) {
                $errors[] = "File {$file['name']}: {$upload['message']}";
                continue;
            }
            
            // Create thumbnail for images
            $thumbnail = null;
            if ($fileType === 'image') {
                $thumbnailPath = UPLOAD_PATH . 'media/thumbs/';
                if (!is_dir($thumbnailPath)) {
                    mkdir($thumbnailPath, 0755, true);
                }
                
                $thumbnailFile = 'thumb_' . $upload['filename'];
                if (resizeImage(
                    UPLOAD_PATH . $upload['path'],
                    $thumbnailPath . $thumbnailFile,
                    300, 300, 80
                )) {
                    $thumbnail = $thumbnailFile;
                }
            }
            
            // Insert into database
            $query = "
                INSERT INTO family_media (
                    family_id, title, description, file_name, file_path,
                    file_type, file_size, mime_type, album_id, uploaded_by,
                    is_public, is_featured, upload_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ";
            
            $params = [
                $familyId,
                $_POST['title'] ?? null,
                $_POST['description'] ?? null,
                $upload['filename'],
                $upload['path'],
                $fileType,
                $file['size'],
                $file['type'],
                !empty($_POST['album_id']) ? $_POST['album_id'] : null,
                $userId,
                isset($_POST['is_public']) ? 1 : 0,
                isset($_POST['is_featured']) ? 1 : 0
            ];
            
            executeQuery($query, $params);
            $mediaId = getLastInsertId();
            
            $uploadedFiles[] = [
                'id' => $mediaId,
                'filename' => $upload['filename'],
                'type' => $fileType
            ];
            
            // Log activity
            Auth::logActivity($userId, $familyId, 'upload', 'media', $mediaId, 
                             "Uploaded {$fileType}: {$file['name']}");
        }
        
        if (empty($uploadedFiles) && !empty($errors)) {
            jsonResponse(['success' => false, 'message' => implode(', ', $errors)], 400);
        }
        
        // Notify family members
        $members = fetchAll("SELECT user_id FROM family_members WHERE family_id = ? AND user_id != ?", 
                          [$familyId, $userId]);
        
        foreach ($members as $member) {
            createNotification(
                $member['user_id'],
                $familyId,
                'media',
                'New Media Uploaded',
                "New photos/videos have been added to the family gallery",
                null
            );
        }
        
        $response = [
            'success' => true,
            'message' => count($uploadedFiles) . ' file(s) uploaded successfully',
            'uploaded_files' => $uploadedFiles
        ];
        
        if (!empty($errors)) {
            $response['warnings'] = $errors;
        }
        
        jsonResponse($response, 201);
        
    } catch (Exception $e) {
        error_log("Upload media error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to upload media'], 500);
    }
}

function handleCreateAlbum() {
    global $input;
    
    if (empty($input['album_name'])) {
        jsonResponse(['success' => false, 'message' => 'Album name is required'], 400);
    }
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        $query = "
            INSERT INTO media_albums (
                family_id, album_name, description, created_by, is_public, created_at
            ) VALUES (?, ?, ?, ?, ?, NOW())
        ";
        
        $params = [
            $familyId,
            $input['album_name'],
            $input['description'] ?? null,
            $userId,
            isset($input['is_public']) ? 1 : 0
        ];
        
        executeQuery($query, $params);
        $albumId = getLastInsertId();
        
        // Handle cover image upload
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['cover_image'], 'albums', ALLOWED_IMAGE_TYPES);
            if ($upload['success']) {
                executeQuery("UPDATE media_albums SET cover_image = ? WHERE id = ?", 
                           [$upload['filename'], $albumId]);
            }
        }
        
        // Log activity
        Auth::logActivity($userId, $familyId, 'create', 'album', $albumId, 
                         'Created album: ' . $input['album_name']);
        
        jsonResponse([
            'success' => true,
            'message' => 'Album created successfully',
            'album_id' => $albumId
        ], 201);
        
    } catch (Exception $e) {
        error_log("Create album error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to create album'], 500);
    }
}

function handleLikeMedia() {
    global $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        // Verify media exists and belongs to family
        $media = fetchOne("SELECT * FROM family_media WHERE id = ? AND family_id = ?", [$id, $familyId]);
        
        if (!$media) {
            jsonResponse(['success' => false, 'message' => 'Media not found'], 404);
        }
        
        // Check if user already liked this media
        $existingLike = fetchOne("SELECT id FROM media_likes WHERE media_id = ? AND user_id = ?", [$id, $userId]);
        
        if ($existingLike) {
            // Unlike
            executeQuery("DELETE FROM media_likes WHERE id = ?", [$existingLike['id']]);
            executeQuery("UPDATE family_media SET likes_count = likes_count - 1 WHERE id = ?", [$id]);
            $liked = false;
        } else {
            // Like
            executeQuery("INSERT INTO media_likes (media_id, user_id, liked_at) VALUES (?, ?, NOW())", [$id, $userId]);
            executeQuery("UPDATE family_media SET likes_count = likes_count + 1 WHERE id = ?", [$id]);
            $liked = true;
        }
        
        // Get updated like count
        $likesCount = fetchOne("SELECT likes_count FROM family_media WHERE id = ?", [$id])['likes_count'];
        
        jsonResponse([
            'success' => true,
            'liked' => $liked,
            'likes_count' => $likesCount
        ]);
        
    } catch (Exception $e) {
        error_log("Like media error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to like media'], 500);
    }
}

function handleIncrementView() {
    global $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        
        // Verify media exists and belongs to family
        $media = fetchOne("SELECT * FROM family_media WHERE id = ? AND family_id = ?", [$id, $familyId]);
        
        if (!$media) {
            jsonResponse(['success' => false, 'message' => 'Media not found'], 404);
        }
        
        // Increment view count
        executeQuery("UPDATE family_media SET views_count = views_count + 1 WHERE id = ?", [$id]);
        
        jsonResponse(['success' => true]);
        
    } catch (Exception $e) {
        error_log("Increment view error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to increment view'], 500);
    }
}

function handleUpdateMedia() {
    global $input, $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        // Check if user can edit this media
        $media = fetchOne("
            SELECT * FROM family_media 
            WHERE id = ? AND family_id = ? AND (uploaded_by = ? OR ? IN (
                SELECT user_id FROM family_members 
                WHERE family_id = ? AND role IN ('admin', 'manager')
            ))
        ", [$id, $familyId, $userId, $userId, $familyId]);
        
        if (!$media) {
            jsonResponse(['success' => false, 'message' => 'Media not found or access denied'], 404);
        }
        
        // Build update query
        $updates = [];
        $params = [];
        
        $allowedFields = ['title', 'description', 'album_id', 'is_public', 'is_featured'];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                if (in_array($field, ['is_public', 'is_featured'])) {
                    $updates[] = "$field = ?";
                    $params[] = $input[$field] ? 1 : 0;
                } else {
                    $updates[] = "$field = ?";
                    $params[] = $input[$field];
                }
            }
        }
        
        if (empty($updates)) {
            jsonResponse(['success' => false, 'message' => 'No valid fields to update'], 400);
        }
        
        $params[] = $id;
        $query = "UPDATE family_media SET " . implode(', ', $updates) . " WHERE id = ?";
        executeQuery($query, $params);
        
        // Log activity
        Auth::logActivity($userId, $familyId, 'update', 'media', $id, 'Updated media');
        
        jsonResponse([
            'success' => true,
            'message' => 'Media updated successfully'
        ]);
        
    } catch (Exception $e) {
        error_log("Update media error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to update media'], 500);
    }
}

function handleDeleteMedia() {
    global $id;
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        // Check if user can delete this media
        $media = fetchOne("
            SELECT * FROM family_media 
            WHERE id = ? AND family_id = ? AND (uploaded_by = ? OR ? IN (
                SELECT user_id FROM family_members 
                WHERE family_id = ? AND role = 'admin'
            ))
        ", [$id, $familyId, $userId, $userId, $familyId]);
        
        if (!$media) {
            jsonResponse(['success' => false, 'message' => 'Media not found or access denied'], 404);
        }
        
        // Delete physical files
        $filePath = UPLOAD_PATH . $media['file_path'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        // Delete thumbnail if exists
        $thumbnailPath = UPLOAD_PATH . 'media/thumbs/thumb_' . $media['file_name'];
        if (file_exists($thumbnailPath)) {
            unlink($thumbnailPath);
        }
        
        // Delete from database
        executeQuery("DELETE FROM family_media WHERE id = ?", [$id]);
        
        // Log activity
        Auth::logActivity($userId, $familyId, 'delete', 'media', $id, 'Deleted media: ' . $media['title']);
        
        jsonResponse([
            'success' => true,
            'message' => 'Media deleted successfully'
        ]);
        
    } catch (Exception $e) {
        error_log("Delete media error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to delete media'], 500);
    }
}
?>