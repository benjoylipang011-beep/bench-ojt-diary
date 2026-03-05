<?php
/**
 * Get Activity Data for Charts
 * Supports OJT entries and tasks data for activity chart
 * Location: bench_ojt_journey/admin/get_activity_data.php
 */

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Include configuration
require_once '../config/database.php';
require_once '../includes/session.php';

// Check if user is admin
requireAdmin();

$conn = getDBConnection();
if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit();
}

$type = $_GET['type'] ?? 'ojt';
$start = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
$days = intval($_GET['days'] ?? 30);

try {
    $data = [];
    
    if ($type === 'ojt') {
        // Get OJT entries data
        $stmt = $conn->prepare("
            SELECT DATE(created_at) as date, COUNT(*) as count
            FROM ojt_entries
            WHERE created_at >= ? 
            AND created_at < DATE_ADD(?, INTERVAL ? DAY)
            AND status != 'deleted'
            GROUP BY DATE(created_at)
        ");
        $stmt->bind_param("ssi", $start, $start, $days);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $data[$row['date']] = intval($row['count']);
        }
        $stmt->close();
        
    } elseif ($type === 'tasks') {
        // Get tasks data
        $admin_id = $_SESSION['admin_id'] ?? 0;
        $stmt = $conn->prepare("
            SELECT DATE(created_at) as date, COUNT(*) as count
            FROM tasks
            WHERE created_at >= ? 
            AND created_at < DATE_ADD(?, INTERVAL ? DAY)
            AND assigned_by = ?
            GROUP BY DATE(created_at)
        ");
        $stmt->bind_param("ssii", $start, $start, $days, $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $data[$row['date']] = intval($row['count']);
        }
        $stmt->close();
    }
    
    echo json_encode($data);
    
} catch (Exception $e) {
    error_log("get_activity_data.php error: " . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
} finally {
    $conn->close();
}