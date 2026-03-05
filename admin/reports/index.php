<?php
// BENCH_OJT_JOURNEY/admin/reports/index.php

// Use your existing config structure
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . APP_URL . '/auth/login.php');
    exit();
}

$page_title = "Reports Dashboard";
$current_page = 'reports';

// Get database connection
$conn = getDBConnection();

// Helper functions for dashboard stats
function getTotalUsers($conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
    $row = $result->fetch_assoc();
    return $row['count'] ?? 0;
}

function getTotalTasks($conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM tasks");
    $row = $result->fetch_assoc();
    return $row['count'] ?? 0;
}

function getTotalHours($conn) {
    $result = $conn->query("SELECT SUM(hours_spent) as total FROM ojt_entries WHERE status = 'completed'");
    $row = $result->fetch_assoc();
    return $row['total'] ?? 0;
}

function getTotalReports($conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM saved_reports");
    $row = $result->fetch_assoc();
    return $row['count'] ?? 0;
}

function getRecentReports($conn, $limit = 5) {
    $stmt = $conn->prepare("
        SELECT r.*, a.name as generated_by_name 
        FROM saved_reports r
        LEFT JOIN admins a ON r.generated_by = a.id
        ORDER BY r.created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $html = '';
    if ($result->num_rows > 0) {
        while ($report = $result->fetch_assoc()) {
            $html .= '
            <div class="recent-report-item">
                <div class="report-info">
                    <h5>' . htmlspecialchars($report['name']) . '</h5>
                    <p>' . date('M d, Y', strtotime($report['created_at'])) . ' • ' . 
                        htmlspecialchars($report['generated_by_name'] ?? 'Unknown') . '</p>
                </div>
                <div class="report-actions">
                    <a href="' . htmlspecialchars($report['file_path'] ?? '#') . '" 
                       class="report-download-btn" download title="Download">
                        <i data-lucide="download"></i>
                    </a>
                </div>
            </div>';
        }
    } else {
        $html = '<div class="empty-state">No recent reports</div>';
    }
    
    return $html;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Bench OJT</title>
    
    <!-- Include your existing admin styles -->
    <link rel="stylesheet" href="../assets/css/admin-main.css">
    <!-- New reports-specific styles -->
    <link rel="stylesheet" href="../assets/css/admin-reports.css">
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body data-theme="<?php echo isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light'; ?>">
    
<?php 
// Include sidebar (it has its own styling)
include_once __DIR__ . '/../admin_sidebar.php'; 
?>

<div class="main-content-wrapper">
    <div class="reports-container">
        <!-- Header -->
        <div class="reports-header">
            <div class="header-content">
                <h1 class="page-title">Reports Dashboard</h1>
                <p class="page-description">Generate, export, and manage system reports</p>
            </div>
            <div class="header-actions">
                <button class="btn-primary" onclick="showGenerateReportModal()">
                    <i data-lucide="file-text"></i>
                    Generate New Report
                </button>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="reports-quick-stats">
            <div class="stat-card">
                <div class="stat-icon">
                    <i data-lucide="users"></i>
                </div>
                <div class="stat-content">
                    <span class="stat-label">Total Users</span>
                    <span class="stat-value"><?php echo getTotalUsers($conn); ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i data-lucide="clipboard-check"></i>
                </div>
                <div class="stat-content">
                    <span class="stat-label">Total Tasks</span>
                    <span class="stat-value"><?php echo getTotalTasks($conn); ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i data-lucide="clock"></i>
                </div>
                <div class="stat-content">
                    <span class="stat-label">OJT Hours Logged</span>
                    <span class="stat-value"><?php echo getTotalHours($conn); ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i data-lucide="bar-chart-2"></i>
                </div>
                <div class="stat-content">
                    <span class="stat-label">Reports Generated</span>
                    <span class="stat-value"><?php echo getTotalReports($conn); ?></span>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="reports-main-content">
            <!-- Left Column: Report Types -->
            <div class="reports-types">
                <div class="section-card">
                    <h3 class="section-title">Report Types</h3>
                    <div class="report-type-grid">
                        <div class="report-type-card" onclick="selectReportType('user_report')">
                            <div class="type-icon">
                                <i data-lucide="users"></i>
                            </div>
                            <h4>User Reports</h4>
                            <p>Detailed user information and activity</p>
                            <span class="type-badge">PDF, Excel, CSV</span>
                        </div>
                        
                        <div class="report-type-card" onclick="selectReportType('task_report')">
                            <div class="type-icon">
                                <i data-lucide="clipboard-check"></i>
                            </div>
                            <h4>Task Reports</h4>
                            <p>Task assignments, progress, and completion</p>
                            <span class="type-badge">PDF, Excel, CSV</span>
                        </div>
                        
                        <div class="report-type-card" onclick="selectReportType('attendance_report')">
                            <div class="type-icon">
                                <i data-lucide="calendar-check"></i>
                            </div>
                            <h4>Attendance Reports</h4>
                            <p>Check-in/out records and hours</p>
                            <span class="type-badge">PDF, Excel, CSV</span>
                        </div>
                        
                        <div class="report-type-card" onclick="selectReportType('ojt_report')">
                            <div class="type-icon">
                                <i data-lucide="book-open"></i>
                            </div>
                            <h4>OJT Entry Reports</h4>
                            <p>OJT diary entries and activities</p>
                            <span class="type-badge">PDF, Excel, CSV</span>
                        </div>
                        
                        <div class="report-type-card" onclick="selectReportType('performance_report')">
                            <div class="type-icon">
                                <i data-lucide="trending-up"></i>
                            </div>
                            <h4>Performance Reports</h4>
                            <p>User performance and progress metrics</p>
                            <span class="type-badge">PDF, Excel, CSV</span>
                        </div>
                        
                        <div class="report-type-card" onclick="selectReportType('system_report')">
                            <div class="type-icon">
                                <i data-lucide="server"></i>
                            </div>
                            <h4>System Reports</h4>
                            <p>System usage and audit logs</p>
                            <span class="type-badge">PDF, Excel, CSV</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Recent Reports & Filters -->
            <div class="reports-sidebar">
                <!-- Quick Generate Card -->
                <div class="section-card">
                    <h3 class="section-title">Quick Generate</h3>
                    <div class="quick-actions">
                        <button class="quick-action-btn" onclick="quickGenerate('daily_summary')">
                            <i data-lucide="sun"></i>
                            <span>Daily Summary</span>
                        </button>
                        <button class="quick-action-btn" onclick="quickGenerate('weekly_report')">
                            <i data-lucide="calendar"></i>
                            <span>Weekly Report</span>
                        </button>
                        <button class="quick-action-btn" onclick="quickGenerate('monthly_analytics')">
                            <i data-lucide="bar-chart-3"></i>
                            <span>Monthly Analytics</span>
                        </button>
                    </div>
                </div>

                <!-- Recent Reports -->
                <div class="section-card">
                    <div class="section-header">
                        <h3 class="section-title">Recent Reports</h3>
                        <a href="saved_reports.php" class="view-all">View All</a>
                    </div>
                    <div class="recent-reports-list">
                        <?php echo getRecentReports($conn); ?>
                    </div>
                </div>

                <!-- Report Tips -->
                <div class="section-card tips-card">
                    <h3 class="section-title">
                        <i data-lucide="lightbulb"></i>
                        Tips & Best Practices
                    </h3>
                    <ul class="tips-list">
                        <li>Use filters to narrow down your data</li>
                        <li>Save frequently used reports for quick access</li>
                        <li>Export as PDF for sharing and printing</li>
                        <li>Use Excel for further data analysis</li>
                        <li>Schedule regular reports in Settings</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modals are the same as before (keep the HTML) -->
<!-- Generate Report Modal -->
<div class="modal-overlay" id="generateReportModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3>Generate Report</h3>
            <button class="modal-close" onclick="hideGenerateReportModal()">
                <i data-lucide="x"></i>
            </button>
        </div>
        <div class="modal-body">
            <form id="reportForm" action="generate_report.php" method="GET">
                <!-- Report Type -->
                <div class="form-group">
                    <label for="report_type">Report Type *</label>
                    <select id="report_type" name="report_type" required class="form-select">
                        <option value="">Select report type</option>
                        <option value="user_report">User Report</option>
                        <option value="task_report">Task Report</option>
                        <option value="attendance_report">Attendance Report</option>
                        <option value="ojt_report">OJT Entry Report</option>
                        <option value="performance_report">Performance Report</option>
                        <option value="system_report">System Report</option>
                    </select>
                </div>

                <!-- Date Range -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="start_date">Start Date</label>
                        <input type="date" id="start_date" name="start_date" class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input type="date" id="end_date" name="end_date" class="form-input">
                    </div>
                </div>

                <!-- Export Format -->
                <div class="form-group">
                    <label for="export_format">Export Format *</label>
                    <div class="format-buttons">
                        <label class="format-option">
                            <input type="radio" name="export_format" value="pdf" checked>
                            <div class="format-card">
                                <i data-lucide="file-text"></i>
                                <span>PDF</span>
                            </div>
                        </label>
                        <label class="format-option">
                            <input type="radio" name="export_format" value="excel">
                            <div class="format-card">
                                <i data-lucide="file-spreadsheet"></i>
                                <span>Excel</span>
                            </div>
                        </label>
                        <label class="format-option">
                            <input type="radio" name="export_format" value="csv">
                            <div class="format-card">
                                <i data-lucide="file"></i>
                                <span>CSV</span>
                            </div>
                        </label>
                        <label class="format-option">
                            <input type="radio" name="export_format" value="print">
                            <div class="format-card">
                                <i data-lucide="printer"></i>
                                <span>Print</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Options -->
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="include_summary" checked>
                        <span>Include Executive Summary</span>
                    </label>
                    <label class="checkbox-label">
                        <input type="checkbox" name="save_template">
                        <span>Save this report template</span>
                    </label>
                </div>

                <!-- Report Name -->
                <div class="form-group">
                    <label for="report_name">Report Name</label>
                    <input type="text" id="report_name" name="report_name" 
                           placeholder="Enter report name (optional)" class="form-input">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="hideGenerateReportModal()">Cancel</button>
            <button class="btn-primary" onclick="document.getElementById('reportForm').submit()">
                Generate Report
            </button>
        </div>
    </div>
</div>

<script>
// Report Functions
function showGenerateReportModal() {
    document.getElementById('generateReportModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function hideGenerateReportModal() {
    document.getElementById('generateReportModal').classList.remove('active');
    document.body.style.overflow = '';
}

function selectReportType(type) {
    const reportType = document.getElementById('report_type');
    reportType.value = type;
    showGenerateReportModal();
}

function quickGenerate(type) {
    const reportForm = document.getElementById('reportForm');
    const reportName = document.getElementById('report_name');
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');
    
    // Set today's date as default for end date
    const today = new Date().toISOString().split('T')[0];
    endDate.value = today;
    
    switch(type) {
        case 'daily_summary':
            reportForm.report_type.value = 'system_report';
            reportName.value = 'Daily Summary - ' + new Date().toLocaleDateString();
            // Set start date to today
            startDate.value = today;
            break;
        case 'weekly_report':
            reportForm.report_type.value = 'performance_report';
            reportName.value = 'Weekly Performance Report';
            // Set start date to 7 days ago
            const weekAgo = new Date();
            weekAgo.setDate(weekAgo.getDate() - 7);
            startDate.value = weekAgo.toISOString().split('T')[0];
            break;
        case 'monthly_analytics':
            reportForm.report_type.value = 'system_report';
            reportName.value = 'Monthly Analytics Report';
            // Set start date to 30 days ago
            const monthAgo = new Date();
            monthAgo.setDate(monthAgo.getDate() - 30);
            startDate.value = monthAgo.toISOString().split('T')[0];
            break;
    }
    
    showGenerateReportModal();
}

// Initialize Lucide icons
document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const modal = document.getElementById('generateReportModal');
    if (event.target === modal) {
        hideGenerateReportModal();
    }
});

// Close modal with ESC key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        hideGenerateReportModal();
    }
});
</script>

</body>
</html>