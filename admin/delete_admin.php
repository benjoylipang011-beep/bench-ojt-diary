<?php

require_once '../includes/session.php';
requireAdmin();


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: all_users.php');
    exit;
}


$admin_id = isset($_POST['admin_id']) ? intval($_POST['admin_id']) : 0;

if ($admin_id <= 0) {
    $_SESSION['error'] = 'Invalid admin ID';
    header('Location: all_users.php');
    exit;
}


if ($admin_id == $_SESSION['admin_id']) {
    $_SESSION['error'] = 'You cannot delete your own account';
    header('Location: all_users.php');
    exit;
}


require_once '../config/database.php';
$conn = getDBConnection();

try {
  
    $conn->begin_transaction();
    
 
    $stmt = $conn->prepare("SELECT name, email, is_super_admin FROM admins WHERE id = ?");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();
    
    if (!$admin) {
        throw new Exception('Admin not found');
    }
   
    if ($admin['is_super_admin'] == 1) {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM admins WHERE is_super_admin = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        if ($count <= 1) {
            throw new Exception('Cannot delete the last super admin');
        }
    }
    

    $stmt = $conn->prepare("DELETE FROM admin_activity_log WHERE admin_id = ?");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    

    $stmt = $conn->prepare("DELETE FROM tasks WHERE assigned_by = ?");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
 
    $stmt = $conn->prepare("DELETE FROM notifications WHERE admin_id = ?");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    
   
    $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();

    $conn->commit();
    
 
    if (function_exists('logAdminActivity')) {
        logAdminActivity(
            $_SESSION['admin_id'],
            'admin_deleted',
            "Deleted admin: {$admin['name']} ({$admin['email']})",
            $_SERVER['REMOTE_ADDR']
        );
    }
    
    $_SESSION['success'] = "Admin '{$admin['name']}' has been deleted successfully.";
    
} catch (Exception $e) {
  
    $conn->rollback();
    $_SESSION['error'] = 'Error deleting admin: ' . $e->getMessage();
}

$conn->close();
header('Location: all_users.php');
exit;