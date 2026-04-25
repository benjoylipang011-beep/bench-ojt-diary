<?php
require_once __DIR__ . '/../includes/session.php';
requireAdmin();

/**
 * IMPORTANT: This sidebar requires Lucide icons to be loaded in the parent page.
 * Add this to the parent page's <head>:
 * <script src="https://unpkg.com/lucide@latest"></script>
 */

$user_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';
$admin_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin';
$admin_email = isset($_SESSION['email']) ? $_SESSION['email'] : 'admin@example.com';
$admin_role = isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1 ? 'Super Admin' : 'Administrator';
$admin_photo = isset($_SESSION['photo']) ? $_SESSION['photo'] : null;

// Fix profile picture path - add base path if it doesn't exist
// No base path prefix needed

function getAdminInitials($name, $email) {
    if (!empty($name)) {
        return strtoupper(substr($name, 0, 2));
    }
    if (!empty($email)) {
        $parts = explode('@', $email);
        return strtoupper(substr($parts[0], 0, 2));
    }
    return 'AD';
}

$admin_initials = getAdminInitials($admin_name, $admin_email);
$current_page = basename($_SERVER['PHP_SELF']);
$base_path = '/';

// Dynamic navigation structure
$nav_items = [
    'dashboard' => [
        'title' => 'Dashboard',
        'icon' => 'layout-dashboard',
        'url' => $base_path . 'admin/admin_dashboard.php',
        'badge' => null
    ],
    'task_management' => [
        'title' => 'Task Management',
        'icon' => 'clipboard-check',
        'children' => [
            [
                'title' => 'All Tasks',
                'icon' => 'list',
                'url' => $base_path . 'admin/task/manage-tasks.php'
            ],
            [
                'title' => 'Assign Task',
                'icon' => 'user-plus',
                'url' => $base_path . 'admin/task/assign-task.php'
            ],
            [
                'title' => 'Progress Tracking',
                'icon' => 'trending-up',
                'url' => $base_path . 'admin/progress.php'
            ],
            [
            'title' => 'Task Calendar',
            'icon' => 'calendar',
                'url' => $base_path . 'admin/calendar.php'
            ]
        ]
    ],
    'user_management' => [
        'title' => 'User Management',
        'icon' => 'users',
        'children' => [
            [
                'title' => 'My Profile',
                'icon' => 'user-circle',
                'url' => $base_path . 'bench_ojt_journey/admin/admin_profile.php'
            ],
            [
                'title' => 'All Users',
                'icon' => 'users',
                'url' => $base_path . 'bench_ojt_journey/admin/all_users.php'
            ],
            [
                'title' => 'Add New Admin',
                'icon' => 'user-plus',
                'url' => $base_path . '/admin/users/add.php'
            ],
            [
                'title' => 'User Groups',
                'icon' => 'users-2',
                'url' => $base_path . 'admin/users/groups.php'
            ]
        ]
    ],
    'system' => [
        'title' => 'System',
        'icon' => 'server',
        'children' => [
             [
            'title' => 'Reports',
            'icon' => 'bar-chart-2',
            'url' => $base_path . 'BENCH_OJT_JOURNEY/admin/reports/index.php'
       ],
            [
                'title' => 'Settings',
                'icon' => 'settings',
                'url' => $base_path . 'admin/settings.php'
            ]
        ]
    ]
];

function isActive($url) {
    global $current_page;
    return basename($url) === $current_page;
}
?>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Mobile Menu Toggle -->
<button class="sidebar-toggle mobile-toggle" id="mobileMenuToggle">
    <i data-lucide="menu"></i>
</button>

<!-- Admin Sidebar -->
<aside class="admin-sidebar" id="sidebarContainer">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <div class="brand-logo">
                <i data-lucide="shield-check"></i>
            </div>
            <div class="brand-text">
                <h3>Admin</h3>
                <span>Bench OJT</span>
            </div>
        </div>
    </div>


    <!-- Admin Profile -->
    <div class="sidebar-profile">
        <div class="profile-avatar">
            <?php if ($admin_photo): ?>
                <img src="<?php echo htmlspecialchars($admin_photo); ?>" alt="Admin">
            <?php else: ?>
                <div class="avatar-fallback">
                    <?php echo $admin_initials; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="profile-info">
            <h4><?php echo htmlspecialchars($admin_name); ?></h4>
            <p><?php echo htmlspecialchars($admin_role); ?></p>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
        <ul>
            <?php foreach ($nav_items as $key => $item): ?>
                <?php if (isset($item['children'])): ?>
                    <!-- Dropdown Menu -->
                    <li class="nav-item dropdown">
                        <a href="#" class="nav-link" data-toggle="dropdown">
                            <i data-lucide="<?php echo $item['icon']; ?>"></i>
                            <span><?php echo $item['title']; ?></span>
                            <i data-lucide="chevron-down" class="dropdown-icon"></i>
                        </a>
                        <ul class="dropdown-menu">
                            <?php foreach ($item['children'] as $child): ?>
                                <li>
                                    <a href="<?php echo $child['url']; ?>" 
                                       class="dropdown-link <?php echo isActive($child['url']) ? 'active' : ''; ?>">
                                        <i data-lucide="<?php echo $child['icon']; ?>"></i>
                                        <span><?php echo $child['title']; ?></span>
                                        <?php if (isset($child['badge'])): ?>
                                            <span class="nav-badge" id="<?php echo $child['badge']; ?>">0</span>
                                        <?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                <?php else: ?>
                    <!-- Single Link -->
                    <li class="nav-item">
                        <a href="<?php echo $item['url']; ?>" 
                           class="nav-link <?php echo isActive($item['url']) ? 'active' : ''; ?>">
                            <i data-lucide="<?php echo $item['icon']; ?>"></i>
                            <span><?php echo $item['title']; ?></span>
                            <?php if (isset($item['badge'])): ?>
                                <span class="nav-badge" id="<?php echo $item['badge']; ?>">0</span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <button onclick="showLogoutModal()" class="logout-btn">
            <i data-lucide="log-out"></i>
            <span>Logout</span>
        </button>
        <div class="version-info">
            <span>@made by lipang</span>
        </div>
    </div>
</aside>

<!-- Logout Confirmation Modal -->
<div class="logout-modal-overlay" id="logoutModalOverlay">
    <div class="logout-modal">
        <div class="logout-modal-icon">
            <i data-lucide="log-out"></i>
        </div>
        <h3 class="logout-modal-title">Confirm Logout</h3>
        <p class="logout-modal-text">Are you sure you want to logout from your account?</p>
        <div class="logout-modal-actions">
            <button onclick="hideLogoutModal()" class="btn-cancel">
                <i data-lucide="x"></i>
                Cancel
            </button>
            <a href="<?php echo $base_path; ?>BENCH_OJT_JOURNEY/admin/admin_logout.php" class="btn-confirm">
                <i data-lucide="log-out"></i>
                Logout
            </a>
        </div>
    </div>
</div>

<style>
/* ===== ADMIN SIDEBAR STYLES ===== */
:root {
    --sidebar-width: 260px;
    --sidebar-collapsed-width: 70px;
    --sidebar-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    
    /* Theme-aware colors */
    --primary: #9090A5;
    --primary-dark: #7A7A8E;
    --primary-light: #B0B0C5;
    --success: #10B981;
    --danger: #EF4444;
    --warning: #F59E0B;
    --info: #3B82F6;
    
    /* Background colors */
    --bg-sidebar: #FFFFFF;
    --bg-sidebar-hover: #F9FAFB;
    --bg-card: #FFFFFF;
    --bg-tertiary: #F3F4F6;
    
    /* Text colors */
    --text-primary: #111827;
    --text-secondary: #6B7280;
    --text-tertiary: #9CA3AF;
    
    /* Border colors */
    --border-light: #E5E7EB;
    --border-medium: #D1D5DB;
    
    /* Shadows */
    --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    
    /* Spacing */
    --spacing-xs: 0.25rem;
    --spacing-sm: 0.5rem;
    --spacing-md: 0.75rem;
    --spacing-lg: 1rem;
    --spacing-xl: 1.5rem;
    --spacing-2xl: 2rem;
    
    /* Border radius */
    --radius-sm: 0.25rem;
    --radius-md: 0.5rem;
    --radius-lg: 0.75rem;
    --radius-xl: 1rem;
    
    /* Transitions */
    --transition-base: all 0.2s ease;
    --transition-slow: all 0.3s ease;
    
    /* Gradients */
    --gradient-primary: linear-gradient(135deg, #9090A5 0%, #7A7A8E 100%);
    --gradient-success: linear-gradient(135deg, #10B981 0%, #059669 100%);
    --gradient-danger: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
    --gradient-warning: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
    --gradient-secondary: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
}

[data-theme="dark"] {
    --bg-sidebar: #1F2937;
    --bg-sidebar-hover: #374151;
    --bg-card: #111827;
    --bg-tertiary: #1F2937;
    --text-primary: #F9FAFB;
    --text-secondary: #D1D5DB;
    --text-tertiary: #9CA3AF;
    --border-light: #374151;
    --border-medium: #4B5563;
}

/* Sidebar Container */
.admin-sidebar {
    position: fixed;
    left: 0;
    top: 0;
    height: 100vh;
    height: 100dvh; /* dynamic viewport height for mobile browsers */
    width: var(--sidebar-width);
    background: var(--bg-sidebar);
    border-right: 1px solid var(--border-light);
    transition: var(--sidebar-transition);
    z-index: 1000;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: var(--shadow-md);
}

.admin-sidebar.collapsed {
    width: var(--sidebar-collapsed-width);
}

/* Sidebar Header */
.sidebar-header {
    padding: var(--spacing-xl) var(--spacing-lg);
    border-bottom: 1px solid var(--border-light);
    flex-shrink: 0;
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: var(--spacing-md);
}

.brand-logo {
    width: 40px;
    height: 40px;
    background: var(--gradient-primary);
    border-radius: var(--radius-lg);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    flex-shrink: 0;
}

.brand-logo i {
    width: 24px;
    height: 24px;
}

.brand-text {
    flex: 1;
    transition: var(--transition-base);
}

.admin-sidebar.collapsed .brand-text {
    opacity: 0;
    width: 0;
    overflow: hidden;
}

.brand-text h3 {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--text-primary);
    margin: 0;
    line-height: 1.2;
}

.brand-text span {
    font-size: 0.75rem;
    color: var(--text-tertiary);
    font-weight: 500;
}

/* Admin Profile */
.sidebar-profile {
    padding: var(--spacing-xl) var(--spacing-lg);
    border-bottom: 1px solid var(--border-light);
    display: flex;
    align-items: center;
    gap: var(--spacing-md);
    flex-shrink: 0;
}

.profile-avatar {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    border-radius: 50%;
    overflow: hidden;
    background: var(--gradient-primary);
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.avatar-fallback {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 1.125rem;
}

.profile-info {
    flex: 1;
    min-width: 0;
    transition: var(--transition-base);
}

.admin-sidebar.collapsed .profile-info {
    opacity: 0;
    width: 0;
    overflow: hidden;
}

.profile-info h4 {
    font-size: 0.9375rem;
    font-weight: 600;
    color: var(--text-primary);
    margin: 0 0 0.25rem 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.profile-info p {
    font-size: 0.75rem;
    color: var(--text-tertiary);
    margin: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Navigation */
.sidebar-nav {
    flex: 1 1 0;
    min-height: 0; /* critical: allows flex child to shrink below content size */
    overflow-y: auto;
    overflow-x: hidden;
    padding: var(--spacing-lg) 0;
}

.sidebar-nav::-webkit-scrollbar {
    width: 6px;
}

.sidebar-nav::-webkit-scrollbar-thumb {
    background: var(--border-medium);
    border-radius: var(--radius-sm);
}

.sidebar-nav ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.nav-item {
    margin-bottom: 0.25rem;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: var(--spacing-md);
    padding: var(--spacing-md) var(--spacing-lg);
    color: var(--text-secondary);
    text-decoration: none;
    transition: var(--transition-base);
    position: relative;
    font-size: 0.9375rem;
    font-weight: 500;
    cursor: pointer;
}

.nav-link i {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}

.nav-link span {
    flex: 1;
    white-space: nowrap;
    transition: var(--transition-base);
}

.admin-sidebar.collapsed .nav-link span {
    opacity: 0;
    width: 0;
    overflow: hidden;
}

.nav-link:hover {
    background: var(--bg-sidebar-hover);
    color: var(--primary);
}

.nav-link.active {
    background: var(--gradient-primary);
    color: white !important;
}

.nav-link.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: white;
}

/* Dropdown */
.nav-item.dropdown .dropdown-icon {
    transition: transform 0.2s ease;
    margin-left: auto;
}

.nav-item.dropdown.active .dropdown-icon {
    transform: rotate(180deg);
}

.dropdown-menu {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease;
    padding-left: 0;
}

.nav-item.dropdown.active .dropdown-menu {
    max-height: 500px;
}

.admin-sidebar.collapsed .dropdown-menu {
    display: none;
}

.dropdown-link {
    display: flex;
    align-items: center;
    gap: var(--spacing-md);
    padding: var(--spacing-sm) var(--spacing-lg) var(--spacing-sm) calc(var(--spacing-lg) + 32px);
    color: var(--text-secondary);
    text-decoration: none;
    transition: var(--transition-base);
    font-size: 0.875rem;
    font-weight: 500;
}

.dropdown-link i {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}

.dropdown-link:hover {
    background: var(--bg-sidebar-hover);
    color: var(--primary);
}

.dropdown-link.active {
    color: var(--primary);
    background: var(--bg-sidebar-hover);
}

/* Nav Badge */
.nav-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    background: var(--danger);
    color: white;
    border-radius: 10px;
    font-size: 0.75rem;
    font-weight: 600;
    margin-left: auto;
}

/* Sidebar Footer */
.sidebar-footer {
    padding: var(--spacing-lg);
    border-top: 1px solid var(--border-light);
    flex-shrink: 0;
    flex-grow: 0;
    background: var(--bg-sidebar); /* ensure it's not transparent and sits above nav scroll */
}

.logout-btn {
    width: 100%;
    display: flex;
    align-items: center;
    gap: var(--spacing-md);
    padding: var(--spacing-md) var(--spacing-lg);
    background: transparent;
    border: 1px solid var(--border-light);
    border-radius: var(--radius-md);
    color: var(--danger);
    font-size: 0.9375rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition-base);
}

.logout-btn:hover {
    background: var(--danger);
    color: white;
    border-color: var(--danger);
}

.logout-btn i {
    width: 20px;
    height: 20px;
}

.logout-btn span {
    transition: var(--transition-base);
}

.admin-sidebar.collapsed .logout-btn span {
    opacity: 0;
    width: 0;
    overflow: hidden;
}

.version-info {
    margin-top: var(--spacing-md);
    text-align: center;
    font-size: 0.75rem;
    color: var(--text-tertiary);
}

.admin-sidebar.collapsed .version-info {
    display: none;
}

/* Sidebar Overlay */
.sidebar-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1050;
    opacity: 0;
    visibility: hidden;
    transition: var(--transition-base);
}

.sidebar-overlay.active {
    opacity: 1;
    visibility: visible;
}

/* Mobile Toggle Button */
.sidebar-toggle {
    position: fixed;
    top: 1rem;
    left: 1rem;
    z-index: 1150;
    width: 40px;
    height: 40px;
    background: var(--bg-card);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-md);
    display: none;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: var(--transition-base);
    box-shadow: var(--shadow-md);
}

.sidebar-toggle:hover {
    background: var(--bg-sidebar-hover);
}

.sidebar-toggle i {
    width: 20px;
    height: 20px;
    color: var(--text-primary);
}

/* Logout Modal */
.logout-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: var(--spacing-lg);
    opacity: 0;
    visibility: hidden;
    transition: var(--transition-base);
}

.logout-modal-overlay.active {
    opacity: 1;
    visibility: visible;
}

.logout-modal {
    background: var(--bg-card);
    border-radius: var(--radius-xl);
    padding: var(--spacing-2xl);
    max-width: 400px;
    width: 100%;
    text-align: center;
    box-shadow: var(--shadow-xl);
    transform: scale(0.9);
    transition: var(--transition-slow);
}

.logout-modal-overlay.active .logout-modal {
    transform: scale(1);
}

.logout-modal-icon {
    width: 64px;
    height: 64px;
    background: linear-gradient(135deg, #FEE2E2 0%, #FCA5A5 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto var(--spacing-xl);
}

.logout-modal-icon i {
    width: 32px;
    height: 32px;
    color: var(--danger);
}

.logout-modal-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: var(--spacing-md);
}

.logout-modal-text {
    color: var(--text-secondary);
    margin-bottom: var(--spacing-2xl);
    line-height: 1.5;
}

.logout-modal-actions {
    display: flex;
    gap: var(--spacing-md);
}

.btn-cancel, .btn-confirm {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: var(--spacing-sm);
    padding: var(--spacing-md) var(--spacing-lg);
    border-radius: var(--radius-md);
    font-size: 0.9375rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition-base);
    text-decoration: none;
}

.btn-cancel {
    background: var(--bg-tertiary);
    border: 1px solid var(--border-light);
    color: var(--text-primary);
}

.btn-cancel:hover {
    background: var(--border-light);
}

.btn-confirm {
    background: var(--danger);
    border: 1px solid var(--danger);
    color: white;
}

.btn-confirm:hover {
    background: #DC2626;
}

.btn-cancel i, .btn-confirm i {
    width: 16px;
    height: 16px;
}

/* Mobile Responsive */
@media (max-width: 1024px) {
    .sidebar-toggle.mobile-toggle {
        display: flex;
    }
    
    .admin-sidebar {
        transform: translateX(-100%);
        z-index: 1100;
        height: 100vh;
        height: 100dvh; /* respects mobile browser chrome (address bar) */
        max-height: 100dvh;
    }
    
    .admin-sidebar.mobile-open {
        transform: translateX(0);
        box-shadow: var(--shadow-2xl);
    }
    
    .admin-sidebar.mobile-open ~ .sidebar-overlay {
        opacity: 1;
        visibility: visible;
    }
}

@media (min-width: 1025px) {
    /* Ensure sidebar is always visible on desktop */
    .admin-sidebar {
        transform: translateX(0) !important;
    }
    
    .sidebar-toggle.mobile-toggle {
        display: none !important;
    }
}

/* Utility class for collapsed state */
.admin-sidebar.collapsed .collapse-hide {
    opacity: 0;
    width: 0;
    overflow: hidden;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // ===== DOM ELEMENTS =====
    const sidebar = document.getElementById('sidebarContainer');
    const sidebarToggle = document.querySelector('.sidebar-toggle:not(.mobile-toggle)');
    const mobileToggle = document.getElementById('mobileMenuToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const navLinks = document.querySelectorAll('.nav-link[data-toggle="dropdown"]');
    const dropdowns = document.querySelectorAll('.nav-item.dropdown');
    
    // ===== HELPER FUNCTIONS =====
    function isMobile() {
        return window.innerWidth <= 1024;
    }
    
    // ===== TOGGLE SIDEBAR (DESKTOP) =====
    function toggleSidebar() {
        if (isMobile()) return;
        
        sidebar.classList.toggle('collapsed');
        const isCollapsed = sidebar.classList.contains('collapsed');
        localStorage.setItem('sidebarCollapsed', isCollapsed);
        updateMainContentMargin();
    }
    
    // ===== TOGGLE MOBILE MENU =====
    function toggleMobileMenu() {
        if (!isMobile()) return;
        
        sidebar.classList.toggle('mobile-open');
        const isOpen = sidebar.classList.contains('mobile-open');
        
        if (isOpen) {
            sidebarOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        } else {
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    }
    
    // ===== CLOSE MOBILE MENU =====
    function closeMobileMenu() {
        if (!isMobile()) return;
        
        sidebar.classList.remove('mobile-open');
        sidebarOverlay.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    // ===== UPDATE MAIN CONTENT MARGIN =====
    function updateMainContentMargin() {
        const mainContent = document.querySelector('.main-content-wrapper') || 
                          document.querySelector('.main-content');
        if (!mainContent) return;
        
        if (isMobile()) {
            // On mobile, no margin needed
            mainContent.style.marginLeft = '0';
            mainContent.style.width = '100%';
        } else {
            // On desktop, apply sidebar margin
            const isCollapsed = sidebar.classList.contains('collapsed');
            const sidebarWidth = isCollapsed ? 70 : 260;
            mainContent.style.marginLeft = `${sidebarWidth}px`;
            mainContent.style.width = `calc(100% - ${sidebarWidth}px)`;
        }
    }
    
    // ===== TOGGLE DROPDOWN =====
    function toggleDropdown(event) {
        event.preventDefault();
        const dropdown = this.closest('.nav-item.dropdown');
        const wasActive = dropdown.classList.contains('active');
        
        // Close all other dropdowns
        dropdowns.forEach(other => {
            if (other !== dropdown) {
                other.classList.remove('active');
            }
        });
        
        // Toggle current dropdown
        dropdown.classList.toggle('active');
    }
    
    // ===== LOAD SIDEBAR STATS =====
    function loadSidebarStats() {
        const basePath = '/';
        fetch(`${basePath}admin/api/get_stats.php`)
            .then(response => {
                if (!response.ok) throw new Error('Stats fetch failed');
                return response.json();
            })
            .then(data => {
                // Update user count
                if (data.userCount !== undefined) {
                    const userCountElement = document.getElementById('userCount');
                    if (userCountElement) {
                        userCountElement.textContent = data.userCount;
                    }
                }
                
                // Update entry count
                if (data.entryCount !== undefined) {
                    const entryCountElement = document.getElementById('entryCount');
                    if (entryCountElement) {
                        entryCountElement.textContent = data.entryCount;
                    }
                }
            })
            .catch(error => {
                console.error('Failed to load sidebar stats:', error);
            });
    }
    
    // ===== HANDLE CLICK OUTSIDE SIDEBAR =====
    function handleClickOutside(event) {
        // Only on mobile when menu is open
        if (isMobile() && 
            sidebar.classList.contains('mobile-open') && 
            !sidebar.contains(event.target) && 
            !mobileToggle.contains(event.target)) {
            closeMobileMenu();
        }
    }
    
    // ===== HANDLE WINDOW RESIZE =====
    function handleResize() {
        if (isMobile()) {
            // Mobile mode
            sidebar.classList.remove('collapsed'); // Never collapsed on mobile
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
            
            // Close mobile menu if it was open
            if (sidebar.classList.contains('mobile-open')) {
                // Keep it open, don't auto-close
            }
        } else {
            // Desktop mode
            sidebar.classList.remove('mobile-open');
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
            
            // Restore collapsed state from localStorage
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (isCollapsed) {
                sidebar.classList.add('collapsed');
            } else {
                sidebar.classList.remove('collapsed');
            }
        }
        
        updateMainContentMargin();
    }
    
    // ===== HANDLE NAV LINK CLICKS =====
    function handleNavLinkClick(event) {
        const link = event.currentTarget;
        
        // Check if this is a dropdown toggle
        const isDropdownToggle = link.getAttribute('href') === '#' || 
                                link.getAttribute('data-toggle') === 'dropdown';
        
        // Check if this is inside a dropdown
        const isDropdownLink = link.classList.contains('dropdown-link');
        
        // If it's a regular navigation link (not dropdown toggle), close mobile menu
        if (!isDropdownToggle && isMobile()) {
            // Small delay to allow navigation to start
            setTimeout(closeMobileMenu, 100);
        }
    }
    
    // ===== EVENT LISTENERS =====
    
    // Desktop toggle button
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', toggleSidebar);
    }
    
    // Mobile toggle button
    if (mobileToggle) {
        mobileToggle.addEventListener('click', toggleMobileMenu);
    }
    
    // Overlay click
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeMobileMenu);
    }
    
    // Dropdown toggles
    navLinks.forEach(link => {
        link.addEventListener('click', toggleDropdown);
    });
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(event) {
        if (!event.target.closest('.nav-item.dropdown')) {
            dropdowns.forEach(dropdown => {
                dropdown.classList.remove('active');
            });
        }
    });
    
    // Handle all nav link clicks
    document.querySelectorAll('.sidebar-nav a').forEach(link => {
        link.addEventListener('click', handleNavLinkClick);
    });
    
    // Window resize handler with debounce
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(handleResize, 150);
    });
    
    // Click outside handler
    document.addEventListener('click', handleClickOutside);
    
    // ===== INITIALIZE =====
    function initialize() {
        // Initial setup
        handleResize();
        
        // Load stats
        loadSidebarStats();
        
        // Refresh stats every 30 seconds
        setInterval(loadSidebarStats, 30000);
        
        console.log('Admin sidebar initialized successfully');
    }
    
    // Run initialization
    initialize();
    
    // Initialize Lucide icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    
    window.adminSidebar = {
        toggle: toggleSidebar,
        toggleMobile: toggleMobileMenu,
        close: closeMobileMenu,
        refresh: handleResize,
        loadStats: loadSidebarStats
    };
});

// ===== LOGOUT MODAL FUNCTIONS =====
function showLogoutModal() {
    const modal = document.getElementById('logoutModalOverlay');
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
    
    // Re-initialize Lucide icons in modal
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

function hideLogoutModal() {
    const modal = document.getElementById('logoutModalOverlay');
    modal.classList.remove('active');
    document.body.style.overflow = '';
}

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const modal = document.getElementById('logoutModalOverlay');
    if (event.target === modal) {
        hideLogoutModal();
    }
});

// Close modal with ESC key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        hideLogoutModal();
    }
});
</script>