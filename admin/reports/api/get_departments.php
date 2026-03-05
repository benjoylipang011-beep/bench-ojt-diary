<?php
/**
 * Get Departments API
 * Location: BENCH_OJT_JOURNEY/admin/reports/api/get_departments.php
 * Fetches unique departments from users table in real-time
 */

// Prevent output buffering
ob_start();

// Set JSON header
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

try {
    // Include required files
    require_once __DIR__ . '/../../../config/database.php';
    require_once __DIR__ . '/../../../includes/session.php';

    // Check admin access
    if (!function_exists('isAdmin') || !isAdmin()) {
        http_response_code(403);
        throw new Exception('Unauthorized access - Admin privileges required');
    }

    // Get database connection
    $conn = getDBConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }

    // Get unique departments from users table where role is student
    $sql = "SELECT DISTINCT department 
            FROM users 
            WHERE role = 'student' 
            AND department IS NOT NULL 
            AND TRIM(department) != '' 
            ORDER BY department ASC";
    
    $result = $conn->query($sql);
    
    if (!$result) {
        throw new Exception('Query failed: ' . $conn->error);
    }
    
    $departments = [];
    while ($row = $result->fetch_assoc()) {
        $dept = trim($row['department']);
        if (!empty($dept)) {
            $departments[] = [
                'value' => $dept,
                'label' => $dept
            ];
        }
    }
    
    // Clear output buffer
    ob_clean();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'departments' => $departments,
        'count' => count($departments)
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    // Clear output buffer
    ob_clean();
    
    // Log error
    error_log("Get Departments API Error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}

ob_end_flush();
exit;