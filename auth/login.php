<?php
require_once '../config/database.php';
require_once '../includes/session.php';


if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: ../admin/index.php');
    } else {
        header('Location: ../user/dashboard.php');
    }
    exit();
}


$error = '';
$success = '';
$isLogin = true;


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? 'login';
    
    if ($formType === 'login') {
      
        $email = clean_input($_POST['email']);
        $password = $_POST['password'];
        
        $conn = getDBConnection();
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['photo'] = $user['profile_picture'] ? '../' . $user['profile_picture'] : null;

                // Record login time
                $loginStmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $loginStmt->bind_param("i", $user['id']);
                $loginStmt->execute();
                $loginStmt->close();

                // Check if personal information is complete
                $requiredFields = ['phone', 'department', 'student_id', 'company', 'position', 'supervisor', 'start_date', 'end_date'];
                $isProfileComplete = true;
                
                foreach ($requiredFields as $field) {
                    if (empty($user[$field])) {
                        $isProfileComplete = false;
                        break;
                    }
                }
                
                // Redirect based on profile completion status
                if (!$isProfileComplete) {
                    $_SESSION['force_profile_completion'] = true;
                    $_SESSION['redirect_message'] = 'Welcome! Please complete your personal information to get started.';
                    header('Location: ../user/profile.php');
                } else {
                    header('Location: ../user/dashboard.php');
                }
                exit();
            } else {
                $error = 'Incorrect password. Please try again.';
            }
        } else {
            $error = 'No account found with this email.';
        }
        
        $stmt->close();
        
    } elseif ($formType === 'register') {
       
        $name = clean_input($_POST['name']);
        $email = clean_input($_POST['email']);
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        $ojtHours = isset($_POST['ojt_hours']) ? intval($_POST['ojt_hours']) : 480;
       
        if ($password !== $confirmPassword) {
            $error = 'Passwords do not match!';
            $isLogin = false;
        } elseif (strlen($password) < 6) {
            $error = 'Password should be at least 6 characters long.';
            $isLogin = false;
        } elseif ($ojtHours <= 0) {
            $error = 'OJT hours must be greater than 0.';
            $isLogin = false;
        } else {
            $conn = getDBConnection();

            $checkSql = "SELECT id FROM users WHERE email = ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("s", $email);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows > 0) {
                $error = 'This email is already registered. Please sign in instead.';
                $isLogin = false;
            } else {
                
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                
                $sql = "INSERT INTO users (name, email, password, role, ojt_hours) VALUES (?, ?, ?, 'student', ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssi", $name, $email, $hashedPassword, $ojtHours);
                
                if ($stmt->execute()) {
                    $userId = $conn->insert_id;
                    
                    // Store credentials in user_credentials table
                    $credentialSql = "INSERT INTO user_credentials (user_id, username, email, plain_password) VALUES (?, ?, ?, ?)";
                    $credentialStmt = $conn->prepare($credentialSql);
                    $credentialStmt->bind_param("isss", $userId, $name, $email, $password);
                    
                    if ($credentialStmt->execute()) {
                        $success = 'Account created successfully! Please sign in with your credentials.';
                        $isLogin = true;
                    } else {
                        // If credential storage fails, still allow login but log the error
                        $success = 'Account created successfully! Please sign in with your credentials.';
                        $isLogin = true;
                        error_log('Failed to store user credentials for user_id: ' . $userId);
                    }
                    
                    $credentialStmt->close();
                } else {
                    $error = 'An error occurred. Please try again.';
                    $isLogin = false;
                }
                
                $stmt->close();
            }
            
            $checkStmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isLogin ? 'Sign In' : 'Create Account'; ?> - OJT Diary</title>
    <link rel="icon" type="icon/image" href="../assets/images/">
    <link rel="icon" type="image/x-icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <style>
        /* Disable page scrolling */
html, body {
    overflow: hidden;
    margin: 0;
    padding: 0;
    height: 100%;
    width: 100%;
    position: fixed;
}

.auth-wrapper {
    min-height: 100vh;
    height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: linear-gradient(135deg, #417bb5 0%, #b0974b 100%);
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    overflow: hidden;
    z-index: 1;
}

/* Background Elements */
.background-elements {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
}

.gradient-ball {
    position: absolute;
    border-radius: 50%;
    filter: blur(60px);
    opacity: 0.4;
}

.ball-1 {
    width: 250px;
    height: 250px;
    background: linear-gradient(135deg, #4ade80 0%, #22c55e 100%);
    top: -100px;
    right: -50px;
    animation: float 25s infinite ease-in-out;
}

.ball-2 {
    width: 200px;
    height: 200px;
    background: linear-gradient(135deg, #60a5fa 0%, #3b82f6 100%);
    bottom: -100px;
    left: -50px;
    animation: float 30s infinite ease-in-out reverse;
}

.ball-3 {
    width: 150px;
    height: 150px;
    background: linear-gradient(135deg, #a855f7 0%, #8b5cf6 100%);
    top: 40%;
    left: 5%;
    animation: float 20s infinite ease-in-out;
}

.grid-lines {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image: 
        linear-gradient(to right, #e2e8f0 1px, transparent 1px),
        linear-gradient(to bottom, #e2e8f0 1px, transparent 1px);
    background-size: 40px 40px;
    opacity: 0.3;
}

@keyframes float {
    0%, 100% {
        transform: translate(0, 0) rotate(0deg);
    }
    33% {
        transform: translate(20px, -30px) rotate(120deg);
    }
    66% {
        transform: translate(-15px, 15px) rotate(240deg);
    }
}

/* Main Container - Adjusted for better mobile centering */
.auth-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    max-width: 900px;
    width: 100%;
    max-height: 90vh;
    background: white;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 
        0 15px 30px rgba(0, 0, 0, 0.05),
        0 1px 3px rgba(0, 0, 0, 0.1),
        inset 0 1px 0 rgba(255, 255, 255, 0.8);
    position: relative;
    z-index: 2;
    min-height: 550px;
    transition: all 0.4s ease;
    /* Center the container */
    margin: auto;
}

/* Fix for zoom levels - allow scrolling when content exceeds container */
@media (min-width: 1025px) {
    .auth-container {
        overflow-y: auto;
        overflow-x: hidden;
    }
    
    .form-panel {
        min-height: 550px;
    }
}

/* Brand Panel */
.brand-panel {
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
    padding: 40px;
    color: white !important;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
    overflow-y: auto;
    overflow-x: hidden;
    transition: all 0.4s ease;
    min-height: fit-content;
}

.brand-panel::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 20% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
}

.brand-logo {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 40px;
}

.logo-circle {
    width: 56px;
    height: 56px;
    background: #ffffff;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    border: 2px solid rgba(255, 255, 255, 0.4);
    padding: 6px;
    flex-shrink: 0;
}

.brand-logo h1 {
    font-size: 24px;
    font-weight: 700;
    margin: 0;
}

.brand-content h2 {
    font-size: 28px;
    font-weight: 700;
    margin-bottom: 14px;
    line-height: 1.2;
    transition: all 0.3s ease;
}

.brand-subtitle {
    font-size: 16px;
    line-height: 1.5;
    opacity: 0.9;
    margin-bottom: 20px;
    max-width: 350px;
    transition: all 0.3s ease;
}

/* Cards Container */
.brand-cards {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 12px;
    margin-bottom: 30px;
    position: relative;
    height: 120px;
    transition: all 0.4s ease;
}

.card {
    width: 70px;
    height: 90px;
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    border-radius: 12px;
    position: relative;
    transition: all 0.3s ease;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, transparent 100%);
    border-radius: 12px;
}

.card-icon {
    font-size: 24px;
    font-weight: 700;
    margin-bottom: 8px;
    opacity: 0.9;
    transition: all 0.3s ease;
}

.card-label {
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    opacity: 0.8;
    text-align: center;
    transition: all 0.3s ease;
}

.card:nth-child(1) {
    transform: rotate(-5deg);
    background: rgba(255, 255, 255, 0.2);
    z-index: 3;
}

.card:nth-child(2) {
    transform: translateY(-5px);
    background: rgba(255, 255, 255, 0.25);
    z-index: 2;
    width: 75px;
    height: 95px;
}

.card:nth-child(3) {
    transform: rotate(5deg);
    background: rgba(255, 255, 255, 0.2);
    z-index: 1;
}

.card:hover {
    transform: translateY(-5px);
    background: rgba(255, 255, 255, 0.3);
    box-shadow: 0 12px 25px rgba(0, 0, 0, 0.15);
}

/* Made by lipang text */
.made-by {
    font-size: 15px;
    opacity: 0.7;
    text-align: center;
    margin: 15px 0 20px 0;
    font-style: italic;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
    color:white !important;
}

.switch-prompt {
    font-size: 15px;
    opacity: 0.9;
    margin-top: auto;
    transition: all 0.3s ease;
}

.switch-link {
    background: none;
    border: none;
    color: white;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-left: 6px;
    padding: 4px 8px;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.switch-link:hover {
    background: rgba(255, 255, 255, 0.1);
    transform: translateX(3px);
}

/* Form Panel - Enhanced for smooth transitions */
.form-panel {
    padding: 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    opacity: 1;
    transform: translateY(0);
    overflow-y: auto;
    overflow-x: hidden;
    min-height: fit-content;
}

.form-panel.switching {
    opacity: 0;
    transform: translateY(10px);
}

.form-header {
    margin-bottom: 30px;
    transition: all 0.3s ease;
}

.form-header h2 {
    font-size: 26px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 8px;
    transition: all 0.3s ease;
}

.form-header p {
    font-size: 15px;
    color: #64748b;
    transition: all 0.3s ease;
}

/* Modern Form - Enhanced for smooth transitions */
.modern-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.input-field input:focus {
    outline: none;
    background: white;
    border-color: #22c55e;
    box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
}

.input-border {
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 0;
    height: 2px;
    background: #22c55e;
    transition: width 0.3s ease;
}

.input-field input:focus ~ .input-border {
    width: 100%;
}
.input-field {
    position: relative;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: visible;
    margin-bottom: 4px;
}

.input-field.conditional {
    max-height: 0;
    opacity: 0;
    margin: 0;
    transform: translateY(-10px);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.input-field.conditional.visible {
    max-height: 100px;
    opacity: 1;
    margin-bottom: 4px;
    transform: translateY(0);
}

.input-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #64748b;
    z-index: 1;
    transition: all 0.3s ease;
}

.input-field input {
    width: 100%;
    padding: 14px 14px 14px 44px;
    font-size: 15px;
    background: #f8fafc;
    border: 2px solid #e2e8f0;
    border-radius: 14px;
    transition: all 0.3s ease;
    color: #1e293b;
    box-sizing: border-box;
}

.input-field input::placeholder {
    color: #94a3b8;
}

.input-field input:focus {
    outline: none;
    border: 2px solid #22c55e;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
}

.input-field input:focus ~ .input-icon {
    color: #22c55e;
}

.input-field input:focus ~ .input-border {
    width: 100%;
}

.password-toggle {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #94a3b8;
    cursor: pointer;
    padding: 4px;
    transition: color 0.3s ease;
}

.password-toggle:hover {
    color: #64748b;
}

/* Forgot Password Link */
.forgot-password-wrapper {
    margin-top: -12px;
    margin-bottom: 8px;
    text-align: right;
    transition: all 0.3s ease;
}

.forgot-password-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    color: #22c55e;
    text-decoration: none;
    padding: 4px 8px;
    border-radius: 6px;
    transition: all 0.3s ease;
    font-weight: 500;
}

.forgot-password-link:hover {
    background: rgba(34, 197, 94, 0.1);
    color: #16a34a;
    transform: translateX(-2px);
}

.forgot-password-link svg {
    width: 14px;
    height: 14px;
    flex-shrink: 0;
}

/* Hide forgot password in register mode */
.forgot-password-wrapper[style*="display: none"] {
    display: none !important;
}

.form-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 8px;
    transition: all 0.3s ease;
}

.checkbox-container {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    font-size: 14px;
    color: #64748b;
    transition: all 0.3s ease;
}

.checkbox-container input {
    display: none;
}

.checkmark {
    width: 20px;
    height: 20px;
    border: 2px solid #cbd5e1;
    border-radius: 6px;
    position: relative;
    transition: all 0.3s ease;
}

.checkbox-container input:checked ~ .checkmark {
    background: #22c55e;
    border-color: #22c55e;
}

.checkbox-container input:checked ~ .checkmark::after {
    content: '';
    position: absolute;
    left: 6px;
    top: 2px;
    width: 5px;
    height: 10px;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}

.forgot-password {
    color: #22c55e;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.forgot-password:hover {
    color: #16a34a;
    text-decoration: underline;
}

.submit-button {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
    color: white;
    border: none;
    border-radius: 14px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-top: 8px;
}

.submit-button:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 15px rgba(34, 197, 94, 0.3);
}

.submit-button:active {
    transform: translateY(0);
}

/* Mobile Switch Prompt */
.mobile-switch-prompt {
    display: none;
    text-align: center;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #e2e8f0;
    transition: all 0.3s ease;
}

.mobile-switch-prompt p {
    font-size: 15px;
    color: #64748b;
    margin: 0;
}

.mobile-switch-prompt .switch-link {
    color: #22c55e;
    font-weight: 600;
    margin-left: 6px;
    padding: 0;
}

.mobile-switch-prompt .switch-link:hover {
    background: transparent;
    transform: translateX(3px);
}

/* Brand panel content transition */
.brand-content {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

/* ============================================== */
/* RESPONSIVE DESIGN - Updated for better mobile */
/* ============================================== */

/* Handle zoom levels 150-200% on desktop (appears as smaller viewport) */
@media (min-width: 600px) and (max-height: 700px) {
    .auth-container {
        max-height: none;
        min-height: auto;
        overflow-y: auto;
    }
    
    .brand-panel,
    .form-panel {
        min-height: auto;
        overflow-y: auto;
    }
    
    .form-panel {
        padding: 30px 40px;
    }
    
    .brand-panel {
        padding: 30px 40px;
    }
}

@media (max-width: 1024px) {
    html, body {
        overflow: auto;
        position: relative;
        height: auto;
    }
    
    .auth-wrapper {
        position: relative;
        min-height: 100vh;
        height: auto;
        overflow: auto;
        padding: 30px 20px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .auth-container {
        grid-template-columns: 1fr;
        max-width: 500px;
        max-height: none;
        min-height: auto;
        margin: 0 auto;
        width: 90%;
    }
    
    .brand-panel {
        padding: 30px;
        text-align: center;
        overflow-y: visible;
    }
    
    .brand-logo {
        justify-content: center;
    }
    
    .brand-subtitle {
        max-width: 100%;
        margin-bottom: 15px;
    }
    
    .brand-cards {
        margin-bottom: 25px;
    }
    
    .made-by {
        margin: 15px 0;
    }
    
    .form-panel {
        overflow-y: visible;
    }
}

@media (max-width: 900px) {
    .brand-cards {
        display: none;
    }
    
    .made-by {
        display: block;
        margin: 15px 0 20px 0;
    }
    
    .brand-subtitle {
        margin-bottom: 10px;
    }
}

/* Updated Mobile Design (768px and below) */
@media (max-width: 768px) {
    html, body {
        overflow: auto !important;
        position: relative !important;
        height: auto !important;
    }
    
    .auth-wrapper {
        padding: 15px;
        align-items: center;
        justify-content: center;
        min-height: 100vh;
        height: auto;
        display: flex;
        background-attachment: fixed;
    }
    
    .auth-container {
        max-width: 90%;
        width: 90%;
        border-radius: 20px;
        min-height: auto;
        display: flex;
        flex-direction: column;
        max-height: none;
        margin: 20px auto;
        /* Reduced max-width for smaller appearance */
        max-width: 450px;
        box-shadow: 
            0 10px 25px rgba(0, 0, 0, 0.1),
            0 1px 3px rgba(0, 0, 0, 0.08);
    }
    
    .brand-panel {
        padding: 25px 20px;
        order: 1;
        overflow-y: visible;
    }
    
    .form-panel {
        padding: 25px 20px;
        order: 2;
        justify-content: center;
        flex: 1;
        overflow-y: visible;
    }
    
    .brand-cards {
        display: none;
    }
    
    .made-by {
        display: block;
        margin: 15px 0 10px 0;
        font-size: 15px;
    }
    
    .brand-content h2 {
        font-size: 24px;
        margin-bottom: 10px;
    }
    
    .brand-subtitle {
        font-size: 14px;
        margin-bottom: 15px;
        line-height: 1.4;
    }
    
    .form-header h2 {
        font-size: 22px;
        margin-bottom: 8px;
    }
    
    .form-header p {
        font-size: 14px;
    }
    
    .input-field input {
        padding: 12px 12px 12px 40px;
        font-size: 14px;
    }
    
    .submit-button {
        padding: 14px;
        font-size: 14px;
    }
    
    .switch-prompt {
        display: none;
    }
    
    .mobile-switch-prompt {
        display: block;
        order: 3;
        margin-top: auto;
        padding-top: 20px;
        border-top: 1px solid #e2e8f0;
    }
    
    /* Hide floating balls on mobile for better performance */
    .gradient-ball {
        display: none;
    }
}

/* Small Mobile (640px and below) */
@media (max-width: 640px) {
    .auth-wrapper {
        padding: 12px;
        align-items: center;
        justify-content: center;
    }
    
    .auth-container {
        max-width: 92%;
        width: 92%;
        border-radius: 18px;
        min-height: auto;
        margin: 15px auto;
        /* Even smaller max-width */
        max-width: 400px;
    }
    
    .brand-panel,
    .form-panel {
        padding: 22px 18px;
    }
    
    .brand-content h2 {
        font-size: 22px;
    }
    
    .brand-subtitle {
        font-size: 13.5px;
        margin-bottom: 12px;
    }
    
    .brand-logo h1 {
        font-size: 20px;
    }
    
    .logo-circle {
        width: 36px;
        height: 36px;
        font-size: 18px;
    }
    
    .made-by {
        font-size: 15px;
        margin: 12px 0 8px 0;
    }
    
    .form-header h2 {
        font-size: 20px;
    }
    
    .form-header p {
        font-size: 13px;
    }
    
    .modern-form {
        gap: 16px;
    }
    
    .input-field input {
        padding: 11px 11px 11px 40px;
        font-size: 14px;
        border-radius: 12px;
    }
    
    .submit-button {
        padding: 13px;
        font-size: 14px;
        border-radius: 12px;
    }
    
    .mobile-switch-prompt {
        margin-top: 25px;
        padding-top: 18px;
        font-size: 14px;
    }
}

/* Very Small Mobile (480px and below) */
@media (max-width: 480px) {
    .auth-wrapper {
        padding: 10px;
        align-items: center;
        justify-content: center;
    }
    
    .auth-container {
        max-width: 95%;
        width: 95%;
        border-radius: 16px;
        margin: 10px auto;
        /* Compact size */
        max-width: 380px;
        min-height: auto;
    }
    
    .brand-panel,
    .form-panel {
        padding: 20px 16px;
    }
    
    .brand-content h2 {
        font-size: 20px;
        margin-bottom: 8px;
    }
    
    .brand-subtitle {
        font-size: 13px;
        margin-bottom: 10px;
        line-height: 1.4;
    }
    
    .made-by {
        font-size: 15px;
        margin: 10px 0 6px 0;
    }
    
    .brand-logo {
        margin-bottom: 25px;
    }
    
    .brand-logo h1 {
        font-size: 18px;
    }
    
    .logo-circle {
        width: 34px;
        height: 34px;
        font-size: 16px;
    }
    
    .form-header h2 {
        font-size: 18px;
        margin-bottom: 6px;
    }
    
    .form-header p {
        font-size: 12.5px;
    }
    
    .modern-form {
        gap: 14px;
    }
    
    .input-field input {
        padding: 10px 10px 10px 38px;
        font-size: 13.5px;
        border-radius: 10px;
    }
    
    .submit-button {
        padding: 12px;
        font-size: 13.5px;
        border-radius: 10px;
    }
    
    .mobile-switch-prompt {
        font-size: 13.5px;
        margin-top: 20px;
        padding-top: 16px;
    }
    
    .mobile-switch-prompt .switch-link {
        margin-left: 4px;
    }
    
    /* Forgot password mobile adjustments */
    .forgot-password-wrapper {
        margin-top: -8px;
        margin-bottom: 6px;
    }
    
    .forgot-password-link {
        font-size: 12px;
        padding: 3px 6px;
    }
}

/* Extra small devices (360px and below) */
@media (max-width: 360px) {
    .auth-wrapper {
        padding: 8px;
        align-items: center;
        justify-content: center;
    }
    
    .auth-container {
        max-width: 96%;
        width: 96%;
        border-radius: 14px;
        margin: 8px auto;
        /* Very compact for tiny screens */
        max-width: 340px;
    }
    
    .brand-panel,
    .form-panel {
        padding: 18px 14px;
    }
    
    .brand-content h2 {
        font-size: 18px;
    }
    
    .brand-subtitle {
        font-size: 12px;
        margin-bottom: 8px;
    }
    
    .made-by {
        font-size: 15px;
        margin: 8px 0 4px 0;
    }
    
    .form-header h2 {
        font-size: 16px;
    }
    
    .form-header p {
        font-size: 12px;
    }
    
    .input-field input {
        padding: 9px 9px 9px 36px;
        font-size: 13px;
    }
    
    .submit-button {
        padding: 11px;
        font-size: 13px;
    }
}

/* Tablet landscape */
@media (min-width: 769px) and (max-width: 1024px) and (orientation: landscape) {
    html, body {
        overflow: auto;
    }
    
    .auth-wrapper {
        padding: 15px;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: auto;
    }
    
    .auth-container {
        max-width: 90%;
        min-height: 500px;
        max-height: 90vh;
        margin: 0 auto;
    }
    
    .brand-panel {
        padding: 30px 25px;
    }
    
    .form-panel {
        padding: 30px 25px;
    }
    
    .brand-cards {
        height: 100px;
    }
    
    .card {
        width: 60px;
        height: 80px;
    }
    
    .card:nth-child(2) {
        width: 65px;
        height: 85px;
    }
}

/* High-resolution devices */
@media (min-width: 1440px) {
    .auth-container {
        max-width: 1000px;
        min-height: 600px;
        max-height: 85vh;
        margin: 0 auto;
    }
    
    .brand-panel,
    .form-panel {
        padding: 50px;
    }
    
    .brand-content h2 {
        font-size: 32px;
    }
    
    .brand-subtitle {
        font-size: 17px;
        max-width: 400px;
    }
    
    .form-header h2 {
        font-size: 28px;
    }
    
    .form-header p {
        font-size: 16px;
    }
}

/* Reduced motion preference */
@media (prefers-reduced-motion: reduce) {
    .gradient-ball,
    .card,
    .switch-link,
    .submit-button,
    .input-field input,
    .form-panel,
    .brand-content,
    .input-field {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
    
    .gradient-ball {
        animation: none;
    }
}

/* Mobile logo image styles — match sidebar logo appearance */
.mobile-logo-img {
    width: 70px;
    height: 70px;
    border-radius: 14px;
    object-fit: contain;   /* show full logo, not cropped */
    object-position: center;
    background: #ffffff;   /* white background like sidebar */
    padding: 8px;          /* breathing room around the logo */
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    border: 3px solid rgba(255, 255, 255, 0.3);
    display: none;
}

/* Hide the original logo elements on mobile */
@media (max-width: 768px) {
    .brand-logo .logo-circle,
    .brand-logo h1 {
        display: none;
    }
    
    .mobile-logo-img {
        display: block;
    }
    
    /* Center the logo image */
    .brand-logo {
        justify-content: center;
        margin-bottom: 16px;
    }
    
    .brand-logo h1 {
        display: none;
    }
}

/* Adjust size for smaller devices */
@media (max-width: 640px) {
    .mobile-logo-img {
        width: 50px;
        height: 50px;
    }
}

@media (max-width: 480px) {
    .mobile-logo-img {
        width: 60px;
        height: 60px;
    }
}

@media (max-width: 360px) {
    .mobile-logo-img {
        width: 35px;
        height: 35px;
    }
}

/* Error Notification Styles */
.error-notification {
    position: fixed;
    top: 20px;
    right: 20px;
    min-width: 300px;
    max-width: 400px;
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
    padding: 16px 20px;
    border-radius: 12px;
    box-shadow: 
        0 10px 25px rgba(239, 68, 68, 0.3),
        0 1px 3px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    gap: 12px;
    z-index: 9999;
    transform: translateX(120%);
    opacity: 0;
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    border-left: 4px solid #fca5a5;
}

.error-notification.show {
    transform: translateX(0);
    opacity: 1;
}

.error-notification.hide {
    transform: translateX(120%);
    opacity: 0;
}

.error-icon {
    flex-shrink: 0;
    background: rgba(255, 255, 255, 0.2);
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.error-content {
    flex: 1;
}

.error-title {
    font-size: 15px;
    font-weight: 600;
    margin: 0 0 4px 0;
    display: flex;
    align-items: center;
    gap: 6px;
}

.error-message {
    font-size: 13px;
    opacity: 0.9;
    margin: 0;
    line-height: 1.4;
}

.error-close {
    background: none;
    border: none;
    color: white;
    opacity: 0.7;
    cursor: pointer;
    padding: 4px;
    border-radius: 4px;
    transition: all 0.2s ease;
    flex-shrink: 0;
}

.error-close:hover {
    opacity: 1;
    background: rgba(255, 255, 255, 0.1);
}

/* Progress bar for auto-dismiss */
.error-progress {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    height: 3px;
    background: rgba(255, 255, 255, 0.3);
    border-radius: 0 0 12px 12px;
    overflow: hidden;
}

.error-progress-bar {
    height: 100%;
    background: white;
    width: 100%;
    transform-origin: left;
    animation: progressShrink 5s linear forwards;
}

@keyframes progressShrink {
    from {
        transform: scaleX(1);
    }
    to {
        transform: scaleX(0);
    }
}

/* For mobile responsiveness */
@media (max-width: 768px) {
    .error-notification {
        top: 10px;
        right: 10px;
        left: 10px;
        min-width: auto;
        max-width: 100%;
    }
    
    .error-notification.show {
        transform: translateY(0);
    }
    
    .error-notification.hide {
        transform: translateY(-150%);
    }
}

/* Input error states */
.input-field.error input {
    border-color: #ef4444 !important;
    background: rgba(239, 68, 68, 0.05) !important;
    box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
}

.input-field.error .input-border {
    background: #ef4444 !important;
}

.input-field.error .input-icon {
    color: #ef4444 !important;
}

/* Success notification */
.success-notification {
    position: fixed;
    top: 20px;
    right: 20px;
    min-width: 300px;
    max-width: 400px;
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
    color: white;
    padding: 16px 20px;
    border-radius: 12px;
    box-shadow: 
        0 10px 25px rgba(34, 197, 94, 0.3),
        0 1px 3px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    gap: 12px;
    z-index: 9999;
    transform: translateX(120%);
    opacity: 0;
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    border-left: 4px solid #86efac;
}

.success-notification.show {
    transform: translateX(0);
    opacity: 1;
}

.success-notification.hide {
    transform: translateX(120%);
    opacity: 0;
}

.success-icon {
    flex-shrink: 0;
    background: rgba(255, 255, 255, 0.2);
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.success-content {
    flex: 1;
}

.success-title {
    font-size: 15px;
    font-weight: 600;
    margin: 0 0 4px 0;
    display: flex;
    align-items: center;
    gap: 6px;
}

.success-message {
    font-size: 13px;
    opacity: 0.9;
    margin: 0;
    line-height: 1.4;
}

.success-close {
    background: none;
    border: none;
    color: white;
    opacity: 0.7;
    cursor: pointer;
    padding: 4px;
    border-radius: 4px;
    transition: all 0.2s ease;
    flex-shrink: 0;
}

.success-close:hover {
    opacity: 1;
    background: rgba(255, 255, 255, 0.1);
}

@media (max-width: 768px) {
    .success-notification {
        top: 10px;
        right: 10px;
        left: 10px;
        min-width: auto;
        max-width: 100%;
    }
    
    .success-notification.show {
        transform: translateY(0);
    }
    
    .success-notification.hide {
        transform: translateY(-150%);
    }
}
    </style>
</head>
<body>
    <div class="auth-wrapper">
       
        <?php if ($error): ?>
        <div class="error-notification show">
            <div class="error-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <div class="error-content">
                <h4 class="error-title">Authentication Error</h4>
                <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
            </div>
            <button class="error-close" onclick="this.parentElement.classList.remove('show')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
            <div class="error-progress">
                <div class="error-progress-bar"></div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="success-notification show">
            <div class="success-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
            <div class="success-content">
                <h4 class="success-title">Success!</h4>
                <p class="success-message"><?php echo htmlspecialchars($success); ?></p>
            </div>
            <button class="success-close" onclick="this.parentElement.classList.remove('show')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
            <div class="error-progress">
                <div class="error-progress-bar"></div>
            </div>
        </div>
        <?php endif; ?>

        <div class="background-elements">
            <div class="gradient-ball ball-1"></div>
            <div class="gradient-ball ball-2"></div>
            <div class="gradient-ball ball-3"></div>
            <div class="grid-lines"></div>
        </div>

        <div class="auth-container" id="authContainer">
            <div class="brand-panel">
                <div class="brand-logo">
                    <img src="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg" alt="OJT Diary Logo" class="mobile-logo-img" id="mobileLogo">
                    <div class="logo-circle" id="desktopLogo">
                        <img src="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg" alt="OJT Diary Logo" style="width:100%;height:100%;object-fit:contain;">
                    </div>
                    <h1 id="brandTitle">OJT Diary</h1>
                </div>
                
                <div class="brand-content">
                    <h2 id="brandHeading"><?php echo $isLogin ? 'Welcome To OJT Diary' : 'Join Us'; ?></h2>
                    <p class="brand-subtitle" id="brandSubtitle">
                        <?php echo $isLogin 
                            ? 'Sign in to access your dashboard and continue your journey.'
                            : 'Create an account to unlock all features and benefits.'; ?>
                    </p>
                    
                    <div class="brand-cards">
                        <div class="card">
                            <div class="card-icon">🛡️</div>
                            <div class="card-label">Secure</div>
                        </div>
                        <div class="card">
                            <div class="card-icon">⚡</div>
                            <div class="card-label">Fast</div>
                        </div>
                        <div class="card">
                            <div class="card-icon">👥</div>
                            <div class="card-label">Community</div>
                        </div>
                    </div>
                    
                    <!-- <div class="made-by">@ made by Bench Lipang</div> -->
                </div>
                
                <div class="switch-prompt">
                    <p id="switchText">
                        <?php echo $isLogin ? "Don't have an account?" : "Already have an account?"; ?>
                        <button type="button" onclick="toggleForm()" class="switch-link">
                            <?php echo $isLogin ? 'Create Account' : 'Sign In'; ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </button>
                    </p>
                </div>
            </div>

            <div class="form-panel" id="formPanel">
                <div class="form-header">
                    <h2 id="formTitle"><?php echo $isLogin ? 'Sign In' : 'Create Account'; ?></h2>
                    <p id="formSubtitle">
                        Enter your details to <?php echo $isLogin ? 'sign in to your account' : 'create a new account'; ?>
                    </p>
                </div>

                <p></p>

                <form method="POST" action="" class="modern-form" id="authForm">
                    <input type="hidden" name="form_type" id="formType" value="<?php echo $isLogin ? 'login' : 'register'; ?>">
                    
                    <div class="input-field conditional <?php echo !$isLogin ? 'visible' : ''; ?>" id="nameField">
                        <div class="input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </div>
                        <input type="text" name="name" placeholder="Full Name" id="nameInput">
                        <div class="input-border"></div>
                    </div>

                    <div class="input-field">
                        <div class="input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                        </div>

                        <input type="email" name="email" placeholder="Email Address" required>
                        <div class="input-border"></div>
                    </div>


                    <div class="input-field">
                        <div class="input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </div>
                        <input type="password" name="password" id="password" placeholder="Password" required minlength="6">
                        <button type="button" class="password-toggle" onclick="togglePassword('password', this)">
                            <svg class="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                        <div class="input-border"></div>
                    </div>

                    <div class="forgot-password-wrapper" id="forgotPasswordWrapper">
                        <a href="forgot_password.php" class="forgot-password-link">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="16" x2="12" y2="12"></line>
                                <line x1="12" y1="8" x2="12.01" y2="8"></line>
                            </svg>
                            Forgot Password?
                        </a>
                    </div>

                    <div class="input-field conditional <?php echo !$isLogin ? 'visible' : ''; ?>" id="confirmPasswordField">
                        <div class="input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </div>
                        <input type="password" name="confirm_password" id="confirmPassword" placeholder="Confirm Password" minlength="6">
                        <button type="button" class="password-toggle" onclick="togglePassword('confirmPassword', this)">
                            <svg class="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                        <div class="input-border"></div>
                    </div>

                    <div class="input-field conditional <?php echo !$isLogin ? 'visible' : ''; ?>" id="ojtHoursField">
                        <div class="input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="9"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                        </div>
                        <input type="number" name="ojt_hours" id="ojtHours" placeholder="OJT Hours Required" min="1"  required>
                        <div class="input-border"></div>
                    </div>

                    <button type="submit" class="submit-button">
                        <span id="submitText"><?php echo $isLogin ? 'Sign In' : 'Create Account'; ?></span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </button>
                </form>

                <div class="mobile-switch-prompt">
                    <p id="mobileSwitchText">
                        <?php echo $isLogin ? "Don't have an account?" : "Already have an account?"; ?>
                        <button type="button" onclick="toggleForm()" class="switch-link">
                            <?php echo $isLogin ? 'Create Account' : 'Sign In'; ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </button>
                    </p>
                </div>
            </div>
        </div>
    </div>



    <p id="name"></p>

        <script>
        let isLoginMode = <?php echo $isLogin ? 'true' : 'false'; ?>;
        
        // Initialize form fields on page load
        function initializeFormFields() {
            const nameInput = document.getElementById('nameInput');
            const confirmPasswordInput = document.getElementById('confirmPassword');
            const ojtHoursInput = document.getElementById('ojtHours');
            
            if (isLoginMode) {
                nameInput.removeAttribute('required');
                confirmPasswordInput.removeAttribute('required');
                ojtHoursInput.removeAttribute('required');
            }
        }
        
        // Prevent scrolling on desktop, allow on mobile
        function updateScrollPrevention() {
            const isMobile = window.innerWidth <= 1024;
            if (isMobile) {
                document.body.style.overflow = 'auto';
                document.documentElement.style.overflow = 'auto';
            } else {
                document.body.style.overflow = 'hidden';
                document.documentElement.style.overflow = 'hidden';
            }
        }
        
        function checkMobile() {
            const isMobile = window.innerWidth <= 768;
            const mobileLogo = document.getElementById('mobileLogo');
            const desktopLogo = document.getElementById('desktopLogo');
            const brandTitle = document.getElementById('brandTitle');
            
            if (isMobile) {
                mobileLogo.style.display = 'block !important';
                desktopLogo.style.display = 'none !important';
                brandTitle.style.display = 'none !important';
            } else {
                mobileLogo.style.display = 'none';
                desktopLogo.style.display = 'flex';
                brandTitle.style.display = 'block';
            }
            
            updateScrollPrevention();
        }
        
        window.addEventListener('resize', checkMobile);
        window.addEventListener('load', () => {
            checkMobile();
            initializeFormFields();
        });
        
        function toggleForm() {
            const formPanel = document.getElementById('formPanel');
            const authContainer = document.getElementById('authContainer');
            
            formPanel.classList.add('switching');
            authContainer.classList.add('switching');
            
            setTimeout(() => {
                isLoginMode = !isLoginMode;
                
                document.getElementById('formType').value = isLoginMode ? 'login' : 'register';
                
                document.getElementById('brandHeading').textContent = isLoginMode ? 'Welcome To OJT Diary' : 'Join Us';
                document.getElementById('brandSubtitle').textContent = isLoginMode 
                    ? 'Sign in to access your dashboard and continue your journey.'
                    : 'Create an account to unlock all features and benefits.';
                
                document.getElementById('formTitle').textContent = isLoginMode ? 'Sign In' : 'Create Account';
                document.getElementById('formSubtitle').textContent = 'Enter your details to ' + 
                    (isLoginMode ? 'sign in to your account' : 'create a new account');
                
                document.getElementById('submitText').textContent = isLoginMode ? 'Sign In' : 'Create Account';
                
                const switchText = isLoginMode ? "Don't have an account?" : "Already have an account?";
                const switchButton = isLoginMode ? 'Create Account' : 'Sign In';
                
                document.getElementById('switchText').innerHTML = switchText + 
                    ` <button type="button" onclick="toggleForm()" class="switch-link">${switchButton}
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg></button>`;
                
                document.getElementById('mobileSwitchText').innerHTML = switchText + 
                    ` <button type="button" onclick="toggleForm()" class="switch-link">${switchButton}
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg></button>`;
                
                const nameField = document.getElementById('nameField');
                const confirmPasswordField = document.getElementById('confirmPasswordField');
                const ojtHoursField = document.getElementById('ojtHoursField');
                const forgotPasswordWrapper = document.getElementById('forgotPasswordWrapper');
                const nameInput = document.getElementById('nameInput');
                const confirmPasswordInput = document.getElementById('confirmPassword');
                const ojtHoursInput = document.getElementById('ojtHours');
                
                if (isLoginMode) {
                    nameField.classList.remove('visible');
                    confirmPasswordField.classList.remove('visible');
                    ojtHoursField.classList.remove('visible');
                    forgotPasswordWrapper.style.display = 'block';
                    nameInput.removeAttribute('required');
                    confirmPasswordInput.removeAttribute('required');
                    ojtHoursInput.removeAttribute('required');
                } else {
                    nameField.classList.add('visible');
                    confirmPasswordField.classList.add('visible');
                    ojtHoursField.classList.add('visible');
                    forgotPasswordWrapper.style.display = 'none';
                    nameInput.setAttribute('required', 'required');
                    confirmPasswordInput.setAttribute('required', 'required');
                    ojtHoursInput.setAttribute('required', 'required');
                }
                
                document.getElementById('authForm').reset();
                
                setTimeout(() => {
                    formPanel.classList.remove('switching');
                    authContainer.classList.remove('switching');
                }, 50);
            }, 300);
        }
        
        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);
            const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
            input.setAttribute('type', type);
            
        }
        
        setTimeout(() => {
            const errorNotif = document.querySelector('.error-notification.show');
            const successNotif = document.querySelector('.success-notification.show');
            
            if (errorNotif) errorNotif.classList.remove('show');
            if (successNotif) successNotif.classList.remove('show');
        }, 5000);


    </script>
</body>
</html>