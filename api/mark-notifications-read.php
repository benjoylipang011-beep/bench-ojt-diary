<?php
// BENCH_OJT_JOURNEY/api/mark-all-notifications-read.php
require_once '../includes/session.php';
require_once '../config/database.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

try {
    $conn = getDBConnection();
    $userId = getCurrentUserId();
    
    $stmt = $conn->prepare("
        UPDATE notifications 
        SET is_read = 1, read_at = NOW() 
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    echo json_encode([
        'success' => true,
        'message' => 'All notifications marked as read'
    ]);
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    error_log("Mark all notifications read error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error marking all notifications as read'
    ]);
}
?>