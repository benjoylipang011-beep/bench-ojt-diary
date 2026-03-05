<?php
// api/update-category.php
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

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get form data
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $color = trim($_POST['color'] ?? '#6366f1');
    $icon = trim($_POST['icon'] ?? '');
    $admin_id = getCurrentAdminId();
    
    // Validate required fields
    if ($id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid category ID'
        ]);
        exit;
    }
    
    if (empty($name)) {
        echo json_encode([
            'success' => false,
            'message' => 'Category name is required'
        ]);
        exit;
    }
    
    // Validate color format (hex color)
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid color format'
        ]);
        exit;
    }
    
    // Check if category exists
    $check_stmt = $conn->prepare("SELECT name FROM task_categories WHERE id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Category not found'
        ]);
        exit;
    }
    $old_category = $result->fetch_assoc();
    $check_stmt->close();
    
    // Check if new name already exists (excluding current category)
    $name_check_stmt = $conn->prepare("SELECT id FROM task_categories WHERE name = ? AND id != ?");
    $name_check_stmt->bind_param("si", $name, $id);
    $name_check_stmt->execute();
    $name_result = $name_check_stmt->get_result();
    
    if ($name_result->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Category name already exists'
        ]);
        exit;
    }
    $name_check_stmt->close();
    
    // Update category
    $stmt = $conn->prepare("UPDATE task_categories SET name = ?, description = ?, color = ?, icon = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $name, $description, $color, $icon, $id);
    
    if ($stmt->execute()) {
        // Log activity
        $action = "update_category";
        $log_description = "Updated task category from '" . $old_category['name'] . "' to '" . $name . "'";
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $log_stmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $log_stmt->bind_param("issss", $admin_id, $action, $log_description, $ip_address, $user_agent);
        $log_stmt->execute();
        $log_stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Category updated successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update category: ' . $stmt->error
        ]);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Update category error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while updating the category'
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>