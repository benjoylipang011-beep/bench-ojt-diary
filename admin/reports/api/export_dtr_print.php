<?php
// BENCH_OJT_JOURNEY/admin/reports/api/export_dtr_print.php
// Renders a clean, printer-friendly HTML page for the DTR.
// The browser's native Print dialog (Ctrl+P / Cmd+P) handles the actual printing.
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
// ALL STUDENTS MODE
// ─────────────────────────────────────────────────────────────────────────────
if ($all_students) {
    $usersResult = $conn->query("SELECT id FROM users WHERE role='student' ORDER BY name ASC");
    if (!$usersResult) die('DB error: ' . $conn->error);
    $userIds = array_column($usersResult->fetch_all(MYSQLI_ASSOC), 'id');

    $studentsData = [];
    foreach ($userIds as $uid) {
        $uid = (int)$uid;
        $u   = $report->getUserDetails($uid);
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
                $ojt_entries = [];
                if ($include_entries) {
                    $stmt = $conn->prepare("SELECT id,title,description,entry_date,hours_spent,supervisor,approval_status,skills FROM ojt_entries WHERE user_id=? AND MONTH(entry_date)=? AND YEAR(entry_date)=? ORDER BY entry_date ASC,id ASC");
                    $stmt->bind_param('iii',$uid,$curM,$curY); $stmt->execute();
                    $ojt_entries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
                }
                $summary = $report->getSummary($uid,$curM,$curY);
                $months[] = ['month'=>$curM,'year'=>$curY,'label'=>date('F Y',mktime(0,0,0,$curM,1,$curY)),
                             'dtr'=>$report->getDTRData($uid,$curM,$curY),'summary'=>$summary,'ojt_entries'=>$ojt_entries];
                foreach (['total_hours','present_days','absent_days','late_days','excused_days','holiday_days','suspended_days','total_days'] as $k)
                    $overall[$k] += $summary[$k] ?? 0;
                $curM++; if ($curM > 12) { $curM=1; $curY++; }
            }
            $studentsData[] = ['user'=>$u,'months'=>$months,'progress'=>$report->getUserProgress($uid),
                               'overall'=>$overall,'periodText'=>date('F j, Y',$startTs).' – '.date('F j, Y',$todayTs),'mode'=>'all_months'];
        } else {
            $ojt_entries = [];
            if ($include_entries) {
                $stmt = $conn->prepare("SELECT id,title,description,entry_date,hours_spent,supervisor,approval_status,skills FROM ojt_entries WHERE user_id=? AND MONTH(entry_date)=? AND YEAR(entry_date)=? ORDER BY entry_date ASC,id ASC");
                $stmt->bind_param('iii',$uid,$month,$year); $stmt->execute();
                $ojt_entries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
            }
            $studentsData[] = ['user'=>$u,'dtr'=>$report->getDTRData($uid,$month,$year),
                               'progress'=>$report->getUserProgress($uid),'summary'=>$report->getSummary($uid,$month,$year),
                               'ojt_entries'=>$ojt_entries,'periodText'=>date('F Y',mktime(0,0,0,$month,1,$year)),'mode'=>'single'];
        }
    }
    renderAllStudentsPrint($studentsData, $include_progress, $include_entries);
    exit;
}

$user   = $report->getUserDetails($user_id);
if (!$user) die('User not found');

// ── Collect data ──────────────────────────────────────────────────────────────
if ($all_months) {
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
            'ojt_entries' => [],
        ];
        $curM++; if ($curM > 12) { $curM = 1; $curY++; }
    }
    $progress   = $report->getUserProgress($user_id);
    $periodText = date('F j, Y', $startTs) . ' – ' . date('F j, Y', $todayTs);
    // Fetch OJT entries per month
    if ($include_entries) {
        foreach ($allMonthsData as &$mEntry) {
            $stmt = $conn->prepare("SELECT id, title, description, entry_date, hours_spent, supervisor, approval_status, skills FROM ojt_entries WHERE user_id = ? AND MONTH(entry_date) = ? AND YEAR(entry_date) = ? ORDER BY entry_date ASC, id ASC");
            $stmt->bind_param('iii', $user_id, $mEntry['month'], $mEntry['year']); $stmt->execute();
            $mEntry['ojt_entries'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
        }
        unset($mEntry);
    }
} else {
    $dtr        = $report->getDTRData($user_id, $month, $year, $week);
    $progress   = $report->getUserProgress($user_id);
    $summary    = $report->getSummary($user_id, $month, $year, $week);
    $ojt_entries = [];
    if ($include_entries) {
        $stmt = $conn->prepare("SELECT id, title, description, entry_date, hours_spent, supervisor, approval_status, skills FROM ojt_entries WHERE user_id = ? AND MONTH(entry_date) = ? AND YEAR(entry_date) = ? ORDER BY entry_date ASC, id ASC");
        $stmt->bind_param('iii', $user_id, $month, $year); $stmt->execute();
        $ojt_entries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
    }
    $monthName  = date('F', mktime(0, 0, 0, $month, 1));
    $periodText = $week ? "Week $week of $monthName $year" : "$monthName $year";
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function h($s)        { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fmtTime($dt) { return $dt ? date('h:i A', strtotime($dt)) : '-'; }
function hoursToHM($hours) {
    $h = (int)floor($hours);
    $m = (int)round(($hours - $h) * 60);
    return [$h, str_pad($m, 2, '0', STR_PAD_LEFT)];
}
function ojtEntriesCSS() { return '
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
'; }

function ojtEntriesHTML($entries, $label = '') {
    if (empty($entries)) return '';
    $totalHrs = array_sum(array_column($entries, 'hours_spent'));
    $out = '<div class="ojt-section">';
    $out .= '<div class="ojt-section-hdr">&#128211; OJT Journal Entries' . ($label ? " &mdash; $label" : '') . ' <span class="ojt-total-hrs">' . $totalHrs . '.0 hrs total</span></div>';
    foreach ($entries as $e) {
        $d   = strtotime($e['entry_date']);
        $sBg = $e['approval_status']==='approved' ? '#d4edda' : ($e['approval_status']==='rejected' ? '#f8d7da' : '#fff3cd');
        $sC  = $e['approval_status']==='approved' ? '#155724' : ($e['approval_status']==='rejected' ? '#721c24' : '#856404');
        $out .= '<div class="ojt-card">';
        $out .= '<div class="ojt-card-date"><div class="ojt-mon">'.strtoupper(date('M',$d)).'</div><div class="ojt-day">'.date('j',$d).'</div><div class="ojt-wday">'.date('D',$d).'</div></div>';
        $out .= '<div class="ojt-card-body"><div class="ojt-title">'.h($e['title']).'</div><div class="ojt-desc">'.h($e['description']).'</div>';
        $out .= '<div class="ojt-meta"><span class="ojt-badge" style="background:'.$sBg.';color:'.$sC.'">'.ucfirst($e['approval_status']).'</span>';
        if ($e['supervisor']) $out .= '<span class="ojt-badge ojt-supervisor">&#128100; '.h($e['supervisor']).'</span>';
        if ($e['skills'])     $out .= '<span class="ojt-badge ojt-skills">&#128295; '.h($e['skills']).'</span>';
        $out .= '</div></div><div class="ojt-card-hrs"><div class="ojt-hrs-num">'.((int)$e['hours_spent']).'</div><div class="ojt-hrs-lbl">hrs</div></div></div>';
    }
    $out .= '</div>'; return $out;
}

// ─────────────────────────────────────────────────────────────────────────────
// Render print view for ALL students — page-break between each student
// ─────────────────────────────────────────────────────────────────────────────
function renderAllStudentsPrint($studentsData, $include_progress, $include_entries) {
    header('Content-Type: text/html; charset=UTF-8');
    $genDate = date('F d, Y h:i A');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>All Students DTR Print</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: Arial, sans-serif; font-size: 10pt; color: #000; background: #fff; }

.no-print { text-align: center; padding: 14px; background: #f0f0f0; border-bottom: 2px solid #ccc; position: sticky; top: 0; z-index: 99; }
.no-print button { padding: 10px 28px; margin: 0 6px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 700; }
.btn-print { background: #2c3e50; color: #fff; }
.btn-close  { background: #bbb; color: #333; }

/* ── Page layout ── */
.page { width: 760px; margin: 20px auto; padding: 24px 20px; }
@media print {
    .no-print { display: none !important; }
    .page { width: 100%; margin: 0; padding: 12px; }
    .student-section { page-break-after: always; }
    .student-section:last-child { page-break-after: avoid; }
    .month-block { page-break-after: always; }
}

/* ── Student banner ── */
.student-banner { background: linear-gradient(135deg,#1a2942,#2c3e50); color:#fff; padding:14px 18px; border-radius:6px; margin-bottom:12px; }
.student-banner h2 { font-size:15pt; font-weight:800; margin-bottom:4px; }
.student-banner .meta { font-size:9pt; opacity:.85; display:flex; gap:16px; flex-wrap:wrap; margin-top:5px; }

/* ── Info table ── */
.info-table { width:100%; border-collapse:collapse; margin:10px 0; font-size:9.5pt; }
.info-table td { padding:3px 6px; }
.info-table .lbl { font-weight:700; width:110px; }
.info-table .val { border-bottom:1px solid #555; min-width:160px; }

/* ── Progress box ── */
.progress-box { border:1px solid #aaa; padding:8px 12px; margin:10px 0; font-size:9pt; background:#f9f9f9; border-radius:4px; }
.pbar-wrap { background:#e0e0e0; height:8px; border-radius:4px; margin:6px 0; }
.pbar-fill  { background:#27ae60; height:8px; border-radius:4px; }

/* ── Month heading ── */
.month-heading { background:#2c3e50; color:#fff; padding:7px 12px; font-size:12pt; font-weight:700; margin-bottom:0; border-radius:4px 4px 0 0; margin-top:14px; }

/* ── DTR table ── */
.dtr-table { width:100%; border-collapse:collapse; font-size:9pt; }
.dtr-table th, .dtr-table td { border:1px solid #555; padding:3px 5px; text-align:center; }
.dtr-table thead { background:#2c3e50; color:#fff; }
.dtr-table thead th { font-weight:700; font-size:8.5pt; }
.dtr-table th.group { background:#3d5166; }
.dtr-table tr.weekend td { color:#aaa; background:#f9f9f9; font-style:italic; }
.dtr-table tr.future  td { color:#ccc; background:#fafafa; }
.dtr-table tr.total-row { background:#ddd; font-weight:700; }

/* ── Month summary ── */
.month-summary { display:flex; flex-wrap:wrap; gap:6px; margin:8px 0 12px; }
.ms-item { background:#f0f4f8; border-left:3px solid #4facfe; padding:5px 10px; border-radius:3px; min-width:110px; }
.ms-lbl { font-size:8pt; color:#777; text-transform:uppercase; font-weight:700; }
.ms-val { font-size:14pt; font-weight:800; color:#2c3e50; }

/* ── Overall summary ── */
.overall-summary { background:#f0f7ee; border:1px solid #b2d8a8; padding:10px 14px; border-radius:4px; margin:14px 0; font-size:9pt; }
.overall-summary h4 { margin-bottom:8px; color:#2c3e50; font-size:11pt; }
.summary-table { width:100%; border-collapse:collapse; font-size:9pt; }
.summary-table td { padding:4px 8px; border:1px solid #ccc; }
.summary-table td.lbl { font-weight:700; background:#e6e6e6; }

.divider { border:none; border-top:4px solid #2c3e50; margin:0; }
.cert { font-style:italic; font-size:8.5pt; color:#555; margin:14px 0 10px; border-top:1px dashed #bbb; padding-top:10px; }
.sig-row { display:flex; justify-content:space-between; margin-top:10px; font-size:9pt; }
.sig-block { width:45%; text-align:center; }
.sig-block .line { border-bottom:1px solid #333; margin:22px 0 4px; }
.sig-block .name { font-weight:700; font-size:10pt; }
.sig-block .role { font-size:8pt; color:#666; }

<?php echo ojtEntriesCSS(); ?>
</style>
</head>
<body>

<div class="no-print">
    <button class="btn-print" onclick="window.print()">🖨 Print All Students</button>
    <button class="btn-close"  onclick="window.close()">✕ Close</button>
    <span style="font-size:12px;color:#555;margin-left:16px;">
        All Students DTR &nbsp;|&nbsp; Generated: <?php echo $genDate; ?> &nbsp;|&nbsp; <?php echo count($studentsData); ?> students
    </span>
</div>

<?php foreach ($studentsData as $idx => $sd):
    $u    = $sd['user'];
    $prog = $sd['progress'];
    $isFirst = ($idx === 0);
    ?>

<?php if (!$isFirst): ?><hr class="divider"><?php endif; ?>
<div class="student-section">
<div class="page">

  <!-- Student banner -->
  <div class="student-banner">
    <h2>DAILY TIME RECORD — <?php echo h($u['full_name']); ?></h2>
    <div class="meta">
      <span>📖 <?php echo h($u['department_name'] ?? $u['department'] ?? 'N/A'); ?></span>
      <span>🏢 <?php echo h($u['company'] ?? 'N/A'); ?></span>
      <span>💼 <?php echo h($u['position'] ?? 'N/A'); ?></span>
      <span>🪪 <?php echo h($u['student_id'] ?? 'N/A'); ?></span>
      <span>📅 <?php echo h($sd['periodText']); ?></span>
    </div>
  </div>

  <table class="info-table">
    <tr>
      <td class="lbl">Name:</td>       <td class="val"><?php echo h($u['full_name']); ?></td>
      <td width="20"></td>
      <td class="lbl">Email:</td>      <td class="val"><?php echo h($u['email'] ?? 'N/A'); ?></td>
    </tr>
    <tr>
      <td class="lbl">Department:</td> <td class="val"><?php echo h($u['department_name'] ?? $u['department'] ?? 'N/A'); ?></td>
      <td></td>
      <td class="lbl">Company:</td>    <td class="val"><?php echo h($u['company'] ?? 'N/A'); ?></td>
    </tr>
    <tr>
      <td class="lbl">Position:</td>   <td class="val"><?php echo h($u['position'] ?? 'N/A'); ?></td>
      <td></td>
      <td class="lbl">Student ID:</td> <td class="val"><?php echo h($u['student_id'] ?? 'N/A'); ?></td>
    </tr>
  </table>

  <?php if ($include_progress): ?>
  <div class="progress-box">
    <strong>Completed Hours:</strong> <?php echo h($prog['formatted_completed']); ?> &nbsp;&nbsp;
    <strong>Required:</strong> <?php echo h($prog['formatted_required']); ?> &nbsp;&nbsp;
    <strong>Remaining:</strong> <?php echo h($prog['formatted_remaining']); ?> &nbsp;&nbsp;
    <strong>Progress:</strong> <?php echo h($prog['progress_percentage']); ?>%
    <div class="pbar-wrap">
      <div class="pbar-fill" style="width:<?php echo min(100,(int)$prog['progress_percentage']); ?>%"></div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($sd['mode'] === 'all_months'): ?>

    <?php foreach ($sd['months'] as $mData):
        $tH=0; $tM=0;
        $rows = dtrTableRows($mData['dtr'], $tH, $tM);
        $tH  += intdiv($tM,60); $tM = $tM%60;
        $s    = $mData['summary'];
    ?>
    <div class="month-block">
      <div class="month-heading">📅 <?php echo h($mData['label']); ?></div>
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
            <th>Hours</th><th>Mins</th>
          </tr>
        </thead>
        <tbody>
          <?php echo $rows; ?>
          <tr class="total-row">
            <td colspan="5" style="text-align:right;padding-right:8px;">TOTAL</td>
            <td><?php echo $tH; ?></td>
            <td><?php echo str_pad($tM,2,'0',STR_PAD_LEFT); ?></td>
            <td></td>
          </tr>
        </tbody>
      </table>
      <div class="month-summary">
        <?php foreach (['Present'=>'present_days','Absent'=>'absent_days','Late'=>'late_days','Excused'=>'excused_days','Holiday'=>'holiday_days','Working Days'=>'total_days','Total Hours'=>'formatted_hours'] as $lbl=>$k): ?>
        <div class="ms-item">
          <div class="ms-lbl"><?php echo $lbl; ?></div>
          <div class="ms-val"><?php echo h((string)($s[$k]??0)); ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if ($include_entries && !empty($mData['ojt_entries'])): ?>
        <?php echo ojtEntriesHTML($mData['ojt_entries'], h($mData['label'])); ?>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <?php // Overall summary
    $ov = $sd['overall']; [$oh,$om] = hoursToHM($ov['total_hours']); ?>
    <div class="overall-summary">
      <h4>📊 Overall OJT Summary</h4>
      <table class="summary-table">
        <tr>
          <td class="lbl">Present Days</td><td><?php echo $ov['present_days']; ?></td>
          <td class="lbl">Absent Days</td> <td><?php echo $ov['absent_days']; ?></td>
          <td class="lbl">Late Days</td>   <td><?php echo $ov['late_days']; ?></td>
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
    $tH=0; $tM=0;
    $rows = dtrTableRows($sd['dtr'], $tH, $tM);
    $tH  += intdiv($tM,60); $tM = $tM%60;
    $s    = $sd['summary'];
    ?>
    <table class="dtr-table" style="margin-top:12px;">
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
          <th>Hours</th><th>Mins</th>
        </tr>
      </thead>
      <tbody>
        <?php echo $rows; ?>
        <tr class="total-row">
          <td colspan="5" style="text-align:right;padding-right:8px;">TOTAL</td>
          <td><?php echo $tH; ?></td>
          <td><?php echo str_pad($tM,2,'0',STR_PAD_LEFT); ?></td>
          <td></td>
        </tr>
      </tbody>
    </table>
    <div class="month-summary" style="margin-top:10px;">
      <?php foreach (['Present'=>'present_days','Absent'=>'absent_days','Late'=>'late_days','Excused'=>'excused_days','Holiday'=>'holiday_days','Working Days'=>'total_days','Total Hours'=>'formatted_hours'] as $lbl=>$k): ?>
      <div class="ms-item">
        <div class="ms-lbl"><?php echo $lbl; ?></div>
        <div class="ms-val"><?php echo h((string)($s[$k]??0)); ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if ($include_entries && !empty($sd['ojt_entries'])): ?>
      <?php echo ojtEntriesHTML($sd['ojt_entries'], h($sd['periodText'])); ?>
    <?php endif; ?>
  <?php endif; ?>

  <!-- Certification & signature -->
  <p class="cert">
    I certify on my honor that the above is a true and correct report of the hours of work performed,
    record of which was made daily at the time of arrival and departure from office.
  </p>
  <div class="sig-row">
    <div class="sig-block">
      <div class="line"></div>
      <div class="name"><?php echo h($u['full_name']); ?></div>
      <div class="role">OJT Student</div>
    </div>
    <div class="sig-block">
      <p style="font-size:8.5pt;margin-bottom:22px;">VERIFIED as to the prescribed office hours:</p>
      <div class="line"></div>
      <div class="name">In Charge</div>
      <div class="role">Supervisor / HR</div>
    </div>
  </div>

</div><!-- /.page -->
</div><!-- /.student-section -->

<?php endforeach; ?>
</body>
</html>
    <?php
    exit;
}

function dtrTableRows($dtr, &$totalH, &$totalM) {
    $out = '';
    foreach ($dtr as $dayNum => $rec) {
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
        $statusLabel = '';
        if ($isWeekend)             $statusLabel = 'REST DAY';
        elseif ($isHoliday)         $statusLabel = 'HOLIDAY';
        elseif ($isSuspended)       $statusLabel = 'SUSPENDED';
        elseif (!$isFuture && !$isBlank) $statusLabel = strtoupper($rec['status']);
        $out .= '<tr class="' . $rowClass . '">';
        $out .= '<td>' . h($dayNum . ' ' . substr($rec['day'], 0, 3)) . '</td>';
        $out .= '<td>' . ($isNoTimes ? '' : ($rec['check_in']  ? fmtTime($rec['check_in'])  : '-')) . '</td>';
        $out .= '<td>' . ($isNoTimes ? '' : ($rec['lunch_out'] ? fmtTime($rec['lunch_out']) : '-')) . '</td>';
        $out .= '<td>' . ($isNoTimes ? '' : ($rec['lunch_in']  ? fmtTime($rec['lunch_in'])  : '-')) . '</td>';
        $out .= '<td>' . ($isNoTimes ? '' : ($rec['check_out'] ? fmtTime($rec['check_out']) : '-')) . '</td>';
        $out .= '<td>' . (($isNoTimes || $rec['hours'] <= 0) ? '' : $hrs)  . '</td>';
        $out .= '<td>' . (($isNoTimes || $rec['hours'] <= 0) ? '' : $mins) . '</td>';
        $out .= '<td>' . h($statusLabel) . '</td>';
        $out .= '</tr>';
    }
    return $out;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>DTR Print – <?php echo h($user['full_name']); ?></title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: Arial, sans-serif; font-size: 10pt; color: #000; background: #fff; }

/* ── Screen-only toolbar ── */
.no-print {
    text-align: center; padding: 14px; background: #f0f0f0;
    border-bottom: 2px solid #ccc; position: sticky; top: 0; z-index: 99;
}
.no-print button {
    padding: 10px 28px; margin: 0 6px; border: none; border-radius: 4px;
    cursor: pointer; font-size: 13px; font-weight: 700;
}
.btn-print { background: #2c3e50; color: #fff; }
.btn-close  { background: #bbb; color: #333; }
@media print { .no-print { display: none !important; } }

/* ── Page layout ── */
.page { width: 760px; margin: 20px auto; padding: 24px 20px; }
@media print {
    .page { width: 100%; margin: 0; padding: 12px; }
    .month-block { page-break-after: always; }
    .month-block:last-child { page-break-after: avoid; }
}

/* ── Header ── */
.dtr-header { text-align: center; margin-bottom: 12px; }
.dtr-header h2 { font-size: 16pt; font-weight: 700; letter-spacing: 1px; }
.dtr-header p  { font-size: 10pt; margin: 2px 0; }

/* ── Info table ── */
.info-table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 9.5pt; }
.info-table td { padding: 3px 6px; }
.info-table .lbl { font-weight: 700; width: 110px; white-space: nowrap; }
.info-table .val { border-bottom: 1px solid #555; min-width: 160px; }

/* ── Progress box ── */
.progress-box {
    border: 1px solid #aaa; padding: 8px 12px; margin: 10px 0;
    font-size: 9pt; background: #f9f9f9; border-radius: 4px;
}
.progress-box strong { display: inline-block; min-width: 130px; }
.pbar-wrap { background: #e0e0e0; height: 8px; border-radius: 4px; margin: 6px 0; }
.pbar-fill  { background: #27ae60; height: 8px; border-radius: 4px; }

/* ── Month heading ── */
.month-heading {
    background: #2c3e50; color: #fff; padding: 7px 12px;
    font-size: 12pt; font-weight: 700; margin-bottom: 0;
    border-radius: 4px 4px 0 0;
}

/* ── DTR table ── */
.dtr-table { width: 100%; border-collapse: collapse; font-size: 9pt; }
.dtr-table th, .dtr-table td { border: 1px solid #555; padding: 3px 5px; text-align: center; }
.dtr-table thead { background: #2c3e50; color: #fff; }
.dtr-table thead th { font-weight: 700; font-size: 8.5pt; }
.dtr-table th.group { background: #3d5166; }
.dtr-table tbody tr:nth-child(even) { background: #f5f5f5; }
.dtr-table tbody tr.weekend td { color: #888; background: #fafafa; font-style: italic; }
.dtr-table tbody tr.future  td { color: #bbb; background: #fafafa; }
.dtr-table tbody tr.total-row td { font-weight: 700; background: #e0e0e0; }

/* ── Month summary chips ── */
.month-summary { display: flex; flex-wrap: wrap; gap: 0; margin-top: 6px; }
.ms-item { flex: 1; min-width: 90px; border: 1px solid #ddd; padding: 5px 8px; background: #f8f9fa; }
.ms-lbl  { font-size: 7.5pt; color: #777; text-transform: uppercase; }
.ms-val  { font-size: 13pt; font-weight: 700; color: #2c3e50; }

/* ── Overall summary ── */
.summary-table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 9.5pt; }
.summary-table td { padding: 4px 8px; border: 1px solid #ccc; }
.summary-table .lbl { font-weight: 700; background: #ecf0f1; width: 50%; }

/* ── Signature ── */
.cert { margin-top: 20px; font-size: 9pt; font-style: italic; line-height: 1.5; }
.sig-row { display: flex; gap: 40px; margin-top: 28px; }
.sig-block { flex: 1; text-align: center; }
.sig-block .line { border-top: 1px solid #555; margin-bottom: 4px; }
.sig-block .name { font-weight: 700; font-size: 9.5pt; }
.sig-block .role { font-size: 8.5pt; color: #555; }
hr.divider { border: none; border-top: 2px dashed #bbb; margin: 20px 0; }
<?php echo ojtEntriesCSS(); ?>
</style>
</head>
<body>

<div class="no-print">
    <button class="btn-print" onclick="window.print()">🖨 Print</button>
    <button class="btn-close"  onclick="window.close()">✕ Close</button>
    <span style="margin-left:16px;color:#555;font-size:12px;">
        Use your browser's Print dialog to save as PDF or send to printer.
    </span>
</div>

<div class="page">

<?php if ($all_months): ?>

    <!-- ── All-months view ────────────────────────────────────────────────── -->
    <div class="dtr-header">
        <h2>DAILY TIME RECORD</h2>
        <p>OBX Solution Technology</p>
        <p>----oOo----</p>
    </div>

    <table class="info-table">
        <tr>
            <td class="lbl">Name:</td>     <td class="val"><?php echo h($user['full_name']); ?></td>
            <td width="20"></td>
            <td class="lbl">Period:</td>   <td class="val"><?php echo h($periodText); ?></td>
        </tr>
        <tr>
            <td class="lbl">Department:</td> <td class="val"><?php echo h($user['department_name'] ?? 'N/A'); ?></td>
            <td></td>
            <td class="lbl">Company:</td>  <td class="val"><?php echo h($user['company'] ?? 'N/A'); ?></td>
        </tr>
        <tr>
            <td class="lbl">Position:</td> <td class="val"><?php echo h($user['position'] ?? 'N/A'); ?></td>
            <td></td>
            <td class="lbl">Student ID:</td> <td class="val"><?php echo h($user['student_id'] ?? 'N/A'); ?></td>
        </tr>
    </table>

    <?php if ($include_progress): ?>
    <div class="progress-box">
        <strong>Completed Hours:</strong> <?php echo h($progress['formatted_completed']); ?> &nbsp;&nbsp;
        <strong>Required:</strong> <?php echo h($progress['formatted_required']); ?> &nbsp;&nbsp;
        <strong>Remaining:</strong> <?php echo h($progress['formatted_remaining']); ?> &nbsp;&nbsp;
        <strong>Progress:</strong> <?php echo h($progress['progress_percentage']); ?>%
        <div class="pbar-wrap">
            <div class="pbar-fill" style="width:<?php echo min(100, $progress['progress_percentage']); ?>%"></div>
        </div>
    </div>
    <?php endif; ?>

    <?php foreach ($allMonthsData as $mData):
        $tH = 0; $tM = 0;
        $rows = dtrTableRows($mData['dtr'], $tH, $tM);
        $tH += intdiv($tM, 60); $tM = $tM % 60;
        $s = $mData['summary'];
    ?>
    <div class="month-block" style="margin-top:20px;">
        <div class="month-heading">📅 <?php echo h($mData['label']); ?></div>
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
                    <th>Hours</th><th>Mins</th>
                </tr>
            </thead>
            <tbody>
                <?php echo $rows; ?>
                <tr class="total-row">
                    <td colspan="5" style="text-align:right;padding-right:8px;">TOTAL</td>
                    <td><?php echo $tH; ?></td>
                    <td><?php echo str_pad($tM, 2, '0', STR_PAD_LEFT); ?></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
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
                <div class="ms-val"><?php echo h((string)$val); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if ($include_entries && !empty($mData['ojt_entries'])): ?>
            <?php echo ojtEntriesHTML($mData['ojt_entries'], h($mData['label'])); ?>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <!-- Overall summary -->
    <hr class="divider">
    <strong style="font-size:11pt;">OVERALL SUMMARY — Full OJT Period</strong>
    <?php
    $overall = array_reduce($allMonthsData, function($c, $m) {
        foreach (['total_hours','present_days','absent_days','late_days','excused_days','holiday_days','suspended_days','total_days'] as $k)
            $c[$k] = ($c[$k] ?? 0) + ($m['summary'][$k] ?? 0);
        return $c;
    }, []);
    [$oh, $om] = hoursToHM($overall['total_hours']);
    ?>
    <table class="summary-table" style="margin-top:10px;">
        <tr>
            <td class="lbl">Present Days</td>      <td><?php echo $overall['present_days']; ?></td>
            <td class="lbl">Absent Days</td>        <td><?php echo $overall['absent_days']; ?></td>
        </tr>
        <tr>
            <td class="lbl">Late Days</td>          <td><?php echo $overall['late_days']; ?></td>
            <td class="lbl">Excused Days</td>       <td><?php echo $overall['excused_days']; ?></td>
        </tr>
        <tr>
            <td class="lbl">Holiday Days</td>       <td><?php echo $overall['holiday_days']; ?></td>
            <td class="lbl">Total Working Days</td> <td><?php echo $overall['total_days']; ?></td>
        </tr>
        <tr>
            <td class="lbl">Total Hours</td>
            <td colspan="3"><?php echo "{$oh}h " . str_pad($om,2,'0',STR_PAD_LEFT) . 'm'; ?></td>
        </tr>
    </table>

<?php else: ?>

    <!-- ── Single month / week view ───────────────────────────────────────── -->
    <div class="dtr-header">
        <h2>DAILY TIME RECORD</h2>
        <p>OBX Solution Technology</p>
        <p>----oOo----</p>
    </div>

    <table class="info-table">
        <tr>
            <td class="lbl">Name:</td>       <td class="val"><?php echo h($user['full_name']); ?></td>
            <td width="20"></td>
            <td class="lbl">Period:</td>     <td class="val"><?php echo h($periodText); ?></td>
        </tr>
        <tr>
            <td class="lbl">Department:</td> <td class="val"><?php echo h($user['department_name'] ?? 'N/A'); ?></td>
            <td></td>
            <td class="lbl">Company:</td>    <td class="val"><?php echo h($user['company'] ?? 'N/A'); ?></td>
        </tr>
        <tr>
            <td class="lbl">Position:</td>   <td class="val"><?php echo h($user['position'] ?? 'N/A'); ?></td>
            <td></td>
            <td class="lbl">Student ID:</td> <td class="val"><?php echo h($user['student_id'] ?? 'N/A'); ?></td>
        </tr>
    </table>

    <?php if ($include_progress): ?>
    <div class="progress-box">
        <strong>Completed Hours:</strong> <?php echo h($progress['formatted_completed']); ?> &nbsp;&nbsp;
        <strong>Required:</strong> <?php echo h($progress['formatted_required']); ?> &nbsp;&nbsp;
        <strong>Remaining:</strong> <?php echo h($progress['formatted_remaining']); ?> &nbsp;&nbsp;
        <strong>Progress:</strong> <?php echo h($progress['progress_percentage']); ?>%
        <div class="pbar-wrap">
            <div class="pbar-fill" style="width:<?php echo min(100, $progress['progress_percentage']); ?>%"></div>
        </div>
    </div>
    <?php endif; ?>

    <?php
    $tH = 0; $tM = 0;
    $rows = dtrTableRows($dtr, $tH, $tM);
    $tH += intdiv($tM, 60); $tM = $tM % 60;
    ?>
    <table class="dtr-table" style="margin-top:12px;">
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
                <th>Hours</th><th>Mins</th>
            </tr>
        </thead>
        <tbody>
            <?php echo $rows; ?>
            <tr class="total-row">
                <td colspan="5" style="text-align:right;padding-right:8px;">TOTAL</td>
                <td><?php echo $tH; ?></td>
                <td><?php echo str_pad($tM, 2, '0', STR_PAD_LEFT); ?></td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <!-- Period summary -->
    <div class="month-summary" style="margin-top:10px;">
        <?php foreach ([
            'Present'      => $summary['present_days'],
            'Absent'       => $summary['absent_days'],
            'Late'         => $summary['late_days'],
            'Excused'      => $summary['excused_days'],
            'Holiday'      => $summary['holiday_days'],
            'Working Days' => $summary['total_days'],
            'Total Hours'  => $summary['formatted_hours'],
        ] as $lbl => $val): ?>
        <div class="ms-item">
            <div class="ms-lbl"><?php echo $lbl; ?></div>
            <div class="ms-val"><?php echo h((string)$val); ?></div>
        </div>
        <?php endforeach; ?>
    </div>

<?php endif; ?>

    <!-- OJT Entries -->
    <?php if (!empty($ojt_entries)): ?>
        <?php echo ojtEntriesHTML($ojt_entries, h($periodText)); ?>
    <?php endif; ?>

    <!-- Certification & signature -->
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
            <p style="font-size:8.5pt;margin-bottom:20px;">VERIFIED as to the prescribed office hours:</p>
            <div class="line"></div>
            <div class="name">In Charge</div>
            <div class="role">Supervisor / HR</div>
        </div>
    </div>

</div><!-- /.page -->
</body>
</html>