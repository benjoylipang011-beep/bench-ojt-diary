<?php
// BENCH_OJT_JOURNEY/admin/reports/index.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/ReportGenerator.php';
require_once __DIR__ . '/includes/report_functions.php';

requireAdmin();

$conn       = getDBConnection();
$user_theme = $_SESSION['theme'] ?? 'light';
$admin_name = $_SESSION['name']  ?? 'Admin';


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>OJT DTR Reports – Bench OJT Journey</title>
<link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/admin-main.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
/* ── Base ── */
*{box-sizing:border-box}
body{background:#f5f7fa;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;margin:0}
a{text-decoration:none}

/* ── Layout ── */
.main-content-wrapper{padding:0}
.reports-wrapper{max-width:1400px;margin:0 auto;padding:24px}

/* ── Header ── */
.page-header{margin-bottom:28px}
.page-header h1{color:#2c3e50;font-weight:700;font-size:28px;margin-bottom:6px}
.page-header p{color:#7f8c8d;font-size:15px;margin:0}

/* ── Stat cards ── */
.stat-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:28px}
.stat-card{background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,.08);border-top:4px solid #4facfe;display:flex;align-items:center;gap:16px}
.stat-card.green{border-top-color:#27ae60}
.stat-card.red  {border-top-color:#e74c3c}
.stat-icon{width:48px;height:48px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:20px;background:#ebf5fb;color:#4facfe;flex-shrink:0}
.stat-card.green .stat-icon{background:#eafaf1;color:#27ae60}
.stat-card.red   .stat-icon{background:#fdecea;color:#e74c3c}
.stat-val{font-size:26px;font-weight:700;color:#2c3e50;line-height:1}
.stat-lbl{font-size:12px;color:#7f8c8d;margin-top:4px;text-transform:uppercase;letter-spacing:.5px}

/* ── Cards ── */
.card{background:#fff;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,.08);margin-bottom:24px;overflow:hidden}
.card-header{padding:18px 24px;border-bottom:1px solid #ecf0f1;display:flex;align-items:center;gap:10px}
.card-header h5{margin:0;color:#2c3e50;font-weight:600;font-size:15px}
.card-body{padding:24px}

/* ── Filter form ── */
.filter-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:18px}
.form-group{display:flex;flex-direction:column}
.form-group label{font-weight:600;color:#2c3e50;margin-bottom:6px;font-size:13px}
.form-group select,.form-group input{padding:10px 12px;border:2px solid #e0e0e0;border-radius:6px;font-size:14px;transition:border .2s;background:#fff}
.form-group select:focus,.form-group input:focus{outline:none;border-color:#4facfe}
.form-group select option:disabled{color:#bbb;background:#f5f5f5}
.checkbox-group{padding-top:32px;display:flex;align-items:center;gap:8px}
.checkbox-group input{width:16px;height:16px;cursor:pointer}
.checkbox-group label{font-weight:500;color:#2c3e50;font-size:13px;cursor:pointer}

/* ── Buttons ── */
.btn-row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.btn{display:inline-flex;align-items:center;gap:8px;padding:11px 22px;border:none;border-radius:6px;font-weight:600;font-size:14px;cursor:pointer;transition:all .2s;white-space:nowrap}
.btn:disabled{opacity:.45;cursor:not-allowed}
.btn-primary{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff}
.btn-primary:hover:not(:disabled){box-shadow:0 6px 16px rgba(102,126,234,.45);transform:translateY(-1px)}
.btn-pdf    {background:#e74c3c;color:#fff}
.btn-pdf:hover:not(:disabled){background:#c0392b;transform:translateY(-1px)}
.btn-excel  {background:#27ae60;color:#fff}
.btn-excel:hover:not(:disabled){background:#229954;transform:translateY(-1px)}
.btn-print  {background:#3498db;color:#fff}
.btn-print:hover:not(:disabled){background:#2980b9;transform:translateY(-1px)}
.btn-sm{padding:7px 14px;font-size:12px}

/* ── Alert ── */
.alert-info{background:#e7f3ff;border:2px solid #b3d9ff;color:#004085;padding:14px 18px;border-radius:6px;display:flex;align-items:center;gap:12px;margin-bottom:20px}

/* ── User info strip ── */
.user-strip{background:#fff;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,.08);border-left:4px solid #4facfe;padding:18px 24px;margin-bottom:18px}
.user-strip-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px}
.info-lbl{font-size:11px;font-weight:700;color:#7f8c8d;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px}
.info-val{font-size:15px;font-weight:600;color:#2c3e50}

/* ── Progress cards ── */
.prog-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:16px}
.prog-card{background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,.08);text-align:center;border-top:4px solid #4facfe}
.prog-card.c1{border-top-color:#11998e}.prog-card.c2{border-top-color:#4facfe}
.prog-card.c3{border-top-color:#fa709a}.prog-card.c4{border-top-color:#30cfd0}
.prog-lbl{font-size:11px;font-weight:700;color:#7f8c8d;text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px}
.prog-val{font-size:28px;font-weight:700;background:linear-gradient(135deg,#667eea,#764ba2);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.prog-card.c1 .prog-val{background:linear-gradient(135deg,#11998e,#38ef7d);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.prog-card.c2 .prog-val{background:linear-gradient(135deg,#4facfe,#00f2fe);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.prog-card.c3 .prog-val{background:linear-gradient(135deg,#fa709a,#fee140);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.prog-bar-wrap{background:#fff;padding:16px 20px;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,.08);margin-bottom:18px}
.prog-bar-bg{background:#e8e8e8;height:12px;border-radius:10px;overflow:hidden;margin:8px 0}
.prog-bar-fill{height:100%;background:linear-gradient(90deg,#11998e,#38ef7d);transition:width .5s ease}
.prog-bar-txt{font-size:12px;color:#7f8c8d;text-align:right}

/* ── Week tabs ── */
.week-tabs{display:flex;gap:10px;flex-wrap:wrap;background:#fff;padding:16px 20px;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,.08);margin-bottom:18px}
.week-tab{padding:10px 18px;border:2px solid #e0e0e0;background:#fff;border-radius:6px;cursor:pointer;transition:all .2s;font-weight:600;color:#7f8c8d;font-size:13px}
.week-tab:hover{border-color:#4facfe;background:#f0f7ff}
.week-tab.active{background:linear-gradient(135deg,#4facfe,#00f2fe);color:#fff;border-color:transparent}

/* ── DTR table ── */
.dtr-wrap{overflow-x:auto}
.dtr-table{width:100%;border-collapse:collapse;font-size:13px;min-width:700px}
.dtr-table thead{background:#2c3e50;color:#fff}
.dtr-table th{padding:10px 8px;text-align:center;font-weight:600;font-size:12px;text-transform:uppercase;letter-spacing:.4px;white-space:nowrap}
.dtr-table th.grp{background:#3d5166;font-size:11px}
.dtr-table td{padding:9px 8px;text-align:center;border-bottom:1px solid #ecf0f1;font-size:13px}
.dtr-table tbody tr:hover{background:#f5f9ff}
.dtr-table tbody tr.weekend td{color:#aaa;background:#fafafa;font-style:italic}
.dtr-table tbody tr.future  td{color:#ccc;background:#fafafa}
.badge{padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700;display:inline-block;white-space:nowrap}
.badge-present{background:#d4edda;color:#155724}
.badge-absent {background:#f8d7da;color:#721c24}
.badge-late   {background:#fff3cd;color:#856404}
.badge-excused{background:#d1ecf1;color:#0c5460}
.badge-weekend{background:#f8f9fa;color:#aaa}
.badge-future    {background:#f8f9fa;color:#bbb;font-style:italic}
.badge-holiday   {background:#fff0b3;color:#7a5c00}
.badge-suspended {background:#ede0ff;color:#5a0099}

/* ── Summary grid ── */
.summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px}
.summary-item{padding:14px;background:#f8f9fa;border-left:4px solid #3498db;border-radius:6px}
.summary-lbl{font-size:11px;color:#7f8c8d;margin-bottom:6px;text-transform:uppercase;font-weight:600}
.summary-val{font-size:22px;font-weight:700;color:#2c3e50}

/* ── Other report section ── */
.report-type-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin-bottom:20px}
.report-type-card{border:2px solid #e0e0e0;border-radius:8px;padding:18px;cursor:pointer;transition:all .2s;background:#fff}
.report-type-card:hover,.report-type-card.selected{border-color:#4facfe;background:#f0f7ff}
.report-type-card h6{margin:0 0 6px;color:#2c3e50;font-weight:600}
.report-type-card p{margin:0;font-size:12px;color:#7f8c8d}
.report-type-card .icon{font-size:22px;margin-bottom:10px}

@media(max-width:768px){
  .reports-wrapper{padding:12px}
  .filter-row{grid-template-columns:1fr}
  .btn-row{flex-direction:column}
  .btn{width:100%;justify-content:center}
}

/* Light theme sidebar overrides */
:root{--bg-sidebar:#fff;--text-primary:#111827;--text-secondary:#6b7280}
.admin-sidebar{background:#fff!important;color:#111827!important}
</style>
</head>
<body data-theme="light">

<div class="admin-container">
  <?php include '../admin_sidebar.php'; ?>

  <div class="main-content-wrapper">
    <div class="reports-wrapper">

      <!-- Page Header -->
      <div class="page-header">
        <h1><i class="fas fa-file-alt"></i> OJT Reports</h1>
        <p>Generate DTR reports and export data for OJT students</p>
      </div>


      <!-- ══ DTR REPORT SECTION ══════════════════════════════════════════════ -->
      <div class="card">
        <div class="card-header">
          <i class="fas fa-id-card" style="color:#4facfe"></i>
          <h5>Daily Time Record (DTR) Report</h5>
        </div>
        <div class="card-body">

          <!-- Filters -->
          <div class="filter-row">
            <div class="form-group">
              <label for="userSelect"><i class="fas fa-user"></i> Select OJT Student</label>
              <select id="userSelect" required>
                <option value="">-- Loading students... --</option>
              </select>
            </div>
            <div class="form-group">
              <label for="monthSelect"><i class="fas fa-calendar"></i> Month</label>
              <select id="monthSelect" onchange="onMonthChange()">
                <option value="all">📋 All Months (Full OJT Period)</option>
                <?php
                $currentMonth = (int)date('m');
                $currentYear  = (int)date('Y');
                for ($m = 1; $m <= 12; $m++):
                  $isFutureMonth = ($m > $currentMonth); // within same year
                ?>
                  <option value="<?php echo $m; ?>"
                    <?php echo $m == $currentMonth ? 'selected' : ''; ?>
                    <?php echo $isFutureMonth ? 'disabled' : ''; ?>>
                    <?php echo date('F', mktime(0,0,0,$m,1)); ?>
                  </option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="form-group" id="yearGroup">
              <label for="yearSelect"><i class="fas fa-calendar-alt"></i> Year</label>
              <select id="yearSelect" onchange="updateMonthOptions()">
                <?php for ($y = 2024; $y <= (int)date('Y'); $y++): ?>
                  <option value="<?php echo $y; ?>" <?php echo $y == date('Y') ? 'selected' : ''; ?>>
                    <?php echo $y; ?>
                  </option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="form-group">
              <label>&nbsp;</label>
              <div class="checkbox-group">
                <input type="checkbox" id="includeProgress" checked>
                <label for="includeProgress">Include Progress Summary</label>
              </div>
            </div>
          </div>

          <div class="btn-row">
            <button class="btn btn-primary" onclick="loadDTRReport()">
              <i class="fas fa-search"></i> Load DTR Report
            </button>
            <button id="btnPDF"   class="btn btn-pdf"   onclick="exportDTRPDF()"   disabled>
              <i class="fas fa-file-pdf"></i> Export PDF
            </button>
            <button id="btnExcel" class="btn btn-excel" onclick="exportDTRExcel()" disabled>
              <i class="fas fa-file-excel"></i> Export Excel
            </button>
            <button id="btnPrint" class="btn btn-print" onclick="printDTR()"   disabled>
              <i class="fas fa-print"></i> Print
            </button>
          </div>
          <div id="noDataWarning" style="display:none;margin-top:12px;padding:10px 14px;background:#fff3cd;border:1px solid #ffc107;border-radius:6px;color:#856404;font-size:13px;"></div>
        </div>
      </div>

      <!-- Alert (shown when no data loaded) -->
      <div class="alert-info" id="noReportMsg">
        <i class="fas fa-info-circle fa-lg"></i>
        <span>Select a student and click <strong>Load DTR Report</strong> to generate the Daily Time Record.</span>
      </div>

      <!-- ── Report content (hidden until loaded) ─────────────────────────── -->
      <div id="reportContent" style="display:none">

        <!-- User info strip -->
        <div class="user-strip">
          <div class="user-strip-grid">
            <div><div class="info-lbl">Full Name</div><div class="info-val" id="rName">-</div></div>
            <div><div class="info-lbl">Department</div><div class="info-val" id="rDept">-</div></div>
            <div><div class="info-lbl">Email</div><div class="info-val" id="rEmail">-</div></div>
            <div><div class="info-lbl">Report Period</div><div class="info-val" id="rPeriod">-</div></div>
            <div><div class="info-lbl">Company</div><div class="info-val" id="rCompany">-</div></div>
            <div><div class="info-lbl">Position</div><div class="info-val" id="rPosition">-</div></div>
          </div>
        </div>

        <!-- Progress cards -->
        <div class="prog-cards">
          <div class="prog-card c1"><div class="prog-lbl">Completed Hours</div><div class="prog-val" id="pCompleted">-</div></div>
          <div class="prog-card c2"><div class="prog-lbl">Required Hours</div><div class="prog-val" id="pRequired">-</div></div>
          <div class="prog-card c3"><div class="prog-lbl">Remaining Hours</div><div class="prog-val" id="pRemaining">-</div></div>
          <div class="prog-card c4"><div class="prog-lbl">Progress</div><div class="prog-val" id="pPct">-</div></div>
        </div>
        <div class="prog-bar-wrap">
          <div class="info-lbl">Overall OJT Progress</div>
          <div class="prog-bar-bg"><div class="prog-bar-fill" id="pBar" style="width:0%"></div></div>
          <div class="prog-bar-txt" id="pBarTxt">0 / 0 hours (0%)</div>
        </div>

        <!-- Week tabs -->
        <div class="week-tabs" id="weekTabs"></div>

        <!-- DTR table -->
        <div class="card">
          <div class="card-header">
            <i class="fas fa-calendar-check" style="color:#4facfe"></i>
            <h5>Daily Time Record — OBX Solution Technology</h5>
          </div>
          <div class="card-body" style="padding:0 0 20px">
            <div class="dtr-wrap">
              <table class="dtr-table" id="dtrTable">
                <thead>
                  <tr>
                    <th rowspan="2">Day</th>
                    <th colspan="2" class="grp">A.M.</th>
                    <th colspan="2" class="grp">P.M.</th>
                    <th colspan="2" class="grp">Undertime</th>
                    <th rowspan="2">Status</th>
                  </tr>
                  <tr>
                    <th>Check In</th>
                    <th>Lunch Out</th>
                    <th>Lunch In</th>
                    <th>Check Out</th>
                    <th>Hours</th>
                    <th>Mins</th>
                  </tr>
                </thead>
                <tbody id="dtrBody"></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Summary -->
        <div class="card">
          <div class="card-header">
            <i class="fas fa-chart-bar" style="color:#27ae60"></i>
            <h5>Period Summary</h5>
          </div>
          <div class="card-body">
            <div class="summary-grid">
              <div class="summary-item"><div class="summary-lbl">Total Hours</div><div class="summary-val" id="sTotalHours">-</div></div>
              <div class="summary-item"><div class="summary-lbl">Present Days</div><div class="summary-val" id="sPresent">-</div></div>
              <div class="summary-item"><div class="summary-lbl">Absent Days</div><div class="summary-val" id="sAbsent">-</div></div>
              <div class="summary-item"><div class="summary-lbl">Late Days</div><div class="summary-val" id="sLate">-</div></div>
              <div class="summary-item"><div class="summary-lbl">Excused Days</div><div class="summary-val" id="sExcused">-</div></div>
              <div class="summary-item"><div class="summary-lbl">Holiday Days</div><div class="summary-val" id="sHoliday">-</div></div>
              <div class="summary-item"><div class="summary-lbl">Suspended Days</div><div class="summary-val" id="sSuspended">-</div></div>
              <div class="summary-item"><div class="summary-lbl">Total Working Days</div><div class="summary-val" id="sTotal">-</div></div>
            </div>
          </div>
        </div>
      </div><!-- /#reportContent -->

      <!-- ══ OTHER REPORTS SECTION ══════════════════════════════════════════ -->
      <div class="card">
        <div class="card-header">
          <i class="fas fa-file-alt" style="color:#e74c3c"></i>
          <h5>Generate Other Reports</h5>
        </div>
        <div class="card-body">
          <div class="report-type-grid">
            <?php
            $types = [
              ['user_report',        'fas fa-users',      '#4facfe', 'User Report',          'All registered OJT students and their details'],
              ['attendance_report',  'fas fa-clock',      '#27ae60', 'Attendance Report',     'Full attendance records with check-in/out times'],
              ['ojt_report',         'fas fa-briefcase',  '#9b59b6', 'OJT Student Report',    'OJT student list with program dates and status'],
              ['performance_report', 'fas fa-chart-line', '#e67e22', 'Performance Report',    'Task completion rates and attendance statistics'],
              ['system_report',      'fas fa-server',     '#e74c3c', 'System Activity Report','Recent system activity and summary statistics'],
            ];
            foreach ($types as [$val, $ico, $col, $lbl, $desc]):
            ?>
            <div class="report-type-card" onclick="selectReportType('<?php echo $val; ?>', this)">
              <div class="icon" style="color:<?php echo $col; ?>"><i class="<?php echo $ico; ?>"></i></div>
              <h6><?php echo $lbl; ?></h6>
              <p><?php echo $desc; ?></p>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="filter-row">
            <div class="form-group">
              <label>Start Date</label>
              <input type="date" id="rptStart" value="<?php echo date('Y-m-01'); ?>">
            </div>
            <div class="form-group">
              <label>End Date</label>
              <input type="date" id="rptEnd" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group">
              <label>Report Name</label>
              <input type="text" id="rptName" placeholder="Auto-generated if blank">
            </div>
            <div class="form-group">
              <label>&nbsp;</label>
              <div class="checkbox-group">
                <input type="checkbox" id="rptSummary" checked>
                <label for="rptSummary">Include Summary</label>
              </div>
            </div>
          </div>

          <div class="btn-row">
            <button class="btn btn-pdf"   onclick="genReport('pdf')">  <i class="fas fa-file-pdf"></i>   PDF</button>
            <button class="btn btn-excel" onclick="genReport('excel')"><i class="fas fa-file-excel"></i> Excel</button>
            <button class="btn btn-primary btn-sm" onclick="genReport('csv')"><i class="fas fa-file-csv"></i> CSV</button>
            <button class="btn btn-print btn-sm" onclick="genReport('print')"><i class="fas fa-print"></i> Print View</button>
          </div>
        </div>
      </div>

      <!-- ══ SAVED REPORTS ══════════════════════════════════════════════════ -->
      <div class="card">
        <div class="card-header">
          <i class="fas fa-archive" style="color:#9b59b6"></i>
          <h5>Saved Reports</h5>
          <a href="saved_reports.php" class="btn btn-primary btn-sm" style="margin-left:auto">View All</a>
        </div>
        <div class="card-body">
          <?php echo getRecentReports($conn, 5); ?>
        </div>
      </div>

    </div><!-- /.reports-wrapper -->
  </div><!-- /.main-content-wrapper -->
</div><!-- /.admin-container -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script>
const API     = '<?php echo rtrim(str_replace("\\", "/", dirname($_SERVER["PHP_SELF"])), "/"); ?>/api/get_dtr_data.php';
const API_DIR = '<?php echo rtrim(str_replace("\\", "/", dirname($_SERVER["PHP_SELF"])), "/"); ?>/api';

let state = { userId: null, month: null, year: null, week: null };
let selectedReportType = '';

// ── Boot ──────────────────────────────────────────────────────────────────────
$(function() {
  loadUsers();
});

// ── Load student list ─────────────────────────────────────────────────────────
function loadUsers() {
  $.ajax({
    url: API,
    data: { action: 'get_users' },
    dataType: 'json',
    success: function(r) {
      let html = '<option value="">-- Select OJT Student --</option>';
      if (r.success && r.users && r.users.length) {
        r.users.forEach(u => {
          html += `<option value="${u.id}">${u.full_name}${u.student_id ? ' (' + u.student_id + ')' : ''}</option>`;
        });
      } else {
        html = '<option value="">-- No students found --</option>';
      }
      $('#userSelect').html(html);
    },
    error: function(xhr) {
      $('#userSelect').html('<option value="">-- Error ' + xhr.status + ' loading students --</option>');
    }
  });
}

// ── Month change handler ──────────────────────────────────────────────────────
function onMonthChange() {
  const isAll = $('#monthSelect').val() === 'all';
  $('#yearGroup').toggle(!isAll);
  // hide week tabs if switching away
  if (isAll) {
    $('#weekTabs').html('');
    state.week = null;
  }
}

// ── Load DTR report ───────────────────────────────────────────────────────────
function loadDTRReport() {
  state.userId = $('#userSelect').val();
  state.month  = $('#monthSelect').val();
  state.year   = $('#yearSelect').val();
  state.week   = null;

  if (!state.userId) { alert('Please select a student.'); return; }

  if (state.month === 'all') {
    // All months mode
    $.getJSON(API, { action: 'get_all_months_dtr', user_id: state.userId }, function(r) {
      if (!r.success) { alert('Error: ' + r.error); return; }
      renderAllMonths(r);
      $('#weekTabs').html(''); // no week tabs for all-months
      $('#reportContent').show();
      $('#noReportMsg').hide();
      $('#btnPDF,#btnExcel,#btnPrint').prop('disabled', false);
      $('#noDataWarning').hide();
    });
  } else {
    fetchDTR(state.userId, state.month, state.year, null, function(r) {
      renderReport(r);
      loadWeekTabs();
      $('#reportContent').show();
      $('#noReportMsg').hide();
      $('#btnPDF,#btnExcel,#btnPrint').prop('disabled', false);

      const hasData = Object.values(r.dtr).some(d => !['weekend','absent','future','no_record'].includes(d.status));
      if (!hasData) {
        const mn = new Date(r.year, r.month - 1).toLocaleString('default', { month: 'long' });
        $('#noDataWarning').text(`⚠ No attendance records found for ${mn} ${r.year}. Try selecting a different month.`).show();
      } else {
        $('#noDataWarning').hide();
      }
    });
  }
}

function fetchDTR(userId, month, year, week, cb) {
  $.getJSON(API, { action:'get_dtr', user_id:userId, month, year, week:week||'' }, function(r) {
    if (r.success) cb(r);
    else alert('Error: ' + r.error);
  });
}

// ── Render all months ────────────────────────────────────────────────────────
function renderAllMonths(r) {
  const u = r.user, p = r.progress;
  const monthNames = ['','January','February','March','April','May','June','July','August','September','October','November','December'];

  // Fill user strip & progress (same as single month)
  $('#rName').text(u.full_name || '-');
  $('#rDept').text(u.department_name || u.department || '-');
  $('#rEmail').text(u.email || '-');
  $('#rCompany').text(u.company || '-');
  $('#rPosition').text(u.position || '-');
  $('#rPeriod').text(r.period_label || 'Full OJT Period');

  $('#pCompleted').text(p.formatted_completed);
  $('#pRequired').text(p.formatted_required);
  $('#pRemaining').text(p.formatted_remaining);
  $('#pPct').text(p.progress_percentage + '%');
  $('#pBar').css('width', Math.min(100, p.progress_percentage) + '%');
  $('#pBarTxt').text(`${p.formatted_completed} / ${p.formatted_required} (${p.progress_percentage}%)`);

  let allRows = '';
  r.months.forEach(function(mData) {
    const label = monthNames[mData.month] + ' ' + mData.year;
    const s = mData.summary;

    // Month separator row
    allRows += `<tr style="background:#2c3e50;color:#fff;">
      <td colspan="8" style="padding:8px 12px;font-weight:700;font-size:13px;text-align:left;letter-spacing:.5px;">
        📅 ${label}
      </td>
    </tr>`;

    $.each(mData.dtr, function(day, rec) {
      const isWeekend   = rec.status === 'weekend';
      const isFuture    = rec.status === 'future';
      const isNoRecord  = rec.status === 'no_record';
      const isHoliday   = rec.status === 'holiday';
      const isSuspended = rec.status === 'suspended';
      const isBlank     = (rec.status === 'absent' && !rec.check_in) || isNoRecord;
      const isNoTimes   = isWeekend || isFuture || isHoliday || isSuspended || isBlank;
      const ci  = rec.check_in  ? fmtTime(rec.check_in)  : '-';
      const lo  = rec.lunch_out ? fmtTime(rec.lunch_out) : '-';
      const li  = rec.lunch_in  ? fmtTime(rec.lunch_in)  : '-';
      const co  = rec.check_out ? fmtTime(rec.check_out) : '-';
      const [h, m] = hoursToHM(rec.hours);
      let badge = '';
      if (!isNoTimes) {
        badge = `<span class="badge badge-${rec.status}">${rec.status.toUpperCase()}</span>`;
      } else if (isWeekend) {
        badge = '<em>REST DAY</em>';
      } else if (isHoliday) {
        badge = '<span class="badge badge-holiday">HOLIDAY</span>';
      } else if (isSuspended) {
        badge = '<span class="badge badge-suspended">SUSPENDED</span>';
      }
      const cls = isWeekend ? 'class="weekend"' : ((isFuture || isBlank) ? 'class="future"' : '');
      allRows += `<tr ${cls}>
        <td>${day} ${rec.day.substring(0,3)}</td>
        <td>${isNoTimes ? '' : ci}</td>
        <td>${isNoTimes ? '' : lo}</td>
        <td>${isNoTimes ? '' : li}</td>
        <td>${isNoTimes ? '' : co}</td>
        <td>${(isNoTimes || rec.hours <= 0) ? '' : h}</td>
        <td>${(isNoTimes || rec.hours <= 0) ? '' : m}</td>
        <td>${badge}</td>
      </tr>`;
    });

    // Month total + summary row
    allRows += `<tr style="background:#e0e0e0;font-weight:700;">
      <td colspan="5" style="text-align:right;padding-right:10px;">TOTAL ${label}</td>
      <td colspan="2">${s.formatted_hours}</td>
      <td></td>
    </tr>
    <tr style="background:#f0f7ff;font-size:11px;color:#555;">
      <td colspan="8" style="padding:5px 10px;">
        Present: <strong>${s.present_days}</strong> &nbsp;|&nbsp;
        Absent: <strong>${s.absent_days}</strong> &nbsp;|&nbsp;
        Late: <strong>${s.late_days}</strong> &nbsp;|&nbsp;
        Excused: <strong>${s.excused_days}</strong> &nbsp;|&nbsp;
        Holiday: <strong>${s.holiday_days}</strong> &nbsp;|&nbsp;
        Working Days: <strong>${s.total_days}</strong>
      </td>
    </tr>
    <tr><td colspan="8" style="height:6px;background:#f5f7fa;border:none;"></td></tr>`;
  });

  $('#dtrBody').html(allRows);

  // Overall summary
  const os = r.overall_summary;
  $('#sTotalHours').text(os.formatted_hours);
  $('#sPresent').text(os.present_days);
  $('#sAbsent').text(os.absent_days);
  $('#sLate').text(os.late_days);
  $('#sExcused').text(os.excused_days || 0);
  $('#sHoliday').text(os.holiday_days || 0);
  $('#sSuspended').text(os.suspended_days || 0);
  $('#sTotal').text(os.total_days);
}

// ── Render ────────────────────────────────────────────────────────────────────
function renderReport(r) {
  const u = r.user, p = r.progress, s = r.summary;

  $('#rName').text(u.full_name || '-');
  $('#rDept').text(u.department_name || u.department || '-');
  $('#rEmail').text(u.email || '-');
  $('#rCompany').text(u.company || '-');
  $('#rPosition').text(u.position || '-');

  const mn = new Date(r.year, r.month - 1).toLocaleString('default', { month: 'long' });
  $('#rPeriod').text(r.week ? `Week ${r.week} of ${mn} ${r.year}` : `${mn} ${r.year}`);

  $('#pCompleted').text(p.formatted_completed);
  $('#pRequired').text(p.formatted_required);
  $('#pRemaining').text(p.formatted_remaining);
  $('#pPct').text(p.progress_percentage + '%');
  $('#pBar').css('width', Math.min(100, p.progress_percentage) + '%');
  $('#pBarTxt').text(`${p.formatted_completed} / ${p.formatted_required} (${p.progress_percentage}%)`);

  // DTR table rows
  let rows = '';
  $.each(r.dtr, function(day, rec) {
    const isWeekend  = rec.status === 'weekend';
    const isFuture   = rec.status === 'future';
    const isHoliday  = rec.status === 'holiday';
    const isSuspended= rec.status === 'suspended';
    // Absent with no check_in = before OJT start date → show empty like a future row
    const isBlank    = rec.status === 'absent' && !rec.check_in;
    const isNoTimes  = isWeekend || isFuture || isHoliday || isSuspended || isBlank;
    const ci  = rec.check_in  ? fmtTime(rec.check_in)  : '-';
    const lo  = rec.lunch_out ? fmtTime(rec.lunch_out) : '-';
    const li  = rec.lunch_in  ? fmtTime(rec.lunch_in)  : '-';
    const co  = rec.check_out ? fmtTime(rec.check_out) : '-';
    const [h, m] = hoursToHM(rec.hours);
    let badge = '';
    if (!isNoTimes) {
      badge = `<span class="badge badge-${rec.status}">${rec.status.toUpperCase()}</span>`;
    } else if (isWeekend) {
      badge = '<em>REST DAY</em>';
    } else if (isHoliday) {
      badge = '<span class="badge badge-holiday">HOLIDAY</span>';
    } else if (isSuspended) {
      badge = '<span class="badge badge-suspended">SUSPENDED</span>';
    }
    const cls = isWeekend ? 'class="weekend"' : ((isFuture || isBlank) ? 'class="future"' : '');
    rows += `<tr ${cls}>
      <td>${day} ${rec.day.substring(0,3)}</td>
      <td>${isNoTimes ? '' : ci}</td>
      <td>${isNoTimes ? '' : lo}</td>
      <td>${isNoTimes ? '' : li}</td>
      <td>${isNoTimes ? '' : co}</td>
      <td>${(isNoTimes || rec.hours <= 0) ? '' : h}</td>
      <td>${(isNoTimes || rec.hours <= 0) ? '' : m}</td>
      <td>${badge}</td>
    </tr>`;
  });
  $('#dtrBody').html(rows);

  $('#sTotalHours').text(s.formatted_hours);
  $('#sPresent').text(s.present_days);
  $('#sAbsent').text(s.absent_days);
  $('#sLate').text(s.late_days);
  $('#sExcused').text(s.excused_days || 0);
  $('#sHoliday').text(s.holiday_days || 0);
  $('#sSuspended').text(s.suspended_days || 0);
  $('#sTotal').text(s.total_days);
}

// ── Week tabs ─────────────────────────────────────────────────────────────────
function loadWeekTabs() {
  $.getJSON(API, { action:'get_month_weeks', user_id:state.userId, month:state.month, year:state.year }, function(r) {
    if (!r.success) return;
    let html = '<button class="week-tab active" onclick="selectWeek(null, this)">Full Month</button>';
    $.each(r.weeks, function(w, d) {
      html += `<button class="week-tab" onclick="selectWeek(${w}, this)"><strong>Week ${w}</strong><br><small>${d.formatted_hours}</small></button>`;
    });
    $('#weekTabs').html(html);
  });
}

function selectWeek(week, btn) {
  state.week = week;
  $('.week-tab').removeClass('active');
  $(btn).addClass('active');
  fetchDTR(state.userId, state.month, state.year, week, renderReport);
}

// ── Export DTR ────────────────────────────────────────────────────────────────
function exportDTRPDF() {
  if (!state.userId) { alert('Load a report first.'); return; }
  const ip = $('#includeProgress').is(':checked') ? '1' : '0';
  if (state.month === 'all') {
    window.open(API_DIR + `/export_dtr_pdf.php?user_id=${state.userId}&all_months=1&include_progress=${ip}`, '_blank');
  } else {
    window.open(API_DIR + `/export_dtr_pdf.php?user_id=${state.userId}&month=${state.month}&year=${state.year}&week=${state.week||''}&include_progress=${ip}`, '_blank');
  }
}
function exportDTRExcel() {
  if (!state.userId) { alert('Load a report first.'); return; }
  const ip = $('#includeProgress').is(':checked') ? '1' : '0';
  if (state.month === 'all') {
    window.location.href = API_DIR + `/export_dtr_excel.php?user_id=${state.userId}&all_months=1&include_progress=${ip}`;
  } else {
    window.location.href = API_DIR + `/export_dtr_excel.php?user_id=${state.userId}&month=${state.month}&year=${state.year}&week=${state.week||''}&include_progress=${ip}`;
  }
}
function printDTR() {
  if (!state.userId) { alert('Load a report first.'); return; }
  const ip = $('#includeProgress').is(':checked') ? '1' : '0';
  if (state.month === 'all') {
    window.open(API_DIR + `/export_dtr_print.php?user_id=${state.userId}&all_months=1&include_progress=${ip}`, '_blank');
  } else {
    window.open(API_DIR + `/export_dtr_print.php?user_id=${state.userId}&month=${state.month}&year=${state.year}&week=${state.week||''}&include_progress=${ip}`, '_blank');
  }
}

// ── Other reports ─────────────────────────────────────────────────────────────
function selectReportType(type, el) {
  selectedReportType = type;
  $('.report-type-card').removeClass('selected');
  $(el).addClass('selected');
}
function genReport(format) {
  if (!selectedReportType) { alert('Please select a report type.'); return; }
  const name    = $('#rptName').val() || 'Report_' + new Date().toISOString().slice(0,10);
  const start   = $('#rptStart').val();
  const end     = $('#rptEnd').val();
  const summary = $('#rptSummary').is(':checked') ? '1' : '';
  const url     = `<?php echo APP_URL; ?>/admin/reports/generate_report.php`
    + `?report_type=${selectedReportType}&export_format=${format}`
    + `&start_date=${start}&end_date=${end}&report_name=${encodeURIComponent(name)}`
    + `&include_summary=${summary}`;
  window.open(url, '_blank');
}

// ── Month option gating (disable future months for current year) ─────────────
function updateMonthOptions() {
  const now         = new Date();
  const currentYear = now.getFullYear();
  const currentMonth= now.getMonth() + 1; // 1-based
  const selYear     = parseInt($('#yearSelect').val());
  const $month      = $('#monthSelect');

  $month.find('option').each(function() {
    const m = parseInt($(this).val());
    const isFuture = (selYear === currentYear && m > currentMonth)
                  || (selYear > currentYear);
    $(this).prop('disabled', isFuture);
    // If currently selected option becomes disabled, jump to current month
    if (isFuture && $(this).is(':selected')) {
      $month.val(selYear === currentYear ? currentMonth : 1);
    }
  });
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function fmtTime(dt) {
  if (!dt) return '-';
  const d = new Date(dt.replace(' ', 'T'));
  let h = d.getHours(), m = d.getMinutes(), ampm = 'AM';
  if (h >= 12) { ampm = 'PM'; if (h > 12) h -= 12; }
  if (h === 0) h = 12;
  return `${h}:${String(m).padStart(2,'0')} ${ampm}`;
}
function hoursToHM(hours) {
  const h = Math.floor(hours);
  const m = Math.round((hours - h) * 60);
  return [h, String(m).padStart(2,'0')];
}


</script>
</body>
</html>