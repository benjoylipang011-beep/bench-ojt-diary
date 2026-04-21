<?php
// BENCH_OJT_JOURNEY/admin/reports/api/export_dtr_excel.php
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
$month            = intval($_GET['month']    ?? date('m'));
$year             = intval($_GET['year']     ?? date('Y'));
$week             = isset($_GET['week']) && $_GET['week'] !== '' ? intval($_GET['week']) : null;
$include_progress = ($_GET['include_progress'] ?? '0') === '1';

if (!$user_id) die('User ID is required');

$conn   = getDBConnection();
$report = new ReportGenerator($conn);

$user = $report->getUserDetails($user_id);
if (!$user) die('User not found');

// ─── Build all-months data ────────────────────────────────────────────────────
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
            'label'   => date('F Y', mktime(0, 0, 0, $curM, 1, $curY)),
            'dtr'     => $report->getDTRData($user_id, $curM, $curY),
            'summary' => $report->getSummary($user_id, $curM, $curY),
        ];
        $curM++; if ($curM > 12) { $curM = 1; $curY++; }
    }
    $progress   = $report->getUserProgress($user_id);
    $periodText = date('F j, Y', $startTs) . ' - ' . date('F j, Y', $todayTs);

    $filename = 'DTR_AllMonths_' . preg_replace('/[^a-zA-Z0-9]/', '_', $user['full_name']) . '_' . date('YmdHis') . '.xls';
    outputExcel(buildAllMonthsSheet($allMonthsData, $user, $progress, $include_progress, $periodText), $filename);
}

// ─── Single month / week ──────────────────────────────────────────────────────
$dtr        = $report->getDTRData($user_id, $month, $year, $week);
$progress   = $report->getUserProgress($user_id);
$summary    = $report->getSummary($user_id, $month, $year, $week);
$monthName  = date('F', mktime(0, 0, 0, $month, 1));
$periodText = $week ? "Week $week of $monthName $year" : "$monthName $year";

$filename = 'DTR_' . preg_replace('/[^a-zA-Z0-9]/', '_', $user['full_name']) . '_' . date('YmdHis') . '.xls';
outputExcel(buildSingleMonthSheet($dtr, $summary, $user, $progress, $include_progress, $periodText), $filename);

// =============================================================================
// OUTPUT
// =============================================================================
function outputExcel($tableXml, $filename) {
    $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
        xmlns:x="urn:schemas-microsoft-com:office:excel"
        xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
        xmlns:html="http://www.w3.org/TR/REC-html40">';
    $xml .= getStyles();
    $xml .= '<Worksheet ss:Name="DTR Report"><Table';
    $xml .= ' ss:DefaultColumnWidth="85">';
    // Fixed column widths
    $xml .= '<Column ss:Width="72"/>';   // Day
    $xml .= '<Column ss:Width="88"/>';   // Check In
    $xml .= '<Column ss:Width="88"/>';   // Lunch Out
    $xml .= '<Column ss:Width="88"/>';   // Lunch In
    $xml .= '<Column ss:Width="88"/>';   // Check Out
    $xml .= '<Column ss:Width="58"/>';   // Hours
    $xml .= '<Column ss:Width="58"/>';   // Minutes
    $xml .= '<Column ss:Width="88"/>';   // Status
    $xml .= $tableXml;
    $xml .= '</Table></Worksheet></Workbook>';

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    echo $xml;
    exit;
}

// =============================================================================
// SHEET BUILDERS
// =============================================================================

// ─── All months stacked vertically on one sheet ───────────────────────────────
function buildAllMonthsSheet($allMonthsData, $user, $progress, $include_progress, $periodText) {
    $x = '';

    // ── Cover header (shown once at top) ──
    $x .= row24('<Cell ss:MergeAcross="7" ss:StyleID="sTitle"><Data ss:Type="String">DAILY TIME RECORD</Data></Cell>');
    $x .= row20('<Cell ss:MergeAcross="7" ss:StyleID="sSub"><Data ss:Type="String">OBX Solution Technology</Data></Cell>');
    $x .= row14('<Cell ss:MergeAcross="7" ss:StyleID="sSub"><Data ss:Type="String">----oOo----</Data></Cell>');
    $x .= '<Row></Row>';

    // User info
    $x .= '<Row>'
        . cell('sLabel','Name:')        . cellM(3,'sValue', $user['full_name'])
        . cell('sLabel','Period:')       . cellM(2,'sValue', $periodText)
        . '</Row>';
    $x .= '<Row>'
        . cell('sLabel','Department:')  . cellM(3,'sValue', $user['department_name'])
        . cell('sLabel','Company:')     . cellM(2,'sValue', $user['company'] ?? 'N/A')
        . '</Row>';
    $x .= '<Row>'
        . cell('sLabel','Position:')    . cellM(3,'sValue', $user['position'] ?? 'N/A')
        . cell('sLabel','Student ID:')  . cellM(2,'sValue', $user['student_id'] ?? 'N/A')
        . '</Row>';
    $x .= '<Row></Row>';

    // Progress summary
    if ($include_progress) {
        $x .= row18('<Cell ss:MergeAcross="7" ss:StyleID="sProgHdr"><Data ss:Type="String">OVERALL PROGRESS SUMMARY</Data></Cell>');
        $x .= '<Row>'
            . cell('sLabel','Completed Hours:') . cell('sNorm', $progress['formatted_completed'])
            . cell('sLabel','Required Hours:')  . cell('sNorm', $progress['formatted_required'])
            . cell('sLabel','Remaining Hours:') . cell('sNorm', $progress['formatted_remaining'])
            . cell('sLabel','Progress:')        . cell('sNorm', $progress['progress_percentage'] . '%')
            . '</Row><Row></Row>';
    }

    // ── Each month block ──
    $overallTotals = ['present_days'=>0,'absent_days'=>0,'late_days'=>0,'excused_days'=>0,
                      'holiday_days'=>0,'total_days'=>0,'total_hours'=>0];

    foreach ($allMonthsData as $mData) {
        $x .= buildMonthBlock($mData['label'], $mData['dtr'], $mData['summary']);

        foreach (['present_days','absent_days','late_days','excused_days','holiday_days','total_days','total_hours'] as $k)
            $overallTotals[$k] += $mData['summary'][$k] ?? 0;
    }

    // ── Overall summary ──
    $x .= '<Row></Row>';
    $x .= row18('<Cell ss:MergeAcross="7" ss:StyleID="sOverallHdr"><Data ss:Type="String">OVERALL SUMMARY — Full OJT Period</Data></Cell>');

    foreach ([
        ['Present Days',      $overallTotals['present_days']],
        ['Absent Days',       $overallTotals['absent_days']],
        ['Late Days',         $overallTotals['late_days']],
        ['Excused Days',      $overallTotals['excused_days']],
        ['Holiday Days',      $overallTotals['holiday_days']],
        ['Total Working Days',$overallTotals['total_days']],
    ] as [$lbl, $val]) {
        $x .= '<Row>'
            . '<Cell ss:MergeAcross="3" ss:StyleID="sSumLbl"><Data ss:Type="String">' . esc($lbl) . '</Data></Cell>'
            . '<Cell ss:MergeAcross="3" ss:StyleID="sSumVal"><Data ss:Type="String">' . esc((string)$val) . '</Data></Cell>'
            . '</Row>';
    }
    $h = (int)floor($overallTotals['total_hours']);
    $m = (int)round(($overallTotals['total_hours'] - $h) * 60);
    $x .= '<Row>'
        . '<Cell ss:MergeAcross="3" ss:StyleID="sSumLbl"><Data ss:Type="String">Total Hours</Data></Cell>'
        . '<Cell ss:MergeAcross="3" ss:StyleID="sSumVal"><Data ss:Type="String">' . esc(sprintf('%dh %02dm', $h, $m)) . '</Data></Cell>'
        . '</Row>';

    // Signature
    $x .= signatureRows($user['full_name']);

    return $x;
}

// ─── Single month sheet ───────────────────────────────────────────────────────
function buildSingleMonthSheet($dtr, $summary, $user, $progress, $include_progress, $periodText) {
    $x = '';

    $x .= row24('<Cell ss:MergeAcross="7" ss:StyleID="sTitle"><Data ss:Type="String">DAILY TIME RECORD</Data></Cell>');
    $x .= row20('<Cell ss:MergeAcross="7" ss:StyleID="sSub"><Data ss:Type="String">OBX Solution Technology</Data></Cell>');
    $x .= row14('<Cell ss:MergeAcross="7" ss:StyleID="sSub"><Data ss:Type="String">----oOo----</Data></Cell>');
    $x .= '<Row></Row>';

    $x .= '<Row>'
        . cell('sLabel','Name:')       . cellM(3,'sValue', $user['full_name'])
        . cell('sLabel','Period:')     . cellM(2,'sValue', $periodText)
        . '</Row>';
    $x .= '<Row>'
        . cell('sLabel','Department:') . cellM(3,'sValue', $user['department_name'])
        . cell('sLabel','Company:')    . cellM(2,'sValue', $user['company'] ?? 'N/A')
        . '</Row>';
    $x .= '<Row>'
        . cell('sLabel','Position:')   . cellM(3,'sValue', $user['position'] ?? 'N/A')
        . cell('sLabel','Student ID:') . cellM(2,'sValue', $user['student_id'] ?? 'N/A')
        . '</Row>';
    $x .= '<Row></Row>';

    if ($include_progress) {
        $x .= row18('<Cell ss:MergeAcross="7" ss:StyleID="sProgHdr"><Data ss:Type="String">OVERALL PROGRESS SUMMARY</Data></Cell>');
        $x .= '<Row>'
            . cell('sLabel','Completed Hours:') . cell('sNorm', $progress['formatted_completed'])
            . cell('sLabel','Required Hours:')  . cell('sNorm', $progress['formatted_required'])
            . cell('sLabel','Remaining Hours:') . cell('sNorm', $progress['formatted_remaining'])
            . cell('sLabel','Progress:')        . cell('sNorm', $progress['progress_percentage'] . '%')
            . '</Row><Row></Row>';
    }

    $x .= buildMonthBlock($periodText, $dtr, $summary);
    $x .= signatureRows($user['full_name']);

    return $x;
}

// ─── One month's DTR table block ──────────────────────────────────────────────
function buildMonthBlock($label, $dtr, $summary) {
    $x = '';

    // Month heading band
    $x .= row18('<Cell ss:MergeAcross="7" ss:StyleID="sMonthHdr"><Data ss:Type="String">' . esc($label) . '</Data></Cell>');

    // Table header
    $x .= row32(
        '<Cell ss:StyleID="sHdr"><Data ss:Type="String">Day</Data></Cell>'
      . '<Cell ss:StyleID="sHdr"><Data ss:Type="String">A.M. Check In</Data></Cell>'
      . '<Cell ss:StyleID="sHdr"><Data ss:Type="String">A.M. Lunch Out</Data></Cell>'
      . '<Cell ss:StyleID="sHdr"><Data ss:Type="String">P.M. Lunch In</Data></Cell>'
      . '<Cell ss:StyleID="sHdr"><Data ss:Type="String">P.M. Check Out</Data></Cell>'
      . '<Cell ss:StyleID="sHdrSub"><Data ss:Type="String">Hours</Data></Cell>'
      . '<Cell ss:StyleID="sHdrSub"><Data ss:Type="String">Minutes</Data></Cell>'
      . '<Cell ss:StyleID="sHdr"><Data ss:Type="String">Status</Data></Cell>'
    );

    // DTR rows
    $alt  = false;
    $tHrs = 0;
    $tMin = 0;

    foreach ($dtr as $dayNum => $rec) {
        $style     = $alt ? 'sAlt' : 'sNorm';
        $alt       = !$alt;
        $isNoTimes = in_array($rec['status'], ['weekend','future','no_record','holiday','suspended'])
                  || ($rec['status'] === 'absent' && empty($rec['check_in']));

        if ($isNoTimes) {
            $statusLabel = match(true) {
                $rec['status'] === 'weekend'   => 'REST DAY',
                $rec['status'] === 'holiday'   => 'HOLIDAY',
                $rec['status'] === 'suspended' => 'SUSPENDED',
                default                        => '',
            };
            $x .= '<Row>'
                . cell($style, $dayNum . ' ' . substr($rec['day'], 0, 3))
                . cell($style, '') . cell($style, '') . cell($style, '')
                . cell($style, '') . cell($style, '') . cell($style, '')
                . cell($style, $statusLabel)
                . '</Row>';
            continue;
        }

        [$hrs, $mins] = hoursToHM($rec['hours']);
        $tHrs += (int)$hrs;
        $tMin += (int)$mins;

        $x .= '<Row>'
            . cell($style, $dayNum . ' ' . substr($rec['day'], 0, 3))
            . cell($style, $rec['check_in']  ? fmtTime($rec['check_in'])  : '')
            . cell($style, $rec['lunch_out'] ? fmtTime($rec['lunch_out']) : '')
            . cell($style, $rec['lunch_in']  ? fmtTime($rec['lunch_in'])  : '')
            . cell($style, $rec['check_out'] ? fmtTime($rec['check_out']) : '')
            . cell($style, $rec['hours'] > 0 ? $hrs  : '')
            . cell($style, $rec['hours'] > 0 ? $mins : '')
            . cell($style, strtoupper($rec['status']))
            . '</Row>';
    }

    // Total row
    $tHrs += intdiv($tMin, 60);
    $tMin  = $tMin % 60;
    $x .= '<Row>'
        . '<Cell ss:MergeAcross="4" ss:StyleID="sSumLbl"><Data ss:Type="String">TOTAL</Data></Cell>'
        . cell('sSumVal', $tHrs)
        . cell('sSumVal', str_pad($tMin, 2, '0', STR_PAD_LEFT))
        . cell('sSumVal', '')
        . '</Row>';

    // Monthly summary
    $x .= '<Row></Row>';
    foreach ([
        ['Present Days',       $summary['present_days']],
        ['Absent Days',        $summary['absent_days']],
        ['Late Days',          $summary['late_days']],
        ['Excused Days',       $summary['excused_days']],
        ['Holiday Days',       $summary['holiday_days'] ?? 0],
        ['Total Working Days', $summary['total_days']],
        ['Total Hours',        $summary['formatted_hours']],
    ] as [$lbl, $val]) {
        $x .= '<Row>'
            . '<Cell ss:MergeAcross="3" ss:StyleID="sSumLbl"><Data ss:Type="String">' . esc($lbl) . '</Data></Cell>'
            . '<Cell ss:MergeAcross="3" ss:StyleID="sSumVal"><Data ss:Type="String">' . esc((string)$val) . '</Data></Cell>'
            . '</Row>';
    }

    $x .= '<Row></Row>';
    return $x;
}

// ─── Signature block ──────────────────────────────────────────────────────────
function signatureRows($studentName) {
    $x  = '<Row></Row>';
    $x .= row44('<Cell ss:MergeAcross="7" ss:StyleID="sCert"><Data ss:Type="String">'
        . 'I certify on my honor that the above is a true and correct report of the hours of work performed, '
        . 'record of which was made daily at the time of arrival and departure from office.'
        . '</Data></Cell>');
    $x .= '<Row></Row><Row></Row>';
    $x .= '<Row>'
        . '<Cell ss:MergeAcross="3" ss:StyleID="sNorm"><Data ss:Type="String">_________________________________</Data></Cell>'
        . '<Cell ss:MergeAcross="3" ss:StyleID="sNorm"><Data ss:Type="String">_________________________________</Data></Cell>'
        . '</Row>';
    $x .= '<Row>'
        . '<Cell ss:MergeAcross="3" ss:StyleID="sSigName"><Data ss:Type="String">' . esc($studentName) . '</Data></Cell>'
        . '<Cell ss:MergeAcross="3" ss:StyleID="sSigName"><Data ss:Type="String">Jolito Rico</Data></Cell>'
        . '</Row>';
    $x .= '<Row>'
        . '<Cell ss:MergeAcross="3" ss:StyleID="sSigRole"><Data ss:Type="String">OJT Student</Data></Cell>'
        . '<Cell ss:MergeAcross="3" ss:StyleID="sSigRole"><Data ss:Type="String">Supervisor / HR</Data></Cell>'
        . '</Row>';
    return $x;
}

// =============================================================================
// STYLES
// =============================================================================
function getStyles() {
    return '<Styles>
  <Style ss:ID="sTitle">
    <Font ss:Bold="1" ss:Size="16" ss:FontName="Arial"/>
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sSub">
    <Font ss:Bold="1" ss:Size="11" ss:FontName="Arial"/>
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sLabel">
    <Font ss:Bold="1" ss:FontName="Arial"/>
    <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sValue">
    <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sMonthHdr">
    <Font ss:Bold="1" ss:Size="12" ss:Color="#FFFFFF" ss:FontName="Arial"/>
    <Interior ss:Color="#2C3E50" ss:Pattern="Solid"/>
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sOverallHdr">
    <Font ss:Bold="1" ss:Size="11" ss:Color="#FFFFFF" ss:FontName="Arial"/>
    <Interior ss:Color="#1A5276" ss:Pattern="Solid"/>
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sHdr">
    <Font ss:Bold="1" ss:Color="#FFFFFF" ss:FontName="Arial"/>
    <Interior ss:Color="#2C3E50" ss:Pattern="Solid"/>
    <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
  </Style>
  <Style ss:ID="sHdrSub">
    <Font ss:Bold="1" ss:Color="#FFFFFF" ss:FontName="Arial" ss:Size="9"/>
    <Interior ss:Color="#3D5166" ss:Pattern="Solid"/>
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sAlt">
    <Interior ss:Color="#F0F4F8" ss:Pattern="Solid"/>
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sNorm">
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sSumLbl">
    <Font ss:Bold="1" ss:FontName="Arial"/>
    <Interior ss:Color="#E6E6E6" ss:Pattern="Solid"/>
    <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sSumVal">
    <Interior ss:Color="#E6E6E6" ss:Pattern="Solid"/>
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sCert">
    <Font ss:Italic="1" ss:FontName="Arial" ss:Size="9"/>
    <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
  </Style>
  <Style ss:ID="sSigName">
    <Font ss:Bold="1" ss:FontName="Arial"/>
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sSigRole">
    <Font ss:FontName="Arial" ss:Size="9" ss:Color="#555555"/>
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="sProgHdr">
    <Font ss:Bold="1" ss:FontName="Arial"/>
    <Interior ss:Color="#EBF5FB" ss:Pattern="Solid"/>
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
  </Style>
</Styles>';
}

// =============================================================================
// HELPERS
// =============================================================================
function row24($inner) { return '<Row ss:Height="24">' . $inner . '</Row>'; }
function row20($inner) { return '<Row ss:Height="20">' . $inner . '</Row>'; }
function row18($inner) { return '<Row ss:Height="18">' . $inner . '</Row>'; }
function row14($inner) { return '<Row ss:Height="14">' . $inner . '</Row>'; }
function row32($inner) { return '<Row ss:Height="32">' . $inner . '</Row>'; }
function row44($inner) { return '<Row ss:Height="44">' . $inner . '</Row>'; }

function cell($style, $val) {
    return '<Cell ss:StyleID="' . $style . '"><Data ss:Type="String">' . esc((string)$val) . '</Data></Cell>';
}
function cellM($merge, $style, $val) {
    return '<Cell ss:MergeAcross="' . $merge . '" ss:StyleID="' . $style . '"><Data ss:Type="String">' . esc((string)$val) . '</Data></Cell>';
}
function esc($s)      { return htmlspecialchars((string)$s, ENT_XML1, 'UTF-8'); }
function fmtTime($dt) { return $dt ? date('h:i A', strtotime($dt)) : '-'; }
function hoursToHM($hours) {
    $h = (int)floor($hours);
    $m = (int)round(($hours - $h) * 60);
    return [$h, str_pad($m, 2, '0', STR_PAD_LEFT)];
}