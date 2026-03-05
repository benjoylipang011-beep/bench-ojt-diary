<?php
// api/get-categories.php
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

try {
    $conn = getDBConnection();
    
    // Get all active categories with task counts
    $query = "
        SELECT 
            tc.*,
            COUNT(t.id) as task_count,
            a.name as created_by_name
        FROM task_categories tc
        LEFT JOIN tasks t ON tc.id = t.category_id
        LEFT JOIN admins a ON tc.created_by = a.id
        WHERE tc.is_active = 1
        GROUP BY tc.id
        ORDER BY tc.name ASC
    ";
    
    $result = $conn->query($query);
    
    $categories = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
    }
    
    echo json_encode([
        'success' => true,
        'categories' => $categories,
        'total' => count($categories)
    ]);
    
} catch (Exception $e) {
    error_log("Get categories error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching categories',
        'error' => $e->getMessage()
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>