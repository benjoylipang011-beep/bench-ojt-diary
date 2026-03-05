<?php
require_once '../includes/session.php';
require_once '../config/database.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['count' => 0]);
    exit();
}

try {
    $conn = getDBConnection();
    $userId = getCurrentUserId();
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM notifications 
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    echo json_encode(['count' => $row['count']]);
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    error_log("Get notification count error: " . $e->getMessage());
    echo json_encode(['count' => 0]);
}
?>