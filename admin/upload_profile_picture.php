<?php


// Disable error display
ini_set('display_errors', '0');
error_reporting(0);

// Start output buffering
ob_start();

// Function to send clean JSON response
function send_json_response($success, $message, $data = []) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, must-revalidate');
    
    $response = array_merge([
        'success' => $success,
        'message' => $message
    ], $data);
    
    echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

try {
 
    require_once __DIR__ . '/../config/config.php';
    
 
    ini_set('display_errors', '0');
    error_reporting(0);
    

    require_admin();
    
 
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
   
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        throw new Exception('Invalid security token');
    }
    
  
    if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] === UPLOAD_ERR_NO_FILE) {
        throw new Exception('No file selected');
    }
    
    $file = $_FILES['profile_picture'];
    
  
    $current_admin_id = get_user_id();
    if (!$current_admin_id) {
        throw new Exception('User not authenticated');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds server limit',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds form limit',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'Upload stopped by extension'
        ];
        $error_message = $error_messages[$file['error']] ?? 'Upload error (Code: ' . $file['error'] . ')';
        throw new Exception($error_message);
    }
    

    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    
   
    if (!function_exists('finfo_open')) {
        throw new Exception('finfo extension is not available. Please enable it in php.ini');
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        throw new Exception('Failed to open finfo');
    }
    
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        throw new Exception('Invalid file type. Only JPG, PNG, GIF, and WebP are allowed');
    }
    

    $max_size = 5 * 1024 * 1024;
    if ($file['size'] > $max_size) {
        throw new Exception('File too large. Maximum size is 5MB');
    }
    

    $upload_dir = __DIR__ . '/../uploads/profile_pictures/';
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            throw new Exception('Failed to create upload directory: ' . $upload_dir);
        }
    }
    
    if (!is_writable($upload_dir)) {
        throw new Exception('Upload directory is not writable: ' . $upload_dir);
    }
  
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    if (empty($extension)) {
        $ext_map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp'
        ];
        $extension = $ext_map[$mime_type] ?? 'jpg';
    }
    
    $filename = 'admin_' . $current_admin_id . '_' . time() . '.' . strtolower($extension);
    $file_path = $upload_dir . $filename;
    
 
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        throw new Exception('Failed to save uploaded file to: ' . $file_path);
    }
    
  
    

    $old_picture = null;
    try {
        if (!isset($pdo)) {
            throw new Exception('Database connection not available');
        }
        
        $stmt = $pdo->prepare("SELECT profile_picture FROM admins WHERE id = ?");
        if (!$stmt) {
            throw new Exception('Failed to prepare SELECT statement');
        }
        
        $stmt->execute([$current_admin_id]);
        $old_picture = $stmt->fetchColumn();
    } catch (Exception $e) {
        error_log("Error fetching old profile: " . $e->getMessage());
    }
    
 
    $relative_path = '/uploads/profile_pictures/' . $filename;
    
    try {
        if (!isset($pdo)) {
            throw new Exception('Database connection not available');
        }
        
        $stmt = $pdo->prepare("UPDATE admins SET profile_picture = ? WHERE id = ?");
        if (!$stmt) {
            throw new Exception('Failed to prepare UPDATE statement');
        }
        
        if (!$stmt->execute([$relative_path, $current_admin_id])) {
       
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            throw new Exception('Failed to update database');
        }
      
        if ($old_picture) {
            $old_path = __DIR__ . '/..' . $old_picture;
            if (file_exists($old_path) && is_file($old_path)) {
                unlink($old_path);
            }
        }
        
        
        if (!isset($_SESSION)) {
            session_start();
        }
        $_SESSION['photo'] = $relative_path;
     
        if (function_exists('log_activity')) {
            log_activity('profile_picture_update', 'Profile picture updated');
        }
        
      
        send_json_response(true, 'Profile picture uploaded successfully', [
            'picture_url' => $relative_path,
            'full_url' => '/BENCH_OJT_JOURNEY' . $relative_path
        ]);
        
    } catch (PDOException $e) {
     
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        error_log("Database error: " . $e->getMessage());
        throw new Exception('Database error: ' . $e->getMessage());
    }
    
} catch (Exception $e) {
    error_log("Profile upload error: " . $e->getMessage());
    send_json_response(false, $e->getMessage());
}