<?php
// api/create-category.php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Include files from correct locations based on your structure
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
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $color = trim($_POST['color'] ?? '#6366f1');
    $icon = trim($_POST['icon'] ?? '');
    $admin_id = getCurrentAdminId();
    
    // Validate required fields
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
    
    // Check if category name already exists
    $check_stmt = $conn->prepare("SELECT id FROM task_categories WHERE name = ?");
    $check_stmt->bind_param("s", $name);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Category name already exists'
        ]);
        exit;
    }
    $check_stmt->close();
    
    // Insert new category
    $stmt = $conn->prepare("INSERT INTO task_categories (name, description, color, icon, created_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $name, $description, $color, $icon, $admin_id);
    
    if ($stmt->execute()) {
        $category_id = $conn->insert_id;
        
        // Log activity
        $action = "create_category";
        $log_description = "Created new task category: " . $name;
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $log_stmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $log_stmt->bind_param("issss", $admin_id, $action, $log_description, $ip_address, $user_agent);
        $log_stmt->execute();
        $log_stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Category created successfully',
            'category_id' => $category_id
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to create category: ' . $stmt->error
        ]);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Create category error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while creating the category'
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>