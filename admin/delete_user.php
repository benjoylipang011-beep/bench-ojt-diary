<?php
// admin/delete_user.php
require_once '../includes/session.php';
requireAdmin();

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: all_users.php');
    exit;
}

// Get user ID from POST
$user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

if ($user_id <= 0) {
    $_SESSION['error'] = 'Invalid user ID';
    header('Location: all_users.php');
    exit;
}

// Database connection
require_once '../config/database.php';
$conn = getDBConnection();

try {
    // Start transaction
    $conn->begin_transaction();
    
    // Get user info before deletion for logging
    $stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    // Delete related records first (to maintain referential integrity)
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
    
    // Commit transaction
    $conn->commit();
    
    // Log the deletion
    if (function_exists('logAdminActivity')) {
        logAdminActivity(
            $_SESSION['admin_id'],
            'user_deleted',
            "Deleted user: {$user['name']} ({$user['email']})",
            $_SERVER['REMOTE_ADDR']
        );
    }
    
    $_SESSION['success'] = "User '{$user['name']}' has been deleted successfully.";
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    $_SESSION['error'] = 'Error deleting user: ' . $e->getMessage();
}

$conn->close();
header('Location: all_users.php');
exit;