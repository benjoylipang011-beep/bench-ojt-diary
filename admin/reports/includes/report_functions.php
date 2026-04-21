<?php
// BENCH_OJT_JOURNEY/admin/reports/includes/report_functions.php
// Utility functions used across the report pages (uses mysqli $conn global).

// ─── Dashboard stat helpers ──────────────────────────────────────────────────

function getTotalUsers($conn) {
    $r = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'student'");
    return (int)($r->fetch_assoc()['c'] ?? 0);
}

function getTotalTasks($conn) {
    $r = $conn->query("SELECT COUNT(*) AS c FROM tasks");
    return (int)($r->fetch_assoc()['c'] ?? 0);
}

function getTotalHours($conn) {
    // Sum worked hours from attendance (same formula as progress.php)
    // Calculates TIMESTAMPDIFF between check_in/lunch_in and check_out, accounting for midnight edge cases
    $r = $conn->query("
        SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE,
            CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END,
            check_out)), 0) as total_minutes
        FROM attendance
        WHERE check_out IS NOT NULL
          AND status NOT IN ('absent')
          AND (notes IS NULL OR notes NOT IN ('__holiday__','__suspended__'))
    ");
    $row = $r->fetch_assoc();
    $total_minutes = floatval($row['total_minutes'] ?? 0);
    return round($total_minutes / 60, 2);
}

function getTotalReports($conn) {
    $r = $conn->query("SELECT COUNT(*) AS c FROM saved_reports");
    return (int)($r->fetch_assoc()['c'] ?? 0);
}

// ─── Recent reports HTML ─────────────────────────────────────────────────────

function getRecentReports($conn, $limit = 5) {
    $limit = (int)$limit;
    $stmt  = $conn->prepare("
        SELECT r.*, a.name AS generated_by_name
        FROM saved_reports r
        LEFT JOIN admins a ON r.generated_by = a.id
        ORDER BY r.created_at DESC
        LIMIT ?
    ");
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        return '<div class="empty-state">No recent reports</div>';
    }

    $html = '';
    while ($report = $result->fetch_assoc()) {
        $html .= '
        <div class="recent-report-item">
            <div class="report-info">
                <h5>' . htmlspecialchars($report['name']) . '</h5>
                <p>' . date('M d, Y', strtotime($report['created_at'])) . ' &bull; '
                     . htmlspecialchars($report['generated_by_name'] ?? 'Unknown') . '</p>
            </div>
            <div class="report-actions">
                <a href="' . htmlspecialchars($report['file_path'] ?? '#') . '"
                   class="report-download-btn" download title="Download">
                    <i data-lucide="download"></i>
                </a>
            </div>
        </div>';
    }
    return $html;
}

// ─── Log a generated report ──────────────────────────────────────────────────

function logReportGeneration($conn, $admin_id, $report_type, $format, $name = null) {
    $name = $name ?? 'Report_' . date('Ymd_His');
    $stmt = $conn->prepare("
        INSERT INTO saved_reports (name, type, format, generated_by, status, created_at)
        VALUES (?, ?, ?, ?, 'completed', NOW())
    ");
    $stmt->bind_param('sssi', $name, $report_type, $format, $admin_id);
    $stmt->execute();
    return $conn->insert_id;
}

// ─── Data generators ─────────────────────────────────────────────────────────

function generateUserReport($conn, $start_date, $end_date, $filters = []) {
    $sql    = "SELECT id, name, email, department, company, position, student_id, created_at
               FROM users WHERE role = 'student'";
    $params = [];
    $types  = '';

    if ($start_date && $end_date) {
        $sql    .= " AND DATE(created_at) BETWEEN ? AND ?";
        $params  = [$start_date, $end_date];
        $types   = 'ss';
    }
    $sql .= " ORDER BY name ASC";

    $rows = runQuery($conn, $sql, $types, $params);
    return [
        'title'   => 'OJT Student User Report',
        'columns' => ['ID', 'Name', 'Email', 'Department', 'Company', 'Position', 'Student ID', 'Created At'],
        'keys'    => ['id', 'name', 'email', 'department', 'company', 'position', 'student_id', 'created_at'],
        'data'    => $rows,
        'summary' => 'Total Students: ' . count($rows),
    ];
}

function generateAttendanceReport($conn, $start_date, $end_date) {
    $sql    = "SELECT a.id, u.name AS student_name, u.email,
                      DATE(a.check_in) AS date,
                      TIME(a.check_in) AS check_in,
                      TIME(a.lunch_out) AS lunch_out,
                      TIME(a.lunch_in) AS lunch_in,
                      TIME(a.check_out) AS check_out,
                      a.status
               FROM attendance a
               LEFT JOIN users u ON a.user_id = u.id
               WHERE 1=1";
    $params = [];
    $types  = '';

    if ($start_date && $end_date) {
        $sql    .= " AND DATE(a.check_in) BETWEEN ? AND ?";
        $params  = [$start_date, $end_date];
        $types   = 'ss';
    }
    $sql .= " ORDER BY a.check_in DESC";

    $rows   = runQuery($conn, $sql, $types, $params);
    $counts = array_count_values(array_column($rows, 'status'));

    // Only count absents where there is an actual record (check_in is not blank)
    $absent_count = count(array_filter($rows, fn($r) =>
        $r['status'] === 'absent' && !empty($r['check_in'])
    ));

    return [
        'title'   => 'Attendance Report',
        'columns' => ['ID', 'Student', 'Email', 'Date', 'Check In', 'Lunch Out', 'Lunch In', 'Check Out', 'Status'],
        'keys'    => ['id', 'student_name', 'email', 'date', 'check_in', 'lunch_out', 'lunch_in', 'check_out', 'status'],
        'data'    => $rows,
        'summary' => sprintf(
            'Total: %d | Present: %d | Absent: %d | Late: %d | Excused: %d',
            count($rows),
            $counts['present'] ?? 0,
            $absent_count,
            $counts['late']    ?? 0,
            $counts['excused'] ?? 0
        ),
    ];
}

function generateOJTReport($conn, $start_date, $end_date) {
    $sql    = "SELECT id, name, email, company, position, department,
                      start_date, end_date, ojt_hours, created_at
               FROM users WHERE role = 'student'";
    $params = [];
    $types  = '';

    if ($start_date && $end_date) {
        $sql   .= " AND start_date BETWEEN ? AND ?";
        $params = [$start_date, $end_date];
        $types  = 'ss';
    }
    $sql .= " ORDER BY created_at DESC";

    $rows   = runQuery($conn, $sql, $types, $params);
    $today  = date('Y-m-d');
    $counts = ['active' => 0, 'inactive' => 0, 'completed' => 0];
    foreach ($rows as &$r) {
        if (!empty($r['start_date']) && !empty($r['end_date'])) {
            if ($r['end_date'] < $today)                                     { $s = 'completed'; }
            elseif ($r['start_date'] <= $today && $r['end_date'] >= $today)  { $s = 'active'; }
            else                                                              { $s = 'inactive'; }
        } else { $s = 'inactive'; }
        $r['ojt_status'] = ucfirst($s);
        $counts[$s]++;
    }
    return [
        'title'   => 'OJT Students Report',
        'columns' => ['ID', 'Name', 'Email', 'Company', 'Position', 'Department', 'Start Date', 'End Date', 'OJT Hours', 'Status'],
        'keys'    => ['id', 'name', 'email', 'company', 'position', 'department', 'start_date', 'end_date', 'ojt_hours', 'ojt_status'],
        'data'    => $rows,
        'summary' => "Total: " . count($rows) . " | Active: {$counts['active']} | Inactive: {$counts['inactive']} | Completed: {$counts['completed']}",
    ];
}

function generatePerformanceReport($conn, $start_date, $end_date) {
    $sql    = "SELECT u.id, u.name, u.email, u.company,
                      COUNT(DISTINCT t.id) AS total_tasks,
                      SUM(CASE WHEN t.status='completed' THEN 1 ELSE 0 END) AS completed_tasks,
                      SUM(CASE WHEN t.status='pending'   THEN 1 ELSE 0 END) AS pending_tasks,
                      SUM(CASE WHEN a.status IN ('present','late') THEN 1 ELSE 0 END) AS days_present
               FROM users u
               LEFT JOIN tasks t ON u.id = t.assignee_id
               LEFT JOIN attendance a ON u.id = a.user_id
               WHERE u.role = 'student'";
    $params = [];
    $types  = '';

    if ($start_date && $end_date) {
        $sql   .= " AND (DATE(t.created_at) BETWEEN ? AND ? OR DATE(a.check_in) BETWEEN ? AND ?)";
        $params = [$start_date, $end_date, $start_date, $end_date];
        $types  = 'ssss';
    }
    $sql .= " GROUP BY u.id ORDER BY completed_tasks DESC";

    $rows = runQuery($conn, $sql, $types, $params);
    foreach ($rows as &$r) {
        $r['completion_rate'] = $r['total_tasks'] > 0
            ? round($r['completed_tasks'] / $r['total_tasks'] * 100, 1) . '%'
            : '0%';
    }
    return [
        'title'   => 'Student Performance Report',
        'columns' => ['ID', 'Name', 'Email', 'Company', 'Total Tasks', 'Completed', 'Pending', 'Days Present', 'Completion Rate'],
        'keys'    => ['id', 'name', 'email', 'company', 'total_tasks', 'completed_tasks', 'pending_tasks', 'days_present', 'completion_rate'],
        'data'    => $rows,
        'summary' => 'Total Students Analyzed: ' . count($rows),
    ];
}

function generateSystemReport($conn, $start_date, $end_date) {
    $students   = (int)($conn->query("SELECT COUNT(*) AS c FROM users WHERE role='student'")->fetch_assoc()['c'] ?? 0);
    $admins     = (int)($conn->query("SELECT COUNT(*) AS c FROM admins")->fetch_assoc()['c'] ?? 0);
    $tasks      = (int)($conn->query("SELECT COUNT(*) AS c FROM tasks")->fetch_assoc()['c'] ?? 0);
    $att        = (int)($conn->query("SELECT COUNT(*) AS c FROM attendance")->fetch_assoc()['c'] ?? 0);

    $rows = runQuery($conn,
        "SELECT 'User' AS type, name AS item, created_at AS date FROM users
         UNION ALL SELECT 'Task', title, created_at FROM tasks
         ORDER BY date DESC LIMIT 30",
        '', []
    );
    return [
        'title'   => 'System Activity Report',
        'columns' => ['Type', 'Item', 'Date'],
        'keys'    => ['type', 'item', 'date'],
        'data'    => $rows,
        'summary' => "Students: $students | Admins: $admins | Tasks: $tasks | Attendance Records: $att",
    ];
}

// ─── Internal helper ─────────────────────────────────────────────────────────

function runQuery($conn, $sql, $types, $params) {
    if ($params) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }
    return $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}