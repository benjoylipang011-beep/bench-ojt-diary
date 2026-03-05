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


$stmt = $pdo->prepare("SELECT name, email, role, student_id, company, department FROM users WHERE id = ?");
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
   
    $tcpdf_path = __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php';
    
    if (!file_exists($tcpdf_path)) {
       
        generatePrintableHTML($data, $report_type, $user_info, $start_date, $end_date, $report_title);
        exit;
    }
    
    require_once $tcpdf_path;
    
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    
    
    $pdf->SetCreator('OJT Journal System');
    $pdf->SetAuthor($user_info['name']);
    $pdf->SetTitle($report_title);
    $pdf->SetSubject('OJT Report');
    
   
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(TRUE, 15);
    
  
    $pdf->AddPage();
    
    
    $pdf->SetFont('helvetica', '', 10);
    
  
    $html = generatePDFHTML($data, $report_type, $user_info, $start_date, $end_date, $report_title);
    
   
    $pdf->writeHTML($html, true, false, true, false, '');
    
    
    $filename = sanitizeFilename($report_title . '_' . date('Y-m-d') . '.pdf');
    $pdf->Output($filename, 'D');
}

function generatePDFHTML($data, $report_type, $user_info, $start_date, $end_date, $report_title) {
    ob_start();
    ?>
    <style>
        body { font-family: 'Courier New', monospace; font-size: 9pt; line-height: 1.4; }
        h2 { font-size: 11pt; margin: 15px 0 8px 0; padding-bottom: 3px; border-bottom: 2px solid #000; text-transform: uppercase; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 12px; font-size: 8pt; }
        th { background-color: #000; color: #fff; padding: 6px 4px; text-align: left; font-weight: bold; border: 1px solid #000; }
        td { padding: 5px 4px; border: 1px solid #ccc; }
        .header-box { 
            text-align: center; 
            border-bottom: 2px dashed #000; 
            padding-bottom: 10px; 
            margin-bottom: 10px; 
        }
        .header-box h1 { 
            font-size: 16pt; 
            font-weight: bold; 
            margin: 5px 0; 
            text-transform: uppercase;
        }
        .header-box p { 
            text-align: left;
            margin: 3px 0;
            font-size: 9pt;
        }
        .divider { border-top: 1px dashed #666; margin: 8px 0; }
        .stat-grid { margin-bottom: 12px; }
        .stat-box { 
            background-color: #f5f5f5; 
            padding: 8px; 
            margin-bottom: 6px; 
            border: 1px solid #000;
        }
        .stat-label { font-weight: bold; font-size: 8pt; text-transform: uppercase; }
        .stat-value { font-size: 12pt; font-weight: bold; margin-top: 3px; }
        .badge { 
            padding: 2px 6px; 
            border-radius: 2px; 
            font-size: 7pt; 
            font-weight: bold; 
            display: inline-block;
            border: 1px solid #000;
        }
        .badge-present { background-color: #d4edda; color: #155724; }
        .badge-completed { background-color: #d1ecf1; color: #0c5460; }
        .badge-in-progress { background-color: #fff3cd; color: #856404; }
        .badge-absent { background-color: #fde8e8; color: #9b1c1c; }
        .badge-late { background-color: #fef3c7; color: #92400e; }
        .badge-excused { background-color: #dbeafe; color: #1e40af; }
        .badge-holiday { background-color: #ede9fe; color: #5b21b6; }
        .badge-suspended { background-color: #ffedd5; color: #9a3412; }
    </style>
    
    <div class="header-box">
        <h1><?php echo htmlspecialchars($report_title); ?></h1>
        <p><strong>Student:</strong> <?php echo htmlspecialchars($user_info['name']); ?></p>
        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($user_info['student_id'] ?? 'N/A'); ?></p>
        <p><strong>Company:</strong> <?php echo htmlspecialchars($user_info['company'] ?? 'N/A'); ?></p>
        <p><strong>Department:</strong> <?php echo htmlspecialchars($user_info['department'] ?? 'N/A'); ?></p>
        <p><strong>Report Period:</strong> <?php echo date('M j, Y', strtotime($start_date)) . ' - ' . date('M j, Y', strtotime($end_date)); ?></p>
        <p><strong>Generated:</strong> <?php echo date('F j, Y g:i A'); ?></p>
    </div>
    
    <?php if (!empty($data['summary'])): ?>
    <h2>OJT Journal Summary</h2>
    <div class="stat-grid">
        <div class="stat-box">
            <div class="stat-label">Total Entries</div>
            <div class="stat-value"><?php echo $data['summary']['total_entries'] ?? 0; ?></div>
        </div>
        <?php if (isset($data['summary']['completed_entries'])): ?>
        <div class="stat-box">
            <div class="stat-label">Completed</div>
            <div class="stat-value"><?php echo $data['summary']['completed_entries']; ?></div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($data['attendance_summary'])): ?>
    <h2>Attendance Summary</h2>
    <div class="stat-grid">
        <div class="stat-box">
            <div class="stat-label">Total Days Attended</div>
            <div class="stat-value"><?php echo $data['attendance_summary']['total_days'] ?? 0; ?></div>
        </div>
        <div class="stat-box">
            <div class="stat-label">Present Days</div>
            <div class="stat-value"><?php echo $data['attendance_summary']['present_days'] ?? 0; ?></div>
        </div>
        <?php if (isset($data['attendance_summary']['avg_duration_minutes']) && $data['attendance_summary']['avg_duration_minutes']): ?>
        <div class="stat-box">
            <div class="stat-label">Average Duration</div>
            <div class="stat-value"><?php echo number_format($data['attendance_summary']['avg_duration_minutes'] / 60, 1); ?> hrs</div>
        </div>
        <?php endif; ?>
        <?php
        $pCons   = (int)($data['ojt_consumed_minutes'] ?? 0);
        $pConsH  = number_format($pCons / 60, 1);
        $pReq    = (int)($data['ojt_required'] ?? 0);
        $pPct    = $pReq > 0 ? min(100, round(($pCons / 60 / $pReq) * 100, 1)) : 0;
        ?>
        <div class="stat-box">
            <div class="stat-label">Total Hours Consumed</div>
            <div class="stat-value"><?php echo $pConsH; ?> hrs</div>
        </div>
        <?php if ($pReq > 0): ?>
        <div class="stat-box" style="border: 2px solid #000;">
            <div class="stat-label">OJT Hours Progress</div>
            <div class="stat-value"><?php echo $pConsH; ?> / <?php echo $pReq; ?> hrs &nbsp; (<?php echo $pPct; ?>%)</div>
            <div style="background:#ddd; height:6px; border-radius:3px; margin-top:4px; overflow:hidden;">
                <div style="height:100%; width:<?php echo $pPct; ?>%; background:#000;"></div>
            </div>
            <div style="font-size:7pt; margin-top:3px;">
                <?php if ($pPct >= 100): echo '✓ Requirement completed!';
                else: echo number_format($pReq - ($pCons/60), 1) . ' hrs remaining'; endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($data['attendance_data'])): ?>
    <h2>Attendance Details</h2>
    <?php
    // Group by week-of-month for print
    $prtSorted = array_reverse($data['attendance_data']); // oldest first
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
    foreach ($prtOrder as $pWKey):
        $pg = $prtGroups[$pWKey];
        $pWkMins = 0;
        foreach ($pg['rows'] as $pa) {
            $ds = resolveAttStatus($pa);
            if (!attIsNoTime($ds) && ($pa['duration_minutes']??0) > 0) $pWkMins += $pa['duration_minutes'];
        }
        $pH = floor($pWkMins/60); $pM = $pWkMins%60;
        $pWkDur = $pWkMins > 0 ? $pH.'h '.($pM>0?$pM.'m':'') : '—';
    ?>
    <div style="margin-bottom:2px;padding:3px 4px;background:#000;color:#fff;font-weight:bold;font-size:8pt;">
        WEEK <?php echo $pg['weekNum']; ?> — <?php echo $pg['month']; ?> &nbsp;|&nbsp; Week Total: <?php echo $pWkDur; ?>
    </div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Check In</th>
                <th>Lunch Out</th>
                <th>Lunch In</th>
                <th>Check Out</th>
                <th>Duration</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (array_reverse($pg['rows']) as $att):
                $ds = resolveAttStatus($att);
                $noTime = attIsNoTime($ds);
            ?>
            <tr>
                <td><?php echo date('M j, Y (D)', strtotime($att['date'])); ?></td>
                <td><?php echo (!$noTime && $att['check_in_time'] && date('H:i:s', strtotime($att['check_in_time'])) !== '00:00:00') ? date('g:i A', strtotime($att['check_in_time'])) : '—'; ?></td>
                <td><?php echo (!$noTime && !empty($att['lunch_out_time'])) ? date('g:i A', strtotime($att['lunch_out_time'])) : '—'; ?></td>
                <td><?php echo (!$noTime && !empty($att['lunch_in_time']))  ? date('g:i A', strtotime($att['lunch_in_time']))  : '—'; ?></td>
                <td><?php echo (!$noTime && $att['check_out_time']) ? date('g:i A', strtotime($att['check_out_time'])) : '—'; ?></td>
                <td>
                    <?php if (!$noTime && ($att['duration_minutes']??0) > 0):
                        echo floor($att['duration_minutes']/60).'h '.($att['duration_minutes']%60).'m';
                    else: echo '—'; endif; ?>
                </td>
                <td><span class="badge badge-<?php echo $ds; ?>"><?php echo attBadgeLabel($ds); ?></span></td>
            </tr>            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endforeach; ?>
    <?php endif; ?>
    
    <?php if (!empty($data['top_activities'])): ?>
    <h2>Top Activities</h2>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Activity</th>
                <th>Hours</th>
                <th>Supervisor</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['top_activities'] as $activity): ?>
            <tr>
                <td><?php echo date('M j, Y', strtotime($activity['entry_date'])); ?></td>
                <td><?php echo htmlspecialchars($activity['title']); ?></td>
                <td><?php echo number_format($activity['hours_spent'], 2); ?> hrs</td>
                <td><?php echo htmlspecialchars($activity['supervisor'] ?? 'N/A'); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    
    <?php if (!empty($data['entries'])): ?>
    <h2>All Entries</h2>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Title</th>
                <th>Hours</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['entries'] as $entry): ?>
            <tr>
                <td><?php echo date('M j, Y', strtotime($entry['entry_date'])); ?></td>
                <td><?php echo htmlspecialchars($entry['title']); ?></td>
                <td><?php echo number_format($entry['hours_spent'], 2); ?> hrs</td>
                <td><span class="badge badge-<?php echo $entry['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $entry['status'])); ?></span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    <?php
    return ob_get_clean();
}

function generatePrintableHTML($data, $report_type, $user_info, $start_date, $end_date, $report_title) {
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title><?php echo htmlspecialchars($report_title); ?></title>
        <style>
            @media print {
                @page { margin: 1cm; }
                body { margin: 0; }
                .no-print { display: none !important; }
            }
            body { font-family: 'Courier New', monospace; padding: 20px; max-width: 800px; margin: 0 auto; }
            h1 { margin-bottom: 10px; text-align: center; text-transform: uppercase; }
            h2 { margin-top: 25px; margin-bottom: 15px; padding-bottom: 5px; border-bottom: 2px solid #000; text-transform: uppercase; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 0.9em; }
            th, td { padding: 8px; border: 1px solid #ccc; text-align: left; }
            th { background-color: #000; color: #fff; font-weight: bold; }
            .header-box { text-align: center; padding: 15px; margin-bottom: 20px; border-bottom: 2px dashed #000; }
            .header-box p { text-align: left; margin: 5px 0; }
            .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
            .stat-box { background-color: #f5f5f5; padding: 12px; border: 1px solid #000; }
            .badge { padding: 3px 8px; border-radius: 2px; font-size: 0.8em; font-weight: bold; border: 1px solid #000; }
            .badge-present { background-color: #d4edda; color: #155724; }
            .badge-completed { background-color: #d1ecf1; color: #0c5460; }
            .badge-in-progress { background-color: #fff3cd; color: #856404; }
            .no-print { margin-bottom: 20px; }
        </style>
    </head>
    <body>
        <div class="no-print">
            <button onclick="window.print()" style="padding: 10px 20px; background: #3b82f6; color: white; border: none; border-radius: 5px; cursor: pointer; margin-right: 10px;">Print / Save as PDF</button>
            <button onclick="window.close()" style="padding: 10px 20px; background: #6b7280; color: white; border: none; border-radius: 5px; cursor: pointer;">Close</button>
        </div>
        
        <?php echo generatePDFHTML($data, $report_type, $user_info, $start_date, $end_date, $report_title); ?>
        
        <script>
            // Auto-print dialog after a short delay
            setTimeout(function() {
                window.print();
            }, 500);
        </script>
    </body>
    </html>
    <?php
}

function exportReportExcel($data, $report_type, $user_info, $start_date, $end_date, $report_title, $user_id, $pdo) {
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . sanitizeFilename($report_title . '_' . date('Y-m-d')) . '.xls"');
    header('Cache-Control: max-age=0');
    
    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head>';
    echo '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">';
    echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>';
    echo '<x:Name>' . htmlspecialchars($report_title) . '</x:Name>';
    echo '<x:WorksheetOptions><x:Print><x:ValidPrinterInfo/></x:Print></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
    echo '<style>';
    echo 'body { font-family: "Courier New", monospace; }';
    echo 'table { border-collapse: collapse; width: 100%; margin-bottom: 15px; }';
    echo 'th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }';
    echo 'th { background-color: #000; color: #fff; font-weight: bold; }';
    echo '.header { text-align: center; background-color: #f5f5f5; padding: 15px; margin-bottom: 15px; border: 2px solid #000; }';
    echo '.header h1 { margin: 10px 0; text-transform: uppercase; }';
    echo '.header p { text-align: left; margin: 5px 0; }';
    echo 'h2 { margin-top: 20px; padding-bottom: 5px; border-bottom: 2px solid #000; text-transform: uppercase; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    
    // Header Information
    echo '<div class="header">';
    echo '<h1>' . htmlspecialchars($report_title) . '</h1>';
    echo '<p><strong>Student:</strong> ' . htmlspecialchars($user_info['name']) . '</p>';
    echo '<p><strong>Student ID:</strong> ' . htmlspecialchars($user_info['student_id'] ?? 'N/A') . '</p>';
    echo '<p><strong>Company:</strong> ' . htmlspecialchars($user_info['company'] ?? 'N/A') . '</p>';
    echo '<p><strong>Department:</strong> ' . htmlspecialchars($user_info['department'] ?? 'N/A') . '</p>';
    echo '<p><strong>Period:</strong> ' . date('M j, Y', strtotime($start_date)) . ' - ' . date('M j, Y', strtotime($end_date)) . '</p>';
    echo '<p><strong>Generated:</strong> ' . date('F j, Y g:i A') . '</p>';
    echo '</div>';
    echo '<br>';
    
    // Summary Statistics
    if (!empty($data['summary'])) {
        echo '<h2>Summary Statistics</h2>';
        echo '<table>';
        echo '<tr><th>Metric</th><th>Value</th></tr>';
        echo '<tr><td>Total Entries</td><td>' . ($data['summary']['total_entries'] ?? 0) . '</td></tr>';
        echo '<tr><td>Total Hours</td><td>' . number_format($data['summary']['total_hours'] ?? 0, 2) . ' hours</td></tr>';
        if (isset($data['summary']['completed_entries'])) {
            echo '<tr><td>Completed Entries</td><td>' . $data['summary']['completed_entries'] . '</td></tr>';
        }
        if (isset($data['summary']['in_progress_entries'])) {
            echo '<tr><td>In Progress Entries</td><td>' . $data['summary']['in_progress_entries'] . '</td></tr>';
        }
        if (isset($data['summary']['avg_hours_per_day'])) {
            echo '<tr><td>Average Hours per Day</td><td>' . number_format($data['summary']['avg_hours_per_day'], 2) . ' hours</td></tr>';
        }
        echo '</table>';
        echo '<br><br>';
    }
    
    // Attendance Summary
    if (!empty($data['attendance_summary'])) {
        echo '<h2>Attendance Summary</h2>';
        echo '<table>';
        echo '<tr><th>Metric</th><th>Value</th></tr>';
        echo '<tr><td>Total Days Attended</td><td>' . ($data['attendance_summary']['total_days'] ?? 0) . '</td></tr>';
        echo '<tr><td>Present Days</td><td>' . ($data['attendance_summary']['present_days'] ?? 0) . '</td></tr>';
        if (isset($data['attendance_summary']['late_days'])) {
            echo '<tr><td>Late Days</td><td>' . $data['attendance_summary']['late_days'] . '</td></tr>';
        }
        if (isset($data['attendance_summary']['absent_days'])) {
            echo '<tr><td>Absent Days</td><td>' . $data['attendance_summary']['absent_days'] . '</td></tr>';
        }
        if (isset($data['attendance_summary']['avg_duration_minutes']) && $data['attendance_summary']['avg_duration_minutes']) {
            $avgHours = $data['attendance_summary']['avg_duration_minutes'] / 60;
            echo '<tr><td>Average Duration per Day</td><td>' . number_format($avgHours, 2) . ' hours</td></tr>';
        }
        echo '</table>';
        echo '<br><br>';
    }
    
    // Attendance Details
    if (!empty($data['attendance_data'])) {
        echo '<h2>Attendance Details</h2>';
        echo '<table>';
        echo '<tr>';
        echo '<th>Date</th>';
        echo '<th>Check In</th>';
        echo '<th>Lunch Out</th>';
        echo '<th>Lunch In</th>';
        echo '<th>Check Out</th>';
        echo '<th>Duration (Hours)</th>';
        echo '<th>Duration (Minutes)</th>';
        echo '<th>Status</th>';
        echo '</tr>';
        
        foreach ($data['attendance_data'] as $att) {
            $ds = resolveAttStatus($att);
            $noTime = attIsNoTime($ds);
            echo '<tr>';
            echo '<td>' . date('M j, Y (D)', strtotime($att['date'])) . '</td>';
            echo '<td>' . (!$noTime && $att['check_in_time'] && date('H:i:s', strtotime($att['check_in_time'])) !== '00:00:00' ? date('g:i A', strtotime($att['check_in_time'])) : '—') . '</td>';
            echo '<td>' . (!$noTime && !empty($att['lunch_out_time']) ? date('g:i A', strtotime($att['lunch_out_time'])) : '—') . '</td>';
            echo '<td>' . (!$noTime && !empty($att['lunch_in_time'])  ? date('g:i A', strtotime($att['lunch_in_time']))  : '—') . '</td>';
            echo '<td>' . (!$noTime && $att['check_out_time'] ? date('g:i A', strtotime($att['check_out_time'])) : '—') . '</td>';
            if (!$noTime && $att['duration_minutes']) {
                echo '<td>' . number_format($att['duration_minutes'] / 60, 2) . '</td>';
                echo '<td>' . $att['duration_minutes'] . '</td>';
            } else {
                echo '<td>—</td><td>—</td>';
            }
            echo '<td>' . ucfirst($ds) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        echo '<br><br>';
    }
    
    // Top Activities
    if (!empty($data['top_activities'])) {
        echo '<h2>Top Activities</h2>';
        echo '<table>';
        echo '<tr><th>Date</th><th>Activity</th><th>Description</th><th>Hours</th><th>Supervisor</th></tr>';
        foreach ($data['top_activities'] as $activity) {
            echo '<tr>';
            echo '<td>' . date('M j, Y', strtotime($activity['entry_date'])) . '</td>';
            echo '<td>' . htmlspecialchars($activity['title']) . '</td>';
            echo '<td>' . htmlspecialchars($activity['description'] ?? '') . '</td>';
            echo '<td>' . number_format($activity['hours_spent'], 2) . '</td>';
            echo '<td>' . htmlspecialchars($activity['supervisor'] ?? 'N/A') . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        echo '<br><br>';
    }
    
    // All Entries
    if (!empty($data['entries'])) {
        echo '<h2>All Entries</h2>';
        echo '<table>';
        echo '<tr><th>Date</th><th>Title</th><th>Description</th><th>Hours</th><th>Status</th></tr>';
        foreach ($data['entries'] as $entry) {
            echo '<tr>';
            echo '<td>' . date('M j, Y', strtotime($entry['entry_date'])) . '</td>';
            echo '<td>' . htmlspecialchars($entry['title']) . '</td>';
            echo '<td>' . htmlspecialchars($entry['description'] ?? '') . '</td>';
            echo '<td>' . number_format($entry['hours_spent'], 2) . '</td>';
            echo '<td>' . ucfirst(str_replace('_', ' ', $entry['status'])) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    }
    
    echo '</body>';
    echo '</html>';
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
    return in_array($s, ['absent', 'excused', 'holiday', 'suspended']);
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

        .reports-container {
            max-width: 1400px;
            margin: 0 auto;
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
                        <button type="button" class="btn btn-secondary" onclick="resetFilters()">
                            <i data-lucide="refresh-cw"></i>
                            <span>Reset</span>
                        </button>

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
                            if (!attIsNoTime($ds) && ($pa['duration_minutes']??0)>0) $wkMins += $pa['duration_minutes'];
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
                                    <td><?php if (!$noTime && $att['check_in_time'] && date('H:i:s', strtotime($att['check_in_time'])) !== '00:00:00'): ?>
                                        <i data-lucide="log-in" style="width:14px;height:14px;color:#22c55e;vertical-align:middle;"></i>
                                        <?= date('g:i A', strtotime($att['check_in_time'])) ?>
                                    <?php else: ?><span style="color:#9ca3af;">—</span><?php endif; ?></td>
                                    <td><?php if (!$noTime && !empty($att['lunch_out_time'])): ?>
                                        <i data-lucide="coffee" style="width:14px;height:14px;color:#f59e0b;vertical-align:middle;"></i>
                                        <?= date('g:i A', strtotime($att['lunch_out_time'])) ?>
                                    <?php else: ?><span style="color:#9ca3af;">—</span><?php endif; ?></td>
                                    <td><?php if (!$noTime && !empty($att['lunch_in_time'])): ?>
                                        <i data-lucide="sunrise" style="width:14px;height:14px;color:#10b981;vertical-align:middle;"></i>
                                        <?= date('g:i A', strtotime($att['lunch_in_time'])) ?>
                                    <?php else: ?><span style="color:#9ca3af;">—</span><?php endif; ?></td>
                                    <td><?php if (!$noTime && $att['check_out_time']): ?>
                                        <i data-lucide="log-out" style="width:14px;height:14px;color:#ef4444;vertical-align:middle;"></i>
                                        <?= date('g:i A', strtotime($att['check_out_time'])) ?>
                                    <?php else: ?><span style="color:#9ca3af;">—</span><?php endif; ?></td>
                                    <td><?php if (!$noTime && ($att['duration_minutes']??0)>0):
                                        $h=floor($att['duration_minutes']/60); $m=$att['duration_minutes']%60;
                                        echo "<strong>{$h}h {$m}m</strong>";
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
        
        function resetFilters() {
            document.getElementById('reportType').value = 'weekly';
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            document.getElementById('startDate').value = firstDay.toISOString().split('T')[0];
            document.getElementById('endDate').value = lastDay.toISOString().split('T')[0];
            document.getElementById('reportForm').submit();
        }
        
        function toggleExportDropdown() {
            const dropdown = document.getElementById('exportDropdown');
            dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
        }
        
        function exportReport(format) {
            const reportType = document.getElementById('reportType').value;
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            document.getElementById('exportDropdown').style.display = 'none';
            const exportBtn = document.querySelector('.dropdown .btn-secondary');
            const originalText = exportBtn.innerHTML;
            exportBtn.innerHTML = '<i data-lucide="loader" class="spinning"></i> <span>Exporting...</span>';
            lucide.createIcons();
            window.location.href = `reports.php?type=${reportType}&start_date=${startDate}&end_date=${endDate}&format=${format}`;
            setTimeout(() => {
                exportBtn.innerHTML = originalText;
                lucide.createIcons();
            }, 2000);
        }
        
        function printReport() { 
            window.print(); 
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