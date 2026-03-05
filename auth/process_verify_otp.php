<?php
/**
 * Process OTP Verification
 * Location: BENCH_OJT_JOURNEY/auth/process_verify_otp.php
 */

require_once '../config/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Invalid request method'], 400);
}

// Verify CSRF token
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    json_response(['success' => false, 'message' => 'Invalid security token'], 403);
}

$email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
$otpCode = $_POST['otp_code'] ?? '';

if (empty($email) || empty($otpCode)) {
    json_response(['success' => false, 'message' => 'Email and OTP code are required']);
}

// Validate OTP format (6 digits)
if (!preg_match('/^\d{6}$/', $otpCode)) {
    json_response(['success' => false, 'message' => 'Invalid OTP format']);
}

try {
    global $pdo;
    
    // Check if OTP exists and is valid
    $stmt = $pdo->prepare("
        SELECT id, email, user_type 
        FROM password_resets 
        WHERE email = ? 
        AND otp_code = ? 
        AND expires_at > NOW() 
        AND is_used = 0
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$email, $otpCode]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reset) {
        json_response([
            'success' => false,
            'message' => 'Invalid or expired verification code. Please try again.'
        ]);
    }

    // Generate a secure token for password reset
    $token = generate_random_string(64);
    
    // Store token in session
    $_SESSION['reset_token'] = $token;
    $_SESSION['reset_email'] = $email;
    $_SESSION['reset_user_type'] = $reset['user_type'];
    $_SESSION['reset_token_expires'] = time() + 900; // 15 minutes

    // Mark OTP as used
    $stmt = $pdo->prepare("UPDATE password_resets SET is_used = 1 WHERE id = ?");
    $stmt->execute([$reset['id']]);

    // Log activity
    log_activity('otp_verified', "OTP verified for email: $email");

    json_response([
        'success' => true,
        'message' => 'Verification successful! Redirecting...',
        'token' => $token
    ]);

} catch (PDOException $e) {
    error_log("OTP verification error: " . $e->getMessage());
    json_response([
        'success' => false,
        'message' => 'An error occurred. Please try again later.'
    ], 500);
}