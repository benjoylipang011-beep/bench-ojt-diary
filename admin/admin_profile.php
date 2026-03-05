<?php
/**
 * Admin Profile Page
 * Location: bench_ojt_journey/admin/admin_profile.php
 * 
 * PATCH: Line 16-17 - Added is_active to SELECT query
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

// Rest of your admin_profile.php code stays the same...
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

// Determine profile picture URL
$profile_picture_url = '';
if (!empty($admin['profile_picture'])) {
    $profile_picture_url = '/BENCH_OJT_JOURNEY' . $admin['profile_picture'];
} else {
    $profile_picture_url = '/BENCH_OJT_JOURNEY/assets/images/default-avatar.png';
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo htmlspecialchars($admin['theme']); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo APP_NAME; ?></title>
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <!-- Main CSS -->
    <link rel="stylesheet" href="assets/css/admin-main.css">
    
    <style>
        /* Profile Page Specific Styles */
        .profile-page-container {
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .profile-header {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
        }

        .profile-header-content {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .profile-picture-wrapper {
            position: relative;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            border: 4px solid var(--primary);
            box-shadow: var(--shadow-md);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-picture-wrapper.editable:hover {
            transform: scale(1.05);
            border-color: var(--primary-dark);
        }

        .profile-picture {
            width: 100%;
            height: 100%;
            object-fit: cover;
            background: var(--bg-hover);
        }

        .avatar-fallback {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: 700;
            color: var(--text-white);
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        }

        .camera-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 0.5rem;
            text-align: center;
            opacity: 0;
            transition: opacity 0.3s ease;
            cursor: pointer;
        }

        .camera-overlay.enabled {
            opacity: 0;
        }

        .profile-picture-wrapper.editable:hover .camera-overlay.enabled {
            opacity: 1;
        }

        .camera-overlay i {
            width: 20px;
            height: 20px;
        }

        .profile-header-info {
            flex: 1;
        }

        .profile-header-info h1 {
            margin: 0 0 0.5rem 0;
            font-size: 2rem;
            color: var(--text-primary);
        }

        .profile-header-info .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: var(--primary);
            color: var(--text-white);
            border-radius: var(--radius-full);
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .stat-item i {
            width: 20px;
            height: 20px;
            color: var(--primary);
        }

        .stat-item-content strong {
            display: block;
            font-size: 0.75rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.25rem;
        }

        .stat-item-content span {
            display: block;
            font-size: 0.875rem;
            color: var(--text-primary);
        }

        .profile-content {
            display: grid;
            grid-template-columns: 1fr;
            gap: 2rem;
        }

        @media (min-width: 768px) {
            .profile-content {
                grid-template-columns: 2fr 1fr;
            }
        }

        .card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-light);
        }

        .card-header h2 {
            margin: 0;
            font-size: 1.25rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-header i {
            width: 24px;
            height: 24px;
            color: var(--primary);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.875rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            background: var(--bg-input);
            color: var(--text-primary);
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-alpha);
        }

        .form-group input:disabled,
        .form-group select:disabled,
        .form-group textarea:disabled {
            background: var(--bg-hover);
            cursor: not-allowed;
            opacity: 0.6;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--radius-md);
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn i {
            width: 18px;
            height: 18px;
        }

        .btn-primary {
            background: var(--primary);
            color: var(--text-white);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-secondary {
            background: var(--bg-hover);
            color: var(--text-primary);
            border: 1px solid var(--border);
        }

        .btn-secondary:hover {
            background: var(--border-light);
        }

        .btn-outline {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: var(--text-white);
        }

        .btn-outline.active {
            background: var(--primary);
            color: var(--text-white);
        }

        .btn-danger {
            background: var(--danger);
            color: var(--text-white);
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .info-grid {
            display: grid;
            gap: 1.5rem;
        }

        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem;
            background: var(--bg-body);
            border-radius: var(--radius-md);
            border: 1px solid var(--border-light);
        }

        .info-item i {
            width: 20px;
            height: 20px;
            color: var(--primary);
            flex-shrink: 0;
            margin-top: 0.25rem;
        }

        .info-item-content {
            flex: 1;
        }

        .info-item-content strong {
            display: block;
            font-size: 0.75rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.25rem;
        }

        .info-item-content span {
            display: block;
            font-size: 0.875rem;
            color: var(--text-primary);
        }

        .alert {
            padding: 1rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert i {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .password-strength {
            margin-top: 0.5rem;
            padding: 0.5rem;
            border-radius: var(--radius-sm);
            font-size: 0.75rem;
            font-weight: 600;
            text-align: center;
        }

        .password-strength.weak {
            background: #f8d7da;
            color: #721c24;
        }

        .password-strength.medium {
            background: #fff3cd;
            color: #856404;
        }

        .password-strength.strong {
            background: #d4edda;
            color: #155724;
        }

        @media (max-width: 768px) {
            .profile-header-content {
                flex-direction: column;
                text-align: center;
            }

            .profile-stats {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }

        /* Loading spinner for camera overlay */
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'admin_sidebar.php'; ?>

        <main class="main-content" id="mainContent">
            <div class="profile-page-container">
                <!-- Alerts -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <i data-lucide="check-circle"></i>
                        <span><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-error">
                        <i data-lucide="alert-circle"></i>
                        <span><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
                    </div>
                <?php endif; ?>

                <!-- Profile Header -->
                <div class="profile-header">
                    <div class="profile-header-content">
                        <div class="profile-picture-wrapper" id="profilePictureWrapper">
                            <?php if (!empty($admin['profile_picture'])): ?>
                                <img src="<?php echo htmlspecialchars($profile_picture_url); ?>" 
                                     alt="Profile Picture" 
                                     class="profile-picture"
                                     id="profilePicture">
                            <?php else: ?>
                                <div class="avatar-fallback" id="profilePicture">
                                    <?php 
                                    $initials = '';
                                    if (!empty($admin['name'])) {
                                        $parts = explode(' ', $admin['name']);
                                        $initials = strtoupper(substr($parts[0], 0, 1));
                                        if (isset($parts[1])) {
                                            $initials .= strtoupper(substr($parts[1], 0, 1));
                                        }
                                    } else {
                                        $initials = 'AD';
                                    }
                                    echo $initials;
                                    ?>
                                </div>
                            <?php endif; ?>
                            <div class="camera-overlay" id="cameraOverlay">
                                <i data-lucide="camera"></i>
                            </div>
                        </div>

                        <div class="profile-header-info">
                            <h1><?php echo htmlspecialchars($admin['name']); ?></h1>
                            <div class="role-badge">
                                <i data-lucide="shield-check"></i>
                                <span><?php echo $admin['is_super_admin'] ? 'Super Administrator' : 'Administrator'; ?></span>
                            </div>

                            <div class="profile-stats">
                                <div class="stat-item">
                                    <i data-lucide="mail"></i>
                                    <div class="stat-item-content">
                                        <strong>Email</strong>
                                        <span><?php echo htmlspecialchars($admin['email']); ?></span>
                                    </div>
                                </div>
                                <?php if ($admin['phone']): ?>
                                <div class="stat-item">
                                    <i data-lucide="phone"></i>
                                    <div class="stat-item-content">
                                        <strong>Phone</strong>
                                        <span><?php echo htmlspecialchars($admin['phone']); ?></span>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <?php if ($admin['last_login']): ?>
                                <div class="stat-item">
                                    <i data-lucide="clock"></i>
                                    <div class="stat-item-content">
                                        <strong>Last Login</strong>
                                        <span><?php echo date('M d, Y - g:i A', strtotime($admin['last_login'])); ?></span>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Profile Content -->
                <div class="profile-content">
                    <!-- Left Column - Edit Profile -->
                    <div>
                        <div class="card">
                            <div class="card-header">
                                <h2>
                                    <i data-lucide="user"></i>
                                    Profile Information
                                </h2>
                                <button class="btn btn-outline" id="editProfileBtn">
                                    <i data-lucide="edit-2"></i>
                                    <span>Edit Profile</span>
                                </button>
                            </div>

                            <form method="POST" id="profileForm">
                                <input type="hidden" name="action" value="update_profile">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                                <div class="form-group">
                                    <label for="name">Full Name *</label>
                                    <input type="text" id="name" name="name" 
                                           autocomplete="name"
                                           value="<?php echo htmlspecialchars($admin['name']); ?>" 
                                           required disabled>
                                </div>

                                <div class="form-group">
                                    <label for="email">Email Address *</label>
                                    <input type="email" id="email" name="email" 
                                           autocomplete="email"
                                           value="<?php echo htmlspecialchars($admin['email']); ?>" 
                                           required disabled>
                                </div>

                                <div class="form-group">
                                    <label for="phone">Phone Number</label>
                                    <input type="tel" id="phone" name="phone" 
                                           autocomplete="tel"
                                           value="<?php echo htmlspecialchars($admin['phone']); ?>" 
                                           disabled>
                                </div>

                                <div class="form-group">
                                    <label for="bio">Bio</label>
                                    <textarea id="bio" name="bio" disabled><?php echo htmlspecialchars($admin['bio']); ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label for="theme">Theme Preference</label>
                                    <select id="theme" name="theme" disabled>
                                        <option value="light" <?php echo $admin['theme'] === 'light' ? 'selected' : ''; ?>>Light</option>
                                        <option value="dark" <?php echo $admin['theme'] === 'dark' ? 'selected' : ''; ?>>Dark</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="language">Language</label>
                                    <select id="language" name="language" disabled>
                                        <option value="en" <?php echo $admin['language'] === 'en' ? 'selected' : ''; ?>>English</option>
                                        <option value="es" <?php echo $admin['language'] === 'es' ? 'selected' : ''; ?>>Spanish</option>
                                        <option value="fr" <?php echo $admin['language'] === 'fr' ? 'selected' : ''; ?>>French</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="timezone">Timezone</label>
                                    <select id="timezone" name="timezone" disabled>
                                        <option value="Asia/Manila" <?php echo $admin['timezone'] === 'Asia/Manila' ? 'selected' : ''; ?>>Asia/Manila (UTC+8)</option>
                                        <option value="America/New_York" <?php echo $admin['timezone'] === 'America/New_York' ? 'selected' : ''; ?>>America/New York (UTC-5)</option>
                                        <option value="Europe/London" <?php echo $admin['timezone'] === 'Europe/London' ? 'selected' : ''; ?>>Europe/London (UTC+0)</option>
                                        <option value="Asia/Tokyo" <?php echo $admin['timezone'] === 'Asia/Tokyo' ? 'selected' : ''; ?>>Asia/Tokyo (UTC+9)</option>
                                    </select>
                                </div>

                                <div class="form-actions" id="formActions" style="display: none;">
                                    <button type="submit" class="btn btn-primary">
                                        <i data-lucide="save"></i>
                                        <span>Save Changes</span>
                                    </button>
                                    <button type="button" class="btn btn-secondary" id="cancelEditBtn">
                                        <i data-lucide="x"></i>
                                        <span>Cancel</span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Change Password Card -->
                        <div class="card" style="margin-top: 2rem;">
                            <div class="card-header">
                                <h2>
                                    <i data-lucide="lock"></i>
                                    Change Password
                                </h2>
                            </div>

                            <form method="POST" id="passwordForm">
                                <input type="hidden" name="action" value="change_password">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                                <div class="form-group">
                                    <label for="current_password">Current Password *</label>
                                    <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                                </div>

                                <div class="form-group">
                                    <label for="new_password">New Password *</label>
                                    <input type="password" id="new_password" name="new_password" autocomplete="new-password" required>
                                    <div id="passwordStrength" class="password-strength" style="display: none;"></div>
                                </div>

                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password *</label>
                                    <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i data-lucide="key"></i>
                                        <span>Update Password</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Right Column - Account Info -->
                    <div>
                        <div class="card">
                            <div class="card-header">
                                <h2>
                                    <i data-lucide="info"></i>
                                    Account Information
                                </h2>
                            </div>

                            <div class="info-grid">
                                <div class="info-item">
                                    <i data-lucide="shield-check"></i>
                                    <div class="info-item-content">
                                        <strong>Account Type</strong>
                                        <span><?php echo $admin['is_super_admin'] ? 'Super Administrator' : 'Administrator'; ?></span>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <i data-lucide="check-circle"></i>
                                    <div class="info-item-content">
                                        <strong>Account Status</strong>
                                        <span><?php echo $admin['is_active'] ? 'Active' : 'Inactive'; ?></span>
                                    </div>
                                </div>

                                <?php if ($admin['last_login']): ?>
                                <div class="info-item">
                                    <i data-lucide="log-in"></i>
                                    <div class="info-item-content">
                                        <strong>Last Login</strong>
                                        <span><?php echo date('M d, Y - g:i A', strtotime($admin['last_login'])); ?></span>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <div class="info-item">
                                    <i data-lucide="calendar-plus"></i>
                                    <div class="info-item-content">
                                        <strong>Account Created</strong>
                                        <span><?php echo date('M d, Y - g:i A', strtotime($admin['created_at'])); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Hidden file input for profile picture -->
    <form id="profilePictureForm" method="POST" action="upload_profile_picture.php" enctype="multipart/form-data" style="display: none;">
        <input type="file" id="profilePictureInput" name="profile_picture" accept="image/jpeg,image/png,image/gif,image/webp">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
    </form>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        // Edit mode state
        let isEditMode = false;

        // Get elements
        const editBtn = document.getElementById('editProfileBtn');
        const cancelBtn = document.getElementById('cancelEditBtn');
        const formActions = document.getElementById('formActions');
        const profileForm = document.getElementById('profileForm');
        const cameraOverlay = document.getElementById('cameraOverlay');
        const profilePictureWrapper = document.getElementById('profilePictureWrapper');
        const profilePictureInput = document.getElementById('profilePictureInput');

        // Form fields
        const formFields = ['name', 'email', 'phone', 'bio', 'theme', 'language', 'timezone'];

        // Toggle edit mode
        editBtn.addEventListener('click', function() {
            isEditMode = !isEditMode;
            
            if (isEditMode) {
                // Enable editing
                formFields.forEach(field => {
                    const element = document.getElementById(field);
                    if (element) element.disabled = false;
                });
                
                formActions.style.display = 'flex';
                editBtn.innerHTML = '<i data-lucide="x"></i><span>Cancel Edit</span>';
                editBtn.classList.add('active');
                
                // Enable camera overlay
                cameraOverlay.classList.add('enabled');
                profilePictureWrapper.classList.add('editable');
            } else {
                // Disable editing
                formFields.forEach(field => {
                    const element = document.getElementById(field);
                    if (element) element.disabled = true;
                });
                
                formActions.style.display = 'none';
                editBtn.innerHTML = '<i data-lucide="edit-2"></i><span>Edit Profile</span>';
                editBtn.classList.remove('active');
                
                // Disable camera overlay
                cameraOverlay.classList.remove('enabled');
                profilePictureWrapper.classList.remove('editable');
                
                // Reset form
                profileForm.reset();
            }
            
            lucide.createIcons();
        });

        // Cancel button
        cancelBtn.addEventListener('click', function() {
            editBtn.click(); // Toggle back to view mode
        });

        // Camera overlay click
        cameraOverlay.addEventListener('click', function(e) {
            e.stopPropagation();
            if (isEditMode) {
                profilePictureInput.click();
            }
        });

        // Profile picture wrapper click
        profilePictureWrapper.addEventListener('click', function(e) {
            if (isEditMode && e.target !== cameraOverlay) {
                profilePictureInput.click();
            }
        });

        // Password strength checker
        document.getElementById('new_password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            if (password.length === 0) {
                strengthDiv.style.display = 'none';
                return;
            }
            
            strengthDiv.style.display = 'block';
            
            let strength = 0;
            let message = '';
            
            if (password.length >= 8) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^a-zA-Z0-9]/.test(password)) strength++;
            
            if (strength <= 2) {
                strengthDiv.className = 'password-strength weak';
                message = 'Weak password';
            } else if (strength <= 3) {
                strengthDiv.className = 'password-strength medium';
                message = 'Medium password';
            } else {
                strengthDiv.className = 'password-strength strong';
                message = 'Strong password';
            }
            
            strengthDiv.textContent = message;
        });

        // Profile picture upload
        profilePictureInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                // Validate file type
                const file = this.files[0];
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                
                if (!allowedTypes.includes(file.type)) {
                    alert('Please select a valid image file (JPG, PNG, GIF, or WebP)');
                    this.value = '';
                    return;
                }
                
                // Validate file size (5MB max)
                if (file.size > 5 * 1024 * 1024) {
                    alert('File is too large. Maximum size is 5MB');
                    this.value = '';
                    return;
                }
                
                const formData = new FormData(document.getElementById('profilePictureForm'));
                
                // Show loading indicator
                const originalHTML = cameraOverlay.innerHTML;
                cameraOverlay.innerHTML = '<i data-lucide="loader-2" style="width: 20px; height: 20px; animation: spin 1s linear infinite;"></i>';
                cameraOverlay.style.pointerEvents = 'none';
                lucide.createIcons();
                
                fetch('upload_profile_picture.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Upload response:', data);
                    if (data.success) {
                        // Update profile picture
                        const profilePic = document.getElementById('profilePicture');
                        if (data.full_url) {
                            // Create new image element
                            const newImg = document.createElement('img');
                            newImg.src = data.full_url + '?t=' + new Date().getTime(); // Cache bust
                            newImg.alt = 'Profile Picture';
                            newImg.className = 'profile-picture';
                            newImg.id = 'profilePicture';
                            
                            // Replace old element
                            profilePic.parentNode.insertBefore(newImg, profilePic);
                            profilePic.remove();
                        }
                        
                        // Restore camera overlay
                        cameraOverlay.innerHTML = originalHTML;
                        cameraOverlay.style.pointerEvents = '';
                        lucide.createIcons();
                        
                        // Show success message
                        alert(data.message || 'Profile picture uploaded successfully!');
                        
                        // Optionally reload page to update sidebar
                        setTimeout(() => location.reload(), 500);
                    } else {
                        throw new Error(data.message || 'Upload failed');
                    }
                })
                .catch(error => {
                    console.error('Upload error:', error);
                    alert(error.message || 'An error occurred while uploading the profile picture');
                    cameraOverlay.innerHTML = originalHTML;
                    cameraOverlay.style.pointerEvents = '';
                    lucide.createIcons();
                });
                
                // Reset file input
                this.value = '';
            }
        });

        // Password confirmation validation
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('New passwords do not match!');
            }
        });

        // Prevent form submission when not in edit mode
        profileForm.addEventListener('submit', function(e) {
            if (!isEditMode) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>