<?php
// BENCH_OJT_JOURNEY/admin/reports/generate_report.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . APP_URL . '/auth/login.php');
    exit();
}

// Get parameters
$report_type = $_GET['report_type'] ?? '';
$export_format = $_GET['export_format'] ?? 'pdf';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$report_name = $_GET['report_name'] ?? 'Report_' . date('Ymd_His');
$include_summary = isset($_GET['include_summary']);
$save_template = isset($_GET['save_template']);

// Get database connection
$conn = getDBConnection();

// Generate report based on type
switch ($report_type) {
    case 'user_report':
        $data = generateUserReport($conn, $start_date, $end_date);
        break;
    case 'task_report':
        $data = generateTaskReport($conn, $start_date, $end_date);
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
        die('Invalid report type');
}

// Export based on format
switch ($export_format) {
    case 'pdf':
        generatePDF($data, $report_name, $include_summary);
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
        die('Invalid export format');
}

// Save report template if requested
if ($save_template) {
    saveReportTemplate($conn, $_SESSION['admin_id'], $report_type, $report_name, $export_format);
}

/**
 * Generate User Report
 */
function generateUserReport($conn, $start_date, $end_date) {
    $query = "SELECT * FROM users WHERE role = 'student'";
    $params = [];
    $types = '';
    
    if ($start_date && $end_date) {
        $query .= " AND created_at BETWEEN ? AND ?";
        $params[] = $start_date;
        $params[] = $end_date;
        $types .= 'ss';
    }
    
    if (!empty($params)) {
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($query);
    }
    
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    
    return [
        'title' => 'User Report',
        'columns' => ['ID', 'Name', 'Email', 'Company', 'Position', 'Created Date'],
        'data' => $users,
        'summary' => 'Total Users: ' . count($users)
    ];
}

/**
 * Generate Task Report
 */
function generateTaskReport($conn, $start_date, $end_date) {
    $query = "SELECT t.*, u.name as assignee_name 
              FROM tasks t 
              LEFT JOIN users u ON t.assignee_id = u.id";
    $params = [];
    $types = '';
    
    if ($start_date && $end_date) {
        $query .= " WHERE t.created_at BETWEEN ? AND ?";
        $params[] = $start_date;
        $params[] = $end_date;
        $types .= 'ss';
    }
    
    if (!empty($params)) {
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($query);
    }
    
    $tasks = [];
    while ($row = $result->fetch_assoc()) {
        $tasks[] = $row;
    }
    
    return [
        'title' => 'Task Report',
        'columns' => ['ID', 'Title', 'Status', 'Priority', 'Assignee', 'Due Date'],
        'data' => $tasks,
        'summary' => 'Total Tasks: ' . count($tasks)
    ];
}
/**
 * Generate Attendance Report
 */
function generateAttendanceReport($conn, $start_date, $end_date) {
    $query = "SELECT a.*, u.name as student_name, u.email,
              DATE(a.check_in) as date,
              TIME(a.check_in) as time_in,
              TIME(a.check_out) as time_out
              FROM attendance a 
              LEFT JOIN users u ON a.user_id = u.id
              WHERE 1=1";
    $params = [];
    $types = '';
    
    if ($start_date && $end_date) {
        $query .= " AND DATE(a.check_in) BETWEEN ? AND ?";
        $params[] = $start_date;
        $params[] = $end_date;
        $types .= 'ss';
    }
    
    $query .= " ORDER BY a.check_in DESC";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($query);
    }
    
    $attendance = [];
    $total_present = 0;
    $total_absent = 0;
    $total_late = 0;
    
    while ($row = $result->fetch_assoc()) {
        $attendance[] = $row;
        if (isset($row['status'])) {
            switch (strtolower($row['status'])) {
                case 'present':
                    $total_present++;
                    break;
                case 'absent':
                    $total_absent++;
                    break;
                case 'late':
                    $total_late++;
                    break;
            }
        }
    }
    
    $summary = "Total Records: " . count($attendance) . " | Present: $total_present | Absent: $total_absent | Late: $total_late";
    
    return [
        'title' => 'Attendance Report',
        'columns' => ['ID', 'Student Name', 'Email', 'Date', 'Status', 'Time In', 'Time Out'],
        'data' => $attendance,
        'summary' => $summary
    ];
}

/**
 * Generate OJT Report
 */
function generateOJTReport($conn, $start_date, $end_date) {
    $query = "SELECT u.id, u.name, u.email, u.company, u.position, u.start_date, u.end_date,
                     u.supervisor, u.department, u.student_id, u.phone, u.ojt_hours, u.created_at
              FROM users u 
              WHERE u.role = 'student'";
    $params = [];
    $types = '';
    
    if ($start_date && $end_date) {
        $query .= " AND u.start_date BETWEEN ? AND ?";
        $params[] = $start_date;
        $params[] = $end_date;
        $types .= 'ss';
    }
    
    $query .= " ORDER BY u.created_at DESC";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($query);
    }
    
    $students = [];
    $status_counts = ['active' => 0, 'inactive' => 0, 'completed' => 0];
    $today = date('Y-m-d');
    
    while ($row = $result->fetch_assoc()) {
        // Calculate status based on start_date and end_date
        $status = 'inactive';
        if (!empty($row['start_date']) && !empty($row['end_date'])) {
            if ($row['end_date'] < $today) {
                $status = 'completed';
            } elseif ($row['start_date'] <= $today && $row['end_date'] >= $today) {
                $status = 'active';
            }
        }
        
        $row['status'] = ucfirst($status);
        $students[] = $row;
        $status_counts[$status]++;
    }
    
    $summary = "Total Students: " . count($students) . " | Active: " . $status_counts['active'] . 
               " | Inactive: " . $status_counts['inactive'] . " | Completed: " . $status_counts['completed'];
    
    return [
        'title' => 'OJT Students Report',
        'columns' => ['ID', 'Name', 'Email', 'Company', 'Position', 'Start Date', 'End Date', 'Status'],
        'data' => $students,
        'summary' => $summary
    ];
}

/**
 * Generate Performance Report
 */
function generatePerformanceReport($conn, $start_date, $end_date) {
    $query = "SELECT u.id, u.name, u.email, u.company,
                     COUNT(DISTINCT t.id) as total_tasks,
                     SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
                     SUM(CASE WHEN t.status = 'pending' THEN 1 ELSE 0 END) as pending_tasks,
                     COUNT(DISTINCT a.id) as attendance_count,
                     SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as days_present
              FROM users u
              LEFT JOIN tasks t ON u.id = t.assignee_id
              LEFT JOIN attendance a ON u.id = a.user_id
              WHERE u.role = 'student'";
    $params = [];
    $types = '';
    
    if ($start_date && $end_date) {
        $query .= " AND (t.created_at BETWEEN ? AND ? OR DATE(a.check_in) BETWEEN ? AND ?)";
        $params[] = $start_date;
        $params[] = $end_date;
        $params[] = $start_date;
        $params[] = $end_date;
        $types .= 'ssss';
    }
    
    $query .= " GROUP BY u.id ORDER BY completed_tasks DESC";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($query);
    }
    
    $performance = [];
    while ($row = $result->fetch_assoc()) {
        // Calculate performance percentage
        $completion_rate = $row['total_tasks'] > 0 ? 
            round(($row['completed_tasks'] / $row['total_tasks']) * 100, 2) : 0;
        $row['completion_rate'] = $completion_rate . '%';
        $performance[] = $row;
    }
    
    return [
        'title' => 'Student Performance Report',
        'columns' => ['ID', 'Name', 'Email', 'Company', 'Total Tasks', 'Completed Tasks', 'Pending Tasks', 'Days Present', 'Completion Rate'],
        'data' => $performance,
        'summary' => 'Total Students Analyzed: ' . count($performance)
    ];
}

/**
 * Generate System Report
 */
function generateSystemReport($conn, $start_date, $end_date) {
    // Get system statistics
    $stats = [];
    
    // Total users
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
    $stats['total_students'] = $result->fetch_assoc()['count'];
    
    // Total admins
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
    $stats['total_admins'] = $result->fetch_assoc()['count'];
    
    // Total tasks
    $result = $conn->query("SELECT COUNT(*) as count FROM tasks");
    $stats['total_tasks'] = $result->fetch_assoc()['count'];
    
    // Total attendance records
    $result = $conn->query("SELECT COUNT(*) as count FROM attendance");
    $stats['total_attendance'] = $result->fetch_assoc()['count'];
    
    // Recent activity
    $query = "SELECT 'User' as type, name as item, created_at as date FROM users
              UNION ALL
              SELECT 'Task' as type, title as item, created_at as date FROM tasks
              ORDER BY date DESC LIMIT 20";
    
    $result = $conn->query($query);
    $activity = [];
    while ($row = $result->fetch_assoc()) {
        $activity[] = $row;
    }
    
    $summary = "Students: {$stats['total_students']} | Admins: {$stats['total_admins']} | " .
               "Tasks: {$stats['total_tasks']} | Attendance Records: {$stats['total_attendance']}";
    
    return [
        'title' => 'System Activity Report',
        'columns' => ['Type', 'Item', 'Date'],
        'data' => $activity,
        'summary' => $summary
    ];
}
/**
 * Generate PDF Report
 */
function generatePDF($data, $report_name, $include_summary = true) {
    // Create simple HTML receipt-style PDF
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>' . htmlspecialchars($report_name) . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
            .receipt-header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 20px; margin-bottom: 30px; }
            .company-name { font-size: 24px; font-weight: bold; margin-bottom: 10px; }
            .receipt-title { font-size: 20px; font-weight: bold; margin: 20px 0; text-align: center; }
            .report-details { margin-bottom: 30px; padding: 15px; background: #f5f5f5; border-radius: 5px; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th { background: #333; color: white; padding: 10px; text-align: left; }
            td { padding: 8px; border-bottom: 1px solid #ddd; }
            .summary { margin-top: 30px; padding: 15px; background: #e8f5e9; border-radius: 5px; }
            .footer { text-align: center; margin-top: 50px; padding-top: 20px; border-top: 1px dashed #000; color: #666; font-size: 12px; }
            @media print {
                body { padding: 0; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="receipt-header">
            <div class="company-name">BENCH OJT JOURNEY</div>
            <div>OJT Management System</div>
            <div>Generated on: ' . date('F d, Y h:i A') . '</div>
        </div>
        
        <div class="receipt-title">' . htmlspecialchars($data['title']) . '</div>
        
        <div class="report-details">
            <table>
                <tr>
                    <td><strong>Generated By:</strong> ' . htmlspecialchars($_SESSION['name'] ?? 'Admin') . '</td>
                    <td><strong>Report ID:</strong> REP-' . date('Ymd') . '-' . rand(1000, 9999) . '</td>
                </tr>';
                
    if (!empty($start_date) && !empty($end_date)) {
        $html .= '<tr>
                    <td><strong>Date Range:</strong> ' . htmlspecialchars($start_date) . ' to ' . htmlspecialchars($end_date) . '</td>
                    <td><strong>Total Records:</strong> ' . count($data['data']) . '</td>
                  </tr>';
    }
    
    $html .= '</table>
        </div>';
    
    // Add data table
    if (!empty($data['data'])) {
        $html .= '<table>
                    <thead>
                        <tr>';
        foreach ($data['columns'] as $column) {
            $html .= '<th>' . htmlspecialchars($column) . '</th>';
        }
        $html .= '</tr>
                    </thead>
                    <tbody>';
        
        foreach ($data['data'] as $row) {
            $html .= '<tr>';
            foreach ($data['columns'] as $column) {
                $key = strtolower(str_replace(' ', '_', $column));
                $html .= '<td>' . htmlspecialchars($row[$key] ?? '') . '</td>';
            }
            $html .= '</tr>';
        }
        
        $html .= '</tbody>
                </table>';
    }
    
    // Add summary if requested
    if ($include_summary && !empty($data['summary'])) {
        $html .= '<div class="summary">
                    <strong>Summary:</strong> ' . htmlspecialchars($data['summary']) . '
                  </div>';
    }
    
    // Add footer
    $html .= '<div class="footer">
                <div>This is a computer-generated report. No signature required.</div>
                <div>© ' . date('Y') . ' Bench OJT Journey. All rights reserved.</div>
              </div>
              
              <div class="no-print" style="margin-top: 30px; text-align: center;">
                <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">
                    Print Report
                </button>
                <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
                    Close Window
                </button>
              </div>
            </body>
            </html>';
    
    // Output as PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $report_name . '.pdf"');
    
    // For now, output HTML that can be saved as PDF by browser
    // In production, use a library like mPDF or TCPDF
    echo $html;
    exit;
}

/**
 * Generate Excel Report
 */
function generateExcel($data, $report_name) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $report_name . '.xls"');
    
    echo '<table border="1">';
    echo '<tr>';
    foreach ($data['columns'] as $column) {
        echo '<th>' . htmlspecialchars($column) . '</th>';
    }
    echo '</tr>';
    
    foreach ($data['data'] as $row) {
        echo '<tr>';
        foreach ($data['columns'] as $column) {
            $key = strtolower(str_replace(' ', '_', $column));
            echo '<td>' . htmlspecialchars($row[$key] ?? '') . '</td>';
        }
        echo '</tr>';
    }
    echo '</table>';
    exit;
}

/**
 * Generate CSV Report
 */
function generateCSV($data, $report_name) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $report_name . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add header
    fputcsv($output, $data['columns']);
    
    // Add data
    foreach ($data['data'] as $row) {
        $csv_row = [];
        foreach ($data['columns'] as $column) {
            $key = strtolower(str_replace(' ', '_', $column));
            $csv_row[] = $row[$key] ?? '';
        }
        fputcsv($output, $csv_row);
    }
    
    fclose($output);
    exit;
}

/**
 * Generate Print View
 */
function generatePrintView($data, $report_name, $include_summary = true) {
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>' . htmlspecialchars($report_name) . ' - Print View</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            @media print {
                body { margin: 0; }
                .no-print { display: none; }
            }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
            .header { text-align: center; margin-bottom: 30px; }
            .footer { margin-top: 50px; text-align: center; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>' . htmlspecialchars($data['title']) . '</h1>
            <p>Generated on: ' . date('F d, Y h:i A') . '</p>
            <p>Generated by: ' . htmlspecialchars($_SESSION['name'] ?? 'Admin') . '</p>
        </div>';
    
    if (!empty($data['data'])) {
        echo '<table>
                <thead>
                    <tr>';
        foreach ($data['columns'] as $column) {
            echo '<th>' . htmlspecialchars($column) . '</th>';
        }
        echo '</tr>
                </thead>
                <tbody>';
        
        foreach ($data['data'] as $row) {
            echo '<tr>';
            foreach ($data['columns'] as $column) {
                $key = strtolower(str_replace(' ', '_', $column));
                echo '<td>' . htmlspecialchars($row[$key] ?? '') . '</td>';
            }
            echo '</tr>';
        }
        
        echo '</tbody>
            </table>';
    }

    if ($include_summary && !empty($data['summary'])) {
        echo '<div class="summary">
                <p><strong>Summary:</strong> ' . htmlspecialchars($data['summary']) . '</p>
              </div>';
    }
    
    echo '<div class="footer">
            <p>Report ID: REP-' . date('Ymd') . '-' . rand(1000, 9999) . '</p>
            <p>© ' . date('Y') . ' Bench OJT Journey</p>
          </div>
          
          <div class="no-print" style="text-align: center; margin-top: 30px;">
            <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">
                Print Report
            </button>
            <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
                Close Window
            </button>
          </div>
        </body>
        </html>';
    exit;
}

/**
 * Save Report Template
 */
function saveReportTemplate($conn, $admin_id, $report_type, $report_name, $format) {
    $stmt = $conn->prepare("
        INSERT INTO saved_reports
        (name, type, format, generated_by, status, created_at) 
        VALUES (?, ?, ?, ?, 'completed', NOW())
    ");
    $stmt->bind_param('sssi', $report_name, $report_type, $format, $admin_id);
    $stmt->execute();
}
?>