<?php
// api/delete-category.php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

// Check if admin is logged in
if (!isAdmin()) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

// Accept both DELETE and GET methods (for compatibility)
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get category ID
    $category_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $admin_id = getCurrentAdminId();
    
    if ($category_id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid category ID'
        ]);
        exit;
    }
    
    // Check if category exists
    $check_stmt = $conn->prepare("SELECT name FROM task_categories WHERE id = ?");
    $check_stmt->bind_param("i", $category_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Category not found'
        ]);
        exit;
    }
    
    $category = $result->fetch_assoc();
    $category_name = $category['name'];
    $check_stmt->close();
    
    // Check if category is being used by any tasks
    $task_check_stmt = $conn->prepare("SELECT COUNT(*) as task_count FROM tasks WHERE category_id = ?");
    $task_check_stmt->bind_param("i", $category_id);
    $task_check_stmt->execute();
    $task_result = $task_check_stmt->get_result();
    $task_data = $task_result->fetch_assoc();
    $task_count = $task_data['task_count'];
    $task_check_stmt->close();
    
    if ($task_count > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Cannot delete category. It is being used by ' . $task_count . ' task(s). Please reassign or delete those tasks first.'
        ]);
        exit;
    }
    
    // Delete category
    $stmt = $conn->prepare("DELETE FROM task_categories WHERE id = ?");
    $stmt->bind_param("i", $category_id);
    
    if ($stmt->execute()) {
        // Log activity
        $action = "delete_category";
        $log_description = "Deleted task category: " . $category_name;
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $log_stmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $log_stmt->bind_param("issss", $admin_id, $action, $log_description, $ip_address, $user_agent);
        $log_stmt->execute();
        $log_stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Category deleted successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete category'
        ]);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Delete category error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while deleting the category'
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>