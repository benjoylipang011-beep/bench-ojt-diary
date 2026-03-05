<?php
/**
 * Download Backup Handler
 * Allows downloading of backup files
 * Location: BENCH_OJT_JOURNEY/admin/handlers/download_backup.php
 */

// Include configuration
require_once __DIR__ . '/../../config/config.php';

// Check admin authentication
if (!is_logged_in() || get_user_role() !== 'admin') {
    die('Unauthorized access');
}

if (!isset($_GET['file'])) {
    die('No file specified');
}

$filename = basename($_GET['file']); // Prevent directory traversal
$backupDir = SITE_ROOT . '/backups';
$filepath = $backupDir . '/' . $filename;

// Security checks
if (!file_exists($filepath)) {
    die('File not found');
}

// Verify it's a SQL file
if (pathinfo($filename, PATHINFO_EXTENSION) !== 'sql') {
    die('Invalid file type');
}

// Verify the file is within the backups directory
$realBackupDir = realpath($backupDir);
$realFilePath = realpath($filepath);

if (strpos($realFilePath, $realBackupDir) !== 0) {
    die('Invalid file path');
}

// Log the download
log_activity('backup_downloaded', "Downloaded backup: {$filename}");

// Set headers for download
header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Output file
readfile($filepath);
exit;
?>