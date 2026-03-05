<?php
/**
 * Test EmailHandler Configuration
 * Location: BENCH_OJT_JOURNEY/test_email.php
 * 
 * Access this file in browser: http://localhost/BENCH_OJT_JOURNEY/test_email.php
 */

// Enable error display
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/config.php';

echo "<h1>🔍 Email Configuration Test</h1>";
echo "<hr>";

// Test 1: Check if files exist
echo "<h2>1️⃣ File Check</h2>";
$emailHandlerPath = __DIR__ . '/config/EmailHandler.php';
if (file_exists($emailHandlerPath)) {
    echo "✅ EmailHandler.php exists<br>";
    require_once $emailHandlerPath;
} else {
    echo "❌ EmailHandler.php NOT FOUND at: " . $emailHandlerPath . "<br>";
    echo "<strong>Solution:</strong> Upload EmailHandler.php to config/ folder<br>";
    exit;
}

// Test 2: Check if class exists
echo "<h2>2️⃣ Class Check</h2>";
if (class_exists('EmailHandler')) {
    echo "✅ EmailHandler class loaded successfully<br>";
} else {
    echo "❌ EmailHandler class NOT found<br>";
    exit;
}

// Test 3: Check SMTP configuration
echo "<h2>3️⃣ SMTP Configuration Check</h2>";
$reflection = new ReflectionClass('EmailHandler');
$properties = $reflection->getConstants();

// Use reflection to get private constants
try {
    $reflectionHost = new ReflectionClassConstant('EmailHandler', 'SMTP_HOST');
    $reflectionPort = new ReflectionClassConstant('EmailHandler', 'SMTP_PORT');
    $reflectionUsername = new ReflectionClassConstant('EmailHandler', 'SMTP_USERNAME');
    $reflectionPassword = new ReflectionClassConstant('EmailHandler', 'SMTP_PASSWORD');
    
    echo "SMTP Host: <strong>" . $reflectionHost->getValue() . "</strong><br>";
    echo "SMTP Port: <strong>" . $reflectionPort->getValue() . "</strong><br>";
    echo "Username: <strong>" . $reflectionUsername->getValue() . "</strong><br>";
    
    $password = $reflectionPassword->getValue();
    if ($password === 'your-app-password') {
        echo "Password: <strong style='color: red;'>❌ NOT CONFIGURED</strong><br>";
        echo "<br><strong>⚠️ Action Required:</strong><br>";
        echo "1. Open config/EmailHandler.php<br>";
        echo "2. Update line 15-17 with your Gmail credentials<br>";
        echo "3. Use app password: <code>tkui czow qrsc tmsg</code><br>";
    } elseif ($password === 'tkui czow qrsc tmsg') {
        echo "Password: <strong style='color: green;'>✅ CONFIGURED (tkui czow qrsc tmsg)</strong><br>";
    } else {
        echo "Password: <strong style='color: orange;'>⚠️ SET (length: " . strlen($password) . ")</strong><br>";
    }
} catch (Exception $e) {
    echo "Could not read SMTP constants: " . $e->getMessage() . "<br>";
}

// Test 4: Database connection
echo "<h2>4️⃣ Database Connection Check</h2>";
try {
    global $pdo;
    if ($pdo) {
        echo "✅ PDO connection exists<br>";
        
        // Test query
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM password_resets");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✅ password_resets table accessible (rows: " . $result['count'] . ")<br>";
    } else {
        echo "❌ PDO connection is NULL<br>";
    }
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test 5: Test email sending (optional)
echo "<h2>5️⃣ Email Send Test (Optional)</h2>";
echo "<form method='POST'>";
echo "Email: <input type='email' name='test_email' value='lipangbenjoy41@gmail.com' required><br><br>";
echo "<button type='submit' name='send_test'>Send Test Email</button>";
echo "</form>";

if (isset($_POST['send_test'])) {
    $testEmail = filter_var($_POST['test_email'], FILTER_VALIDATE_EMAIL);
    
    if ($testEmail) {
        echo "<h3>📧 Sending test email to: " . htmlspecialchars($testEmail) . "</h3>";
        
        try {
            $result = EmailHandler::sendOTPEmail(
                $testEmail,
                'Test User',
                '123456',
                date('Y-m-d H:i:s', strtotime('+10 minutes'))
            );
            
            if ($result['success']) {
                echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; color: #155724;'>";
                echo "✅ <strong>SUCCESS!</strong><br>";
                echo $result['message'];
                echo "</div>";
            } else {
                echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; color: #721c24;'>";
                echo "❌ <strong>FAILED!</strong><br>";
                echo $result['message'];
                echo "</div>";
            }
            
            echo "<br><strong>Full Response:</strong><br>";
            echo "<pre>" . print_r($result, true) . "</pre>";
            
        } catch (Exception $e) {
            echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; color: #721c24;'>";
            echo "❌ <strong>EXCEPTION!</strong><br>";
            echo $e->getMessage();
            echo "</div>";
        }
    }
}

// Test 6: Check logs directory
echo "<h2>6️⃣ Logs Directory Check</h2>";
$logsDir = __DIR__ . '/logs';
if (!is_dir($logsDir)) {
    echo "⚠️ Logs directory doesn't exist. Creating...<br>";
    if (mkdir($logsDir, 0755, true)) {
        echo "✅ Logs directory created<br>";
    } else {
        echo "❌ Failed to create logs directory<br>";
    }
} else {
    echo "✅ Logs directory exists<br>";
}

$otpLogFile = $logsDir . '/otp_codes.txt';
if (file_exists($otpLogFile)) {
    echo "✅ OTP log file exists<br>";
    echo "📄 Last 5 entries:<br>";
    $lines = file($otpLogFile);
    $lastLines = array_slice($lines, -5);
    echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 5px;'>";
    echo htmlspecialchars(implode('', $lastLines));
    echo "</pre>";
} else {
    echo "⚠️ OTP log file doesn't exist yet (will be created on first password reset)<br>";
}

echo "<hr>";
echo "<h2>✅ Next Steps:</h2>";
echo "<ol>";
echo "<li>Make sure EmailHandler.php has your Gmail credentials configured</li>";
echo "<li>Send a test email above to verify SMTP connection</li>";
echo "<li>If successful, try forgot password on your login page</li>";
echo "</ol>";
?>