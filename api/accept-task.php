<?php
// api/accept-task.php
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Buffer everything from the very first byte
ob_start();

header('Content-Type: application/json', true);
header('X-Content-Type-Options: nosniff', true);

// Helper: wipe any buffered output then send clean JSON and exit
function sendJson(array $data, int $code = 200): void {
    http_response_code($code);
    ob_clean();
    echo json_encode($data);
    exit;
}

// Load dependencies
try {
    require_once __DIR__ . '/../includes/session.php';
    require_once __DIR__ . '/../config/database.php';
} catch (Throwable $e) {
    sendJson(['success' => false, 'message' => 'Include error: ' . $e->getMessage()], 500);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['success' => false, 'message' => 'Method not allowed'], 405);
}

if (!isLoggedIn()) {
    sendJson(['success' => false, 'message' => 'Unauthorized'], 403);
}

$task_id = isset($_POST['task_id']) ? intval($_POST['task_id']) : 0;
$action  = isset($_POST['action'])  ? trim($_POST['action'])    : '';
$note    = isset($_POST['note'])    ? trim($_POST['note'])      : '';
$user_id = getCurrentUserId();

if ($task_id <= 0 || !in_array($action, ['accept', 'reject'])) {
    sendJson(['success' => false, 'message' => 'Invalid parameters: task_id=' . $task_id . ' action=' . $action], 400);
}

try {
    $conn = getDBConnection();

    // Mark student notification as read
    $markStmt = $conn->prepare("
        UPDATE notifications
        SET is_read = 1, read_at = NOW()
        WHERE user_id = ?
          AND type = 'task_assigned'
          AND metadata LIKE ?
    ");
    $pattern = '%"task_id":' . $task_id . '%';
    $markStmt->bind_param("is", $user_id, $pattern);
    $markStmt->execute();
    $markStmt->close();

    // Fetch task
    $stmt = $conn->prepare("
        SELECT t.*,
               u.name  AS student_name,
               u.email AS student_email,
               a.name  AS admin_name,
               a.email AS admin_email
        FROM tasks t
        LEFT JOIN users  u ON t.assignee_id = u.id
        LEFT JOIN admins a ON t.assigned_by  = a.id
        WHERE t.id = ? AND t.assignee_id = ? AND t.accepted_status = 'pending'
    ");
    $stmt->bind_param("ii", $task_id, $user_id);
    $stmt->execute();
    $task = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$task) {
        sendJson(['success' => false, 'message' => 'Task not found, already responded to, or not assigned to you'], 404);
    }

    $conn->begin_transaction();

    // Update task status
    $status = ($action === 'accept') ? 'accepted' : 'rejected';
    $stmt = $conn->prepare("
        UPDATE tasks
        SET accepted_status = ?,
            accepted_at     = NOW(),
            accepted_note   = ?,
            accepted_admin_notified = 0
        WHERE id = ?
    ");
    $stmt->bind_param("ssi", $status, $note, $task_id);
    if (!$stmt->execute()) {
        throw new Exception("Failed to update task: " . $stmt->error);
    }
    $stmt->close();

    // Notify admin only if admin_id column exists (avoids user_id NOT NULL FK violation)
    $hasAdminCol = $conn->query("SHOW COLUMNS FROM notifications LIKE 'admin_id'")->num_rows > 0;
    if ($hasAdminCol) {
        $admin_id   = $task['assigned_by'];
        $notifTitle = "Task " . ucfirst($action) . "ed";
        $notifMsg   = "Student {$task['student_name']} ({$task['student_email']}) has {$action}ed the task: '{$task['title']}'";
        if ($note && $action === 'reject') {
            $notifMsg .= " - Reason: {$note}";
        }
        $meta = json_encode([
            'task_id'       => $task_id,
            'task_title'    => $task['title'],
            'student_id'    => $user_id,
            'student_name'  => $task['student_name'],
            'student_email' => $task['student_email'],
            'action'        => $action,
            'note'          => $note,
            'due_date'      => $task['due_date'],
            'priority'      => $task['priority'],
        ]);
        $stmt = $conn->prepare("
            INSERT INTO notifications (admin_id, type, title, message, metadata, created_at)
            VALUES (?, 'task_updated', ?, ?, ?, NOW())
        ");
        $stmt->bind_param("isss", $admin_id, $notifTitle, $notifMsg, $meta);
        $stmt->execute();
        $stmt->close();
    }

    // Log activity only if table exists
    if ($conn->query("SHOW TABLES LIKE 'task_activity_log'")->num_rows > 0) {
        $desc = "Task {$action}ed by student" . ($note ? " - Note: {$note}" : "");
        $stmt = $conn->prepare("
            INSERT INTO task_activity_log (task_id, user_id, action, description, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iiss", $task_id, $user_id, $action, $desc);
        $stmt->execute();
        $stmt->close();
    }

    $conn->commit();

    sendJson([
        'success' => true,
        'message' => "Task successfully {$action}ed",
        'action'  => $action,
        'task_id' => $task_id,
    ]);

} catch (Throwable $e) {
    if (isset($conn) && $conn instanceof mysqli) {
        @$conn->rollback();
    }
    error_log("Accept task error: " . $e->getMessage() . " | Line: " . $e->getLine());
    sendJson([
        'success'  => false,
        'message'  => $e->getMessage(),
        'line'     => $e->getLine(),
        'db_error' => isset($conn) ? $conn->error : 'no connection',
    ], 500);
}