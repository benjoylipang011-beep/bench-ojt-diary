<?php
/**
 * Process Forgot Password Request - FIXED VERSION
 * Location: BENCH_OJT_JOURNEY/auth/process_forgot_password.php
 * 
 * CHANGES:
 * - OTP modal ONLY shows when Gmail is NOT configured
 * - When Gmail is configured, redirects directly to verify_otp.php
 */

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

require_once '../config/config.php';
require_once '../config/EmailHandler.php';

header('Content-Type: application/json');

// Log the request
error_log("=== PASSWORD RESET REQUEST STARTED ===");
error_log("Request Method: " . $_SERVER['REQUEST_METHOD']);
error_log("POST Data: " . print_r($_POST, true));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Invalid request method'], 400);
}

// Verify CSRF token
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    error_log("CSRF token validation failed");
    json_response(['success' => false, 'message' => 'Invalid security token'], 403);
}

$email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
error_log("Email after sanitization: " . $email);

if (empty($email)) {
    json_response(['success' => false, 'message' => 'Email address is required']);
}

if (!validate_email($email)) {
    json_response(['success' => false, 'message' => 'Invalid email address']);
}

try {
    // Use PDO from config.php
    global $pdo;
    
    if (!$pdo) {
        error_log("PDO connection is NULL");
        throw new Exception("Database connection failed");
    }
    
    error_log("PDO connection established");
    
    // Check if email exists in admins table
    $stmt = $pdo->prepare("SELECT id, name, email FROM admins WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $userType = 'admin';
    
    error_log("Admin check result: " . ($user ? "Found" : "Not found"));

    // If not found in admins, check users table
    if (!$user) {
        $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $userType = 'user';
        error_log("User check result: " . ($user ? "Found" : "Not found"));
    }

    // SECURITY: If email doesn't exist, don't reveal this information
    if (!$user) {
        // In DEVELOPMENT MODE, show that email doesn't exist
        if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
            json_response([
                'success' => false,
                'message' => '⚠️ DEV MODE: Email "' . $email . '" not found in database',
                'dev_note' => 'This email does not exist in admins or users table',
                'dev_suggestion' => 'Try: lipangbenjoy41@gmail.com or check your database'
            ]);
        } else {
            // PRODUCTION MODE: Don't reveal if email exists
            json_response([
                'success' => true, 
                'message' => 'If this email exists in our system, a verification code has been sent.'
            ]);
        }
    }

    error_log("User found: " . print_r($user, true));

    // Generate 6-digit OTP
    $otpCode = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    error_log("Generated OTP: " . $otpCode);
    
    // Set expiration time (10 minutes)
    $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    error_log("OTP expires at: " . $expiresAt);

    // Delete any existing OTP for this email
    $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
    $result = $stmt->execute([$email]);
    error_log("Deleted old OTPs: " . ($result ? "Success" : "Failed"));

    // Insert new OTP
    $stmt = $pdo->prepare("
        INSERT INTO password_resets (email, otp_code, user_type, expires_at, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    $result = $stmt->execute([$email, $otpCode, $userType, $expiresAt]);
    error_log("Inserted new OTP: " . ($result ? "Success" : "Failed"));

    // ===================================
    // SEND EMAIL VIA GMAIL SMTP
    // ===================================
    error_log("Attempting to send email via EmailHandler...");
    
    try {
        $emailResult = EmailHandler::sendOTPEmail(
            $email,
            $user['name'],
            $otpCode,
            $expiresAt
        );
        error_log("Email send result: " . print_r($emailResult, true));
    } catch (Exception $e) {
        error_log("EmailHandler exception: " . $e->getMessage());
        $emailResult = [
            'success' => false,
            'message' => 'Email handler error: ' . $e->getMessage()
        ];
    }

    // Log OTP to file for development (backup)
    $log_message = date('Y-m-d H:i:s') . " - Email: $email - Name: " . $user['name'] . " - OTP: $otpCode - Expires: $expiresAt - Sent: " . ($emailResult['success'] ? 'YES' : 'NO') . "\n";
    $log_result = @file_put_contents('../logs/otp_codes.txt', $log_message, FILE_APPEND);
    error_log("Log file write: " . ($log_result !== false ? "Success" : "Failed"));

    // Log the activity
    try {
        log_activity('password_reset_request', "Password reset requested for email: $email", $user['id']);
        error_log("Activity logged successfully");
    } catch (Exception $e) {
        error_log("Activity log failed: " . $e->getMessage());
    }

    // ===================================
    // RESPONSE LOGIC - FIXED VERSION
    // ===================================
    
    // DEVELOPMENT MODE
    if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
        error_log("Running in DEVELOPMENT MODE");
        
        // Check if Gmail SMTP is NOT configured (dev_mode flag exists)
        if (!$emailResult['success'] && isset($emailResult['dev_mode'])) {
            // Gmail NOT configured - show OTP in modal
            error_log("Gmail NOT configured - showing OTP modal");
            json_response([
                'success' => true,
                'message' => '⚠️ DEV MODE: Gmail SMTP not configured',
                'dev_otp' => $otpCode,
                'dev_email' => $email,
                'dev_name' => $user['name'],
                'dev_expires' => $expiresAt,
                'dev_note' => 'Update EmailHandler.php with Gmail credentials to send actual emails',
                'email_sent' => false,
                'show_modal' => true  // Flag to show modal
            ]);
        } else {
            // Gmail IS configured - just redirect, DON'T show modal
            if ($emailResult['success']) {
                error_log("Gmail IS configured and email sent - redirecting without modal");
                // Email sent successfully - redirect like production
                json_response([
                    'success' => true,
                    'message' => '✅ Verification code sent to ' . $email . '. Please check your inbox.',
                    'email_sent' => true,
                    'show_modal' => false  // Don't show modal
                ]);
            } else {
                // Email failed but Gmail IS configured (connection issue, etc.)
                error_log("Gmail IS configured but sending failed - showing error");
                json_response([
                    'success' => false,
                    'message' => '❌ Failed to send email: ' . $emailResult['message'],
                    'email_sent' => false,
                    'dev_error' => $emailResult['message']
                ]);
            }
        }
    } else {
        error_log("Running in PRODUCTION MODE");
        // PRODUCTION MODE
        if ($emailResult['success']) {
            json_response([
                'success' => true,
                'message' => 'Verification code sent to your email. Please check your inbox.'
            ]);
        } else {
            // Email failed in production - log error but don't expose details
            error_log("Email sending failed in production: " . $emailResult['message']);
            json_response([
                'success' => false,
                'message' => 'Failed to send verification email. Please try again later.'
            ], 500);
        }
    }

} catch (PDOException $e) {
    error_log("PDO Exception: " . $e->getMessage());
    error_log("PDO Trace: " . $e->getTraceAsString());
    
    // In development mode, show actual error
    if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
        json_response([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage(),
            'dev_error' => $e->getTraceAsString(),
            'dev_file' => $e->getFile(),
            'dev_line' => $e->getLine()
        ], 500);
    } else {
        json_response([
            'success' => false,
            'message' => 'An error occurred. Please try again later.'
        ], 500);
    }
} catch (Exception $e) {
    error_log("General Exception: " . $e->getMessage());
    error_log("Exception Trace: " . $e->getTraceAsString());
    
    // In development mode, show actual error
    if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
        json_response([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
            'dev_error' => $e->getTraceAsString(),
            'dev_file' => $e->getFile(),
            'dev_line' => $e->getLine()
        ], 500);
    } else {
        json_response([
            'success' => false,
            'message' => 'An error occurred. Please try again later.'
        ], 500);
    }
}