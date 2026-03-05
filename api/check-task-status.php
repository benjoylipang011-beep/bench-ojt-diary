<?php
// api/check-task-status.php
header('Content-Type: application/json');

require_once '../includes/session.php';
require_once '../config/database.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$taskIds = $data['task_ids'] ?? [];

if (empty($taskIds) || !is_array($taskIds)) {
    echo json_encode(['success' => false, 'message' => 'Invalid task IDs']);
    exit();
}

try {
    $conn = getDBConnection();
    $userId = getCurrentUserId();
    
    // Sanitize task IDs
    $taskIds = array_map('intval', $taskIds);
    $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
    
    // Get task statuses for the user's tasks only
    $stmt = $conn->prepare("
        SELECT id, status, accepted_status 
        FROM tasks 
        WHERE id IN ($placeholders) AND assignee_id = ?
    ");
    
    // Bind parameters
    $types = str_repeat('i', count($taskIds)) . 'i';
    $params = array_merge($taskIds, [$userId]);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $taskStatuses = [];
    while ($row = $result->fetch_assoc()) {
        $taskStatuses[$row['id']] = [
            'status' => $row['status'],
            'accepted_status' => $row['accepted_status']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'task_statuses' => $taskStatuses
    ]);
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    error_log("Check task status error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error checking task status']);
}
?>