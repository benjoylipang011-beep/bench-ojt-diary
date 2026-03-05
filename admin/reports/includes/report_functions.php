<?php
// BENCH_OJT_JOURNEY/admin/reports/includes/report_functions.php

function getTotalUsers() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
    return $stmt->fetch()['count'] ?? 0;
}

function getTotalTasks() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tasks");
    return $stmt->fetch()['count'] ?? 0;
}

function getTotalHours() {
    global $pdo;
    $stmt = $pdo->query("SELECT SUM(hours_spent) as total FROM ojt_entries WHERE status = 'completed'");
    return $stmt->fetch()['total'] ?? 0;
}

function getTotalReports() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM saved_reports");
    return $stmt->fetch()['count'] ?? 0;
}

function getRecentReports($limit = 5) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT r.*, a.name as generated_by_name 
        FROM saved_reports r
        LEFT JOIN admins a ON r.generated_by = a.id
        ORDER BY r.created_at DESC 
        LIMIT :limit
    ");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    $html = '';
    while ($report = $stmt->fetch()) {
        $html .= '
        <div class="recent-report-item">
            <div class="report-info">
                <h5>' . htmlspecialchars($report['name']) . '</h5>
                <p>' . date('M d, Y', strtotime($report['created_at'])) . ' • ' . 
                    htmlspecialchars($report['generated_by_name']) . '</p>
            </div>
            <div class="report-actions">
                <a href="' . htmlspecialchars($report['file_path']) . '" 
                   class="report-download-btn" download title="Download">
                    <i data-lucide="download"></i>
                </a>
            </div>
        </div>';
    }
    
    return $html ?: '<div class="empty-state">No recent reports</div>';
}

function logReportGeneration($admin_id, $report_type, $format) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO saved_reports 
        (name, type, format, generated_by, status, created_at) 
        VALUES (?, ?, ?, ?, 'completed', NOW())
    ");
    $stmt->execute([
        'Report_' . date('Ymd_His'),
        $report_type,
        $format,
        $admin_id
    ]);
}

function generateUserReport($start_date, $end_date, $filters) {
    global $pdo;
    
    $query = "SELECT * FROM users WHERE role = 'student'";
    $params = [];
    
    if ($start_date && $end_date) {
        $query .= " AND created_at BETWEEN ? AND ?";
        $params[] = $start_date;
        $params[] = $end_date;
    }
    
    // Apply filters
    if (!empty($filters)) {
        foreach ($filters as $field => $filter) {
            if (!empty($filter['value'])) {
                $query .= " AND $field = ?";
                $params[] = $filter['value'];
            }
        }
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
    return [
        'columns' => ['ID', 'Name', 'Email', 'Company', 'Position', 'Created At'],
        'records' => array_map(function($user) {
            return [
                $user['id'],
                $user['name'],
                $user['email'],
                $user['company'],
                $user['position'],
                date('Y-m-d', strtotime($user['created_at']))
            ];
        }, $users),
        'summary' => 'User report generated successfully',
        'date_range' => "$start_date to $end_date"
    ];
}

// Add similar functions for other report types...
?>