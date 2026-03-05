<?php
// Simple health check endpoint for debugging
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../config/database.php';
    
    // Test database connection
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Simple query to test
    $stmt = $pdo->query('SELECT 1');
    
    echo json_encode([
        'success' => true,
        'message' => 'Server is healthy',
        'status' => 'OK',
        'timestamp' => date('Y-m-d H:i:s'),
        'database' => 'Connected'
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error',
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
