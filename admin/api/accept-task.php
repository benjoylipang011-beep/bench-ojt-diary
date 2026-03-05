<?php
// api/accept-task.php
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    ob_end_flush();
    exit;
}

if (!isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    ob_end_flush();
    exit;
}

$task_id = isset($_POST['task_id']) ? intval($_POST['task_id']) : 0;
$action = isset($_POST['action']) ? trim($_POST['action']) : ''; // 'accept' or 'reject'
$note = isset($_POST['note']) ? trim($_POST['note']) : '';
$user_id = getCurrentUserId();

if ($task_id <= 0 || !in_array($action, ['accept', 'reject'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    ob_end_flush();
    exit;
}

try {
    $conn = getDBConnection();
    
    // Check if task exists and belongs to user
    $stmt = $conn->prepare("
        SELECT t.*, u.name as student_name 
        FROM tasks t 
        LEFT JOIN users u ON t.assignee_id = u.id 
        WHERE t.id = ? AND t.assignee_id = ? AND t.accepted_status = 'pending'
    ");
    $stmt->bind_param("ii", $task_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $task = $result->fetch_assoc();
    $stmt->close();
    
    if (!$task) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Task not found or already responded']);
        ob_end_flush();
        exit;
    }
    
    // Update task acceptance status
    $status = $action == 'accept' ? 'accepted' : 'rejected';
    $stmt = $conn->prepare("
        UPDATE tasks 
        SET accepted_status = ?, 
            accepted_at = NOW(), 
            accepted_note = ? 
        WHERE id = ?
    ");
    $stmt->bind_param("ssi", $status, $note, $task_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to update task: " . $stmt->error);
    }
    $stmt->close();
    
    // Create notification for admin
    $admin_id = $task['assigned_by'];
    $notificationTitle = "Task " . ucfirst($action) . "ed";
    $notificationMessage = "Student {$task['student_name']} has {$action}ed the task: '{$task['title']}'";
    
    if (!empty($note)) {
        $notificationMessage .= " - Note: {$note}";
    }
    
    $metadata = [
        'task_id' => $task_id,
        'task_title' => $task['title'],
        'student_id' => $user_id,
        'student_name' => $task['student_name'],
        'action' => $action,
        'note' => $note
    ];
    
    // Create admin notification
    if (function_exists('createNotification')) {
        createNotification($admin_id, 'task_response', $notificationTitle, $notificationMessage, $metadata);
    }
    
    // Also update the original notification to mark as responded
    $stmt = $conn->prepare("
        UPDATE notifications 
        SET is_read = 1, read_at = NOW() 
        WHERE user_id = ? 
        AND type = 'task_assigned' 
        AND metadata LIKE ?
    ");
    $searchTerm = '%"task_id":"' . $task_id . '"%';
    $stmt->bind_param("is", $user_id, $searchTerm);
    $stmt->execute();
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'message' => "Task successfully {$action}ed",
        'action' => $action,
        'task_id' => $task_id
    ]);
    
    ob_end_flush();
    exit;
    
} catch (Throwable $e) {
    error_log("Accept task error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
    ob_end_flush();
    exit;
}