<?php
/**
 * Real-time Statistics API (FIXED VERSION)
 * Provides live data for the admin dashboard
 * Location: bench_ojt_journey/admin/api/realtime_stats.php
 */

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Include configuration - paths from admin/api/ folder
$config_path = __DIR__ . '/../../config/database.php';
$session_path = __DIR__ . '/../../includes/session.php';

if (!file_exists($config_path)) {
    echo json_encode(['success' => false, 'error' => 'Configuration file not found at: ' . $config_path]);
    exit();
}

require_once $config_path;

// Session handling
if (file_exists($session_path)) {
    require_once $session_path;
    requireAdmin();
} else {
    // Fallback session check
    session_start();
    if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized - No session']);
        exit();
    }
    
    // Check role if available
    if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
        echo json_encode(['success' => false, 'error' => 'Unauthorized - Not admin']);
        exit();
    }
}

$conn = getDBConnection();
if (!$conn) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit();
}

$type = isset($_GET['type']) ? $_GET['type'] : 'stats';

try {
    switch ($type) {
        case 'stats':
            echo json_encode(getDashboardStats($conn));
            break;
        
        case 'activities':
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            echo json_encode(getRecentActivities($conn, $limit));
            break;
        
        case 'recent_users':
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            echo json_encode(getRecentUsers($conn, $limit));
            break;
        
        case 'pending_approvals':
            echo json_encode(getPendingApprovals($conn));
            break;
        
        case 'system_status':
            echo json_encode(getSystemStatus($conn));
            break;
        
        case 'hours_distribution':
            echo json_encode(getHoursDistribution($conn));
            break;
        
        case 'user_activity_overview':
            $days = isset($_GET['days']) ? intval($_GET['days']) : 7;
            echo json_encode(getUserActivityOverview($conn, $days));
            break;
        
        case 'task_acceptance':
            $admin_id = $_SESSION['admin_id'] ?? 0;
            echo json_encode(getTaskAcceptanceStats($conn, $admin_id));
            break;
        
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid type: ' . $type]);
    }
} catch (Exception $e) {
    error_log("realtime_stats.php error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'An error occurred: ' . $e->getMessage()]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

/**
 * Get Dashboard Statistics (COMPLETED HOURS REMOVED)
 */
function getDashboardStats($conn) {
    $stats = [];
    
    try {
        // Total Users
        $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE deleted_at IS NULL");
        $stats['total_users'] = $result ? $result->fetch_assoc()['count'] : 0;
        
        // New Users Today
        $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE() AND deleted_at IS NULL");
        $stats['new_users_today'] = $result ? $result->fetch_assoc()['count'] : 0;
        
        // Active Users (logged in last 30 days)
        $result = $conn->query("SELECT COUNT(DISTINCT user_id) as count FROM attendance WHERE check_in >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        if ($result && $result->num_rows > 0) {
            $stats['active_users'] = $result->fetch_assoc()['count'];
        } else {
            // Fallback: count users with recent entries
            $result = $conn->query("SELECT COUNT(DISTINCT user_id) as count FROM ojt_entries WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND status != 'deleted'");
            $stats['active_users'] = $result ? $result->fetch_assoc()['count'] : 0;
        }
        
        // Total OJT Entries (exclude deleted)
        $result = $conn->query("SELECT COUNT(*) as count FROM ojt_entries WHERE status != 'deleted'");
        $stats['total_entries'] = $result ? $result->fetch_assoc()['count'] : 0;
        
        // New Entries Today
        $result = $conn->query("SELECT COUNT(*) as count FROM ojt_entries WHERE DATE(created_at) = CURDATE() AND status != 'deleted'");
        $stats['new_entries_today'] = $result ? $result->fetch_assoc()['count'] : 0;
        
        // Pending Entries
        $result = $conn->query("SELECT COUNT(*) as count FROM ojt_entries WHERE status = 'pending'");
        $stats['pending_entries'] = $result ? $result->fetch_assoc()['count'] : 0;
        
        // Total Tasks
        $result = $conn->query("SELECT COUNT(*) as count FROM tasks");
        $stats['total_tasks'] = $result ? $result->fetch_assoc()['count'] : 0;
        
        // Active Tasks
        $result = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'in_progress'");
        $stats['active_tasks'] = $result ? $result->fetch_assoc()['count'] : 0;
        
    } catch (Exception $e) {
        error_log("getDashboardStats error: " . $e->getMessage());
    }
    
    return [
        'success' => true,
        'stats' => $stats,
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

/**
 * Get Task Acceptance Statistics (NEW FUNCTION)
 */
function getTaskAcceptanceStats($conn, $admin_id) {
    try {
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_tasks,
                SUM(CASE WHEN accepted_status = 'accepted' THEN 1 ELSE 0 END) as accepted,
                SUM(CASE WHEN accepted_status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                SUM(CASE WHEN accepted_status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN accepted_status = 'pending' AND TIMESTAMPDIFF(HOUR, created_at, NOW()) > 48 THEN 1 ELSE 0 END) as overdue
            FROM tasks
            WHERE assigned_by = ?
        ");
        
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $task_stats = $result->fetch_assoc();
        $stmt->close();
        
        $total = $task_stats['total_tasks'] ?? 0;
        $accepted = $task_stats['accepted'] ?? 0;
        $rejected = $task_stats['rejected'] ?? 0;
        $pending = $task_stats['pending'] ?? 0;
        $overdue = $task_stats['overdue'] ?? 0;
        
        $acceptance_rate = 0;
        if ($total > 0) {
            $acceptance_rate = round(($accepted / $total) * 100, 1);
        }
        
        return [
            'success' => true,
            'total_tasks' => $total,
            'accepted_tasks' => $accepted,
            'rejected_tasks' => $rejected,
            'pending_tasks' => $pending,
            'overdue_tasks' => $overdue,
            'acceptance_rate' => $acceptance_rate
        ];
    } catch (Exception $e) {
        error_log("getTaskAcceptanceStats error: " . $e->getMessage());
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Get Recent Activities (FIXED FOR TASK ACCEPTANCE)
 */
function getRecentActivities($conn, $limit = 10) {
    $activities = [];
    
    try {
        // Get task acceptance/rejection activities
        $stmt = $conn->prepare("
            SELECT 
                t.id,
                t.title,
                t.accepted_status,
                t.accepted_at,
                t.created_at,
                u.name as user_name,
                u.email as user_email,
                'task' as type
            FROM tasks t
            LEFT JOIN users u ON t.assignee_id = u.id
            WHERE t.accepted_status IN ('accepted', 'rejected')
            AND t.accepted_at IS NOT NULL
            ORDER BY t.accepted_at DESC 
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $action = $row['accepted_status'] == 'accepted' ? 'accepted task' : 'rejected task';
            $activities[] = [
                'id' => $row['id'],
                'user_name' => $row['user_name'] ?? 'Unknown',
                'user_email' => $row['user_email'] ?? '',
                'user_type' => 'task',
                'action' => $action,
                'description' => $row['title'],
                'time' => $row['accepted_at'],
                'time_ago' => time_elapsed_string($row['accepted_at'])
            ];
        }
        $stmt->close();
        
        // Get pending task responses
        $stmt = $conn->prepare("
            SELECT 
                t.id,
                t.title,
                t.created_at,
                u.name as user_name,
                TIMESTAMPDIFF(HOUR, t.created_at, NOW()) as hours_pending
            FROM tasks t
            LEFT JOIN users u ON t.assignee_id = u.id
            WHERE t.accepted_status = 'pending'
            ORDER BY t.created_at DESC 
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $hours = $row['hours_pending'] ?? 0;
            $status = $hours > 48 ? 'overdue' : 'pending';
            $activities[] = [
                'id' => $row['id'],
                'user_name' => $row['user_name'] ?? 'Unknown',
                'user_email' => '',
                'user_type' => 'pending_task',
                'action' => 'pending task response',
                'description' => $row['title'] . ' (' . $status . ')',
                'time' => $row['created_at'],
                'time_ago' => time_elapsed_string($row['created_at'])
            ];
        }
        $stmt->close();
        
    } catch (Exception $e) {
        error_log("getRecentActivities error: " . $e->getMessage());
    }
    
    // Sort by time
    usort($activities, function($a, $b) {
        return strtotime($b['time']) - strtotime($a['time']);
    });
    
    // Take only the requested limit
    $activities = array_slice($activities, 0, $limit);
    
    return [
        'success' => true,
        'activities' => $activities,
        'count' => count($activities)
    ];
}

/**
 * Get Recent Users
 */
function getRecentUsers($conn, $limit = 10) {
    try {
        $stmt = $conn->prepare("
            SELECT 
                id,
                name,
                email,
                student_id,
                department,
                created_at
            FROM users
            WHERE deleted_at IS NULL
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'email' => $row['email'],
                'student_id' => $row['student_id'] ?? 'N/A',
                'department' => $row['department'] ?? 'N/A',
                'created_at' => $row['created_at'],
                'time_ago' => time_elapsed_string($row['created_at'])
            ];
        }
        $stmt->close();
        
        return [
            'success' => true,
            'users' => $users,
            'count' => count($users)
        ];
    } catch (Exception $e) {
        error_log("getRecentUsers error: " . $e->getMessage());
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Get Pending Approvals
 */
function getPendingApprovals($conn) {
    try {
        $result = $conn->query("
            SELECT 
                oe.entry_id,
                oe.title,
                oe.created_at,
                u.name as user_name
            FROM ojt_entries oe
            LEFT JOIN users u ON oe.user_id = u.id
            WHERE oe.status = 'pending'
            ORDER BY oe.created_at ASC
            LIMIT 10
        ");
        
        $pending = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $pending[] = [
                    'entry_id' => $row['entry_id'],
                    'title' => $row['title'],
                    'user_name' => $row['user_name'] ?? 'Unknown',
                    'created_at' => $row['created_at'],
                    'time_ago' => time_elapsed_string($row['created_at'])
                ];
            }
        }
        
        $result = $conn->query("SELECT COUNT(*) as count FROM ojt_entries WHERE status = 'pending'");
        $total = $result ? $result->fetch_assoc()['count'] : 0;
        
        return [
            'success' => true,
            'pending_count' => $total,
            'pending_items' => $pending
        ];
    } catch (Exception $e) {
        error_log("getPendingApprovals error: " . $e->getMessage());
        return [
            'success' => false,
            'error' => $e->getMessage(),
            'pending_count' => 0,
            'pending_items' => []
        ];
    }
}

/**
 * Get System Status
 */
function getSystemStatus($conn) {
    try {
        // Check database connection
        $db_status = $conn->ping() ? 'Online' : 'Offline';
        
        // Get memory usage
        $memory = memory_get_usage(true);
        $memory_usage = round($memory / 1024 / 1024, 2) . ' MB';
        
        // PHP version
        $php_version = phpversion();
        
        // Get database name
        $db_name = $conn->query("SELECT DATABASE() as name")->fetch_assoc()['name'];
        
        // Get database size
        $result = $conn->query("
            SELECT 
                ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
            FROM information_schema.TABLES
            WHERE table_schema = '$db_name'
        ");
        $db_size = $result->fetch_assoc()['size_mb'] . ' MB';
        
        // Count total records
        $total_records = 0;
        $tables = ['users', 'ojt_entries', 'tasks'];
        foreach ($tables as $table) {
            $tableCheck = $conn->query("SHOW TABLES LIKE '$table'");
            if ($tableCheck && $tableCheck->num_rows > 0) {
                $result = $conn->query("SELECT COUNT(*) as count FROM $table");
                if ($result) {
                    $total_records += $result->fetch_assoc()['count'];
                }
            }
        }
        
        return [
            'success' => true,
            'status' => [
                'database' => $db_status,
                'memory_usage' => $memory_usage,
                'php_version' => $php_version,
                'database_size' => $db_size,
                'total_records' => $total_records,
                'server_time' => date('Y-m-d H:i:s')
            ]
        ];
    } catch (Exception $e) {
        error_log("getSystemStatus error: " . $e->getMessage());
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Get Hours Distribution (REMOVED COMPLETED HOURS)
 */
function getHoursDistribution($conn) {
    try {
        // Get distribution by status
        $result = $conn->query("
            SELECT 
                status,
                COUNT(*) as count
            FROM ojt_entries
            WHERE status IN ('pending', 'approved', 'rejected', 'in_progress')
            GROUP BY status
        ");
        
        $distribution = [
            'pending' => ['count' => 0],
            'approved' => ['count' => 0],
            'rejected' => ['count' => 0],
            'in_progress' => ['count' => 0]
        ];
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $status = $row['status'];
                if (isset($distribution[$status])) {
                    $distribution[$status] = [
                        'count' => intval($row['count'])
                    ];
                }
            }
        }
        
        // Calculate totals
        $total_count = array_sum(array_column($distribution, 'count'));
        
        return [
            'success' => true,
            'distribution' => $distribution,
            'totals' => [
                'count' => $total_count
            ]
        ];
    } catch (Exception $e) {
        error_log("getHoursDistribution error: " . $e->getMessage());
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Get User Activity Overview (FIXED)
 */
function getUserActivityOverview($conn, $days = 7) {
    try {
        $stmt = $conn->prepare("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as entries,
                COUNT(DISTINCT user_id) as unique_users
            FROM ojt_entries
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                AND status != 'deleted'
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ");
        $stmt->bind_param("i", $days);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $activity = [];
        $labels = [];
        
        // Create array with all dates in range
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $labels[] = date('M d', strtotime($date));
            $activity[$date] = [
                'date' => $date,
                'entries' => 0,
                'unique_users' => 0
            ];
        }
        
        // Fill in actual data
        while ($row = $result->fetch_assoc()) {
            $date = $row['date'];
            if (isset($activity[$date])) {
                $activity[$date] = [
                    'date' => $date,
                    'entries' => intval($row['entries']),
                    'unique_users' => intval($row['unique_users'])
                ];
            }
        }
        $stmt->close();
        
        return [
            'success' => true,
            'days' => $days,
            'labels' => $labels,
            'activity' => array_values($activity)
        ];
    } catch (Exception $e) {
        error_log("getUserActivityOverview error: " . $e->getMessage());
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Helper function to calculate time elapsed
 */
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;
    
    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }
    
    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}