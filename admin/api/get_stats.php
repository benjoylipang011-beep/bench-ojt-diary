<?php
// get_stats.php - Real-time stats API
require_once '../../includes/session.php';
requireAdmin();

header('Content-Type: application/json');

try {
    require_once '../../config/database.php';
    $conn = getDBConnection();
    
    // Get all stats in single query
    $query = "
        SELECT 
            (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) as total_users,
            (SELECT COUNT(DISTINCT user_id) FROM activity_log WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as active_users,
            (SELECT COUNT(*) FROM ojt_entries WHERE status != 'deleted') as total_entries,
            (SELECT COALESCE(SUM(total_hours), 0) FROM ojt_entries WHERE status = 'approved') as completed_hours,
            (SELECT COUNT(*) FROM ojt_entries WHERE status = 'pending') as pending_entries
    ";
    
    $result = $conn->query($query);
    $stats = $result->fetch_assoc();
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'total_users' => $stats['total_users'],
        'active_users' => $stats['active_users'],
        'total_entries' => $stats['total_entries'],
        'completed_hours' => $stats['completed_hours'],
        'pending_entries' => $stats['pending_entries']
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch stats'
    ]);
}
?>