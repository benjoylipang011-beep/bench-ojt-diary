<?php

require_once '../config/config.php';
require_login();
$is_in_user_dir = true;

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';
$form_type = ''; // Track which form was submitted: 'profile' or 'password'


try {
    $stmt = $pdo->prepare("SELECT plain_password FROM user_credentials WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $credentials = $stmt->fetch();
    $plain_password = $credentials ? $credentials['plain_password'] : 'Not available';
} catch (Exception $e) {
    $plain_password = 'Error fetching password';
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $_SESSION['error'] = "User not found!";
        header('Location: dashboard.php');
        exit();
    }
   
    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['photo'] = $user['profile_picture'] ? '../' . $user['profile_picture'] : null;
} catch (Exception $e) {
    $error_message = "Error loading profile: " . $e->getMessage();
}


if (isset($_SESSION['redirect_message'])) {
    $error_message = $_SESSION['redirect_message'];
    unset($_SESSION['redirect_message']); 
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $form_type = 'password';
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_message = "All password fields are required!";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "New passwords do not match!";
    } elseif (strlen($new_password) < 6) {
        $error_message = "New password must be at least 6 characters long!";
    } else {
        try {
         
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $db_user = $stmt->fetch();
            
            if (password_verify($current_password, $db_user['password'])) {
              
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                
                // Update plain_password in user_credentials table
                $stmt = $pdo->prepare("UPDATE user_credentials SET plain_password = ? WHERE user_id = ?");
                $stmt->execute([$new_password, $user_id]);
                
                // Update the displayed plain_password variable
                $plain_password = $new_password;
                
                $success_message = "Password changed successfully!";
            } else {
                $error_message = "Current password is incorrect!";
            }
        } catch (Exception $e) {
            $error_message = "Error changing password: " . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $form_type = 'profile';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $supervisor = trim($_POST['supervisor'] ?? '');
    $start_date = trim($_POST['start_date'] ?? '');
    $end_date = trim($_POST['end_date'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    
    // --- NEW VALIDATION: Regex checks (only if field is not empty) ---
    $validation_passed = true;
    
    // Full Name: letters and spaces only, max 25
    if (!empty($name) && !preg_match('/^[A-Za-z\s]{1,25}$/', $name)) {
        $error_message = "Full name must contain only letters and spaces (max 25 characters).";
        $validation_passed = false;
    }
    // Email (already validated later, but quick format check)
    elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
        $validation_passed = false;
    }
    // Phone: digits, spaces, hyphens, plus sign (10-20 characters)
    elseif (!empty($phone) && !preg_match('/^[0-9\s\-\+]{10,20}$/', $phone)) {
        $error_message = "Phone number can only contain digits, spaces, hyphens, and plus sign (10-20 characters).";
        $validation_passed = false;
    }
    // Department: letters, numbers, spaces, dots, commas, hyphens
    elseif (!empty($department) && !preg_match('/^[A-Za-z0-9\s\.,\-]+$/', $department)) {
        $error_message = "Department contains invalid characters. Allowed: letters, numbers, spaces, dots, commas, hyphens.";
        $validation_passed = false;
    }
    // Student ID: alphanumeric and hyphens only
    elseif (!empty($student_id) && !preg_match('/^[A-Za-z0-9\-]+$/', $student_id)) {
        $error_message = "Student ID can only contain letters, numbers, and hyphens.";
        $validation_passed = false;
    }
    // Company: same as department
    elseif (!empty($company) && !preg_match('/^[A-Za-z0-9\s\.,\-]+$/', $company)) {
        $error_message = "Company contains invalid characters. Allowed: letters, numbers, spaces, dots, commas, hyphens.";
        $validation_passed = false;
    }
    // Position: same as department
    elseif (!empty($position) && !preg_match('/^[A-Za-z0-9\s\.,\-]+$/', $position)) {
        $error_message = "Position contains invalid characters. Allowed: letters, numbers, spaces, dots, commas, hyphens.";
        $validation_passed = false;
    }
    // Supervisor: same as department
    elseif (!empty($supervisor) && !preg_match('/^[A-Za-z0-9\s\.,\-]+$/', $supervisor)) {
        $error_message = "Supervisor contains invalid characters. Allowed: letters, numbers, spaces, dots, commas, hyphens.";
        $validation_passed = false;
    }
    
    // --- Original required fields check (for forced profile completion) ---
    if ($validation_passed) {
        if (empty($name)) {
            $error_message = "Name is required!";
            $validation_passed = false;
        } elseif (empty($email)) {
            $error_message = "Email is required!";
            $validation_passed = false;
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Invalid email format!";
            $validation_passed = false;
        }
    }
    
    // If validation passed, proceed with update
    if ($validation_passed) {
        try {
            
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->rowCount() > 0) {
                $error_message = "Email already exists!";
            } else {
                
                $sql = "UPDATE users SET 
                        name = ?, 
                        email = ?, 
                        phone = ?, 
                        department = ?, 
                        student_id = ?, 
                        company = ?, 
                        position = ?, 
                        supervisor = ?, 
                        start_date = ?, 
                        end_date = ?, 
                        bio = ?, 
                        updated_at = NOW() 
                        WHERE id = ?";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $name, $email, $phone, $department, $student_id, 
                    $company, $position, $supervisor, $start_date, $end_date, 
                    $bio, $user_id
                ]);
                
           
                $_SESSION['name'] = $name;
                $_SESSION['email'] = $email;
                
              
                $wasForced = isset($_SESSION['force_profile_completion']) && $_SESSION['force_profile_completion'] === true;
                
                
                $requiredFields = ['phone', 'department', 'student_id', 'company', 'position', 'supervisor', 'start_date', 'end_date'];
                $allFieldsFilled = true;
                foreach ($requiredFields as $field) {
                    if (empty($$field)) { 
                        $allFieldsFilled = false;
                        break;
                    }
                }
                
                if ($wasForced && $allFieldsFilled) {
                  
                    unset($_SESSION['force_profile_completion']);
                    
                 
                    $_SESSION['success'] = "Profile completed successfully! Welcome to your dashboard.";
                    header('Location: dashboard.php');
                    exit();
                } elseif ($wasForced && !$allFieldsFilled) {
                    // FIXED: If user was forced to complete profile but didn't fill all fields
                    // Keep them on profile page and show error
                    $error_message = "Please complete all required fields (Phone, Department, Student ID, Company, Position, Supervisor, Start Date, End Date) before accessing other pages.";
                } else {
                    $success_message = "Profile updated successfully!";
                }
               
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
            }
        } catch (Exception $e) {
            $error_message = "Error updating profile: " . $e->getMessage();
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['profile_picture'])) {
    header('Content-Type: application/json');
    
    error_log("==== PROFILE PICTURE UPLOAD ATTEMPT ====");
    error_log("File error code: " . $_FILES['profile_picture']['error']);
    
    $response = ['success' => false, 'message' => ''];
    
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $max_size = 2 * 1024 * 1024; // 2MB
    
    if ($_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $file_type = $_FILES['profile_picture']['type'];
        $file_size = $_FILES['profile_picture']['size'];
        
        error_log("File type: " . $file_type);
        error_log("File size: " . $file_size);
        error_log("File name: " . $_FILES['profile_picture']['name']);
        error_log("Temp file: " . $_FILES['profile_picture']['tmp_name']);
        error_log("Temp file exists: " . (file_exists($_FILES['profile_picture']['tmp_name']) ? 'YES' : 'NO'));
        
        if (!in_array($file_type, $allowed_types)) {
            $response['message'] = "Only JPG, PNG, and GIF files are allowed!";
            error_log("ERROR: Invalid file type - " . $file_type);
        } elseif ($file_size > $max_size) {
            $response['message'] = "File size must be less than 2MB!";
            error_log("ERROR: File too large - " . $file_size);
        } else {
      
            $upload_dir = '../uploads/profile_pictures/';
            if (!file_exists($upload_dir)) {
                error_log("Creating upload directory: " . $upload_dir);
                mkdir($upload_dir, 0777, true);
            }
            error_log("Upload dir writable: " . (is_writable($upload_dir) ? 'YES' : 'NO'));
            
            $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $filename;
            
            error_log("Target file path: " . $file_path);
            
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $file_path)) {
                error_log("File successfully moved to: " . $file_path);
                error_log("File exists at location: " . (file_exists($file_path) ? 'YES' : 'NO'));
                
                
                $web_path = 'uploads/profile_pictures/' . $filename;
                error_log("Web path: " . $web_path);
                
                try {
                    $stmt = $pdo->prepare("UPDATE users SET profile_picture = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$web_path, $user_id]);
                    error_log("Database updated successfully");
                    
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $user = $stmt->fetch();
                    error_log("User data refreshed. Profile picture: " . $user['profile_picture']);
                    
                    $_SESSION['photo'] = $user['profile_picture'] ? '../' . $user['profile_picture'] : null;
                    
                    $response['success'] = true;
                    $response['message'] = "Profile picture updated successfully!";
                    error_log("SUCCESS: Profile picture updated");
                } catch (Exception $e) {
                    $response['message'] = "Error saving to database: " . $e->getMessage();
                    error_log("DATABASE ERROR: " . $e->getMessage());
                    if (file_exists($file_path)) {
                        unlink($file_path);
                        error_log("Deleted uploaded file due to database error");
                    }
                }
            } else {
                $response['message'] = "Failed to upload profile picture! Error: " . (error_get_last()['message'] ?? 'Unknown error');
                error_log("MOVE_UPLOAD_FILE FAILED!");
                error_log("Last error: " . print_r(error_get_last(), true));
            }
        }
    } elseif ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {
        error_log("Upload error code: " . $_FILES['profile_picture']['error']);
        switch ($_FILES['profile_picture']['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $response['message'] = "File size exceeds maximum limit!";
                break;
            case UPLOAD_ERR_PARTIAL:
                $response['message'] = "File upload was incomplete!";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $response['message'] = "Missing temporary folder for file upload!";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $response['message'] = "Failed to write file to disk!";
                break;
            default:
                $response['message'] = "Error uploading file!";
        }
        error_log("UPLOAD ERROR: " . $response['message']);
    }
    
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo json_encode($response);
        exit;
    }
    
    if ($response['success']) {
        $success_message = $response['message'];
    } else {
        $error_message = $response['message'];
    }
}

// Check if profile completion is enforced
$isProfileCompletionForced = isset($_SESSION['force_profile_completion']) && $_SESSION['force_profile_completion'] === true;

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_entries FROM ojt_entries WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_entries = $stmt->fetch()['total_entries'];
    
    $stmt = $pdo->prepare("SELECT SUM(hours_spent) as total_hours FROM ojt_entries WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_hours = $stmt->fetch()['total_hours'] ?: 0;
    
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as completed_tasks FROM ojt_entries WHERE user_id = ? AND status = 'completed'");
    $stmt->execute([$user_id]);
    $completed_tasks = $stmt->fetch()['completed_tasks'];
    
  
    $stmt = $pdo->prepare("SELECT * FROM ojt_entries WHERE user_id = ? ORDER BY created_at DESC LIMIT 3");
    $stmt->execute([$user_id]);
    $recent_activity = $stmt->fetchAll();
} catch (Exception $e) {
    $error_message = "Error loading statistics: " . $e->getMessage();
    $total_entries = 0;
    $total_hours = 0;
    $completed_tasks = 0;
    $recent_activity = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Bench OJT Journey</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="icon" type="image/x-icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <link rel="stylesheet" href="../assets/css/profile.css">
    <script src="https://unpkg.com/lucide@latest"></script>



    <style>
        /* Notification Popup Styles - Internal CSS */
        .notification-popup {
            position: fixed;
            top: 20px;
            right: 20px;
            min-width: 320px;
            max-width: 450px;
            padding: 18px 22px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.25);
            z-index: 99999;
            display: flex;
            align-items: center;
            gap: 14px;
            animation: slideInRight 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            backdrop-filter: blur(12px);
        }

        .notification-popup.success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-left: 5px solid #047857;
            color: white;
        }

        .notification-popup.error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border-left: 5px solid #b91c1c;
            color: white;
        }

        .notification-popup-icon {
            width: 32px;
            height: 32px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.25);
        }

        .notification-popup-icon i {
            width: 20px;
            height: 20px;
        }

        .notification-popup-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .notification-popup-title {
            font-weight: 700;
            font-size: 16px;
            line-height: 1.4;
            letter-spacing: -0.01em;
        }

        .notification-popup-message {
            font-size: 14px;
            opacity: 0.95;
            line-height: 1.5;
            font-weight: 400;
        }

        .notification-popup-close {
            width: 28px;
            height: 28px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border-radius: 6px;
            transition: all 0.2s ease;
            background: transparent;
        }

        .notification-popup-close:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: scale(1.15);
        }

        .notification-popup-close i {
            width: 18px;
            height: 18px;
        }

        .notification-popup-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 4px;
            background: rgba(255, 255, 255, 0.45);
            border-radius: 0 0 0 12px;
            animation: progressBar 5s linear forwards;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(500px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(500px);
                opacity: 0;
            }
        }

        @keyframes progressBar {
            from {
                width: 100%;
            }
            to {
                width: 0%;
            }
        }

        .notification-popup.hiding {
            animation: slideOutRight 0.4s ease-in-out forwards;
        }

        @media (max-width: 768px) {
            .notification-popup {
                top: 80px;
                right: 10px;
                left: 10px;
                min-width: auto;
                max-width: none;
                padding: 16px 18px;
            }

            .notification-popup-icon {
                width: 28px;
                height: 28px;
            }

            .notification-popup-icon i {
                width: 18px;
                height: 18px;
            }

            .notification-popup-title {
                font-size: 15px;
            }

            .notification-popup-message {
                font-size: 13px;
            }

            @keyframes slideInRight {
                from {
                    transform: translateY(-100px);
                    opacity: 0;
                }
                to {
                    transform: translateY(0);
                    opacity: 1;
                }
            }

            @keyframes slideOutRight {
                from {
                    transform: translateY(0);
                    opacity: 1;
                }
                to {
                    transform: translateY(-100px);
                    opacity: 0;
                }
            }
        }
        
        /* Alert Banner Styles */
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            font-size: 15px;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            animation: slideDown 0.3s ease-out;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border-left: 5px solid #047857;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            border-left: 5px solid #b91c1c;
        }
        
        .alert i {
            flex-shrink: 0;
        }
        
        @keyframes slideDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        /* ADDED: Styles to disable sidebar links when profile is incomplete */
        <?php if ($isProfileCompletionForced): ?>
        .sidebar a:not([href*="profile.php"]):not([href*="logout.php"]) {
            pointer-events: none;
            opacity: 0.5;
            cursor: not-allowed !important;
        }
        
        /* Disable links in Recent Activity section */
        .no-activity a[href*="ojtentries"],
        .profile-content a[href*="ojtentries"],
        .recent-activity-list a,
        a[onclick*="openActivityModal"] {
            pointer-events: none;
            opacity: 0.5;
            cursor: not-allowed !important;
        }
        <?php endif; ?>
    </style>
</head>
<body>
  
    <div class="mobile-overlay" id="mobileOverlay"></div>

    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content" id="mainContent">
        <div class="profile-container">
    
            <div class="profile-header">
                <div>
                    <h1 class="profile-title">Profile</h1>
                    <p style="color: #64748b; margin-top: 0.5rem;">Manage your personal information and account settings</p>
                </div>
            </div>


            
            <div class="profile-layout">
             
                <div class="profile-sidebar">
                  
                    <div class="profile-picture-section">
                        <div class="profile-picture-container">
                            <?php if (!empty($user['profile_picture'])): ?>
                                <img src="../<?php echo htmlspecialchars($user['profile_picture']); ?>" 
                                     alt="Profile Picture" 
                                     class="profile-picture"
                                     onclick="zoomProfilePicture(event)"
                                     style="cursor: pointer;">
                            <?php else: ?>
                                <div class="profile-picture-placeholder"
                                     onclick="zoomProfilePicture(event)"
                                     style="cursor: pointer;">
                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            
                            <label class="profile-picture-upload disabled" id="uploadButton" title="Click 'Edit Profile' to enable uploads">
                                <i data-lucide="camera"></i>
                                <input type="file" 
                                       id="profilePictureInput" 
                                       name="profile_picture" 
                                       accept="image/*"
                                       disabled
                                       onchange="uploadProfilePicture()">
                            </label>
                        </div>
                        
                        <h2 class="profile-name"><?php echo htmlspecialchars($user['name']); ?></h2>
                        <span class="profile-role"><?php echo ucfirst(htmlspecialchars($user['role'])); ?></span>
                        <p style="color: #64748b; margin: 0; font-size: 0.875rem;"><?php echo htmlspecialchars($user['email']); ?></p>
                        
                        <div style="margin-top: 1rem; display: flex; gap: 0.5rem; justify-content: center;">
                            <button type="button" class="btn-primary" style="padding: 0.5rem 1rem;" onclick="enableEditMode()">
                                <i data-lucide="edit" style="width: 16px; height: 16px;"></i>
                                <span>Edit Profile</span>
                            </button>
                        </div>
                    </div>
               
                    <div class="profile-stats">
                        <div class="profile-stat-item">
                            <div class="profile-stat-icon" style="background: linear-gradient(135deg, #34d399 0%, #10b981 100%);">
                                <i data-lucide="file-text"></i>
                            </div>
                            <div class="profile-stat-content">
                                <h3><?php echo $total_entries; ?></h3>
                                <p>OJT Entries</p>
                            </div>
                        </div>
                        
                        <div class="profile-stat-item">
                            <div class="profile-stat-icon" style="background: linear-gradient(135deg, #10b981 0%, #34d399 100%);">
                                <i data-lucide="clock"></i>
                            </div>
                            <div class="profile-stat-content">
                                <h3><?php echo $total_hours; ?> hrs</h3>
                                <p>Total Hours</p>
                            </div>
                        </div>
                        
                        <div class="profile-stat-item">
                            <div class="profile-stat-icon" style="background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);">
                                <i data-lucide="check-circle"></i>
                            </div>
                            <div class="profile-stat-content">
                                <h3><?php echo $completed_tasks; ?></h3>
                                <p>Completed Tasks</p>
                            </div>
                        </div>
                        
                        <div class="profile-stat-item">
                            <div class="profile-stat-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);">
                                <i data-lucide="target"></i>
                            </div>
                            <div class="profile-stat-content">
                                <h3><?php echo round(($total_hours / 480) * 100, 1); ?>%</h3>
                                <p>Progress</p>
                            </div>
                        </div>
                    </div>
                </div>
                
       
                <div class="profile-content">
                   
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h2 class="profile-card-title">
                                <i data-lucide="user"></i>
                                <span>Personal Information</span>
                            </h2>
                        </div>
                        
                        <form method="POST" action="" id="profileForm">
                            <div class="profile-form">
                                <div class="form-group">
                                    <label for="name">Full Name *</label>
                                    <input type="text" 
                                           id="name" 
                                           name="name" 
                                           value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" 
                                           disabled
                                           required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">Email Address *</label>
                                    <input type="email" 
                                           id="email" 
                                           name="email" 
                                           value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" 
                                           disabled
                                           required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="phone">Phone Number<?php if ($isProfileCompletionForced) echo ' *'; ?></label>
                                    <input type="tel" 
                                           id="phone" 
                                           name="phone" 
                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                           disabled
                                           placeholder="+63 912 345 6789"
                                           <?php if ($isProfileCompletionForced) echo 'required'; ?>>
                                </div>
                                
                                <div class="form-group">
                                    <label for="department">Department/College Name<?php if ($isProfileCompletionForced) echo ' *'; ?></label>
                                    <input type="text" 
                                           id="department" 
                                           name="department" 
                                           value="<?php echo htmlspecialchars($user['department'] ?? ''); ?>" 
                                           disabled
                                           placeholder="e.g., College of Computer Studies"
                                           <?php if ($isProfileCompletionForced) echo 'required'; ?>>
                                </div>
                                
                                <div class="form-group">
                                    <label for="student_id">Student ID<?php if ($isProfileCompletionForced) echo ' *'; ?></label>
                                    <input type="text" 
                                           id="student_id" 
                                           name="student_id" 
                                           value="<?php echo htmlspecialchars($user['student_id'] ?? ''); ?>" 
                                           disabled
                                           placeholder="e.g., 2023-00123"
                                           <?php if ($isProfileCompletionForced) echo 'required'; ?>>
                                </div>
                                
                                <div class="form-group">
                                    <label for="company">Company<?php if ($isProfileCompletionForced) echo ' *'; ?></label>
                                    <input type="text" 
                                           id="company" 
                                           name="company" 
                                           value="<?php echo htmlspecialchars($user['company'] ?? ''); ?>" 
                                           disabled
                                           placeholder="e.g., Tech Solutions Inc."
                                           <?php if ($isProfileCompletionForced) echo 'required'; ?>>
                                </div>
                                
                                <div class="form-group">
                                    <label for="position">Position<?php if ($isProfileCompletionForced) echo ' *'; ?></label>
                                    <input type="text" 
                                           id="position" 
                                           name="position" 
                                           value="<?php echo htmlspecialchars($user['position'] ?? ''); ?>" 
                                           disabled
                                           placeholder="e.g., Software Developer Intern"
                                           <?php if ($isProfileCompletionForced) echo 'required'; ?>>
                                </div>
                                
                                <div class="form-group">
                                    <label for="supervisor">Supervisor<?php if ($isProfileCompletionForced) echo ' *'; ?></label>
                                    <input type="text" 
                                           id="supervisor" 
                                           name="supervisor" 
                                           value="<?php echo htmlspecialchars($user['supervisor'] ?? ''); ?>" 
                                           disabled
                                           placeholder="e.g., John Doe"
                                           <?php if ($isProfileCompletionForced) echo 'required'; ?>>
                                </div>
                                
                                <div class="form-group">
                                    <label for="start_date">Start Date<?php if ($isProfileCompletionForced) echo ' *'; ?></label>
                                    <input type="date" 
                                           id="start_date" 
                                           name="start_date" 
                                           disabled
                                           value="<?php echo htmlspecialchars($user['start_date'] ?? ''); ?>"
                                           <?php if ($isProfileCompletionForced) echo 'required'; ?>>
                                </div>
                                
                                <div class="form-group">
                                    <label for="end_date">End Date<?php if ($isProfileCompletionForced) echo ' *'; ?></label>
                                    <input type="date" 
                                           id="end_date" 
                                           name="end_date" 
                                           disabled
                                           value="<?php echo htmlspecialchars($user['end_date'] ?? ''); ?>"
                                           <?php if ($isProfileCompletionForced) echo 'required'; ?>>
                                </div>
                                
                                <div class="form-group full-width">
                                    <label for="bio">Bio / About Me</label>
                                    <textarea id="bio" 
                                              name="bio" 
                                              disabled
                                              placeholder="Tell us about yourself, your goals, and interests..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="form-actions">
                                    <button type="reset" class="btn-secondary" id="resetBtn" disabled>Reset</button>
                                    <button type="submit" name="update_profile" class="btn-primary" id="saveBtn" disabled>
                                        <i data-lucide="save"></i>
                                        <span>Save Changes</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                    
             
                     <div class="profile-card">
                        <div class="profile-card-header">
                            <h2 class="profile-card-title">
                                <i data-lucide="lock"></i>
                                <span>Security & Password</span>
                            </h2>
                        </div>
                        
                        <!-- Display Current Password Section -->
                        <div style="background: #f8fafc; border-radius: 8px; padding: 1rem; margin-bottom: 1.5rem; border-left: 4px solid #10b981;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                <i data-lucide="info" style="width: 16px; height: 16px; color: #10b981;"></i>
                                <strong style="color: #1e293b;">Your Current Password</strong>
                            </div>
                            <div style="background: white; padding: 0.75rem 1rem; border-radius: 6px; border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 0.75rem;">
                                <i data-lucide="key" style="width: 18px; height: 18px; color: #64748b;"></i>
                                <span id="passwordDisplay" style="font-family: 'Courier New', monospace; font-size: 1rem; color: #1e293b; font-weight: 500; flex: 1;">••••••••</span>
                                <span id="passwordActual" style="display: none;"><?php echo htmlspecialchars($plain_password); ?></span>
                                <button type="button" id="togglePasswordBtn" onclick="togglePasswordVisibility()" 
                                        style="background: #64748b; color: white; border: none; padding: 0.375rem 0.75rem; border-radius: 4px; cursor: pointer; font-size: 0.875rem; display: flex; align-items: center; gap: 0.25rem;">
                                    <i data-lucide="eye" id="eyeIcon" style="width: 14px; height: 14px;"></i>
                                    <span id="toggleText">Show</span>
                                </button>
                                <button type="button" onclick="copyPassword('<?php echo htmlspecialchars($plain_password); ?>')" 
                                        style="background: #10b981; color: white; border: none; padding: 0.375rem 0.75rem; border-radius: 4px; cursor: pointer; font-size: 0.875rem; display: flex; align-items: center; gap: 0.25rem;">
                                    <i data-lucide="copy" style="width: 14px; height: 14px;"></i>
                                    <span>Copy</span>
                                </button>
                            </div>
                        </div>
                        
                        <form method="POST" action="" id="passwordForm" class="password-form">
                            <div class="form-group">
                                <label for="current_password">Current Password *</label>
                                <div style="position: relative;">
                                    <input type="password" 
                                           id="current_password" 
                                           name="current_password" 
                                           required
                                           placeholder="Enter your current password"
                                           style="padding-right: 45px;">
                                    <button type="button" 
                                            onclick="toggleInputPassword('current_password')" 
                                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; padding: 5px; display: flex; align-items: center; color: #64748b;">
                                        <i data-lucide="eye" id="current_password_icon" style="width: 18px; height: 18px;"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="new_password">New Password *</label>
                                <div style="position: relative;">
                                    <input type="password" 
                                           id="new_password" 
                                           name="new_password" 
                                           required
                                           placeholder="Enter new password (min. 6 characters)"
                                           style="padding-right: 45px;">
                                    <button type="button" 
                                            onclick="toggleInputPassword('new_password')" 
                                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; padding: 5px; display: flex; align-items: center; color: #64748b;">
                                        <i data-lucide="eye" id="new_password_icon" style="width: 18px; height: 18px;"></i>
                                    </button>
                                </div>
                                <small style="color: #64748b; font-size: 0.75rem; margin-top: 0.25rem; display: block;">
                                    Password must be at least 6 characters long
                                </small>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password *</label>
                                <div style="position: relative;">
                                    <input type="password" 
                                           id="confirm_password" 
                                           name="confirm_password" 
                                           required
                                           placeholder="Confirm your new password"
                                           style="padding-right: 45px;">
                                    <button type="button" 
                                            onclick="toggleInputPassword('confirm_password')" 
                                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; padding: 5px; display: flex; align-items: center; color: #64748b;">
                                        <i data-lucide="eye" id="confirm_password_icon" style="width: 18px; height: 18px;"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="change_password" class="btn-primary">
                                    <i data-lucide="key"></i>
                                    <span>Change Password</span>
                                </button>
                            </div>
                        </form>
                    </div>
                    
                  
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h2 class="profile-card-title">
                                <i data-lucide="activity"></i>
                                <span>Recent Activity</span>
                            </h2>
                            <?php if ($isProfileCompletionForced): ?>
                            <a href="#" onclick="event.preventDefault(); return false;" style="color: var(--primary-color); text-decoration: none; font-weight: 600; font-size: 0.875rem; opacity: 0.5; cursor: not-allowed;">
                                View All
                            </a>
                            <?php else: ?>
                            <a href="#" onclick="openActivityModal(event)" style="color: var(--primary-color); text-decoration: none; font-weight: 600; font-size: 0.875rem;">
                                View All
                            </a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="recent-activity-list">
                            <?php if (!empty($recent_activity)): ?>
                                <?php foreach ($recent_activity as $activity): ?>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i data-lucide="file-text"></i>
                                        </div>
                                        <div class="activity-content">
                                            <div class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></div>
                                            <div class="activity-description">
                                                <?php echo strlen($activity['description']) > 100 ? 
                                                    substr(htmlspecialchars($activity['description']), 0, 100) . '...' : 
                                                    htmlspecialchars($activity['description']); ?>
                                            </div>
                                            <div class="activity-meta">
                                                <div class="activity-meta-item">
                                                    <i data-lucide="calendar" style="width: 12px; height: 12px;"></i>
                                                    <span><?php echo date('M j, Y', strtotime($activity['entry_date'])); ?></span>
                                                </div>
                                                <div class="activity-meta-item">
                                                    <i data-lucide="clock" style="width: 12px; height: 12px;"></i>
                                                    <span><?php echo $activity['hours_spent']; ?> hours</span>
                                                </div>
                                                <div class="activity-meta-item">
                                                    <?php 
                                                    $status_color = '';
                                                    switch ($activity['status']) {
                                                        case 'completed': $status_color = '#10b981'; break;
                                                        case 'in_progress': $status_color = '#3b82f6'; break;
                                                        default: $status_color = '#f59e0b';
                                                    }
                                                    ?>
                                                    <i data-lucide="circle" style="width: 12px; height: 12px; color: <?php echo $status_color; ?>;"></i>
                                                    <span><?php echo ucfirst(str_replace('_', ' ', $activity['status'])); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="no-activity">
                                    <i data-lucide="calendar"></i>
                                    <h3 style="margin-bottom: 0.5rem;">No recent activity</h3>
                                    <p style="margin-bottom: 1.5rem;">Start logging your OJT activities to see them here</p>
                                    <?php if ($isProfileCompletionForced): ?>
                                    <button class="btn-primary" style="opacity: 0.5; cursor: not-allowed;" onclick="event.preventDefault(); showAlert('Please complete your profile information first!', 'error'); return false;">
                                        <i data-lucide="plus"></i>
                                        <span>Add First Entry</span>
                                    </button>
                                    <?php else: ?>
                                    <a href="ojtentries.php" class="btn-primary">
                                        <i data-lucide="plus"></i>
                                        <span>Add First Entry</span>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
  
    <form id="profilePictureForm" method="POST" action="" enctype="multipart/form-data" style="display: none;">
        <input type="file" name="profile_picture" id="hiddenProfilePicture">
    </form>

    <div class="modal-overlay" id="activityModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>All Recent Activity</h2>
                <button class="modal-close" id="activityModalClose">&times;</button>
            </div>
            <div class="modal-body" id="modalActivityList">
                <div class="modal-empty">
                    <i data-lucide="loader"></i>
                    <p>Loading activity...</p>
                </div>
            </div>
        </div>
    </div>

    <div class="zoom-modal" id="profileZoomModal" onclick="closeProfileZoom(event)">
        <div class="zoom-modal-content">
            <button class="zoom-modal-close" onclick="closeProfileZoom()">&times;</button>
            <img id="zoomProfileImage" src="" alt="Profile Picture">
        </div>
    </div>
    
    <script>
      
        document.addEventListener('DOMContentLoaded', function() {
            lucide.createIcons();
            setupMobileSidebar();
            
           
            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => alert.remove(), 500);
                });
            }, 5000);
        });
        
       
        function uploadProfilePicture() {
            const fileInput = document.getElementById('profilePictureInput');
            
            if (fileInput.files.length > 0) {
                const file = fileInput.files[0];
                
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Only JPG, PNG, and GIF files are allowed!');
                    fileInput.value = '';
                    return;
                }
                
               
                if (file.size > 2 * 1024 * 1024) {
                    alert('File size must be less than 2MB!');
                    fileInput.value = '';
                    return;
                }
            
                const uploadBtn = document.querySelector('.profile-picture-upload');
                const spinner = document.createElement('i');
                spinner.setAttribute('data-lucide', 'loader');
                spinner.style.animation = 'spin 1s linear infinite';
                const originalIcon = uploadBtn.innerHTML;
                uploadBtn.innerHTML = '';
                uploadBtn.appendChild(spinner);
                lucide.createIcons();
                uploadBtn.style.pointerEvents = 'none';
                uploadBtn.style.opacity = '0.6';
                
              
                const formData = new FormData();
                formData.append('profile_picture', file);
                
               
                const xhr = new XMLHttpRequest();
                
                xhr.onreadystatechange = function() {
                    if (xhr.readyState === 4) {
                        if (xhr.status === 200) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                if (response.success) {
                                    console.log('Upload successful, reloading...');
                                    setTimeout(function() {
                                        location.reload();
                                    }, 500);
                                } else {
                                    alert('Upload failed: ' + (response.message || 'Unknown error'));
                                    uploadBtn.innerHTML = originalIcon;
                                    uploadBtn.style.pointerEvents = 'auto';
                                    uploadBtn.style.opacity = '1';
                                    lucide.createIcons();
                                    fileInput.value = '';
                                }
                            } catch (e) {
                                console.error('Failed to parse response:', xhr.responseText);
                                alert('Unexpected response from server');
                                uploadBtn.innerHTML = originalIcon;
                                uploadBtn.style.pointerEvents = 'auto';
                                uploadBtn.style.opacity = '1';
                                lucide.createIcons();
                                fileInput.value = '';
                            }
                        } else {
                            alert('Upload failed! Status: ' + xhr.status);
                            uploadBtn.innerHTML = originalIcon;
                            uploadBtn.style.pointerEvents = 'auto';
                            uploadBtn.style.opacity = '1';
                            lucide.createIcons();
                            fileInput.value = '';
                        }
                    }
                };
                
                xhr.onerror = function() {
                    alert('Upload error occurred!');
                    uploadBtn.innerHTML = originalIcon;
                    uploadBtn.style.pointerEvents = 'auto';
                    uploadBtn.style.opacity = '1';
                    lucide.createIcons();
                    fileInput.value = '';
                };
                
                xhr.onabort = function() {
                    alert('Upload was aborted!');
                    uploadBtn.innerHTML = originalIcon;
                    uploadBtn.style.pointerEvents = 'auto';
                    uploadBtn.style.opacity = '1';
                    lucide.createIcons();
                    fileInput.value = '';
                };
                
                xhr.open('POST', window.location.href, true);
                
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.send(formData);
            }
        }
        
       
        function enableEditMode() {
            const inputs = document.querySelectorAll('#profileForm input, #profileForm textarea, #profileForm select');
            const saveBtn = document.getElementById('saveBtn');
            const resetBtn = document.getElementById('resetBtn');
            const uploadButton = document.getElementById('uploadButton');
            const profilePictureInput = document.getElementById('profilePictureInput');
            
    
            inputs.forEach(input => {
                input.disabled = false;
            });
            
          
            if (saveBtn) saveBtn.disabled = false;
            if (resetBtn) resetBtn.disabled = false;
            
      
            if (uploadButton) {
                uploadButton.classList.remove('disabled');
                uploadButton.title = 'Upload new photo';
            }
            if (profilePictureInput) {
                profilePictureInput.disabled = false;
            }
            
          
            lucide.createIcons();
            
          
            if (inputs.length > 0) {
                inputs[0].focus();
            }
        }
 
        function setupMobileSidebar() {
            const mobileOverlay = document.getElementById('mobileOverlay');
            const mainContent = document.getElementById('mainContent');
            const sidebar = document.getElementById('sidebarContainer');
            
            if (mobileOverlay && sidebar && mainContent) {
                
                const originalToggleMobileMenu = window.toggleMobileMenu;
                const originalCloseMobileMenu = window.closeMobileMenu;
                
                window.toggleMobileMenu = function(event) {
                    if (event) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    
                    if (sidebar.classList.contains('mobile-open')) {
                        originalCloseMobileMenu(event);
                    } else {
                        if (originalToggleMobileMenu) {
                            originalToggleMobileMenu(event);
                        }
                        mobileOverlay.classList.add('active');
                        mainContent.classList.add('blurred');
                    }
                    
                    return false;
                };
                
                window.closeMobileMenu = function(event) {
                    if (event) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    
                    if (originalCloseMobileMenu) {
                        originalCloseMobileMenu(event);
                    }
                    mobileOverlay.classList.remove('active');
                    mainContent.classList.remove('blurred');
                    
                    return false;
                };
                
           
                mobileOverlay.addEventListener('click', function() {
                    window.closeMobileMenu();
                });
                
             
                document.addEventListener('click', function(event) {
                    const mobileMenuButton = document.getElementById('mobileMenuButton');
                    
                    if (window.innerWidth <= 768 && 
                        sidebar.classList.contains('mobile-open') &&
                        !sidebar.contains(event.target) &&
                        (!mobileMenuButton || !mobileMenuButton.contains(event.target))) {
                        window.closeMobileMenu();
                    }
                });
 
                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
                        window.closeMobileMenu();
                    }
                });
            }
        }

        // --- NEW VALIDATION: Client-side regex checks for profile form ---
        function validateProfileForm() {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const phone = document.getElementById('phone').value.trim();
            const department = document.getElementById('department').value.trim();
            const student_id = document.getElementById('student_id').value.trim();
            const company = document.getElementById('company').value.trim();
            const position = document.getElementById('position').value.trim();
            const supervisor = document.getElementById('supervisor').value.trim();

            // Name: letters and spaces only, max 25
            const nameRegex = /^[A-Za-z\s]{1,25}$/;
            if (name && !nameRegex.test(name)) {
                showAlert('Full name must contain only letters and spaces (max 25 characters).', 'error', document.getElementById('profileForm'));
                return false;
            }

            // Email format (basic)
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (email && !emailRegex.test(email)) {
                showAlert('Invalid email format.', 'error', document.getElementById('profileForm'));
                return false;
            }

            // Phone: digits, spaces, hyphens, plus (10-20 chars)
            const phoneRegex = /^[0-9\s\-\+]{10,20}$/;
            if (phone && !phoneRegex.test(phone)) {
                showAlert('Phone number can only contain digits, spaces, hyphens, and plus sign (10-20 characters).', 'error', document.getElementById('profileForm'));
                return false;
            }

            // Department: letters, numbers, spaces, dots, commas, hyphens
            const deptRegex = /^[A-Za-z0-9\s\.,\-]+$/;
            if (department && !deptRegex.test(department)) {
                showAlert('Department contains invalid characters. Allowed: letters, numbers, spaces, dots, commas, hyphens.', 'error', document.getElementById('profileForm'));
                return false;
            }

            // Student ID: alphanumeric and hyphens only
            const studentIdRegex = /^[A-Za-z0-9\-]+$/;
            if (student_id && !studentIdRegex.test(student_id)) {
                showAlert('Student ID can only contain letters, numbers, and hyphens.', 'error', document.getElementById('profileForm'));
                return false;
            }

            // Company, Position, Supervisor: same as department
            if (company && !deptRegex.test(company)) {
                showAlert('Company contains invalid characters. Allowed: letters, numbers, spaces, dots, commas, hyphens.', 'error', document.getElementById('profileForm'));
                return false;
            }

            if (position && !deptRegex.test(position)) {
                showAlert('Position contains invalid characters. Allowed: letters, numbers, spaces, dots, commas, hyphens.', 'error', document.getElementById('profileForm'));
                return false;
            }

            if (supervisor && !deptRegex.test(supervisor)) {
                showAlert('Supervisor contains invalid characters. Allowed: letters, numbers, spaces, dots, commas, hyphens.', 'error', document.getElementById('profileForm'));
                return false;
            }

            return true;
        }

        // Attach validation to profile form submission
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            if (!validateProfileForm()) {
                e.preventDefault();
                return;
            }

            // Existing required field checks (name, email) – but they are already handled above
            // (We keep the original email regex check for safety)
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!name) {
                e.preventDefault();
                showAlert('Please enter your name', 'error', this);
                return;
            }
            
            if (!email) {
                e.preventDefault();
                showAlert('Please enter your email', 'error', this);
                return;
            }
            
            if (!emailRegex.test(email)) {
                e.preventDefault();
                showAlert('Please enter a valid email address', 'error', this);
                return;
            }
        });
        
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const currentPassword = document.getElementById('current_password').value;
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const passwordForm = document.getElementById('passwordForm');
            
            if (!currentPassword || !newPassword || !confirmPassword) {
                e.preventDefault();
                showAlert('All password fields are required', 'error', passwordForm);
                return;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                showAlert('New password must be at least 6 characters long', 'error', passwordForm);
                return;
            }
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                showAlert('New passwords do not match', 'error', passwordForm);
                return;
            }
        });
 
        function showAlert(message, type = 'success', targetElement = null) {
            console.log('showAlert called:', message, type, targetElement);

            const existingAlerts = document.querySelectorAll('.alert');
            existingAlerts.forEach(alert => alert.remove());

            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type === 'error' ? 'error' : 'success'}`;
            
            const icon = type === 'error' ? 'alert-circle' : 'check-circle';
            alertDiv.innerHTML = `
                <i data-lucide="${icon}" style="width: 20px; height: 20px;"></i>
                <span>${message}</span>
            `;

            // If targetElement is provided, insert before it, otherwise use profile-header
            if (targetElement) {
                console.log('Inserting alert before target element');
                targetElement.parentNode.insertBefore(alertDiv, targetElement);
                // Scroll to the alert smoothly
                setTimeout(() => {
                    alertDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }, 100);
            } else {
                console.log('Inserting alert after profile-header');
                const header = document.querySelector('.profile-header');
                if (header) {
                    header.parentNode.insertBefore(alertDiv, header.nextSibling);
                } else {
                    console.error('.profile-header not found!');
                    document.body.insertBefore(alertDiv, document.body.firstChild);
                }
            }
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            setTimeout(() => {
                alertDiv.style.opacity = '0';
                alertDiv.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alertDiv.remove(), 500);
            }, 5000);
        }
        
        function shareProfile() {
            if (navigator.share) {
                navigator.share({
                    title: 'My OJT Journey Profile',
                    text: `Check out my OJT Journey profile: ${document.querySelector('.profile-name').textContent}`,
                    url: window.location.href
                });
            } else {

                navigator.clipboard.writeText(window.location.href).then(() => {
                    showAlert('Profile link copied to clipboard!', 'success');
                });
            }
        }
        
        function downloadProfile() {
            showAlert('Downloading profile summary...', 'success');

        }
        
        async function openActivityModal(event) {
            if (event) event.preventDefault();
            const modal = document.getElementById('activityModal');
            const activityList = document.getElementById('modalActivityList');
            
            modal.classList.add('active');

            const allActivities = document.querySelectorAll('.recent-activity-list .activity-item');
            
            if (allActivities.length === 0) {
                activityList.innerHTML = `
                    <div class="modal-empty">
                        <i data-lucide="calendar"></i>
                        <p>No activity found</p>
                    </div>
                `;
            } else {
 
                let activityHTML = '';
                
                allActivities.forEach((activity, index) => {
                    activityHTML += `
                        <div class="activity-item" style="margin-bottom: 1rem; animation: slideUp 0.3s ease ${index * 0.05}s both;">
                            ${activity.innerHTML}
                        </div>
                    `;
                });
                
                activityList.innerHTML = activityHTML;
            }
            
            lucide.createIcons();
        }
        
        function closeActivityModal() {
            const modal = document.getElementById('activityModal');
            modal.classList.remove('active');
        }

        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideUp {
                from {
                    opacity: 0;
                    transform: translateY(10px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            .modal-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
                z-index: 2000;
                overflow-y: auto;
            }
            
            .modal-overlay.active {
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 1rem;
            }
            
            .modal-content {
                background: white;
                border-radius: 16px;
                max-width: 600px;
                width: 100%;
                max-height: 80vh;
                overflow-y: auto;
                box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
                animation: popIn 0.3s ease;
            }
            
            @keyframes popIn {
                from {
                    opacity: 0;
                    transform: scale(0.95);
                }
                to {
                    opacity: 1;
                    transform: scale(1);
                }
            }
            
            .modal-header {
                padding: 1.5rem;
                border-bottom: 1px solid #e2e8f0;
                display: flex;
                justify-content: space-between;
                align-items: center;
                position: sticky;
                top: 0;
                background: white;
            }
            
            .modal-header h2 {
                margin: 0;
                font-size: 1.5rem;
                font-weight: 700;
                color: #1e293b;
            }
            
            .modal-close {
                background: none;
                border: none;
                font-size: 2rem;
                cursor: pointer;
                color: #64748b;
                padding: 0;
                width: 32px;
                height: 32px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 8px;
                transition: all 0.2s ease;
            }
            
            .modal-close:hover {
                background: #f1f5f9;
                color: #1e293b;
            }
            
            .modal-body {
                padding: 1.5rem;
            }
            
            .modal-empty {
                text-align: center;
                padding: 3rem 1rem;
                color: #64748b;
            }
            
            .modal-empty i {
                font-size: 3rem;
                color: #cbd5e1;
                margin-bottom: 1rem;
                display: block;
            }
            
            .modal-empty p {
                margin: 0;
            }

            /* Profile Picture Zoom Modal Styles */
            .zoom-modal {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.9);
                z-index: 3000;
                align-items: center;
                justify-content: center;
                opacity: 0;
                transition: opacity 0.3s ease;
                padding: 1rem;
            }

            .zoom-modal.active {
                display: flex;
                opacity: 1;
            }

            .zoom-modal-content {
                position: relative;
                width: 100%;
                height: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
                animation: zoomIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            }

            @keyframes zoomIn {
                from {
                    transform: scale(0.5);
                    opacity: 0;
                }
                to {
                    transform: scale(1);
                    opacity: 1;
                }
            }

            @keyframes zoomOut {
                from {
                    transform: scale(1);
                    opacity: 1;
                }
                to {
                    transform: scale(0.5);
                    opacity: 0;
                }
            }

            .zoom-modal-content.closing {
                animation: zoomOut 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            }

            #zoomProfileImage {
                max-width: 90%;
                max-height: 90%;
                object-fit: contain;
                border-radius: 16px;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
                animation: slideDown 0.4s ease;
            }

            @keyframes slideDown {
                from {
                    transform: translateY(-20px);
                    opacity: 0;
                }
                to {
                    transform: translateY(0);
                    opacity: 1;
                }
            }

            .zoom-modal-close {
                position: absolute;
                top: 1rem;
                right: 1rem;
                background: rgba(255, 255, 255, 0.2);
                border: 2px solid white;
                color: white;
                font-size: 2rem;
                cursor: pointer;
                padding: 0.5rem 1rem;
                border-radius: 8px;
                transition: all 0.3s ease;
                width: 44px;
                height: 44px;
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 3001;
            }

            .zoom-modal-close:hover {
                background: rgba(255, 255, 255, 0.3);
                transform: scale(1.1);
            }

            @media (max-width: 768px) {
                #zoomProfileImage {
                    max-width: 95%;
                    max-height: 95%;
                }

                .zoom-modal-close {
                    top: 0.5rem;
                    right: 0.5rem;
                    width: 40px;
                    height: 40px;
                    font-size: 1.5rem;
                }
            }
        `;
        document.head.appendChild(style);

        document.addEventListener('DOMContentLoaded', function() {
            const activityModal = document.getElementById('activityModal');
            const activityModalClose = document.getElementById('activityModalClose');
            
            if (activityModalClose) {
                activityModalClose.addEventListener('click', closeActivityModal);
            }
            
            if (activityModal) {
                activityModal.addEventListener('click', function(e) {
                    if (e.target === activityModal) {
                        closeActivityModal();
                    }
                });
            }
            
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && activityModal && activityModal.classList.contains('active')) {
                    closeActivityModal();
                }
            });
        });

        function zoomProfilePicture(event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }

            const modal = document.getElementById('profileZoomModal');
            const imageElement = document.getElementById('zoomProfileImage');

            const sourceImage = event.target;
            
            if (sourceImage.tagName === 'IMG') {
                imageElement.src = sourceImage.src;
            } else if (sourceImage.classList.contains('profile-picture-placeholder')) {
  
                imageElement.style.background = 'linear-gradient(135deg, #34d399 0%, #10b981 100%)';
                imageElement.style.borderRadius = '50%';
                imageElement.style.width = '400px';
                imageElement.style.height = '400px';
                imageElement.textContent = sourceImage.textContent;
                imageElement.style.fontSize = '100px';
                imageElement.style.fontWeight = '600';
                imageElement.style.color = 'white';
                imageElement.style.display = 'flex';
                imageElement.style.alignItems = 'center';
                imageElement.style.justifyContent = 'center';
            }
            
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeProfileZoom(event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
 
                if (event.target.id !== 'profileZoomModal') {
                    return;
                }
            }

            const modal = document.getElementById('profileZoomModal');
            const content = document.querySelector('.zoom-modal-content');
            
            if (modal.classList.contains('active')) {
     
                if (content) {
                    content.classList.add('closing');
                }
  
                setTimeout(() => {
                    modal.classList.remove('active');
                    if (content) {
                        content.classList.remove('closing');
                    }
                    document.body.style.overflow = 'auto';
                }, 300);
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('profileZoomModal');
                if (modal && modal.classList.contains('active')) {
                    closeProfileZoom();
                }
            }
        });

        function togglePasswordVisibility() {
            const passwordDisplay = document.getElementById('passwordDisplay');
            const passwordActual = document.getElementById('passwordActual');
            const eyeIcon = document.getElementById('eyeIcon');
            const toggleText = document.getElementById('toggleText');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            
            if (passwordDisplay.textContent === '••••••••') {
                // Show password
                passwordDisplay.textContent = passwordActual.textContent;
                eyeIcon.setAttribute('data-lucide', 'eye-off');
                toggleText.textContent = 'Hide';
                toggleBtn.style.background = '#ef4444';
            } else {
                // Hide password
                passwordDisplay.textContent = '••••••••';
                eyeIcon.setAttribute('data-lucide', 'eye');
                toggleText.textContent = 'Show';
                toggleBtn.style.background = '#64748b';
            }
            
            // Re-render lucide icons
            lucide.createIcons();
        }

        function toggleInputPassword(fieldId) {
            const input = document.getElementById(fieldId);
            const icon = document.getElementById(fieldId + '_icon');
            
            if (input.type === 'password') {
                // Show password
                input.type = 'text';
                icon.setAttribute('data-lucide', 'eye-off');
            } else {
                // Hide password
                input.type = 'password';
                icon.setAttribute('data-lucide', 'eye');
            }
            
        
            lucide.createIcons();
        }

        function copyPassword(password) {
    navigator.clipboard.writeText(password).then(function() {
        const btn = event.target.closest('button');
        const originalHTML = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="check" style="width: 14px; height: 14px;"></i><span>Copied!</span>';
        btn.style.background = '#059669';
        lucide.createIcons();
        
        setTimeout(function() {
            btn.innerHTML = originalHTML;
            btn.style.background = '#10b981';
            lucide.createIcons();
        }, 2000);
    }).catch(function(err) {
        alert('Failed to copy password');
    });
}
    </script>

    <script>
        // Notification Popup System
        function showNotification(type, message) {
            console.log('Showing notification:', type, message);
            
            // Remove any existing notifications
            const existingNotifications = document.querySelectorAll('.notification-popup');
            existingNotifications.forEach(notif => {
                notif.remove();
            });

            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification-popup ${type}`;
            
            const iconName = type === 'success' ? 'check-circle' : 'alert-circle';
            const title = type === 'success' ? 'Success!' : 'Error';
            
            notification.innerHTML = `
                <div class="notification-popup-icon">
                    <i data-lucide="${iconName}"></i>
                </div>
                <div class="notification-popup-content">
                    <div class="notification-popup-title">${title}</div>
                    <div class="notification-popup-message">${message}</div>
                </div>
                <div class="notification-popup-close" onclick="closeNotification(this)">
                    <i data-lucide="x"></i>
                </div>
                <div class="notification-popup-progress"></div>
            `;
            
            document.body.appendChild(notification);
            
            // Render lucide icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            
            // Auto close after 5 seconds
            setTimeout(() => {
                closeNotification(notification.querySelector('.notification-popup-close'));
            }, 5000);
        }

        function closeNotification(element) {
            const notification = element.closest('.notification-popup');
            if (notification) {
                notification.classList.add('hiding');
                setTimeout(() => {
                    notification.remove();
                }, 400);
            }
        }

        // Show notifications on page load
        window.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded, checking for messages...');
            
            <?php if (!empty($success_message)): ?>
            console.log('Success message found');
            setTimeout(function() {
                <?php if ($form_type === 'password'): ?>
                const passwordForm = document.getElementById('passwordForm');
                if (passwordForm) {
                    showAlert(<?php echo json_encode($success_message, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>, 'success', passwordForm);
                } else {
                    console.error('Password form not found!');
                    showAlert(<?php echo json_encode($success_message, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>, 'success');
                }
                <?php elseif ($form_type === 'profile'): ?>
                const profileForm = document.getElementById('profileForm');
                if (profileForm) {
                    showAlert(<?php echo json_encode($success_message, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>, 'success', profileForm);
                } else {
                    console.error('Profile form not found!');
                    showAlert(<?php echo json_encode($success_message, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>, 'success');
                }
                <?php else: ?>
                showAlert(<?php echo json_encode($success_message, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>, 'success');
                <?php endif; ?>
            }, 300);
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
            console.log('Error message found');
            setTimeout(function() {
                <?php if ($form_type === 'password'): ?>
                const passwordForm = document.getElementById('passwordForm');
                if (passwordForm) {
                    showAlert(<?php echo json_encode($error_message, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>, 'error', passwordForm);
                } else {
                    console.error('Password form not found!');
                    showAlert(<?php echo json_encode($error_message, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>, 'error');
                }
                <?php elseif ($form_type === 'profile'): ?>
                const profileForm = document.getElementById('profileForm');
                if (profileForm) {
                    showAlert(<?php echo json_encode($error_message, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>, 'error', profileForm);
                } else {
                    console.error('Profile form not found!');
                    showAlert(<?php echo json_encode($error_message, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>, 'error');
                }
                <?php else: ?>
                showAlert(<?php echo json_encode($error_message, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>, 'error');
                <?php endif; ?>
            }, 300);
            <?php endif; ?>
        });
        
        // ADDED: Prevent navigation when profile is incomplete
        <?php if ($isProfileCompletionForced): ?>
        document.addEventListener('DOMContentLoaded', function() {
            // Disable all sidebar links except profile and logout
            const sidebarLinks = document.querySelectorAll('.sidebar a');
            sidebarLinks.forEach(link => {
                if (!link.href.includes('profile.php') && !link.href.includes('logout.php')) {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        showAlert('Please complete your profile information first! Fill in all required fields (Phone, Department, Student ID, Company, Position, Supervisor, Start Date, End Date).', 'error');
                        return false;
                    });
                }
            });
            
            // ADDED: Block all links in the page content (like "Add Entry", "View All", etc.)
            const contentLinks = document.querySelectorAll('.profile-content a, .recent-activity-list a, .no-activity a');
            contentLinks.forEach(link => {
                // Allow links that are just # (modals, etc.) but block actual navigation
                if (link.href && !link.href.endsWith('#') && link.href.includes('ojtentries')) {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        showAlert('Please complete your profile information first! Fill in all required fields before accessing OJT Entries.', 'error');
                        return false;
                    });
                }
            });
            
            // Block the "View All" activity modal link
            const viewAllLink = document.querySelector('a[onclick*="openActivityModal"]');
            if (viewAllLink) {
                viewAllLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    showAlert('Please complete your profile information first!', 'error');
                    return false;
                });
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>