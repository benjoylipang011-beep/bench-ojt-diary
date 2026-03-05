<?php
// admin/users/get_user_profile.php
require_once '../../includes/session.php';
requireAdmin();

header('Content-Type: application/json');

// Database connection
require_once '../../config/database.php';
$conn = getDBConnection();

$response = ['success' => false];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $response['message'] = 'Invalid user ID';
    echo json_encode($response);
    exit;
}

$userId = intval($_GET['id']);

try {
    // Get user data
    $userStmt = $conn->prepare("
        SELECT 
            id, name, email, role, company, position, supervisor,
            start_date, end_date, phone, department, student_id,
            bio, profile_picture, ojt_hours, created_at, updated_at
        FROM users 
        WHERE id = ?
    ");
    $userStmt->bind_param("i", $userId);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    
    if ($userResult->num_rows === 0) {
        $response['message'] = 'User not found';
        echo json_encode($response);
        exit;
    }
    
    $user = $userResult->fetch_assoc();
    
    // Get OJT entries with images
    $entriesStmt = $conn->prepare("
        SELECT 
            id, task_id, title, description, entry_date, status,
            hours_spent, supervisor, skills, image_path, image_paths,
            created_at, updated_at
        FROM ojt_entries 
        WHERE user_id = ?
        ORDER BY entry_date DESC, created_at DESC
    ");
    $entriesStmt->bind_param("i", $userId);
    $entriesStmt->execute();
    $entriesResult = $entriesStmt->get_result();
    $ojtEntries = $entriesResult->fetch_all(MYSQLI_ASSOC);
    
    // Get assigned tasks
    $tasksStmt = $conn->prepare("
        SELECT 
            id, title, description, status, priority, start_date, due_date,
            estimated_hours, actual_hours, progress, tags, created_at,
            updated_at, completed_at, accepted_status
        FROM tasks 
        WHERE assignee_id = ? AND assignee_type = 'student'
        ORDER BY 
            CASE 
                WHEN status = 'in_progress' THEN 1
                WHEN status = 'pending' THEN 2
                WHEN status = 'completed' THEN 3
                ELSE 4
            END,
            due_date ASC
    ");
    $tasksStmt->bind_param("i", $userId);
    $tasksStmt->execute();
    $tasksResult = $tasksStmt->get_result();
    $tasks = $tasksResult->fetch_all(MYSQLI_ASSOC);
    
    // Format the response
    $response['success'] = true;
    $response['user'] = $user;
    $response['ojt_entries'] = $ojtEntries;
    $response['tasks'] = $tasks;
    
    // Close statements
    $userStmt->close();
    $entriesStmt->close();
    $tasksStmt->close();
    
} catch (Exception $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>