<?php
// Start session first
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Check admin access
requireAdmin();

// Add this line to initialize the database connection
$conn = getDBConnection();

$page_title = "Task Calendar";
$current_page = "calendar";

// Get theme from session
$user_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';
$admin_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin';

// Get current month and year
$current_month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
$current_year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

// Validate month and year
if ($current_month < 1 || $current_month > 12) {
    $current_month = date('n');
}
if ($current_year < 2020 || $current_year > 2030) {
    $current_year = date('Y');
}

// Calculate previous and next months
$prev_month = $current_month - 1;
$prev_year = $current_year;
if ($prev_month < 1) {
    $prev_month = 12;
    $prev_year--;
}

$next_month = $current_month + 1;
$next_year = $current_year;
if ($next_month > 12) {
    $next_month = 1;
    $next_year++;
}

// Get days in month
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $current_month, $current_year);
$first_day_of_month = date('N', strtotime("$current_year-$current_month-01"));

// Get tasks for the current month
$start_date = "$current_year-$current_month-01";
$end_date = "$current_year-$current_month-$days_in_month";

$query = "
    SELECT 
        t.*,
        u.name as user_name,
        u.email as user_email,
        u.profile_picture,
        a.name as admin_name,
        tc.name as category_name,
        tc.color as category_color,
        DATE(t.due_date) as due_date_only
    FROM tasks t
    LEFT JOIN users u ON t.assignee_id = u.id
    LEFT JOIN admins a ON t.assigned_by = a.id
    LEFT JOIN task_categories tc ON t.category_id = tc.id
    WHERE t.due_date BETWEEN ? AND ?
    AND t.assignee_type = 'student'
    ORDER BY t.due_date ASC, t.priority DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param('ss', $start_date, $end_date);
$stmt->execute();
$result = $stmt->get_result();
$tasks = $result->fetch_all(MYSQLI_ASSOC);

// Group tasks by day
$tasks_by_day = [];
foreach ($tasks as $task) {
    $day = date('j', strtotime($task['due_date_only']));
    if (!isset($tasks_by_day[$day])) {
        $tasks_by_day[$day] = [];
    }
    $tasks_by_day[$day][] = $task;
}

// Get all users for filter
$users_query = "SELECT id, name, email FROM users WHERE role = 'student' ORDER BY name";
$users_result = $conn->query($users_query);
$students = $users_result->fetch_all(MYSQLI_ASSOC);

// Get all categories
$categories_query = "SELECT id, name, color FROM task_categories ORDER BY name";
$categories_result = $conn->query($categories_query);
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);

$conn->close();

// Month names
$month_names = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $user_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | Bench OJT Admin</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
    
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
    /* Calendar Page Specific Styles */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        overflow-x: hidden;
    }
    
    /* Main Content Wrapper - matches sidebar expectations */
    .main-content-wrapper {
        margin-left: 260px;
        width: calc(100% - 260px);
        min-height: 100vh;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .main-content-wrapper.collapsed {
        margin-left: 70px;
        width: calc(100% - 70px);
    }

    @media (max-width: 1024px) {
        .main-content-wrapper {
            margin-left: 0 !important;
            width: 100% !important;
        }
    }
    
    :root {
        --primary: #3b82f6;
        --primary-light: #60a5fa;
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --info: #06b6d4;
        --dark: #1f2937;
        --light: #f9fafb;
        --border: #e5e7eb;
        --text: #374151;
        --text-light: #6b7280;
        --calendar-bg: #ffffff;
        --calendar-border: #e5e7eb;
        --calendar-header-bg: #f8fafc;
        --calendar-weekend: #f9fafb;
    }
    
    [data-theme="dark"] {
        --light: #1f2937;
        --border: #374151;
        --text: #f3f4f6;
        --text-light: #9ca3af;
        --dark: #111827;
        --calendar-bg: #1f2937;
        --calendar-border: #374151;
        --calendar-header-bg: #111827;
        --calendar-weekend: #111827;
    }
    
    .calendar-page {
        padding: 1.5rem;
        max-width: 1400px;
        margin: 0 auto;
    }
    
    .page-header {
        margin-bottom: 2rem;
    }
    
    .page-title {
        font-size: 1.875rem;
        font-weight: 700;
        color: var(--text);
        margin-bottom: 0.5rem;
    }
    
    .page-description {
        color: var(--text-light);
        font-size: 0.875rem;
    }
    
    /* Calendar Controls */
    .calendar-controls {
        background: var(--light);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }
    
    .calendar-nav {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .calendar-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--text);
        margin: 0;
        min-width: 180px;
        text-align: center;
    }
    
    .nav-btn {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        border: 1px solid var(--border);
        background: var(--light);
        color: var(--text);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    
    .nav-btn:hover {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }
    
    .nav-btn:active {
        transform: scale(0.95);
    }
    
    .today-btn {
        padding: 0.625rem 1.25rem;
        border-radius: 8px;
        border: 1px solid var(--border);
        background: var(--light);
        color: var(--text);
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .today-btn:hover {
        background: var(--border);
    }
    
    .view-toggle {
        display: flex;
        background: var(--border);
        border-radius: 8px;
        padding: 4px;
        gap: 4px;
    }
    
    .view-btn {
        padding: 0.5rem 1rem;
        border-radius: 6px;
        border: none;
        background: transparent;
        color: var(--text);
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    
    .view-btn.active {
        background: var(--primary);
        color: white;
    }
    
    .view-btn:hover:not(.active) {
        background: var(--calendar-header-bg);
    }
    
    /* Calendar Container */
    .calendar-container {
        background: var(--light);
        border: 1px solid var(--border);
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 2rem;
    }
    
    /* Month Calendar View */
    .month-calendar {
        width: 100%;
        border-collapse: collapse;
    }
    
    .calendar-header {
        background: var(--calendar-header-bg);
        border-bottom: 1px solid var(--border);
    }
    
    .calendar-header th {
        padding: 1rem;
        text-align: center;
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--text);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        width: 14.28%;
    }
    
    .calendar-day {
        height: 120px;
        padding: 0.5rem;
        border: 1px solid var(--border);
        background: var(--calendar-bg);
        vertical-align: top;
        position: relative;
    }
    
    .calendar-day.weekend {
        background: var(--calendar-weekend);
    }
    
    .calendar-day.today {
        background: rgba(59, 130, 246, 0.1);
        border-color: var(--primary);
    }
    
    .calendar-day.other-month {
        background: var(--calendar-weekend);
        color: var(--text-light);
    }
    
    .day-number {
        position: absolute;
        top: 0.5rem;
        left: 0.5rem;
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--text);
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .today .day-number {
        background: var(--primary);
        color: white;
        border-radius: 50%;
    }
    
    .day-tasks {
        margin-top: 1.75rem;
        max-height: 85px;
        overflow-y: auto;
    }
    
    .day-task {
        margin-bottom: 0.25rem;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.75rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        cursor: pointer;
        transition: all 0.2s ease;
        border-left: 3px solid;
    }
    
    .day-task:hover {
        transform: translateX(2px);
    }
    
    .task-more {
        font-size: 0.75rem;
        color: var(--primary);
        cursor: pointer;
        padding: 0.25rem;
        display: inline-block;
    }
    
    .task-more:hover {
        text-decoration: underline;
    }
    
    /* Task Details Panel */
    .task-details-panel {
        background: var(--light);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 2rem;
        display: none;
    }
    
    .task-details-panel.active {
        display: block;
    }
    
    .details-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid var(--border);
    }
    
    .details-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--text);
        margin: 0;
    }
    
    .close-details {
        width: 32px;
        height: 32px;
        border-radius: 6px;
        border: 1px solid var(--border);
        background: transparent;
        color: var(--text);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }
    
    .close-details:hover {
        background: var(--danger);
        color: white;
        border-color: var(--danger);
    }
    
    .details-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .detail-item {
        margin-bottom: 1rem;
    }
    
    .detail-label {
        display: block;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-light);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 0.25rem;
    }
    
    .detail-value {
        font-size: 0.875rem;
        color: var(--text);
        font-weight: 500;
    }
    
    /* Status Badges */
    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .status-pending { background: #fef3c7; color: #92400e; }
    .status-in_progress { background: #dbeafe; color: #1e40af; }
    .status-completed { background: #d1fae5; color: #065f46; }
    .status-cancelled { background: #f3f4f6; color: #6b7280; }
    
    /* Priority Badges */
    .priority-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .priority-low { background: #f3f4f6; color: #6b7280; }
    .priority-medium { background: #fef3c7; color: #92400e; }
    .priority-high { background: #fee2e2; color: #991b1b; }
    .priority-urgent { background: #991b1b; color: white; }
    
    /* Filters */
    .filters-card {
        background: var(--light);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .filters-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }
    
    .filters-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--text);
    }
    
    .filters-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }
    
    .form-group {
        margin-bottom: 1rem;
    }
    
    .form-label {
        display: block;
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--text);
        margin-bottom: 0.5rem;
    }
    
    .form-select {
        width: 100%;
        padding: 0.625rem 0.875rem;
        border: 1px solid var(--border);
        border-radius: 8px;
        background: var(--light);
        color: var(--text);
        font-size: 0.875rem;
        transition: all 0.2s ease;
    }
    
    .form-select:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
    
    .filter-actions {
        display: flex;
        gap: 1rem;
        align-items: center;
    }
    
    .btn {
        padding: 0.625rem 1.25rem;
        border-radius: 8px;
        font-size: 0.875rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .btn-primary {
        background: var(--primary);
        color: white;
    }
    
    .btn-primary:hover {
        background: var(--primary-light);
        transform: translateY(-1px);
    }
    
    .btn-outline {
        background: transparent;
        border: 1px solid var(--border);
        color: var(--text);
    }
    
    .btn-outline:hover {
        background: var(--border);
    }
    
    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    /* First 3 cards take up one column each in the first row */
    .stat-card:nth-child(1),
    .stat-card:nth-child(2),
    .stat-card:nth-child(3) {
        grid-column: span 1;
    }
    
    /* Fourth card goes in the first column of the second row */
    .stat-card:nth-child(4) {
        grid-column: 1 / 2;
        grid-row: 2;
    }
    
    .stat-card {
        background: var(--light);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 1.5rem;
        transition: all 0.3s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    
    .stat-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 1rem;
    }
    
    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .stat-icon.primary {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(59, 130, 246, 0.05));
        color: var(--primary);
    }
    
    .stat-icon.success {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.05));
        color: var(--success);
    }
    
    .stat-icon.warning {
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.1), rgba(245, 158, 11, 0.05));
        color: var(--warning);
    }
    
    .stat-icon.danger {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(239, 68, 68, 0.05));
        color: var(--danger);
    }
    
    .stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: var(--text);
        margin-bottom: 0.25rem;
    }
    
    .stat-label {
        font-size: 0.875rem;
        color: var(--text-light);
        margin-bottom: 0.5rem;
    }
    
    /* Responsive Design */
    @media (max-width: 1200px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .stat-card:nth-child(4) {
            grid-column: 1 / 2;
            grid-row: 2;
        }
    }
    
    @media (max-width: 1024px) {
        .calendar-page {
            padding: 1rem;
        }
        
        .calendar-controls {
            flex-direction: column;
            align-items: stretch;
            gap: 1rem;
        }
        
        .calendar-nav {
            order: 2;
            justify-content: center;
        }
        
        .calendar-title {
            order: 1;
            margin-bottom: 1rem;
        }
        
        .view-toggle {
            order: 3;
            justify-content: center;
        }
        
        .calendar-day {
            height: 100px;
        }
    }
    
    @media (max-width: 768px) {
        .calendar-header th {
            padding: 0.75rem 0.5rem;
            font-size: 0.75rem;
        }
        
        .calendar-day {
            height: 80px;
        }
        
        .day-number {
            top: 0.25rem;
            left: 0.25rem;
            font-size: 0.75rem;
            width: 20px;
            height: 20px;
        }
        
        .day-tasks {
            margin-top: 1.25rem;
        }
        
        .day-task {
            font-size: 0.6875rem;
            padding: 0.125rem 0.25rem;
        }
        
        .filters-grid {
            grid-template-columns: 1fr;
        }
    }
    
    @media (max-width: 640px) {
        .page-title {
            font-size: 1.5rem;
        }
        
        .calendar-day {
            height: 70px;
            padding: 0.25rem;
        }
        
        .day-tasks {
            display: none;
        }
        
        .calendar-day:hover .day-tasks {
            display: block;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--light);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 0.5rem;
            z-index: 10;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        /* Reset grid positioning on mobile */
        .stat-card:nth-child(4) {
            grid-column: 1;
            grid-row: auto;
        }
    }
    
    /* Scrollbar Styling */
    .day-tasks::-webkit-scrollbar {
        width: 3px;
    }
    
    .day-tasks::-webkit-scrollbar-track {
        background: transparent;
    }
    
    .day-tasks::-webkit-scrollbar-thumb {
        background: var(--border);
        border-radius: 3px;
    }
    @media(max-width:1024px){
  .main-content-wrapper{ padding-top: 4rem !important }
}
    </style>
</head>
<body>
    <!-- Include sidebar -->
    <?php include __DIR__ . '/admin_sidebar.php'; ?>
    
    <div class="main-content-wrapper" id="mainContent">
        <main class="main-content">
            <div class="calendar-page">
                <!-- Page Header -->
                <div class="page-header">
                    <h1 class="page-title">Task Calendar</h1>
                    <p class="page-description">Visualize and manage tasks in a calendar view. Track deadlines and monitor progress.</p>
                </div>
                
                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-value"><?php echo count($tasks); ?></div>
                                <div class="stat-label">Tasks This Month</div>
                            </div>
                            <div class="stat-icon primary">
                                <i data-lucide="calendar"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <?php 
                                $pending_tasks = array_filter($tasks, function($task) {
                                    return $task['status'] === 'pending';
                                });
                                ?>
                                <div class="stat-value"><?php echo count($pending_tasks); ?></div>
                                <div class="stat-label">Pending Tasks</div>
                            </div>
                            <div class="stat-icon warning">
                                <i data-lucide="clock"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <?php 
                                $overdue_tasks = array_filter($tasks, function($task) {
                                    return $task['status'] !== 'completed' && 
                                           strtotime($task['due_date']) < time();
                                });
                                ?>
                                <div class="stat-value"><?php echo count($overdue_tasks); ?></div>
                                <div class="stat-label">Overdue Tasks</div>
                            </div>
                            <div class="stat-icon danger">
                                <i data-lucide="alert-triangle"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <?php 
                                $today = date('Y-m-d');
                                $today_tasks = array_filter($tasks, function($task) use ($today) {
                                    return date('Y-m-d', strtotime($task['due_date'])) === $today;
                                });
                                ?>
                                <div class="stat-value"><?php echo count($today_tasks); ?></div>
                                <div class="stat-label">Due Today</div>
                            </div>
                            <div class="stat-icon success">
                                <i data-lucide="check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="filters-card">
                    <div class="filters-header">
                        <h3 class="filters-title">Calendar Filters</h3>
                        <div class="filter-actions">
                            <a href="calendar.php" class="btn btn-outline">
                                <i data-lucide="refresh-cw"></i>
                                Reset Filters
                            </a>
                            <button class="btn btn-primary" onclick="applyFilters()">
                                <i data-lucide="filter"></i>
                                Apply Filters
                            </button>
                        </div>
                    </div>
                    
                    <form id="filterForm">
                        <div class="filters-grid">
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="all">All Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="completed">Completed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Student</label>
                                <select name="user_id" class="form-select">
                                    <option value="0">All Students</option>
                                    <?php foreach ($students as $student): ?>
                                        <option value="<?php echo $student['id']; ?>">
                                            <?php echo htmlspecialchars($student['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Priority</label>
                                <select name="priority" class="form-select">
                                    <option value="all">All Priorities</option>
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="0">All Categories</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Calendar Controls -->
                <div class="calendar-controls">
                    <div class="calendar-nav">
                        <button class="nav-btn" onclick="navigateMonth(-1)">
                            <i data-lucide="chevron-left"></i>
                        </button>
                        <h2 class="calendar-title">
                            <?php echo $month_names[$current_month]; ?> <?php echo $current_year; ?>
                        </h2>
                        <button class="nav-btn" onclick="navigateMonth(1)">
                            <i data-lucide="chevron-right"></i>
                        </button>
                    </div>
                    
                    <button class="today-btn" onclick="goToToday()">
                        <i data-lucide="calendar-days"></i>
                        Today
                    </button>
                    
                    <div class="view-toggle">
                        <button class="view-btn active" onclick="changeView('month')">Month</button>
                        <button class="view-btn" onclick="changeView('week')">Week</button>
                        <button class="view-btn" onclick="changeView('day')">Day</button>
                    </div>
                </div>
                
                <!-- Calendar Grid -->
                <div class="calendar-container">
                    <table class="month-calendar">
                        <thead class="calendar-header">
                            <tr>
                                <th>Mon</th>
                                <th>Tue</th>
                                <th>Wed</th>
                                <th>Thu</th>
                                <th>Fri</th>
                                <th>Sat</th>
                                <th>Sun</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $current_day = 1;
                            $current_date = date('Y-m-d');
                            
                            for ($row = 0; $row < 6; $row++) {
                                echo '<tr>';
                                
                                for ($col = 0; $col < 7; $col++) {
                                    $cell_class = '';
                                    $is_weekend = ($col >= 5); // Saturday (5) and Sunday (6)
                                    $is_today = false;
                                    
                                    // Check if we're in the current month
                                    if (($row == 0 && $col < $first_day_of_month - 1) || $current_day > $days_in_month) {
                                        // Previous or next month
                                        $cell_class = 'other-month';
                                        $display_day = '';
                                    } else {
                                        $display_day = $current_day;
                                        $cell_date = sprintf('%04d-%02d-%02d', $current_year, $current_month, $current_day);
                                        $is_today = ($cell_date == $current_date);
                                        
                                        if ($is_today) {
                                            $cell_class .= ' today';
                                        }
                                        
                                        $current_day++;
                                    }
                                    
                                    if ($is_weekend) {
                                        $cell_class .= ' weekend';
                                    }
                                    
                                    echo '<td class="calendar-day ' . $cell_class . '" data-date="' . ($cell_date ?? '') . '">';
                                    
                                    if ($display_day !== '') {
                                        echo '<div class="day-number">' . $display_day . '</div>';
                                        
                                        // Show tasks for this day
                                        if (isset($tasks_by_day[$display_day])) {
                                            echo '<div class="day-tasks">';
                                            $tasks_count = 0;
                                            foreach ($tasks_by_day[$display_day] as $task) {
                                                if ($tasks_count < 3) {
                                                    $status_color = match($task['status']) {
                                                        'pending' => '#f59e0b',
                                                        'in_progress' => '#3b82f6',
                                                        'completed' => '#10b981',
                                                        default => '#6b7280'
                                                    };
                                                    echo '<div class="day-task" style="border-left-color: ' . $status_color . ';" 
                                                          onclick="showTaskDetails(' . htmlspecialchars(json_encode($task), ENT_QUOTES, 'UTF-8') . ')">';
                                                    echo htmlspecialchars($task['title']);
                                                    echo '</div>';
                                                    $tasks_count++;
                                                } else {
                                                    $remaining = count($tasks_by_day[$display_day]) - 3;
                                                    echo '<div class="task-more" onclick="showDayTasks(' . $display_day . ', ' . $current_month . ', ' . $current_year . ')">';
                                                    echo '+ ' . $remaining . ' more';
                                                    echo '</div>';
                                                    break;
                                                }
                                            }
                                            echo '</div>';
                                        }
                                    }
                                    
                                    echo '</td>';
                                }
                                
                                echo '</tr>';
                                
                                // Stop if we've displayed all days
                                if ($current_day > $days_in_month) {
                                    break;
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Task Details Panel -->
                <div class="task-details-panel" id="taskDetailsPanel">
                    <div class="details-header">
                        <h3 class="details-title" id="taskDetailsTitle">Task Details</h3>
                        <button class="close-details" onclick="hideTaskDetails()">
                            <i data-lucide="x"></i>
                        </button>
                    </div>
                    
                    <div class="details-grid">
                        <div class="detail-item">
                            <span class="detail-label">Title</span>
                            <span class="detail-value" id="taskTitle">-</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Assigned To</span>
                            <span class="detail-value" id="taskAssignee">-</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Status</span>
                            <span class="detail-value" id="taskStatus">-</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Priority</span>
                            <span class="detail-value" id="taskPriority">-</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Due Date</span>
                            <span class="detail-value" id="taskDueDate">-</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Progress</span>
                            <span class="detail-value" id="taskProgress">-</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Assigned By</span>
                            <span class="detail-value" id="taskAssignedBy">-</span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Category</span>
                            <span class="detail-value" id="taskCategory">-</span>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <span class="detail-label">Description</span>
                        <p class="detail-value" id="taskDescription" style="line-height: 1.5; color: var(--text);"></p>
                    </div>
                    
                    <div class="filter-actions" style="margin-top: 1.5rem;">
                        <button class="btn btn-outline" id="editTaskBtn">
                            <i data-lucide="edit"></i>
                            Edit Task
                        </button>
                        <button class="btn btn-primary" id="viewFullBtn">
                            <i data-lucide="external-link"></i>
                            View Full Details
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Scripts -->
    <script>
    // Initialize icons
    lucide.createIcons();
    
    // Function to navigate months
    function navigateMonth(direction) {
        const url = new URL(window.location.href);
        const currentMonth = <?php echo $current_month; ?>;
        const currentYear = <?php echo $current_year; ?>;
        
        let newMonth = currentMonth + direction;
        let newYear = currentYear;
        
        if (newMonth < 1) {
            newMonth = 12;
            newYear--;
        } else if (newMonth > 12) {
            newMonth = 1;
            newYear++;
        }
        
        url.searchParams.set('month', newMonth);
        url.searchParams.set('year', newYear);
        window.location.href = url.toString();
    }
    
    // Function to go to today
    function goToToday() {
        const today = new Date();
        const url = new URL(window.location.href);
        url.searchParams.set('month', today.getMonth() + 1);
        url.searchParams.set('year', today.getFullYear());
        window.location.href = url.toString();
    }
    
    // Function to change view (currently only month view implemented)
    function changeView(view) {
        // Update active button
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        event.target.classList.add('active');
        
        // In a full implementation, this would switch between different calendar views
        // For now, we'll show an alert
        if (view !== 'month') {
            Swal.fire({
                title: 'View Coming Soon',
                text: `The ${view} view will be implemented in a future update.`,
                icon: 'info',
                confirmButtonText: 'OK'
            });
        }
    }
    
    // Function to apply filters
    function applyFilters() {
        const form = document.getElementById('filterForm');
        const formData = new FormData(form);
        const params = new URLSearchParams();
        
        for (const [key, value] of formData) {
            if (value !== '0' && value !== 'all') {
                params.append(key, value);
            }
        }
        
        // Reload page with filters
        const url = new URL(window.location.href);
        const currentMonth = <?php echo $current_month; ?>;
        const currentYear = <?php echo $current_year; ?>;
        
        url.searchParams.set('month', currentMonth);
        url.searchParams.set('year', currentYear);
        
        // Add filter params
        params.forEach((value, key) => {
            url.searchParams.set(key, value);
        });
        
        window.location.href = url.toString();
    }
    
    // Function to show task details
    function showTaskDetails(task) {
        const panel = document.getElementById('taskDetailsPanel');
        const statusColors = {
            'pending': '#92400e',
            'in_progress': '#1e40af',
            'completed': '#065f46',
            'cancelled': '#6b7280'
        };
        
        // Update panel content
        document.getElementById('taskDetailsTitle').textContent = 'Task: ' + task.title;
        document.getElementById('taskTitle').textContent = task.title;
        document.getElementById('taskAssignee').textContent = task.user_name + ' (' + task.user_email + ')';
        
        // Status badge
        const statusText = task.status.replace('_', ' ').charAt(0).toUpperCase() + 
                          task.status.replace('_', ' ').slice(1);
        document.getElementById('taskStatus').innerHTML = 
            `<span class="status-badge status-${task.status}">${statusText}</span>`;
        
        // Priority badge
        document.getElementById('taskPriority').innerHTML = 
            `<span class="priority-badge priority-${task.priority}">${task.priority.charAt(0).toUpperCase() + task.priority.slice(1)}</span>`;
        
        // Dates
        const dueDate = new Date(task.due_date);
        document.getElementById('taskDueDate').textContent = 
            dueDate.toLocaleDateString('en-US', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
        
        // Progress
        document.getElementById('taskProgress').textContent = task.progress + '%';
        
        // Assigned by
        document.getElementById('taskAssignedBy').textContent = task.admin_name || 'Unknown';
        
        // Category
        document.getElementById('taskCategory').textContent = task.category_name || 'Uncategorized';
        
        // Description
        document.getElementById('taskDescription').textContent = 
            task.description || 'No description provided.';
        
        // Set up action buttons
        document.getElementById('editTaskBtn').onclick = function() {
            window.location.href = `/BENCH_OJT_JOURNEY/admin/task/manage-tasks.php?edit=${task.id}`;
        };
        
        document.getElementById('viewFullBtn').onclick = function() {
            window.location.href = `/BENCH_OJT_JOURNEY/admin/task/manage-tasks.php?view=${task.id}`;
        };
        
        // Show panel
        panel.classList.add('active');
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    
    // Function to hide task details
    function hideTaskDetails() {
        document.getElementById('taskDetailsPanel').classList.remove('active');
    }
    
    // Function to show all tasks for a day
    function showDayTasks(day, month, year) {
        const date = new Date(year, month - 1, day);
        const dateString = date.toLocaleDateString('en-US', { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
        
        // Fetch tasks for this day
        fetch(`/BENCH_OJT_JOURNEY/admin/api/get-day-tasks.php?date=${year}-${month.toString().padStart(2, '0')}-${day.toString().padStart(2, '0')}`)
            .then(response => response.json())
            .then(tasks => {
                if (tasks.length === 0) {
                    Swal.fire({
                        title: `Tasks for ${dateString}`,
                        html: '<p>No tasks scheduled for this day.</p>',
                        icon: 'info'
                    });
                    return;
                }
                
                let tasksHtml = '<div style="text-align: left; max-height: 400px; overflow-y: auto;">';
                tasksHtml += `<p style="margin-bottom: 1rem; font-weight: 500;">Tasks for ${dateString}:</p>`;
                tasksHtml += '<div style="display: flex; flex-direction: column; gap: 0.5rem;">';
                
                tasks.forEach(task => {
                    const statusColor = task.status === 'pending' ? '#f59e0b' :
                                      task.status === 'in_progress' ? '#3b82f6' :
                                      task.status === 'completed' ? '#10b981' : '#6b7280';
                    
                    tasksHtml += `
                        <div style="border-left: 3px solid ${statusColor}; padding-left: 0.75rem; margin-bottom: 0.75rem;">
                            <div style="font-weight: 600; margin-bottom: 0.25rem;">${task.title}</div>
                            <div style="font-size: 0.875rem; color: var(--text-light); margin-bottom: 0.25rem;">
                                <span>Assigned to: ${task.user_name}</span>
                            </div>
                            <div style="font-size: 0.75rem; display: flex; gap: 0.75rem; color: var(--text-light);">
                                <span>Status: ${task.status}</span>
                                <span>Priority: ${task.priority}</span>
                                <span>Progress: ${task.progress}%</span>
                            </div>
                            <button onclick="viewTask(${task.id})" 
                                    style="margin-top: 0.5rem; padding: 0.25rem 0.75rem; 
                                           background: #3b82f6; color: white; border: none; 
                                           border-radius: 4px; cursor: pointer; font-size: 0.75rem;">
                                View Details
                            </button>
                        </div>
                    `;
                });
                
                tasksHtml += '</div></div>';
                
                Swal.fire({
                    title: `Tasks for ${dateString}`,
                    html: tasksHtml,
                    width: 500,
                    showConfirmButton: false,
                    showCloseButton: true
                });
            })
            .catch(error => {
                console.error('Error fetching tasks:', error);
                Swal.fire({
                    title: 'Error',
                    text: 'Failed to load tasks for this day.',
                    icon: 'error'
                });
            });
    }
    
    // Function to view task
    function viewTask(taskId) {
        window.location.href = `/BENCH_OJT_JOURNEY/admin/task/manage-tasks.php?view=${taskId}`;
    }
    
    // Add click handlers to calendar days
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        const days = document.querySelectorAll('.calendar-day:not(.other-month)');
        days.forEach(day => {
            const date = day.getAttribute('data-date');
            if (date) {
                day.style.cursor = 'pointer';
                day.addEventListener('click', function(e) {
                    if (!e.target.closest('.day-task') && !e.target.closest('.task-more')) {
                        const [year, month, dayNum] = date.split('-');
                        showDayTasks(parseInt(dayNum), parseInt(month), parseInt(year));
                    }
                });
            }
        });
        
        // Add today highlight
        const today = new Date();
        const todayDate = today.toISOString().split('T')[0];
        const todayCell = document.querySelector(`.calendar-day[data-date="${todayDate}"]`);
        if (todayCell) {
            todayCell.classList.add('today');
        }
    });
    
    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT') {
            return;
        }
        
        switch(e.key) {
            case 'Escape':
                hideTaskDetails();
                break;
            case 'ArrowLeft':
                if (e.altKey) navigateMonth(-1);
                break;
            case 'ArrowRight':
                if (e.altKey) navigateMonth(1);
                break;
            case 't':
                if (e.ctrlKey) goToToday();
                break;
        }
    });
    
    // Print calendar
    function printCalendar() {
        window.print();
    }
    
    // Export calendar
    function exportCalendar() {
        Swal.fire({
            title: 'Export Calendar',
            text: 'Export options will be implemented in a future update.',
            icon: 'info',
            confirmButtonText: 'OK'
        });
    }
    </script>
    
    <!-- SweetAlert2 for beautiful alerts -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>