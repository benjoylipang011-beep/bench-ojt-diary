<?php
// Set Philippine timezone
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    header('Location: ../auth/login.php');
    exit();
}

$current_page = 'attendance.php';

$company_name = "OBX Solution Technology";
$company_address = "3rd Floor, OBX Building, Tech District";
$target_lat = 8.4546642;  
$target_lng = 124.62339999999999; 
$allowed_radius = 100; 

require_once __DIR__ . '/../config/database.php';
$conn = getDBConnection();

$user_id = $_SESSION['user_id'];
$current_date = date('Y-m-d');

$query = "SELECT * FROM attendance WHERE user_id = '$user_id' AND DATE(check_in) = '$current_date'";
$result = $conn->query($query);
$today_attendance = $result->fetch_assoc();

// Determine current attendance phase for button logic
// Returns true when check_in is a midnight sentinel (afternoon-only record stored by admin)
function isAfternoonOnly($rec) {
    if (empty($rec['check_in'])) return false;
    return date('H:i:s', strtotime($rec['check_in'])) === '00:00:00';
}

// Phase: 'none' | 'checked_in' | 'lunch_out' | 'lunch_in' | 'checked_out' | 'no_time'
function getAttendancePhase(?array $rec): string {
    if (!$rec) return 'none';
    if (isNoTimeStatus(resolveDisplayStatus($rec))) return 'no_time';
    if ($rec['status'] === 'halfday') return 'halfday';   // morning only, no afternoon
    if ($rec['check_out'])  return 'checked_out';
    if (!empty($rec['lunch_in']))  return 'lunch_in';
    if (!empty($rec['lunch_out'])) return 'lunch_out';
    return 'checked_in';
}

$query = "
    SELECT a.*
    FROM attendance a
    WHERE a.user_id = '$user_id'
    ORDER BY a.check_in DESC
    LIMIT 30
";
$result = $conn->query($query);
$history = [];
while($row = $result->fetch_assoc()) {
    $history[] = $row; 
}


$query = "
    SELECT * FROM ojt_entries 
    WHERE user_id = '$user_id' 
    AND status = 'active'
    ORDER BY created_at DESC 
    LIMIT 1
";
$result = $conn->query($query);
$current_ojt_entry = $result->fetch_assoc();

$page_title = "Attendance Tracking";

// Helper: resolve the true display status from DB status + notes
// Holiday  → stored as absent + notes='__holiday__'
// Suspended → stored as absent + notes='__suspended__'
function resolveDisplayStatus(array $record): string {
    if ($record['status'] === 'absent') {
        if (($record['notes'] ?? '') === '__holiday__')  return 'holiday';
        if (($record['notes'] ?? '') === '__suspended__') return 'suspended';
    }
    // halfday stored directly as 'halfday' in status column
    return $record['status'];
}

// Statuses that have no real check-in/check-out times
function isNoTimeStatus(string $displayStatus): bool {
    return in_array($displayStatus, ['absent', 'excused', 'holiday', 'suspended']);
    // NOTE: halfday is NOT in this list — it shows morning check-in time
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - OJT Journal</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/attendance.css">
    <style>
        /* Base font — match reports.php and other pages */
        *, *::before, *::after { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Absent status badge — added for auto-absent feature */
        .status-badge.status-absent-badge {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        /* Halfday status indicator */
        .status-indicator.status-halfday {
            background: linear-gradient(135deg, #9333ea, #a855f7);
            color: #fff;
        }
        .status-badge.status-late-badge {
            background: #fffbeb;
            color: #d97706;
            border: 1px solid #fde68a;
        }
       
        .status-badge.status-excused-badge {
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #bfdbfe;
        }
       
        .status-badge.status-holiday-badge {
            background: #f5f3ff;
            color: #7c3aed;
            border: 1px solid #ddd6fe;
        }
        
        .status-badge.status-suspended-badge {
            background: #fff7ed;
            color: #c2410c;
            border: 1px solid #fed7aa;
        }
        
        .status-badge.status-halfday-badge {
            background: #fdf4ff;
            color: #9333ea;
            border: 1px solid #e9d5ff;
        }
        

        /* ── Weekly Group Styles ───────────────────────────── */
        /* ── Week-grouped attendance table — blue reports style ── */
        .week-groups-container { display:flex; flex-direction:column; gap:0.75rem; }
        .week-group-card { border-radius:10px; overflow:hidden; border:1px solid rgba(59,130,246,.2); box-shadow:0 2px 8px rgba(0,0,0,.05); }
        .week-group-header { display:flex; align-items:center; justify-content:space-between; padding:.65rem 1rem; background:linear-gradient(135deg,#1e40af,#3b82f6); cursor:pointer; user-select:none; flex-wrap:wrap; gap:.4rem; }
        .week-group-header:hover { filter:brightness(1.08); }
        .week-header-left { display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; }
        .week-pill { background:rgba(255,255,255,.25); color:#fff; font-size:.68rem; font-weight:800; padding:.18rem .6rem; border-radius:20px; letter-spacing:.05em; white-space:nowrap; }
        .week-month-label { color:#fff; font-size:.875rem; font-weight:700; }
        .week-record-count { color:rgba(255,255,255,.7); font-size:.75rem; font-weight:500; }
        .week-header-right { display:flex; align-items:center; gap:.6rem; }
        .week-total-label { color:rgba(255,255,255,.85); font-size:.78rem; white-space:nowrap; }
        .week-total-label strong { color:#fff; font-weight:800; }
        .week-chevron { color:rgba(255,255,255,.85); width:15px; height:15px; transition:transform .25s ease; flex-shrink:0; }
        .week-group-body { max-height:0; overflow:hidden; transition:max-height .35s ease; background:var(--bg-primary,#fff); }
        .week-group-body.open { max-height:3000px; }
        .week-chevron.rotated { transform:rotate(180deg); }
        .table-scroll-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch; }
        .attendance-table { min-width:900px; width:100%; border-collapse:collapse; }
        .attendance-table thead { background:#f8fafc; }
        .attendance-table th { padding:14px 20px; text-align:left; font-size:11px; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.06em; border-bottom:2px solid #e5e7eb; white-space:nowrap; }
        .attendance-table td { padding:16px 20px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
        .attendance-table tbody tr:last-child td { border-bottom:none; }
        .attendance-table tbody tr:hover { background:#f8fafc; }
        .week-footer-total { display:flex; align-items:center; justify-content:flex-end; gap:.4rem; padding:.45rem 1rem; background:rgba(59,130,246,.06); border-top:1px solid rgba(59,130,246,.15); font-size:.78rem; color:#64748b; }
        .week-footer-total strong { font-size:.825rem; font-weight:800; color:#1e40af; }
        
        
        .no-data-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem;
            padding: 3rem 1rem;
            color: var(--text-secondary, #9ca3af);
            font-size: 1rem;
        }

        /* ── Desktop: remove side/top margins ─────────────────── */
        .main-content {
            padding: 0 !important;
        }
        .attendance-container {
            max-width: 100% !important;
            margin: 0 !important;
            padding: 24px !important;
        }

        /* ── Mobile Fixes ──────────────────────────────────────── */
        @media (max-width: 768px) {
            .attendance-container {
                padding: 8px !important;
            }
            .attendance-status-card,
            .attendance-history {
                border-radius: 12px;
            }

            /* Fix: prevent "Present" badge overflow */
            .status-header {
                display: flex !important;
                flex-wrap: nowrap !important;
                align-items: flex-start;
                gap: 8px;
                margin-bottom: 16px;
            }
            .status-header h2 {
                flex: 1 1 0;
                min-width: 0;
                font-size: 17px;
            }
            .status-indicator {
                flex-shrink: 0;
                font-size: 12px;
                padding: 6px 10px;
                white-space: nowrap;
            }

            /* Table stays as proper table on all screen sizes — horizontal scroll handles overflow */
        }
    </style>
    <link rel="icon" type="image/x-icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
 
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include_once __DIR__ . '/../includes/header.php'; ?>
    <?php include_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="main-content" id="mainContent">
        <div class="attendance-container">
            <div class="attendance-header">
                <div class="header-left">
                    <h1>
                        <i data-lucide="check-circle"></i>
                        Attendance Tracking
                    </h1>
                    <p class="subtitle">Automated attendance system with geofencing</p>
                </div>
                <div class="header-right">
                    <div class="date-badge">
                        <i data-lucide="calendar"></i>
                        <?php echo date('F d, Y'); ?>
                    </div>
                </div>
            </div>
            <div class="attendance-status-card">
                <?php
                $phase = getAttendancePhase($today_attendance);
                $noTime = $phase === 'no_time';
                $todayDisplayStatus = $today_attendance ? resolveDisplayStatus($today_attendance) : '';
                ?>
                <div class="status-header">
                    <h2>Today's Attendance</h2>
                    <div class="status-indicator <?php
                        if ($phase === 'halfday') echo 'status-halfday';
                        elseif ($today_attendance) echo 'status-present';
                        else echo 'status-absent';
                    ?>">
                        <i data-lucide="<?php
                            if ($phase === 'halfday') echo 'clock-3';
                            elseif ($today_attendance) echo 'check-circle';
                            else echo 'clock';
                        ?>"></i>
                        <?php
                            if ($phase === 'halfday') echo 'Half-Day';
                            elseif ($today_attendance) echo 'Present';
                            else echo 'Not Checked In';
                        ?>
                    </div>
                </div>
                <div class="status-details">
                    <div class="detail-item">
                        <i data-lucide="building"></i>
                        <div>
                            <span class="label">Current OJT Company</span>
                            <span class="value"><?php echo $current_ojt_entry['title'] ?? 'OBX Solution Technology'; ?></span>
                        </div>
                    </div>
                    <div class="detail-item">
                        <i data-lucide="map-pin"></i>
                        <div>
                            <span class="label">Location</span>
                            <span class="value"><?php echo $company_address; ?></span>
                        </div>
                    </div>
                    <!-- Row 1: Morning Check-in | Lunch Check-out -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
                        <div class="detail-item">
                            <i data-lucide="clock"></i>
                            <div>
                                <span class="label">Morning Check-in</span>
                                <span class="value time-value" id="morningCheckinDisplay">
                                    <?php
                                    if ($today_attendance && !$noTime) echo date('h:i A', strtotime($today_attendance['check_in']));
                                    else echo '--:--';
                                    ?>
                                </span>
                            </div>
                        </div>
                        <div class="detail-item">
                            <i data-lucide="coffee"></i>
                            <div>
                                <span class="label">Lunch Check-out</span>
                                <span class="value" id="lunchOutDisplay">
                                    <?php
                                    if ($today_attendance && !$noTime && !empty($today_attendance['lunch_out']))
                                        echo date('h:i A', strtotime($today_attendance['lunch_out']));
                                    else echo '--:--';
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <!-- Row 2: Lunch Check-in | PM Check-out -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
                        <div class="detail-item">
                            <i data-lucide="sunrise"></i>
                            <div>
                                <span class="label">Lunch Check-in</span>
                                <span class="value" id="lunchInDisplay">
                                    <?php
                                    if ($today_attendance && !$noTime && !empty($today_attendance['lunch_in']))
                                        echo date('h:i A', strtotime($today_attendance['lunch_in']));
                                    else echo '--:--';
                                    ?>
                                </span>
                            </div>
                        </div>
                        <div class="detail-item">
                            <i data-lucide="log-out"></i>
                            <div>
                                <span class="label">PM Check-out</span>
                                <span class="value checkout-time-value" id="pmCheckoutDisplay">
                                    <?php
                                    if ($today_attendance && !$noTime && $today_attendance['check_out'])
                                        echo date('h:i A', strtotime($today_attendance['check_out']));
                                    else echo '--:--';
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── 4-Action Attendance Buttons ─────────────────────── -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.6rem;margin-bottom:0.75rem;" id="attendanceBtns">

                    <!-- 1. Morning Check-in -->
                    <button class="check-btn <?php echo in_array($phase, ['checked_in','lunch_out','lunch_in','checked_out','no_time']) ? 'checked' : ''; ?>"
                            id="btnMorningCheckin"
                            onclick="checkAttendance()"
                            <?php echo in_array($phase, ['checked_in','lunch_out','lunch_in','checked_out','no_time']) ? 'disabled' : ''; ?>
                            style="font-size:0.82rem;padding:0.7rem 0.9rem;flex-direction:row;gap:0.5rem;align-items:center;">
                        <div class="check-icon" style="width:28px;height:28px;min-width:28px;">
                            <i data-lucide="log-in"></i>
                        </div>
                        <div class="check-text" style="text-align:left;">
                            <span class="check-title" style="font-size:0.82rem;">
                                <?php echo in_array($phase, ['checked_in','lunch_out','lunch_in','checked_out']) ? 'Checked In ✓' : 'Morning Check-in'; ?>
                            </span>
                            <span class="check-subtitle" style="font-size:0.72rem;">
                                <?php
                                if ($today_attendance && !$noTime)
                                    echo date('h:i A', strtotime($today_attendance['check_in']));
                                elseif ($phase === 'no_time')
                                    echo ucfirst($todayDisplayStatus) . ' today';
                                else
                                    echo 'Auto-detects at OBX location';
                                ?>
                            </span>
                        </div>
                    </button>

                    <!-- 2. Lunch Check-out -->
                    <button class="check-btn <?php echo in_array($phase, ['lunch_out','lunch_in','checked_out','no_time']) ? 'checked' : ''; ?>"
                            id="btnLunchOut"
                            onclick="doLunchOut()"
                            <?php echo !in_array($phase, ['checked_in']) ? 'disabled' : ''; ?>
                            style="font-size:0.82rem;padding:0.7rem 0.9rem;flex-direction:row;gap:0.5rem;align-items:center;">
                        <div class="check-icon" style="width:28px;height:28px;min-width:28px;">
                            <i data-lucide="coffee"></i>
                        </div>
                        <div class="check-text" style="text-align:left;">
                            <span class="check-title" style="font-size:0.82rem;">
                                <?php echo in_array($phase, ['lunch_out','lunch_in','checked_out']) ? 'Lunch Out ✓' : 'Lunch Check-out'; ?>
                            </span>
                            <span class="check-subtitle" style="font-size:0.72rem;">
                                <?php
                                if ($today_attendance && !$noTime && !empty($today_attendance['lunch_out']))
                                    echo date('h:i A', strtotime($today_attendance['lunch_out']));
                                elseif ($phase === 'checked_in')
                                    echo 'Available ~12:00 PM';
                                else
                                    echo 'Check in first';
                                ?>
                            </span>
                        </div>
                    </button>

                    <!-- 3. Lunch Check-in (resume) -->
                    <button class="check-btn <?php echo in_array($phase, ['lunch_in','checked_out','no_time']) ? 'checked' : ''; ?>"
                            id="btnLunchIn"
                            onclick="doLunchIn()"
                            <?php echo $phase !== 'lunch_out' ? 'disabled' : ''; ?>
                            style="font-size:0.82rem;padding:0.7rem 0.9rem;flex-direction:row;gap:0.5rem;align-items:center;">
                        <div class="check-icon" style="width:28px;height:28px;min-width:28px;">
                            <i data-lucide="sunrise"></i>
                        </div>
                        <div class="check-text" style="text-align:left;">
                            <span class="check-title" style="font-size:0.82rem;">
                                <?php echo in_array($phase, ['lunch_in','checked_out']) ? 'Back from Lunch ✓' : 'Lunch Check-in'; ?>
                            </span>
                            <span class="check-subtitle" style="font-size:0.72rem;">
                                <?php
                                if ($today_attendance && !$noTime && !empty($today_attendance['lunch_in']))
                                    echo date('h:i A', strtotime($today_attendance['lunch_in']));
                                elseif ($phase === 'lunch_out')
                                    echo 'Available ~1:00 PM';
                                else
                                    echo 'Lunch check-out first';
                                ?>
                            </span>
                        </div>
                    </button>

                    <!-- 4. PM Check-out -->
                    <button class="check-btn <?php echo in_array($phase, ['checked_out','no_time']) ? 'checked' : ''; ?>"
                            id="btnPmCheckout"
                            onclick="doPmCheckout()"
                            <?php echo $phase !== 'lunch_in' ? 'disabled' : ''; ?>
                            style="font-size:0.82rem;padding:0.7rem 0.9rem;flex-direction:row;gap:0.5rem;align-items:center;">
                        <div class="check-icon" style="width:28px;height:28px;min-width:28px;">
                            <i data-lucide="log-out"></i>
                        </div>
                        <div class="check-text" style="text-align:left;">
                            <span class="check-title" style="font-size:0.82rem;">
                                <?php echo $phase === 'checked_out' ? 'Checked Out ✓' : 'PM Check-out'; ?>
                            </span>
                            <span class="check-subtitle" style="font-size:0.72rem;">
                                <?php
                                if ($today_attendance && !$noTime && $today_attendance['check_out'])
                                    echo date('h:i A', strtotime($today_attendance['check_out']));
                                elseif ($phase === 'lunch_in')
                                    echo 'Available ~5:00 PM';
                                else
                                    echo 'Resume from lunch first';
                                ?>
                            </span>
                        </div>
                    </button>
                </div>
                <div class="location-status" id="locationStatus">
                    <div class="location-icon">
                        <i data-lucide="map-pin"></i>
                    </div>
                    <div class="location-text">
                        <span class="location-title">Location Status</span>
                        <span class="location-subtitle" id="locationMessage">
                            Getting your location...
                        </span>
                    </div>
                    <div class="location-distance" id="distanceDisplay">
                        -- m away
                    </div>
                </div>
            </div>

            <div class="attendance-history">
                <div class="history-header">
                    <h2>Attendance History</h2>
                    <div class="stats">
                        <div class="stat-item">
                            <i data-lucide="calendar"></i>
                            <span>30 days</span>
                        </div>
                    </div>
                </div>

                <?php if(empty($history)): ?>
                <div class="no-data-card">
                    <i data-lucide="calendar-x"></i>
                    <span>No attendance records found</span>
                </div>
                <?php else: ?>

                <?php
                // Group records by week (week number within month)
                // Sort oldest first for grouping, then we'll render newest week first
                $sorted = array_reverse($history); // oldest first
                $weekGroups = [];
                $weekOrder  = [];

                foreach ($sorted as $record) {
                    // For afternoon-only records (check_in = midnight sentinel), use lunch_in for date grouping
                    $tsRef    = isAfternoonOnly($record) && !empty($record['lunch_in'])
                                    ? strtotime($record['lunch_in'])
                                    : strtotime($record['check_in']);
                    $ts       = $tsRef;
                    $year     = date('Y', $ts);
                    $month    = date('n', $ts);
                    $monthName= date('F', $ts);
                    $weekNum  = (int) ceil(date('j', $ts) / 7);
                    $key      = $year . '-' . $month . '-W' . $weekNum;

                    if (!isset($weekGroups[$key])) {
                        $weekGroups[$key] = [
                            'label'   => 'Week ' . $weekNum . ' — ' . $monthName . ' ' . $year,
                            'weekNum' => $weekNum,
                            'records' => [],
                        ];
                        $weekOrder[] = $key;
                    }
                    $weekGroups[$key]['records'][] = $record;
                }

                // Render newest week first
                $weekOrder = array_reverse($weekOrder);
                $globalWeekCounter = count($weekOrder); // for "Week 1, Week 2…" global labels
                ?>

                <div class="week-groups-container">
                <?php foreach ($weekOrder as $wkIdx => $key):
                    $grp     = $weekGroups[$key];
                    $wkId    = 'wk_' . preg_replace('/[^a-z0-9]/i', '_', $key);
                    $isFirst = ($wkIdx === 0); // expand latest week by default

                    // Compute week total duration
                    $wkTotalMinutes = 0;
                    foreach ($grp['records'] as $r) {
                        $ds = resolveDisplayStatus($r);
                        if (!isNoTimeStatus($ds) && $r['check_out']) {
                            // Afternoon-only: count from lunch_in; normal: count from check_in
                            $startTs = isAfternoonOnly($r) && !empty($r['lunch_in'])
                                            ? strtotime($r['lunch_in'])
                                            : strtotime($r['check_in']);
                            $diff = (strtotime($r['check_out']) - $startTs) / 60;
                            if ($diff > 0) $wkTotalMinutes += $diff;
                        }
                    }
                    $wkTotalMinutes = (int) round($wkTotalMinutes);
                    $wkHours = (int) floor($wkTotalMinutes / 60);
                    $wkMins  = $wkTotalMinutes % 60;
                    $wkDurLabel = $wkTotalMinutes > 0
                        ? ($wkHours > 0 ? $wkHours . 'h ' : '') . ($wkMins > 0 ? $wkMins . 'm' : ($wkHours > 0 ? '' : '0m'))
                        : '—';
                    $recordCount = count($grp['records']);
                ?>

                <div class="week-group-card">
                    <!-- Week Header -->
                    <div class="week-group-header" onclick="toggleWeek('<?php echo $wkId; ?>')">
                        <div class="week-header-left">
                            <span class="week-pill">WEEK <?php echo $grp['weekNum']; ?></span>
                            <span class="week-month-label"><?php echo explode('—', $grp['label'])[1] ?? $grp['label']; ?></span>
                            <span class="week-record-count">· <?php echo $recordCount; ?> record<?php echo $recordCount !== 1 ? 's' : ''; ?></span>
                        </div>
                        <div class="week-header-right">
                            <span class="week-total-label">Total: <strong><?php echo $wkDurLabel; ?></strong></span>
                            <i data-lucide="chevron-up" class="week-chevron" id="chevron_<?php echo $wkId; ?>"></i>
                        </div>
                    </div>

                    <!-- Week Body (collapsible) -->
                    <div class="week-group-body <?php echo $isFirst ? 'open' : ''; ?>" id="<?php echo $wkId; ?>">
                        <div class="table-scroll-wrap">
                        <table class="attendance-table">
                            <thead>
                                <tr>
                                    <th>Day &amp; Date</th>
                                    <th>Check In</th>
                                    <th>Lunch Out</th>
                                    <th>Lunch In</th>
                                    <th>Check-out</th>
                                    <th>Duration</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            // Show newest day first within each week
                            $weekRecords = array_reverse($grp['records']);
                            foreach ($weekRecords as $record):
                                $displayStatus = resolveDisplayStatus($record);
                                $noTime        = isNoTimeStatus($displayStatus);
                                $badgeClass = match($displayStatus) {
                                    'absent'    => 'status-absent-badge',
                                    'halfday'   => 'status-halfday-badge',
                                    'late'      => 'status-late-badge',
                                    'excused'   => 'status-excused-badge',
                                    'holiday'   => 'status-holiday-badge',
                                    'suspended' => 'status-suspended-badge',
                                    default     => 'status-present',
                                };
                                $icon = match($displayStatus) {
                                    'absent'    => 'x-circle',
                                    'halfday'   => 'clock-3',
                                    'late'      => 'clock',
                                    'excused'   => 'clipboard',
                                    'holiday'   => 'party-popper',
                                    'suspended' => 'ban',
                                    default     => 'check-circle',
                                };
                            ?>
                            <tr>
                                <?php
                                    $displayTs = isAfternoonOnly($record) && !empty($record['lunch_in'])
                                                    ? strtotime($record['lunch_in'])
                                                    : strtotime($record['check_in']);
                                    $dayFull  = date('l', $displayTs);
                                    $dayShort = date('D', $displayTs);
                                    $dateStr  = date('M j, Y', $displayTs);
                                    $dayColors = ['Sun'=>'#ef4444','Mon'=>'#6366f1','Tue'=>'#3b82f6','Wed'=>'#10b981','Thu'=>'#f59e0b','Fri'=>'#8b5cf6','Sat'=>'#ec4899'];
                                    $dayColor  = $dayColors[$dayShort] ?? '#6366f1';
                                ?>
                                <td style="padding:14px 20px;border-bottom:1px solid #f1f5f9;">
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <span style="display:inline-block;min-width:38px;text-align:center;padding:.22rem .45rem;border-radius:8px;font-size:.68rem;font-weight:800;color:#fff;background:<?php echo $dayColor; ?>;"><?php echo $dayShort; ?></span>
                                        <div>
                                            <div style="font-weight:600;font-size:.85rem;color:#1e293b;"><?php echo $dayFull; ?></div>
                                            <div style="font-size:.75rem;color:#64748b;"><?php echo $dateStr; ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding:14px 20px;border-bottom:1px solid #f1f5f9;white-space:nowrap;">
                                    <?php if($noTime || isAfternoonOnly($record)): ?>
                                        <span style="color:#9ca3af;">—</span>
                                    <?php else: ?>
                                        <span style="display:inline-flex;align-items:center;gap:6px;color:#16a34a;font-weight:600;">
                                            <i data-lucide="log-in" style="width:14px;height:14px;"></i>
                                            <?php echo date('g:i A', strtotime($record['check_in'])); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:14px 20px;border-bottom:1px solid #f1f5f9;white-space:nowrap;">
                                    <?php if($noTime): ?>
                                        <span style="color:#9ca3af;">—</span>
                                    <?php elseif(!empty($record['lunch_out'])): ?>
                                        <span style="display:inline-flex;align-items:center;gap:6px;color:#f59e0b;font-weight:600;">
                                            <i data-lucide="coffee" style="width:14px;height:14px;"></i>
                                            <?php echo date('g:i A', strtotime($record['lunch_out'])); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#9ca3af;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:14px 20px;border-bottom:1px solid #f1f5f9;white-space:nowrap;">
                                    <?php if($noTime): ?>
                                        <span style="color:#9ca3af;">—</span>
                                    <?php elseif(!empty($record['lunch_in'])): ?>
                                        <span style="display:inline-flex;align-items:center;gap:6px;color:#10b981;font-weight:600;">
                                            <i data-lucide="sunrise" style="width:14px;height:14px;"></i>
                                            <?php echo date('g:i A', strtotime($record['lunch_in'])); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#9ca3af;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:14px 20px;border-bottom:1px solid #f1f5f9;white-space:nowrap;">
                                    <?php if($noTime): ?>
                                        <span style="color:#9ca3af;">—</span>
                                    <?php elseif($record['check_out']): ?>
                                        <span style="display:inline-flex;align-items:center;gap:6px;color:#ef4444;font-weight:600;">
                                            <i data-lucide="log-out" style="width:14px;height:14px;"></i>
                                            <?php echo date('g:i A', strtotime($record['check_out'])); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#9ca3af;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:14px 20px;border-bottom:1px solid #f1f5f9;font-weight:700;color:#1e40af;" data-label="Duration">
                                    <?php
                                    // Duration = (check_out - check_in) minus lunch break if both lunch times exist
                                    // For afternoon-only records, start from lunch_in instead of midnight sentinel
                                    if (!$noTime && $record['check_out']) {
                                        $isAfternoon = isAfternoonOnly($record);
                                        $ci = $isAfternoon && !empty($record['lunch_in'])
                                                ? strtotime($record['lunch_in'])
                                                : strtotime($record['check_in']);
                                        $co = strtotime($record['check_out']);
                                        $totalSecs = $co - $ci;
                                        // Subtract lunch break only for full-day records
                                        if (!$isAfternoon && !empty($record['lunch_out']) && !empty($record['lunch_in'])) {
                                            $lunchSecs = strtotime($record['lunch_in']) - strtotime($record['lunch_out']);
                                            if ($lunchSecs > 0) $totalSecs -= $lunchSecs;
                                        }
                                        if ($totalSecs > 0) {
                                            $h = floor($totalSecs / 3600);
                                            $m = floor(($totalSecs % 3600) / 60);
                                            echo $h . 'h ' . $m . 'm';
                                        } else {
                                            echo '--';
                                        }
                                    } else {
                                        echo '--:--';
                                    }
                                    ?>
                                </td>
                                <td style="padding:14px 20px;border-bottom:1px solid #f1f5f9;" data-label="Status">
                                    <span class="status-badge <?php echo $badgeClass; ?>">
                                        <i data-lucide="<?php echo $icon; ?>"></i>
                                        <?php echo ucfirst($displayStatus); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div><!-- end table-scroll-wrap -->

                        <!-- Week footer total -->
                        <div class="week-footer-total">
                            <span>Week total:</span>
                            <strong><?php echo $wkDurLabel; ?></strong>
                        </div>
                    </div><!-- end week-group-body -->
                </div><!-- end week-group-card -->

                <?php endforeach; ?>
                </div><!-- end week-groups-container -->

                <?php endif; ?>
            </div>
        </div>
    </main>


    <?php include_once __DIR__ . '/../includes/footer.php'; ?>

   
    <script>
        // ═══════════════════════════════════════════════════════════════
        //  AUTOMATIC ATTENDANCE SYSTEM — OBX Solution Technology
        //
        //  TIME WINDOWS (Philippine Time):
        //  ┌─────────────────────────────────────────────────────────┐
        //  │  Morning Check-in  : 07:50 AM – 10:00 AM               │
        //  │    → After 10:00 AM with no check-in = ABSENT           │
        //  │  Lunch Check-out   : 11:50 AM – 12:59 PM               │
        //  │    → Auto-fires when clock hits 11:50 AM                │
        //  │  Lunch Check-in    : 01:00 PM – 01:20 PM               │
        //  │    → Auto-fires at 1:00 PM; deadline 1:20 PM            │
        //  │  PM Check-out      : 05:00 PM – 05:59 PM               │
        //  │    → Auto-fires at 5:00 PM; deadline 6:00 PM = ABSENT   │
        //  └─────────────────────────────────────────────────────────┘
        //  All actions fire AUTOMATICALLY when inside the OBX geofence.
        //  No button clicks required.
        // ═══════════════════════════════════════════════════════════════

        const TARGET_LAT     = <?php echo $target_lat; ?>;
        const TARGET_LNG     = <?php echo $target_lng; ?>;
        const ALLOWED_RADIUS = <?php echo $allowed_radius; ?>;

        // ── PHP-rendered state (read-only from server) ──────────────
        const PHP_PHASE = <?php echo json_encode($phase); ?>;

        // Map phase → booleans so JS knows what still needs doing
        const STATE = {
            needCheckin   : PHP_PHASE === 'none',
            needLunchOut  : PHP_PHASE === 'checked_in',
            needLunchIn   : PHP_PHASE === 'lunch_out',
            needCheckout  : PHP_PHASE === 'lunch_in',
            allDone       : ['checked_out', 'no_time', 'halfday'].includes(PHP_PHASE),
        };

        // ── Fire-once guards (prevent duplicate API calls) ──────────
        const FIRED = {
            checkin   : false,
            lunchOut  : false,
            lunchIn   : false,
            checkout  : false,
            absent    : false,
            halfday   : false,
        };

        let userLocation = null;
        let watchId      = null;

        // ── Boot ─────────────────────────────────────────────────────
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') lucide.createIcons();

            if (!navigator.geolocation) {
                setLocationMsg('Geolocation not supported by your browser', 'error');
                return;
            }

            // High-accuracy continuous watch
            watchId = navigator.geolocation.watchPosition(
                onLocationSuccess,
                onLocationError,
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );

            // Tick every 20 s to catch time-window openings even if location doesn't move
            setInterval(runAutoLogic, 20000);

            // Also run once on load after 2 s (location may already be known)
            setTimeout(runAutoLogic, 2000);

            initWeekAccordions();
        });

        // ── Location ─────────────────────────────────────────────────
        function onLocationSuccess(pos) {
            userLocation = {
                lat      : pos.coords.latitude,
                lng      : pos.coords.longitude,
                accuracy : pos.coords.accuracy,
            };
            const dist = getDistance();
            renderLocationBadge(dist);
            runAutoLogic();
        }

        function onLocationError(err) {
            const msgs = {
                1: 'Location permission denied — please enable location services.',
                2: 'Location unavailable.',
                3: 'Location request timed out.',
            };
            setLocationMsg(msgs[err.code] || 'Unknown location error.', 'error');
        }

        function getDistance() {
            if (!userLocation) return Infinity;
            const R  = 6371000;
            const φ1 = userLocation.lat * Math.PI / 180;
            const φ2 = TARGET_LAT       * Math.PI / 180;
            const Δφ = (TARGET_LAT - userLocation.lat) * Math.PI / 180;
            const Δλ = (TARGET_LNG - userLocation.lng) * Math.PI / 180;
            const a  = Math.sin(Δφ/2)**2 + Math.cos(φ1)*Math.cos(φ2)*Math.sin(Δλ/2)**2;
            return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        }

        function isAtOBX() {
            return getDistance() <= ALLOWED_RADIUS;
        }

        function renderLocationBadge(dist) {
            const atObx = dist <= ALLOWED_RADIUS;
            setLocationMsg(
                atObx ? '📍 You are at OBX Solution Technology — attendance auto-tracking active'
                      : '⚠ You are not at OBX (' + Math.round(dist) + ' m away) — attendance paused',
                atObx ? 'success' : 'error'
            );
            const dd = document.getElementById('distanceDisplay');
            if (dd) {
                dd.textContent = atObx ? 'At location ✓' : Math.round(dist) + ' m away';
                dd.style.color = atObx ? '#22c55e' : '#ef4444';
            }
        }

        function setLocationMsg(text, type) {
            const el = document.getElementById('locationMessage');
            if (!el) return;
            el.textContent = text;
            el.style.color = type === 'success' ? '#22c55e' : type === 'error' ? '#ef4444' : '#f59e0b';
        }

        // ── Central auto-logic (called on every location update + timer) ──
        function runAutoLogic() {
            if (STATE.allDone) return;

            const now  = new Date();
            const h    = now.getHours();   // 0-23
            const m    = now.getMinutes(); // 0-59
            const hm   = h * 60 + m;      // minutes since midnight

            // Time boundaries (minutes since midnight)
            const T = {
                checkinStart  :  7 * 60 + 50,  // 07:50
                checkinEnd    : 10 * 60,        // 10:00  → absent if no check-in
                lunchOutStart : 11 * 60 + 50,  // 11:50
                lunchOutEnd   : 13 * 60,        // 13:00  → forced lunch-out
                lunchInStart  : 13 * 60,        // 13:00
                lunchInEnd    : 13 * 60 + 20,  // 13:20  → deadline
                checkoutStart : 17 * 60,        // 17:00
                checkoutEnd   : 18 * 60,        // 18:00  → absent if no checkout
            };

            const atObx = isAtOBX();

            // ── 1. MORNING CHECK-IN ───────────────────────────────────
            if (STATE.needCheckin && !FIRED.checkin && !FIRED.absent) {
                if (hm >= T.checkinStart && hm < T.checkinEnd) {
                    // Window is open — fire only if at OBX
                    if (atObx) {
                        FIRED.checkin = true;
                        doAPI('checkin', res => {
                            if (res.success) {
                                showNotification('✅ Morning check-in recorded at ' + res.time, 'success');
                                updateDisplay('morningCheckinDisplay', res.time);
                                updateDisplay('morningCheckinDisplay', res.time);
                                refreshBtn('btnMorningCheckin', res.time, true);
                                STATE.needCheckin  = false;
                                STATE.needLunchOut = true;
                                setTimeout(() => location.reload(), 2500);
                            } else if (res.already_checked_in) {
                                STATE.needCheckin  = false;
                                STATE.needLunchOut = true;
                            } else {
                                FIRED.checkin = false; // retry
                            }
                        });
                    }
                } else if (hm >= T.checkinEnd) {
                    // Past 10:00 AM, never checked in → ABSENT
                    if (!FIRED.absent) {
                        FIRED.absent = true;
                        doAPI('absent', res => {
                            if (res.success && !res.already_handled) {
                                showNotification('❌ Marked ABSENT — no check-in before 10:00 AM', 'error');
                                setTimeout(() => location.reload(), 3000);
                            }
                        });
                    }
                }
            }

            // ── 2. LUNCH CHECK-OUT ────────────────────────────────────
            if (STATE.needLunchOut && !FIRED.lunchOut) {
                if (hm >= T.lunchOutStart && hm < T.lunchOutEnd) {
                    // Fire automatically at 11:50 AM (no location check — lunch-out is passive)
                    FIRED.lunchOut = true;
                    doAPI('lunch_out', res => {
                        if (res.success) {
                            showNotification('☕ Lunch check-out at ' + res.time + ' — enjoy your break!', 'success');
                            updateDisplay('lunchOutDisplay', res.time);
                            refreshBtn('btnLunchOut', res.time, true);
                            STATE.needLunchOut = false;
                            STATE.needLunchIn  = true;
                            setTimeout(() => location.reload(), 2500);
                        } else {
                            FIRED.lunchOut = false; // retry
                        }
                    });
                }
            }

            // ── 3. LUNCH CHECK-IN ─────────────────────────────────────
            if (STATE.needLunchIn && !FIRED.lunchIn && !FIRED.halfday && !FIRED.absent) {
                if (hm >= T.lunchInStart && hm < T.lunchInEnd) {
                    // Fire when back at OBX between 1:00–1:20 PM
                    if (atObx) {
                        FIRED.lunchIn = true;
                        doAPI('lunch_in', res => {
                            if (res.success) {
                                showNotification('✅ Back from lunch at ' + res.time + ' — welcome back!', 'success');
                                updateDisplay('lunchInDisplay', res.time);
                                refreshBtn('btnLunchIn', res.time, true);
                                STATE.needLunchIn  = false;
                                STATE.needCheckout = true;
                                setTimeout(() => location.reload(), 2500);
                            } else {
                                FIRED.lunchIn = false; // retry
                            }
                        });
                    }
                } else if (hm >= T.lunchInEnd) {
                    // Past 1:20 PM — user did not return from lunch → HALF-DAY
                    if (!FIRED.halfday) {
                        FIRED.halfday = true;
                        doAPI('halfday', res => {
                            if (res.success && !res.already_handled) {
                                showNotification('⚠️ Marked HALF-DAY — you did not return from lunch before 1:20 PM', 'error');
                                setTimeout(() => location.reload(), 3000);
                            } else if (res.already_handled) {
                                STATE.allDone = true;
                            } else {
                                FIRED.halfday = false;
                            }
                        });
                    }
                }
            }

            // ── 4. PM CHECK-OUT ───────────────────────────────────────
            if (STATE.needCheckout && !FIRED.checkout && !FIRED.absent) {
                if (hm >= T.checkoutStart && hm < T.checkoutEnd) {
                    // Fire when at OBX between 5:00–5:59 PM
                    if (atObx) {
                        FIRED.checkout = true;
                        doAPI('checkout', res => {
                            if (res.success) {
                                showNotification('✅ Checked out at ' + res.time + ' — great work today!', 'success');
                                updateDisplay('pmCheckoutDisplay', res.time);
                                refreshBtn('btnPmCheckout', res.time, true);
                                STATE.needCheckout = false;
                                STATE.allDone      = true;
                                setTimeout(() => location.reload(), 2500);
                            } else {
                                FIRED.checkout = false; // retry
                            }
                        });
                    }
                } else if (hm >= T.checkoutEnd) {
                    // Past 6:00 PM without checkout → ABSENT
                    if (!FIRED.absent) {
                        FIRED.absent = true;
                        doAPI('absent', res => {
                            if (res.success && !res.already_handled) {
                                showNotification('❌ Marked ABSENT — no checkout before 6:00 PM', 'error');
                                setTimeout(() => location.reload(), 3000);
                            }
                        });
                    }
                }
            }
        }

        // ── Generic API helper ────────────────────────────────────────
        function doAPI(action, callback) {
            fetch('../api/check-attendance.php', {
                method      : 'POST',
                headers     : { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials : 'same-origin',
                body        : JSON.stringify({
                    action,
                    lat      : userLocation?.lat      || 0,
                    lng      : userLocation?.lng      || 0,
                    accuracy : userLocation?.accuracy || 0,
                }),
            })
            .then(r => r.json())
            .then(callback)
            .catch(err => {
                console.error('API error [' + action + ']:', err);
            });
        }

        // ── UI helpers ────────────────────────────────────────────────
        function updateDisplay(id, time) {
            const el = document.getElementById(id);
            if (el) el.textContent = time;
        }

        function refreshBtn(id, time, done) {
            const btn = document.getElementById(id);
            if (!btn) return;
            btn.disabled = true;
            if (done) btn.classList.add('checked');
            const sub = btn.querySelector('.check-subtitle');
            if (sub && time) sub.textContent = time;
            const title = btn.querySelector('.check-title');
            if (title && done) title.textContent = title.textContent.replace(/^(?!.*✓)/, '') + (title.textContent.includes('✓') ? '' : ' ✓');
        }

        function showNotification(message, type = 'info') {
            const existing = document.querySelector('.notification-toast');
            if (existing) existing.remove();
            const n = document.createElement('div');
            n.className = `notification-toast notification-${type}`;
            n.innerHTML = `
                <i data-lucide="${type === 'success' ? 'check-circle' : type === 'error' ? 'alert-circle' : 'info'}"></i>
                <span>${message}</span>
            `;
            document.body.appendChild(n);
            if (typeof lucide !== 'undefined') lucide.createIcons();
            setTimeout(() => n.classList.add('show'), 10);
            setTimeout(() => { n.classList.remove('show'); setTimeout(() => n.remove(), 300); }, 6000);
        }

        // ── Manual button stubs (kept for UI but disabled by auto system) ──
        // These exist only as safety fallbacks; auto-logic handles everything.
        function checkAttendance() { showNotification('ℹ Attendance is fully automatic — stay at OBX during the check-in window (7:50–10:00 AM)', 'info'); }
        function doLunchOut()      { showNotification('ℹ Lunch check-out fires automatically at 11:50 AM', 'info'); }
        function doLunchIn()       { showNotification('ℹ Lunch check-in fires automatically at 1:00 PM when you are at OBX', 'info'); }
        function doPmCheckout()    { showNotification('ℹ PM check-out fires automatically at 5:00 PM when you are at OBX', 'info'); }

        // ── Cleanup ───────────────────────────────────────────────────
        window.addEventListener('beforeunload', () => {
            if (watchId !== null) navigator.geolocation.clearWatch(watchId);
        });

        // ── Week accordion ────────────────────────────────────────────
        function initWeekAccordions() {
            document.querySelectorAll('.week-group-body').forEach(body => {
                const chevron = document.getElementById('chevron_' + body.id);
                if (chevron && !body.classList.contains('open')) chevron.classList.add('rotated');
            });
        }

        function toggleWeek(wkId) {
            const body    = document.getElementById(wkId);
            const chevron = document.getElementById('chevron_' + wkId);
            if (!body) return;
            body.classList.toggle('open');
            if (chevron) chevron.classList.toggle('rotated');
        }
        document.addEventListener('DOMContentLoaded', initWeekAccordions);
    </script>
</body>
</html>