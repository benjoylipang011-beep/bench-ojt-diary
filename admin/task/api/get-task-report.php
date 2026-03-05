<?php
require_once __DIR__ . '/../../../includes/session.php';
requireAdmin();
require_once __DIR__ . '/../../../config/database.php';

header('Content-Type: application/json');

// Get filter parameters
$date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$status = $_GET['status'] ?? 'all';
$priority = $_GET['priority'] ?? 'all';
$assignee = $_GET['assignee'] ?? 'all';

try {
    $conn = getDBConnection();
    
    // Build WHERE clause
    $whereConditions = [];
    $params = [];
    $types = '';
    
    // Date range filter
    $whereConditions[] = "DATE(t.created_at) BETWEEN ? AND ?";
    $params[] = $date_from;
    $params[] = $date_to;
    $types .= 'ss';
    
    // Status filter
    if ($status !== 'all') {
        $whereConditions[] = "t.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    // Priority filter
    if ($priority !== 'all') {
        $whereConditions[] = "t.priority = ?";
        $params[] = $priority;
        $types .= 's';
    }
    
    // Assignee filter
    if ($assignee !== 'all') {
        $whereConditions[] = "t.assignee_id = ?";
        $params[] = $assignee;
        $types .= 'i';
    }
    
    $whereClause = $whereConditions ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Get task data
    $query = "
        SELECT 
            t.*,
            u.name as assignee_name,
            u.email as assignee_email,
            u.profile_picture as assignee_photo,
            a.name as assigned_by_name
        FROM tasks t
        LEFT JOIN users u ON t.assignee_id = u.id
        LEFT JOIN admins a ON t.assigned_by = a.id
        $whereClause
        ORDER BY t.created_at DESC
    ";
    
    $stmt = $conn->prepare($query);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $tasks = $result->fetch_all(MYSQLI_ASSOC);
    
    // Get statistics
    $statsQuery = "
        SELECT 
            COUNT(*) as total_tasks,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
            ROUND(AVG(actual_hours), 1) as avg_completion_time,
            ROUND(
                (SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) * 100.0) / 
                NULLIF(COUNT(*), 0), 2
            ) as completion_rate
        FROM tasks
        $whereClause
    ";
    
    $stmt = $conn->prepare($statsQuery);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $statsResult = $stmt->get_result();
    $stats = $statsResult->fetch_assoc();
    
    // Get top performer
    $performerQuery = "
        SELECT 
            u.name,
            COUNT(*) as task_count,
            SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed_count,
            ROUND(
                (SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) * 100.0) / 
                NULLIF(COUNT(*), 0), 2
            ) as completion_rate
        FROM tasks t
        JOIN users u ON t.assignee_id = u.id
        $whereClause
        GROUP BY t.assignee_id
        ORDER BY completion_rate DESC
        LIMIT 1
    ";
    
    $stmt = $conn->prepare($performerQuery);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $performerResult = $stmt->get_result();
    $topPerformer = $performerResult->fetch_assoc();
    
    // Get chart data
    $chartQuery = "
        SELECT 
            status,
            priority,
            COUNT(*) as count
        FROM tasks
        $whereClause
        GROUP BY status, priority
    ";
    
    $stmt = $conn->prepare($chartQuery);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $chartResult = $stmt->get_result();
    $chartData = $chartResult->fetch_all(MYSQLI_ASSOC);
    
    // Process chart data
    $processedChartData = [
        'pending' => 0,
        'in_progress' => 0,
        'completed' => 0,
        'cancelled' => 0,
        'low' => 0,
        'medium' => 0,
        'high' => 0,
        'urgent' => 0
    ];
    
    foreach ($chartData as $row) {
        if (isset($processedChartData[$row['status']])) {
            $processedChartData[$row['status']] = $row['count'];
        }
        if (isset($processedChartData[$row['priority']])) {
            $processedChartData[$row['priority']] = $row['count'];
        }
    }
    
    // Calculate change from previous period
    $previousDateFrom = date('Y-m-d', strtotime($date_from . ' -30 days'));
    $previousDateTo = date('Y-m-d', strtotime($date_from . ' -1 day'));
    
    $prevStatsQuery = "
        SELECT COUNT(*) as total_tasks
        FROM tasks
        WHERE DATE(created_at) BETWEEN ? AND ?
    ";
    
    $stmt = $conn->prepare($prevStatsQuery);
    $stmt->bind_param('ss', $previousDateFrom, $previousDateTo);
    $stmt->execute();
    $prevResult = $stmt->get_result();
    $prevStats = $prevResult->fetch_assoc();
    
    $prevTotal = $prevStats['total_tasks'] ?? 0;
    $currentTotal = $stats['total_tasks'] ?? 0;
    
    if ($prevTotal > 0) {
        $changePercent = round((($currentTotal - $prevTotal) / $prevTotal) * 100, 2);
    } else {
        $changePercent = $currentTotal > 0 ? 100 : 0;
    }
    
    $stats['task_change'] = $changePercent;
    $stats['top_performer_name'] = $topPerformer['name'] ?? 'No data';
    $stats['top_performer_score'] = $topPerformer['completion_rate'] ?? 0;
    
    $response = [
        'success' => true,
        'data' => $tasks,
        'total' => count($tasks),
        'stats' => $stats,
        'chartData' => $processedChartData,
        'filters' => [
            'date_from' => $date_from,
            'date_to' => $date_to,
            'status' => $status,
            'priority' => $priority,
            'assignee' => $assignee
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to generate report: ' . $e->getMessage()
    ]);
} 