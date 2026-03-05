<?php
require_once '../includes/session.php';
require_once '../config/database.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$notificationId = $data['notification_id'] ?? 0;

if (!$notificationId) {
    echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
    exit();
}

try {
    $conn = getDBConnection();
    $userId = getCurrentUserId();
    
    $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notificationId, $userId);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'message' => 'Notification deleted']);
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    error_log("Delete notification error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error deleting notification']);
}
?>