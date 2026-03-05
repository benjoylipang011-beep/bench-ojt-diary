<?php
/**
 * Reports API - Fetch and generate reports data (FIXED - Real-time Dynamic)
 * Location: BENCH_OJT_JOURNEY/admin/reports/api/get_reports.php
 */

// Prevent any output before JSON
ob_start();

// Set headers first
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

try {
    // Include required files
    require_once __DIR__ . '/../../../config/database.php';
    require_once __DIR__ . '/../../../includes/session.php';

    // Check if session functions exist
    if (!function_exists('isAdmin')) {
        throw new Exception('Session functions not available');
    }

    // Ensure admin access
    if (!isAdmin()) {
        http_response_code(403);
        throw new Exception('Unauthorized access - Admin privileges required');
    }

    // Get database connection
    $conn = getDBConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }

    // Get filter parameters with defaults
    $reportType = isset($_GET['report_type']) ? $_GET['report_type'] : 'overview';
    $dateRange = isset($_GET['date_range']) ? $_GET['date_range'] : 'last7';
    $department = isset($_GET['department']) ? $_GET['department'] : 'all';
    $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : null;
    $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : null;

    // Calculate date range
    $dates = calculateDateRange($dateRange, $startDate, $endDate);
    
    // Generate report based on type
    $reportData = generateReport($reportType, $dates['start'], $dates['end'], $department, $conn);
    
    // Add chart data for overview report
    if ($reportType === 'overview') {
        $reportData['hours_trend'] = generateHoursTrend($conn, $dates['start'], $dates['end'], $department);
        $reportData['task_distribution'] = $reportData['task_breakdown']; // Already computed
    }
    
    // Clear any output buffer
    ob_clean();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'report_type' => $reportType,
        'period' => [
            'start' => $dates['start'],
            'end' => $dates['end']
        ],
        'filters' => [
            'department' => $department,
            'date_range' => $dateRange
        ],
        'data' => $reportData,
        'generated_at' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    // Clear any output buffer
    ob_clean();
    
    // Log the error
    error_log("Reports API Error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug' => [
            'file' => basename($e->getFile()),
            'line' => $e->getLine()
        ]
    ], JSON_PRETTY_PRINT);
}

// End output buffering
ob_end_flush();
exit;

/**
 * Calculate date range based on selection
 */
function calculateDateRange($range, $customStart, $customEnd) {
    $end = date('Y-m-d');
    $start = date('Y-m-d');
    
    switch ($range) {
        case 'today':
            $start = date('Y-m-d');
            break;
        case 'yesterday':
            $start = date('Y-m-d', strtotime('-1 day'));
            $end = date('Y-m-d', strtotime('-1 day'));
            break;
        case 'last7':
            $start = date('Y-m-d', strtotime('-7 days'));
            break;
        case 'last30':
            $start = date('Y-m-d', strtotime('-30 days'));
            break;
        case 'this_month':
            $start = date('Y-m-01');
            break;
        case 'last_month':
            $start = date('Y-m-01', strtotime('first day of last month'));
            $end = date('Y-m-t', strtotime('last day of last month'));
            break;
        case 'this_year':
            $start = date('Y-01-01');
            break;
        case 'custom':
            if ($customStart && $customEnd) {
                $start = $customStart;
                $end = $customEnd;
            }
            break;
    }
    
    return ['start' => $start, 'end' => $end];
}

/**
 * Generate report data
 */
function generateReport($type, $startDate, $endDate, $department, $conn) {
    switch ($type) {
        case 'overview':
            return generateOverviewReport($conn, $startDate, $endDate, $department);
        case 'student_performance':
            return generateStudentPerformanceReport($conn, $startDate, $endDate, $department);
        case 'task_summary':
            return generateTaskSummaryReport($conn, $startDate, $endDate, $department);
        case 'attendance':
            return generateAttendanceReport($conn, $startDate, $endDate, $department);
        case 'time_tracking':
            return generateTimeTrackingReport($conn, $startDate, $endDate, $department);
        default:
            return generateOverviewReport($conn, $startDate, $endDate, $department);
    }
}

/**
 * Generate Overview Report - FIXED VERSION
 */
function generateOverviewReport($conn, $startDate, $endDate, $department) {
    $deptCondition = $department !== 'all' ? "AND u.department = ?" : "";
    
    // FIXED: Count all students in the system (not just those with entries)
    $sql = "SELECT COUNT(DISTINCT u.id) as count 
            FROM users u 
            WHERE u.role = 'student' 
            $deptCondition";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed for total students: " . $conn->error);
    }
    if ($department !== 'all') {
        $stmt->bind_param('s', $department);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $totalStudents = $result->fetch_assoc()['count'] ?? 0;
    $stmt->close();
    
    // Total hours logged from ojt_entries within date range
    $sql = "SELECT COALESCE(SUM(e.hours_spent), 0) as total_hours 
            FROM ojt_entries e 
            INNER JOIN users u ON e.user_id = u.id
            WHERE e.entry_date BETWEEN ? AND ? 
            AND u.role = 'student'
            $deptCondition";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed for total hours: " . $conn->error);
    }
    if ($department !== 'all') {
        $stmt->bind_param('sss', $startDate, $endDate, $department);
    } else {
        $stmt->bind_param('ss', $startDate, $endDate);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $totalHours = floatval($result->fetch_assoc()['total_hours'] ?? 0);
    $stmt->close();
    
    // Total entries within date range
    $sql = "SELECT COUNT(e.id) as count 
            FROM ojt_entries e
            INNER JOIN users u ON e.user_id = u.id
            WHERE e.entry_date BETWEEN ? AND ? 
            AND u.role = 'student'
            $deptCondition";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed for total entries: " . $conn->error);
    }
    if ($department !== 'all') {
        $stmt->bind_param('sss', $startDate, $endDate, $department);
    } else {
        $stmt->bind_param('ss', $startDate, $endDate);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $totalEntries = intval($result->fetch_assoc()['count'] ?? 0);
    $stmt->close();
    
    // Task breakdown - count all tasks for students
    $sql = "SELECT 
                SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN t.status = 'in-progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN t.status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN t.due_date < CURDATE() AND t.status != 'completed' THEN 1 ELSE 0 END) as overdue
            FROM tasks t
            LEFT JOIN users u ON t.assignee_id = u.id AND t.assignee_type = 'student'
            WHERE t.assignee_type = 'student' $deptCondition";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed for task breakdown: " . $conn->error);
    }
    if ($department !== 'all') {
        $stmt->bind_param('s', $department);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $taskData = $result->fetch_assoc();
    $stmt->close();
    
    // Calculate average hours per student
    $avgHoursPerStudent = $totalStudents > 0 ? round($totalHours / $totalStudents, 1) : 0;
    
    return [
        'total_students' => $totalStudents,
        'total_hours' => $totalHours,
        'total_entries' => $totalEntries,
        'avg_hours_per_student' => $avgHoursPerStudent,
        'task_breakdown' => [
            'completed' => intval($taskData['completed'] ?? 0),
            'in_progress' => intval($taskData['in_progress'] ?? 0),
            'pending' => intval($taskData['pending'] ?? 0),
            'overdue' => intval($taskData['overdue'] ?? 0)
        ]
    ];
}

/**
 * Generate Hours Trend Chart Data
 */
function generateHoursTrend($conn, $startDate, $endDate, $department) {
    $deptCondition = $department !== 'all' ? "AND u.department = ?" : "";
    
    $sql = "SELECT 
                DATE(e.entry_date) as date,
                SUM(e.hours_spent) as hours
            FROM ojt_entries e
            INNER JOIN users u ON e.user_id = u.id
            WHERE e.entry_date BETWEEN ? AND ? 
            AND u.role = 'student'
            $deptCondition
            GROUP BY DATE(e.entry_date)
            ORDER BY date ASC";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed for hours trend: " . $conn->error);
    }
    
    if ($department !== 'all') {
        $stmt->bind_param('sss', $startDate, $endDate, $department);
    } else {
        $stmt->bind_param('ss', $startDate, $endDate);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $trend = [];
    while ($row = $result->fetch_assoc()) {
        $trend[] = [
            'date' => $row['date'],
            'hours' => floatval($row['hours'])
        ];
    }
    $stmt->close();
    
    return $trend;
}

/**
 * Generate Student Performance Report - FIXED VERSION
 */
function generateStudentPerformanceReport($conn, $startDate, $endDate, $department) {
    $deptCondition = $department !== 'all' ? "AND u.department = ?" : "";
    
    $sql = "SELECT 
                u.id,
                u.student_id,
                u.name,
                COALESCE(u.department, 'Not Set') as department,
                COALESCE(SUM(e.hours_spent), 0) as total_hours,
                COUNT(DISTINCT e.id) as total_entries,
                (SELECT COUNT(*) FROM tasks WHERE assignee_id = u.id AND assignee_type = 'student') as total_tasks,
                (SELECT COUNT(*) FROM tasks WHERE assignee_id = u.id AND assignee_type = 'student' AND status = 'completed') as completed_tasks
            FROM users u
            LEFT JOIN ojt_entries e ON u.id = e.user_id AND e.entry_date BETWEEN ? AND ?
            WHERE u.role = 'student' $deptCondition
            GROUP BY u.id, u.student_id, u.name, u.department
            ORDER BY total_hours DESC
            LIMIT 50";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed for student performance: " . $conn->error);
    }
    
    if ($department !== 'all') {
        $stmt->bind_param('sss', $startDate, $endDate, $department);
    } else {
        $stmt->bind_param('ss', $startDate, $endDate);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $students = [];
    while ($row = $result->fetch_assoc()) {
        $totalTasks = intval($row['total_tasks']);
        $completedTasks = intval($row['completed_tasks']);
        $completionRate = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0;
        
        // Calculate rating based on hours and completion rate
        $hoursScore = min(floatval($row['total_hours']) / 10, 5); // Max 5 points for hours
        $completionScore = ($completionRate / 100) * 5; // Max 5 points for completion
        $rating = min(round($hoursScore + $completionScore, 1), 10);
        
        $students[] = [
            'id' => $row['id'],
            'student_id' => $row['student_id'] ?? 'N/A',
            'name' => $row['name'],
            'department' => $row['department'],
            'total_hours' => floatval($row['total_hours']),
            'total_entries' => intval($row['total_entries']),
            'total_tasks' => $totalTasks,
            'completed_tasks' => $completedTasks,
            'completion_rate' => $completionRate,
            'rating' => $rating
        ];
    }
    $stmt->close();
    
    return $students;
}

/**
 * Generate Task Summary Report - FIXED VERSION
 */
function generateTaskSummaryReport($conn, $startDate, $endDate, $department) {
    $deptCondition = $department !== 'all' ? "AND u.department = ?" : "";
    
    $sql = "SELECT 
                t.id,
                t.title,
                COALESCE(t.description, '') as description,
                t.status,
                COALESCE(t.priority, 'medium') as priority,
                t.due_date,
                u.name as assigned_to,
                COALESCE(u.student_id, 'N/A') as student_id,
                COALESCE(u.department, 'Not Set') as department,
                t.created_at,
                t.completed_at,
                COALESCE(t.actual_hours, 0) as actual_hours,
                COALESCE(t.progress, 0) as progress
            FROM tasks t
            LEFT JOIN users u ON t.assignee_id = u.id AND t.assignee_type = 'student'
            WHERE t.created_at BETWEEN ? AND ? 
            AND t.assignee_type = 'student'
            $deptCondition
            ORDER BY t.created_at DESC
            LIMIT 100";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed for task summary: " . $conn->error);
    }
    
    if ($department !== 'all') {
        $stmt->bind_param('sss', $startDate, $endDate, $department);
    } else {
        $stmt->bind_param('ss', $startDate, $endDate);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $tasks = [];
    while ($row = $result->fetch_assoc()) {
        $tasks[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'status' => $row['status'],
            'priority' => $row['priority'],
            'due_date' => $row['due_date'],
            'assigned_to' => $row['assigned_to'] ?? 'Unassigned',
            'student_id' => $row['student_id'],
            'department' => $row['department'],
            'created_at' => $row['created_at'],
            'completed_at' => $row['completed_at'],
            'actual_hours' => floatval($row['actual_hours']),
            'progress' => intval($row['progress'])
        ];
    }
    $stmt->close();
    
    return $tasks;
}

/**
 * Generate Attendance Report - FIXED VERSION
 */
function generateAttendanceReport($conn, $startDate, $endDate, $department) {
    $deptCondition = $department !== 'all' ? "AND u.department = ?" : "";
    
    // Calculate working days
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);
    $interval = $start->diff($end);
    $workingDays = $interval->days + 1;
    
    $sql = "SELECT 
                u.id,
                COALESCE(u.student_id, 'N/A') as student_id,
                u.name,
                COALESCE(u.department, 'Not Set') as department,
                COUNT(DISTINCT e.entry_date) as days_present,
                COALESCE(SUM(e.hours_spent), 0) as total_hours
            FROM users u
            LEFT JOIN ojt_entries e ON u.id = e.user_id AND e.entry_date BETWEEN ? AND ?
            WHERE u.role = 'student' $deptCondition
            GROUP BY u.id, u.student_id, u.name, u.department
            ORDER BY days_present DESC";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed for attendance: " . $conn->error);
    }
    
    if ($department !== 'all') {
        $stmt->bind_param('sss', $startDate, $endDate, $department);
    } else {
        $stmt->bind_param('ss', $startDate, $endDate);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $attendance = [];
    while ($row = $result->fetch_assoc()) {
        $daysPresent = intval($row['days_present']);
        $attendance[] = [
            'id' => $row['id'],
            'student_id' => $row['student_id'],
            'name' => $row['name'],
            'department' => $row['department'],
            'days_present' => $daysPresent,
            'total_hours' => floatval($row['total_hours']),
            'attendance_rate' => $workingDays > 0 ? round(($daysPresent / $workingDays) * 100, 1) : 0
        ];
    }
    $stmt->close();
    
    return $attendance;
}

/**
 * Generate Time Tracking Report - FIXED VERSION
 */
function generateTimeTrackingReport($conn, $startDate, $endDate, $department) {
    $deptCondition = $department !== 'all' ? "AND u.department = ?" : "";
    
    $sql = "SELECT 
                e.entry_date,
                u.name,
                COALESCE(u.student_id, 'N/A') as student_id,
                COALESCE(u.department, 'Not Set') as department,
                e.hours_spent,
                COALESCE(e.description, '') as activities,
                e.status
            FROM ojt_entries e
            INNER JOIN users u ON e.user_id = u.id
            WHERE e.entry_date BETWEEN ? AND ? 
            AND u.role = 'student'
            $deptCondition
            ORDER BY e.entry_date DESC, u.name ASC
            LIMIT 200";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed for time tracking: " . $conn->error);
    }
    
    if ($department !== 'all') {
        $stmt->bind_param('sss', $startDate, $endDate, $department);
    } else {
        $stmt->bind_param('ss', $startDate, $endDate);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $entries = [];
    while ($row = $result->fetch_assoc()) {
        $entries[] = [
            'entry_date' => $row['entry_date'],
            'name' => $row['name'] ?? 'Unknown',
            'student_id' => $row['student_id'],
            'department' => $row['department'],
            'hours_rendered' => floatval($row['hours_spent']),
            'activities' => $row['activities'],
            'status' => $row['status']
        ];
    }
    $stmt->close();
    
    return $entries;
}