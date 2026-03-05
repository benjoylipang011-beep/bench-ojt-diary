<?php
// api/update-task.php - Update a task
ob_start();
header('Content-Type: application/json', true);

try {
    @require_once __DIR__ . '/../../includes/session.php';
    @require_once __DIR__ . '/../../config/database.php';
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
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    ob_end_flush();
    exit;
}

// Get task ID
$task_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$task_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Task ID required']);
    ob_end_flush();
    exit;
}

// Get POST data
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$priority = isset($_POST['priority']) ? trim($_POST['priority']) : 'medium';
$assignee_id = isset($_POST['assignee_id']) ? intval($_POST['assignee_id']) : 0;
$status = isset($_POST['status']) ? trim($_POST['status']) : 'pending';
$due_date = isset($_POST['due_date']) ? trim($_POST['due_date']) : '';
$progress = isset($_POST['progress']) ? intval($_POST['progress']) : 0;
$tags = isset($_POST['tags']) ? trim($_POST['tags']) : '';
$estimated_hours = isset($_POST['estimated_hours']) ? floatval($_POST['estimated_hours']) : 0;

// Validate required fields
if (empty($title) || empty($description) || !$assignee_id || empty($due_date)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    ob_end_flush();
    exit;
}

try {
    $conn = getDBConnection();
    
    // Check if task exists
    $check_stmt = $conn->prepare("SELECT id FROM tasks WHERE id = ?");
    $check_stmt->bind_param("i", $task_id);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Task not found']);
        ob_end_flush();
        exit;
    }
    $check_stmt->close();
    
    // Update the task
    $stmt = $conn->prepare("
        UPDATE tasks SET 
            title = ?,
            description = ?,
            priority = ?,
            assignee_id = ?,
            status = ?,
            due_date = ?,
            progress = ?,
            tags = ?,
            estimated_hours = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param(
        "ssisssiisi",
        $title, $description, $priority, $assignee_id,
        $status, $due_date, $progress, $tags, $estimated_hours, $task_id
    );
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to update task: " . $stmt->error);
    }
    
    $stmt->close();
    
    // Log activity
    $admin_id = getCurrentUserId();
    $log_stmt = $conn->prepare("
        INSERT INTO task_activity_log (task_id, admin_id, action, description, created_at)
        VALUES (?, ?, 'updated', ?, NOW())
    ");
    $activity_desc = "Task '{$title}' updated";
    $log_stmt->bind_param("iis", $task_id, $admin_id, $activity_desc);
    $log_stmt->execute();
    $log_stmt->close();
    
    error_log("Task updated: ID=$task_id");
    
    echo json_encode([
        'success' => true,
        'message' => 'Task updated successfully'
    ]);
    
} catch (Throwable $e) {
    error_log("Update task error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

ob_end_flush();
exit;
?>
