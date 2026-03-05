<?php
// admin/bulk_delete_users.php
require_once '../includes/session.php';
requireAdmin();

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: all_users.php');
    exit;
}


// Get users data from POST
$users_data_json = isset($_POST['users_data']) ? $_POST['users_data'] : '';
$users_data = json_decode($users_data_json, true);


if (empty($users_data) || !is_array($users_data)) {
    $_SESSION['error'] = 'No users selected for deletion';
    header('Location: all_users.php');
    exit;
}


// Database connection
require_once '../config/database.php';
$conn = getDBConnection();

$deleted_count = 0;
$failed_count = 0;
$errors = [];
$deleted_names = [];


try {
    foreach ($users_data as $user_data) {
        $user_id = isset($user_data['id']) ? intval($user_data['id']) : 0;
        $user_role = isset($user_data['role']) ? $user_data['role'] : '';
        
        if ($user_id <= 0 || empty($user_role)) {
            $failed_count++;
            continue;
        }
        
        // Start transaction for each user
        $conn->begin_transaction();

        try {
            if ($user_role === 'admin') {
                // Prevent deleting yourself
                if ($user_id == $_SESSION['admin_id']) {
                    $errors[] = "Cannot delete your own account";
                    $failed_count++;
                    $conn->rollback();
                    continue;
                }
                
                // Get admin info
                $stmt = $conn->prepare("SELECT name, email, is_super_admin FROM admins WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $admin = $result->fetch_assoc();
                
                if (!$admin) {
                    $errors[] = "Admin with ID $user_id not found";
                    $failed_count++;
                    $conn->rollback();
                    continue;
                }
                
                // Check if this is the last super admin
                if ($admin['is_super_admin'] == 1) {
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM admins WHERE is_super_admin = 1");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $count = $result->fetch_assoc()['count'];
                    
                    if ($count <= 1) {
                        $errors[] = "Cannot delete the last super admin: {$admin['name']}";
                        $failed_count++;
                        $conn->rollback();
                        continue;
                    }
                }
                
                // Delete admin's activity logs
                $stmt = $conn->prepare("DELETE FROM admin_activity_log WHERE admin_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                
                // Delete tasks assigned by this admin
                $stmt = $conn->prepare("DELETE FROM tasks WHERE assigned_by = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                
                // Delete admin's notifications
                $stmt = $conn->prepare("DELETE FROM notifications WHERE admin_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                
                // Delete the admin
                $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                
                $deleted_names[] = $admin['name'] . ' (Admin)';
                
            } else {
                // Handle student deletion
                // Get user info
                $stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                
                if (!$user) {
                    $errors[] = "Student with ID $user_id not found";
                    $failed_count++;
                    $conn->rollback();
                    continue;
                }
                
                // Delete related records
                // Delete user's diary entries
                $stmt = $conn->prepare("DELETE FROM diary_entries WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                
                // Delete user's OJT entries
                $stmt = $conn->prepare("DELETE FROM ojt_entries WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                
                // Delete user's tasks (tasks table uses assignee_id, not user_id)
                $stmt = $conn->prepare("DELETE FROM tasks WHERE assignee_id = ? AND assignee_type = 'student'");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                
                // Delete user's attendance records
                $stmt = $conn->prepare("DELETE FROM attendance WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                
                // Delete user's notifications
                $stmt = $conn->prepare("DELETE FROM notifications WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                
                // Delete the user
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                
                $deleted_names[] = $user['name'] . ' (Student)';
            }
            
            // Commit transaction
            $conn->commit();
            $deleted_count++;
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $errors[] = "Error deleting user ID $user_id: " . $e->getMessage();
            $failed_count++;
        }
    }

    // Set success/error messages
    if ($deleted_count > 0) {
        $message = "Successfully deleted $deleted_count user(s)";
        if (!empty($deleted_names)) {
            $message .= ": " . implode(', ', $deleted_names);
        }
        $_SESSION['success'] = $message;
        
        // Log the bulk deletion
        if (function_exists('logAdminActivity')) {
            logAdminActivity(
                $_SESSION['admin_id'],
                'bulk_delete_users',
                "Bulk deleted $deleted_count users: " . implode(', ', $deleted_names),
                $_SERVER['REMOTE_ADDR']
            );
        }
    }
    
    if ($failed_count > 0) {
        $error_message = "$failed_count user(s) could not be deleted";
        if (!empty($errors)) {
            $error_message .= ". Errors: " . implode('; ', array_slice($errors, 0, 3));
            if (count($errors) > 3) {
                $error_message .= " and " . (count($errors) - 3) . " more...";
            }
        }
        if ($deleted_count === 0) {
            $_SESSION['error'] = $error_message;
        } else {
            $_SESSION['warning'] = $error_message;
        }
    }
    
} catch (Exception $e) {
    $_SESSION['error'] = 'Bulk deletion error: ' . $e->getMessage();
}

$conn->close();
header('Location: all_users.php');
exit;