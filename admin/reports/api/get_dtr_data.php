<?php
// BENCH_OJT_JOURNEY/admin/reports/api/get_dtr_data.php
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../includes/ReportGenerator.php';

// Auth check — session uses 'user_id' + role='admin' (set by config.php)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$conn   = getDBConnection();
$action = $_GET['action'] ?? null;
$response = ['success' => false];

// ──────────────────────────────────────────────
// ACTION: get_users
// ──────────────────────────────────────────────
if ($action === 'get_users') {
    $query = "SELECT id, name AS full_name, email, department, student_id
              FROM users
              WHERE role = 'student'
              ORDER BY name ASC";
    $result = $conn->query($query);

    if (!$result) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'DB error: ' . $conn->error]);
        exit;
    }

    $users = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success' => true, 'users' => $users, 'total' => count($users)]);
    exit;
}

// ──────────────────────────────────────────────
// ACTION: get_dtr
// ──────────────────────────────────────────────
if ($action === 'get_dtr') {
    $user_id = intval($_GET['user_id'] ?? 0);
    $month   = intval($_GET['month']   ?? date('m'));
    $year    = intval($_GET['year']    ?? date('Y'));
    $week    = isset($_GET['week']) && $_GET['week'] !== '' ? intval($_GET['week']) : null;

    if (!$user_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'user_id is required']);
        exit;
    }

    $report = new ReportGenerator($conn);
    $user   = $report->getUserDetails($user_id);
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }

    echo json_encode([
        'success'  => true,
        'user'     => $user,
        'dtr'      => $report->getDTRData($user_id, $month, $year, $week),
        'progress' => $report->getUserProgress($user_id),
        'summary'  => $report->getSummary($user_id, $month, $year, $week),
        'month'    => $month,
        'year'     => $year,
        'week'     => $week,
    ]);
    exit;
}

// ──────────────────────────────────────────────
// ACTION: get_month_weeks
// ──────────────────────────────────────────────
if ($action === 'get_month_weeks') {
    $user_id = intval($_GET['user_id'] ?? 0);
    $month   = intval($_GET['month']   ?? date('m'));
    $year    = intval($_GET['year']    ?? date('Y'));

    if (!$user_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'user_id is required']);
        exit;
    }

    $report = new ReportGenerator($conn);
    echo json_encode([
        'success'  => true,
        'weeks'    => $report->getMonthWeeksSummary($user_id, $month, $year),
        'progress' => $report->getUserProgress($user_id),
    ]);
    exit;
}

// ──────────────────────────────────────────────
// ACTION: get_all_months_dtr
// Returns DTR + summary for every month from
// the student's OJT start_date up to today.
// ──────────────────────────────────────────────
if ($action === 'get_all_months_dtr') {
    $user_id = intval($_GET['user_id'] ?? 0);
    if (!$user_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'user_id is required']);
        exit;
    }

    $report = new ReportGenerator($conn);
    $user   = $report->getUserDetails($user_id);
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }

    // Determine date range: OJT start_date → today
    $startDate = !empty($user['start_date']) ? $user['start_date'] : null;
    if (!$startDate) {
        // fallback: first attendance record
        $res = $conn->prepare("SELECT MIN(DATE(check_in)) AS first_date FROM attendance WHERE user_id = ?");
        $res->bind_param('i', $user_id);
        $res->execute();
        $row = $res->get_result()->fetch_assoc();
        $startDate = $row['first_date'] ?? date('Y-m-d');
    }

    $startTs  = strtotime($startDate);
    $todayTs  = strtotime(date('Y-m-d'));
    $startM   = (int)date('m', $startTs);
    $startY   = (int)date('Y', $startTs);
    $todayM   = (int)date('m', $todayTs);
    $todayY   = (int)date('Y', $todayTs);

    $months = [];
    $overall = [
        'total_hours' => 0, 'present_days' => 0, 'absent_days' => 0,
        'late_days' => 0, 'excused_days' => 0, 'holiday_days' => 0,
        'suspended_days' => 0, 'total_days' => 0,
    ];

    $curM = $startM; $curY = $startY;
    while ($curY < $todayY || ($curY === $todayY && $curM <= $todayM)) {
        $dtr     = $report->getDTRData($user_id, $curM, $curY);
        $summary = $report->getSummary($user_id, $curM, $curY);

        $months[] = [
            'month'   => $curM,
            'year'    => $curY,
            'label'   => date('F Y', mktime(0, 0, 0, $curM, 1, $curY)),
            'dtr'     => $dtr,
            'summary' => $summary,
        ];

        foreach (['total_hours','present_days','absent_days','late_days','excused_days','holiday_days','suspended_days','total_days'] as $k) {
            $overall[$k] += $summary[$k] ?? 0;
        }

        $curM++;
        if ($curM > 12) { $curM = 1; $curY++; }
    }

    $overall['formatted_hours'] = $report->formatHours($overall['total_hours']);

    $startLabel = date('F j, Y', $startTs);
    $todayLabel = date('F j, Y', $todayTs);

    echo json_encode([
        'success'         => true,
        'user'            => $user,
        'months'          => $months,
        'overall_summary' => $overall,
        'progress'        => $report->getUserProgress($user_id),
        'period_label'    => "$startLabel – $todayLabel",
    ]);
    exit;
}

// Unknown action
http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action']);