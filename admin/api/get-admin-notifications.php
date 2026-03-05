<?php
// api/get-admin-notifications.php
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

ob_start();
header('Content-Type: application/json', true);

try {
    require_once __DIR__ . '/../../includes/session.php';
    require_once __DIR__ . '/../../config/database.php';
} catch (Throwable $e) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Include error: ' . $e->getMessage()]);
    exit;
}

ob_end_clean();
ob_start();

if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    ob_end_flush();
    exit;
}

$admin_id = $_SESSION['admin_id'] ?? 0;

try {
    $conn = getDBConnection();
    
    // Get task response notifications
    $stmt = $conn->prepare("
        SELECT n.*, u.name as student_name
        FROM notifications n
        LEFT JOIN users u ON u.id = n.user_id
        WHERE n.type = 'task_response' 
        AND n.user_id = ?
        ORDER BY n.created_at DESC 
        LIMIT 10
    ");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $notifications = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    $stmt = $conn->prepare("
        UPDATE notifications 
        SET is_read = 1, read_at = NOW() 
        WHERE type = 'task_response' 
        AND user_id = ? 
        AND is_read = 0
    ");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'count' => count($notifications)
    ]);
    
    ob_end_flush();
    exit;
    
} catch (Throwable $e) {
    error_log("Get admin notifications error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
    
    ob_end_flush();
    exit;
}
?>