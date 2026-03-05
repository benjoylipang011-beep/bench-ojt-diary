<?php
session_start();
require_once '../config/config.php';

if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$pdo = getPDOConnection();
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$response = [
    'success' => true,
    'user_role' => $role,
    'timestamp' => date('Y-m-d H:i:s')
];

try {
    if ($role === 'admin') {
        // Admin Dashboard Data
        $response['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $response['total_students'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
        $response['total_admins'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        
        // Diary Entries
        $response['total_diary_entries'] = $pdo->query("SELECT COUNT(*) FROM diary_entries")->fetchColumn();
        $response['pending_diary_entries'] = $pdo->query("SELECT COUNT(*) FROM diary_entries WHERE status = 'pending'")->fetchColumn();
        $response['approved_diary_entries'] = $pdo->query("SELECT COUNT(*) FROM diary_entries WHERE status = 'approved'")->fetchColumn();
        $response['rejected_diary_entries'] = $pdo->query("SELECT COUNT(*) FROM diary_entries WHERE status = 'rejected'")->fetchColumn();
        
        // OJT Entries
        $response['total_ojt_entries'] = $pdo->query("SELECT COUNT(*) FROM ojt_entries")->fetchColumn();
        $response['pending_ojt_entries'] = $pdo->query("SELECT COUNT(*) FROM ojt_entries WHERE status = 'pending'")->fetchColumn();
        $response['inprogress_ojt_entries'] = $pdo->query("SELECT COUNT(*) FROM ojt_entries WHERE status = 'in_progress'")->fetchColumn();
        $response['completed_ojt_entries'] = $pdo->query("SELECT COUNT(*) FROM ojt_entries WHERE status = 'completed'")->fetchColumn();
        
        // Recent Activities
        $stmt = $pdo->query("
            SELECT 'diary' as type, d.title, d.entry_date, d.status, d.hours_worked, u.name 
            FROM diary_entries d 
            JOIN users u ON d.user_id = u.id 
            ORDER BY d.created_at DESC 
            LIMIT 5
        ");
        $response['recent_diary_entries'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->query("
            SELECT 'ojt' as type, o.title, o.entry_date, o.status, o.hours_spent, u.name 
            FROM ojt_entries o 
            JOIN users u ON o.user_id = u.id 
            ORDER BY o.created_at DESC 
            LIMIT 5
        ");
        $response['recent_ojt_entries'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Stats for charts
        $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM diary_entries GROUP BY status");
        $response['diary_stats'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM ojt_entries GROUP BY status");
        $response['ojt_stats'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Total hours across all approved diary entries and completed OJT entries
        $diaryHours = $pdo->query("SELECT SUM(hours_worked) FROM diary_entries WHERE status = 'approved'")->fetchColumn() ?: 0;
        $ojtHours = $pdo->query("SELECT SUM(hours_spent) FROM ojt_entries WHERE status = 'completed'")->fetchColumn() ?: 0;
        $response['total_hours_worked'] = (float)$diaryHours + (float)$ojtHours;
        
        // Weekly data for charts
        $response['weekly_hours'] = [
            'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            'data' => [8, 12, 6, 9, 7, 0, 0] // Example data
        ];
        
    } else {
        // Student Dashboard Data
        $stmt = $pdo->prepare("SELECT ojt_hours FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $userOjtHours = $stmt->fetchColumn();
        $response['ojt_hours_required'] = (int)$userOjtHours;
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM diary_entries WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $response['total_diary_entries'] = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM diary_entries WHERE user_id = ? AND status = 'pending'");
        $stmt->execute([$user_id]);
        $response['pending_diary_entries'] = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM diary_entries WHERE user_id = ? AND status = 'approved'");
        $stmt->execute([$user_id]);
        $response['approved_diary_entries'] = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM diary_entries WHERE user_id = ? AND status = 'rejected'");
        $stmt->execute([$user_id]);
        $response['rejected_diary_entries'] = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM ojt_entries WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $response['total_ojt_entries'] = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM ojt_entries WHERE user_id = ? AND status = 'pending'");
        $stmt->execute([$user_id]);
        $response['pending_ojt_entries'] = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM ojt_entries WHERE user_id = ? AND status = 'in_progress'");
        $stmt->execute([$user_id]);
        $response['inprogress_ojt_entries'] = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM ojt_entries WHERE user_id = ? AND status = 'completed'");
        $stmt->execute([$user_id]);
        $response['completed_ojt_entries'] = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("
            SELECT 'diary' as type, title, entry_date, status, hours_worked 
            FROM diary_entries 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$user_id]);
        $response['recent_diary_entries'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("
            SELECT 'ojt' as type, title, entry_date, status, hours_spent 
            FROM ojt_entries 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$user_id]);
        $response['recent_ojt_entries'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM diary_entries WHERE user_id = ? GROUP BY status");
        $stmt->execute([$user_id]);
        $response['diary_stats'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM ojt_entries WHERE user_id = ? GROUP BY status");
        $stmt->execute([$user_id]);
        $response['ojt_stats'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Total hours from attendance — uses the exact same query as reports.php
        // so Dashboard and Reports always show the same number.
        $stmt = $pdo->prepare("
            SELECT ROUND(
                COALESCE(SUM(TIMESTAMPDIFF(MINUTE,
                    CASE WHEN TIME(check_in) = '00:00:00' AND lunch_in IS NOT NULL
                         THEN lunch_in ELSE check_in END,
                    check_out)), 0) / 60, 2
            ) as total_hours
            FROM attendance
            WHERE user_id = ?
              AND check_out IS NOT NULL
              AND status NOT IN ('absent')
              AND (notes IS NULL OR notes NOT IN ('__holiday__', '__suspended__'))
        ");
        $stmt->execute([$user_id]);
        $response['total_hours_worked'] = (float)($stmt->fetchColumn() ?: 0);
        
        // Weekly hours from attendance (same filter as reports.php)
        $stmt = $pdo->prepare("
            SELECT
                DAYOFWEEK(DATE(check_in)) AS day_of_week,
                ROUND(
                    COALESCE(SUM(TIMESTAMPDIFF(MINUTE,
                        CASE WHEN TIME(check_in) = '00:00:00' AND lunch_in IS NOT NULL
                             THEN lunch_in ELSE check_in END,
                        check_out)), 0) / 60, 2
                ) AS hours
            FROM attendance
            WHERE user_id = ?
              AND DATE(check_in) BETWEEN
                  DATE_SUB(CURDATE(), INTERVAL (WEEKDAY(CURDATE())) DAY)
                  AND DATE_ADD(DATE_SUB(CURDATE(), INTERVAL (WEEKDAY(CURDATE())) DAY), INTERVAL 6 DAY)
              AND check_out IS NOT NULL
              AND status NOT IN ('absent')
              AND (notes IS NULL OR notes NOT IN ('__holiday__', '__suspended__'))
            GROUP BY DAYOFWEEK(DATE(check_in))
        ");
        $stmt->execute([$user_id]);
        $weeklyAttendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // MySQL DAYOFWEEK: 1=Sun, 2=Mon … 7=Sat → map to Mon–Sun index 0–6
        $dayMap = [2 => 0, 3 => 1, 4 => 2, 5 => 3, 6 => 4, 7 => 5, 1 => 6];
        $weeklyData = [0, 0, 0, 0, 0, 0, 0];
        foreach ($weeklyAttendance as $row) {
            $idx = $dayMap[$row['day_of_week']] ?? null;
            if ($idx !== null) {
                $weeklyData[$idx] = (float)$row['hours'];
            }
        }

        $response['weekly_hours'] = [
            'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            'data'   => $weeklyData
        ];
    }
    
    $totalHours = $response['total_hours_worked'] ?? 0;
    $ojtHoursRequired = $response['ojt_hours_required'] ?? 1; // Use 1 as minimum to avoid division by zero
    $response['progress_percentage'] = min(100, round(($totalHours / $ojtHoursRequired) * 100));
    $response['days_remaining'] = max(0, ceil(($ojtHoursRequired - $totalHours) / 8));
    
    $response['user_name'] = $_SESSION['name'] ?? 'User';
    $response['user_email'] = $_SESSION['email'] ?? '';
    
    header('Content-Type: application/json');
    echo json_encode($response);
    
} catch (PDOException $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>