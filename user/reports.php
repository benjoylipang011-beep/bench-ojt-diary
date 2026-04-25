<?php

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

require_once '../config/config.php';
require_login();
$is_in_user_dir = true;

$user_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch();
    if ($user_data) {
        $_SESSION['photo'] = $user_data['profile_picture'] ? '../' . $user_data['profile_picture'] : null;
    }
} catch (Exception $e) {

}

$current_month = date('n');
$current_year = date('Y');


$report_type = $_GET['type'] ?? 'weekly';

// Default: from earliest attendance/entry record → today (show full history)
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
$format = $_GET['format'] ?? 'view';


$stmt = $pdo->prepare("SELECT name, email, role, position, student_id, company, department, supervisor FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();


try {
    switch ($report_type) {
        case 'weekly':
            $report_title = "Weekly OJT Report";
            $report_description = "Weekly summary of OJT activities and progress";
            $data = generateWeeklyReport($pdo, $user_id, $start_date, $end_date);
            break;
            
        case 'monthly':
            $report_title = "Monthly OJT Report";
            $report_description = "Monthly summary of OJT activities and progress";
            $data = generateMonthlyReport($pdo, $user_id, $start_date, $end_date);
            break;
            
        case 'progress':
            $report_title = "Progress Report";
            $report_description = "Overall OJT progress and milestone tracking";
            $data = generateProgressReport($pdo, $user_id);
            break;
            
        case 'skills':
            $report_title = "Skills Development Report";
            $report_description = "Skills acquired and developed during OJT";
            $data = generateSkillsReport($pdo, $user_id, $start_date, $end_date);
            break;
            
        case 'summary':
            $report_title = "OJT Summary Report";
            $report_description = "Comprehensive OJT performance summary";
            $data = generateSummaryReport($pdo, $user_id, $start_date, $end_date);
            break;
            
        default:
            $report_title = "Weekly OJT Report";
            $report_description = "Weekly summary of OJT activities and progress";
            $data = generateWeeklyReport($pdo, $user_id, $start_date, $end_date);
    }
} catch (Exception $e) {
    $error_message = "Error generating report: " . $e->getMessage();
    $data = [];
}

if (isset($_GET['debug']) && DEVELOPMENT_MODE) {
    echo "<pre style='background: #000; color: #0f0; padding: 20px; margin: 20px;'>";
    echo "=== DEBUG INFO ===\n";
    echo "User ID: " . $user_id . "\n";
    echo "Report Type: " . $report_type . "\n";
    echo "Start Date: " . $start_date . "\n";
    echo "End Date: " . $end_date . "\n";
    echo "\n=== SUMMARY DATA ===\n";
    print_r($data['summary'] ?? 'No summary data');
    echo "\n\n=== RAW QUERY TEST ===\n";
    $test_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM ojt_entries WHERE user_id = ? AND entry_date BETWEEN ? AND ?");
    $test_stmt->execute([$user_id, $start_date, $end_date]);
    $test_result = $test_stmt->fetch(PDO::FETCH_ASSOC);
    echo "Direct Count Query Result: ";
    print_r($test_result);
    echo "\n</pre>";
}

if ($format === 'pdf') {
    exportReportPDF($data, $report_type, $user_info, $start_date, $end_date, $report_title, $user_id, $pdo);
    exit;
}

if ($format === 'excel') {
    exportReportExcel($data, $report_type, $user_info, $start_date, $end_date, $report_title, $user_id, $pdo);
    exit;
}

if ($format === 'csv') {
    exportReportCSV($data, $report_type, $user_info, $start_date, $end_date, $report_title, $user_id, $pdo);
    exit;
}



function generateWeeklyReport($pdo, $user_id, $start_date, $end_date) {
    
    try {
       
        $pdo->query("SET SESSION query_cache_type = OFF");
    } catch (Exception $e) {
    
    }
    
 
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(entry_date, '%Y-%m-%d') as date,
            DAYNAME(entry_date) as day,
            COUNT(*) as total_entries,
            SUM(hours_spent) as total_hours,
            SUM(CASE WHEN status = 'completed' THEN hours_spent ELSE 0 END) as completed_hours
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        GROUP BY entry_date
        ORDER BY entry_date
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $weekly_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
   
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(*) as total_entries,
            SUM(hours_spent) as total_hours,
            AVG(hours_spent) as avg_hours_per_day,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_entries,
            COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_entries,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_entries
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
  
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            DATE(check_in) as date,
            TIME(check_in) as check_in_time,
            TIME(check_out) as check_out_time,
            TIME(lunch_out) as lunch_out_time,
            TIME(lunch_in)  as lunch_in_time,
            status,
            notes,
            CASE 
                WHEN check_out IS NOT NULL THEN 
                    TIMESTAMPDIFF(MINUTE,
                        CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END,
                        check_out)
                ELSE NULL
            END as duration_minutes
        FROM attendance 
        WHERE user_id = ? 
        AND DATE(check_in) BETWEEN ? AND ?
        ORDER BY check_in
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $attendance_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
  
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(DISTINCT DATE(check_in)) as total_days,
            COUNT(CASE WHEN status = 'present' THEN 1 END) as present_days,
            COUNT(CASE WHEN status = 'late' THEN 1 END) as late_days,
            COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_days,
            AVG(CASE 
                WHEN check_out IS NOT NULL THEN 
                    TIMESTAMPDIFF(MINUTE, CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END, check_out)
                ELSE NULL
            END) as avg_duration_minutes
        FROM attendance 
        WHERE user_id = ? 
        AND DATE(check_in) BETWEEN ? AND ?
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $attendance_summary = $stmt->fetch(PDO::FETCH_ASSOC);

    // OJT progress: required hours from user profile + total hours consumed all-time from attendance
    $stmt = $pdo->prepare("SELECT ojt_hours FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $ojt_required = (int)($stmt->fetchColumn() ?: 0);

    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END, check_out)), 0) as total_minutes
        FROM attendance
        WHERE user_id = ? AND check_out IS NOT NULL
          AND status NOT IN ('absent')
          AND (notes IS NULL OR notes NOT IN ('__holiday__','__suspended__'))
    ");
    $stmt->execute([$user_id]);
    $ojt_consumed_minutes = (int)($stmt->fetchColumn() ?: 0);

    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE title, hours_spent, description, supervisor, entry_date
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        ORDER BY hours_spent DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $top_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'type' => 'weekly',
        'period' => date('M j', strtotime($start_date)) . ' - ' . date('M j, Y', strtotime($end_date)),
        'summary' => $summary,
        'daily_data' => $weekly_data,
        'top_activities' => $top_activities,
        'attendance_data' => $attendance_data,
        'attendance_summary' => $attendance_summary,
        'ojt_required' => $ojt_required,
        'ojt_consumed_minutes' => $ojt_consumed_minutes,
    ];
}

function generateMonthlyReport($pdo, $user_id, $start_date, $end_date) {
    
    try {
        $pdo->query("SET SESSION query_cache_type = OFF");
    } catch (Exception $e) {
      
    }
    
 
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(*) as total_entries,
            SUM(hours_spent) as total_hours,
            AVG(hours_spent) as avg_hours_per_day,
            MIN(entry_date) as start_date,
            MAX(entry_date) as end_date,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_entries,
            COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_entries,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_entries
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    
  
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            WEEK(entry_date, 1) as week_number,
            COUNT(*) as entries,
            SUM(hours_spent) as hours,
            MIN(entry_date) as week_start,
            MAX(entry_date) as week_end
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        GROUP BY WEEK(entry_date, 1)
        ORDER BY week_number
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $weekly_breakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE title, entry_date, hours_spent, description, status
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        ORDER BY entry_date DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
 
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            DATE(check_in) as date,
            TIME(check_in) as check_in_time,
            TIME(check_out) as check_out_time,
            TIME(lunch_out) as lunch_out_time,
            TIME(lunch_in)  as lunch_in_time,
            status,
            notes,
            CASE 
                WHEN check_out IS NOT NULL THEN 
                    TIMESTAMPDIFF(MINUTE,
                        CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END,
                        check_out)
                ELSE NULL
            END as duration_minutes
        FROM attendance 
        WHERE user_id = ? 
        AND DATE(check_in) BETWEEN ? AND ?
        ORDER BY check_in
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $attendance_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
  
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(DISTINCT DATE(check_in)) as total_days,
            COUNT(CASE WHEN status = 'present' THEN 1 END) as present_days,
            COUNT(CASE WHEN status = 'late' THEN 1 END) as late_days,
            COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_days,
            AVG(CASE 
                WHEN check_out IS NOT NULL THEN 
                    TIMESTAMPDIFF(MINUTE, CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END, check_out)
                ELSE NULL
            END) as avg_duration_minutes
        FROM attendance 
        WHERE user_id = ? 
        AND DATE(check_in) BETWEEN ? AND ?
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $attendance_summary = $stmt->fetch();

    $ojtProgress = fetchOjtProgress($pdo, $user_id);
    
    return [
        'type' => 'monthly',
        'period' => date('F Y', strtotime($start_date)),
        'summary' => $summary,
        'weekly_breakdown' => $weekly_breakdown,
        'entries' => $entries,
        'attendance_data' => $attendance_data,
        'attendance_summary' => $attendance_summary,
        'ojt_required' => $ojtProgress['required'],
        'ojt_consumed_minutes' => $ojtProgress['consumed_minutes'],
    ];
}

function generateProgressReport($pdo, $user_id) {
   
    try {
        $pdo->query("SET SESSION query_cache_type = OFF");
    } catch (Exception $e) {
       
    }
    
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(*) as total_entries,
            SUM(hours_spent) as total_hours,
            MIN(entry_date) as start_date,
            MAX(entry_date) as end_date,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_entries,
            COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_entries
        FROM ojt_entries 
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $overall = $stmt->fetch(PDO::FETCH_ASSOC);
    
   
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            DATE_FORMAT(entry_date, '%Y-%m') as month,
            COUNT(*) as entries,
            SUM(hours_spent) as hours
        FROM ojt_entries 
        WHERE user_id = ?
        GROUP BY DATE_FORMAT(entry_date, '%Y-%m')
        ORDER BY month DESC
        LIMIT 12
    ");
    $stmt->execute([$user_id]);
    $monthly_progress = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
   
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(DISTINCT DATE(check_in)) as total_days,
            COUNT(CASE WHEN status = 'present' THEN 1 END) as present_days,
            COUNT(CASE WHEN status = 'late' THEN 1 END) as late_days,
            AVG(CASE 
                WHEN check_out IS NOT NULL THEN 
                    TIMESTAMPDIFF(MINUTE, CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END, check_out)
                ELSE NULL
            END) as avg_duration_minutes
        FROM attendance 
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $attendance_summary = $stmt->fetch(PDO::FETCH_ASSOC);

    $ojtProgress = fetchOjtProgress($pdo, $user_id);
    
    return [
        'type' => 'progress',
        'period' => 'All Time',
        'overall' => $overall,
        'monthly_progress' => $monthly_progress,
        'attendance_summary' => $attendance_summary,
        'ojt_required' => $ojtProgress['required'],
        'ojt_consumed_minutes' => $ojtProgress['consumed_minutes'],
    ];
}

function generateSkillsReport($pdo, $user_id, $start_date, $end_date) {
  
    try {
        $pdo->query("SET SESSION query_cache_type = OFF");
    } catch (Exception $e) {
     
    }
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE title, description, hours_spent, entry_date
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        ORDER BY entry_date DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(*) as total_entries,
            SUM(hours_spent) as total_hours
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return [
        'type' => 'skills',
        'period' => date('M j', strtotime($start_date)) . ' - ' . date('M j, Y', strtotime($end_date)),
        'entries' => $entries,
        'summary' => $summary
    ];
}

function generateSummaryReport($pdo, $user_id, $start_date, $end_date) {
   
    try {
        $pdo->query("SET SESSION query_cache_type = OFF");
    } catch (Exception $e) {
       
    }
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            COUNT(*) as total_entries,
            SUM(hours_spent) as total_hours,
            AVG(hours_spent) as avg_hours,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_entries,
            COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_entries,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_entries
        FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE * FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        ORDER BY entry_date DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("
        SELECT SQL_NO_CACHE
            DATE(check_in) as date,
            TIME(check_in) as check_in_time,
            TIME(check_out) as check_out_time,
            TIME(lunch_out) as lunch_out_time,
            TIME(lunch_in)  as lunch_in_time,
            status,
            notes,
            CASE 
                WHEN check_out IS NOT NULL THEN 
                    TIMESTAMPDIFF(MINUTE,
                        CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END,
                        check_out)
                ELSE NULL
            END as duration_minutes
        FROM attendance 
        WHERE user_id = ? 
        AND DATE(check_in) BETWEEN ? AND ?
        ORDER BY check_in
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $attendance_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT DATE(check_in)) as total_days,
            COUNT(CASE WHEN status = 'present' THEN 1 END) as present_days,
            COUNT(CASE WHEN status = 'late' THEN 1 END) as late_days,
            COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_days,
            AVG(CASE 
                WHEN check_out IS NOT NULL THEN 
                    TIMESTAMPDIFF(MINUTE, CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END, check_out)
                ELSE NULL
            END) as avg_duration_minutes
        FROM attendance 
        WHERE user_id = ? 
        AND DATE(check_in) BETWEEN ? AND ?
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $attendance_summary = $stmt->fetch();

    $ojtProgress = fetchOjtProgress($pdo, $user_id);

    return [
        'type' => 'summary',
        'period' => date('M j', strtotime($start_date)) . ' - ' . date('M j, Y', strtotime($end_date)),
        'summary' => $summary,
        'entries' => $entries,
        'attendance_data' => $attendance_data,
        'attendance_summary' => $attendance_summary,
        'ojt_required' => $ojtProgress['required'],
        'ojt_consumed_minutes' => $ojtProgress['consumed_minutes'],
    ];
}



// ── OJT progress helper (required hours + consumed hours) ───────────────────
function fetchOjtProgress($pdo, $user_id): array {
    $stmt = $pdo->prepare("SELECT ojt_hours FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $required = (int)($stmt->fetchColumn() ?: 0);

    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END, check_out)), 0)
        FROM attendance
        WHERE user_id = ? AND check_out IS NOT NULL
          AND status NOT IN ('absent')
          AND (notes IS NULL OR notes NOT IN ('__holiday__','__suspended__'))
    ");
    $stmt->execute([$user_id]);
    $consumedMinutes = (int)($stmt->fetchColumn() ?: 0);

    return ['required' => $required, 'consumed_minutes' => $consumedMinutes];
}

function exportReportPDF($data, $report_type, $user_info, $start_date, $end_date, $report_title, $user_id, $pdo) {
    // Always use browser print-to-PDF — avoids TCPDF/curl dependency issues
    // and produces better output with the full CSS design.
    generatePrintableHTML($data, $report_type, $user_info, $start_date, $end_date, $report_title);
}

function generatePDFHTML($data, $report_type, $user_info, $start_date, $end_date, $report_title) {
    ob_start();

    // ── helpers ──────────────────────────────────────────────────────────────
    $fmtTime = function($t) {
        if (!$t || $t === '00:00:00' || $t === '') return '';
        return date('g:i A', strtotime($t));
    };
    $fmtDur = function($mins) {
        if (!$mins || $mins <= 0) return '';
        return floor($mins/60) . 'h ' . str_pad($mins%60, 2, '0', STR_PAD_LEFT) . 'm';
    };

    // ── Build full calendar: every day from start_date → end_date ────────────
    $att_map = [];
    foreach (($data['attendance_data'] ?? []) as $a) {
        $att_map[$a['date']] = $a;
    }

    // Group all calendar days by month
    $months = [];
    $cursor = strtotime($start_date);
    $endTs  = strtotime($end_date);
    while ($cursor <= $endTs) {
        $monthKey = date('Y-m', $cursor);
        if (!isset($months[$monthKey])) $months[$monthKey] = [];
        $months[$monthKey][] = date('Y-m-d', $cursor);
        $cursor = strtotime('+1 day', $cursor);
    }

    // OJT progress
    $ojt_req  = (int)($data['ojt_required'] ?? 0);
    $ojt_cons = (int)($data['ojt_consumed_minutes'] ?? 0);
    $ojt_h    = floor($ojt_cons / 60);
    $ojt_m    = $ojt_cons % 60;
    $ojt_pct  = $ojt_req > 0 ? min(100, round(($ojt_cons / 60 / $ojt_req) * 100, 1)) : 0;
    $ojt_rem  = $ojt_req > 0 ? max(0, $ojt_req - $ojt_cons/60) : 0;

    // Overall attendance counters (full period)
    $overall = ['present'=>0,'absent'=>0,'late'=>0,'excused'=>0,'holiday'=>0,'suspended'=>0,'working_days'=>0,'total_mins'=>0];
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: Arial, Helvetica, sans-serif; font-size: 9pt; color: #111; background: #fff; }

  /* ── Cover / Header ── */
  .dtr-cover { text-align: center; margin-bottom: 14px; }
  .dtr-cover h1 { font-size: 17pt; font-weight: bold; text-transform: uppercase; letter-spacing: 2px; }
  .dtr-cover .subtitle { font-size: 9pt; color: #555; margin-bottom: 10px; }
  .dtr-cover .dots { letter-spacing: 6px; color: #555; }

  .info-grid { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 9pt; }
  .info-grid td { padding: 2px 6px 2px 0; vertical-align: top; }
  .info-lbl { font-weight: bold; white-space: nowrap; width: 90px; }
  .info-val { border-bottom: 1px solid #666; min-width: 160px; }

  .progress-box { border: 1px solid #aaa; padding: 7px 10px; margin-bottom: 14px; font-size: 8.5pt; }
  .progress-row { display: flex; gap: 30px; }
  .progress-item .pl { color: #555; font-size: 7.5pt; }
  .progress-item .pv { font-weight: bold; }
  .pbar-bg { background: #ddd; height: 7px; border-radius: 3px; margin-top: 4px; overflow: hidden; }
  .pbar-fill { height: 100%; background: #333; }

  /* ── Month section ── */
  .month-page { page-break-after: always; }
  .month-page:last-of-type { page-break-after: avoid; }

  .month-title { font-size: 11pt; font-weight: bold; margin: 10px 0 5px; }
  .month-icon  { margin-right: 4px; }

  /* ── DTR table ── */
  .dtr-table { width: 100%; border-collapse: collapse; font-size: 8pt; margin-bottom: 4px; }
  .dtr-table th {
    background: #f0f0f0; border: 1px solid #bbb;
    padding: 4px 3px; text-align: center; font-size: 7.5pt; font-weight: bold;
  }
  .dtr-table td {
    border: 1px solid #ccc; padding: 3px 4px; text-align: center;
    height: 18px; font-size: 8pt;
  }
  .dtr-table .day-cell { text-align: left; font-weight: bold; width: 52px; white-space: nowrap; }
  .dtr-table .time-cell { width: 62px; }
  .dtr-table .dur-cell  { width: 38px; }
  .dtr-table .status-cell { width: 80px; font-size: 7.5pt; font-weight: bold; }

  .row-restday td { color: #888; background: #fafafa; }
  .row-restday .status-cell { color: #888; }
  .row-absent td  { background: #fff5f5; }
  .row-present td { background: #fff; }
  .row-late td    { background: #fffbf0; }
  .row-holiday td { background: #f5f0ff; }
  .row-suspended td { background: #fff5ee; }

  /* ── Total row ── */
  .dtr-table .total-row td { background: #eee; font-weight: bold; font-size: 7.5pt; border-top: 2px solid #888; }

  /* ── Month footer stats ── */
  .month-stats { width: 100%; border-collapse: collapse; margin-top: 4px; font-size: 8pt; }
  .month-stats td { border: 1px solid #bbb; padding: 5px 8px; text-align: center; }
  .month-stats .ms-lbl { font-size: 7pt; text-transform: uppercase; color: #555; display: block; }
  .month-stats .ms-val { font-size: 10.5pt; font-weight: bold; }
  .month-stats .ms-big { font-size: 12pt; font-weight: bold; color: #1a1a1a; }

  /* ── Overall summary page ── */
  .summary-page { margin-top: 16px; }
  .summary-divider { border: none; border-top: 1px dashed #888; margin: 12px 0; }
  .summary-title { font-size: 11pt; font-weight: bold; text-transform: uppercase; margin-bottom: 8px; }
  .summary-table { width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 12px; }
  .summary-table td { padding: 5px 10px; border-bottom: 1px solid #e0e0e0; }
  .summary-table .s-lbl { color: #333; }
  .summary-table .s-val { font-weight: bold; text-align: right; }
  .summary-table .s-sep { border-right: 1px solid #ccc; width: 50%; }

  .cert-text { font-size: 8.5pt; font-style: italic; color: #333; line-height: 1.6; margin: 20px 0 30px; }
  .sig-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
  .sig-table td { width: 50%; vertical-align: bottom; padding-top: 6px; text-align: center; }
  .sig-line { border-top: 1px solid #333; display: inline-block; width: 220px; padding-top: 4px; font-weight: bold; font-size: 9pt; text-align: center; }
  .sig-role { font-size: 8pt; color: #555; display: block; text-align: center; }

  @media print {
    @page { size: A4 portrait; margin: 5mm; }
    body { margin: 0; }
    .no-print { display: none !important; }
    .month-page { page-break-after: always; }
    .month-page:last-child { page-break-after: avoid; }
  }
</style>
</head>
<body>

<!-- ── DOCUMENT HEADER (shown on first page only) ── -->
<div class="dtr-cover">
  <h1>Daily Time Record</h1>
  <div class="subtitle"><?php echo htmlspecialchars($user_info['company'] ?? 'OBX Solution Technology'); ?></div>
  <div style="font-size:7.5pt; color:#888; margin-top:3px; margin-bottom:2px; font-style:italic;">Made by Bench</div>
  <div class="dots">- - - O - - -</div>
</div>

<table class="info-grid">
  <tr>
    <td class="info-lbl">Name:</td>
    <td class="info-val"><?php echo htmlspecialchars($user_info['name']); ?></td>
    <td style="width:20px;"></td>
    <td class="info-lbl">Period:</td>
    <td class="info-val"><?php echo date('F j, Y', strtotime($start_date)) . ' — ' . date('F j, Y', strtotime($end_date)); ?></td>
  </tr>
  <tr>
    <td class="info-lbl">Department:</td>
    <td class="info-val"><?php echo htmlspecialchars($user_info['department'] ?? 'N/A'); ?></td>
    <td></td>
    <td class="info-lbl">Company:</td>
    <td class="info-val"><?php echo htmlspecialchars($user_info['company'] ?? 'N/A'); ?></td>
  </tr>
  <tr>
    <td class="info-lbl">Position:</td>
    <td class="info-val"><?php echo htmlspecialchars($user_info['position'] ?? $user_info['role'] ?? 'OJT Student'); ?></td>
    <td></td>
    <td class="info-lbl">Student ID:</td>
    <td class="info-val"><?php echo htmlspecialchars($user_info['student_id'] ?? 'N/A'); ?></td>
  </tr>
</table>

<div class="progress-box">
  <table style="width:100%;border:none;"><tr>
    <td style="border:none;padding:0;"><span style="font-size:7.5pt;color:#555;">Completed Hours:</span> <strong><?php echo $ojt_h.'h '.str_pad($ojt_m,2,'0',STR_PAD_LEFT).'m'; ?></strong></td>
    <td style="border:none;padding:0;"><span style="font-size:7.5pt;color:#555;">Required:</span> <strong><?php echo $ojt_req > 0 ? $ojt_req.'h 00m' : 'N/A'; ?></strong></td>
    <td style="border:none;padding:0;"><span style="font-size:7.5pt;color:#555;">Remaining:</span> <strong><?php echo $ojt_req > 0 ? floor($ojt_rem).'h '.str_pad(round(($ojt_rem - floor($ojt_rem))*60),2,'0',STR_PAD_LEFT).'m' : 'N/A'; ?></strong></td>
  </tr></table>
  <table style="width:100%;border:none;margin-top:4px;"><tr>
    <td style="border:none;padding:0;width:80px;"><span style="font-size:7.5pt;color:#555;">Progress:</span> <strong><?php echo $ojt_pct; ?>%</strong></td>
    <td style="border:none;padding:0;">
      <div class="pbar-bg"><div class="pbar-fill" style="width:<?php echo $ojt_pct; ?>%;"></div></div>
    </td>
  </tr></table>
</div>

<?php
// ── RENDER EACH MONTH ──────────────────────────────────────────────────────
$monthKeys = array_keys($months);
$lastMonthKey = end($monthKeys);

foreach ($months as $monthKey => $days):
    $isLastMonth = ($monthKey === $lastMonthKey);
    $monthTs  = strtotime($monthKey . '-01');
    $monthLabel = date('F Y', $monthTs);

    // Month totals
    $mPresent = $mAbsent = $mLate = $mExcused = $mHoliday = $mSuspended = $mWorkDays = $mTotalMins = 0;

    // Build day rows data
    $rowsData = [];
    foreach ($days as $dayStr) {
        $dow   = date('N', strtotime($dayStr)); // 1=Mon … 7=Sun
        $isRest = ($dow == 6 || $dow == 7);     // Sat/Sun = rest
        $att   = $att_map[$dayStr] ?? null;
        $ds    = $att ? resolveAttStatus($att) : null;
        $noTime = $ds ? attIsNoTime($ds) : true;

        // Determine status label & row class
        if (!$att) {
            $statusLabel = $isRest ? 'REST DAY' : '';
            $rowClass    = $isRest ? 'row-restday' : 'row-present';
        } else {
            switch ($ds) {
                case 'present':   $statusLabel = 'PRESENT';   $rowClass = 'row-present';   break;
                case 'late':      $statusLabel = 'LATE';       $rowClass = 'row-late';      break;
                case 'absent':    $statusLabel = 'ABSENT';     $rowClass = 'row-absent';    break;
                case 'excused':   $statusLabel = 'EXCUSED';    $rowClass = 'row-present';   break;
                case 'holiday':   $statusLabel = 'HOLIDAY';    $rowClass = 'row-holiday';   break;
                case 'suspended': $statusLabel = 'SUSPENDED';  $rowClass = 'row-suspended'; break;
                default:          $statusLabel = strtoupper($ds); $rowClass = 'row-present';
            }
        }

        // Times
        if ($att && !$noTime) {
            if ($ds === 'excused') {
                $et       = attExcusedTimes($att);
                $checkIn  = $et['check_in'];
                $lunchOut = $et['lunch_out'];
                $lunchIn  = $et['lunch_in'];
                $checkOut = $et['check_out'];
                // Display uses attExcusedTimes (correctly splits AM+PM, excludes lunch break).
                // For the running total we also use this value — it matches what fetchOjtProgress
                // would produce for a row with real times (lunch_in→check_out only when check_in=midnight,
                // or full span when check_in is real). Using et['dur_mins'] keeps display & total consistent.
                $durMins  = $et['dur_mins'];
                $durH     = $et['dur_h'];
                $durM     = $et['dur_m'];
            } else {
                $checkIn  = $fmtTime($att['check_in_time']);
                $lunchOut = $fmtTime($att['lunch_out_time']);
                $lunchIn  = $fmtTime($att['lunch_in_time']);
                $checkOut = $fmtTime($att['check_out_time']);
                $durMins  = ($att['duration_minutes'] ?? 0) > 0 ? (int)$att['duration_minutes'] : 0;
                $durH     = $durMins > 0 ? floor($durMins / 60) : '';
                $durM     = $durMins > 0 ? str_pad($durMins % 60, 2, '0', STR_PAD_LEFT) : '';
            }
        } else {
            $checkIn = $lunchOut = $lunchIn = $checkOut = '';
            $durMins = 0; $durH = ''; $durM = '';
        }

        // Accumulate monthly counters
        if ($att && !$isRest) {
            if ($ds === 'present' || $ds === 'late' || $ds === 'excused') { $mWorkDays++; $mTotalMins += $durMins; }
            if ($ds === 'present')   $mPresent++;
            if ($ds === 'absent')    $mAbsent++;
            if ($ds === 'late')      $mLate++;
            if ($ds === 'excused')   $mExcused++;
            if ($ds === 'holiday')   $mHoliday++;
            if ($ds === 'suspended') $mSuspended++;
        }

        $rowsData[] = compact('dayStr','dow','isRest','statusLabel','rowClass','checkIn','lunchOut','lunchIn','checkOut','durH','durM','durMins');
    }

    // Accumulate overall
    $overall['present']     += $mPresent;
    $overall['absent']      += $mAbsent;
    $overall['late']        += $mLate;
    $overall['excused']     += $mExcused;
    $overall['holiday']     += $mHoliday;
    $overall['suspended']   += $mSuspended;
    $overall['working_days']+= $mWorkDays;
    $overall['total_mins']  += $mTotalMins;

    $mTotH   = floor($mTotalMins / 60);
    $mTotM   = str_pad($mTotalMins % 60, 2, '0', STR_PAD_LEFT);
    $mTotHrs = ($mTotalMins > 0) ? ($mTotH . 'h ' . $mTotM . 'm') : '—';
?>
<div class="month-page">
  <div class="month-title">📅 <?php echo $monthLabel; ?></div>

  <table class="dtr-table">
    <thead>
      <tr>
        <th rowspan="2" class="day-cell" style="text-align:left;">Day</th>
        <th colspan="2">A.M.</th>
        <th colspan="2">P.M.</th>
        <th colspan="2">Undertime</th>
        <th rowspan="2" class="status-cell">Status</th>
      </tr>
      <tr>
        <th class="time-cell">Check In</th>
        <th class="time-cell">Lunch Out</th>
        <th class="time-cell">Lunch In</th>
        <th class="time-cell">Check Out</th>
        <th class="dur-cell">Hours</th>
        <th class="dur-cell">Minutes</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($rowsData as $r): ?>
      <tr class="<?php echo $r['rowClass']; ?>">
        <td class="day-cell"><?php echo date('j D', strtotime($r['dayStr'])); ?></td>
        <td class="time-cell"><?php echo $r['checkIn']; ?></td>
        <td class="time-cell"><?php echo $r['lunchOut']; ?></td>
        <td class="time-cell"><?php echo $r['lunchIn']; ?></td>
        <td class="time-cell"><?php echo $r['checkOut']; ?></td>
        <td class="dur-cell"><?php echo $r['durH']; ?></td>
        <td class="dur-cell"><?php echo $r['durM']; ?></td>
        <td class="status-cell"><?php echo $r['statusLabel']; ?></td>
      </tr>
<?php endforeach; ?>
      <tr class="total-row">
        <td class="day-cell" style="text-align:right;font-size:7pt;">TOTAL</td>
        <td class="time-cell"></td><td class="time-cell"></td>
        <td class="time-cell"></td><td class="time-cell"></td>
        <td class="dur-cell"><?php echo $mTotH > 0 ? $mTotH : ''; ?></td>
        <td class="dur-cell"><?php echo $mTotM !== '00' ? $mTotM : ($mTotH > 0 ? '00' : ''); ?></td>
        <td class="status-cell"></td>
      </tr>
    </tbody>
  </table>

  <!-- Month footer stats -->
  <table class="month-stats">
    <tr>
      <td><span class="ms-lbl">PRESENT</span><span class="ms-val"><?php echo $mPresent; ?></span></td>
      <td><span class="ms-lbl">ABSENT</span><span class="ms-val"><?php echo $mAbsent; ?></span></td>
      <td><span class="ms-lbl">LATE</span><span class="ms-val"><?php echo $mLate; ?></span></td>
      <td><span class="ms-lbl">EXCUSED</span><span class="ms-val"><?php echo $mExcused; ?></span></td>
      <td><span class="ms-lbl">HOLIDAY</span><span class="ms-val"><?php echo $mHoliday; ?></span></td>
      <td><span class="ms-lbl">WORKING DAYS</span><span class="ms-val"><?php echo $mWorkDays; ?></span></td>
      <td><span class="ms-lbl">TOTAL HOURS</span><span class="ms-big"><?php echo $mTotHrs; ?></span></td>
    </tr>
  </table>

  <!-- Certification & Signature per month -->
  <p class="cert-text" style="margin-top:18px;">
    I certify on my honor that the above is a true and correct report of the hours of work performed,
    record of which was made daily at the time of arrival and departure from office.
  </p>
  <?php
  $mSupName = !empty($user_info['supervisor']) ? $user_info['supervisor'] : '';
  if (!$mSupName) {
      foreach (array_reverse($data['attendance_data'] ?? []) as $a) {
          if (!empty($a['notes']) && strpos($a['notes'], '__') === false) { $mSupName = $a['notes']; break; }
      }
  }
  if (!$mSupName) {
      foreach (($data['top_activities'] ?? []) as $a) {
          if (!empty($a['supervisor'])) { $mSupName = $a['supervisor']; break; }
      }
  }
  if (!$mSupName) $mSupName = 'Supervisor / HR';
  ?>
  <table class="sig-table">
    <tr>
      <td>
        <span class="sig-line"><?php echo htmlspecialchars($user_info['name']); ?></span>
        <span class="sig-role">OJT Student</span>
      </td>
      <td>
        <span class="sig-line"><?php echo htmlspecialchars($mSupName); ?></span>
        <span class="sig-role">Supervisor / HR</span>
      </td>
    </tr>
  </table>
</div>
<?php endforeach; ?>

<!-- ── OVERALL SUMMARY PAGE ── -->
<?php
// Use the same all-time consumed minutes as the progress bar (fetchOjtProgress),
// so both numbers always match regardless of the selected date range.
$overallH   = floor($ojt_cons / 60);
$overallM   = str_pad($ojt_cons % 60, 2, '0', STR_PAD_LEFT);
$overallHrs = $overallH . 'h ' . $overallM . 'm';
?>
<div class="summary-page">
  <hr class="summary-divider">
  <div class="summary-title">Overall Summary — Full OJT Period</div>

  <table class="summary-table">
    <tr>
      <td class="s-lbl s-sep">Present Days</td>
      <td class="s-val s-sep"><?php echo $overall['present']; ?></td>
      <td class="s-lbl">Absent Days</td>
      <td class="s-val"><?php echo $overall['absent']; ?></td>
    </tr>
    <tr>
      <td class="s-lbl s-sep">Late Days</td>
      <td class="s-val s-sep"><?php echo $overall['late']; ?></td>
      <td class="s-lbl">Excused Days</td>
      <td class="s-val"><?php echo $overall['excused']; ?></td>
    </tr>
    <tr>
      <td class="s-lbl s-sep">Holiday Days</td>
      <td class="s-val s-sep"><?php echo $overall['holiday']; ?></td>
      <td class="s-lbl">Total Working Days</td>
      <td class="s-val"><?php echo $overall['working_days']; ?></td>
    </tr>
    <tr>
      <td class="s-lbl s-sep">Total Hours</td>
      <td class="s-val s-sep" style="font-size:11pt;"><?php echo $overallHrs; ?></td>
      <td class="s-lbl">Required Hours</td>
      <td class="s-val"><?php echo $ojt_req > 0 ? $ojt_req . 'h 00m' : 'N/A'; ?></td>
    </tr>
  </table>

  <p class="cert-text">
    I certify on my honor that the above is a true and correct report of the hours of work performed,
    record of which was made daily at the time of arrival and departure from office.
  </p>

  <table class="sig-table">
    <tr>
      <td>
        <span class="sig-line"><?php echo htmlspecialchars($user_info['name']); ?></span>
        <span class="sig-role">OJT Student</span>
      </td>
      <td>
        <?php
        // Use supervisor from user profile first
        $supName = !empty($user_info['supervisor']) ? $user_info['supervisor'] : '';
        if (!$supName) {
            foreach (array_reverse($data['attendance_data'] ?? []) as $a) {
                if (!empty($a['notes']) && strpos($a['notes'], '__') === false) { $supName = $a['notes']; break; }
            }
        }
        // Fallback: top activity supervisor
        if (!$supName) {
            foreach (($data['top_activities'] ?? []) as $a) {
                if (!empty($a['supervisor'])) { $supName = $a['supervisor']; break; }
            }
        }
        if (!$supName) $supName = 'Supervisor / HR';
        ?>
        <span class="sig-line"><?php echo htmlspecialchars($supName); ?></span>
        <span class="sig-role">Supervisor / HR</span>
      </td>
    </tr>
  </table>
</div>

<?php
// ── OJT ENTRIES SECTION (below summary, on its own page) ──────────────────
$allEntries = $data['top_activities'] ?? $data['entries'] ?? [];
if (!empty($allEntries)):
    // Merge top_activities and entries if both exist, deduplicate by title+date
    $mergedEntries = [];
    $seen = [];
    foreach (array_merge($data['top_activities'] ?? [], $data['entries'] ?? []) as $e) {
        $key = ($e['entry_date'] ?? '') . '|' . ($e['title'] ?? '');
        if (!isset($seen[$key])) {
            $seen[$key] = true;
            $mergedEntries[] = $e;
        }
    }
    // Sort by entry_date ascending
    usort($mergedEntries, fn($a,$b) => strcmp($a['entry_date']??'', $b['entry_date']??''));
    $grandHrs = array_sum(array_column($mergedEntries, 'hours_spent'));
?>
<div style="page-break-before:always; padding:0 4mm;">
  <div style="text-align:center; margin-bottom:10px;">
    <div style="font-size:13pt; font-weight:bold; text-transform:uppercase; letter-spacing:2px;">OJT Journal Entries</div>
    <div style="font-size:8.5pt; color:#555;"><?php echo htmlspecialchars($user_info['name']); ?> &mdash; <?php echo date('F j, Y', strtotime($start_date)) . ' – ' . date('F j, Y', strtotime($end_date)); ?></div>
  </div>

  <?php if (empty($mergedEntries)): ?>
    <p style="text-align:center; color:#888; font-style:italic; font-size:9pt;">No OJT journal entries found for this period.</p>
  <?php else:
    // Group by month
    $eGroups = [];
    foreach ($mergedEntries as $e) {
        $mk = date('F Y', strtotime($e['entry_date']));
        $eGroups[$mk][] = $e;
    }
    foreach ($eGroups as $monthLabel => $rows):
        $mHrs = array_sum(array_column($rows, 'hours_spent'));
  ?>
    <div style="margin-bottom:12px;">
      <div style="background:#1e293b; color:#fff; font-size:8.5pt; font-weight:bold; padding:3px 7px; margin-bottom:0;"><?php echo $monthLabel; ?> — <?php echo count($rows); ?> entr<?php echo count($rows)!==1?'ies':'y'; ?> · <?php echo number_format($mHrs,1); ?> hrs</div>
      <table style="width:100%; border-collapse:collapse; font-size:8pt;">
        <thead>
          <tr style="background:#f0f0f0;">
            <th style="border:1px solid #bbb; padding:3px 5px; text-align:left; width:70px;">Date</th>
            <th style="border:1px solid #bbb; padding:3px 5px; text-align:left;">Activity / Title</th>
            <th style="border:1px solid #bbb; padding:3px 5px; text-align:left;">Description</th>
            <th style="border:1px solid #bbb; padding:3px 5px; text-align:center; width:40px;">Hours</th>
            <th style="border:1px solid #bbb; padding:3px 5px; text-align:center; width:65px;">Status</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $i => $e):
            $rowBg = ($i % 2 === 1) ? '#f8f8f8' : '#fff';
            $st = $e['status'] ?? '';
        ?>
          <tr style="background:<?php echo $rowBg; ?>">
            <td style="border:1px solid #ccc; padding:3px 5px; white-space:nowrap;">
              <?php echo date('M j', strtotime($e['entry_date'])); ?><br>
              <span style="font-size:7pt; color:#777;"><?php echo date('D', strtotime($e['entry_date'])); ?></span>
            </td>
            <td style="border:1px solid #ccc; padding:3px 5px; font-weight:bold;"><?php echo htmlspecialchars($e['title'] ?? ''); ?></td>
            <td style="border:1px solid #ccc; padding:3px 5px; color:#444; font-size:7.5pt;"><?php echo htmlspecialchars($e['description'] ?? ''); ?></td>
            <td style="border:1px solid #ccc; padding:3px 5px; text-align:center; font-weight:bold;"><?php echo number_format($e['hours_spent'], 1); ?></td>
            <td style="border:1px solid #ccc; padding:3px 5px; text-align:center; font-size:7.5pt; font-weight:bold;"><?php echo strtoupper(str_replace('_',' ',$st)); ?></td>
          </tr>
        <?php endforeach; ?>
          <tr style="background:#eee;">
            <td colspan="3" style="border:1px solid #bbb; padding:3px 5px; text-align:right; font-weight:bold; font-size:7.5pt;">Month Total:</td>
            <td style="border:1px solid #bbb; padding:3px 5px; text-align:center; font-weight:bold;"><?php echo number_format($mHrs,1); ?></td>
            <td style="border:1px solid #bbb;"></td>
          </tr>
        </tbody>
      </table>

      <!-- Certification & Signature per month -->
      <p style="font-style:italic; font-size:8pt; margin:10px 0 18px 0; color:#333;">
        I certify on my honor that the above is a true and correct report of the hours of work performed,
        record of which was made daily at the time of arrival and departure from office.
      </p>
      <table style="width:100%; border-collapse:collapse; margin-bottom:6px;">
        <tr>
          <td style="width:50%; padding-top:28px; border-top:1px solid #333; text-align:center; font-size:8.5pt;">
            <strong><?php echo htmlspecialchars($user_info['name']); ?></strong><br>
            <span style="font-size:8pt; color:#555;">OJT Student</span>
          </td>
          <td style="width:50%; padding-top:28px; border-top:1px solid #333; text-align:center; font-size:8.5pt;">
            <?php
            // Use supervisor from user profile first
            $mSupName = !empty($user_info['supervisor']) ? $user_info['supervisor'] : '';
            if (!$mSupName) {
                foreach (array_reverse($data['attendance_data'] ?? []) as $a) {
                    if (!empty($a['notes']) && strpos($a['notes'], '__') === false) { $mSupName = $a['notes']; break; }
                }
            }
            if (!$mSupName) {
                foreach (($data['top_activities'] ?? []) as $a) {
                    if (!empty($a['supervisor'])) { $mSupName = $a['supervisor']; break; }
                }
            }
            if (!$mSupName) $mSupName = 'Supervisor / HR';
            ?>
            <strong><?php echo htmlspecialchars($mSupName); ?></strong><br>
            <span style="font-size:8pt; color:#555;">Supervisor / HR</span>
          </td>
        </tr>
      </table>
    </div>
  <?php endforeach; ?>

  <!-- Grand total -->
  <div style="text-align:right; padding:4px 6px; background:#ddd; font-weight:bold; font-size:8.5pt; border:1px solid #aaa;">
    Grand Total: <?php echo number_format($grandHrs,1); ?> hrs &nbsp;&middot;&nbsp; <?php echo count($mergedEntries); ?> entries
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

</body>
</html>
<?php
    return ob_get_clean();
}

function generatePrintableHTML($data, $report_type, $user_info, $start_date, $end_date, $report_title) {
    header('Content-Type: text/html; charset=utf-8');
    echo generatePDFHTML($data, $report_type, $user_info, $start_date, $end_date, $report_title);
    // Inject print toolbar & auto-print via JS
    echo '
    <div class="no-print" style="position:fixed;top:0;left:0;right:0;background:#1e3a5f;color:#fff;padding:10px 18px;display:flex;align-items:center;gap:12px;z-index:9999;font-family:Arial,sans-serif;font-size:13px;">
      <button onclick="window.print()" style="padding:7px 18px;background:#3b82f6;color:#fff;border:none;border-radius:5px;cursor:pointer;font-weight:bold;font-size:13px;">🖨 Print / Save as PDF</button>
      <button onclick="window.close()" style="padding:7px 14px;background:#64748b;color:#fff;border:none;border-radius:5px;cursor:pointer;font-size:13px;">✕ Close</button>
      <span style="color:#93c5fd;font-size:12px;">Tip: In the print dialog, select <strong style="color:#fff;">Save as PDF</strong> and enable <strong style="color:#fff;">Background graphics</strong> for best results.</span>
    </div>
    <div style="height:50px;"></div>
    <script>
      document.addEventListener("DOMContentLoaded", function() {
        // Offset body so fixed bar doesn\'t cover content
        document.body.style.paddingTop = "55px";
      });
      setTimeout(function(){ window.print(); }, 800);
    </script>';
}



function exportReportExcel($data, $report_type, $user_info, $start_date, $end_date, $report_title, $user_id, $pdo) {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . sanitizeFilename($report_title . '_' . date('Y-m-d')) . '.xls"');
    header('Cache-Control: max-age=0');

    // Shared palette
    $hdrBg    = '#1e3a5f';  // dark navy  – table headers
    $hdrFg    = '#ffffff';
    $accentBg = '#eff6ff';  // light blue – sheet header
    $accentBr = '#3b82f6';
    $rowAlt   = '#f8fafc';
    $borderCl = '#cbd5e1';
    $labelCl  = '#64748b';

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">' . "\n";
    echo '<head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8">';
    echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets>';
    echo '<x:ExcelWorksheet><x:Name>' . htmlspecialchars($report_title) . '</x:Name>';
    echo '<x:WorksheetOptions><x:Print><x:ValidPrinterInfo/></x:Print></x:WorksheetOptions>';
    echo '</x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
    echo '<style>
        body, table, td, th { font-family: Arial, sans-serif; font-size: 10pt; }
        table  { border-collapse: collapse; width: 100%; margin-bottom: 18px; }
        th     { background-color: ' . $hdrBg . '; color: ' . $hdrFg . '; padding: 7px 9px; text-align: left; font-size: 9pt; border: 1px solid ' . $hdrBg . '; }
        td     { padding: 6px 9px; border: 1px solid ' . $borderCl . '; vertical-align: top; color: #334155; }
        .row-alt td { background-color: ' . $rowAlt . '; }
        .week-hdr td { background-color: ' . $hdrBg . '; color: ' . $hdrFg . '; font-weight: bold; font-size: 9pt; padding: 5px 9px; border: 1px solid ' . $hdrBg . '; }
        .sheet-header { background-color: ' . $hdrBg . '; color: ' . $hdrFg . '; padding: 14px 18px; margin-bottom: 16px; }
        .sheet-header h1 { font-size: 15pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #fff; margin: 0 0 10px; border-bottom: 1px solid rgba(255,255,255,0.3); padding-bottom: 8px; }
        .meta-table td { border: none; padding: 3px 14px 3px 0; color: #fff; font-size: 9pt; }
        .meta-lbl { color: #93c5fd; font-size: 8pt; text-transform: uppercase; }
        h2 { font-size: 11pt; color: ' . $hdrBg . '; border-left: 4px solid ' . $accentBr . '; padding-left: 8px; margin: 20px 0 8px; text-transform: uppercase; }
        .stat-table td { border: 1px solid ' . $borderCl . '; }
        .stat-lbl { background: #f1f5f9; color: ' . $labelCl . '; font-size: 8.5pt; text-transform: uppercase; letter-spacing: 0.3px; padding: 6px 10px; }
        .stat-val { font-size: 13pt; font-weight: bold; color: #1e293b; padding: 4px 10px 8px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 8.5pt; font-weight: bold; }
        .badge-present    { background: #dcfce7; color: #166534; }
        .badge-completed  { background: #dbeafe; color: #1e40af; }
        .badge-in_progress{ background: #fef9c3; color: #854d0e; }
        .badge-pending    { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .badge-absent     { background: #fee2e2; color: #991b1b; }
        .badge-late       { background: #ffedd5; color: #9a3412; }
        .badge-excused    { background: #dbeafe; color: #1e40af; }
        .badge-holiday    { background: #ede9fe; color: #5b21b6; }
        .badge-suspended  { background: #ffedd5; color: #9a3412; }
        .progress-outer { height: 8px; background: #bfdbfe; border-radius: 4px; overflow: hidden; }
        .progress-inner { height: 100%; background: ' . $accentBr . '; }
        .text-muted { color: ' . $labelCl . '; font-size: 8.5pt; }
    </style></head><body>';

    // ── Sheet Header ──────────────────────────────────────────────────────────
    echo '<div class="sheet-header">';
    echo '<h1>' . htmlspecialchars($report_title) . '</h1>';
    echo '<table class="meta-table"><tr>';
    echo '<td><div class="meta-lbl">Student</div><strong>' . htmlspecialchars($user_info['name']) . '</strong></td>';
    echo '<td><div class="meta-lbl">Student ID</div><strong>' . htmlspecialchars($user_info['student_id'] ?? 'N/A') . '</strong></td>';
    echo '<td><div class="meta-lbl">Company</div><strong>' . htmlspecialchars($user_info['company'] ?? 'N/A') . '</strong></td>';
    echo '<td><div class="meta-lbl">Department</div><strong>' . htmlspecialchars($user_info['department'] ?? 'N/A') . '</strong></td>';
    echo '</tr><tr>';
    echo '<td colspan="2"><div class="meta-lbl">Report Period</div><strong>' . date('M j, Y', strtotime($start_date)) . ' — ' . date('M j, Y', strtotime($end_date)) . '</strong></td>';
    echo '<td colspan="2"><div class="meta-lbl">Generated</div><strong>' . date('F j, Y g:i A') . '</strong></td>';
    echo '</tr></table>';
    echo '</div>';

    // ── OJT Summary Cards ─────────────────────────────────────────────────────
    if (!empty($data['summary'])) {
        $s   = $data['summary'];
        $tot = max(1, (int)($s['total_entries'] ?? 0));
        $pct = $tot > 0 ? round((($s['completed_entries'] ?? 0) / $tot) * 100) : 0;
        echo '<h2>OJT Journal Summary</h2>';
        echo '<table class="stat-table"><tr>';
        foreach ([
            ['Total Entries',   $s['total_entries'] ?? 0,                              '#3b82f6'],
            ['Total Hours',     number_format($s['total_hours'] ?? 0, 1) . ' hrs',     '#06b6d4'],
            ['Avg Hrs / Day',   number_format($s['avg_hours_per_day'] ?? 0, 1) . ' hrs','#8b5cf6'],
            ['Completed',       ($s['completed_entries'] ?? 0) . ' / ' . $tot . '  (' . $pct . '%)', '#22c55e'],
        ] as [$lbl, $val, $color]) {
            echo '<td style="width:25%;border-top:3px solid ' . $color . ';padding:0;">';
            echo '<div class="stat-lbl">' . $lbl . '</div>';
            echo '<div class="stat-val" style="color:' . $color . ';">' . $val . '</div>';
            echo '</td>';
        }
        echo '</tr></table>';
    }

    // ── Attendance Summary Cards ──────────────────────────────────────────────
    if (!empty($data['attendance_summary'])) {
        $as = $data['attendance_summary'];
        echo '<h2>Attendance Summary</h2>';
        echo '<table class="stat-table"><tr>';
        foreach ([
            ['Total Days',   $as['total_days'] ?? 0,   '#3b82f6'],
            ['Present',      $as['present_days'] ?? 0, '#22c55e'],
            ['Late',         $as['late_days'] ?? 0,    '#f59e0b'],
            ['Absent',       $as['absent_days'] ?? 0,  '#ef4444'],
        ] as [$lbl, $val, $color]) {
            echo '<td style="width:25%;border-top:3px solid ' . $color . ';padding:0;">';
            echo '<div class="stat-lbl">' . $lbl . '</div>';
            echo '<div class="stat-val" style="color:' . $color . ';">' . $val . '</div>';
            echo '</td>';
        }
        echo '</tr></table>';

        $pCons = (int)($data['ojt_consumed_minutes'] ?? 0);
        $pReq  = (int)($data['ojt_required'] ?? 0);
        if ($pReq > 0) {
            $pPct  = min(100, round(($pCons / 60 / $pReq) * 100, 1));
            echo '<table><tr>';
            echo '<td style="border:1px solid ' . $accentBr . ';border-top:3px solid ' . $accentBr . ';background:' . $accentBg . ';padding:10px 14px;">';
            echo '<div class="meta-lbl" style="color:#1e40af;">OJT Hours Progress</div>';
            echo '<div style="font-size:12pt;font-weight:bold;color:#1e3a5f;margin:4px 0;">' . number_format($pCons/60,1) . ' hrs / ' . $pReq . ' hrs required</div>';
            echo '<div class="progress-outer"><div class="progress-inner" style="width:' . $pPct . '%;"></div></div>';
            echo '<div class="text-muted" style="margin-top:4px;">';
            echo $pPct >= 100 ? '✓ Requirement completed!' : number_format($pReq - ($pCons/60),1) . ' hrs remaining — ' . $pPct . '% complete';
            echo '</div></td></tr></table>';
        }
    }

    // ── Attendance Details ────────────────────────────────────────────────────
    if (!empty($data['attendance_data'])) {
        echo '<h2>Attendance Details</h2>';
        $prtSorted = array_reverse($data['attendance_data']);
        $prtGroups = []; $prtOrder = [];
        foreach ($prtSorted as $pa) {
            $ts   = strtotime($pa['date']);
            $wNum = (int)ceil(date('j',$ts)/7);
            $wKey = date('Y-n',$ts).'-W'.$wNum;
            if (!isset($prtGroups[$wKey])) {
                $prtGroups[$wKey] = ['weekNum'=>$wNum,'month'=>date('F Y',$ts),'rows'=>[]];
                $prtOrder[] = $wKey;
            }
            $prtGroups[$wKey]['rows'][] = $pa;
        }
        $prtOrder = array_reverse($prtOrder);
        echo '<table>';
        $first = true;
        foreach ($prtOrder as $pWKey) {
            $pg = $prtGroups[$pWKey];
            $pWkMins = 0;
            foreach ($pg['rows'] as $pa) {
                $ds = resolveAttStatus($pa);
                if ($ds === 'excused') {
                    $et = attExcusedTimes($pa);
                    $pWkMins += $et['dur_mins'];
                } elseif (!attIsNoTime($ds) && ($pa['duration_minutes']??0) > 0) {
                    $pWkMins += (int)$pa['duration_minutes'];
                }
            }
            $pH = floor($pWkMins/60); $pM = $pWkMins%60;
            $pWkDur = $pWkMins > 0 ? $pH.'h '.($pM>0?$pM.'m':'') : '—';
            if ($first) {
                echo '<thead><tr><th>Date</th><th>Check In</th><th>Lunch Out</th><th>Lunch In</th><th>Check Out</th><th>Duration</th><th>Status</th></tr></thead>';
                $first = false;
            }
            echo '<tbody>';
            echo '<tr class="week-hdr"><td colspan="7">WEEK ' . $pg['weekNum'] . ' — ' . $pg['month'] . ' &nbsp;|&nbsp; Week Total: ' . $pWkDur . '</td></tr>';
            $alt = false;
            foreach (array_reverse($pg['rows']) as $att) {
                $ds = resolveAttStatus($att);
                $noTime = attIsNoTime($ds);
                $cls = $alt ? ' class="row-alt"' : '';
                echo '<tr' . $cls . '>';
                echo '<td><strong>' . date('M j, Y', strtotime($att['date'])) . '</strong><br><span class="text-muted">' . date('l', strtotime($att['date'])) . '</span></td>';
                if ($ds === 'excused') {
                    $et = attExcusedTimes($att);
                    echo '<td>' . $et['check_in']  . '</td>';
                    echo '<td>' . $et['lunch_out'] . '</td>';
                    echo '<td>' . $et['lunch_in']  . '</td>';
                    echo '<td>' . $et['check_out'] . '</td>';
                    echo '<td>' . $et['dur_h'] . 'h ' . $et['dur_m'] . 'm';
                    echo '<br><span class="text-muted">' . $et['dur_mins'] . ' min</span></td>';
                } else {
                    echo '<td>' . (!$noTime && $att['check_in_time'] && date('H:i:s', strtotime($att['check_in_time'])) !== '00:00:00' ? date('g:i A', strtotime($att['check_in_time'])) : '—') . '</td>';
                    echo '<td>' . (!$noTime && !empty($att['lunch_out_time']) ? date('g:i A', strtotime($att['lunch_out_time'])) : '—') . '</td>';
                    echo '<td>' . (!$noTime && !empty($att['lunch_in_time'])  ? date('g:i A', strtotime($att['lunch_in_time']))  : '—') . '</td>';
                    echo '<td>' . (!$noTime && $att['check_out_time'] ? date('g:i A', strtotime($att['check_out_time'])) : '—') . '</td>';
                    echo '<td>';
                    if (!$noTime && ($att['duration_minutes']??0) > 0) {
                        echo floor($att['duration_minutes']/60).'h '.($att['duration_minutes']%60).'m';
                        echo '<br><span class="text-muted">' . $att['duration_minutes'] . ' min</span>';
                    } else { echo '—'; }
                    echo '</td>';
                }
                echo '<td><span class="badge badge-' . $ds . '">' . attBadgeLabel($ds) . '</span></td>';
                echo '</tr>';
                $alt = !$alt;
            }
            echo '</tbody>';
        }
        echo '</table>';
    }

    // ── Top Activities ────────────────────────────────────────────────────────
    if (!empty($data['top_activities'])) {
        echo '<h2>Top Activities</h2>';
        echo '<table><thead><tr><th>Date</th><th>Activity</th><th>Hours</th><th>Supervisor</th><th>Status</th></tr></thead><tbody>';
        $alt = false;
        foreach ($data['top_activities'] as $a) {
            $cls = $alt ? ' class="row-alt"' : '';
            echo '<tr' . $cls . '>';
            echo '<td>' . date('M j, Y', strtotime($a['entry_date'])) . '<br><span class="text-muted">' . date('l', strtotime($a['entry_date'])) . '</span></td>';
            echo '<td><strong>' . htmlspecialchars($a['title']) . '</strong>';
            if (!empty($a['description'])) echo '<br><span class="text-muted">' . htmlspecialchars($a['description']) . '</span>';
            echo '</td>';
            echo '<td><strong>' . number_format($a['hours_spent'], 2) . '</strong> hrs</td>';
            echo '<td>' . htmlspecialchars($a['supervisor'] ?? 'N/A') . '</td>';
            $st = $a['status'] ?? '';
            echo '<td><span class="badge badge-' . $st . '">' . ucfirst(str_replace('_',' ',$st)) . '</span></td>';
            echo '</tr>';
            $alt = !$alt;
        }
        echo '</tbody></table>';
    }

    // ── All Entries ───────────────────────────────────────────────────────────
    if (!empty($data['entries'])) {
        echo '<h2>All Entries</h2>';
        echo '<table><thead><tr><th>Date</th><th>Title</th><th>Description</th><th>Hours</th><th>Status</th></tr></thead><tbody>';
        $alt = false;
        foreach ($data['entries'] as $entry) {
            $cls = $alt ? ' class="row-alt"' : '';
            $st  = $entry['status'] ?? '';
            echo '<tr' . $cls . '>';
            echo '<td>' . date('M j, Y', strtotime($entry['entry_date'])) . '<br><span class="text-muted">' . date('l', strtotime($entry['entry_date'])) . '</span></td>';
            echo '<td><strong>' . htmlspecialchars($entry['title']) . '</strong></td>';
            echo '<td class="text-muted">' . htmlspecialchars($entry['description'] ?? '') . '</td>';
            echo '<td><strong>' . number_format($entry['hours_spent'], 2) . '</strong> hrs</td>';
            echo '<td><span class="badge badge-' . $st . '">' . ucfirst(str_replace('_',' ',$st)) . '</span></td>';
            echo '</tr>';
            $alt = !$alt;
        }
        echo '</tbody></table>';
    }

    // ── Skills ───────────────────────────────────────────────────────────────
    if (!empty($data['skills'])) {
        echo '<h2>Skills Developed</h2>';
        echo '<table><thead><tr><th>Skill</th><th>Proficiency</th><th>Date Acquired</th><th>Notes</th></tr></thead><tbody>';
        $alt = false;
        foreach ($data['skills'] as $skill) {
            $cls = $alt ? ' class="row-alt"' : '';
            $p   = intval($skill['proficiency_level']);
            echo '<tr' . $cls . '>';
            echo '<td><strong>' . htmlspecialchars($skill['skill_name']) . '</strong></td>';
            echo '<td>' . $p . '/5 — ' . str_repeat('●', $p) . str_repeat('○', 5 - $p) . '</td>';
            echo '<td>' . ($skill['acquired_date'] ? date('M j, Y', strtotime($skill['acquired_date'])) : '—') . '</td>';
            echo '<td class="text-muted">' . htmlspecialchars($skill['notes'] ?? '') . '</td>';
            echo '</tr>';
            $alt = !$alt;
        }
        echo '</tbody></table>';
    }

    // ── Monthly Progress ──────────────────────────────────────────────────────
    if (!empty($data['monthly_progress'])) {
        echo '<h2>Monthly Progress</h2>';
        echo '<table><thead><tr><th>Month</th><th>Entries</th><th>Hours</th></tr></thead><tbody>';
        $alt = false;
        foreach ($data['monthly_progress'] as $mp) {
            $cls = $alt ? ' class="row-alt"' : '';
            echo '<tr' . $cls . '>';
            echo '<td>' . date('F Y', strtotime($mp['month'] . '-01')) . '</td>';
            echo '<td>' . $mp['entries'] . '</td>';
            echo '<td><strong>' . number_format($mp['hours'], 2) . '</strong> hrs</td>';
            echo '</tr>';
            $alt = !$alt;
        }
        echo '</tbody></table>';
    }

    echo '</body></html>';
}


function exportReportCSV($data, $report_type, $user_info, $start_date, $end_date, $report_title, $user_id, $pdo) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . sanitizeFilename($report_title . '_' . date('Y-m-d')) . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Header
    fputcsv($output, [$report_title]);
    fputcsv($output, ['Student', $user_info['name']]);
    fputcsv($output, ['Student ID', $user_info['student_id'] ?? 'N/A']);
    fputcsv($output, ['Company', $user_info['company'] ?? 'N/A']);
    fputcsv($output, ['Department', $user_info['department'] ?? 'N/A']);
    fputcsv($output, ['Period', date('M j, Y', strtotime($start_date)) . ' - ' . date('M j, Y', strtotime($end_date))]);
    fputcsv($output, ['Generated', date('F j, Y g:i A')]);
    fputcsv($output, []);
    
    // Summary
    if (!empty($data['summary'])) {
        fputcsv($output, ['SUMMARY STATISTICS']);
        fputcsv($output, ['Total Entries', $data['summary']['total_entries'] ?? 0]);
        fputcsv($output, ['Total Hours', number_format($data['summary']['total_hours'] ?? 0, 2)]);
        if (isset($data['summary']['completed_entries'])) {
            fputcsv($output, ['Completed Entries', $data['summary']['completed_entries']]);
        }
        fputcsv($output, []);
    }
    
    // Attendance Summary
    if (!empty($data['attendance_summary'])) {
        fputcsv($output, ['ATTENDANCE SUMMARY']);
        fputcsv($output, ['Total Days', $data['attendance_summary']['total_days'] ?? 0]);
        fputcsv($output, ['Present Days', $data['attendance_summary']['present_days'] ?? 0]);
        if (isset($data['attendance_summary']['avg_duration_minutes']) && $data['attendance_summary']['avg_duration_minutes']) {
            fputcsv($output, ['Average Duration (hours)', number_format($data['attendance_summary']['avg_duration_minutes'] / 60, 2)]);
        }
        fputcsv($output, []);
    }
    
    // Attendance Details
    if (!empty($data['attendance_data'])) {
        fputcsv($output, ['ATTENDANCE DETAILS']);
        fputcsv($output, ['Date', 'Check In', 'Lunch Out', 'Lunch In', 'Check Out', 'Duration (Hours)', 'Status']);
        foreach ($data['attendance_data'] as $att) {
            $ds = resolveAttStatus($att);
            $noTime = attIsNoTime($ds);
            if ($ds === 'excused') {
                $et = attExcusedTimes($att);
                fputcsv($output, [
                    date('M j, Y', strtotime($att['date'])),
                    $et['check_in'],
                    $et['lunch_out'],
                    $et['lunch_in'],
                    $et['check_out'],
                    number_format($et['dur_mins'] / 60, 2),
                    'Excused'
                ]);
            } else {
                fputcsv($output, [
                    date('M j, Y', strtotime($att['date'])),
                    (!$noTime && $att['check_in_time'] && date('H:i:s', strtotime($att['check_in_time'])) !== '00:00:00') ? date('g:i A', strtotime($att['check_in_time'])) : '—',
                    (!$noTime && !empty($att['lunch_out_time'])) ? date('g:i A', strtotime($att['lunch_out_time'])) : '—',
                    (!$noTime && !empty($att['lunch_in_time']))  ? date('g:i A', strtotime($att['lunch_in_time']))  : '—',
                    (!$noTime && $att['check_out_time']) ? date('g:i A', strtotime($att['check_out_time'])) : '—',
                    (!$noTime && $att['duration_minutes']) ? number_format($att['duration_minutes'] / 60, 2) : '—',
                    ucfirst($ds)
                ]);
            }
        }
        fputcsv($output, []);
    }
    
    // Entries
    if (!empty($data['entries'])) {
        fputcsv($output, ['ALL ENTRIES']);
        fputcsv($output, ['Date', 'Title', 'Description', 'Hours', 'Status']);
        foreach ($data['entries'] as $entry) {
            fputcsv($output, [
                date('M j, Y', strtotime($entry['entry_date'])),
                $entry['title'],
                $entry['description'] ?? '',
                number_format($entry['hours_spent'], 2),
                ucfirst(str_replace('_', ' ', $entry['status']))
            ]);
        }
    }
    
    fclose($output);
}

function sanitizeFilename($filename) {
    $filename = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $filename);
    return $filename;
}

// ── Holiday/Suspended resolution helpers ─────────────────────────────────────
// Both are stored as status='absent' + notes='__holiday__' / '__suspended__'
// in the DB (no schema change). These helpers decode them everywhere.
function resolveAttStatus(array $att): string {
    if (($att['status'] ?? '') === 'absent') {
        $n = $att['notes'] ?? '';
        if ($n === '__holiday__')  return 'holiday';
        if ($n === '__suspended__') return 'suspended';
    }
    return $att['status'] ?? 'absent';
}
function attIsNoTime(string $s): bool {
    // 'excused' is intentionally excluded: excused days still show default times (8h credit)
    return in_array($s, ['absent', 'holiday', 'suspended']);
}

/**
 * For an excused attendance row, return display times.
 * Uses the row's real stored times if present, otherwise falls back to
 * the standard default: Check-In 7:50 AM, Lunch-Out 12:00 PM, Lunch-In 1:00 PM, Check-Out 5:00 PM.
 * Duration is always CALCULATED from the actual times used (AM session + PM session).
 * 7:50->12:00 = 4h10m + 1:00->5:00 = 4h00m = 8h10m total.
 */
function attExcusedTimes(array $att): array {
    $hasRealCheckIn  = !empty($att['check_in_time'])  && date('H:i:s', strtotime($att['check_in_time'])) !== '00:00:00';
    $hasRealCheckOut = !empty($att['check_out_time']);

    if ($hasRealCheckIn && $hasRealCheckOut) {
        $ciStr = $att['check_in_time'];
        $coStr = $att['check_out_time'];
        $loStr = !empty($att['lunch_out_time']) ? $att['lunch_out_time'] : '12:00:00';
        $liStr = !empty($att['lunch_in_time'])  ? $att['lunch_in_time']  : '13:00:00';
    } else {
        $ciStr = '07:50:00';
        $loStr = '12:00:00';
        $liStr = '13:00:00';
        $coStr = '17:00:00';
    }

    // AM session (check_in to lunch_out) + PM session (lunch_in to check_out)
    $amMins    = (int)round((strtotime($loStr) - strtotime($ciStr)) / 60);
    $pmMins    = (int)round((strtotime($coStr) - strtotime($liStr)) / 60);
    $totalMins = max(0, $amMins) + max(0, $pmMins);

    return [
        'check_in'  => date('g:i A', strtotime($ciStr)),
        'lunch_out' => date('g:i A', strtotime($loStr)),
        'lunch_in'  => date('g:i A', strtotime($liStr)),
        'check_out' => date('g:i A', strtotime($coStr)),
        'dur_h'     => (string)floor($totalMins / 60),
        'dur_m'     => str_pad($totalMins % 60, 2, '0', STR_PAD_LEFT),
        'dur_mins'  => $totalMins,
    ];
}
function attBadgeLabel(string $s): string {
    return match($s) {
        'holiday'   => '🎉 Holiday',
        'suspended' => '🚫 Suspended',
        'excused'   => '📋 Excused',
        'absent'    => '✗ Absent',
        'late'      => '! Late',
        'present'   => '✓ Present',
        default     => ucfirst($s),
    };
}

// Continue with the HTML view...
$page_title = "Reports & Analytics";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - OJT Journal</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="icon" type="image/x-icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3b82f6;
            --success-color: #22c55e;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #06b6d4;
            --bg-light: #f8fafc;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --border-color: #e2e8f0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-light);
            color: var(--text-primary);
        }

        .main-content {
            padding: 0 !important;
        }
        .reports-container {
            max-width: 100%;
            margin: 0;
            padding: 2rem;
        }

        .reports-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .reports-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .report-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-color);
        }

        .filter-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group select,
        .form-group input {
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.2s;
        }

        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), #2563eb);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(59, 130, 246, 0.3);
        }

        .btn-secondary {
            background: #f1f5f9;
            color: var(--text-primary);
        }

        .btn-secondary:hover {
            background: #e2e8f0;
        }

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            background: white;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            min-width: 200px;
            z-index: 1000;
            margin-top: 0.5rem;
        }

        .dropdown-menu button {
            width: 100%;
            padding: 0.75rem 1rem;
            border: none;
            background: none;
            text-align: left;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: background 0.2s;
        }

        .dropdown-menu button:hover {
            background: var(--bg-light);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);
            padding: 1.5rem;
            border-radius: 12px;
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .stat-unit {
            font-size: 1rem;
            color: var(--text-secondary);
            font-weight: 400;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .data-table thead {
            background: var(--bg-light);
        }

        .data-table th {
            padding: 1rem;
            text-align: left;
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border-color);
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .data-table tbody tr:hover {
            background: var(--bg-light);
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .status-completed {
            background: rgba(34, 197, 94, 0.1);
            color: #16a34a;
        }

        .status-in_progress {
            background: rgba(245, 158, 11, 0.1);
            color: #d97706;
        }

        .status-pending {
            background: rgba(59, 130, 246, 0.1);
            color: #2563eb;
        }

        .status-present {
            background: rgba(34, 197, 94, 0.1);
            color: #16a34a;
        }

        .status-late {
            background: rgba(245, 158, 11, 0.1);
            color: #d97706;
        }

        .status-absent {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
        }

        .status-excused {
            background: rgba(59, 130, 246, 0.1);
            color: #2563eb;
        }

        .status-holiday {
            background: rgba(139, 92, 246, 0.1);
            color: #7c3aed;
        }

        .status-suspended {
            background: rgba(249, 115, 22, 0.1);
            color: #c2410c;
        }

        .spinning {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* ── Attendance Week Accordion ────────────────────── */
        .att-week-groups { display:flex; flex-direction:column; gap:0.75rem; }
        .att-week-card { border-radius:10px; overflow:hidden; border:1px solid rgba(59,130,246,.2); box-shadow:0 2px 8px rgba(0,0,0,.05); }
        .att-week-header { display:flex; align-items:center; justify-content:space-between; padding:.65rem 1rem; background:linear-gradient(135deg,#1e40af,#3b82f6); cursor:pointer; user-select:none; flex-wrap:wrap; gap:.4rem; }
        .att-week-header:hover { filter:brightness(1.08); }
        .att-week-left { display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; }
        .att-week-pill { background:rgba(255,255,255,.25); color:#fff; font-size:.68rem; font-weight:800; padding:.18rem .6rem; border-radius:20px; letter-spacing:.05em; white-space:nowrap; }
        .att-week-month { color:#fff; font-size:.875rem; font-weight:700; }
        .att-week-count { color:rgba(255,255,255,.7); font-size:.75rem; }
        .att-week-right { display:flex; align-items:center; gap:.6rem; }
        .att-week-total { color:rgba(255,255,255,.85); font-size:.78rem; white-space:nowrap; }
        .att-week-total strong { color:#fff; font-weight:800; }
        .att-week-chev { color:rgba(255,255,255,.85); width:15px; height:15px; transition:transform .25s; flex-shrink:0; }
        .att-week-chev.rotated { transform:rotate(180deg); }
        .att-week-body { max-height:0; overflow:hidden; transition:max-height .35s ease; background:#fff; }
        .att-week-body.open { max-height:3000px; }
        .att-week-footer { display:flex; align-items:center; justify-content:flex-end; gap:.4rem; padding:.45rem .9rem; background:rgba(59,130,246,.06); border-top:1px solid rgba(59,130,246,.15); font-size:.78rem; color:#64748b; }
        .att-week-footer strong { font-size:.825rem; font-weight:800; color:#1e40af; }

        /* ── OJT Entries Month Accordion ──────────────────── */
        .entry-month-groups { display:flex; flex-direction:column; gap:0.75rem; }
        .entry-month-card { border-radius:10px; overflow:hidden; border:1px solid rgba(16,185,129,.25); box-shadow:0 2px 8px rgba(0,0,0,.05); }
        .entry-month-header { display:flex; align-items:center; justify-content:space-between; padding:.65rem 1rem; background:linear-gradient(135deg,#065f46,#10b981); cursor:pointer; user-select:none; flex-wrap:wrap; gap:.4rem; }
        .entry-month-header:hover { filter:brightness(1.08); }
        .entry-month-left { display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; }
        .entry-month-pill { color:#fff; font-size:.875rem; font-weight:700; }
        .entry-month-count { color:rgba(255,255,255,.7); font-size:.75rem; }
        .entry-month-right { display:flex; align-items:center; gap:.6rem; }
        .entry-month-total { color:rgba(255,255,255,.85); font-size:.78rem; white-space:nowrap; }
        .entry-month-total strong { color:#fff; font-weight:800; }
        .entry-month-chev { color:rgba(255,255,255,.85); width:15px; height:15px; transition:transform .25s; flex-shrink:0; }
        .entry-month-chev.rotated { transform:rotate(180deg); }
        .entry-month-body { max-height:0; overflow:hidden; transition:max-height .5s ease; background:#f8fafc; }
        .entry-month-body.open { max-height:99999px; }
        .entry-month-footer { display:flex; align-items:center; justify-content:flex-end; gap:.4rem; padding:.45rem .9rem; background:rgba(16,185,129,.07); border-top:1px solid rgba(16,185,129,.2); font-size:.78rem; color:#64748b; }
        .entry-month-footer strong { font-size:.825rem; font-weight:800; color:#065f46; }

        @media print {
            * { box-sizing: border-box; }

            html, body {
                background: white !important;
                font-family: 'Courier New', Courier, monospace !important;
                font-size: 10pt !important;
                line-height: 1.3 !important;
                color: #000 !important;
                margin: 0 !important; padding: 0 !important;
                width: 100% !important;
            }

            /* Hide ALL chrome — sidebar, header, nav, filter bar */
            .reports-header, .filter-section, .action-buttons,
            .sidebar, .sidebar-container, .sidebar-header,
            .sidebar-nav, .sidebar-footer, .mobile-menu-button,
            .mobile-overlay, nav, header, .header,
            #sidebar, #sidebarContainer, #mainHeader,
            [class*="sidebar"], [id*="sidebar"],
            .top-bar, .topbar, .navbar, .nav-wrapper,
            .filter-actions, #lastRefreshTime,
            .btn, button:not(.no-hide) { display: none !important; }

            .receipt-header { display: block !important; }
            .receipt-footer { display: block !important; }

            .main-content {
                margin: 0 !important; padding: 0 !important;
                width: 100% !important; max-width: 100% !important;
                left: 0 !important; position: static !important;
                margin-left: 0 !important;
            }
            .reports-container {
                padding: 0 !important; margin: 0 !important;
                width: 100% !important; max-width: 100% !important;
            }
            .report-card {
                box-shadow: none !important; border: none !important;
                padding: 0 4mm !important; margin: 0 !important;
                background: white !important; width: 100% !important;
            }
            .report-card > h2, .report-card > p { display: none !important; }

            h3 {
                font-size: 10pt !important; font-weight: bold !important;
                text-transform: uppercase !important;
                margin: 3mm 0 1mm !important; padding: 1mm 0 !important;
                border-bottom: 1px solid #000 !important;
                color: #000 !important;
            }

            /* Stats — compact horizontal list */
            .stats-grid {
                display: flex !important; flex-wrap: wrap !important;
                gap: 0 !important; margin: 1mm 0 2mm !important;
                border-top: 1px solid #000 !important;
                border-bottom: 1px solid #000 !important;
                padding: 1mm 0 !important;
            }
            .stat-card {
                flex: 1 1 auto !important; min-width: 0 !important;
                display: flex !important; align-items: center !important;
                justify-content: space-between !important;
                border: none !important; border-right: 1px dotted #999 !important;
                padding: 0.5mm 3mm !important; margin: 0 !important;
                box-shadow: none !important;
                page-break-inside: avoid !important;
            }
            .stat-card:last-child { border-right: none !important; }
            .stat-label {
                font-size: 8pt !important; color: #000 !important;
                text-transform: uppercase !important; font-weight: normal !important;
                margin: 0 !important;
            }
            .stat-value {
                font-size: 10pt !important; font-weight: bold !important;
                color: #000 !important; text-align: right !important; margin: 0 !important;
            }
            .stat-unit { font-size: 8pt !important; }

            /* Tables */
            .data-table {
                width: 100% !important; border-collapse: collapse !important;
                margin: 1mm 0 2mm !important; font-size: 9pt !important;
            }
            .data-table thead { background: none !important; }
            .data-table th {
                border-top: 1px solid #000 !important;
                border-bottom: 1px solid #000 !important;
                padding: 1mm 2mm !important;
                font-size: 8pt !important; font-weight: bold !important;
                text-transform: uppercase !important; letter-spacing: 0 !important;
                color: #000 !important;
            }
            .data-table td {
                border-bottom: 1px dotted #bbb !important;
                padding: 1mm 2mm !important; font-size: 9pt !important;
            }
            .data-table tbody tr:last-child td { border-bottom: 1px solid #000 !important; }
            .data-table tbody tr:hover { background: none !important; }

            /* Status badges — plain text with prefix */
            .status-badge {
                background: none !important; color: #000 !important;
                padding: 0 !important; border-radius: 0 !important;
                font-weight: bold !important; font-size: 9pt !important;
            }
            .status-completed::before { content: "[✓] "; }
            .status-in_progress::before { content: "[◐] "; }
            .status-pending::before { content: "[○] "; }
            .status-present::before { content: "[✓] "; }
            .status-late::before { content: "[!] "; }
            .status-absent::before { content: "[✗] "; }
            .status-excused::before { content: "[E] "; }
            .status-holiday::before { content: "[H] "; }
            .status-suspended::before { content: "[S] "; }

            /* ── Entry Month accordion — FORCE OPEN + compact ─────────── */
            .entry-month-groups { display: block !important; }
            .entry-month-card {
                margin-bottom: 4mm !important;
                page-break-inside: avoid !important;
                border: 1px solid #000 !important;
                border-radius: 0 !important;
            }
            .entry-month-header {
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
                background: #000 !important; color: #fff !important;
                padding: 1mm 2mm !important;
                font-size: 9pt !important; font-weight: bold !important;
                cursor: default !important;
            }
            .entry-month-left { display: flex !important; align-items: center !important; gap: 4px !important; }
            .entry-month-right { display: flex !important; align-items: center !important; gap: 4px !important; }
            .entry-month-pill { color: #fff !important; font-size: 9pt !important; font-weight: bold !important; }
            .entry-month-count { color: #ccc !important; font-size: 8pt !important; }
            .entry-month-total { color: #fff !important; font-size: 9pt !important; }
            .entry-month-total strong { color: #fff !important; }
            .entry-month-chev { display: none !important; }
            .entry-month-body {
                max-height: none !important; display: block !important;
                overflow: visible !important; background: #fff !important;
            }
            .entry-month-footer {
                display: flex !important; justify-content: flex-end !important;
                padding: 1mm 2mm !important;
                border-top: 1px solid #000 !important;
                font-size: 9pt !important; font-weight: bold !important;
                background: #f5f5f5 !important;
            }
            .entry-month-footer strong { font-weight: bold !important; }

            /* ── Top Activities Month accordion — FORCE OPEN + compact ── */
            [id^="act_m_"] {
                max-height: none !important; display: block !important;
                overflow: visible !important; background: #fff !important;
            }
            [id^="act_chev_"] { display: none !important; }

            /* ── Week accordion — FORCE OPEN + compact ─────────── */
            .att-week-groups { display: block !important; }
            .att-week-card {
                margin-bottom: 2mm !important;
                page-break-inside: avoid !important;
                border: 1px solid #000 !important;
                border-radius: 0 !important;
            }
            .att-week-header {
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
                background: #000 !important; color: #fff !important;
                padding: 1mm 2mm !important;
                font-size: 9pt !important; font-weight: bold !important;
                cursor: default !important;
            }
            .att-week-left { display: flex !important; align-items: center !important; gap: 4px !important; }
            .att-week-right { display: flex !important; align-items: center !important; gap: 4px !important; }
            .att-week-pill {
                display: inline !important;
                background: none !important; color: #fff !important;
                border: 1px solid #fff !important;
                font-size: 7pt !important; padding: 0 2mm !important;
                border-radius: 0 !important; font-weight: bold !important;
            }
            .att-week-month { color: #fff !important; font-size: 9pt !important; }
            .att-week-count { color: #ccc !important; font-size: 8pt !important; }
            .att-week-total { color: #fff !important; font-size: 9pt !important; }
            .att-week-total strong { color: #fff !important; font-weight: bold !important; }
            .att-week-chev { display: none !important; }
            .att-week-body {
                max-height: none !important; display: block !important;
                overflow: visible !important;
            }
            .att-week-footer {
                display: flex !important; justify-content: flex-end !important;
                align-items: center !important; gap: 4px !important;
                padding: 1mm 2mm !important;
                border-top: 1px solid #000 !important;
                font-size: 9pt !important; font-weight: bold !important;
                background: #f5f5f5 !important;
            }
            .att-week-footer strong { font-weight: bold !important; }

            i[data-lucide] { display: none !important; }
            small { font-size: 8pt !important; }
            strong { font-weight: bold !important; }

            @page {
                size: A4;
                margin: 8mm 8mm;
            }
        }

        @media (max-width: 768px) {
            .reports-container {
                padding: 0.5rem;
                padding-top: 60px !important;
            }

            .report-card {
                padding: 1rem;
                border-radius: 12px;
            }

            .reports-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .reports-header h1 {
                font-size: 1.4rem;
            }

            .filter-section {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                width: 100%;
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }

            /* Stats: 2 columns on mobile */
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 0.6rem;
            }

            .stat-card {
                padding: 0.85rem;
            }

            .stat-value {
                font-size: 1.4rem;
            }

            /* OJT Progress: stack vertically on mobile */
            .ojt-hours-row {
                grid-template-columns: 1fr !important;
            }

            /* Journal table: make activity column wrap nicely */
            .data-table th,
            .data-table td {
                padding: 0.6rem 0.5rem;
                font-size: 0.82rem;
            }

            /* Week accordion header wraps */
            .att-week-header {
                flex-wrap: wrap;
                gap: 0.3rem;
            }
        }

        @media (max-width: 480px) {
            .reports-container {
                padding: 0.25rem;
            }

            .report-card {
                padding: 0.75rem;
                border-radius: 10px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 0.5rem;
            }

            .stat-card {
                padding: 0.65rem 0.75rem;
            }

            .stat-value {
                font-size: 1.25rem;
            }

            .stat-label {
                font-size: 0.68rem;
            }
        }
    </style>
</head>
<body>
    <?php include_once __DIR__ . '/../includes/header.php'; ?>
    <?php include_once __DIR__ . '/../includes/sidebar.php'; ?>
    
    <main class="main-content" id="mainContent">
        <div class="reports-container">
            <div class="reports-header">
                <h1>
                    <i data-lucide="bar-chart-3"></i>
                    Reports & Analytics
                </h1>
            </div>

            <div class="report-card">
                <form id="reportForm" method="GET" action="reports.php">
                    <div class="filter-section">
                        <div class="form-group">
                            <label for="reportType">Report Type</label>
                            <select name="type" id="reportType" required>
                                <option value="weekly" <?php echo $report_type === 'weekly' ? 'selected' : ''; ?>>Weekly Report</option>
                                <option value="monthly" <?php echo $report_type === 'monthly' ? 'selected' : ''; ?>>Monthly Report</option>
                                <option value="summary" <?php echo $report_type === 'summary' ? 'selected' : ''; ?>>Summary Report</option>
                                <option value="progress" <?php echo $report_type === 'progress' ? 'selected' : ''; ?>>Progress Report</option>
                                <option value="skills" <?php echo $report_type === 'skills' ? 'selected' : ''; ?>>Skills Report</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="startDate">Start Date</label>
                            <input type="date" name="start_date" id="startDate" value="<?php echo $start_date; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="endDate">End Date</label>
                            <input type="date" name="end_date" id="endDate" value="<?php echo $end_date; ?>" required>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <div class="dropdown">
                            <button type="button" class="btn btn-secondary" onclick="toggleExportDropdown()">
                                <i data-lucide="download"></i>
                                <span>Export</span>
                                <i data-lucide="chevron-down"></i>
                            </button>
                            <div class="dropdown-menu" id="exportDropdown">
                                <button type="button" onclick="exportReport('pdf')">
                                    <i data-lucide="file-text"></i>
                                    Export as PDF
                                </button>
                                <button type="button" onclick="exportReport('excel')">
                                    <i data-lucide="table"></i>
                                    Export as Excel
                                </button>
                                <button type="button" onclick="exportReport('csv')">
                                    <i data-lucide="file-spreadsheet"></i>
                                    Export as CSV
                                </button>
                            </div>
                        </div>

                        <button type="button" class="btn btn-secondary" onclick="printReport()">
                            <i data-lucide="printer"></i>
                            <span>Print</span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="report-card">
                <!-- Receipt Header (only visible in print) -->
                <div class="receipt-header" style="display: none;">
                    <div style="text-align: center; margin-bottom: 3mm; font-family: 'Courier New', monospace;">
                        <div style="font-size: 14pt; font-weight: bold;">OJT MANAGEMENT SYSTEM</div>
                        <div style="font-size: 9pt; margin-top: 1mm;">================================</div>
                        <div style="font-size: 9pt; margin-top: 1mm; text-align: left; line-height: 1.5;">
                            Student: <?php echo htmlspecialchars($user_info['name'] ?? 'N/A'); ?> &nbsp;|&nbsp;
                            ID: <?php echo htmlspecialchars($user_info['student_id'] ?? 'N/A'); ?><br>
                            Company: <?php echo htmlspecialchars($user_info['company'] ?? 'N/A'); ?> &nbsp;|&nbsp;
                            Dept: <?php echo htmlspecialchars($user_info['department'] ?? 'N/A'); ?><br>
                            Date: <?php echo date('M d, Y g:i A'); ?>
                        </div>
                        <div style="font-size: 9pt; margin-top: 1mm;">================================</div>
                    </div>
                </div>
                
                <h2 style="margin: 0 0 1.5rem; color: var(--text-primary); font-size: 1.5rem; font-weight: 600;">
                    <?php echo htmlspecialchars($report_title); ?>
                </h2>
                <p style="color: var(--text-secondary); margin-bottom: 2rem;">
                    Period: <?php echo $data['period'] ?? 'N/A'; ?>
                </p>

                <?php if (isset($error_message)): ?>
                    <div style="padding: 1rem; background: #fee2e2; border: 1px solid #fecaca; border-radius: 8px; color: #dc2626; margin-bottom: 1.5rem;">
                        <i data-lucide="alert-circle"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($data['summary'])): ?>
                    <h3 style="margin: 2rem 0 1rem; color: #1e293b; font-size: 1.25rem; font-weight: 600;">
                        OJT Journal Summary
                    </h3>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-label">Total Entries</div>
                            <div class="stat-value"><?= $data['summary']['total_entries'] ?? 0 ?></div>
                        </div>
                        <div class="stat-card" style="border-color: var(--info-color);">
                            <div class="stat-label">Completed</div>
                            <div class="stat-value"><?= $data['summary']['completed_entries'] ?? 0 ?></div>
                        </div>
                        <?php if (isset($data['summary']['avg_hours_per_day'])): ?>
                        <div class="stat-card" style="border-color: var(--warning-color);">
                            <div class="stat-label">Avg. Hours/Day</div>
                            <div class="stat-value">
                                <?= number_format($data['summary']['avg_hours_per_day'], 1) ?>
                                <span class="stat-unit">hrs</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($data['attendance_summary'])): ?>
                    <?php
                    $consumedMins    = (int)($data['ojt_consumed_minutes'] ?? 0);
                    $consumedHrs     = $consumedMins / 60;
                    $consumedH       = floor($consumedMins / 60);
                    $consumedM       = $consumedMins % 60;
                    $consumedDisplay = $consumedH . 'h' . ($consumedM > 0 ? ' ' . $consumedM . 'm' : '');
                    $requiredHrs     = (int)($data['ojt_required'] ?? 0);
                    $pct             = $requiredHrs > 0 ? min(100, round(($consumedHrs / $requiredHrs) * 100, 1)) : 0;
                    $barColor        = $pct >= 100 ? '#22c55e' : ($pct >= 60 ? '#3b82f6' : ($pct >= 30 ? '#f59e0b' : '#ef4444'));
                    ?>

                    <h3 style="margin: 2rem 0 1rem; color: #1e293b; font-size: 1.25rem; font-weight: 600;">
                        Attendance Summary
                    </h3>

                    <!-- Row 1: Day counts -->
                    <div class="stats-grid" style="margin-bottom:1rem;">
                        <div class="stat-card" style="border-color: var(--primary-color);">
                            <div class="stat-label">Total Days</div>
                            <div class="stat-value"><?= $data['attendance_summary']['total_days'] ?? 0 ?></div>
                        </div>
                        <div class="stat-card" style="border-color: var(--success-color);">
                            <div class="stat-label">Present Days</div>
                            <div class="stat-value"><?= $data['attendance_summary']['present_days'] ?? 0 ?></div>
                        </div>
                        <?php if (isset($data['attendance_summary']['late_days'])): ?>
                        <div class="stat-card" style="border-color: var(--warning-color);">
                            <div class="stat-label">Late Days</div>
                            <div class="stat-value"><?= $data['attendance_summary']['late_days'] ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if (isset($data['attendance_summary']['avg_duration_minutes']) && $data['attendance_summary']['avg_duration_minutes']): ?>
                        <div class="stat-card" style="border-color: var(--info-color);">
                            <div class="stat-label">Avg. Duration / Day</div>
                            <div class="stat-value">
                                <?= number_format($data['attendance_summary']['avg_duration_minutes'] / 60, 1) ?>
                                <span class="stat-unit">hrs</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Row 2: Hours consumed + OJT progress side by side -->
                    <div class="ojt-hours-row" style="display:grid; grid-template-columns:<?= $requiredHrs > 0 ? '1fr 2fr' : '1fr' ?>; gap:1rem; margin-bottom:1.5rem;">

                        <!-- Total Hours Consumed -->
                        <div class="stat-card" style="border-color:#6366f1; background:linear-gradient(135deg,#f5f3ff 0%,#fff 100%);">
                            <div class="stat-label" style="color:#6366f1;">Total Hours Consumed</div>
                            <div style="font-size:1.8rem; font-weight:800; color:#4f46e5; margin:0.3rem 0 0.1rem; line-height:1;">
                                <?= number_format($consumedHrs, 1) ?><span style="font-size:0.9rem; font-weight:500; color:#6366f1;"> hrs</span>
                            </div>
                            <div style="font-size:0.75rem; color:#94a3b8;">
                                <?= $consumedDisplay ?> · attendance duration
                            </div>
                        </div>

                        <?php if ($requiredHrs > 0): ?>
                        <!-- OJT Progress -->
                        <div class="stat-card" style="border-color:<?= $barColor ?>; background:linear-gradient(135deg,#f8fafc 0%,#fff 100%);">
                            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.4rem; flex-wrap:wrap; gap:0.25rem;">
                                <div class="stat-label" style="color:<?= $barColor ?>; margin:0;">OJT Hours Progress</div>
                                <span style="font-size:0.9rem; font-weight:800; color:<?= $barColor ?>;"><?= $pct ?>%</span>
                            </div>
                            <div style="display:flex; align-items:baseline; gap:0.3rem; margin-bottom:0.6rem; flex-wrap:wrap;">
                                <span style="font-size:1.6rem; font-weight:800; color:<?= $barColor ?>; line-height:1;"><?= number_format($consumedHrs, 1) ?></span>
                                <span style="font-size:0.85rem; color:#64748b; font-weight:600; white-space:nowrap;">/ <?= $requiredHrs ?> hrs</span>
                            </div>
                            <div style="background:#e2e8f0; border-radius:999px; height:10px; overflow:hidden; margin-bottom:0.45rem;">
                                <div style="height:100%; width:<?= $pct ?>%; background:<?= $barColor ?>; border-radius:999px; transition:width .4s ease;"></div>
                            </div>
                            <div style="font-size:0.75rem; color:#64748b;">
                                <?php if ($pct >= 100): ?>
                                    🎉 OJT hours requirement completed!
                                <?php else:
                                    $remaining = $requiredHrs - $consumedHrs; ?>
                                    <strong style="color:<?= $barColor ?>;"><?= number_format($remaining, 1) ?> hrs</strong> remaining
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div>
                <?php endif; ?>
                
                <?php if (!empty($data['attendance_data'])): ?>
                    <h3 style="margin: 2rem 0 1rem; color: #1e293b; font-size: 1.25rem; font-weight: 600;">
                        Attendance Details
                    </h3>

                    <?php
                    // Group attendance records by week-of-month
                    $attSorted = array_reverse($data['attendance_data']); // oldest → newest
                    $attGroups = []; $attOrder = [];
                    foreach ($attSorted as $pa) {
                        $ts   = strtotime($pa['date']);
                        $wNum = (int)ceil(date('j',$ts)/7);
                        $wKey = date('Y-n',$ts).'-W'.$wNum;
                        if (!isset($attGroups[$wKey])) {
                            $attGroups[$wKey] = ['weekNum'=>$wNum,'month'=>date('F Y',$ts),'rows'=>[]];
                            $attOrder[] = $wKey;
                        }
                        $attGroups[$wKey]['rows'][] = $pa;
                    }
                    $attOrder = array_reverse($attOrder); // newest week first
                    ?>

                    <div class="att-week-groups">
                    <?php foreach ($attOrder as $wkIdx => $wKey):
                        $wg = $attGroups[$wKey];
                        $wkId = 'rpt_wk_'.preg_replace('/[^a-z0-9]/i','_',$wKey);
                        $isFirst = ($wkIdx === 0);
                        // Compute week total
                        $wkMins = 0;
                        foreach ($wg['rows'] as $pa) {
                            $ds = resolveAttStatus($pa);
                            if ($ds === 'excused') {
                                $et = attExcusedTimes($pa);
                                $wkMins += $et['dur_mins'];
                            } elseif (!attIsNoTime($ds) && ($pa['duration_minutes']??0)>0) {
                                $wkMins += $pa['duration_minutes'];
                            }
                        }
                        $wH = floor($wkMins/60); $wM = $wkMins%60;
                        $wkDur = $wkMins > 0 ? $wH.'h '.($wM>0?$wM.'m':'') : '—';
                        $rCnt = count($wg['rows']);
                    ?>
                    <div class="att-week-card">
                        <div class="att-week-header" onclick="toggleRptWeek('<?= $wkId ?>')">
                            <div class="att-week-left">
                                <span class="att-week-pill">WEEK <?= $wg['weekNum'] ?></span>
                                <span class="att-week-month"><?= $wg['month'] ?></span>
                                <span class="att-week-count">· <?= $rCnt ?> record<?= $rCnt!==1?'s':'' ?></span>
                            </div>
                            <div class="att-week-right">
                                <span class="att-week-total">Total: <strong><?= $wkDur ?></strong></span>
                                <i data-lucide="chevron-up" id="rpt_chev_<?= $wkId ?>" class="att-week-chev<?= $isFirst?'':' rotated' ?>"></i>
                            </div>
                        </div>
                        <div class="att-week-body<?= $isFirst?' open':'' ?>" id="<?= $wkId ?>">
                            <div style="overflow-x:auto;-webkit-overflow-scrolling:touch;">
                            <table class="data-table" style="min-width:540px;">
                                <thead><tr>
                                    <th>Date</th><th>Check In</th><th>Lunch Out</th><th>Lunch In</th><th>Check Out</th><th>Duration</th><th>Status</th>
                                </tr></thead>
                                <tbody>
                                <?php foreach (array_reverse($wg['rows']) as $att):
                                    $ds = resolveAttStatus($att);
                                    $noTime = attIsNoTime($ds);
                                    $statusColors = [
                                        'present'  =>'#16a34a','late'=>'#d97706','absent'=>'#dc2626',
                                        'excused'  =>'#2563eb','holiday'=>'#7c3aed','suspended'=>'#c2410c',
                                    ];
                                    $statusBgs = [
                                        'present'  =>'rgba(34,197,94,.1)','late'=>'rgba(245,158,11,.1)',
                                        'absent'   =>'rgba(239,68,68,.1)','excused'=>'rgba(59,130,246,.1)',
                                        'holiday'  =>'rgba(139,92,246,.1)','suspended'=>'rgba(249,115,22,.1)',
                                    ];
                                    $sc = $statusColors[$ds] ?? '#374151';
                                    $sb = $statusBgs[$ds]    ?? 'rgba(107,114,128,.1)';
                                    $icons = ['present'=>'check-circle','late'=>'clock','absent'=>'x-circle',
                                              'excused'=>'clipboard','holiday'=>'party-popper','suspended'=>'ban'];
                                    $ic = $icons[$ds] ?? 'circle';
                                ?>
                                <tr>
                                    <td><?= date('M j, Y (D)', strtotime($att['date'])) ?></td>
                                    <?php
                                    if ($ds === 'excused') {
                                        $et = attExcusedTimes($att);
                                        $ci = $et['check_in']; $lo = $et['lunch_out']; $li = $et['lunch_in']; $co = $et['check_out'];
                                        $dh = $et['dur_h']; $dm = $et['dur_m']; $dmins = $et['dur_mins'];
                                    } else {
                                        $ci = (!$noTime && $att['check_in_time'] && date('H:i:s', strtotime($att['check_in_time'])) !== '00:00:00') ? date('g:i A', strtotime($att['check_in_time'])) : null;
                                        $lo = (!$noTime && !empty($att['lunch_out_time'])) ? date('g:i A', strtotime($att['lunch_out_time'])) : null;
                                        $li = (!$noTime && !empty($att['lunch_in_time']))  ? date('g:i A', strtotime($att['lunch_in_time'])) : null;
                                        $co = (!$noTime && $att['check_out_time']) ? date('g:i A', strtotime($att['check_out_time'])) : null;
                                        $dmins = (!$noTime && ($att['duration_minutes']??0)>0) ? (int)$att['duration_minutes'] : 0;
                                        $dh = $dmins > 0 ? floor($dmins/60) : null;
                                        $dm = $dmins > 0 ? $dmins%60 : null;
                                    }
                                    ?>
                                    <td><?php if ($ci): ?>
                                        <i data-lucide="log-in" style="width:14px;height:14px;color:#22c55e;vertical-align:middle;"></i>
                                        <?= $ci ?>
                                    <?php else: ?><span style="color:#9ca3af;">—</span><?php endif; ?></td>
                                    <td><?php if ($lo): ?>
                                        <i data-lucide="coffee" style="width:14px;height:14px;color:#f59e0b;vertical-align:middle;"></i>
                                        <?= $lo ?>
                                    <?php else: ?><span style="color:#9ca3af;">—</span><?php endif; ?></td>
                                    <td><?php if ($li): ?>
                                        <i data-lucide="sunrise" style="width:14px;height:14px;color:#10b981;vertical-align:middle;"></i>
                                        <?= $li ?>
                                    <?php else: ?><span style="color:#9ca3af;">—</span><?php endif; ?></td>
                                    <td><?php if ($co): ?>
                                        <i data-lucide="log-out" style="width:14px;height:14px;color:#ef4444;vertical-align:middle;"></i>
                                        <?= $co ?>
                                    <?php else: ?><span style="color:#9ca3af;">—</span><?php endif; ?></td>
                                    <td><?php if ($dh !== null):
                                        echo "<strong>{$dh}h {$dm}m</strong>";
                                    else: ?><span style="color:#9ca3af;">—</span><?php endif; ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $ds ?>" style="background:<?= $sb ?>;color:<?= $sc ?>;">
                                            <i data-lucide="<?= $ic ?>" style="width:13px;height:13px;"></i>
                                            <?= ucfirst($ds) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            </div>
                            <div class="att-week-footer">
                                Week total: <strong><?= $wkDur ?></strong>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>

                <?php endif; ?>
                
                <?php if (!empty($data['top_activities'])): ?>
                    <?php
                    // Group top activities by Year-Month (sorted Jan → Dec)
                    $actGroups = [];
                    $grandActivityHours = 0;
                    foreach ($data['top_activities'] as $activity) {
                        $mKey = date('Y-m', strtotime($activity['entry_date']));
                        if (!isset($actGroups[$mKey])) {
                            $actGroups[$mKey] = ['label' => date('F Y', strtotime($activity['entry_date'])), 'rows' => [], 'total_hours' => 0];
                        }
                        $actGroups[$mKey]['rows'][]       = $activity;
                        $actGroups[$mKey]['total_hours'] += (float)$activity['hours_spent'];
                        $grandActivityHours += (float)$activity['hours_spent'];
                    }
                    ksort($actGroups); // January first
                    $actOrder = array_keys($actGroups);
                    ?>
                    <h3 style="margin: 2rem 0 1rem; color: #1e293b; font-size: 1.25rem; font-weight: 600;">
                        OJT Journal &#8212; Top Activities
                        <span style="font-size:0.8rem; font-weight:500; color:#64748b; margin-left:0.5rem;">
                            (<?= count($data['top_activities']) ?> total &nbsp;&middot;&nbsp; <?= number_format($grandActivityHours,1) ?> hrs)
                        </span>
                    </h3>

                    <div style="display:flex; flex-direction:column; gap:0.75rem;">
                    <?php foreach ($actOrder as $aIdx => $mKey):
                        $ag      = $actGroups[$mKey];
                        $aId     = 'act_m_' . preg_replace('/[^a-z0-9]/i','_',$mKey);
                        $isFirst = ($aIdx === 0);
                        $aCnt    = count($ag['rows']);
                    ?>
                    <div style="border-radius:10px; overflow:hidden; border:1px solid rgba(59,130,246,.25); box-shadow:0 2px 8px rgba(0,0,0,.05);">
                        <div onclick="toggleActMonth('<?= $aId ?>')"
                             style="cursor:pointer; user-select:none; background:#1e293b; padding:.6rem 1rem;">
                            <!-- ===== divider header ===== -->
                            <div style="display:flex; align-items:center; gap:0.5rem; color:#fff;">
                                <span style="flex:1; border-top:2px solid #475569; display:block;"></span>
                                <span style="font-family:monospace; font-size:.7rem; color:#94a3b8; letter-spacing:.05em;">===</span>
                                <span style="font-size:.9rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; white-space:nowrap;"><?= $ag['label'] ?></span>
                                <span style="font-size:.72rem; color:#94a3b8; white-space:nowrap;"><?= $aCnt ?> activit<?= $aCnt !== 1 ? 'ies' : 'y' ?> &middot; <?= number_format($ag['total_hours'],1) ?> hrs</span>
                                <span style="font-family:monospace; font-size:.7rem; color:#94a3b8; letter-spacing:.05em;">===</span>
                                <span style="flex:1; border-top:2px solid #475569; display:block;"></span>
                                <i data-lucide="chevron-up" id="act_chev_<?= $aId ?>" style="color:#94a3b8; width:14px; height:14px; transition:transform .25s; flex-shrink:0;<?= $isFirst ? '' : ' transform:rotate(180deg);' ?>"></i>
                            </div>
                        </div>
                        </div>
                        <div id="<?= $aId ?>" style="max-height:<?= $isFirst ? '99999px' : '0' ?>; overflow:hidden; transition:max-height .5s ease; background:#f8fafc;">
                            <div style="display:flex; flex-direction:column; gap:0.5rem; padding:0.75rem;">
                            <?php foreach ($ag['rows'] as $activity): ?>
                                <div style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:0.8rem 1rem; display:grid; grid-template-columns:auto 1fr auto; gap:0.75rem; align-items:start;">
                                    <div style="text-align:center; min-width:48px; background:#eff6ff; border-radius:8px; padding:0.35rem 0.4rem;">
                                        <div style="font-size:0.6rem; font-weight:700; text-transform:uppercase; color:#93c5fd; line-height:1;"><?= date('M', strtotime($activity['entry_date'])) ?></div>
                                        <div style="font-size:1.25rem; font-weight:800; color:#1e293b; line-height:1.1;"><?= date('j', strtotime($activity['entry_date'])) ?></div>
                                        <div style="font-size:0.6rem; color:#94a3b8;"><?= date('D', strtotime($activity['entry_date'])) ?></div>
                                    </div>
                                    <div>
                                        <div style="font-weight:700; color:#1e293b; font-size:0.88rem; margin-bottom:0.2rem;"><?= htmlspecialchars($activity['title']) ?></div>
                                        <?php if (!empty($activity['description'])): ?>
                                            <div style="font-size:0.78rem; color:#64748b; line-height:1.4;"><?= htmlspecialchars($activity['description']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($activity['supervisor'])): ?>
                                            <div style="font-size:0.72rem; color:#94a3b8; margin-top:0.35rem;">
                                                <i data-lucide="user" style="width:11px;height:11px;vertical-align:middle;"></i>
                                                <?= htmlspecialchars($activity['supervisor']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="background:linear-gradient(135deg,#3b82f6,#2563eb); color:#fff; border-radius:8px; padding:0.35rem 0.6rem; text-align:center; white-space:nowrap; min-width:52px;">
                                        <div style="font-size:0.95rem; font-weight:800; line-height:1.1;"><?= number_format($activity['hours_spent'], 1) ?></div>
                                        <div style="font-size:0.6rem; opacity:.85; font-weight:600;">hrs</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            </div>
                            <div style="display:flex; align-items:center; justify-content:flex-end; gap:.4rem; padding:.45rem .9rem; background:rgba(59,130,246,.07); border-top:1px solid rgba(59,130,246,.2); font-size:.78rem; color:#64748b;">
                                Month total: <strong style="font-size:.825rem; font-weight:800; color:#1d4ed8;"><?= number_format($ag['total_hours'],1) ?> hrs</strong>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>

                    <div style="text-align:right; margin-top:0.75rem; padding:0.6rem 1rem; background:#f1f5f9; border-radius:8px; font-size:0.85rem; color:#475569;">
                        Grand Total: <strong style="color:#1e293b;"><?= number_format($grandActivityHours,1) ?> hrs</strong>
                        &nbsp;&middot;&nbsp; <?= count($data['top_activities']) ?> activities
                    </div>
                <?php endif; ?>

                <?php if (!empty($data['entries'])): ?>
                    <?php
                    // Group entries by Year-Month (sorted Jan → Dec)
                    $entryGroups = [];
                    foreach ($data['entries'] as $ent) {
                        $mKey = date('Y-m', strtotime($ent['entry_date']));
                        if (!isset($entryGroups[$mKey])) {
                            $entryGroups[$mKey] = [
                                'label'       => date('F Y', strtotime($ent['entry_date'])),
                                'rows'        => [],
                                'total_hours' => 0,
                            ];
                        }
                        $entryGroups[$mKey]['rows'][]       = $ent;
                        $entryGroups[$mKey]['total_hours'] += (float)$ent['hours_spent'];
                    }
                    ksort($entryGroups); // January first
                    $entryOrder = array_keys($entryGroups);
                    $grandTotalHours = array_sum(array_column($entryGroups, 'total_hours'));
                    ?>

                    <h3 style="margin: 2rem 0 1rem; color: #1e293b; font-size: 1.25rem; font-weight: 600;">
                        OJT Journal Entries
                        <span style="font-size:0.8rem; font-weight:500; color:#64748b; margin-left:0.5rem;">
                            (<?= count($data['entries']) ?> total &nbsp;&middot;&nbsp; <?= number_format($grandTotalHours,1) ?> hrs)
                        </span>
                    </h3>

                    <div class="entry-month-groups">
                    <?php foreach ($entryOrder as $mIdx => $mKey):
                        $mg      = $entryGroups[$mKey];
                        $mId     = 'ent_m_' . preg_replace('/[^a-z0-9]/i','_',$mKey);
                        $isFirstM = ($mIdx === 0);
                        $eCnt    = count($mg['rows']);
                    ?>
                    <div class="entry-month-card">
                        <div class="entry-month-header" onclick="toggleEntryMonth('<?= $mId ?>')">
                            <!-- ===== divider header ===== -->
                            <div style="display:flex; align-items:center; gap:0.5rem; width:100%;">
                                <span style="flex:1; border-top:2px solid rgba(255,255,255,.3); display:block;"></span>
                                <span style="font-family:monospace; font-size:.7rem; color:rgba(255,255,255,.5); letter-spacing:.05em;">===</span>
                                <span class="entry-month-pill"><?= $mg['label'] ?></span>
                                <span class="entry-month-count"><?= $eCnt ?> entr<?= $eCnt !== 1 ? 'ies' : 'y' ?> &middot; <?= number_format($mg['total_hours'],1) ?> hrs</span>
                                <span style="font-family:monospace; font-size:.7rem; color:rgba(255,255,255,.5); letter-spacing:.05em;">===</span>
                                <span style="flex:1; border-top:2px solid rgba(255,255,255,.3); display:block;"></span>
                                <i data-lucide="chevron-up" id="ent_chev_<?= $mId ?>" class="entry-month-chev<?= $isFirstM ? '' : ' rotated' ?>"></i>
                            </div>
                        </div>
                        <div class="entry-month-body<?= $isFirstM ? ' open' : '' ?>" id="<?= $mId ?>">
                            <div style="display:flex; flex-direction:column; gap:0.5rem; padding:0.75rem;">
                            <?php foreach ($mg['rows'] as $entry):
                                $stColors = ['completed'=>'#16a34a','in_progress'=>'#d97706','pending'=>'#2563eb'];
                                $stBgs    = ['completed'=>'rgba(34,197,94,.1)','in_progress'=>'rgba(245,158,11,.1)','pending'=>'rgba(59,130,246,.1)'];
                                $sc = $stColors[$entry['status']] ?? '#475569';
                                $sb = $stBgs[$entry['status']]    ?? 'rgba(107,114,128,.1)';
                            ?>
                                <div style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:0.8rem 1rem; display:grid; grid-template-columns:auto 1fr auto; gap:0.75rem; align-items:start;">
                                    <!-- Date pill -->
                                    <div style="text-align:center; min-width:44px; background:#f1f5f9; border-radius:8px; padding:0.35rem 0.4rem;">
                                        <div style="font-size:0.6rem; font-weight:700; text-transform:uppercase; color:#94a3b8; line-height:1;"><?= date('M', strtotime($entry['entry_date'])) ?></div>
                                        <div style="font-size:1.25rem; font-weight:800; color:#1e293b; line-height:1.1;"><?= date('j', strtotime($entry['entry_date'])) ?></div>
                                        <div style="font-size:0.6rem; color:#94a3b8;"><?= date('D', strtotime($entry['entry_date'])) ?></div>
                                    </div>
                                    <!-- Content -->
                                    <div>
                                        <div style="font-weight:700; color:#1e293b; font-size:0.88rem; margin-bottom:0.2rem;"><?= htmlspecialchars($entry['title']) ?></div>
                                        <?php if (!empty($entry['description'])): ?>
                                            <div style="font-size:0.78rem; color:#64748b; line-height:1.4;"><?= htmlspecialchars($entry['description']) ?></div>
                                        <?php endif; ?>
                                        <span style="display:inline-block; margin-top:0.35rem; font-size:0.7rem; font-weight:600; padding:0.15rem 0.5rem; border-radius:20px; background:<?= $sb ?>; color:<?= $sc ?>;">
                                            <?= ucfirst(str_replace('_', ' ', $entry['status'])) ?>
                                        </span>
                                    </div>
                                    <!-- Hours badge -->
                                    <div style="background:linear-gradient(135deg,#10b981,#059669); color:#fff; border-radius:8px; padding:0.35rem 0.6rem; text-align:center; white-space:nowrap; min-width:48px;">
                                        <div style="font-size:0.95rem; font-weight:800; line-height:1.1;"><?= number_format($entry['hours_spent'], 1) ?></div>
                                        <div style="font-size:0.6rem; opacity:.85; font-weight:600;">hrs</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            </div>
                            <div class="entry-month-footer">
                                Month total: <strong><?= number_format($mg['total_hours'],1) ?> hrs</strong>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>

                    <!-- Grand total -->
                    <div style="text-align:right; margin-top:0.75rem; padding:0.6rem 1rem; background:#f1f5f9; border-radius:8px; font-size:0.85rem; color:#475569;">
                        Grand Total: <strong style="color:#1e293b;"><?= number_format($grandTotalHours,1) ?> hrs</strong>
                        &nbsp;&middot;&nbsp; <?= count($data['entries']) ?> entries
                    </div>
                <?php endif; ?>
                
                <?php if (empty($data['top_activities']) && empty($data['entries']) && empty($data['summary']) && empty($data['attendance_data'])): ?>
                    <div style="text-align: center; padding: 3rem; color: #64748b;">
                        <i data-lucide="inbox" style="width: 64px; height: 64px; margin-bottom: 1rem;"></i>
                        <p style="font-size: 1.1rem;">No data available for the selected period.</p>
                        <p>Try adjusting your date range or report type.</p>
                    </div>
                <?php endif; ?>
                
                <!-- Receipt Footer (only visible in print) -->
                <div class="receipt-footer" style="display: none;">
                    <div style="text-align: center; margin-top: 4mm; padding-top: 3mm; border-top: 1px dashed #000; font-family: 'Courier New', monospace; font-size: 9pt;">
                        <div style="margin-bottom: 4mm; text-align: left;">
                            HTI : ______________________________<br>
                            OJT Instructor : ______________________________
                        </div>
                        <div style="font-weight: bold;">THANK YOU! Keep up the great work!</div>
                        <div style="margin-top: 2mm;">Generated: <?php echo date('Y-m-d H:i:s'); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();

        // ── Week accordion for attendance ─────────────────────────────
        function toggleRptWeek(wkId) {
            const body   = document.getElementById(wkId);
            const chev   = document.getElementById('rpt_chev_' + wkId);
            if (!body) return;
            body.classList.toggle('open');
            if (chev) chev.classList.toggle('rotated');
        }

        // ── Month accordion for OJT entries ───────────────────────────
        function toggleEntryMonth(mId) {
            const body = document.getElementById(mId);
            const chev = document.getElementById('ent_chev_' + mId);
            if (!body) return;
            body.classList.toggle('open');
            if (chev) chev.classList.toggle('rotated');
        }

        // ── Month accordion for Top Activities ────────────────────────
        function toggleActMonth(aId) {
            const body = document.getElementById(aId);
            const chev = document.getElementById('act_chev_' + aId);
            if (!body) return;
            const isOpen = body.style.maxHeight !== '0px' && body.style.maxHeight !== '0';
            body.style.maxHeight = isOpen ? '0' : '99999px';
            if (chev) chev.style.transform = isOpen ? 'rotate(180deg)' : 'rotate(0deg)';
        }
        
        document.getElementById('reportForm').addEventListener('submit', function(e) {
            const startDate = new Date(document.getElementById('startDate').value);
            const endDate = new Date(document.getElementById('endDate').value);
            
            if (startDate > endDate) {
                e.preventDefault();
                alert('Start date cannot be after end date!');
                return false;
            }
            
            const submitBtn = this.querySelector('.btn-primary');
            submitBtn.innerHTML = '<i data-lucide="loader" class="spinning"></i> <span>Generating...</span>';
            lucide.createIcons();
        });
        
        
        function toggleExportDropdown() {
            const dropdown = document.getElementById('exportDropdown');
            dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
        }
        
        function exportReport(format) {
            const reportType = document.getElementById('reportType').value;
            const startDate  = document.getElementById('startDate') ? document.getElementById('startDate').value : '';
            const endDate    = document.getElementById('endDate')   ? document.getElementById('endDate').value   : '';
            document.getElementById('exportDropdown').style.display = 'none';

            const url = `reports.php?type=${reportType}&start_date=${startDate}&end_date=${endDate}&format=${format}`;

            if (format === 'pdf') {
                // Open styled print window — user clicks "Print" then saves as PDF
                window.open(url, '_blank', 'width=900,height=700,scrollbars=yes,resizable=yes');
            } else {
                // Excel / CSV — direct download, no navigation away
                const exportBtn = document.querySelector('.dropdown .btn-secondary');
                const originalText = exportBtn.innerHTML;
                exportBtn.innerHTML = '<i data-lucide="loader" class="spinning"></i> <span>Exporting...</span>';
                lucide.createIcons();
                const a = document.createElement('a');
                a.href = url;
                a.download = '';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                setTimeout(() => {
                    exportBtn.innerHTML = originalText;
                    lucide.createIcons();
                }, 2000);
            }
        }
        
        function printReport() {
            const reportType = document.getElementById('reportType').value;
            const startDate  = document.getElementById('startDate') ? document.getElementById('startDate').value : '';
            const endDate    = document.getElementById('endDate')   ? document.getElementById('endDate').value   : '';
            const url = `reports.php?type=${reportType}&start_date=${startDate}&end_date=${endDate}&format=pdf`;
            window.open(url, '_blank', 'width=900,height=700,scrollbars=yes,resizable=yes');
        }
        
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('exportDropdown');
            const dropdownBtn = document.querySelector('.dropdown .btn-secondary');
            if (dropdown && dropdownBtn && !dropdown.contains(event.target) && !dropdownBtn.contains(event.target)) {
                dropdown.style.display = 'none';
            }
        });
    </script>
</body>
</html>