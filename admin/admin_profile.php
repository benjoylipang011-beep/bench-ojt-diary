<?php
/**
 * Admin Profile Page
 * Location: bench_ojt_journey/admin/admin_profile.php
 * 
 * FIX: Profile picture URL now uses the DB value directly (no broken path manipulation)
 */

require_once __DIR__ . '/../config/config.php';
require_admin();

$page_title = 'My Profile';
$current_admin_id = get_user_id();

// Get admin data
try {
    $stmt = $pdo->prepare("
        SELECT id, name, email, profile_picture, phone, bio, theme, language, timezone, 
               is_super_admin, is_active, last_login, created_at
        FROM admins 
        WHERE id = ?
    ");
    $stmt->execute([$current_admin_id]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        $_SESSION['error'] = 'Admin profile not found';
        redirect('admin_dashboard.php');
    }
    
    // Update session with latest profile picture
    if ($admin['profile_picture']) {
        $_SESSION['photo'] = $admin['profile_picture'];
    }
    
} catch (PDOException $e) {
    error_log("Error fetching admin profile: " . $e->getMessage());
    $_SESSION['error'] = 'Error loading profile';
    redirect('admin_dashboard.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        // Validate CSRF token
        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            $_SESSION['error'] = 'Invalid security token';
            redirect('admin_profile.php');
        }
        
        $name = sanitize_input($_POST['name']);
        $email = sanitize_input($_POST['email']);
        $phone = sanitize_input($_POST['phone']);
        $bio = sanitize_input($_POST['bio']);
        $theme = sanitize_input($_POST['theme']);
        $language = sanitize_input($_POST['language']);
        $timezone = sanitize_input($_POST['timezone']);
        
        // Validate inputs
        $errors = [];
        
        if (empty($name)) {
            $errors[] = 'Name is required';
        }
        
        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!validate_email($email)) {
            $errors[] = 'Invalid email format';
        }
        
        // Check if email is already taken by another admin
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ? AND id != ?");
        $stmt->execute([$email, $current_admin_id]);
        if ($stmt->fetch()) {
            $errors[] = 'Email is already taken by another admin';
        }
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE admins 
                    SET name = ?, email = ?, phone = ?, bio = ?, theme = ?, language = ?, timezone = ?
                    WHERE id = ?
                ");
                
                if ($stmt->execute([$name, $email, $phone, $bio, $theme, $language, $timezone, $current_admin_id])) {
                    // Update session variables
                    $_SESSION['name'] = $name;
                    $_SESSION['email'] = $email;
                    $_SESSION['theme'] = $theme;
                    
                    // Log activity
                    log_activity('profile_update', 'Admin updated profile information');
                    
                    $_SESSION['success'] = 'Profile updated successfully!';
                } else {
                    $_SESSION['error'] = 'Failed to update profile';
                }
            } catch (PDOException $e) {
                error_log("Error updating profile: " . $e->getMessage());
                $_SESSION['error'] = 'Database error occurred';
            }
        } else {
            $_SESSION['error'] = implode('<br>', $errors);
        }
        
        redirect('admin_profile.php');
    }
    
    if ($action === 'change_password') {
        // Validate CSRF token
        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            $_SESSION['error'] = 'Invalid security token';
            redirect('admin_profile.php');
        }
        
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate inputs
        $errors = [];
        
        if (empty($current_password)) {
            $errors[] = 'Current password is required';
        }
        
        if (empty($new_password)) {
            $errors[] = 'New password is required';
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = 'New passwords do not match';
        }
        
        // Validate password strength
        $password_validation = validate_password($new_password);
        if (!$password_validation['valid']) {
            $errors[] = $password_validation['message'];
        }
        
        if (empty($errors)) {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
            $stmt->execute([$current_admin_id]);
            $stored_password = $stmt->fetchColumn();
            
            if (!password_verify($current_password, $stored_password)) {
                $errors[] = 'Current password is incorrect';
            }
        }
        
        if (empty($errors)) {
            try {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
                
                if ($stmt->execute([$hashed_password, $current_admin_id])) {
                    // Log activity
                    log_activity('password_change', 'Admin changed password');
                    
                    $_SESSION['success'] = 'Password changed successfully!';
                } else {
                    $_SESSION['error'] = 'Failed to change password';
                }
            } catch (PDOException $e) {
                error_log("Error changing password: " . $e->getMessage());
                $_SESSION['error'] = 'Database error occurred';
            }
        } else {
            $_SESSION['error'] = implode('<br>', $errors);
        }
        
        redirect('admin_profile.php');
    }
}

// ── FIX: Use the DB value directly — it already stores the correct relative path
// e.g. /uploads/profile_pictures/admin_1_1745123456.jpg
// The old code did str_replace('/', '', ...) which destroyed the path entirely.
$profile_picture_url = !empty($admin['profile_picture']) ? $admin['profile_picture'] : '';
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo htmlspecialchars($admin['theme']); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo APP_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="assets/css/admin-sidebar.css">
    <link rel="stylesheet" href="assets/css/admin-main.css">
    <link rel="icon" type="image/icon" href="../../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f0f2f8; margin: 0; }

        .profile-wrap { padding: 28px 32px; max-width: 1200px; margin: 0 auto; }

        /* ── Alerts ── */
        .alert { display: flex; align-items: center; gap: 12px; padding: 14px 18px;
                 border-radius: 10px; margin-bottom: 20px; font-size: 14px; font-weight: 500; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .alert-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .alert i { width: 18px; height: 18px; flex-shrink: 0; }

        /* ── Hero Banner ── */
        .profile-hero {
            background: linear-gradient(135deg, #1e3a5f 0%, #2d6a9f 50%, #1a8a6f 100%);
            border-radius: 20px;
            padding: 36px 40px 0;
            margin-bottom: 70px;
            position: relative;
            overflow: visible;
        }
        .profile-hero::before {
            content: '';
            position: absolute; top: -60px; right: -60px;
            width: 300px; height: 300px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
            pointer-events: none;
        }
        .profile-hero::after {
            content: '';
            position: absolute; bottom: 10px; left: 30%;
            width: 180px; height: 180px;
            background: rgba(255,255,255,0.04);
            border-radius: 50%;
            pointer-events: none;
        }
        .hero-top { display: flex; align-items: flex-end; gap: 28px; position: relative; z-index: 1; }

        /* Avatar */
        .avatar-ring {
            width: 130px; height: 130px; border-radius: 50%;
            border: 5px solid #fff;
            box-shadow: 0 8px 32px rgba(0,0,0,0.25);
            position: absolute;
            bottom: -55px;
            left: 40px;
            cursor: pointer; overflow: hidden;
            transition: transform 0.3s ease;
            z-index: 10;
            background: #fff;
        }
        .avatar-ring:hover { transform: scale(1.05); }
        .avatar-ring img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .avatar-initials {
            width: 100%; height: 100%;
            display: flex; align-items: center; justify-content: center;
            font-size: 2.5rem; font-weight: 800; color: #fff;
            background: linear-gradient(135deg, #667eea, #764ba2);
        }
        .avatar-overlay {
            position: absolute; inset: 0;
            background: rgba(0,0,0,0.55);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            opacity: 0; transition: opacity 0.25s ease;
            color: #fff; font-size: 11px; font-weight: 600; gap: 4px;
        }
        .avatar-overlay i { width: 22px; height: 22px; }
        .avatar-ring:hover .avatar-overlay { opacity: 1; }
        .avatar-uploading .avatar-overlay { opacity: 1; }

        /* Hero info */
        .hero-info { flex: 1; padding-bottom: 28px; padding-left: 170px; color: #fff; }
        .hero-info h1 { font-size: 1.9rem; font-weight: 800; margin: 0 0 6px; }
        .hero-role {
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(255,255,255,0.15); backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.25);
            padding: 5px 14px; border-radius: 20px;
            font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.95);
            margin-bottom: 18px;
        }
        .hero-role i { width: 14px; height: 14px; }
        .hero-meta { display: flex; flex-wrap: wrap; gap: 20px; }
        .hero-meta-item { display: flex; align-items: center; gap: 8px; font-size: 13px; color: rgba(255,255,255,0.85); }
        .hero-meta-item i { width: 15px; height: 15px; opacity: 0.75; }

        /* Hero actions */
        .hero-actions { padding-bottom: 28px; display: flex; gap: 10px; flex-shrink: 0; align-self: flex-end; }
        .btn-hero-edit {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 20px; border-radius: 10px; font-size: 13px; font-weight: 600;
            border: 2px solid rgba(255,255,255,0.6); color: #fff;
            background: rgba(255,255,255,0.12); backdrop-filter: blur(8px);
            cursor: pointer; transition: all 0.2s ease;
        }
        .btn-hero-edit:hover { background: rgba(255,255,255,0.25); border-color: #fff; }
        .btn-hero-edit.active {
            background: rgba(255,255,255,0.9); color: #1e3a5f;
            border-color: transparent;
        }
        .btn-hero-edit i { width: 16px; height: 16px; }

        /* ── Two-col layout ── */
        .profile-grid { display: grid; grid-template-columns: 1fr 360px; gap: 24px; }
        @media (max-width: 900px) { .profile-grid { grid-template-columns: 1fr; } }

        /* ── Cards ── */
        .pcard {
            background: #fff; border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
            border: 1px solid #e8eaf0; overflow: hidden;
            margin-bottom: 24px;
        }
        .pcard:last-child { margin-bottom: 0; }
        .pcard-header {
            display: flex; align-items: center; gap: 10px;
            padding: 18px 24px; border-bottom: 1px solid #f0f2f8;
        }
        .pcard-header-icon {
            width: 36px; height: 36px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; flex-shrink: 0;
        }
        .icon-blue  { background: #eff6ff; color: #2563eb; }
        .icon-green { background: #f0fdf4; color: #16a34a; }
        .icon-amber { background: #fffbeb; color: #d97706; }
        .icon-purple{ background: #faf5ff; color: #7c3aed; }
        .pcard-header-icon i { width: 18px; height: 18px; }
        .pcard-title { font-size: 15px; font-weight: 700; color: #1e293b; flex: 1; }
        .pcard-body { padding: 24px; }

        /* ── Form ── */
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        @media (max-width: 600px) { .form-row { grid-template-columns: 1fr; } }
        .form-group { margin-bottom: 18px; }
        .form-group:last-child { margin-bottom: 0; }
        .form-group label {
            display: block; font-size: 12px; font-weight: 600;
            color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;
            margin-bottom: 7px;
        }
        .form-group label .req { color: #ef4444; margin-left: 2px; }
        .form-control {
            width: 100%; padding: 11px 14px;
            border: 1.5px solid #e2e8f0; border-radius: 10px;
            font-family: 'Inter', sans-serif; font-size: 14px; color: #1e293b;
            background: #f8fafc; transition: all 0.2s ease;
            outline: none;
        }
        .form-control:focus { border-color: #2d6a9f; background: #fff; box-shadow: 0 0 0 3px rgba(45,106,159,0.12); }
        .form-control:disabled { background: #f1f5f9; color: #94a3b8; cursor: not-allowed; border-color: #e2e8f0; }
        textarea.form-control { resize: vertical; min-height: 90px; }
        .form-hint { font-size: 11px; color: #94a3b8; margin-top: 5px; }

        /* ── Password strength ── */
        .pw-strength-bar { height: 4px; border-radius: 4px; margin-top: 8px; background: #e2e8f0; overflow: hidden; }
        .pw-strength-fill { height: 100%; border-radius: 4px; transition: width 0.3s ease, background 0.3s ease; }
        .pw-strength-label { font-size: 11px; font-weight: 600; margin-top: 4px; }
        .pw-weak   .pw-strength-fill { width: 33%; background: #ef4444; }
        .pw-weak   .pw-strength-label { color: #ef4444; }
        .pw-medium .pw-strength-fill { width: 66%; background: #f59e0b; }
        .pw-medium .pw-strength-label { color: #f59e0b; }
        .pw-strong .pw-strength-fill { width: 100%; background: #10b981; }
        .pw-strong .pw-strength-label { color: #10b981; }
        .pw-eye { position: relative; }
        .pw-eye .form-control { padding-right: 42px; }
        .pw-toggle {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer; color: #94a3b8;
            display: flex; align-items: center; padding: 0;
        }
        .pw-toggle:hover { color: #64748b; }
        .pw-toggle i { width: 16px; height: 16px; }

        /* ── Buttons ── */
        .btn-row { display: flex; gap: 10px; margin-top: 22px; flex-wrap: wrap; }
        .btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 20px; border-radius: 10px; font-size: 13px; font-weight: 600;
            border: none; cursor: pointer; transition: all 0.2s ease; font-family: 'Inter', sans-serif;
        }
        .btn i { width: 15px; height: 15px; }
        .btn-primary { background: linear-gradient(135deg, #1e3a5f, #2d6a9f); color: #fff; }
        .btn-primary:hover { opacity: 0.9; transform: translateY(-1px); box-shadow: 0 6px 16px rgba(45,106,159,0.35); }
        .btn-ghost { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
        .btn-ghost:hover { background: #e2e8f0; }

        /* ── Account info tiles ── */
        .info-tile {
            display: flex; align-items: center; gap: 14px;
            padding: 14px 16px; border-radius: 12px;
            background: #f8fafc; border: 1px solid #e8eaf0;
            margin-bottom: 12px; transition: background 0.2s;
        }
        .info-tile:last-child { margin-bottom: 0; }
        .info-tile:hover { background: #f0f4ff; }
        .tile-icon {
            width: 38px; height: 38px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .tile-icon i { width: 17px; height: 17px; }
        .tile-label { font-size: 11px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 3px; }
        .tile-value { font-size: 14px; font-weight: 600; color: #1e293b; }
        .badge-active {
            display: inline-flex; align-items: center; gap: 5px;
            background: #d1fae5; color: #065f46; padding: 3px 10px;
            border-radius: 20px; font-size: 12px; font-weight: 600;
        }
        .badge-active::before { content: ''; width: 6px; height: 6px; background: #10b981; border-radius: 50%; }
        .badge-inactive {
            display: inline-flex; align-items: center; gap: 5px;
            background: #fee2e2; color: #991b1b; padding: 3px 10px;
            border-radius: 20px; font-size: 12px; font-weight: 600;
        }

        /* ── Upload progress toast ── */
        .upload-toast {
            position: fixed; bottom: 28px; right: 28px;
            background: #1e293b; color: #fff;
            padding: 14px 20px; border-radius: 12px;
            display: flex; align-items: center; gap: 12px;
            font-size: 13px; font-weight: 500;
            box-shadow: 0 8px 24px rgba(0,0,0,0.25);
            transform: translateY(80px); opacity: 0;
            transition: all 0.3s ease; z-index: 9999;
        }
        .upload-toast.show { transform: translateY(0); opacity: 1; }
        .upload-toast.success { border-left: 4px solid #10b981; }
        .upload-toast.error   { border-left: 4px solid #ef4444; }
        .upload-toast i { width: 18px; height: 18px; flex-shrink: 0; }

        @keyframes spin { to { transform: rotate(360deg); } }
        .spin { animation: spin 0.8s linear infinite; }

        @media (max-width: 768px) {
            .profile-wrap { padding: 16px; }
            .profile-hero { padding: 24px 20px 0; margin-bottom: 80px; }
            .hero-top { flex-direction: row; align-items: flex-end; }
            .hero-actions { padding-bottom: 20px; }
            .hero-info { padding-bottom: 0; padding-left: 20px; font-size: 13px; }
            .hero-info h1 { font-size: 1.3rem; }
            .hero-meta { gap: 10px; }
            .avatar-ring { left: 20px; bottom: -50px; width: 100px; height: 100px; }
        }
    </style>
</head>
<body>
<div class="admin-layout">
    <?php include 'admin_sidebar.php'; ?>

    <main class="main-content" id="mainContent">
    <div class="profile-wrap">

        <!-- Alerts -->
        <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <i data-lucide="check-circle-2"></i>
            <span><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
        </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <i data-lucide="alert-circle"></i>
            <span><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
        </div>
        <?php endif; ?>

        <!-- ══ Hero Banner ══ -->
        <div class="profile-hero">
            <div class="hero-top">
                <!-- Avatar -->
                <div class="avatar-ring" id="avatarRing">
                    <?php if (!empty($profile_picture_url)): ?>
                        <!-- FIX: Use $profile_picture_url directly from DB, add cache-bust timestamp -->
                        <img src="<?php echo htmlspecialchars($profile_picture_url); ?>?t=<?php echo time(); ?>"
                             alt="Profile" id="profilePicImg"
                             onerror="this.style.display='none'; document.getElementById('avatarInitials').style.display='flex';">
                        <div class="avatar-initials" id="avatarInitials" style="display:none;">
                            <?php
                            $parts = explode(' ', trim($admin['name']));
                            $ini = strtoupper(substr($parts[0],0,1));
                            if (isset($parts[1])) $ini .= strtoupper(substr($parts[1],0,1));
                            echo $ini ?: 'AD';
                            ?>
                        </div>
                    <?php else: ?>
                        <div class="avatar-initials" id="profilePicImg">
                            <?php
                            $parts = explode(' ', trim($admin['name']));
                            $ini = strtoupper(substr($parts[0],0,1));
                            if (isset($parts[1])) $ini .= strtoupper(substr($parts[1],0,1));
                            echo $ini ?: 'AD';
                            ?>
                        </div>
                    <?php endif; ?>
                    <div class="avatar-overlay" id="avatarOverlay">
                        <i data-lucide="camera" id="cameraIcon"></i>
                        <span id="uploadLabel">Change Photo</span>
                    </div>
                </div>

                <!-- Name + meta -->
                <div class="hero-info">
                    <h1><?php echo htmlspecialchars($admin['name']); ?></h1>
                    <div class="hero-role">
                        <i data-lucide="shield-check"></i>
                        <?php echo $admin['is_super_admin'] ? 'Super Administrator' : 'Administrator'; ?>
                    </div>
                    <div class="hero-meta">
                        <div class="hero-meta-item">
                            <i data-lucide="mail"></i>
                            <?php echo htmlspecialchars($admin['email']); ?>
                        </div>
                        <?php if ($admin['phone']): ?>
                        <div class="hero-meta-item">
                            <i data-lucide="phone"></i>
                            <?php echo htmlspecialchars($admin['phone']); ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($admin['last_login']): ?>
                        <div class="hero-meta-item">
                            <i data-lucide="clock"></i>
                            Last login <?php echo date('M d, Y · g:i A', strtotime($admin['last_login'])); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Edit button -->
                <div class="hero-actions">
                    <button class="btn-hero-edit" id="editProfileBtn">
                        <i data-lucide="pencil" id="editBtnIcon"></i>
                        <span id="editBtnLabel">Edit Profile</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ══ Two-col grid ══ -->
        <div class="profile-grid">

            <!-- ── Left column ── -->
            <div>
                <!-- Profile Info Card -->
                <div class="pcard">
                    <div class="pcard-header">
                        <div class="pcard-header-icon icon-blue"><i data-lucide="user-round"></i></div>
                        <span class="pcard-title">Profile Information</span>
                    </div>
                    <div class="pcard-body">
                        <form method="POST" id="profileForm">
                            <input type="hidden" name="action" value="update_profile">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                            <div class="form-row">
                                <div class="form-group">
                                    <label>Full Name <span class="req">*</span></label>
                                    <input type="text" name="name" id="f_name" class="form-control"
                                           value="<?php echo htmlspecialchars($admin['name']); ?>" disabled required>
                                </div>
                                <div class="form-group">
                                    <label>Email Address <span class="req">*</span></label>
                                    <input type="email" name="email" id="f_email" class="form-control"
                                           value="<?php echo htmlspecialchars($admin['email']); ?>" disabled required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="tel" name="phone" id="f_phone" class="form-control"
                                       value="<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>" disabled
                                       placeholder="+63 9XX XXX XXXX">
                            </div>

                            <div class="form-group">
                                <label>Bio</label>
                                <textarea name="bio" id="f_bio" class="form-control" disabled
                                          placeholder="Tell a bit about yourself..."><?php echo htmlspecialchars($admin['bio'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label>Theme</label>
                                    <select name="theme" id="f_theme" class="form-control" disabled>
                                        <option value="light" <?php echo ($admin['theme'] ?? '') === 'light' ? 'selected' : ''; ?>>☀️ Light</option>
                                        <option value="dark"  <?php echo ($admin['theme'] ?? '') === 'dark'  ? 'selected' : ''; ?>>🌙 Dark</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Language</label>
                                    <select name="language" id="f_language" class="form-control" disabled>
                                        <option value="en" <?php echo ($admin['language'] ?? 'en') === 'en' ? 'selected' : ''; ?>>🇺🇸 English</option>
                                        <option value="es" <?php echo ($admin['language'] ?? '') === 'es' ? 'selected' : ''; ?>>🇪🇸 Spanish</option>
                                        <option value="fr" <?php echo ($admin['language'] ?? '') === 'fr' ? 'selected' : ''; ?>>🇫🇷 French</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Timezone</label>
                                <select name="timezone" id="f_timezone" class="form-control" disabled>
                                    <option value="Asia/Manila"      <?php echo ($admin['timezone'] ?? '') === 'Asia/Manila'      ? 'selected' : ''; ?>>Asia/Manila (UTC+8)</option>
                                    <option value="America/New_York" <?php echo ($admin['timezone'] ?? '') === 'America/New_York' ? 'selected' : ''; ?>>America/New York (UTC-5)</option>
                                    <option value="Europe/London"    <?php echo ($admin['timezone'] ?? '') === 'Europe/London'    ? 'selected' : ''; ?>>Europe/London (UTC+0)</option>
                                    <option value="Asia/Tokyo"       <?php echo ($admin['timezone'] ?? '') === 'Asia/Tokyo'       ? 'selected' : ''; ?>>Asia/Tokyo (UTC+9)</option>
                                </select>
                            </div>

                            <div class="btn-row" id="formActions" style="display:none;">
                                <button type="submit" class="btn btn-primary">
                                    <i data-lucide="save"></i> Save Changes
                                </button>
                                <button type="button" class="btn btn-ghost" id="cancelEditBtn">
                                    <i data-lucide="x"></i> Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Change Password Card -->
                <div class="pcard">
                    <div class="pcard-header">
                        <div class="pcard-header-icon icon-amber"><i data-lucide="lock-keyhole"></i></div>
                        <span class="pcard-title">Change Password</span>
                    </div>
                    <div class="pcard-body">
                        <form method="POST" id="passwordForm">
                            <input type="hidden" name="action" value="change_password">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                            <div class="form-group">
                                <label>Current Password <span class="req">*</span></label>
                                <div class="pw-eye">
                                    <input type="password" name="current_password" id="current_password"
                                           class="form-control" autocomplete="current-password" required
                                           placeholder="Enter current password">
                                    <button type="button" class="pw-toggle" data-target="current_password">
                                        <i data-lucide="eye" id="eye_current_password"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>New Password <span class="req">*</span></label>
                                <div class="pw-eye">
                                    <input type="password" name="new_password" id="new_password"
                                           class="form-control" autocomplete="new-password" required
                                           placeholder="Minimum 8 characters">
                                    <button type="button" class="pw-toggle" data-target="new_password">
                                        <i data-lucide="eye" id="eye_new_password"></i>
                                    </button>
                                </div>
                                <div id="pwStrength" style="display:none;">
                                    <div class="pw-strength-bar"><div class="pw-strength-fill" id="pwFill"></div></div>
                                    <div class="pw-strength-label" id="pwLabel"></div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Confirm New Password <span class="req">*</span></label>
                                <div class="pw-eye">
                                    <input type="password" name="confirm_password" id="confirm_password"
                                           class="form-control" autocomplete="new-password" required
                                           placeholder="Repeat new password">
                                    <button type="button" class="pw-toggle" data-target="confirm_password">
                                        <i data-lucide="eye" id="eye_confirm_password"></i>
                                    </button>
                                </div>
                                <div class="form-hint" id="pwMatchHint"></div>
                            </div>

                            <div class="btn-row">
                                <button type="submit" class="btn btn-primary">
                                    <i data-lucide="key-round"></i> Update Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ── Right column ── -->
            <div>
                <!-- Account Info Card -->
                <div class="pcard">
                    <div class="pcard-header">
                        <div class="pcard-header-icon icon-purple"><i data-lucide="badge-info"></i></div>
                        <span class="pcard-title">Account Information</span>
                    </div>
                    <div class="pcard-body">
                        <div class="info-tile">
                            <div class="tile-icon icon-blue"><i data-lucide="shield-check"></i></div>
                            <div>
                                <div class="tile-label">Account Type</div>
                                <div class="tile-value"><?php echo $admin['is_super_admin'] ? 'Super Administrator' : 'Administrator'; ?></div>
                            </div>
                        </div>
                        <div class="info-tile">
                            <div class="tile-icon icon-green"><i data-lucide="circle-check-big"></i></div>
                            <div>
                                <div class="tile-label">Account Status</div>
                                <div class="tile-value">
                                    <?php if ($admin['is_active']): ?>
                                        <span class="badge-active">Active</span>
                                    <?php else: ?>
                                        <span class="badge-inactive">Inactive</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php if ($admin['last_login']): ?>
                        <div class="info-tile">
                            <div class="tile-icon icon-amber"><i data-lucide="log-in"></i></div>
                            <div>
                                <div class="tile-label">Last Login</div>
                                <div class="tile-value"><?php echo date('M d, Y · g:i A', strtotime($admin['last_login'])); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="info-tile">
                            <div class="tile-icon icon-purple"><i data-lucide="calendar-plus"></i></div>
                            <div>
                                <div class="tile-label">Account Created</div>
                                <div class="tile-value"><?php echo date('M d, Y · g:i A', strtotime($admin['created_at'])); ?></div>
                            </div>
                        </div>
                        <?php if (!empty($admin['bio'])): ?>
                        <div class="info-tile" style="align-items:flex-start;">
                            <div class="tile-icon icon-blue" style="margin-top:2px;"><i data-lucide="quote"></i></div>
                            <div>
                                <div class="tile-label">Bio</div>
                                <div class="tile-value" style="font-weight:400;color:#475569;font-size:13px;line-height:1.5;">
                                    <?php echo nl2br(htmlspecialchars($admin['bio'])); ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Stats Card -->
                <div class="pcard">
                    <div class="pcard-header">
                        <div class="pcard-header-icon icon-green"><i data-lucide="bar-chart-3"></i></div>
                        <span class="pcard-title">Quick Stats</span>
                    </div>
                    <div class="pcard-body">
                        <div class="info-tile">
                            <div class="tile-icon icon-blue"><i data-lucide="globe"></i></div>
                            <div>
                                <div class="tile-label">Timezone</div>
                                <div class="tile-value"><?php echo htmlspecialchars($admin['timezone'] ?? 'Asia/Manila'); ?></div>
                            </div>
                        </div>
                        <div class="info-tile">
                            <div class="tile-icon icon-amber"><i data-lucide="sun-moon"></i></div>
                            <div>
                                <div class="tile-label">Theme</div>
                                <div class="tile-value"><?php echo ucfirst($admin['theme'] ?? 'light'); ?> Mode</div>
                            </div>
                        </div>
                        <div class="info-tile">
                            <div class="tile-icon icon-purple"><i data-lucide="languages"></i></div>
                            <div>
                                <div class="tile-label">Language</div>
                                <div class="tile-value"><?php
                                    $langs = ['en'=>'English','es'=>'Spanish','fr'=>'French'];
                                    echo $langs[$admin['language'] ?? 'en'] ?? 'English';
                                ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </main>
</div>

<!-- Hidden upload form -->
<form id="profilePictureForm" method="POST" action="upload_profile_picture.php"
      enctype="multipart/form-data" style="display:none;">
    <input type="file" id="profilePictureInput" name="profile_picture"
           accept="image/jpeg,image/png,image/gif,image/webp">
    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
</form>

<!-- Upload toast -->
<div class="upload-toast" id="uploadToast">
    <i data-lucide="loader-2" id="toastIcon"></i>
    <span id="toastMsg">Uploading...</span>
</div>

<script>
lucide.createIcons();

// ── Edit mode ──────────────────────────────────────────────────────────────
const editFields = ['f_name','f_email','f_phone','f_bio','f_theme','f_language','f_timezone'];
let editMode = false;

document.getElementById('editProfileBtn').addEventListener('click', toggleEdit);
document.getElementById('cancelEditBtn').addEventListener('click', () => { editMode = true; toggleEdit(); });

function toggleEdit() {
    editMode = !editMode;
    editFields.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.disabled = !editMode;
    });
    document.getElementById('formActions').style.display = editMode ? 'flex' : 'none';
    document.getElementById('editBtnIcon').setAttribute('data-lucide', editMode ? 'x' : 'pencil');
    document.getElementById('editBtnLabel').textContent = editMode ? 'Cancel Edit' : 'Edit Profile';
    document.getElementById('editProfileBtn').classList.toggle('active', editMode);
    if (!editMode) document.getElementById('profileForm').reset();
    lucide.createIcons();
}

// ── Avatar upload ──────────────────────────────────────────────────────────
const avatarRing  = document.getElementById('avatarRing');
const picInput    = document.getElementById('profilePictureInput');
const uploadToast = document.getElementById('uploadToast');

avatarRing.addEventListener('click', () => picInput.click());

picInput.addEventListener('change', function () {
    if (!this.files || !this.files[0]) return;
    const file = this.files[0];

    const allowed = ['image/jpeg','image/png','image/gif','image/webp'];
    if (!allowed.includes(file.type)) { showToast('error','Only JPG, PNG, GIF or WebP allowed'); this.value=''; return; }
    if (file.size > 5 * 1024 * 1024) { showToast('error','File too large — max 5 MB'); this.value=''; return; }

    // Show spinner on avatar
    avatarRing.classList.add('avatar-uploading');
    document.getElementById('cameraIcon').setAttribute('data-lucide','loader-2');
    document.getElementById('cameraIcon').classList.add('spin');
    document.getElementById('uploadLabel').textContent = 'Uploading...';
    lucide.createIcons();
    showToast('loading','Uploading photo...');

    const fd = new FormData(document.getElementById('profilePictureForm'));

    fetch('upload_profile_picture.php', { method:'POST', body: fd })
        .then(r => { if (!r.ok) throw new Error('Server error ' + r.status); return r.json(); })
        .then(data => {
            if (data.success) {
                // ── FIX: Use picture_url (clean relative path) with cache-bust timestamp
                const newSrc = data.picture_url + '?t=' + Date.now();

                // Replace avatar with the newly uploaded image
                const wrapper = document.getElementById('profilePicImg');
                let img;
                if (wrapper && wrapper.tagName === 'IMG') {
                    img = wrapper;
                } else {
                    img = document.createElement('img');
                    img.id  = 'profilePicImg';
                    img.alt = 'Profile';
                    if (wrapper) wrapper.replaceWith(img);
                    else avatarRing.insertBefore(img, avatarRing.firstChild);
                }
                img.src = newSrc;

                // Hide initials fallback if visible
                const initials = document.getElementById('avatarInitials');
                if (initials) initials.style.display = 'none';

                // Also update sidebar avatar if present
                const sidebarImg = document.querySelector('.profile-avatar img');
                if (sidebarImg) sidebarImg.src = newSrc;

                showToast('success', data.message || 'Photo updated successfully!');
                setTimeout(() => location.reload(), 1500);
            } else {
                throw new Error(data.message || 'Upload failed');
            }
        })
        .catch(err => {
            showToast('error', err.message || 'Upload failed. Please try again.');
        })
        .finally(() => {
            avatarRing.classList.remove('avatar-uploading');
            document.getElementById('cameraIcon').setAttribute('data-lucide','camera');
            document.getElementById('cameraIcon').classList.remove('spin');
            document.getElementById('uploadLabel').textContent = 'Change Photo';
            lucide.createIcons();
            this.value = '';
        });
});

function showToast(type, msg) {
    uploadToast.className = 'upload-toast show ' + (type === 'loading' ? '' : type);
    document.getElementById('toastMsg').textContent = msg;
    const icon = document.getElementById('toastIcon');
    const icons = { loading:'loader-2', success:'check-circle-2', error:'alert-circle' };
    icon.setAttribute('data-lucide', icons[type] || 'info');
    icon.className = type === 'loading' ? 'spin' : '';
    lucide.createIcons();
    if (type !== 'loading') setTimeout(() => uploadToast.classList.remove('show'), 3500);
}

// ── Password eye toggles ───────────────────────────────────────────────────
document.querySelectorAll('.pw-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
        const target = document.getElementById(btn.dataset.target);
        const icon   = document.getElementById('eye_' + btn.dataset.target);
        if (target.type === 'password') {
            target.type = 'text';
            icon.setAttribute('data-lucide','eye-off');
        } else {
            target.type = 'password';
            icon.setAttribute('data-lucide','eye');
        }
        lucide.createIcons();
    });
});

// ── Password strength ──────────────────────────────────────────────────────
document.getElementById('new_password').addEventListener('input', function () {
    const v = this.value;
    const box = document.getElementById('pwStrength');
    if (!v) { box.style.display='none'; return; }
    box.style.display = 'block';
    let s = 0;
    if (v.length >= 8)           s++;
    if (/[a-z]/.test(v))         s++;
    if (/[A-Z]/.test(v))         s++;
    if (/[0-9]/.test(v))         s++;
    if (/[^a-zA-Z0-9]/.test(v))  s++;
    const cls   = s <= 2 ? 'pw-weak' : s <= 3 ? 'pw-medium' : 'pw-strong';
    const label = s <= 2 ? 'Weak password' : s <= 3 ? 'Medium strength' : 'Strong password';
    box.className = cls;
    document.getElementById('pwLabel').textContent = label;
});

// ── Confirm password match hint ────────────────────────────────────────────
document.getElementById('confirm_password').addEventListener('input', function () {
    const hint  = document.getElementById('pwMatchHint');
    const match = this.value === document.getElementById('new_password').value;
    hint.textContent = this.value ? (match ? '✓ Passwords match' : '✗ Passwords do not match') : '';
    hint.style.color = match ? '#10b981' : '#ef4444';
});

// ── Password form submit validation ───────────────────────────────────────
document.getElementById('passwordForm').addEventListener('submit', function(e) {
    if (document.getElementById('new_password').value !== document.getElementById('confirm_password').value) {
        e.preventDefault();
        showToast('error','Passwords do not match!');
    }
});
</script>
</body>
</html>