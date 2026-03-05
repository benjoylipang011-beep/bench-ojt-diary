<?php


header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
header('Content-Type: application/json');

require_once '../config/config.php';
require_login();

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';


if ($action !== 'refresh') {
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
    exit;
}

$report_type = $_GET['type'] ?? 'weekly';

// Default date range: from earliest record → today (matches reports.php behaviour)
if (isset($_GET['start_date']) && $_GET['start_date'] !== '') {
    $start_date = $_GET['start_date'];
} else {
    $earliest_stmt = $pdo->prepare("
        SELECT COALESCE(
            LEAST(
                COALESCE((SELECT MIN(DATE(check_in)) FROM attendance WHERE user_id = ? AND DATE(check_in) > '2000-01-01'), '9999-12-31'),
                COALESCE((SELECT MIN(entry_date)      FROM ojt_entries  WHERE user_id = ?),                                 '9999-12-31')
            ),
            DATE(NOW())
        ) as earliest_date
    ");
    $earliest_stmt->execute([$user_id, $user_id]);
    $earliest_row = $earliest_stmt->fetch();
    $start_date = $earliest_row['earliest_date'] ?? date('Y-01-01');
}
$end_date = isset($_GET['end_date']) && $_GET['end_date'] !== '' ? $_GET['end_date'] : date('Y-m-d');

try {
    
    $pdo->query("SET SESSION query_cache_type = OFF");
} catch (Exception $e) {
   
}


try {
    $data = [];
    
    switch ($report_type) {
        case 'weekly':
            $data = generateWeeklyReportAjax($pdo, $user_id, $start_date, $end_date);
            break;
            
        case 'monthly':
            $data = generateMonthlyReportAjax($pdo, $user_id, $start_date, $end_date);
            break;
            
        case 'progress':
            $data = generateProgressReportAjax($pdo, $user_id);
            break;
            
        case 'skills':
            $data = generateSkillsReportAjax($pdo, $user_id, $start_date, $end_date);
            break;
            
        case 'summary':
            $data = generateSummaryReportAjax($pdo, $user_id, $start_date, $end_date);
            break;
            
        default:
            $data = generateWeeklyReportAjax($pdo, $user_id, $start_date, $end_date);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $data,
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}



function generateWeeklyReportAjax($pdo, $user_id, $start_date, $end_date) {
    $data = [];
    
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(*) as total_entries,
            COALESCE(SUM(hours_spent), 0) as total_hours,
            COALESCE(AVG(hours_spent), 0) as avg_hours_per_day,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_entries,
            COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_entries,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_entries
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['summary'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
  
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            DATE(check_in) as date,
            TIME(check_in) as check_in_time,
            TIME(check_out) as check_out_time,
            TIME(lunch_out) as lunch_out_time,
            TIME(lunch_in)  as lunch_in_time,
            notes,
            status,
            CASE 
                WHEN check_out IS NOT NULL THEN 
                    TIMESTAMPDIFF(MINUTE, CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END, check_out)
                ELSE NULL
            END as duration_minutes
        FROM attendance 
        WHERE user_id = ? 
        AND DATE(check_in) BETWEEN ? AND ?
        ORDER BY check_in DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['attendance_data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
  
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            entry_date,
            title,
            description,
            hours_spent,
            supervisor,
            status
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        ORDER BY hours_spent DESC, entry_date DESC
    ");

    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['top_activities'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
 
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            entry_date,
            title,
            description,
            hours_spent,
            status
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        ORDER BY entry_date DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['entries'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return $data;
}

function generateMonthlyReportAjax($pdo, $user_id, $start_date, $end_date) {
    $data = [];
    
   
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(*) as total_entries,
            COALESCE(SUM(hours_spent), 0) as total_hours,
            COALESCE(AVG(hours_spent), 0) as avg_hours_per_day,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_entries
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['summary'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
  
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            WEEK(entry_date, 1) as week_num,
            COUNT(*) as entries,
            COALESCE(SUM(hours_spent), 0) as hours
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        GROUP BY WEEK(entry_date, 1)
        ORDER BY week_num
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['weekly_data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
   
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            entry_date,
            title,
            description,
            hours_spent,
            supervisor,
            status
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        ORDER BY hours_spent DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['top_activities'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
  
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE *
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        ORDER BY entry_date DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['entries'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            DATE(check_in) as date,
            TIME(check_in) as check_in_time,
            TIME(check_out) as check_out_time,
            TIME(lunch_out) as lunch_out_time,
            TIME(lunch_in)  as lunch_in_time,
            notes,
            status,
            TIMESTAMPDIFF(MINUTE, CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END, check_out) as duration_minutes
        FROM attendance 
        WHERE user_id = ? 
        AND DATE(check_in) BETWEEN ? AND ?
        ORDER BY check_in DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['attendance_data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return $data;
}

function generateProgressReportAjax($pdo, $user_id) {
    $data = [];
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(*) as total_entries,
            COALESCE(SUM(hours_spent), 0) as total_hours,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_entries
        FROM ojt_entries 
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $data['summary'] = $stmt->fetch(PDO::FETCH_ASSOC);
   
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            DATE_FORMAT(entry_date, '%Y-%m') as month,
            COUNT(*) as entries,
            COALESCE(SUM(hours_spent), 0) as hours
        FROM ojt_entries 
        WHERE user_id = ?
        GROUP BY DATE_FORMAT(entry_date, '%Y-%m')
        ORDER BY month DESC
        LIMIT 12
    ");
    
    $stmt->execute([$user_id]);
    $data['monthly_progress'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE *
        FROM ojt_entries 
        WHERE user_id = ?
        ORDER BY entry_date DESC
    ");
    $stmt->execute([$user_id]);
    $data['entries'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return $data;
}

function generateSkillsReportAjax($pdo, $user_id, $start_date, $end_date) {
    $data = [];
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(DISTINCT skill_name) as total_skills,
            COALESCE(AVG(proficiency_level), 0) as avg_proficiency
        FROM user_skills 
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $data['summary'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
  
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            skill_name,
            proficiency_level,
            acquired_date,
            notes
        FROM user_skills 
        WHERE user_id = ?
        ORDER BY proficiency_level DESC, acquired_date DESC
    ");
    $stmt->execute([$user_id]);
    $data['skills'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            entry_date,
            title,
            description,
            hours_spent,
            status
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        ORDER BY entry_date DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['entries'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return $data;
}

function generateSummaryReportAjax($pdo, $user_id, $start_date, $end_date) {
    $data = [];
    
  
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(*) as total_entries,
            COALESCE(SUM(hours_spent), 0) as total_hours,
            COALESCE(AVG(hours_spent), 0) as avg_hours_per_day,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_entries,
            COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_entries,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_entries
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['summary'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(*) as total_days,
            COUNT(CASE WHEN status = 'present' THEN 1 END) as present_days,
            COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_days,
            COUNT(CASE WHEN status = 'late' THEN 1 END) as late_days
        FROM attendance 
        WHERE user_id = ? 
        AND DATE(check_in) BETWEEN ? AND ?
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['attendance_summary'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
 
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            entry_date,
            title,
            description,
            hours_spent,
            supervisor,
            status
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        ORDER BY hours_spent DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['top_activities'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE *
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        ORDER BY entry_date DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['entries'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            DATE(check_in) as date,
            TIME(check_in) as check_in_time,
            TIME(check_out) as check_out_time,
            TIME(lunch_out) as lunch_out_time,
            TIME(lunch_in)  as lunch_in_time,
            notes,
            status,
            TIMESTAMPDIFF(MINUTE, CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END, check_out) as duration_minutes
        FROM attendance 
        WHERE user_id = ? 
        AND DATE(check_in) BETWEEN ? AND ?
        ORDER BY check_in DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['attendance_data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return $data;
}