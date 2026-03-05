<?php
/**
 * Backup System Setup Verification
 * 
 * Run this file to verify your backup system is properly configured
 * Place in: BENCH_OJT_JOURNEY/admin/handlers/verify_backup_setup.php
 * Access via: http://yourdomain.com/BENCH_OJT_JOURNEY/admin/handlers/verify_backup_setup.php
 */

// Start output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup System Verification</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }
        .check-item {
            padding: 15px;
            margin: 10px 0;
            border-radius: 8px;
            border-left: 4px solid #ddd;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .check-item.success {
            background: #d4edda;
            border-color: #28a745;
        }
        .check-item.error {
            background: #f8d7da;
            border-color: #dc3545;
        }
        .check-item.warning {
            background: #fff3cd;
            border-color: #ffc107;
        }
        .icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
            flex-shrink: 0;
        }
        .success .icon {
            background: #28a745;
            color: white;
        }
        .error .icon {
            background: #dc3545;
            color: white;
        }
        .warning .icon {
            background: #ffc107;
            color: #333;
        }
        .message {
            flex: 1;
        }
        .message strong {
            display: block;
            margin-bottom: 4px;
            font-size: 15px;
        }
        .message small {
            color: #666;
            font-size: 13px;
        }
        .summary {
            margin-top: 30px;
            padding: 20px;
            background: #e7f3ff;
            border-radius: 8px;
            border-left: 4px solid #2196F3;
        }
        .summary h2 {
            color: #1976d2;
            margin-bottom: 10px;
            font-size: 20px;
        }
        .summary ul {
            margin-left: 20px;
            color: #555;
        }
        .summary li {
            margin: 5px 0;
        }
        .code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            color: #e83e8c;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Backup System Verification</h1>
        <p class="subtitle">Checking if your backup system is properly configured...</p>
        
        <?php
        $checks = [];
        $errors = 0;
        $warnings = 0;
        $success = 0;
        
        // Check 1: Database config file
        $dbConfigPath = __DIR__ . '/../../includes/db_config.php';
        if (file_exists($dbConfigPath)) {
            $checks[] = [
                'status' => 'success',
                'title' => 'Database Config Found',
                'message' => 'db_config.php exists at: ' . $dbConfigPath
            ];
            $success++;
        } else {
            $checks[] = [
                'status' => 'error',
                'title' => 'Database Config Missing',
                'message' => 'db_config.php not found at: ' . $dbConfigPath
            ];
            $errors++;
        }
        
        // Check 2: Handler files
        $handlers = [
            'create_backup.php' => 'Create Backup Handler',
            'restore_backup.php' => 'Restore Backup Handler',
            'download_backup.php' => 'Download Backup Handler'
        ];
        
        foreach ($handlers as $file => $name) {
            $filePath = __DIR__ . '/' . $file;
            if (file_exists($filePath)) {
                $checks[] = [
                    'status' => 'success',
                    'title' => $name . ' Found',
                    'message' => $file . ' is present'
                ];
                $success++;
            } else {
                $checks[] = [
                    'status' => 'error',
                    'title' => $name . ' Missing',
                    'message' => $file . ' not found in handlers directory'
                ];
                $errors++;
            }
        }
        
        // Check 3: Backups directory
        $backupDir = __DIR__ . '/../../backups';
        if (file_exists($backupDir)) {
            if (is_writable($backupDir)) {
                $checks[] = [
                    'status' => 'success',
                    'title' => 'Backups Directory Writable',
                    'message' => 'Directory exists and is writable: ' . $backupDir
                ];
                $success++;
            } else {
                $checks[] = [
                    'status' => 'warning',
                    'title' => 'Backups Directory Not Writable',
                    'message' => 'Directory exists but cannot write. Run: chmod 755 ' . $backupDir
                ];
                $warnings++;
            }
        } else {
            $checks[] = [
                'status' => 'warning',
                'title' => 'Backups Directory Missing',
                'message' => 'Will be created automatically on first backup. Path: ' . $backupDir
            ];
            $warnings++;
        }
        
        // Check 4: MySQLi extension
        if (extension_loaded('mysqli')) {
            $checks[] = [
                'status' => 'success',
                'title' => 'MySQLi Extension Loaded',
                'message' => 'PHP mysqli extension is available'
            ];
            $success++;
        } else {
            $checks[] = [
                'status' => 'error',
                'title' => 'MySQLi Extension Missing',
                'message' => 'PHP mysqli extension is not loaded. Install it to use backup system.'
            ];
            $errors++;
        }
        
        // Check 5: PHP Upload settings
        $uploadMaxSize = ini_get('upload_max_filesize');
        $postMaxSize = ini_get('post_max_size');
        
        if ($uploadMaxSize && $postMaxSize) {
            $checks[] = [
                'status' => 'success',
                'title' => 'PHP Upload Configured',
                'message' => "upload_max_filesize: {$uploadMaxSize}, post_max_size: {$postMaxSize}"
            ];
            $success++;
        } else {
            $checks[] = [
                'status' => 'warning',
                'title' => 'PHP Upload Limits',
                'message' => 'Could not determine upload limits. Check php.ini settings.'
            ];
            $warnings++;
        }
        
        // Check 6: Settings page
        $settingsPath = __DIR__ . '/../settings.php';
        if (file_exists($settingsPath)) {
            $checks[] = [
                'status' => 'success',
                'title' => 'Settings Page Found',
                'message' => 'settings.php is present'
            ];
            $success++;
        } else {
            $checks[] = [
                'status' => 'warning',
                'title' => 'Settings Page Not Found',
                'message' => 'settings.php might be in a different location'
            ];
            $warnings++;
        }
        
        // Display all checks
        foreach ($checks as $check) {
            $icon = $check['status'] === 'success' ? '✓' : ($check['status'] === 'error' ? '✗' : '!');
            echo "<div class='check-item {$check['status']}'>";
            echo "<div class='icon'>{$icon}</div>";
            echo "<div class='message'>";
            echo "<strong>{$check['title']}</strong>";
            echo "<small>{$check['message']}</small>";
            echo "</div>";
            echo "</div>";
        }
        
        // Summary
        $total = $success + $errors + $warnings;
        $statusClass = $errors > 0 ? 'error' : ($warnings > 0 ? 'warning' : 'success');
        ?>
        
        <div class="summary">
            <h2>📊 Summary</h2>
            <ul>
                <li><strong>Total Checks:</strong> <?php echo $total; ?></li>
                <li><strong style="color: #28a745;">✓ Passed:</strong> <?php echo $success; ?></li>
                <li><strong style="color: #ffc107;">! Warnings:</strong> <?php echo $warnings; ?></li>
                <li><strong style="color: #dc3545;">✗ Errors:</strong> <?php echo $errors; ?></li>
            </ul>
            
            <?php if ($errors === 0 && $warnings === 0): ?>
                <p style="margin-top: 15px; color: #28a745; font-weight: bold;">
                    ✅ Your backup system is fully configured and ready to use!
                </p>
            <?php elseif ($errors === 0): ?>
                <p style="margin-top: 15px; color: #ffc107; font-weight: bold;">
                    ⚠️ System is functional but has some warnings. Review them above.
                </p>
            <?php else: ?>
                <p style="margin-top: 15px; color: #dc3545; font-weight: bold;">
                    ❌ Critical errors found! Please fix the errors above before using the backup system.
                </p>
            <?php endif; ?>
            
            <p style="margin-top: 15px; font-size: 13px; color: #666;">
                <strong>Next Steps:</strong><br>
                1. Fix any errors or warnings above<br>
                2. Go to <span class="code">Settings → Backup</span> tab<br>
                3. Test creating a backup<br>
                4. Test restoring a backup on a development environment first
            </p>
        </div>
    </div>
</body>
</html>