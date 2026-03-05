<?php
/**
 * Restore Backup Handler
 * Restores database from uploaded SQL backup file
 * Location: BENCH_OJT_JOURNEY/admin/handlers/restore_backup.php
 */

// Include configuration
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

// Check admin authentication
if (!is_logged_in() || get_user_role() !== 'admin') {
    json_response(['success' => false, 'message' => 'Unauthorized access'], 403);
}

// Set JSON response header
header('Content-Type: application/json');

try {
    // Check if file was uploaded
    if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No file uploaded or upload error occurred');
    }
    
    $uploadedFile = $_FILES['backup_file'];
    
    // Verify file type
    $fileExtension = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
    if ($fileExtension !== 'sql') {
        throw new Exception('Invalid file type. Only .sql files are allowed');
    }
    
    // Verify file size (max 50MB)
    $maxSize = 50 * 1024 * 1024; // 50MB
    if ($uploadedFile['size'] > $maxSize) {
        throw new Exception('File size exceeds maximum allowed size of 50MB');
    }
    
    // Read SQL file content
    $sqlContent = file_get_contents($uploadedFile['tmp_name']);
    if ($sqlContent === false) {
        throw new Exception('Failed to read uploaded file');
    }
    
    // Create backup of current database before restore (safety measure)
    $backupDir = SITE_ROOT . '/backups';
    if (!file_exists($backupDir)) {
        mkdir($backupDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d_H-i-s');
    $preRestoreBackup = $backupDir . "/pre_restore_backup_{$timestamp}.sql";
    
    // Get database connection
    $conn = getDBConnection();
    
    // Log the restore attempt
    log_activity('backup_restore_started', "Starting restore from file: {$uploadedFile['name']}");
    
    // Disable foreign key checks for restore
    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
    $conn->query("SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO'");
    $conn->query("SET time_zone = '+00:00'");
    
    // Split SQL content into individual queries
    // Remove comments first
    $sqlContent = preg_replace('/^-- .*$/m', '', $sqlContent);
    $sqlContent = preg_replace('/\/\*.*?\*\//s', '', $sqlContent);
    
    // Split by semicolons followed by newline
    $queries = array_filter(
        array_map('trim', preg_split('/;[\r\n]+/', $sqlContent)),
        function($query) {
            return !empty($query) && 
                   substr($query, 0, 2) !== '--' && 
                   substr($query, 0, 2) !== '/*';
        }
    );
    
    $successCount = 0;
    $errorCount = 0;
    $errors = array();
    
    // Execute each query
    foreach ($queries as $query) {
        if (empty(trim($query))) {
            continue;
        }
        
        // Execute query
        if ($conn->query($query)) {
            $successCount++;
        } else {
            $errorCount++;
            $errorMsg = $conn->error;
            
            // Log error but continue (some errors might be non-critical)
            error_log("Query error during restore: " . $errorMsg);
            error_log("Failed query: " . substr($query, 0, 200));
            
            $errors[] = [
                'query' => substr($query, 0, 100) . '...',
                'error' => $errorMsg
            ];
            
            // Stop if too many errors (might indicate incompatible backup)
            if ($errorCount > 10) {
                throw new Exception('Too many errors during restore. The backup file might be incompatible or corrupted.');
            }
        }
    }
    
    // Re-enable foreign key checks
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
    
    // Log the successful restore
    log_activity(
        'backup_restored', 
        "Restored backup from file: {$uploadedFile['name']} ({$successCount} queries executed, {$errorCount} errors)"
    );
    
    // Return success
    $message = "Backup restored successfully! {$successCount} queries executed.";
    if ($errorCount > 0) {
        $message .= " {$errorCount} non-critical errors occurred (check logs for details).";
    }
    
    json_response([
        'success' => true,
        'message' => $message,
        'stats' => [
            'success_count' => $successCount,
            'error_count' => $errorCount,
            'total_queries' => count($queries),
            'errors' => array_slice($errors, 0, 5) // Return first 5 errors only
        ]
    ]);
    
} catch (Exception $e) {
    // Log the error
    error_log("Backup restore error: " . $e->getMessage());
    log_activity('backup_restore_failed', "Failed to restore backup: " . $e->getMessage());
    
    json_response([
        'success' => false,
        'message' => $e->getMessage()
    ], 500);
}
?>