<?php
// api/create-task.php - Enhanced with automatic group creation
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Start output buffering to prevent any unexpected output
ob_start();

// Set headers for JSON response
header('Content-Type: application/json', true);
header('X-Content-Type-Options: nosniff', true);

try {
    // Suppress warnings during includes
    @require_once __DIR__ . '/../../includes/session.php';
    @require_once __DIR__ . '/../../config/database.php';
} catch (Throwable $e) {
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Include error: ' . $e->getMessage()]);
    exit;
}

// Clear any output that might have been generated
ob_end_clean();
ob_start();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    ob_end_flush();
    exit;
}

// Check if user is admin
@$isAdmin = isAdmin();
if (!@$isAdmin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    ob_end_flush();
    exit;
}

// Get POST data
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$priority = isset($_POST['priority']) ? trim($_POST['priority']) : 'medium';
$student_ids = isset($_POST['assignee_ids']) ? $_POST['assignee_ids'] : [];
$due_date = isset($_POST['due_date']) ? trim($_POST['due_date']) : '';
$estimated_hours = isset($_POST['estimated_hours']) ? floatval($_POST['estimated_hours']) : 0;
$progress = isset($_POST['progress']) ? intval($_POST['progress']) : 0;
$tags = isset($_POST['tags']) ? trim($_POST['tags']) : '';
$notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';

// Group creation parameters
$create_group = isset($_POST['create_group']) ? intval($_POST['create_group']) : 0;
$group_description = isset($_POST['group_description']) ? trim($_POST['group_description']) : '';
$group_color = isset($_POST['group_color']) ? trim($_POST['group_color']) : '#6366f1';
$group_icon = isset($_POST['group_icon']) ? trim($_POST['group_icon']) : 'users';

// Validate required fields
if (empty($title) || empty($description) || empty($student_ids) || empty($due_date)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    ob_end_flush();
    exit;
}

// Ensure student_ids is an array
if (!is_array($student_ids)) {
    $student_ids = [$student_ids];
}

try {
    $conn = getDBConnection();
    
    // Debug logging
    error_log("Create task request - Title: $title, Students: " . json_encode($student_ids));
    error_log("Group creation: " . ($create_group ? 'YES' : 'NO'));
    
    // Begin transaction
    $conn->begin_transaction();
    
    $assigned_by = getCurrentUserId();
    $task_count = 0;
    $group_id = null;
    $group_name = '';
    $group_created = false;
    
    // Create group if multiple students and group creation is enabled
    if (count($student_ids) > 1 && $create_group == 1) {
        // Use task title as group name
        $group_name = $title;
        
        // Use task description if group description is empty
        if (empty($group_description)) {
            $group_description = $description;
        }
        
        // Check if group with this name already exists
        $check_stmt = $conn->prepare("SELECT id FROM user_groups WHERE name = ?");
        $check_stmt->bind_param("s", $group_name);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Group exists, use existing group
            $existing_group = $check_result->fetch_assoc();
            $group_id = $existing_group['id'];
            error_log("Using existing group: $group_id - $group_name");
        } else {
            // Create new group
            $stmt = $conn->prepare("
                INSERT INTO user_groups (name, description, color, icon, created_by, is_active, created_at)
                VALUES (?, ?, ?, ?, ?, 1, NOW())
            ");
            
            if (!$stmt) {
                throw new Exception("Failed to prepare group creation: " . $conn->error);
            }
            
            $stmt->bind_param("ssssi", $group_name, $group_description, $group_color, $group_icon, $assigned_by);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to create group: " . $stmt->error);
            }
            
            $group_id = $stmt->insert_id;
            $group_created = true;
            $stmt->close();
            
            error_log("Created new group: $group_id - $group_name with " . count($student_ids) . " members");
        }
        $check_stmt->close();
        
        // Add students to the group
        if ($group_id) {
            foreach ($student_ids as $student_id) {
                $student_id = intval($student_id);
                if ($student_id <= 0) continue;
                
                // Check if student is already in the group
                $member_check = $conn->prepare("SELECT id FROM user_group_members WHERE group_id = ? AND user_id = ?");
                $member_check->bind_param("ii", $group_id, $student_id);
                $member_check->execute();
                $member_result = $member_check->get_result();
                
                if ($member_result->num_rows == 0) {
                    // Add student to group
                    $member_stmt = $conn->prepare("
                        INSERT INTO user_group_members (group_id, user_id, added_by, added_at)
                        VALUES (?, ?, ?, NOW())
                    ");
                    $member_stmt->bind_param("iii", $group_id, $student_id, $assigned_by);
                    $member_stmt->execute();
                    $member_stmt->close();
                    
                    error_log("Added student $student_id to group $group_id");
                }
                $member_check->close();
            }
        }
    }
    
    // Get admin name for notification
    $admin_stmt = $conn->prepare("SELECT name FROM admins WHERE id = ?");
    $admin_stmt->bind_param("i", $assigned_by);
    $admin_stmt->execute();
    $admin_result = $admin_stmt->get_result();
    $admin = $admin_result->fetch_assoc();
    $admin_name = $admin['name'] ?? 'Admin';
    $admin_stmt->close();
    
    // Create task for each selected student
    foreach ($student_ids as $student_id) {
        $student_id = intval($student_id);
        
        if ($student_id <= 0) continue;
        
        // Insert task for this student
        $stmt = $conn->prepare("
            INSERT INTO tasks (
                title, description, priority, assignee_id, 
                assigned_by, due_date, estimated_hours, 
                progress, tags, status, accepted_status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', NOW())
        ");
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $estimated_hours_float = floatval($estimated_hours);
        $progress_int = intval($progress);
        
        $stmt->bind_param(
            "sssissdis",
            $title, $description, $priority, $student_id,
            $assigned_by, $due_date, $estimated_hours_float, $progress_int, $tags
        );
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to create task: " . $stmt->error);
        }
        
        error_log("Task created with ID: " . $stmt->insert_id . " for student: $student_id");
        $taskId = $stmt->insert_id;
        $stmt->close();
        
        // Log activity for task creation
        $stmt = $conn->prepare("
            INSERT INTO task_activity_log (task_id, admin_id, action, description, created_at)
            VALUES (?, ?, 'created', ?, NOW())
        ");
        $activity_desc = "Task '{$title}' created and assigned to student" . ($group_id ? " (Group: $group_name)" : "");
        $stmt->bind_param("iis", $taskId, $assigned_by, $activity_desc);
        $stmt->execute();
        $stmt->close();
        
        // Get student details
        $stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $student = $result->fetch_assoc();
        $stmt->close();
        
        if ($student) {
            // Create notification for student
            $notificationTitle = "New Task Assigned";
            $notificationMessage = "You have been assigned a new task: '{$title}'. Priority: " . ucfirst($priority);
            
            if ($group_id) {
                $notificationMessage .= " This is a group project with " . count($student_ids) . " members.";
            }
            
            $metadata = [
                'task_id' => $taskId,
                'task_title' => $title,
                'due_date' => $due_date,
                'priority' => $priority,
                'assigned_by' => $admin_name,
                'acceptance_required' => true,
                'acceptance_deadline' => date('Y-m-d', strtotime('+2 days')),
                'group_id' => $group_id,
                'group_name' => $group_name,
                'is_group_project' => $group_id ? true : false
            ];
            
            // Insert notification
            $stmt = $conn->prepare("
                INSERT INTO notifications (user_id, type, title, message, metadata, created_at)
                VALUES (?, 'task_assigned', ?, ?, ?, NOW())
            ");
            $metadata_json = json_encode($metadata);
            $stmt->bind_param("isss", $student_id, $notificationTitle, $notificationMessage, $metadata_json);
            $stmt->execute();
            $stmt->close();
            
            error_log("Notification created for student: $student_id" . ($group_id ? " (Group Project)" : ""));
        }
        
        $task_count++;
    }
    
    if ($task_count === 0) {
        throw new Exception("No valid students were selected");
    }
    
    // Commit transaction
    $conn->commit();
    
    error_log("Tasks created successfully - count: $task_count" . ($group_created ? ", Group created: $group_name (ID: $group_id)" : ""));
    
    $response = [
        'success' => true,
        'message' => "Task assigned successfully to {$task_count} student(s)",
        'tasks_created' => $task_count,
        'group_created' => $group_created,
        'group_id' => $group_id,
        'group_name' => $group_name
    ];
    
    echo json_encode($response);
    
    ob_end_flush();
    exit;
    
} catch (Throwable $e) {
    // Rollback on error
    if (isset($conn) && $conn instanceof mysqli) {
        @$conn->rollback();
    }
    
    error_log("Create task error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
    
    ob_end_flush();
    exit;
}

// Fallback - should not reach here
http_response_code(500);
echo json_encode(['success' => false, 'message' => 'Unexpected error']);
ob_end_flush();
?>