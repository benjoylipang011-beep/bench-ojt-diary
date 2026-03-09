<?php
require_once __DIR__ . '/session.php';

$isProfileComplete = false;
if (isset($_SESSION['user_id'])) {
    try {
        require_once __DIR__ . '/../config/config.php';
        $stmt = $pdo->prepare("SELECT phone, department, student_id, company, position, supervisor, start_date, end_date FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $profileData = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($profileData) {
            $requiredFields = ['phone', 'department', 'student_id', 'company', 'position', 'supervisor', 'start_date', 'end_date'];
            $isProfileComplete = true;
            foreach ($requiredFields as $field) {
                if (empty($profileData[$field])) {
                    $isProfileComplete = false;
                    break;
                }
            }
        }
    } catch (Exception $e) {
        error_log("Sidebar profile check error: " . $e->getMessage());
    }
}

function getUserInitials($name, $email) {
    if (!empty($name)) return strtoupper(substr($name, 0, 1));
    if (!empty($email)) return strtoupper(substr($email, 0, 1));
    return 'U';
}

$current_page = basename($_SERVER['PHP_SELF']);
$current_dir  = dirname($_SERVER['PHP_SELF']);

$base_path    = '/BENCH_OJT_JOURNEY/';
$user_base    = $base_path . 'user/';
$is_in_user_dir = strpos($current_dir, '/user') !== false;

$unreadCount = getUnreadNotificationCount();

$nav_items = [
    'dashboard' => [
        'title'    => 'Dashboard',
        'icon'     => 'layout-dashboard',
        'url'      => $is_in_user_dir ? 'dashboard.php' : 'user/dashboard.php',
        'active'   => in_array($current_page, ['dashboard.php', 'index.php']),
        'disabled' => false,
    ],
    'ojt-entries' => [
        'title'    => 'OJT Entries',
        'icon'     => 'book-open',
        'url'      => $is_in_user_dir ? 'ojtentries.php' : 'user/ojtentries.php',
        'active'   => in_array($current_page, ['ojtentries.php', 'view-entries.php', 'add-entry.php', 'edit-entry.php']),
        'disabled' => !$isProfileComplete,
    ],
    'calendar' => [
        'title'    => 'Calendar',
        'icon'     => 'calendar',
        'url'      => $is_in_user_dir ? 'calendar.php' : 'user/calendar.php',
        'active'   => $current_page === 'calendar.php',
        'disabled' => !$isProfileComplete,
    ],
    'reports' => [
        'title'    => 'Reports',
        'icon'     => 'file-text',
        'url'      => $is_in_user_dir ? 'reports.php' : 'user/reports.php',
        'active'   => $current_page === 'reports.php',
        'disabled' => !$isProfileComplete,
    ],
    'attendance' => [
        'title'    => 'Attendance',
        'icon'     => 'check-circle',
        'url'      => $is_in_user_dir ? 'attendance.php' : 'user/attendance.php',
        'active'   => $current_page === 'attendance.php',
        'disabled' => !$isProfileComplete,
    ],
    'progress' => [
        'title'    => 'Progress',
        'icon'     => 'bar-chart-3',
        'url'      => $is_in_user_dir ? 'progress.php' : 'user/progress.php',
        'active'   => $current_page === 'progress.php',
        'disabled' => !$isProfileComplete,
    ],
    'profile' => [
        'title'    => 'Profile',
        'icon'     => 'user',
        'url'      => $is_in_user_dir ? 'profile.php' : 'user/profile.php',
        'active'   => $current_page === 'profile.php',
        'disabled' => false,
    ],
    'notifications' => [
        'title'    => 'Notifications',
        'icon'     => 'bell',
        'url'      => $is_in_user_dir ? 'notifications.php' : 'user/notifications.php',
        'active'   => $current_page === 'notifications.php',
        'disabled' => !$isProfileComplete,
        'badge'    => $unreadCount,
    ],
    'settings' => [
        'title'    => 'Settings',
        'icon'     => 'settings',
        'url'      => $is_in_user_dir ? 'settings.php' : 'user/settings.php',
        'active'   => $current_page === 'settings.php',
        'disabled' => !$isProfileComplete,
    ],
];

$active_section = 'dashboard';
foreach ($nav_items as $section => $item) {
    if ($item['active']) { $active_section = $section; break; }
}

$user_name     = isset($_SESSION['name'])  ? $_SESSION['name']  : 'User';
$user_email    = isset($_SESSION['email']) ? $_SESSION['email'] : 'user@example.com';
$user_role     = isset($_SESSION['role'])  ? $_SESSION['role']  : 'student';
$user_photo    = isset($_SESSION['photo']) ? $_SESSION['photo'] : null;
$user_initials = getUserInitials($user_name, $user_email);
?>
<html lang="en">
<body>

<style>
/* ============================================================
   SIDEBAR — INTERNAL STYLES
   ============================================================ */

/* ---- CRITICAL: prevent page from being wider than viewport ---- */
html, body {
    max-width: 100%;
    overflow-x: hidden;
}
/* When sidebar is open on mobile, lock body scroll but don't widen it */
body.sidebar-open-lock {
    overflow: hidden;
    position: relative;
    width: 100%;
}

/* Layout */
.sidebar-container {
    width: 280px;
    height: 100vh;
    height: 100dvh; /* dynamic viewport height for mobile browsers */
    background: linear-gradient(180deg, #111827 0%, #1F2937 100%);
    color: #F9FAFB;
    display: flex;
    flex-direction: column;
    position: fixed;
    left: 0;
    top: 0;
    z-index: 1000;
    box-shadow: 4px 0 25px rgba(0,0,0,.15);
    border-right: 1px solid rgba(255,255,255,.05);
    transition: transform 0.3s cubic-bezier(0.4,0,0.2,1);
    overflow: hidden; /* prevent outer scroll; nav scrolls internally */
}

/* Desktop: always visible */
@media (min-width: 769px) {
    .sidebar-container {
        transform: translateX(0) !important;
    }
    .mobile-menu-button {
        display: none !important;
    }
    .sidebar-overlay {
        display: none !important;
    }
}

/* Mobile: hidden by default, shown when .mobile-open */
@media (max-width: 768px) {
    .sidebar-container {
        transform: translateX(-100%);
        z-index: 1001;
        width: min(280px, 85vw); /* never wider than 85% of screen */
        height: 100vh;
        height: 100dvh; /* handles mobile browser chrome */
    }
    .sidebar-container.mobile-open {
        transform: translateX(0);
    }
    .mobile-menu-button {
        display: flex !important;
    }
}

/* Header */
.sidebar-header {
    padding: 24px;
    border-bottom: 1px solid rgba(255,255,255,.05);
    background: rgba(17,24,39,.8);
    flex-shrink: 0; /* never compress header */
}

/* Logo */
.sidebar-logo {
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 24px;
}
.logo-container {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border: 3px solid rgba(255,255,255,.1);
    box-shadow: 0 4px 15px rgba(0,0,0,.2);
    background: #fff;
}
.logo-container img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 5px;
}

/* User Info */
.user-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.user-avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: white;
    font-size: 16px;
    flex-shrink: 0;
    overflow: hidden;
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
}
.user-avatar-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
    display: block;
}
.user-avatar-initials {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    color: white;
    font-weight: 600;
    font-size: 16px;
}
.user-details { flex: 1; min-width: 0; }
.user-details h4 {
    font-size: 14px;
    font-weight: 600;
    margin: 0 0 4px;
    color: white;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.user-details p {
    font-size: 12px;
    color: #9CA3AF;
    margin: 0 0 8px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.user-role {
    font-size: 11px;
    background: rgba(34,197,94,.15);
    color: #22c55e;
    padding: 3px 10px;
    border-radius: 20px;
    display: inline-block;
    font-weight: 500;
    border: 1px solid rgba(34,197,94,.2);
}

/* Navigation */
.sidebar-nav {
    flex: 1;
    padding: 20px 16px;
    overflow-y: auto;      /* only nav scrolls, never the footer */
    overflow-x: hidden;
    min-height: 0;         /* critical: allows flex child to shrink below content size */
    scrollbar-width: thin;
    scrollbar-color: rgba(255,255,255,.1) transparent;
}
.sidebar-nav::-webkit-scrollbar { width: 4px; }
.sidebar-nav::-webkit-scrollbar-track { background: transparent; }
.sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,.1); border-radius: 4px; }
.sidebar-nav ul {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

/* Nav Items */
.nav-item {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    background: transparent;
    border: none;
    border-radius: 12px;
    color: #9CA3AF;
    cursor: pointer;
    transition: background 0.2s ease, color 0.2s ease, transform 0.2s ease;
    text-align: left;
    font-family: inherit;
}
.nav-item:hover {
    background: rgba(255,255,255,.05);
    color: #E5E7EB;
    transform: translateX(4px);
}
.nav-item.active-section {
    background: linear-gradient(135deg, rgba(34,197,94,.15), rgba(16,185,129,.15));
    color: #22c55e;
    border-left: 3px solid #22c55e;
}
.nav-item.active-section .nav-icon { color: #22c55e; }

.nav-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    position: relative;
}
.nav-label {
    font-size: 14px;
    font-weight: 500;
    white-space: nowrap;
    flex: 1;
    overflow: hidden;
    text-overflow: ellipsis;
    display: flex;
    align-items: center;
}

/* Disabled nav items */
.nav-item.disabled {
    opacity: 0.5;
    cursor: not-allowed !important;
}
.nav-item.disabled:hover {
    background: transparent !important;
    transform: none !important;
}
.nav-item.disabled:hover::before {
    content: attr(title);
    position: absolute;
    left: 100%;
    top: 50%;
    transform: translateY(-50%);
    margin-left: 12px;
    background: #1f2937;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 12px;
    white-space: nowrap;
    z-index: 1000;
    animation: fadeInTooltip 0.2s ease forwards;
    pointer-events: none;
    box-shadow: 0 4px 6px rgba(0,0,0,.1);
}
@media (max-width: 768px) {
    .nav-item.disabled:hover::before { display: none; }
    .sidebar-header { padding: 16px; }
    .sidebar-logo { margin-bottom: 16px; }
    .logo-container { width: 48px; height: 48px; }
    .user-avatar { width: 38px; height: 38px; }
}

/* Notification badge */
.notification-badge {
    position: absolute;
    top: -6px;
    right: -6px;
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
    font-size: 10px;
    font-weight: 700;
    min-width: 18px;
    height: 18px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 5px;
    box-shadow: 0 2px 8px rgba(239,68,68,.4);
    border: 2px solid #111827;
    z-index: 10;
    animation: notificationPulse 2s ease-in-out infinite;
}
.nav-item.active-section .notification-badge { border-color: rgba(34,197,94,.3); }

/* Footer */
.sidebar-footer {
    padding: 20px 16px;
    border-top: 1px solid rgba(255,255,255,.05);
    background: rgba(17,24,39,.8);
    flex-shrink: 0; /* never compress footer — always visible */
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.logout-button {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    background: rgba(239,68,68,.1);
    border: 1px solid rgba(239,68,68,.2);
    border-radius: 12px;
    color: #EF4444;
    cursor: pointer;
    transition: background 0.2s ease, transform 0.2s ease;
    font-size: 14px;
    font-weight: 500;
    font-family: inherit;
}
.logout-button:hover {
    background: rgba(239,68,68,.15);
    transform: translateX(4px);
}
.version-info { text-align: center; }
.made-by {
    color: rgba(255,255,255,0.6); /* more visible against dark background */
    font-style: italic;
    letter-spacing: 0.3px;
    font-size: 11px;
    font-weight: 500;
    margin: 0;
    padding: 4px 0 0;
    display: block;
}

/* Mobile: compact footer so it always fits */
@media (max-width: 768px) {
    .sidebar-footer {
        padding: 14px 16px;
        gap: 8px;
    }
    .logout-button {
        padding: 10px 14px;
        font-size: 13px;
    }
    .made-by {
        font-size: 10px;
        color: rgba(255,255,255,0.5);
    }
}

/* Mobile menu button */
.mobile-menu-button {
    position: fixed;
    top: 20px;
    left: 20px;
    z-index: 1002;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    color: white;
    border: none;
    border-radius: 12px;
    width: 44px;
    height: 44px;
    display: none;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(34,197,94,.3);
    transition: transform 0.2s ease;
}
.mobile-menu-button:hover { transform: scale(1.05); }

/* Overlay */
.sidebar-overlay {
    position: fixed;
    top: 0; left: 0;
    width: 100vw;
    height: 100vh;
    height: 100dvh;
    background: rgba(0,0,0,.5);
    z-index: 1000;
    display: none;
    opacity: 0;
    transition: opacity 0.3s ease;
    touch-action: none; /* prevent scroll behind overlay on mobile */
}
.sidebar-overlay.show { display: block; opacity: 1; }

/* Main content offset */
.main-content {
    margin-left: 280px;
    padding: 24px;
    min-height: 100vh;
    background: linear-gradient(135deg, #F8FAFC, #F1F5F9);
    transition: margin-left 0.3s ease;
}
@media (max-width: 768px) {
    .main-content {
        margin-left: 0 !important;
        padding: 0;
        padding-top: 72px;
    }
}

/* Logout Modal */
.logout-modal {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    z-index: 9999;
    align-items: center;
    justify-content: center;
    animation: fadeIn 0.3s ease-out;
}
.logout-modal-overlay {
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,.7);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
}
.logout-modal-content {
    position: relative;
    background: linear-gradient(135deg, #ffffff, #f8fafc);
    border-radius: 20px;
    width: 90%;
    max-width: 420px;
    padding: 32px;
    box-shadow: 0 20px 60px rgba(0,0,0,.25);
    animation: modalSlideIn 0.4s cubic-bezier(0.175,0.885,0.32,1.275);
}
.logout-modal-icon {
    width: 80px; height: 80px;
    background: rgba(239,68,68,.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    border: 2px solid rgba(239,68,68,.2);
}
.logout-modal-icon i { width: 36px; height: 36px; color: #ef4444; }
.logout-modal-content h3 {
    text-align: center;
    color: #111827;
    font-size: 24px;
    font-weight: 700;
    margin: 0 0 12px;
}
.logout-modal-content p {
    text-align: center;
    color: #6b7280;
    font-size: 16px;
    line-height: 1.5;
    margin: 0 0 8px;
}
.logout-modal-warning {
    color: #ef4444 !important;
    font-size: 14px !important;
    font-weight: 500;
    background: rgba(239,68,68,.05);
    padding: 12px;
    border-radius: 10px;
    border: 1px solid rgba(239,68,68,.1);
    margin-top: 16px !important;
}
.logout-modal-actions {
    display: flex;
    gap: 12px;
    margin-top: 32px;
}
.logout-modal-cancel,
.logout-modal-confirm {
    flex: 1;
    padding: 16px 24px;
    border-radius: 12px;
    font-size: 16px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid transparent;
    font-family: inherit;
}
.logout-modal-cancel {
    background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
    color: #4b5563;
    border-color: #e5e7eb;
}
.logout-modal-cancel:hover {
    background: linear-gradient(135deg, #e5e7eb, #d1d5db);
    transform: translateY(-2px);
}
.logout-modal-confirm {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
    box-shadow: 0 4px 20px rgba(239,68,68,.25);
}
.logout-modal-confirm:hover {
    background: linear-gradient(135deg, #dc2626, #b91c1c);
    transform: translateY(-2px);
}
@media (max-width: 640px) {
    .logout-modal-actions { flex-direction: column; gap: 10px; }
    .logout-modal-content { padding: 24px; }
}

/* Feature locked tooltip */
.feature-locked-tooltip {
    position: fixed;
    background: #1f2937;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 12px;
    white-space: nowrap;
    z-index: 10000;
    box-shadow: 0 4px 6px rgba(0,0,0,.1);
    animation: fadeInTooltip 0.2s ease forwards;
    pointer-events: none;
}

/* Spinning */
.spinning { animation: spin 1s linear infinite; }

/* Keyframes */
@keyframes notificationPulse {
    0%, 100% { transform: scale(1); box-shadow: 0 2px 8px rgba(239,68,68,.4); }
    50% { transform: scale(1.1); box-shadow: 0 2px 12px rgba(239,68,68,.6); }
}
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes fadeInTooltip { to { opacity: 1; } }
@keyframes modalSlideIn {
    from { opacity: 0; transform: translateY(-30px) scale(0.95); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
</style>

<!-- Logout Modal -->
<div class="logout-modal" id="logoutModal">
    <div class="logout-modal-overlay" onclick="closeLogoutModal()"></div>
    <div class="logout-modal-content">
        <div class="logout-modal-icon">
            <i data-lucide="log-out"></i>
        </div>
        <h3>Logout Confirmation</h3>
        <p>Are you sure you want to log out from your account?</p>
        <p class="logout-modal-warning">You will need to log in again to access your OJT Journal.</p>
        <div class="logout-modal-actions">
            <button class="logout-modal-cancel" onclick="closeLogoutModal()">
                <i data-lucide="x"></i>
                <span>Cancel</span>
            </button>
            <button class="logout-modal-confirm" onclick="confirmLogout()">
                <i data-lucide="log-out"></i>
                <span>Yes, Logout</span>
            </button>
        </div>
    </div>
</div>

<!-- Mobile Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeMobileMenu(event)"></div>

<!-- Mobile Toggle Button -->
<button class="mobile-menu-button" id="mobileMenuButton" onclick="toggleMobileMenu(event)">
    <i data-lucide="menu"></i>
</button>

<!-- Sidebar -->
<div class="sidebar-container" id="sidebarContainer">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <div class="logo-container">
                <img src="/BENCH_OJT_JOURNEY/assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg" alt="OJT Diary Logo">
            </div>
        </div>
        <div class="user-info">
            <div class="user-avatar">
                <?php if ($user_photo): ?>
                    <img src="<?php echo htmlspecialchars($user_photo); ?>" alt="Profile" class="user-avatar-img">
                <?php else: ?>
                    <div class="user-avatar-initials"><?php echo $user_initials; ?></div>
                <?php endif; ?>
            </div>
            <div class="user-details">
                <h4><?php echo htmlspecialchars($user_name); ?></h4>
                <p><?php echo htmlspecialchars($user_email); ?></p>
                <span class="user-role"><?php echo ucfirst($user_role); ?></span>
            </div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <?php foreach ($nav_items as $section => $item): ?>
            <li>
                <button class="nav-item <?php echo $item['active'] ? 'active-section' : ''; ?> <?php echo $item['disabled'] ? 'disabled' : ''; ?>"
                        data-section="<?php echo $section; ?>"
                        onclick="navigateTo('<?php echo $section; ?>')"
                        <?php echo $item['disabled'] ? 'title="Complete your profile to unlock this feature"' : ''; ?>>
                    <span class="nav-icon">
                        <i data-lucide="<?php echo $item['icon']; ?>"></i>
                        <?php if ($item['disabled']): ?>
                            <i data-lucide="lock" style="position:absolute;top:-2px;right:-2px;width:12px;height:12px;color:#f59e0b;"></i>
                        <?php endif; ?>
                        <?php if ($section === 'notifications' && $unreadCount > 0): ?>
                            <span class="notification-badge" id="notificationBadge">
                                <?php echo $unreadCount > 99 ? '99+' : $unreadCount; ?>
                            </span>
                        <?php endif; ?>
                    </span>
                    <span class="nav-label">
                        <?php echo $item['title']; ?>
                    </span>
                </button>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <button class="logout-button" onclick="openLogoutModal()">
            <i data-lucide="log-out"></i>
            <span>Logout</span>
        </button>
        <div class="version-info">
            <p class="made-by">@ made by lipang</p>
        </div>
    </div>
</div>

<script>
var navItemsData = <?php echo json_encode($nav_items); ?>;

function navigateTo(section) {
    var item = navItemsData[section];
    if (item && item.disabled) {
        showFloatingTooltip('Complete your profile to unlock this feature');
        return;
    }
    if (item && item.url) {
        window.location.href = item.url;
    }
}

function showFloatingTooltip(message) {
    var existing = document.querySelector('.feature-locked-tooltip');
    if (existing) existing.remove();
    var tooltip = document.createElement('div');
    tooltip.className = 'feature-locked-tooltip';
    tooltip.textContent = message;
    document.body.appendChild(tooltip);
    var x = (window.innerWidth / 2) - 120;
    var y = window.innerHeight - 80;
    tooltip.style.top  = y + 'px';
    tooltip.style.left = x + 'px';
    setTimeout(function() { tooltip.remove(); }, 2000);
}

function updateNotificationCount() {
    fetch('/BENCH_OJT_JOURNEY/api/get-notification-count.php')
        .then(function(r){ return r.json(); })
        .then(function(data) {
            var badge = document.getElementById('notificationBadge');
            var count = data.count || 0;
            if (count > 0) {
                if (badge) {
                    badge.textContent = count > 99 ? '99+' : count;
                    badge.style.display = 'flex';
                } else {
                    var iconEl = document.querySelector('[data-section="notifications"] .nav-icon');
                    if (iconEl) {
                        var nb = document.createElement('span');
                        nb.className = 'notification-badge';
                        nb.id = 'notificationBadge';
                        nb.textContent = count > 99 ? '99+' : count;
                        iconEl.appendChild(nb);
                    }
                }
            } else {
                if (badge) badge.style.display = 'none';
            }
        })
        .catch(function(e){ console.error('Notification count error:', e); });
}

setInterval(updateNotificationCount, 30000);

function toggleMobileMenu(event) {
    if (event) { event.preventDefault(); event.stopPropagation(); }
    var sidebar  = document.getElementById('sidebarContainer');
    var overlay  = document.getElementById('sidebarOverlay');
    var btn      = document.getElementById('mobileMenuButton');
    if (sidebar.classList.contains('mobile-open')) {
        closeMobileMenu(event);
    } else {
        sidebar.classList.add('mobile-open');
        overlay.style.display = 'block';
        requestAnimationFrame(function(){ overlay.classList.add('show'); });
        document.body.classList.add('sidebar-open-lock');
        if (btn) btn.style.display = 'none';
        if (typeof lucide !== 'undefined') setTimeout(function(){ lucide.createIcons(); }, 10);
    }
    return false;
}

function closeMobileMenu(event) {
    if (event) { event.preventDefault(); event.stopPropagation(); }
    var sidebar  = document.getElementById('sidebarContainer');
    var overlay  = document.getElementById('sidebarOverlay');
    var btn      = document.getElementById('mobileMenuButton');
    sidebar.classList.remove('mobile-open');
    overlay.classList.remove('show');
    document.body.classList.remove('sidebar-open-lock');
    document.body.style.overflow = '';
    setTimeout(function(){ overlay.style.display = 'none'; }, 300);
    if (btn) btn.style.display = 'flex';
    return false;
}

function openLogoutModal() {
    var modal = document.getElementById('logoutModal');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    if (window.innerWidth <= 768) closeMobileMenu();
    setTimeout(function(){ if (typeof lucide !== 'undefined') lucide.createIcons(); }, 10);
}

function closeLogoutModal() {
    var modal = document.getElementById('logoutModal');
    modal.style.display = 'none';
    document.body.style.overflow = '';
}

function confirmLogout() {
    var btn = document.querySelector('.logout-modal-confirm');
    btn.innerHTML = '<i data-lucide="loader" class="spinning"></i> <span>Logging out...</span>';
    if (typeof lucide !== 'undefined') lucide.createIcons();
    setTimeout(function(){ window.location.href = '<?php echo $base_path; ?>auth/logout.php'; }, 500);
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeLogoutModal();
});

document.addEventListener('DOMContentLoaded', function() {
    updateNotificationCount();
    if (typeof lucide !== 'undefined') lucide.createIcons();
});
</script>