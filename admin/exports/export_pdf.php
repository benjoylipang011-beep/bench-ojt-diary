<?php
require_once __DIR__ . '/../../includes/session.php';
requireAdmin();

// Include TCPDF library
require_once __DIR__ . '/../../vendor/tecnickcom/tcpdf/tcpdf.php';

class ReportPDF extends TCPDF {
    // Page header
    public function Header() {
        // Logo
        $image_file = __DIR__ . '/../../assets/images/logo.png';
        if (file_exists($image_file)) {
            $this->Image($image_file, 10, 10, 25, 0, 'PNG');
        }
        
        // Set font
        $this->SetFont('helvetica', 'B', 16);
        
        // Title
        $this->Cell(0, 10, 'Bench OJT Journey', 0, 1, 'C');
        
        // Report subtitle
        $this->SetFont('helvetica', '', 12);
        $this->SetTextColor(144, 144, 165);
        $this->Cell(0, 8, 'Student Performance Report', 0, 1, 'C');
        
        // Line break
        $this->Ln(5);
    }
    
    // Page footer
    public function Footer() {
        // Position at 15 mm from bottom
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(107, 114, 128);
        
        // Page number
        $this->Cell(0, 10, 'Page ' . $this->getAliasNumPage() . ' of ' . $this->getAliasNbPages(), 0, 0, 'L');
        
        // Generated date
        $this->Cell(0, 10, 'Generated on ' . date('F d, Y'), 0, 0, 'R');
    }
}

// Get report parameters
$report_type = $_GET['type'] ?? 'overview';
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$department = $_GET['department'] ?? 'all';

// Create new PDF document
$pdf = new ReportPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Bench OJT System');
$pdf->SetAuthor('Bench Admin');
$pdf->SetTitle('OJT Performance Report');
$pdf->SetSubject('Student Performance Analysis');
$pdf->SetKeywords('OJT, Report, Performance, Students');

// Set margins
$pdf->SetMargins(15, 35, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(10);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, 25);

// Add a page
$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', '', 10);

// Report Period
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(31, 41, 55);
$pdf->Cell(0, 10, 'Report Period', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 11);
$pdf->SetTextColor(107, 114, 128);
$pdf->Cell(0, 8, date('F d, Y', strtotime($start_date)) . ' to ' . date('F d, Y', strtotime($end_date)), 0, 1, 'L');
$pdf->Ln(5);

// Summary Statistics Section
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(31, 41, 55);
$pdf->Cell(0, 10, 'Summary Statistics', 0, 1, 'L');
$pdf->Ln(3);

// Summary table data
$summary = [
    ['Total Students', '47', 'Active Students', '45'],
    ['Total Hours Logged', '1,248', 'Average Attendance', '94%'],
    ['Tasks Completed', '89', 'Completion Rate', '85%']
];

// Set fill color for table headers
$pdf->SetFillColor(243, 244, 246);
$pdf->SetTextColor(31, 41, 55);
$pdf->SetFont('helvetica', '', 10);

// Create summary grid
$colWidth = ($pdf->getPageWidth() - 30) / 4;

foreach ($summary as $row) {
    // First column pair
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell($colWidth, 10, $row[0], 1, 0, 'L', true);
    $pdf->SetFont('helvetica', '', 11);
    $pdf->Cell($colWidth, 10, $row[1], 1, 0, 'C', false);
    
    // Second column pair
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell($colWidth, 10, $row[2], 1, 0, 'L', true);
    $pdf->SetFont('helvetica', '', 11);
    $pdf->Cell($colWidth, 10, $row[3], 1, 1, 'C', false);
}

$pdf->Ln(10);

// Student Performance Details Section
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(31, 41, 55);
$pdf->Cell(0, 10, 'Student Performance Details', 0, 1, 'L');
$pdf->Ln(3);

// Table header
$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(144, 144, 165);
$pdf->SetTextColor(255, 255, 255);
$header = array('Student Name', 'Department', 'Hours', 'Tasks', 'Rating', 'Status');
$w = array(45, 35, 22, 22, 22, 28);

for($i = 0; $i < count($header); $i++) {
    $pdf->Cell($w[$i], 10, $header[$i], 1, 0, 'C', true);
}
$pdf->Ln();

// Table data
$pdf->SetFont('helvetica', '', 9);
$pdf->SetTextColor(31, 41, 55);

// Sample student data
$students = [
    ['Benjoy Lipang', 'Frontend', '148', '12', '9.2/10', 'Active'],
    ['Joyben Lipang', 'Backend', '132', '10', '8.7/10', 'Active'],
    ['John Doe', 'Design', '115', '8', '8.1/10', 'Pending'],
    ['Jane Smith', 'Frontend', '98', '7', '7.8/10', 'Active'],
    ['Mike Johnson', 'Backend', '87', '6', '7.5/10', 'Active']
];

$fill = false;
foreach($students as $row) {
    $pdf->SetFillColor(249, 250, 251);
    for($i = 0; $i < count($row); $i++) {
        $align = ($i == 0 || $i == 1 || $i == 5) ? 'L' : 'C';
        $pdf->Cell($w[$i], 10, $row[$i], 'LR', 0, $align, $fill);
    }
    $pdf->Ln();
    $fill = !$fill;
}

// Closing line
$pdf->Cell(array_sum($w), 0, '', 'T');
$pdf->Ln(10);

// Performance Insights Section
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(31, 41, 55);
$pdf->Cell(0, 10, 'Performance Insights', 0, 1, 'L');
$pdf->Ln(3);

$pdf->SetFont('helvetica', '', 10);
$pdf->SetTextColor(107, 114, 128);

$insights = [
    '• Average hours logged per student: 26.5 hours',
    '• Top performing department: Frontend Development (9.2/10 avg)',
    '• Task completion rate: 85% (target: 80%)',
    '• Attendance rate: 94% (exceeds target of 90%)',
    '• Student engagement: High across all departments'
];

foreach ($insights as $insight) {
    $pdf->MultiCell(0, 6, $insight, 0, 'L');
}

$pdf->Ln(5);

// Recommendations Section
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(31, 41, 55);
$pdf->Cell(0, 10, 'Recommendations', 0, 1, 'L');
$pdf->Ln(3);

$pdf->SetFont('helvetica', '', 10);
$pdf->SetTextColor(107, 114, 128);

$recommendations = [
    '• Continue mentorship programs for top performers',
    '• Provide additional support for students with pending status',
    '• Maintain current attendance tracking mechanisms',
    '• Consider increasing task complexity for advanced students',
    '• Schedule regular performance review sessions'
];

foreach ($recommendations as $recommendation) {
    $pdf->MultiCell(0, 6, $recommendation, 0, 'L');
}

$pdf->Ln(10);

// Notes section
$pdf->SetFont('helvetica', 'I', 9);
$pdf->SetTextColor(156, 163, 175);
$pdf->MultiCell(0, 5, 'Note: This report is generated automatically by the Bench OJT Journey System. All data is current as of the report generation date. For any discrepancies or questions, please contact the system administrator or your program coordinator.', 0, 'L');

// Output PDF
$filename = 'ojt_report_' . date('Y-m-d_His') . '.pdf';
$pdf->Output($filename, 'D');
?>