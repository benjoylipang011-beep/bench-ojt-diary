<?php
// BENCH_OJT_JOURNEY/admin/reports/generate_report.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/includes/report_functions.php';
require_once __DIR__ . '/includes/export_functions.php';

// Auth check — session uses 'user_id' + role='admin' (set by config.php)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . APP_URL . '/auth/login.php');
    exit();
}

$report_type    = trim($_GET['report_type']    ?? '');
$export_format  = trim($_GET['export_format']  ?? 'pdf');
$start_date     = trim($_GET['start_date']     ?? '');
$end_date       = trim($_GET['end_date']       ?? '');
$report_name    = trim($_GET['report_name']    ?? 'Report_' . date('Ymd_His'));
$include_summary = !empty($_GET['include_summary']);
$save_template  = !empty($_GET['save_template']);

$conn = getDBConnection();

// ─── Generate data ────────────────────────────────────────────────────────────
switch ($report_type) {
    case 'user_report':
        $data = generateUserReport($conn, $start_date, $end_date);
        break;
    case 'attendance_report':
        $data = generateAttendanceReport($conn, $start_date, $end_date);
        break;
    case 'ojt_report':
        $data = generateOJTReport($conn, $start_date, $end_date);
        break;
    case 'performance_report':
        $data = generatePerformanceReport($conn, $start_date, $end_date);
        break;
    case 'system_report':
        $data = generateSystemReport($conn, $start_date, $end_date);
        break;
    default:
        http_response_code(400);
        die('Invalid report type: ' . htmlspecialchars($report_type));
}

// ─── Export ───────────────────────────────────────────────────────────────────
switch ($export_format) {
    case 'pdf':
        generatePDF($data, $report_name, $include_summary, $start_date, $end_date);
        break;
    case 'excel':
        generateExcel($data, $report_name);
        break;
    case 'csv':
        generateCSV($data, $report_name);
        break;
    case 'print':
        generatePrintView($data, $report_name, $include_summary);
        break;
    default:
        http_response_code(400);
        die('Invalid export format');
}

// ─── Log to saved_reports (runs only if format doesn't exit() immediately) ───
// Note: all export functions call exit, so this is defensive for future formats.
if ($save_template) {
    logReportGeneration($conn, $_SESSION['user_id'], $report_type, $export_format, $report_name);
}