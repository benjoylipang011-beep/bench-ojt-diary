<?php
// delete-task.php - API endpoint for deleting tasks
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

ob_start();
header('Content-Type: application/json', true);

try {
    @require_once __DIR__ . '/../../config/database.php';
    @require_once __DIR__ . '/../../includes/session.php';
} catch (Throwable $e) {
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Include error']);
    exit;
}

ob_end_clean();
ob_start();

// Check if user is admin
@$isAdmin = isAdmin();
if (!@$isAdmin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    ob_end_flush();
    exit;
}

// Get task ID from query string
$task_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$task_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Task ID is required']);
    ob_end_flush();
    exit;
}

try {
    $conn = getDBConnection();
    
    // Start transaction
    $conn->begin_transaction();
    
    // Check if task exists
    $check_stmt = $conn->prepare("SELECT id FROM tasks WHERE id = ?");
    if (!$check_stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $check_stmt->bind_param("i", $task_id);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows === 0) {
        $check_stmt->close();
        $conn->rollback();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Task not found']);
        ob_end_flush();
        exit;
    }
    $check_stmt->close();
    
    // Delete task activity logs
    $del_logs = $conn->prepare("DELETE FROM task_activity_log WHERE task_id = ?");
    $del_logs->bind_param("i", $task_id);
    $del_logs->execute();
    $del_logs->close();
    
    // Delete task comments
    $del_comments = $conn->prepare("DELETE FROM task_comments WHERE task_id = ?");
    $del_comments->bind_param("i", $task_id);
    $del_comments->execute();
    $del_comments->close();
    
    // Delete all notifications related to this task
    // This includes task_assigned, task_updated, task_completed, and reminder notifications
    $del_notifications = $conn->prepare("
        DELETE FROM notifications 
        WHERE type IN ('task_assigned', 'task_updated', 'task_completed', 'reminder')
        AND JSON_EXTRACT(metadata, '$.task_id') = ?
    ");
    $del_notifications->bind_param("i", $task_id);
    $del_notifications->execute();
    $notifications_deleted = $del_notifications->affected_rows;
    $del_notifications->close();
    
    // Delete the task
    $stmt = $conn->prepare("DELETE FROM tasks WHERE id = ?");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $task_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to delete task: " . $stmt->error);
    }
    
    $stmt->close();
    
    // Commit transaction
    $conn->commit();
    
    error_log("Task deleted successfully: ID=$task_id, Notifications deleted: $notifications_deleted");
    
    echo json_encode([
        'success' => true,
        'message' => 'Task deleted successfully',
        'notifications_deleted' => $notifications_deleted
    ]);
    
} catch (Throwable $e) {
    if (isset($conn) && $conn instanceof mysqli) {
        @$conn->rollback();
    }
    
    error_log("Delete task error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

ob_end_flush();
exit;
?>