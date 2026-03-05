<?php
// File: admin/api/create-task.php
require_once '../../config/database.php';
require_once '../../includes/session.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$conn = getDBConnection();
$admin_id = $_SESSION['user_id'];

// Get form data
$title = $conn->real_escape_string($_POST['title'] ?? '');
$description = $conn->real_escape_string($_POST['description'] ?? '');
$priority = $conn->real_escape_string($_POST['priority'] ?? 'medium');
$assignee_id = $_POST['assignee_id'] ?? null;
$due_date = $_POST['due_date'] ?? null;
$estimated_hours = $_POST['estimated_hours'] ?? 0;
$tags = $conn->real_escape_string($_POST['tags'] ?? '');

// Validate required fields
if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Task title is required']);
    exit;
}

// Handle file uploads
$attachments = [];
if (!empty($_FILES['attachments']['name'][0])) {
    $upload_dir = '../../../uploads/tasks/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    foreach ($_FILES['attachments']['tmp_name'] as $key => $tmp_name) {
        if ($_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
            $filename = time() . '_' . basename($_FILES['attachments']['name'][$key]);
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($tmp_name, $filepath)) {
                $attachments[] = 'tasks/' . $filename;
            }
        }
    }
}

// Insert task
$query = "INSERT INTO tasks (title, description, priority, assignee_id, assigned_by, due_date, estimated_hours, tags, attachments) 
          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($query);

$attachments_json = empty($attachments) ? null : json_encode($attachments);
$stmt->bind_param(
    'sssiissds',
    $title,
    $description,
    $priority,
    $assignee_id,
    $admin_id,
    $due_date,
    $estimated_hours,
    $tags,
    $attachments_json
);

if ($stmt->execute()) {
    $task_id = $stmt->insert_id;
    
    // Log activity
    $log_query = "INSERT INTO task_activity_log (task_id, admin_id, action, description) 
                  VALUES (?, ?, 'create', 'Task created by admin')";
    $log_stmt = $conn->prepare($log_query);
    $log_stmt->bind_param('ii', $task_id, $admin_id);
    $log_stmt->execute();
    $log_stmt->close();
    
    echo json_encode(['success' => true, 'message' => 'Task created successfully', 'task_id' => $task_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to create task: ' . $conn->error]);
}

$stmt->close();
$conn->close();