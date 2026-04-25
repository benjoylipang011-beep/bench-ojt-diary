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
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://unpkg.com/lucide@latest"></script>
<link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/admin-sidebar.css">
<link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/admin-main.css">
<style>
/* ── Base ── */
*{box-sizing:border-box}
body{background:#f5f7fa;font-family:'Inter',sans-serif;margin:0}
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
.checkbox-group{padding-top:6px;display:flex;align-items:center;gap:8px}
.checkbox-group input{width:16px;height:16px;cursor:pointer;accent-color:#4facfe}
.checkbox-group label{font-weight:500;color:#2c3e50;font-size:13px;cursor:pointer}
.checkbox-col{display:flex;flex-direction:column;justify-content:flex-end;gap:8px;padding-bottom:2px}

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

/* ════════════════════════════════════════════
   OJT JOURNAL ENTRIES STYLES
   ════════════════════════════════════════════ */

/* Section wrapper */
.ojt-entries-section{margin-top:24px}

/* Month block (collapsible header + cards) */
.ojt-month-block{margin-bottom:20px;border-radius:12px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.07)}

.ojt-month-header{
  display:flex;align-items:center;justify-content:space-between;
  background:linear-gradient(135deg,#1a2942 0%,#2c3e50 100%);
  color:#fff;padding:14px 20px;cursor:pointer;user-select:none;
  transition:background .2s
}
.ojt-month-header:hover{background:linear-gradient(135deg,#22354f 0%,#34495e 100%)}
.ojt-month-header-left{display:flex;align-items:center;gap:14px}
.ojt-month-icon{font-size:18px;opacity:.85}
.ojt-month-title{font-size:15px;font-weight:700;letter-spacing:.3px}
.ojt-month-meta{font-size:12px;opacity:.75;margin-top:2px}
.ojt-month-header-right{display:flex;align-items:center;gap:14px}
.ojt-month-hrs-badge{
  background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.3);
  padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700
}
.ojt-month-chevron{font-size:14px;opacity:.8;transition:transform .3s}
.ojt-month-chevron.open{transform:rotate(180deg)}

/* Cards container */
.ojt-cards-wrap{background:#f8f9fb;padding:16px;display:flex;flex-direction:column;gap:14px}

/* Single entry card */
.ojt-entry-card{
  background:#fff;border-radius:10px;
  box-shadow:0 1px 6px rgba(0,0,0,.07);
  border:1px solid #eef0f3;
  display:flex;gap:0;overflow:hidden;
  transition:box-shadow .2s,transform .2s
}
.ojt-entry-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.12);transform:translateY(-1px)}

/* Date column */
.ojt-entry-date{
  display:flex;flex-direction:column;align-items:center;justify-content:center;
  min-width:68px;padding:16px 10px;
  background:linear-gradient(160deg,#eef4ff 0%,#e8f0fe 100%);
  border-right:1px solid #dde6f5;text-align:center
}
.ojt-date-month{font-size:10px;font-weight:700;color:#4a6fa5;text-transform:uppercase;letter-spacing:.5px}
.ojt-date-day{font-size:28px;font-weight:800;color:#1e3a5f;line-height:1.1}
.ojt-date-weekday{font-size:10px;color:#7a90ad;margin-top:2px;font-weight:600}

/* Content column */
.ojt-entry-content{flex:1;padding:14px 18px;min-width:0}
.ojt-entry-title{font-size:14px;font-weight:700;color:#1e2d3d;margin-bottom:6px;line-height:1.3}
.ojt-entry-desc{font-size:12.5px;color:#5a6a7a;line-height:1.6;
  display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.ojt-entry-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px;align-items:center}
.ojt-meta-tag{display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;
  padding:3px 9px;border-radius:12px;white-space:nowrap}
.ojt-meta-supervisor{background:#e8f4f8;color:#1a6580}
.ojt-meta-skills{background:#f0f4ff;color:#3456a0}
.ojt-meta-status-approved{background:#d4edda;color:#155724}
.ojt-meta-status-pending{background:#fff3cd;color:#856404}
.ojt-meta-status-rejected{background:#f8d7da;color:#721c24}

/* Hours badge (right column) */
.ojt-entry-hours{
  display:flex;flex-direction:column;align-items:center;justify-content:center;
  min-width:72px;padding:16px 12px;background:#f0f7ff;border-left:1px solid #dde6f5;text-align:center
}
.ojt-hrs-num{font-size:26px;font-weight:800;
  background:linear-gradient(135deg,#4facfe,#00f2fe);
  -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;line-height:1}
.ojt-hrs-lbl{font-size:10px;color:#7f8c8d;font-weight:700;text-transform:uppercase;letter-spacing:.5px;margin-top:3px}

/* Empty state */
.ojt-empty{text-align:center;padding:32px 20px;color:#aab;font-size:13px}
.ojt-empty i{font-size:36px;margin-bottom:10px;opacity:.4;display:block}

/* Month total footer */
.ojt-month-footer{
  display:flex;justify-content:flex-end;align-items:center;
  padding:10px 20px;background:#fff;border-top:1px solid #eef0f3;
  font-size:12px;color:#7f8c8d
}
.ojt-month-footer strong{color:#2c3e50;margin-left:6px}

/* Inline entries in "All Months" DTR table */
.dtr-entries-row td{padding:0!important;border:none!important}
.dtr-entries-inline{padding:12px 16px;background:linear-gradient(90deg,#f0f7ff,#f8f9fb)}

@media(max-width:1024px){
  .main-content-wrapper{padding-top:4rem!important}
}

@media(max-width:768px){
  .reports-wrapper{padding:12px}
  .filter-row{grid-template-columns:1fr}
  .btn-row{flex-direction:column}
  .btn{width:100%;justify-content:center}
  .ojt-entry-card{flex-wrap:wrap}
  .ojt-entry-date{min-width:100%;flex-direction:row;gap:10px;justify-content:flex-start;
    padding:10px 14px;border-right:none;border-bottom:1px solid #dde6f5}
  .ojt-entry-hours{min-width:100%;flex-direction:row;gap:10px;
    border-left:none;border-top:1px solid #dde6f5;justify-content:flex-end}
}

/* Ensure sidebar font inherits Inter */
.admin-sidebar, .admin-sidebar *{font-family:'Inter',sans-serif}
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
            <!-- Checkboxes column -->
            <div class="form-group checkbox-col">
              <div class="checkbox-group">
                <input type="checkbox" id="includeProgress" checked>
                <label for="includeProgress">Include Progress Summary</label>
              </div>
              <div class="checkbox-group">
                <input type="checkbox" id="includeEntries" checked>
                <label for="includeEntries"><i class="fas fa-book" style="color:#4facfe;font-size:11px"></i> Include OJT Entries</label>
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

        <!-- ══ OJT JOURNAL ENTRIES SECTION ══════════════════════════════════ -->
        <div id="ojtEntriesSection" style="display:none">
          <div class="card-header" style="background:#fff;border-radius:10px 10px 0 0;border:1px solid #ecf0f1;border-bottom:none;margin-top:4px">
            <i class="fas fa-book-open" style="color:#4facfe"></i>
            <h5>OJT Journal Entries</h5>
            <span id="ojtEntriesCount" style="margin-left:auto;font-size:12px;color:#7f8c8d;font-weight:500"></span>
          </div>
          <div id="ojtEntriesContent" class="ojt-entries-section"></div>
        </div>

      </div><!-- /#reportContent -->


    </div><!-- /.reports-wrapper -->
  </div><!-- /.main-content-wrapper -->
</div><!-- /.admin-container -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script>
const API     = '<?php echo rtrim(str_replace("\\", "/", dirname($_SERVER["PHP_SELF"])), "/"); ?>/api/get_dtr_data.php';
const API_DIR = '<?php echo rtrim(str_replace("\\", "/", dirname($_SERVER["PHP_SELF"])), "/"); ?>/api';

const state = { userId: null, month: null, year: null, week: null };

// ── Boot ──────────────────────────────────────────────────────────────────────
$(function() {
  loadUsers();
  updateMonthOptions();
  onMonthChange();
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
        html += `<option value="all" style="font-weight:700;background:#e8f0fe;">👥 All Students (${r.users.length})</option>`;
        html += '<option disabled>──────────────────────</option>';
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

  // ── ALL STUDENTS mode ────────────────────────────────────────────────────
  if (state.userId === 'all') {
    const $btn = $('button.btn-primary').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Loading all students...');
    const ip = $('#includeProgress').is(':checked') ? '1' : '0';
    const ie = $('#includeEntries').is(':checked')  ? '1' : '0';
    const params = state.month === 'all'
      ? { action: 'get_all_students_dtr', all_months: 1, include_entries: ie }
      : { action: 'get_all_students_dtr', month: state.month, year: state.year, include_entries: ie };
    $.getJSON(API, params, function(r) {
      $btn.prop('disabled', false).html('<i class="fas fa-search"></i> Load DTR Report');
      if (!r.success) { alert('Error: ' + r.error); return; }
      renderAllStudentsSummary(r);
      $('#weekTabs').html('');
      $('#reportContent').show();
      $('#noReportMsg').hide();
      $('#btnPDF,#btnExcel,#btnPrint').prop('disabled', false);
      $('#noDataWarning').hide();
      $('#ojtEntriesSection').hide();
    }).fail(function(xhr) {
      $btn.prop('disabled', false).html('<i class="fas fa-search"></i> Load DTR Report');
      alert('Error loading all students: ' + xhr.statusText);
    });
    return;
  }

  // ── Single student ───────────────────────────────────────────────────────
  if (state.month === 'all') {
    $.getJSON(API, { action: 'get_all_months_dtr', user_id: state.userId }, function(r) {
      if (!r.success) { alert('Error: ' + r.error); return; }
      renderAllMonths(r);
      $('#weekTabs').html('');
      $('#reportContent').show();
      $('#noReportMsg').hide();
      $('#btnPDF,#btnExcel,#btnPrint').prop('disabled', false);
      $('#noDataWarning').hide();
      renderOjtEntriesFromAllMonths(r.months);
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
      loadOjtEntries(state.userId, state.month, state.year);
    });
  }
}

// ── Render all-students summary in preview panel ──────────────────────────────
function renderAllStudentsSummary(r) {
  const count = r.students.length;
  const period = r.period_label || (state.month === 'all' ? 'Full OJT Period' : new Date(state.year, state.month - 1).toLocaleString('default', { month: 'long' }) + ' ' + state.year);

  $('#rName').html(`<strong>All Students</strong> <span style="font-size:13px;color:#7f8c8d;font-weight:400">(${count} students)</span>`);
  $('#rDept').text('All Departments');
  $('#rEmail').text('—');
  $('#rCompany').text('OBX Solution Technology');
  $('#rPosition').text('OJT Students');
  $('#rPeriod').text(period);

  // Aggregate progress totals
  let totalCompleted = 0, totalRequired = 0;
  r.students.forEach(s => {
    totalCompleted += s.progress?.completed_hours || 0;
    totalRequired  += s.progress?.required_hours || 0;
  });
  const remaining = Math.max(0, totalRequired - totalCompleted);
  const pct = totalRequired > 0 ? Math.round(totalCompleted / totalRequired * 100) : 0;
  const fmtH = h => { const hh = Math.floor(h), mm = Math.round((h - hh)*60); return `${hh}h ${String(mm).padStart(2,'0')}m`; };
  $('#pCompleted').text(fmtH(totalCompleted));
  $('#pRequired').text(fmtH(totalRequired));
  $('#pRemaining').text(fmtH(remaining));
  $('#pPct').text(pct + '%');
  $('#pBar').css('width', Math.min(100, pct) + '%');
  $('#pBarTxt').text(`${fmtH(totalCompleted)} / ${fmtH(totalRequired)} (${pct}%)`);

  // Build a condensed table showing one row per student
  let rows = '';
  r.students.forEach((s, i) => {
    const u = s.user, prog = s.progress;
    const os = s.overall_summary || {};
    rows += `<tr>
      <td colspan="8" style="background:linear-gradient(135deg,#2c3e50,#3d5166);color:#fff;padding:9px 12px;font-weight:700;font-size:13px;text-align:left;letter-spacing:.3px;">
        👤 ${escHtml(u.full_name || u.name || '')}
        <span style="font-weight:400;font-size:11px;opacity:.8;margin-left:8px;">${escHtml(u.department || '')} &bull; ${escHtml(u.student_id || '')}</span>
      </td>
    </tr>
    <tr style="background:#e8f4fd;font-size:12px;color:#2c3e50;">
      <td colspan="5" style="padding:6px 12px;">
        <span style="margin-right:14px;"><strong>Present:</strong> ${os.present_days ?? 0}</span>
        <span style="margin-right:14px;"><strong>Absent:</strong> ${os.absent_days ?? 0}</span>
        <span style="margin-right:14px;"><strong>Late:</strong> ${os.late_days ?? 0}</span>
        <span style="margin-right:14px;"><strong>Excused:</strong> ${os.excused_days ?? 0}</span>
        <span style="margin-right:14px;"><strong>Holiday:</strong> ${os.holiday_days ?? 0}</span>
        <span><strong>Working Days:</strong> ${os.total_days ?? 0}</span>
      </td>
      <td colspan="2" style="padding:6px 8px;text-align:center;"><strong>${os.formatted_hours || '0h 00m'}</strong></td>
      <td style="padding:6px 8px;text-align:center;">
        <span style="font-size:11px;background:#d4edda;color:#155724;padding:3px 8px;border-radius:12px;font-weight:700;">
          ${prog?.progress_percentage ?? 0}%
        </span>
      </td>
    </tr>
    <tr><td colspan="8" style="height:4px;background:#f5f7fa;border:none;"></td></tr>`;
  });

  $('#dtrBody').html(rows);

  // Aggregate summary totals
  let totP=0, totA=0, totL=0, totE=0, totH=0, totS=0, totD=0, totHrs=0;
  r.students.forEach(s => {
    const os = s.overall_summary || {};
    totP += os.present_days    || 0;
    totA += os.absent_days     || 0;
    totL += os.late_days       || 0;
    totE += os.excused_days    || 0;
    totH += os.holiday_days    || 0;
    totS += os.suspended_days  || 0;
    totD += os.total_days      || 0;
    totHrs += os.total_hours   || 0;
  });
  const fmtTotal = h => { const hh = Math.floor(h), mm = Math.round((h - hh)*60); return `${hh}h ${String(mm).padStart(2,'0')}m`; };
  $('#sTotalHours').text(fmtTotal(totHrs));
  $('#sPresent').text(totP);
  $('#sAbsent').text(totA);
  $('#sLate').text(totL);
  $('#sExcused').text(totE);
  $('#sHoliday').text(totH);
  $('#sSuspended').text(totS);
  $('#sTotal').text(totD);
}

function fetchDTR(userId, month, year, week, cb) {
  $.getJSON(API, { action:'get_dtr', user_id:userId, month, year, week:week||'' }, function(r) {
    if (r.success) cb(r);
    else alert('Error: ' + r.error);
  });
}

// ── Load OJT Entries (single month) ──────────────────────────────────────────
function loadOjtEntries(userId, month, year) {
  const showEntries = $('#includeEntries').is(':checked');
  if (!showEntries) {
    $('#ojtEntriesSection').hide();
    return;
  }
  $.getJSON(API, { action: 'get_ojt_entries', user_id: userId, month: month, year: year }, function(r) {
    if (!r.success) return;
    if (r.total === 0) {
      $('#ojtEntriesSection').hide();
      return;
    }
    $('#ojtEntriesCount').text(r.total + ' entr' + (r.total === 1 ? 'y' : 'ies'));
    let html = '';
    r.entries.forEach(function(group) {
      html += buildMonthBlock(group, true);
    });
    $('#ojtEntriesContent').html(html);
    $('#ojtEntriesSection').show();
  });
}

// ── Render OJT Entries from All-Months response ───────────────────────────────
function renderOjtEntriesFromAllMonths(months) {
  const showEntries = $('#includeEntries').is(':checked');
  if (!showEntries) {
    $('#ojtEntriesSection').hide();
    return;
  }

  let totalEntries = 0;
  let html = '';

  months.forEach(function(mData) {
    if (!mData.ojt_entries || mData.ojt_entries.length === 0) return;
    totalEntries += mData.ojt_entries.length;

    // Build group object matching format from get_ojt_entries
    const totalHrs = mData.ojt_entries.reduce((s, e) => s + (parseInt(e.hours_spent) || 0), 0);
    const group = {
      month_label: mData.label,
      entries: mData.ojt_entries,
      total_hours: totalHrs,
    };
    html += buildMonthBlock(group, true);
  });

  if (totalEntries === 0) {
    $('#ojtEntriesSection').hide();
    return;
  }

  $('#ojtEntriesCount').text(totalEntries + ' entr' + (totalEntries === 1 ? 'y' : 'ies'));
  $('#ojtEntriesContent').html(html);
  $('#ojtEntriesSection').show();
}

// ── Build a collapsible month block ──────────────────────────────────────────
function buildMonthBlock(group, startOpen) {
  const count = group.entries.length;
  const openClass = startOpen ? 'open' : '';
  const blockId = 'ojt-block-' + group.month_label.replace(/\s/g,'');

  let cards = '';
  group.entries.forEach(function(e) {
    const d = new Date(e.entry_date + 'T00:00:00');
    const mon  = d.toLocaleString('default', { month: 'short' }).toUpperCase();
    const day  = d.getDate();
    const wday = d.toLocaleString('default', { weekday: 'short' });

    const statusClass = e.approval_status === 'approved' ? 'ojt-meta-status-approved'
                      : e.approval_status === 'rejected' ? 'ojt-meta-status-rejected'
                      : 'ojt-meta-status-pending';
    const statusIcon  = e.approval_status === 'approved' ? 'fa-check-circle'
                      : e.approval_status === 'rejected' ? 'fa-times-circle'
                      : 'fa-clock';

    const supervisorTag = e.supervisor
      ? `<span class="ojt-meta-tag ojt-meta-supervisor"><i class="fas fa-user-tie" style="font-size:10px"></i>${escHtml(e.supervisor)}</span>` : '';
    const skillsTag = e.skills
      ? `<span class="ojt-meta-tag ojt-meta-skills"><i class="fas fa-code" style="font-size:10px"></i>${escHtml(e.skills)}</span>` : '';

    cards += `
      <div class="ojt-entry-card">
        <div class="ojt-entry-date">
          <div class="ojt-date-month">${mon}</div>
          <div class="ojt-date-day">${day}</div>
          <div class="ojt-date-weekday">${wday}</div>
        </div>
        <div class="ojt-entry-content">
          <div class="ojt-entry-title">${escHtml(e.title)}</div>
          <div class="ojt-entry-desc">${escHtml(e.description)}</div>
          <div class="ojt-entry-meta">
            <span class="ojt-meta-tag ${statusClass}">
              <i class="fas ${statusIcon}" style="font-size:10px"></i>${capitalize(e.approval_status)}
            </span>
            ${supervisorTag}
            ${skillsTag}
          </div>
        </div>
        <div class="ojt-entry-hours">
          <div class="ojt-hrs-num">${e.hours_spent || 0}</div>
          <div class="ojt-hrs-lbl">hrs</div>
        </div>
      </div>`;
  });

  return `
    <div class="ojt-month-block">
      <div class="ojt-month-header" onclick="toggleOjtBlock('${blockId}', this)">
        <div class="ojt-month-header-left">
          <span class="ojt-month-icon">📅</span>
          <div>
            <div class="ojt-month-title">${group.month_label}</div>
            <div class="ojt-month-meta">${count} activit${count===1?'y':'ies'}</div>
          </div>
        </div>
        <div class="ojt-month-header-right">
          <span class="ojt-month-hrs-badge">${group.total_hours}.0 hrs</span>
          <i class="fas fa-chevron-down ojt-month-chevron ${openClass}"></i>
        </div>
      </div>
      <div id="${blockId}" class="ojt-cards-wrap" style="${startOpen?'':'display:none'}">
        ${cards}
        <div class="ojt-month-footer">
          Month total: <strong>${group.total_hours}.0 hrs</strong>
        </div>
      </div>
    </div>`;
}

// Toggle expand/collapse
function toggleOjtBlock(blockId, header) {
  const $wrap = $('#' + blockId);
  const $chev = $(header).find('.ojt-month-chevron');
  $wrap.slideToggle(250, function() {
    $chev.toggleClass('open', $wrap.is(':visible'));
  });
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

// ── Render all months ────────────────────────────────────────────────────────
function renderAllMonths(r) {
  const u = r.user, p = r.progress;
  const monthNames = ['','January','February','March','April','May','June','July','August','September','October','November','December'];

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

// ── Export DTR ────────────────────────────────────────────────────────────────
function exportDTRPDF() {
  if (!state.userId) { alert('Load a report first.'); return; }
  const ip = $('#includeProgress').is(':checked') ? '1' : '0';
  const ie = $('#includeEntries').is(':checked')  ? '1' : '0';
  if (state.userId === 'all') {
    const params = state.month === 'all'
      ? `all_students=1&all_months=1&include_progress=${ip}&include_entries=${ie}`
      : `all_students=1&month=${state.month}&year=${state.year}&include_progress=${ip}&include_entries=${ie}`;
    window.open(API_DIR + `/export_dtr_pdf.php?${params}`, '_blank');
  } else if (state.month === 'all') {
    window.open(API_DIR + `/export_dtr_pdf.php?user_id=${state.userId}&all_months=1&include_progress=${ip}&include_entries=${ie}`, '_blank');
  } else {
    window.open(API_DIR + `/export_dtr_pdf.php?user_id=${state.userId}&month=${state.month}&year=${state.year}&week=${state.week||''}&include_progress=${ip}&include_entries=${ie}`, '_blank');
  }
}
function exportDTRExcel() {
  if (!state.userId) { alert('Load a report first.'); return; }
  const ip = $('#includeProgress').is(':checked') ? '1' : '0';
  const ie = $('#includeEntries').is(':checked')  ? '1' : '0';
  if (state.userId === 'all') {
    const params = state.month === 'all'
      ? `all_students=1&all_months=1&include_progress=${ip}&include_entries=${ie}`
      : `all_students=1&month=${state.month}&year=${state.year}&include_progress=${ip}&include_entries=${ie}`;
    window.location.href = API_DIR + `/export_dtr_excel.php?${params}`;
  } else if (state.month === 'all') {
    window.location.href = API_DIR + `/export_dtr_excel.php?user_id=${state.userId}&all_months=1&include_progress=${ip}&include_entries=${ie}`;
  } else {
    window.location.href = API_DIR + `/export_dtr_excel.php?user_id=${state.userId}&month=${state.month}&year=${state.year}&week=${state.week||''}&include_progress=${ip}&include_entries=${ie}`;
  }
}
function printDTR() {
  if (!state.userId) { alert('Load a report first.'); return; }
  const ip = $('#includeProgress').is(':checked') ? '1' : '0';
  const ie = $('#includeEntries').is(':checked')  ? '1' : '0';
  if (state.userId === 'all') {
    const params = state.month === 'all'
      ? `all_students=1&all_months=1&include_progress=${ip}&include_entries=${ie}`
      : `all_students=1&month=${state.month}&year=${state.year}&include_progress=${ip}&include_entries=${ie}`;
    window.open(API_DIR + `/export_dtr_print.php?${params}`, '_blank');
  } else if (state.month === 'all') {
    window.open(API_DIR + `/export_dtr_print.php?user_id=${state.userId}&all_months=1&include_progress=${ip}&include_entries=${ie}`, '_blank');
  } else {
    window.open(API_DIR + `/export_dtr_print.php?user_id=${state.userId}&month=${state.month}&year=${state.year}&week=${state.week||''}&include_progress=${ip}&include_entries=${ie}`, '_blank');
  }
}

// ── Month option gating ───────────────────────────────────────────────────────
function updateMonthOptions() {
  const now         = new Date();
  const currentYear = now.getFullYear();
  const currentMonth= now.getMonth() + 1;
  const selYear     = parseInt($('#yearSelect').val());
  const $month      = $('#monthSelect');

  $month.find('option').each(function() {
    const m = parseInt($(this).val());
    const isFuture = (selYear === currentYear && m > currentMonth)
                  || (selYear > currentYear);
    $(this).prop('disabled', isFuture);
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
function escHtml(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function capitalize(str) {
  if (!str) return '';
  return str.charAt(0).toUpperCase() + str.slice(1);
}
</script>
</body>
</html>