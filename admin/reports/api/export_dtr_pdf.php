<?php
// BENCH_OJT_JOURNEY/admin/reports/api/export_dtr_pdf.php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../includes/ReportGenerator.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    die('Unauthorized');
}

$user_id          = intval($_GET['user_id']  ?? 0);
$all_months       = !empty($_GET['all_months']);
$all_students     = !empty($_GET['all_students']);
$month            = intval($_GET['month']    ?? date('m'));
$year             = intval($_GET['year']     ?? date('Y'));
$week             = isset($_GET['week']) && $_GET['week'] !== '' ? intval($_GET['week']) : null;
$include_progress = ($_GET['include_progress'] ?? '0') === '1';
$include_entries  = ($_GET['include_entries']  ?? '0') === '1';

if (!$user_id && !$all_students) die('User ID is required');

$conn   = getDBConnection();
$report = new ReportGenerator($conn);

// ─────────────────────────────────────────────────────────────────────────────
// ALL STUDENTS MODE — generate one HTML PDF with a page-break between students
// ─────────────────────────────────────────────────────────────────────────────
if ($all_students) {
    $usersResult = $conn->query("SELECT id FROM users WHERE role='student' ORDER BY name ASC");
    if (!$usersResult) die('DB error: ' . $conn->error);
    $userIds = array_column($usersResult->fetch_all(MYSQLI_ASSOC), 'id');

    // Collect per-student data
    $studentsData = [];
    foreach ($userIds as $uid) {
        $uid  = (int)$uid;
        $u    = $report->getUserDetails($uid);
        if (!$u) continue;

        if ($all_months) {
            $startDate = !empty($u['start_date']) ? $u['start_date'] : null;
            if (!$startDate) {
                $res = $conn->prepare("SELECT MIN(DATE(check_in)) AS first_date FROM attendance WHERE user_id=?");
                $res->bind_param('i',$uid); $res->execute();
                $row = $res->get_result()->fetch_assoc();
                $startDate = $row['first_date'] ?? date('Y-m-d');
            }
            $startTs = strtotime($startDate);
            $todayTs = strtotime(date('Y-m-d'));
            $curM = (int)date('m',$startTs); $curY = (int)date('Y',$startTs);
            $todM = (int)date('m',$todayTs); $todY = (int)date('Y',$todayTs);
            $months = [];
            $overall = ['total_hours'=>0,'present_days'=>0,'absent_days'=>0,'late_days'=>0,'excused_days'=>0,'holiday_days'=>0,'suspended_days'=>0,'total_days'=>0];
            while ($curY < $todY || ($curY === $todY && $curM <= $todM)) {
                $ojt_entries = $include_entries ? fetchOjtEntries($conn,$uid,$curM,$curY) : [];
                $months[] = ['month'=>$curM,'year'=>$curY,'label'=>date('F Y',mktime(0,0,0,$curM,1,$curY)),
                             'dtr'=>$report->getDTRData($uid,$curM,$curY),'summary'=>$report->getSummary($uid,$curM,$curY),
                             'ojt_entries'=>$ojt_entries];
                foreach (['total_hours','present_days','absent_days','late_days','excused_days','holiday_days','suspended_days','total_days'] as $k)
                    $overall[$k] += end($months)['summary'][$k] ?? 0;
                $curM++; if ($curM > 12) { $curM=1; $curY++; }
            }
            $studentsData[] = ['user'=>$u,'months'=>$months,'progress'=>$report->getUserProgress($uid),'overall'=>$overall,
                               'periodText'=>date('F j, Y',$startTs).' – '.date('F j, Y',$todayTs),'mode'=>'all_months'];
        } else {
            $ojt_entries = $include_entries ? fetchOjtEntries($conn,$uid,$month,$year) : [];
            $studentsData[] = ['user'=>$u,'dtr'=>$report->getDTRData($uid,$month,$year),'progress'=>$report->getUserProgress($uid),
                               'summary'=>$report->getSummary($uid,$month,$year),'ojt_entries'=>$ojt_entries,
                               'periodText'=>date('F Y',mktime(0,0,0,$month,1,$year)),'mode'=>'single'];
        }
    }
    outputHTMLPDFAllStudents($studentsData, $include_progress, $include_entries);
    exit;
}

$user    = $report->getUserDetails($user_id);
if (!$user) die('User not found');


// ─── Helper: fetch OJT entries for a given month/year ────────────────────────
function fetchOjtEntries($conn, $user_id, $month = null, $year = null) {
    $sql    = "SELECT id, title, description, entry_date, hours_spent, supervisor, approval_status, skills
               FROM ojt_entries WHERE user_id = ?";
    $params = [$user_id]; $types = 'i';
    if ($month && $year) {
        $sql   .= " AND MONTH(entry_date) = ? AND YEAR(entry_date) = ?";
        $params = [$user_id, $month, $year]; $types = 'iii';
    }
    $sql .= " ORDER BY entry_date ASC, id ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

// ─── OJT Entries HTML Block ───────────────────────────────────────────────────
function ojtEntriesCSS() {
    return '
  .ojt-section{margin-top:12px;border:1px solid #c8d8ec;border-radius:6px;overflow:hidden;page-break-inside:avoid}
  .ojt-section-hdr{background:#1a2942;color:#fff;padding:8px 14px;font-size:10pt;font-weight:700;display:flex;align-items:center;justify-content:space-between}
  .ojt-total-hrs{font-size:9pt;font-weight:400;background:rgba(255,255,255,.2);padding:2px 10px;border-radius:12px}
  .ojt-card{display:flex;border-bottom:1px solid #e8eef5;background:#fff;page-break-inside:avoid}
  .ojt-card:last-child{border-bottom:none}
  .ojt-card:nth-child(even){background:#f8fafc}
  .ojt-card-date{display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:58px;padding:10px 6px;background:#eef4ff;border-right:1px solid #d5e4f7;text-align:center}
  .ojt-mon{font-size:7.5pt;font-weight:700;color:#4a6fa5;letter-spacing:.5px;text-transform:uppercase}
  .ojt-day{font-size:18pt;font-weight:800;color:#1e3a5f;line-height:1.1}
  .ojt-wday{font-size:7.5pt;color:#7a90ad;font-weight:600}
  .ojt-card-body{flex:1;padding:10px 14px}
  .ojt-title{font-size:10pt;font-weight:700;color:#1e2d3d;margin-bottom:4px}
  .ojt-desc{font-size:8.5pt;color:#4a5a6a;line-height:1.5;margin-bottom:6px}
  .ojt-meta{display:flex;flex-wrap:wrap;gap:5px}
  .ojt-badge{display:inline-block;padding:2px 8px;border-radius:10px;font-size:8pt;font-weight:600}
  .ojt-supervisor{background:#e8f4f8;color:#1a6580}
  .ojt-skills{background:#f0f4ff;color:#3456a0}
  .ojt-card-hrs{display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:60px;padding:10px 8px;background:#eef7ff;border-left:1px solid #d5e4f7;text-align:center}
  .ojt-hrs-num{font-size:18pt;font-weight:800;color:#1a6fa5;line-height:1}
  .ojt-hrs-lbl{font-size:7.5pt;color:#6b7f99;text-transform:uppercase;font-weight:700}
';
}

function ojtEntriesHTML($entries, $label = '') {
    if (empty($entries)) return '';
    $totalHrs = array_sum(array_column($entries, 'hours_spent'));
    $out = '<div class="ojt-section">';
    $out .= '<div class="ojt-section-hdr">&#128211; OJT Journal Entries' . ($label ? " &mdash; $label" : '') . ' <span class="ojt-total-hrs">' . $totalHrs . '.0 hrs total</span></div>';
    foreach ($entries as $e) {
        $d   = strtotime($e['entry_date']);
        $sBg = $e['approval_status']='approved' ? '#d4edda' : ($e['approval_status']='rejected' ? '#f8d7da' : '#fff3cd');
        $sC  = $e['approval_status']='approved' ? '#155724' : ($e['approval_status']='rejected' ? '#721c24' : '#856404');
        $out .= '<div class="ojt-card">';
        $out .= '<div class="ojt-card-date"><div class="ojt-mon">' . strtoupper(date('M', $d)) . '</div>';
        $out .=   '<div class="ojt-day">' . date('j', $d) . '</div>';
        $out .=   '<div class="ojt-wday">' . date('D', $d) . '</div></div>';
        $out .= '<div class="ojt-card-body">';
        $out .=   '<div class="ojt-title">' . h($e['title']) . '</div>';
        $out .=   '<div class="ojt-desc">' . h($e['description']) . '</div>';
        $out .=   '<div class="ojt-meta"><span class="ojt-badge" style="background:' . $sBg . ';color:' . $sC . '">' . ucfirst($e['approval_status']) . '</span>';
        if ($e['supervisor']) $out .= '<span class="ojt-badge ojt-supervisor">&#128100; ' . h($e['supervisor']) . '</span>';
        if ($e['skills'])     $out .= '<span class="ojt-badge ojt-skills">&#128295; ' . h($e['skills']) . '</span>';
        $out .= '</div></div>';
        $out .= '<div class="ojt-card-hrs"><div class="ojt-hrs-num">' . ((int)$e['hours_spent']) . '</div><div class="ojt-hrs-lbl">hrs</div></div>';
        $out .= '</div>';
    }
    $out .= '</div>'; return $out;
}

if ($all_months) {
    // ── Collect all months from OJT start → today ──
    $startDate = !empty($user['start_date']) ? $user['start_date'] : null;
    if (!$startDate) {
        $res = $conn->prepare("SELECT MIN(DATE(check_in)) AS first_date FROM attendance WHERE user_id = ?");
        $res->bind_param('i', $user_id);
        $res->execute();
        $row = $res->get_result()->fetch_assoc();
        $startDate = $row['first_date'] ?? date('Y-m-d');
    }
    $startTs = strtotime($startDate);
    $todayTs = strtotime(date('Y-m-d'));
    $startM  = (int)date('m', $startTs); $startY = (int)date('Y', $startTs);
    $todayM  = (int)date('m', $todayTs); $todayY = (int)date('Y', $todayTs);

    $allMonthsData = [];
    $curM = $startM; $curY = $startY;
    while ($curY < $todayY || ($curY === $todayY && $curM <= $todayM)) {
        $allMonthsData[] = [
            'month'       => $curM,
            'year'        => $curY,
            'label'       => date('F Y', mktime(0, 0, 0, $curM, 1, $curY)),
            'dtr'         => $report->getDTRData($user_id, $curM, $curY),
            'summary'     => $report->getSummary($user_id, $curM, $curY),
            'ojt_entries' => $include_entries ? fetchOjtEntries($conn, $user_id, $curM, $curY) : [],
        ];
        $curM++; if ($curM > 12) { $curM = 1; $curY++; }
    }
    $progress    = $report->getUserProgress($user_id);
    $periodText  = date('F j, Y', $startTs) . ' – ' . date('F j, Y', $todayTs);

    if (class_exists('TCPDF')) {
        outputTCPDFAllMonths($user, $allMonthsData, $progress, $include_progress, $periodText, $include_entries);
    } else {
        outputHTMLPDFAllMonths($user, $allMonthsData, $progress, $include_progress, $periodText, $include_entries);
    }
    exit;
}

$dtr      = $report->getDTRData($user_id, $month, $year, $week);
$progress = $report->getUserProgress($user_id);
$summary  = $report->getSummary($user_id, $month, $year, $week);

$ojt_entries = $include_entries ? fetchOjtEntries($conn, $user_id, $month, $year) : [];
$monthName  = date('F', mktime(0, 0, 0, $month, 1));
$periodText = $week ? "Week $week of $monthName $year" : "$monthName $year";

// ─── Use TCPDF if available; otherwise fall back to HTML-as-PDF ───────────
if (class_exists('TCPDF')) {
    outputTCPDF($user, $dtr, $progress, $summary, $include_progress, $periodText, $ojt_entries);
} else {
    outputHTMLPDF($user, $dtr, $progress, $summary, $include_progress, $periodText, $ojt_entries);
}
exit;

// ─────────────────────────────────────────────────────────────────────────────
// HTML all-students output — each student gets their own section, page-break
// between students; within each student, months are separated too.
// ─────────────────────────────────────────────────────────────────────────────
function outputHTMLPDFAllStudents($studentsData, $include_progress, $include_entries) {
    header('Content-Type: text/html; charset=UTF-8');
    $genDate = date('F d, Y h:i A');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>All Students DTR Report</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: Arial, sans-serif; font-size: 10pt; color: #000; background: #fff; }
  @page { margin: 12mm; size: auto; }
  @media print {
    .no-print { display: none !important; }
    .student-section { page-break-after: always; }
    .student-section:last-child { page-break-after: avoid; }
    .month-block { page-break-after: always; }
  }
  .no-print { text-align: center; padding: 16px; background: #f5f7fa; border-bottom: 1px solid #ddd; }
  .no-print button { padding: 10px 22px; margin: 0 6px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600; }
  .btn-p { background: #2c3e50; color: #fff; } .btn-c { background: #ccc; color: #333; }
  .student-section { padding: 10px 0; }
  .student-divider { border: none; border-top: 4px solid #2c3e50; margin: 0 0 14px; }
  /* student header banner */
  .student-banner { background: linear-gradient(135deg, #1a2942, #2c3e50); color: #fff; padding: 14px 18px; border-radius: 6px; margin-bottom: 14px; }
  .student-banner h2 { font-size: 16pt; font-weight: 800; margin-bottom: 4px; }
  .student-banner .meta { font-size: 9pt; opacity: .85; display: flex; gap: 18px; flex-wrap: wrap; margin-top: 6px; }
  /* Info table */
  .info-table { width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 10px; }
  .info-table td { padding: 4px 8px; }
  .info-table td.lbl { font-weight: 700; color: #555; width: 90px; }
  .info-table td.val { border-bottom: 1px solid #ccc; }
  /* Progress */
  .progress-box { background: #eef6ff; border: 1px solid #bee3f8; border-radius: 4px; padding: 8px 12px; font-size: 9pt; margin-bottom: 10px; }
  .pbar-wrap { background: #ddd; height: 8px; border-radius: 8px; margin-top: 6px; overflow: hidden; }
  .pbar-fill { height: 100%; background: linear-gradient(90deg, #11998e, #38ef7d); }
  /* Month header */
  .month-header { background: #34495e; color: #fff; padding: 7px 12px; font-weight: 700; font-size: 10pt; margin: 12px 0 6px; border-radius: 4px; }
  /* DTR table */
  .dtr-table { width: 100%; border-collapse: collapse; font-size: 8.5pt; margin-bottom: 8px; }
  .dtr-table thead tr { background: #2c3e50; color: #fff; }
  .dtr-table th, .dtr-table td { border: 1px solid #ccc; padding: 4px 6px; text-align: center; }
  .dtr-table thead th { font-size: 8pt; }
  .dtr-table tr.weekend td { color: #aaa; background: #fafafa; font-style: italic; }
  .dtr-table tr.future td { color: #ccc; background: #fafafa; }
  .dtr-table tr.total-row { background: #ddd; font-weight: 700; }
  /* Month summary */
  .month-summary { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; font-size: 8.5pt; }
  .ms-item { background: #f0f4f8; border-left: 3px solid #4facfe; padding: 5px 10px; border-radius: 3px; min-width: 110px; }
  .ms-lbl { font-size: 7.5pt; color: #777; text-transform: uppercase; font-weight: 700; }
  .ms-val { font-size: 13pt; font-weight: 800; color: #2c3e50; }
  /* Overall summary */
  .overall-summary { background: #f0f7ee; border: 1px solid #b2d8a8; padding: 10px 14px; border-radius: 4px; margin: 12px 0; font-size: 9pt; }
  .overall-summary h4 { margin-bottom: 8px; color: #2c3e50; }
  .summary-table { width: 100%; border-collapse: collapse; font-size: 9pt; }
  .summary-table td { padding: 4px 8px; border: 1px solid #ccc; }
  .summary-table td.lbl { font-weight: 700; background: #e6e6e6; }
  /* Signature */
  .cert { font-style: italic; font-size: 8.5pt; color: #555; margin: 14px 0 10px; border-top: 1px dashed #bbb; padding-top: 10px; }
  .sig-row { display: flex; justify-content: space-between; margin-top: 10px; font-size: 9pt; }
  .sig-block { width: 45%; text-align: center; }
  .sig-block .line { border-bottom: 1px solid #333; margin: 22px 0 4px; }
  .sig-block .name { font-weight: 700; font-size: 10pt; }
  .sig-block .role { font-size: 8pt; color: #666; }
  <?php echo ojtEntriesCSS(); ?>
</style>
</head>
<body>
<div class="no-print">
  <button class="btn-p" onclick="window.print()">🖨 Print / Save as PDF</button>
  <button class="btn-c" onclick="window.close()">✕ Close</button>
  <p style="font-size:12px;color:#555;margin-top:8px;">
    All Students DTR Report &nbsp;|&nbsp; Generated: <?php echo $genDate; ?> &nbsp;|&nbsp; <?php echo count($studentsData); ?> students
  </p>
</div>

<?php foreach ($studentsData as $idx => $sd):
    $u = $sd['user'];
    $prog = $sd['progress'];
    $isFirst = ($idx === 0);
    ?>
<div class="student-section">
  <?php if (!$isFirst): ?><hr class="student-divider"><?php endif; ?>
  <div class="student-banner">
    <h2><?php echo h($u['full_name']); ?></h2>
    <div class="meta">
      <span>🎓 <?php echo h($u['department_name'] ?? $u['department'] ?? 'N/A'); ?></span>
      <span>🏢 <?php echo h($u['company'] ?? 'N/A'); ?></span>
      <span>💼 <?php echo h($u['position'] ?? 'N/A'); ?></span>
      <span>🪪 <?php echo h($u['student_id'] ?? 'N/A'); ?></span>
      <span>📅 <?php echo h($sd['periodText']); ?></span>
    </div>
  </div>

  <?php if ($include_progress): ?>
  <div class="progress-box">
    <strong>OJT Progress:</strong> &nbsp;
    Completed: <strong><?php echo h($prog['formatted_completed']); ?></strong> &nbsp;|&nbsp;
    Required: <strong><?php echo h($prog['formatted_required']); ?></strong> &nbsp;|&nbsp;
    Remaining: <strong><?php echo h($prog['formatted_remaining']); ?></strong> &nbsp;|&nbsp;
    Progress: <strong><?php echo h($prog['progress_percentage']); ?>%</strong>
    <div class="pbar-wrap"><div class="pbar-fill" style="width:<?php echo min(100,(int)$prog['progress_percentage']); ?>%"></div></div>
  </div>
  <?php endif; ?>

  <?php if ($sd['mode'] === 'all_months'): ?>
    <?php foreach ($sd['months'] as $mData):
        $tH=0; $tM=0; ?>
      <div class="month-block">
        <div class="month-header">📅 <?php echo h($mData['label']); ?></div>
        <table class="dtr-table">
          <thead>
            <tr>
              <th rowspan="2">Day</th>
              <th colspan="2">A.M.</th>
              <th colspan="2">P.M.</th>
              <th colspan="2">Undertime</th>
              <th rowspan="2">Status</th>
            </tr>
            <tr><th>Check In</th><th>Lunch Out</th><th>Lunch In</th><th>Check Out</th><th>Hours</th><th>Mins</th></tr>
          </thead>
          <tbody>
            <?php echo dtrRows($mData['dtr'], $tH, $tM); ?>
            <?php $tH += intdiv($tM,60); $tM = $tM%60; ?>
            <tr class="total-row">
              <td colspan="5" style="text-align:right;padding-right:8px;">TOTAL</td>
              <td><?php echo $tH; ?></td><td><?php echo str_pad($tM,2,'0',STR_PAD_LEFT); ?></td><td></td>
            </tr>
          </tbody>
        </table>
        <?php $s = $mData['summary']; ?>
        <div class="month-summary">
          <?php foreach (['Present'=>'present_days','Absent'=>'absent_days','Late'=>'late_days','Excused'=>'excused_days','Holiday'=>'holiday_days','Working Days'=>'total_days','Total Hours'=>'formatted_hours'] as $lbl=>$k): ?>
          <div class="ms-item"><div class="ms-lbl"><?php echo $lbl; ?></div><div class="ms-val"><?php echo h((string)($s[$k]??0)); ?></div></div>
          <?php endforeach; ?>
        </div>
        <?php if ($include_entries && !empty($mData['ojt_entries'])): echo ojtEntriesHTML($mData['ojt_entries'], h($mData['label'])); endif; ?>
      </div>
    <?php endforeach; ?>

    <?php // Overall summary for this student
    $ov = $sd['overall']; [$oh,$om] = hoursToHM($ov['total_hours']); ?>
    <div class="overall-summary">
      <h4>📊 Overall OJT Summary — <?php echo h($u['full_name']); ?></h4>
      <table class="summary-table">
        <tr>
          <td class="lbl">Present Days</td><td><?php echo $ov['present_days']; ?></td>
          <td class="lbl">Absent Days</td><td><?php echo $ov['absent_days']; ?></td>
          <td class="lbl">Late Days</td><td><?php echo $ov['late_days']; ?></td>
        </tr>
        <tr>
          <td class="lbl">Excused Days</td><td><?php echo $ov['excused_days']; ?></td>
          <td class="lbl">Holiday Days</td><td><?php echo $ov['holiday_days']; ?></td>
          <td class="lbl">Working Days</td><td><?php echo $ov['total_days']; ?></td>
        </tr>
        <tr>
          <td class="lbl">Total Hours</td>
          <td colspan="5"><?php echo "{$oh}h " . str_pad($om,2,'0',STR_PAD_LEFT) . "m"; ?></td>
        </tr>
      </table>
    </div>

  <?php else: // single month
    $dtr = $sd['dtr']; $s = $sd['summary']; $tH=0; $tM=0; ?>
    <table class="dtr-table">
      <thead>
        <tr>
          <th rowspan="2">Day</th><th colspan="2">A.M.</th><th colspan="2">P.M.</th>
          <th colspan="2">Undertime</th><th rowspan="2">Status</th>
        </tr>
        <tr><th>Check In</th><th>Lunch Out</th><th>Lunch In</th><th>Check Out</th><th>Hours</th><th>Mins</th></tr>
      </thead>
      <tbody>
        <?php echo dtrRows($dtr, $tH, $tM); ?>
        <?php $tH += intdiv($tM,60); $tM = $tM%60; ?>
        <tr class="total-row">
          <td colspan="5" style="text-align:right;padding-right:8px;">TOTAL</td>
          <td><?php echo $tH; ?></td><td><?php echo str_pad($tM,2,'0',STR_PAD_LEFT); ?></td><td></td>
        </tr>
      </tbody>
    </table>
    <div class="month-summary">
      <?php foreach (['Present'=>'present_days','Absent'=>'absent_days','Late'=>'late_days','Excused'=>'excused_days','Holiday'=>'holiday_days','Working Days'=>'total_days','Total Hours'=>'formatted_hours'] as $lbl=>$k): ?>
      <div class="ms-item"><div class="ms-lbl"><?php echo $lbl; ?></div><div class="ms-val"><?php echo h((string)($s[$k]??0)); ?></div></div>
      <?php endforeach; ?>
    </div>
    <?php if ($include_entries && !empty($sd['ojt_entries'])): echo ojtEntriesHTML($sd['ojt_entries'], h($sd['periodText'])); endif; ?>
  <?php endif; ?>

  <p class="cert">I certify on my honor that the above is a true and correct report of the hours of work performed, record of which was made daily at the time of arrival and departure from office.</p>
  <div class="sig-row">
    <div class="sig-block"><div class="line"></div><div class="name"><?php echo h($u['full_name']); ?></div><div class="role">OJT Student</div></div>
    <div class="sig-block"><p style="font-size:8.5pt;margin-bottom:22px;">VERIFIED as to the prescribed office hours:</p><div class="line"></div><div class="name">In Charge</div><div class="role">Supervisor / HR</div></div>
  </div>
</div>
<?php endforeach; ?>
</body>
</html>
    <?php
    exit;
}

// helper — render dtr rows, accumulating hours/mins
function dtrRows($dtr, &$tH, &$tM) {
    $out = '';
    foreach ($dtr as $dayNum => $rec) {
        $isWeekend   = $rec['status'] === 'weekend';
        $isFuture    = $rec['status'] === 'future';
        $isHoliday   = $rec['status'] === 'holiday';
        $isSuspended = $rec['status'] === 'suspended';
        $isBlank     = $rec['status'] === 'absent' && empty($rec['check_in']);
        $isNoTimes   = $isWeekend || $isFuture || $isHoliday || $isSuspended || $isBlank;
        $rowClass    = $isWeekend ? 'weekend' : (($isFuture || $isBlank) ? 'future' : '');
        [$hrs, $mins] = hoursToHM($rec['hours']);
        if (!$isNoTimes) { $tH += (int)$hrs; $tM += (int)$mins; }
        $statusLabel = $isWeekend ? 'REST DAY' : ($isHoliday ? 'HOLIDAY' : ($isSuspended ? 'SUSPENDED' : (($isFuture||$isBlank) ? '' : strtoupper($rec['status']))));
        $out .= '<tr' . ($rowClass ? ' class="' . $rowClass . '"' : '') . '>';
        $out .= '<td>' . h($dayNum . ' ' . substr($rec['day'],0,3)) . '</td>';
        $out .= '<td>' . ($isNoTimes ? '' : ($rec['check_in']  ? fmtTime($rec['check_in'])  : '-')) . '</td>';
        $out .= '<td>' . ($isNoTimes ? '' : ($rec['lunch_out'] ? fmtTime($rec['lunch_out']) : '-')) . '</td>';
        $out .= '<td>' . ($isNoTimes ? '' : ($rec['lunch_in']  ? fmtTime($rec['lunch_in'])  : '-')) . '</td>';
        $out .= '<td>' . ($isNoTimes ? '' : ($rec['check_out'] ? fmtTime($rec['check_out']) : '-')) . '</td>';
        $out .= '<td>' . (($isNoTimes || $rec['hours'] <= 0) ? '' : $hrs)  . '</td>';
        $out .= '<td>' . (($isNoTimes || $rec['hours'] <= 0) ? '' : $mins) . '</td>';
        $out .= '<td>' . $statusLabel . '</td>';
        $out .= '</tr>';
    }
    return $out;
}

// ─────────────────────────────────────────────────────────────────────────────
// HTML all-months output — each month separated cleanly, page-break between
// ─────────────────────────────────────────────────────────────────────────────
function outputHTMLPDFAllMonths($user, $allMonthsData, $progress, $include_progress, $periodText, $include_entries) {
    header('Content-Type: text/html; charset=UTF-8');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Daily Time Record</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: Arial, sans-serif; font-size: 10pt; color: #000; background: #fff; }
  @page { margin: 12mm; size: auto; }
  @media print {
    .no-print { display: none !important; }
    .month-block { page-break-after: always; }
    .month-block:last-child { page-break-after: avoid; }
    body { margin: 0; }
    .cover-page, .month-block, .overall-summary {
      width: 100% !important;
      margin: 0 !important;
      padding: 4px 0 !important;
    }
  }
  .no-print { text-align: center; padding: 16px; background: #f5f5f5; border-bottom: 1px solid #ddd; }
  .no-print button { padding: 10px 24px; margin: 0 6px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600; }
  .btn-print { background: #2c3e50; color: #fff; }
  .btn-close  { background: #ccc; color: #333; }

  .cover-page { width: 750px; margin: 0 auto; padding: 30px 20px 10px; }
  .month-block { width: 750px; margin: 0 auto; padding: 10px 20px 20px; }

  .dtr-title { text-align: center; margin-bottom: 8px; }
  .dtr-title h2 { font-size: 16pt; font-weight: 700; letter-spacing: 1px; }
  .dtr-title p  { font-size: 10pt; }
  .dtr-title .ooo { letter-spacing: 4px; font-size: 9pt; color: #555; }

  .month-heading { background: #2c3e50; color: #fff; padding: 8px 14px; font-size: 13pt;
                   font-weight: 700; border-radius: 4px 4px 0 0; margin-bottom: 0; }

  .info-table { width: 100%; border-collapse: collapse; margin: 10px 0; }
  .info-table td { padding: 3px 6px; font-size: 9.5pt; }
  .info-table .lbl { font-weight: 700; width: 110px; }
  .info-table .val { border-bottom: 1px solid #555; min-width: 160px; }

  .progress-box { border: 1px solid #999; padding: 8px 12px; margin: 10px 0; font-size: 9pt; }
  .progress-box strong { display: inline-block; width: 140px; }
  .progress-bar-wrap { background: #e0e0e0; height: 8px; border-radius: 4px; margin: 6px 0; }
  .progress-bar-fill  { background: #27ae60; height: 8px; border-radius: 4px; }

  .dtr-table { width: 100%; border-collapse: collapse; margin-top: 0; font-size: 9pt; }
  .dtr-table th, .dtr-table td { border: 1px solid #555; padding: 3px 4px; text-align: center; }
  .dtr-table thead { background: #2c3e50; color: #fff; }
  .dtr-table thead th { font-weight: 700; font-size: 8.5pt; }
  .dtr-table th.group { background: #3d5166; }
  .dtr-table tbody tr:nth-child(even) { background: #f5f5f5; }
  .dtr-table tbody tr.weekend td { color: #888; background: #fafafa; }
  .dtr-table tbody tr.future  td { color: #ccc; background: #fafafa; }
  .dtr-table tbody tr.total-row td { font-weight: 700; background: #e0e0e0; }

  .month-summary { display: flex; gap: 0; margin-top: 6px; flex-wrap: wrap; }
  .ms-item { flex: 1; min-width: 100px; border: 1px solid #ddd; padding: 6px 8px; background: #f8f9fa; }
  .ms-lbl  { font-size: 8pt; color: #777; text-transform: uppercase; }
  .ms-val  { font-size: 14pt; font-weight: 700; color: #2c3e50; }

  .overall-summary { margin: 0 auto; width: 750px; padding: 20px; }
  .summary-table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 9.5pt; }
  .summary-table td { padding: 4px 8px; border: 1px solid #ccc; }
  .summary-table .lbl { font-weight: 700; background: #ecf0f1; width: 50%; }

  .cert { margin-top: 20px; font-size: 9pt; font-style: italic; line-height: 1.5; }
  .sig-row { display: flex; gap: 40px; margin-top: 24px; }
  .sig-block { flex: 1; text-align: center; }
  .sig-block .line { border-top: 1px solid #555; margin-bottom: 4px; }
  .sig-block .name { font-weight: 700; font-size: 9.5pt; }
  .sig-block .role { font-size: 8.5pt; color: #555; }
  .divider { border: none; border-top: 2px dashed #ccc; margin: 20px 0; }
  <?php echo ojtEntriesCSS(); ?>
</style>
</head>
<body>
<div class="no-print">
  <button class="btn-print" onclick="window.print()">🖨 Print / Save as PDF</button>
  <button class="btn-close"  onclick="window.close()">✕ Close</button>
  <span style="margin-left:16px;color:#555;font-size:12px;">Each month prints on a separate page</span>
</div>

<!-- Cover / header info (shows once) -->
<div class="cover-page">
  <div class="dtr-title">
    <h2>DAILY TIME RECORD</h2>
    <p>OBX Solution Technology</p>
    <p class="ooo">----oOo----</p>
  </div>
  <table class="info-table">
    <tr>
      <td class="lbl">Name:</td>
      <td class="val"><?php echo h($user['full_name']); ?></td>
      <td width="20"></td>
      <td class="lbl">Period:</td>
      <td class="val"><?php echo h($periodText); ?></td>
    </tr>
    <tr>
      <td class="lbl">Department:</td>
      <td class="val"><?php echo h($user['department_name']); ?></td>
      <td></td>
      <td class="lbl">Company:</td>
      <td class="val"><?php echo h($user['company'] ?? 'N/A'); ?></td>
    </tr>
    <tr>
      <td class="lbl">Position:</td>
      <td class="val"><?php echo h($user['position'] ?? 'N/A'); ?></td>
      <td></td>
      <td class="lbl">Student ID:</td>
      <td class="val"><?php echo h($user['student_id'] ?? 'N/A'); ?></td>
    </tr>
  </table>

  <?php if ($include_progress): ?>
  <div class="progress-box">
    <strong>Completed Hours:</strong> <?php echo $progress['formatted_completed']; ?> &nbsp;&nbsp;
    <strong>Required:</strong> <?php echo $progress['formatted_required']; ?> &nbsp;&nbsp;
    <strong>Remaining:</strong> <?php echo $progress['formatted_remaining']; ?> &nbsp;&nbsp;
    <strong>Progress:</strong> <?php echo $progress['progress_percentage']; ?>%
    <div class="progress-bar-wrap">
      <div class="progress-bar-fill" style="width:<?php echo $progress['progress_percentage']; ?>%"></div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php foreach ($allMonthsData as $mData):
    $dtr = $mData['dtr']; $s = $mData['summary']; $label = $mData['label'];
    $totalH = 0; $totalM = 0;
?>
<div class="month-block">
  <div class="month-heading">📅 <?php echo h($label); ?></div>
  <table class="dtr-table">
    <thead>
      <tr>
        <th rowspan="2">Day</th>
        <th colspan="2" class="group">A.M.</th>
        <th colspan="2" class="group">P.M.</th>
        <th colspan="2" class="group">Undertime</th>
        <th rowspan="2">Status</th>
      </tr>
      <tr>
        <th>Check In</th><th>Lunch Out</th>
        <th>Lunch In</th><th>Check Out</th>
        <th>Hours</th><th>Minutes</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($dtr as $dayNum => $rec):
        $isWeekend   = $rec['status'] === 'weekend';
        $isFuture    = $rec['status'] === 'future';
        $isNoRecord  = $rec['status'] === 'no_record';
        $isHoliday   = $rec['status'] === 'holiday';
        $isSuspended = $rec['status'] === 'suspended';
        $isBlank     = ($rec['status'] === 'absent' && empty($rec['check_in'])) || $isNoRecord;
        $isNoTimes   = $isWeekend || $isFuture || $isHoliday || $isSuspended || $isBlank;
        $rowClass    = $isWeekend ? 'weekend' : (($isFuture || $isBlank) ? 'future' : '');
        [$hrs, $mins] = hoursToHM($rec['hours']);
        if (!$isNoTimes) { $totalH += (int)$hrs; $totalM += (int)$mins; }
    ?>
      <tr class="<?php echo $rowClass; ?>">
        <td><?php echo $dayNum . ' ' . substr($rec['day'], 0, 3); ?></td>
        <td><?php echo $isNoTimes ? '' : ($rec['check_in']  ? fmtTime($rec['check_in'])  : '-'); ?></td>
        <td><?php echo $isNoTimes ? '' : ($rec['lunch_out'] ? fmtTime($rec['lunch_out']) : '-'); ?></td>
        <td><?php echo $isNoTimes ? '' : ($rec['lunch_in']  ? fmtTime($rec['lunch_in'])  : '-'); ?></td>
        <td><?php echo $isNoTimes ? '' : ($rec['check_out'] ? fmtTime($rec['check_out']) : '-'); ?></td>
        <td><?php echo ($isNoTimes || $rec['hours'] <= 0) ? '' : $hrs; ?></td>
        <td><?php echo ($isNoTimes || $rec['hours'] <= 0) ? '' : $mins; ?></td>
        <td><?php
            if ($isWeekend)              echo 'REST DAY';
            elseif ($isHoliday)          echo 'HOLIDAY';
            elseif ($isSuspended)        echo 'SUSPENDED';
            elseif ($isFuture || $isBlank) echo '';
            else                         echo strtoupper($rec['status']);
        ?></td>
      </tr>
    <?php endforeach;
    $totalH += intdiv($totalM, 60); $totalM = $totalM % 60;
    ?>
      <tr class="total-row">
        <td colspan="5" style="text-align:right;padding-right:10px;">TOTAL</td>
        <td><?php echo $totalH; ?></td>
        <td><?php echo str_pad($totalM, 2, '0', STR_PAD_LEFT); ?></td>
        <td></td>
      </tr>
    </tbody>
  </table>

  <!-- Per-month summary chips -->
  <div class="month-summary">
    <?php foreach ([
        'Present'      => $s['present_days'],
        'Absent'       => $s['absent_days'],
        'Late'         => $s['late_days'],
        'Excused'      => $s['excused_days'],
        'Holiday'      => $s['holiday_days'],
        'Working Days' => $s['total_days'],
        'Total Hours'  => $s['formatted_hours'],
    ] as $lbl => $val): ?>
    <div class="ms-item">
      <div class="ms-lbl"><?php echo $lbl; ?></div>
      <div class="ms-val"><?php echo $val; ?></div>
    </div>
    <?php endforeach; ?>
  </div>

</div>
<?php endforeach; ?>

<!-- Overall summary + signature (last page) -->
<div class="overall-summary">
  <hr class="divider">
  <strong style="font-size:11pt;">OVERALL SUMMARY — Full OJT Period</strong>
  <?php
  $overall = array_reduce($allMonthsData, function($carry, $m) {
      foreach (['total_hours','present_days','absent_days','late_days','excused_days','holiday_days','suspended_days','total_days'] as $k) {
          $carry[$k] = ($carry[$k] ?? 0) + ($m['summary'][$k] ?? 0);
      }
      return $carry;
  }, []);
  ?>
  <table class="summary-table" style="margin-top:10px;">
    <tr><td class="lbl">Present Days</td><td><?php echo $overall['present_days']; ?></td>
        <td class="lbl">Absent Days</td><td><?php echo $overall['absent_days']; ?></td></tr>
    <tr><td class="lbl">Late Days</td><td><?php echo $overall['late_days']; ?></td>
        <td class="lbl">Excused Days</td><td><?php echo $overall['excused_days']; ?></td></tr>
    <tr><td class="lbl">Holiday Days</td><td><?php echo $overall['holiday_days']; ?></td>
        <td class="lbl">Total Working Days</td><td><?php echo $overall['total_days']; ?></td></tr>
    <tr><td class="lbl">Total Hours</td>
        <td colspan="3"><?php
          $h = (int)floor($overall['total_hours']);
          $m = (int)round(($overall['total_hours'] - $h) * 60);
          echo sprintf('%dh %02dm', $h, $m);
        ?></td></tr>
  </table>

  <p class="cert">I certify on my honor that the above is a true and correct report of the hours of work
  performed, record of which was made daily at the time of arrival and departure from office.</p>
  <div class="sig-row">
    <div class="sig-block">
      <br><br><div class="line"></div>
      <div class="name"><?php echo h($user['full_name']); ?></div>
      <div class="role">OJT Student</div>
    </div>
    <div class="sig-block">
      <br><br>
      <div class="line"></div>
      <div class="name">Jolito Rico</div>
      <div class="role">Supervisor / HR</div>
    </div>
  </div>
</div>

<?php if ($include_entries): ?>
<?php
// Collect all OJT entries across all months
$hasAnyEntries = false;
foreach ($allMonthsData as $mData) {
    if (!empty($mData['ojt_entries'])) { $hasAnyEntries = true; break; }
}
?>
<?php if ($hasAnyEntries): ?>
<div class="overall-summary" style="margin-top:0;page-break-before:always;">
  <div style="background:#1a2942;color:#fff;padding:10px 16px;font-size:13pt;font-weight:700;border-radius:4px 4px 0 0;margin-bottom:0;">
    &#128211; OJT Journal Entries — Full OJT Period
  </div>
  <?php foreach ($allMonthsData as $mData): ?>
    <?php if (!empty($mData['ojt_entries'])): ?>
      <?php echo ojtEntriesHTML($mData['ojt_entries'], h($mData['label'])); ?>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>

</body>
</html>
<?php
}

// ─────────────────────────────────────────────────────────────────────────────
// TCPDF all-months version
// ─────────────────────────────────────────────────────────────────────────────
function outputTCPDFAllMonths($user, $allMonthsData, $progress, $include_progress, $periodText, $include_entries = false) {
    $pdf = new TCPDF('P', 'mm', 'LETTER', true, 'UTF-8');
    $pdf->SetCreator('Bench OJT Journey');
    $pdf->SetAuthor('Admin');
    $pdf->SetTitle('Daily Time Record – ' . $user['full_name']);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 15);
    $W = [12, 22, 22, 22, 22, 14, 16, 18];

    foreach ($allMonthsData as $idx => $mData) {
        $pdf->AddPage();
        $dtr = $mData['dtr']; $s = $mData['summary']; $label = $mData['label'];

        // Title (only first page)
        if ($idx === 0) {
            $pdf->SetFont('helvetica', 'B', 16);
            $pdf->Cell(0, 8, 'DAILY TIME RECORD', 0, 1, 'C');
            $pdf->SetFont('helvetica', '', 10);
            $pdf->Cell(0, 5, 'OBX Solution Technology', 0, 1, 'C');
            $pdf->Cell(0, 5, '----oOo----', 0, 1, 'C');
            $pdf->Ln(2);
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(30, 6, 'Name:', 0, 0);
            $pdf->SetFont('helvetica', '', 10);
            $pdf->Cell(80, 6, $user['full_name'], 'B', 0);
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(25, 6, 'Period:', 0, 0);
            $pdf->SetFont('helvetica', '', 10);
            $pdf->Cell(0, 6, $periodText, 'B', 1);
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(30, 6, 'Department:', 0, 0);
            $pdf->SetFont('helvetica', '', 10);
            $pdf->Cell(80, 6, $user['department_name'], 'B', 0);
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(25, 6, 'Company:', 0, 0);
            $pdf->SetFont('helvetica', '', 10);
            $pdf->Cell(0, 6, $user['company'] ?? 'N/A', 'B', 1);
            if ($include_progress) {
                $pdf->Ln(2);
                $pdf->SetFont('helvetica', '', 9);
                $pTxt = "Completed: {$progress['formatted_completed']}  |  Required: {$progress['formatted_required']}  |  Remaining: {$progress['formatted_remaining']}  |  Progress: {$progress['progress_percentage']}%";
                $pdf->MultiCell(0, 5, $pTxt, 1, 'L');
            }
            $pdf->Ln(3);
        }

        // Month heading band
        $pdf->SetFillColor(44, 62, 80);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 7, '  ' . $label, 1, 1, 'L', true);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('helvetica', '', 8);

        // Table header
        $pdf->SetFillColor(44, 62, 80);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell($W[0], 6, 'Day',    1, 0, 'C', true);
        $pdf->Cell($W[1]+$W[2], 6, 'A.M.', 1, 0, 'C', true);
        $pdf->Cell($W[3]+$W[4], 6, 'P.M.', 1, 0, 'C', true);
        $pdf->Cell($W[5]+$W[6], 6, 'Undertime', 1, 0, 'C', true);
        $pdf->Cell($W[7], 6, 'Status', 1, 1, 'C', true);
        $pdf->Cell($W[0], 5, '',          1, 0, 'C', true);
        $pdf->Cell($W[1], 5, 'Check In',  1, 0, 'C', true);
        $pdf->Cell($W[2], 5, 'Lunch Out', 1, 0, 'C', true);
        $pdf->Cell($W[3], 5, 'Lunch In',  1, 0, 'C', true);
        $pdf->Cell($W[4], 5, 'Check Out', 1, 0, 'C', true);
        $pdf->Cell($W[5], 5, 'Hours',     1, 0, 'C', true);
        $pdf->Cell($W[6], 5, 'Minutes',   1, 0, 'C', true);
        $pdf->Cell($W[7], 5, '',          1, 1, 'C', true);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('helvetica', '', 8);

        $alt = false; $totalH = 0; $totalM = 0;
        foreach ($dtr as $dayNum => $rec) {
            $isWeekend   = $rec['status'] === 'weekend';
            $isFuture    = $rec['status'] === 'future';
            $isNoRecord  = $rec['status'] === 'no_record';
            $isHoliday   = $rec['status'] === 'holiday';
            $isSuspended = $rec['status'] === 'suspended';
            $isBlank     = ($rec['status'] === 'absent' && empty($rec['check_in'])) || $isNoRecord;
            $isNoTimes   = $isWeekend || $isFuture || $isHoliday || $isSuspended || $isBlank;
            if ($alt) $pdf->SetFillColor(248, 249, 250); else $pdf->SetFillColor(255, 255, 255);
            $alt = !$alt;
            [$hrs, $mins] = hoursToHM($rec['hours']);
            if (!$isNoTimes) { $totalH += (int)$hrs; $totalM += (int)$mins; }
            $statusLabel = $isWeekend ? 'REST DAY' : ($isHoliday ? 'HOLIDAY' : ($isSuspended ? 'SUSPENDED' : (($isFuture || $isBlank) ? '' : strtoupper($rec['status']))));
            $pdf->Cell($W[0], 5, $dayNum . ' ' . substr($rec['day'], 0, 3), 1, 0, 'C', true);
            $pdf->Cell($W[1], 5, $isNoTimes ? '' : ($rec['check_in']  ? fmtTimePDF($rec['check_in'])  : '-'), 1, 0, 'C', true);
            $pdf->Cell($W[2], 5, $isNoTimes ? '' : ($rec['lunch_out'] ? fmtTimePDF($rec['lunch_out']) : '-'), 1, 0, 'C', true);
            $pdf->Cell($W[3], 5, $isNoTimes ? '' : ($rec['lunch_in']  ? fmtTimePDF($rec['lunch_in'])  : '-'), 1, 0, 'C', true);
            $pdf->Cell($W[4], 5, $isNoTimes ? '' : ($rec['check_out'] ? fmtTimePDF($rec['check_out']) : '-'), 1, 0, 'C', true);
            $pdf->Cell($W[5], 5, ($isNoTimes || $rec['hours'] <= 0) ? '' : $hrs,  1, 0, 'C', true);
            $pdf->Cell($W[6], 5, ($isNoTimes || $rec['hours'] <= 0) ? '' : $mins, 1, 0, 'C', true);
            $pdf->Cell($W[7], 5, $statusLabel, 1, 1, 'C', true);
        }
        $totalH += intdiv($totalM, 60); $totalM = $totalM % 60;
        $pdf->SetFillColor(220, 220, 220);
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(array_sum(array_slice($W,0,5)), 5, 'TOTAL', 1, 0, 'R', true);
        $pdf->Cell($W[5], 5, $totalH, 1, 0, 'C', true);
        $pdf->Cell($W[6], 5, str_pad($totalM, 2, '0', STR_PAD_LEFT), 1, 0, 'C', true);
        $pdf->Cell($W[7], 5, '', 1, 1, 'C', true);

        // Month summary
        $pdf->Ln(3);
        $pdf->SetFont('helvetica', '', 8);
        $sw = 30;
        $pairs = [
            'Present' => $s['present_days'], 'Absent' => $s['absent_days'],
            'Late' => $s['late_days'], 'Excused' => $s['excused_days'],
            'Holiday' => $s['holiday_days'], 'Working Days' => $s['total_days'],
            'Total Hours' => $s['formatted_hours'],
        ];
        $pdf->SetFillColor(240, 240, 240);
        foreach ($pairs as $lbl => $val) {
            $pdf->SetFont('helvetica', 'B', 8); $pdf->Cell(35, 5, $lbl, 1, 0, 'L', true);
            $pdf->SetFont('helvetica', '', 8);  $pdf->Cell(20, 5, $val, 1, 0, 'C', true);
        }
        $pdf->Ln();

    }

    // Final page: overall summary + signature
    $pdf->AddPage();
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 8, 'OVERALL SUMMARY — Full OJT Period', 0, 1);
    $pdf->SetFont('helvetica', '', 9);
    $overall = array_reduce($allMonthsData, function($c, $m) {
        foreach (['total_hours','present_days','absent_days','late_days','excused_days','holiday_days','suspended_days','total_days'] as $k)
            $c[$k] = ($c[$k] ?? 0) + ($m['summary'][$k] ?? 0);
        return $c;
    }, []);
    $sw = 55;
    $rows = [
        ['Present Days', $overall['present_days'], 'Absent Days', $overall['absent_days']],
        ['Late Days', $overall['late_days'], 'Excused Days', $overall['excused_days']],
        ['Holiday Days', $overall['holiday_days'], 'Total Working Days', $overall['total_days']],
    ];
    foreach ($rows as $p) {
        $pdf->SetFont('helvetica', 'B', 9); $pdf->Cell($sw, 5, $p[0], 1, 0);
        $pdf->SetFont('helvetica', '', 9);  $pdf->Cell($sw, 5, $p[1], 1, 0, 'C');
        $pdf->SetFont('helvetica', 'B', 9); $pdf->Cell($sw, 5, $p[2], 1, 0);
        $pdf->SetFont('helvetica', '', 9);  $pdf->Cell(0, 5, $p[3], 1, 1, 'C');
    }
    $h = (int)floor($overall['total_hours']); $m = (int)round(($overall['total_hours'] - $h) * 60);
    $pdf->SetFont('helvetica', 'B', 9); $pdf->Cell($sw, 5, 'Total Hours', 1, 0);
    $pdf->SetFont('helvetica', '', 9);  $pdf->Cell(0, 5, sprintf('%dh %02dm', $h, $m), 1, 1, 'C');

    $pdf->Ln(8);
    $pdf->SetFont('helvetica', 'I', 8);
    $pdf->MultiCell(0, 5, 'I certify on my honor that the above is a true and correct report of the hours of work performed, record of which was made daily at the time of arrival and departure from office.');
    $pdf->Ln(14);
    $hw = 90;
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell($hw, 0, '_________________________________', 0, 0, 'C');
    $pdf->Cell(0,   0, '_________________________________', 0, 1, 'C');
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell($hw, 5, $user['full_name'], 0, 0, 'C');
    $pdf->Cell(0,   5, 'Jolito Rico', 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 8);
    $pdf->Cell($hw, 5, 'OJT Student', 0, 0, 'C');
    $pdf->Cell(0,   5, 'Supervisor / HR', 0, 1, 'C');

    $filename = 'DTR_AllMonths_' . preg_replace('/[^a-zA-Z0-9]/', '_', $user['full_name']) . '_' . date('YmdHis') . '.pdf';

    // ── OJT Journal Entries — separate pages after signature ──────────────────
    if ($include_entries) {
        $hasAny = false;
        foreach ($allMonthsData as $mData) {
            if (!empty($mData['ojt_entries'])) { $hasAny = true; break; }
        }
        if ($hasAny) {
            $pdf->AddPage();
            $pdf->SetFillColor(26, 41, 66); $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell(0, 8, '  OJT Journal Entries — Full OJT Period', 1, 1, 'L', true);
            $pdf->SetTextColor(0, 0, 0);
            foreach ($allMonthsData as $mData) {
                if (empty($mData['ojt_entries'])) continue;
                // Month separator band
                $pdf->Ln(3);
                $pdf->SetFillColor(44, 62, 80); $pdf->SetTextColor(255, 255, 255);
                $pdf->SetFont('helvetica', 'B', 10);
                $pdf->Cell(0, 6, '  ' . $mData['label'], 1, 1, 'L', true);
                $pdf->SetTextColor(0, 0, 0);
                foreach ($mData['ojt_entries'] as $e) {
                    $pdf->SetFont('helvetica', 'B', 8.5);
                    $pdf->SetFillColor(238, 244, 255);
                    $dateStr = date('D, M j Y', strtotime($e['entry_date']));
                    $pdf->Cell(0, 6, '  ' . $dateStr . '  —  ' . $e['title'], 1, 1, 'L', true);
                    $pdf->SetFont('helvetica', '', 7.5);
                    $pdf->SetFillColor(255, 255, 255);
                    $pdf->MultiCell(0, 4.5, $e['description'], 'LR', 'L', true);
                    $meta = 'Status: ' . ucfirst($e['approval_status']);
                    if ($e['supervisor']) $meta .= '   Supervisor: ' . $e['supervisor'];
                    if ($e['skills'])     $meta .= '   Skills: ' . $e['skills'];
                    $meta .= '   Hours: ' . (int)$e['hours_spent'];
                    $pdf->SetFont('helvetica', 'I', 7);
                    $pdf->SetFillColor(248, 250, 252);
                    $pdf->Cell(0, 4.5, $meta, 'LRB', 1, 'L', true);
                }
            }
        }
    }

    $pdf->Output($filename, 'D');
}

// ─────────────────────────────────────────────────────────────────────────────
// HTML-based fallback (browser can print-to-PDF or save)
// ─────────────────────────────────────────────────────────────────────────────
function outputHTMLPDF($user, $dtr, $progress, $summary, $include_progress, $periodText, $ojt_entries = []) {
    $filename = 'DTR_' . preg_replace('/[^a-zA-Z0-9]/', '_', $user['full_name']) . '_' . date('YmdHis') . '.pdf';
    header('Content-Type: text/html; charset=UTF-8');
    // Note: we output HTML with print-optimized CSS; the browser/user saves as PDF
    // In production replace this with mPDF/TCPDF for true PDF bytes.
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Daily Time Record</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: Arial, sans-serif; font-size: 10pt; color: #000; background: #fff; }

  @page { margin: 12mm; size: auto; }
  @media print {
    .no-print { display: none !important; }
    body { margin: 0; }
    .page { width: 100% !important; margin: 0 !important; padding: 0 !important; }
  }

  .page { width: 750px; margin: 0 auto; padding: 20px; }
  .no-print { text-align: center; margin: 20px 0; }
  .no-print button {
    padding: 10px 24px; margin: 0 6px;
    border: none; border-radius: 4px; cursor: pointer;
    font-size: 13px; font-weight: 600;
  }
  .btn-print { background: #2c3e50; color: #fff; }
  .btn-close  { background: #ccc; color: #333; }

  /* ── DTR header ── */
  .dtr-title { text-align: center; margin-bottom: 6px; }
  .dtr-title h2 { font-size: 16pt; font-weight: 700; letter-spacing: 1px; }
  .dtr-title p  { font-size: 10pt; }
  .dtr-title .ooo { letter-spacing: 4px; font-size: 9pt; color: #555; }

  /* ── Info block ── */
  .info-table { width: 100%; border-collapse: collapse; margin: 12px 0; }
  .info-table td { padding: 3px 6px; font-size: 9.5pt; }
  .info-table .lbl { font-weight: 700; width: 110px; }
  .info-table .val { border-bottom: 1px solid #555; min-width: 160px; }

  /* ── Progress box ── */
  .progress-box { border: 1px solid #999; padding: 8px 12px; margin: 10px 0; font-size: 9pt; }
  .progress-box strong { display: inline-block; width: 140px; }
  .progress-bar-wrap { background: #e0e0e0; height: 8px; border-radius: 4px; margin: 6px 0; }
  .progress-bar-fill  { background: #27ae60; height: 8px; border-radius: 4px; }

  /* ── DTR table ── */
  .dtr-table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 9pt; }
  .dtr-table th, .dtr-table td {
    border: 1px solid #555; padding: 3px 4px; text-align: center;
  }
  .dtr-table thead { background: #2c3e50; color: #fff; }
  .dtr-table thead th { font-weight: 700; font-size: 8.5pt; }
  .dtr-table th.group { background: #3d5166; }
  .dtr-table tbody tr:nth-child(even) { background: #f5f5f5; }
  .dtr-table tbody tr.weekend td { color: #888; background: #fafafa; }
  .dtr-table tbody tr.future  td { color: #ccc; background: #fafafa; }
  .dtr-table tbody tr.total-row td { font-weight: 700; background: #e0e0e0; }

  /* ── Summary ── */
  .summary-table { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 9.5pt; }
  .summary-table td { padding: 4px 8px; border: 1px solid #ccc; }
  .summary-table .lbl { font-weight: 700; background: #ecf0f1; width: 50%; }

  /* ── Certification ── */
  .cert { margin-top: 20px; font-size: 9pt; font-style: italic; line-height: 1.5; }
  .sig-row { display: flex; gap: 40px; margin-top: 24px; }
  .sig-block { flex: 1; text-align: center; }
  .sig-block .line { border-top: 1px solid #555; margin-bottom: 4px; }
  .sig-block .name { font-weight: 700; font-size: 9.5pt; }
  .sig-block .role { font-size: 8.5pt; color: #555; }
  <?php echo ojtEntriesCSS(); ?>
</style>
</head>
<body>
<div class="no-print">
  <button class="btn-print" onclick="window.print()">🖨 Print / Save as PDF</button>
  <button class="btn-close"  onclick="window.close()">✕ Close</button>
</div>

<div class="page">

  <!-- TITLE -->
  <div class="dtr-title">
    <h2>DAILY TIME RECORD</h2>
    <p>OBX Solution Technology</p>
    <p class="ooo">----oOo----</p>
  </div>

  <!-- INFO -->
  <table class="info-table">
    <tr>
      <td class="lbl">Name:</td>
      <td class="val"><?php echo h($user['full_name']); ?></td>
      <td width="20"></td>
      <td class="lbl">For the month of:</td>
      <td class="val"><?php echo h($periodText); ?></td>
    </tr>
    <tr>
      <td class="lbl">Department:</td>
      <td class="val"><?php echo h($user['department_name']); ?></td>
      <td></td>
      <td class="lbl">Company:</td>
      <td class="val"><?php echo h($user['company'] ?? 'N/A'); ?></td>
    </tr>
    <tr>
      <td class="lbl">Position:</td>
      <td class="val"><?php echo h($user['position'] ?? 'N/A'); ?></td>
      <td></td>
      <td class="lbl">Student ID:</td>
      <td class="val"><?php echo h($user['student_id'] ?? 'N/A'); ?></td>
    </tr>
  </table>

  <!-- PROGRESS (optional) -->
  <?php if ($include_progress): ?>
  <div class="progress-box">
    <strong>Completed Hours:</strong> <?php echo $progress['formatted_completed']; ?> &nbsp;&nbsp;
    <strong>Required:</strong> <?php echo $progress['formatted_required']; ?> &nbsp;&nbsp;
    <strong>Remaining:</strong> <?php echo $progress['formatted_remaining']; ?> &nbsp;&nbsp;
    <strong>Progress:</strong> <?php echo $progress['progress_percentage']; ?>%
    <div class="progress-bar-wrap">
      <div class="progress-bar-fill" style="width:<?php echo $progress['progress_percentage']; ?>%"></div>
    </div>
  </div>
  <?php endif; ?>

  <!-- DTR TABLE -->
  <table class="dtr-table">
    <thead>
      <tr>
        <th rowspan="2">Day</th>
        <th colspan="2" class="group">A.M.</th>
        <th colspan="2" class="group">P.M.</th>
        <th colspan="2" class="group">Undertime</th>
        <th rowspan="2">Status</th>
      </tr>
      <tr>
        <th>Check In</th>
        <th>Lunch Out</th>
        <th>Lunch In</th>
        <th>Check Out</th>
        <th>Hours</th>
        <th>Minutes</th>
      </tr>
    </thead>
    <tbody>
    <?php
    $totalH = 0; $totalM = 0;
    foreach ($dtr as $dayNum => $rec):
        $isWeekend   = $rec['status'] === 'weekend';
        $isFuture    = $rec['status'] === 'future';
        $isHoliday   = $rec['status'] === 'holiday';
        $isSuspended = $rec['status'] === 'suspended';
        // Absent with no check_in = before OJT start date → render blank like future
        $isBlank     = $rec['status'] === 'absent' && empty($rec['check_in']);
        $isNoTimes   = $isWeekend || $isFuture || $isHoliday || $isSuspended || $isBlank;
        $rowClass    = $isWeekend ? 'weekend' : (($isFuture || $isBlank) ? 'future' : '');
        [$hrs, $mins] = hoursToHM($rec['hours']);
        if (!$isNoTimes) { $totalH += (int)$hrs; $totalM += (int)$mins; }
    ?>
      <tr class="<?php echo $rowClass; ?>">
        <td><?php echo $dayNum . ' ' . substr($rec['day'], 0, 3); ?></td>
        <td><?php echo $isNoTimes ? '' : ($rec['check_in']  ? fmtTime($rec['check_in'])  : '-'); ?></td>
        <td><?php echo $isNoTimes ? '' : ($rec['lunch_out'] ? fmtTime($rec['lunch_out']) : '-'); ?></td>
        <td><?php echo $isNoTimes ? '' : ($rec['lunch_in']  ? fmtTime($rec['lunch_in'])  : '-'); ?></td>
        <td><?php echo $isNoTimes ? '' : ($rec['check_out'] ? fmtTime($rec['check_out']) : '-'); ?></td>
        <td><?php echo ($isNoTimes || $rec['hours'] <= 0) ? '' : $hrs; ?></td>
        <td><?php echo ($isNoTimes || $rec['hours'] <= 0) ? '' : $mins; ?></td>
        <td><?php
            if ($isWeekend)              echo 'REST DAY';
            elseif ($isHoliday)          echo 'HOLIDAY';
            elseif ($isSuspended)        echo 'SUSPENDED';
            elseif ($isFuture || $isBlank) echo '';
            else                         echo strtoupper($rec['status']);
        ?></td>
      </tr>
    <?php endforeach;
    // Normalise totals
    $totalH += intdiv($totalM, 60);
    $totalM  = $totalM % 60;
    ?>
      <tr class="total-row">
        <td colspan="5" style="text-align:right; padding-right:10px;">TOTAL</td>
        <td><?php echo $totalH; ?></td>
        <td><?php echo str_pad($totalM, 2, '0', STR_PAD_LEFT); ?></td>
        <td></td>
      </tr>
    </tbody>
  </table>

  <!-- SUMMARY -->
  <table class="summary-table">
    <tr><td class="lbl">Present Days</td><td><?php echo $summary['present_days']; ?></td>
        <td class="lbl">Absent Days</td><td><?php echo $summary['absent_days']; ?></td></tr>
    <tr><td class="lbl">Late Days</td>   <td><?php echo $summary['late_days']; ?></td>
        <td class="lbl">Excused Days</td><td><?php echo $summary['excused_days']; ?></td></tr>
    <tr><td class="lbl">Total Working Days</td><td><?php echo $summary['total_days']; ?></td>
        <td class="lbl">Total Hours</td><td><?php echo $summary['formatted_hours']; ?></td></tr>
  </table>

  <!-- CERTIFICATION -->
  <p class="cert">
    I certify on my honor that the above is a true and correct report of the hours of work
    performed, record of which was made daily at the time of arrival and departure from office.
  </p>

  <div class="sig-row">
    <div class="sig-block">
      <br><br>
      <div class="line"></div>
      <div class="name"><?php echo h($user['full_name']); ?></div>
      <div class="role">OJT Student</div>
    </div>
    <div class="sig-block">
      <br><br>
      <div class="line"></div>
      <div class="name">Jolito Rico</div>
      <div class="role">Supervisor / HR</div>
    </div>
  </div>

</div><!-- /.page -->

<!-- OJT Journal Entries — separate section after signature -->
<?php if (!empty($ojt_entries)): ?>
<div class="page" style="page-break-before:always;">
  <div style="background:#1a2942;color:#fff;padding:10px 16px;font-size:13pt;font-weight:700;border-radius:4px 4px 0 0;">
    &#128211; OJT Journal Entries &mdash; <?php echo h($periodText); ?>
  </div>
  <?php echo ojtEntriesHTML($ojt_entries); ?>
</div>
<?php endif; ?>
</body>
</html>
<?php
}

// ─────────────────────────────────────────────────────────────────────────────
// TCPDF version (when library is available)
// ─────────────────────────────────────────────────────────────────────────────
function outputTCPDF($user, $dtr, $progress, $summary, $include_progress, $periodText, $ojt_entries = []) {
    $pdf = new TCPDF('P', 'mm', 'LETTER', true, 'UTF-8');
    $pdf->SetCreator('Bench OJT Journey');
    $pdf->SetAuthor('Admin');
    $pdf->SetTitle('Daily Time Record – ' . $user['full_name']);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->AddPage();
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 15);

    // Title
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 8, 'DAILY TIME RECORD', 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 5, 'OBX Solution Technology', 0, 1, 'C');
    $pdf->Cell(0, 5, '----oOo----', 0, 1, 'C');
    $pdf->Ln(3);

    // Info grid
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 6, 'Name:', 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(80, 6, $user['full_name'], 'B', 0);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(35, 6, 'Period:', 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 6, $periodText, 'B', 1);

    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 6, 'Department:', 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(80, 6, $user['department_name'], 'B', 0);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(35, 6, 'Company:', 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 6, $user['company'] ?? 'N/A', 'B', 1);

    $pdf->Ln(4);

    if ($include_progress) {
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(0, 5, 'OVERALL PROGRESS', 0, 1);
        $pdf->SetFont('helvetica', '', 9);
        $pTxt = "Completed: {$progress['formatted_completed']}  |  "
              . "Required: {$progress['formatted_required']}  |  "
              . "Remaining: {$progress['formatted_remaining']}  |  "
              . "Progress: {$progress['progress_percentage']}%";
        $pdf->MultiCell(0, 5, $pTxt, 1, 'L');
        $pdf->Ln(3);
    }

    // Table header row 1
    $pdf->SetFillColor(44, 62, 80);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 8);
    $W = [12, 22, 22, 22, 22, 14, 16, 18];
    $pdf->Cell($W[0], 6, 'Day',      1, 0, 'C', true);
    $pdf->Cell($W[1]+$W[2], 6, 'A.M.', 1, 0, 'C', true);
    $pdf->Cell($W[3]+$W[4], 6, 'P.M.', 1, 0, 'C', true);
    $pdf->Cell($W[5]+$W[6], 6, 'Undertime', 1, 0, 'C', true);
    $pdf->Cell($W[7], 6, 'Status',   1, 1, 'C', true);
    // Header row 2
    $pdf->Cell($W[0], 5, '',         1, 0, 'C', true);
    $pdf->Cell($W[1], 5, 'Check In', 1, 0, 'C', true);
    $pdf->Cell($W[2], 5, 'Lunch Out',1, 0, 'C', true);
    $pdf->Cell($W[3], 5, 'Lunch In', 1, 0, 'C', true);
    $pdf->Cell($W[4], 5, 'Check Out',1, 0, 'C', true);
    $pdf->Cell($W[5], 5, 'Hours',    1, 0, 'C', true);
    $pdf->Cell($W[6], 5, 'Minutes',  1, 0, 'C', true);
    $pdf->Cell($W[7], 5, '',         1, 1, 'C', true);

    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 8);

    $alt = false;
    $totalH = 0; $totalM = 0;
    foreach ($dtr as $dayNum => $rec) {
        $isWeekend   = $rec['status'] === 'weekend';
        $isFuture    = $rec['status'] === 'future';
        $isHoliday   = $rec['status'] === 'holiday';
        $isSuspended = $rec['status'] === 'suspended';
        $isBlank     = $rec['status'] === 'absent' && empty($rec['check_in']);
        $isNoTimes   = $isWeekend || $isFuture || $isHoliday || $isSuspended || $isBlank;
        if ($alt) $pdf->SetFillColor(248, 249, 250); else $pdf->SetFillColor(255, 255, 255);
        $alt = !$alt;
        [$hrs, $mins] = hoursToHM($rec['hours']);
        if (!$isNoTimes) { $totalH += (int)$hrs; $totalM += (int)$mins; }

        $statusLabel = $isWeekend ? 'REST DAY' : ($isHoliday ? 'HOLIDAY' : ($isSuspended ? 'SUSPENDED' : (($isFuture || $isBlank) ? '' : strtoupper($rec['status']))));
        $pdf->Cell($W[0], 5, $dayNum . ' ' . substr($rec['day'], 0, 3), 1, 0, 'C', true);
        $pdf->Cell($W[1], 5, $isNoTimes ? '' : ($rec['check_in']  ? fmtTimePDF($rec['check_in'])  : '-'), 1, 0, 'C', true);
        $pdf->Cell($W[2], 5, $isNoTimes ? '' : ($rec['lunch_out'] ? fmtTimePDF($rec['lunch_out']) : '-'), 1, 0, 'C', true);
        $pdf->Cell($W[3], 5, $isNoTimes ? '' : ($rec['lunch_in']  ? fmtTimePDF($rec['lunch_in'])  : '-'), 1, 0, 'C', true);
        $pdf->Cell($W[4], 5, $isNoTimes ? '' : ($rec['check_out'] ? fmtTimePDF($rec['check_out']) : '-'), 1, 0, 'C', true);
        $pdf->Cell($W[5], 5, ($isNoTimes || $rec['hours'] <= 0) ? '' : $hrs,  1, 0, 'C', true);
        $pdf->Cell($W[6], 5, ($isNoTimes || $rec['hours'] <= 0) ? '' : $mins, 1, 0, 'C', true);
        $pdf->Cell($W[7], 5, $statusLabel, 1, 1, 'C', true);
    }

    // Total row
    $totalH += intdiv($totalM, 60);
    $totalM   = $totalM % 60;
    $pdf->SetFillColor(220, 220, 220);
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->Cell($W[0]+$W[1]+$W[2]+$W[3]+$W[4], 5, 'TOTAL', 1, 0, 'R', true);
    $pdf->Cell($W[5], 5, $totalH, 1, 0, 'C', true);
    $pdf->Cell($W[6], 5, str_pad($totalM, 2, '0', STR_PAD_LEFT), 1, 0, 'C', true);
    $pdf->Cell($W[7], 5, '', 1, 1, 'C', true);

    $pdf->Ln(5);

    // Summary
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(0, 5, 'MONTHLY SUMMARY', 0, 1);
    $pdf->SetFont('helvetica', '', 9);
    $sw = 55;
    $pairs = [
        ['Present Days', $summary['present_days'], 'Absent Days', $summary['absent_days']],
        ['Late Days', $summary['late_days'], 'Excused Days', $summary['excused_days']],
        ['Total Working Days', $summary['total_days'], 'Total Hours', $summary['formatted_hours']],
    ];
    foreach ($pairs as $p) {
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell($sw, 5, $p[0], 1, 0);
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell($sw, 5, $p[1], 1, 0, 'C');
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell($sw, 5, $p[2], 1, 0);
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(0, 5, $p[3], 1, 1, 'C');
    }

    $pdf->Ln(6);
    $pdf->SetFont('helvetica', 'I', 8);
    $pdf->MultiCell(0, 5, 'I certify on my honor that the above is a true and correct report of the hours of work performed, record of which was made daily at the time of arrival and departure from office.');

    $pdf->Ln(14);
    $hw = 90;
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell($hw, 0, '_________________________________', 0, 0, 'C');
    $pdf->Cell(0,   0, '_________________________________', 0, 1, 'C');
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell($hw, 5, $user['full_name'], 0, 0, 'C');
    $pdf->Cell(0,   5, 'Jolito Rico', 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 8);
    $pdf->Cell($hw, 5, 'OJT Student', 0, 0, 'C');
    $pdf->Cell(0,   5, 'Supervisor / HR', 0, 1, 'C');

    // OJT Entries — separate section after signature
    if (!empty($ojt_entries)) {
        $pdf->AddPage();
        $pdf->SetFillColor(26, 41, 66); $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 8, '  OJT Journal Entries — ' . $periodText, 1, 1, 'L', true);
        $pdf->SetTextColor(0, 0, 0);
        foreach ($ojt_entries as $e) {
            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->SetFillColor(238, 244, 255);
            $dateStr = date('D, M j Y', strtotime($e['entry_date']));
            $pdf->Cell(0, 6, '  ' . $dateStr . '  —  ' . $e['title'], 1, 1, 'L', true);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->MultiCell(0, 5, $e['description'], 'LR', 'L', true);
            $meta = 'Status: ' . ucfirst($e['approval_status']);
            if ($e['supervisor']) $meta .= '   Supervisor: ' . $e['supervisor'];
            if ($e['skills'])     $meta .= '   Skills: ' . $e['skills'];
            $meta .= '   Hours: ' . (int)$e['hours_spent'];
            $pdf->SetFont('helvetica', 'I', 7.5);
            $pdf->SetFillColor(248, 250, 252);
            $pdf->Cell(0, 5, $meta, 'LRB', 1, 'L', true);
        }
    }

    $filename = 'DTR_' . preg_replace('/[^a-zA-Z0-9]/', '_', $user['full_name']) . '_' . date('YmdHis') . '.pdf';
    $pdf->Output($filename, 'D');
}

// Helpers
function h($s)         { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fmtTime($dt)  { return $dt ? date('h:i A', strtotime($dt)) : '-'; }
function fmtTimePDF($dt) { return $dt ? date('H:i', strtotime($dt)) : '-'; }
function hoursToHM($hours) {
    $h = (int)floor($hours);
    $m = (int)round(($hours - $h) * 60);
    return [$h, str_pad($m, 2, '0', STR_PAD_LEFT)];
}