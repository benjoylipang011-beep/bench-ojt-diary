<?php
/**
 * This script helps diagnose check-attendance.php 500 errors
 * Visit: http://localhost/BENCH_OJT_JOURNEY/api/test-checkin.php
 */

echo "<h1>Check-Attendance Debug Tool</h1>";

// Check PHP error log
$error_log_path = ini_get('error_log');
if ($error_log_path && file_exists($error_log_path)) {
    echo "<h2>Recent PHP Error Log Entries</h2>";
    echo "<p>Log file: <code>$error_log_path</code></p>";
    
    $lines = file($error_log_path);
    $recent = array_slice($lines, -30); // Last 30 lines
    
    echo "<pre style='background: #f5f5f5; padding: 10px; overflow-x: auto; max-height: 400px;'>";
    foreach ($recent as $line) {
        if (strpos($line, 'CHECK-ATTENDANCE') !== false || strpos($line, 'check-attendance') !== false) {
            echo "<strong style='color: red;'>$line</strong>";
        } else {
            echo htmlspecialchars($line);
        }
    }
    echo "</pre>";
} else {
    echo "<p style='color: orange;'>Could not find error log at: $error_log_path</p>";
}

// Check XAMPP error logs
echo "<h2>XAMPP Log Locations</h2>";
$xampp_logs = [
    'Apache Error' => 'C:\\xampp\\apache\\logs\\error.log',
    'Apache Access' => 'C:\\xampp\\apache\\logs\\access.log',
    'MySQL' => 'C:\\xampp\\mysql\\data\\mysql_error.log',
    'PHP' => 'C:\\xampp\\php\\logs\\php_error.log',
];

foreach ($xampp_logs as $name => $path) {
    $exists = file_exists($path) ? '✓ Exists' : '✗ Not Found';
    echo "<p><strong>$name:</strong> $path <small>$exists</small></p>";
}

// Session test
echo "<h2>Session Test</h2>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Session user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "</p>";
echo "<p>Session data: <pre>" . print_r($_SESSION, true) . "</pre></p>";

// Database test
echo "<h2>Database Connection Test</h2>";
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check attendance table
    $stmt = $pdo->query('DESCRIBE attendance');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Attendance table has " . count($columns) . " columns</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database error: " . $e->getMessage() . "</p>";
}

// API test
echo "<h2>API Test</h2>";
echo "<p>Try the API with sample data:</p>";
echo "<form method='POST' action='check-attendance.php'>";
echo "<input type='hidden' name='action' value='checkin'>";
echo "<input type='hidden' name='lat' value='8.454588522456827'>";
echo "<input type='hidden' name='lng' value='124.62316117788026'>";
echo "<input type='hidden' name='accuracy' value='83'>";
echo "<button type='submit'>Test Check-In API</button>";
echo "</form>";

echo "<h2>Instructions</h2>";
echo "<ol>";
echo "<li>If you see 'Database connected successfully' above, the database is fine</li>";
echo "<li>Check your browser's DevTools Network tab when calling the API</li>";
echo "<li>Look at the error log paths above to find detailed error messages</li>";
echo "<li>Most likely issue: Session cookie not being sent with fetch request</li>";
echo "<li>Solution: Add 'credentials: \"same-origin\"' to fetch options</li>";
echo "</ol>";
?>
