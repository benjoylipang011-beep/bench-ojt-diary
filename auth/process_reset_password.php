<?php
/**
 * Process Password Reset
 * Location: BENCH_OJT_JOURNEY/auth/process_reset_password.php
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

$token = $_POST['token'] ?? '';
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

// Validate token
if (empty($token) || !isset($_SESSION['reset_token']) || $token !== $_SESSION['reset_token']) {
    json_response(['success' => false, 'message' => 'Invalid or expired reset token']);
}

// Check if token is expired
if (!isset($_SESSION['reset_token_expires']) || time() > $_SESSION['reset_token_expires']) {
    unset($_SESSION['reset_token'], $_SESSION['reset_email'], $_SESSION['reset_user_type'], $_SESSION['reset_token_expires']);
    json_response(['success' => false, 'message' => 'Reset token has expired. Please start over.']);
}

// Validate passwords
if (empty($password) || empty($confirmPassword)) {
    json_response(['success' => false, 'message' => 'Password fields are required']);
}

if (strlen($password) < 8) {
    json_response(['success' => false, 'message' => 'Password must be at least 8 characters long']);
}

if ($password !== $confirmPassword) {
    json_response(['success' => false, 'message' => 'Passwords do not match']);
}

// Validate password strength (optional but recommended)
$passwordValidation = validate_password($password);
if (!$passwordValidation['valid']) {
    json_response(['success' => false, 'message' => $passwordValidation['message']]);
}

try {
    global $pdo;
    
    $email = $_SESSION['reset_email'];
    $userType = $_SESSION['reset_user_type'];
    
    // Hash the new password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Update password based on user type
    if ($userType === 'admin') {
        $stmt = $pdo->prepare("UPDATE admins SET password = ?, updated_at = NOW() WHERE email = ?");
    } else {
        $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE email = ?");
    }
    
    $stmt->execute([$hashedPassword, $email]);
    
    if ($stmt->rowCount() > 0) {
        // Delete all password reset records for this email
        $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
        $stmt->execute([$email]);
        
        // Log activity
        log_activity('password_reset', "Password reset successful for email: $email");
        
        // Clear session data
        unset($_SESSION['reset_token'], $_SESSION['reset_email'], $_SESSION['reset_user_type'], $_SESSION['reset_token_expires']);
        
        json_response([
            'success' => true,
            'message' => 'Password reset successfully! Redirecting to login...'
        ]);
    } else {
        json_response([
            'success' => false,
            'message' => 'Failed to update password. Please try again.'
        ]);
    }

} catch (PDOException $e) {
    error_log("Password reset error: " . $e->getMessage());
    json_response([
        'success' => false,
        'message' => 'An error occurred. Please try again later.'
    ], 500);
}