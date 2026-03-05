<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/database.php';

// Check admin access
requireAdmin();

$conn = getDBConnection();

// Get date from query parameter
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = date('Y-m-d');
}

// Build query with optional filters
$where_conditions = ["DATE(t.due_date) = ?", "t.assignee_type = 'student'"];
$params = [$date];
$types = 's';

// Get filters from request
$status = isset($_GET['status']) ? $_GET['status'] : null;
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$priority = isset($_GET['priority']) ? $_GET['priority'] : null;
$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;

// Add filters if provided
if ($status && $status !== 'all') {
    $where_conditions[] = "t.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($user_id > 0) {
    $where_conditions[] = "t.assignee_id = ?";
    $params[] = $user_id;
    $types .= 'i';
}

if ($priority && $priority !== 'all') {
    $where_conditions[] = "t.priority = ?";
    $params[] = $priority;
    $types .= 's';
}

if ($category_id > 0) {
    $where_conditions[] = "t.category_id = ?";
    $params[] = $category_id;
    $types .= 'i';
}

$query = "
    SELECT 
        t.*,
        u.name as user_name,
        u.email as user_email,
        u.profile_picture,
        a.name as admin_name,
        tc.name as category_name,
        tc.color as category_color
    FROM tasks t
    LEFT JOIN users u ON t.assignee_id = u.id
    LEFT JOIN admins a ON t.assigned_by = a.id
    LEFT JOIN task_categories tc ON t.category_id = tc.id
    WHERE " . implode(" AND ", $where_conditions) . "
    ORDER BY t.priority DESC, t.due_date ASC
";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$tasks = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();

echo json_encode($tasks);