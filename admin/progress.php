<?php
// Start session first
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Check admin access
requireAdmin();

// Add this line to initialize the database connection
$conn = getDBConnection();

$page_title = "Progress Tracking";
$current_page = "progress";

// Get theme from session
$user_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';
$admin_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin';

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$user_filter = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build the query
$where_conditions = ["t.assignee_type = 'student'"];
$params = [];
$types = '';

// Status filter
if ($status_filter !== 'all') {
    $where_conditions[] = "t.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

// User filter
if ($user_filter > 0) {
    $where_conditions[] = "t.assignee_id = ?";
    $params[] = $user_filter;
    $types .= 'i';
}

// Date range filter
if (!empty($date_from)) {
    $where_conditions[] = "t.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
    $types .= 's';
}
if (!empty($date_to)) {
    $where_conditions[] = "t.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
    $types .= 's';
}

// Get progress data with filters
$query = "
    SELECT 
        t.*,
        u.name as user_name,
        u.email as user_email,
        u.profile_picture,
        a.name as admin_name,
        tc.name as category_name,
        tc.color as category_color,
        (
            SELECT COUNT(*) 
            FROM task_comments tc2 
            WHERE tc2.task_id = t.id
        ) as comment_count,
        (
            SELECT COUNT(*) 
            FROM task_activity_log tal 
            WHERE tal.task_id = t.id
        ) as activity_count
    FROM tasks t
    LEFT JOIN users u ON t.assignee_id = u.id
    LEFT JOIN admins a ON t.assigned_by = a.id
    LEFT JOIN task_categories tc ON t.category_id = tc.id
";

if (!empty($where_conditions)) {
    $query .= " WHERE " . implode(" AND ", $where_conditions);
}

$query .= " ORDER BY t.due_date ASC, t.priority DESC";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$tasks = $result->fetch_all(MYSQLI_ASSOC);

// Get all users for filter dropdown
$users_query = "SELECT id, name, email FROM users WHERE role = 'student' ORDER BY name";
$users_result = $conn->query($users_query);
$students = $users_result->fetch_all(MYSQLI_ASSOC);

// Get statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_tasks,
        SUM(CASE WHEN progress = 100 THEN 1 ELSE 0 END) as completed_tasks,
        SUM(CASE WHEN progress > 0 AND progress < 100 THEN 1 ELSE 0 END) as in_progress_tasks,
        SUM(CASE WHEN progress = 0 THEN 1 ELSE 0 END) as pending_tasks,
        AVG(progress) as avg_progress,
        SUM(estimated_hours) as total_estimated_hours,
        SUM(CASE WHEN progress = 100 THEN actual_hours ELSE 0 END) as total_actual_hours,
        SUM(CASE WHEN progress = 100 THEN estimated_hours ELSE 0 END) as completed_estimated_hours
    FROM tasks 
    WHERE assignee_type = 'student'
";

$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Calculate percentages
$completion_rate = $stats['total_tasks'] > 0 ? 
    round(($stats['completed_tasks'] / $stats['total_tasks']) * 100, 1) : 0;
$time_efficiency = $stats['completed_estimated_hours'] > 0 ?
    round(($stats['total_actual_hours'] / $stats['completed_estimated_hours']) * 100, 1) : 0;
$avg_progress = round($stats['avg_progress'], 1);

// Get completed tasks with 100% progress
$completed_tasks_query = "
    SELECT 
        t.id,
        t.title,
        t.completed_at,
        t.actual_hours,
        t.created_at,
        t.updated_at,
        u.name as user_name
    FROM tasks t
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE t.progress = 100 
    AND t.assignee_type = 'student'
    ORDER BY COALESCE(t.completed_at, t.updated_at) DESC
    LIMIT 10
";
$completed_result = $conn->query($completed_tasks_query);
$completed_tasks = $completed_result ? $completed_result->fetch_all(MYSQLI_ASSOC) : [];

$conn->close();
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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
    /* Progress Page Specific Styles */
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
    }
    
    [data-theme="dark"] {
        --light: #1f2937;
        --border: #374151;
        --text: #f3f4f6;
        --text-light: #9ca3af;
        --dark: #111827;
    }
    
    .progress-page {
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
    
    .stat-icon.success {
        background: linear-gradient(135deg, #10b98120, #10b98110);
        color: var(--success);
    }
    
    .stat-icon.warning {
        background: linear-gradient(135deg, #f59e0b20, #f59e0b10);
        color: var(--warning);
    }
    
    .stat-icon.info {
        background: linear-gradient(135deg, #06b6d420, #06b6d410);
        color: var(--info);
    }
    
    .stat-icon.primary {
        background: linear-gradient(135deg, #3b82f620, #3b82f610);
        color: var(--primary);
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
    
    .progress-bar {
        height: 6px;
        background: var(--border);
        border-radius: 3px;
        overflow: hidden;
        margin-top: 0.5rem;
    }
    
    .progress-fill {
        height: 100%;
        border-radius: 3px;
        transition: width 0.3s ease;
    }
    
    .progress-fill.success { background: var(--success); }
    .progress-fill.warning { background: var(--warning); }
    .progress-fill.primary { background: var(--primary); }
    .progress-fill.info { background: var(--info); }
    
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
    
    .form-select, .form-input {
        width: 100%;
        padding: 0.625rem 0.875rem;
        border: 1px solid var(--border);
        border-radius: 8px;
        background: var(--light);
        color: var(--text);
        font-size: 0.875rem;
        transition: all 0.2s ease;
    }
    
    .form-select:focus, .form-input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px var(--primary-light);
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
    
    .btn-success {
        background: var(--success);
        color: white;
    }
    
    .btn-success:hover {
        background: #059669;
    }
    
    .tasks-table-container {
        background: var(--light);
        border: 1px solid var(--border);
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 2rem;
    }
    
    .table-header {
        padding: 1.5rem;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .table-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--text);
    }
    
    .tasks-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .tasks-table th {
        padding: 1rem 1.5rem;
        text-align: left;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-light);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1px solid var(--border);
        background: var(--light);
    }
    
    .tasks-table td {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--border);
        color: var(--text);
    }
    
    .tasks-table tr:last-child td {
        border-bottom: none;
    }
    
    .tasks-table tr:hover {
        background: rgba(59, 130, 246, 0.05);
    }
    
    .user-info {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .user-avatar {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        overflow: hidden;
        background: linear-gradient(135deg, var(--primary), #8b5cf6);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 0.875rem;
        flex-shrink: 0;
    }
    
    .user-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .user-details h4 {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--text);
        margin-bottom: 0.125rem;
    }
    
    .user-details p {
        font-size: 0.75rem;
        color: var(--text-light);
    }
    
    .task-title {
        font-weight: 600;
        color: var(--text);
        margin-bottom: 0.25rem;
        display: block;
    }
    
    .task-description {
        font-size: 0.875rem;
        color: var(--text-light);
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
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
    .priority-urgent { background: #fee2e2; color: #991b1b; }
    
    .progress-indicator {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .progress-circle {
        position: relative;
        width: 40px;
        height: 40px;
    }
    
    .circle-bg {
        fill: none;
        stroke: var(--border);
        stroke-width: 3;
    }
    
    .circle-progress {
        fill: none;
        stroke: var(--success);
        stroke-width: 3;
        stroke-linecap: round;
        transform: rotate(-90deg);
        transform-origin: 50% 50%;
        transition: stroke-dasharray 0.5s ease;
    }
    
    .progress-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text);
    }
    
    .actions-cell {
        display: flex;
        gap: 0.5rem;
    }
    
    .action-btn {
        width: 32px;
        height: 32px;
        border-radius: 6px;
        border: 1px solid var(--border);
        background: transparent;
        color: var(--text-light);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }
    
    .action-btn:hover {
        background: var(--border);
        color: var(--text);
    }
    
    .action-btn.primary {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }
    
    .action-btn.primary:hover {
        background: var(--primary-light);
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem 1.5rem;
        color: var(--text-light);
    }
    
    .empty-icon {
        width: 64px;
        height: 64px;
        margin: 0 auto 1rem;
        color: var(--border);
    }
    
    .empty-title {
        font-size: 1.125rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: var(--text);
    }
    
    .empty-description {
        font-size: 0.875rem;
        max-width: 400px;
        margin: 0 auto 1.5rem;
    }
    
    /* Completion Messages Styles */
    .completion-messages-container {
        background: var(--light);
        border: 1px solid var(--border);
        border-radius: 12px;
        margin-bottom: 2rem;
        overflow: hidden;
    }
    
    .completion-messages-header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .completion-messages-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--text);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .completion-badge {
        background: var(--success);
        color: white;
        padding: 0.25rem 0.75rem;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .completion-messages-body {
        padding: 1rem 1.5rem;
        max-height: 400px;
        overflow-y: auto;
    }
    
    .completion-message {
        background: white;
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        display: flex;
        align-items: flex-start;
        gap: 1rem;
        transition: all 0.2s ease;
    }
    
    [data-theme="dark"] .completion-message {
        background: #374151;
    }
    
    .completion-message:hover {
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        transform: translateY(-2px);
    }
    
    .completion-message:last-child {
        margin-bottom: 0;
    }
    
    .completion-icon-wrapper {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #10b981, #059669);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .completion-icon-wrapper i {
        color: white;
        width: 20px;
        height: 20px;
    }
    
    .completion-content {
        flex: 1;
    }
    
    .completion-task-title {
        font-size: 0.9375rem;
        font-weight: 600;
        color: var(--text);
        margin-bottom: 0.25rem;
    }
    
    .completion-student-name {
        font-size: 0.875rem;
        color: var(--text-light);
        margin-bottom: 0.5rem;
    }
    
    .completion-details {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        font-size: 0.8125rem;
        color: var(--text-light);
    }
    
    .completion-detail-item {
        display: flex;
        align-items: center;
        gap: 0.375rem;
    }
    
    .completion-detail-item i {
        width: 14px;
        height: 14px;
    }
    
    .completion-time-badge {
        background: #dbeafe;
        color: #1e40af;
        padding: 0.125rem 0.5rem;
        border-radius: 4px;
        font-weight: 500;
    }
    
    [data-theme="dark"] .completion-time-badge {
        background: #1e3a8a;
        color: #93c5fd;
    }
    
    .no-completions {
        text-align: center;
        padding: 2rem;
        color: var(--text-light);
    }
    
    .no-completions-icon {
        width: 48px;
        height: 48px;
        margin: 0 auto 0.75rem;
        color: var(--border);
    }
    
    .pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.5rem;
        border-top: 1px solid var(--border);
    }
    
    .pagination-info {
        font-size: 0.875rem;
        color: var(--text-light);
    }
    
    .pagination-controls {
        display: flex;
        gap: 0.5rem;
    }
    
    .page-btn {
        width: 36px;
        height: 36px;
        border-radius: 6px;
        border: 1px solid var(--border);
        background: transparent;
        color: var(--text);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    
    .page-btn:hover:not(:disabled) {
        background: var(--border);
    }
    
    .page-btn.active {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }
    
    .page-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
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
        .progress-page {
            padding: 1rem;
        }
        
        .tasks-table th,
        .tasks-table td {
            padding: 0.75rem 1rem;
        }
    }
    
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        /* Reset grid positioning on mobile */
        .stat-card:nth-child(4) {
            grid-column: 1;
            grid-row: auto;
        }
        
        .filters-grid {
            grid-template-columns: 1fr;
        }
        
        .filters-header {
            flex-direction: column;
            align-items: stretch;
            gap: 1rem;
        }
        
        .filter-actions {
            justify-content: space-between;
        }
        
        .tasks-table {
            display: block;
            overflow-x: auto;
            white-space: nowrap;
        }
        
        .table-header {
            flex-direction: column;
            align-items: stretch;
            gap: 1rem;
        }
        
        .pagination {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
        }
    }
    
    @media (max-width: 640px) {
        .page-title {
            font-size: 1.5rem;
        }
        
        .user-info {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
        
        .actions-cell {
            flex-direction: column;
        }
        
        .action-btn {
            width: 100%;
        }
        
        .completion-details {
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .completion-message {
            flex-direction: column;
        }
        
        .completion-icon-wrapper {
            align-self: flex-start;
        }
    }
    
    @media(max-width:1024px){
  .main-content-wrapper{ padding-top: 3rem !important }
}

    </style>
</head>
<body>
    <!-- Include sidebar -->
    <?php include __DIR__ . '/admin_sidebar.php'; ?>
    
    <div class="main-content-wrapper" id="mainContent">
        <main class="main-content">
            <div class="progress-page">
                <!-- Page Header -->
                <div class="page-header">
                    <h1 class="page-title">Progress Tracking</h1>
                    <p class="page-description">Monitor and track student task progress, completion rates, and performance metrics</p>
                </div>
                
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-value"><?php echo $stats['total_tasks'] ?? 0; ?></div>
                                <div class="stat-label">Total Tasks Assigned</div>
                            </div>
                            <div class="stat-icon primary">
                                <i data-lucide="clipboard-check"></i>
                            </div>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill primary" style="width: 100%"></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-value"><?php echo $completion_rate; ?>%</div>
                                <div class="stat-label">Completion Rate</div>
                            </div>
                            <div class="stat-icon success">
                                <i data-lucide="check-circle"></i>
                            </div>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill success" style="width: <?php echo $completion_rate; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-value"><?php echo $avg_progress; ?>%</div>
                                <div class="stat-label">Average Progress</div>
                            </div>
                            <div class="stat-icon info">
                                <i data-lucide="trending-up"></i>
                            </div>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill info" style="width: <?php echo $avg_progress; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-value"><?php echo $time_efficiency; ?>%</div>
                                <div class="stat-label">Time Efficiency</div>
                            </div>
                            <div class="stat-icon warning">
                                <i data-lucide="clock"></i>
                            </div>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill warning" style="width: <?php echo $time_efficiency; ?>%"></div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="filters-card">
                    <div class="filters-header">
                        <h3 class="filters-title">Filters & Search</h3>
                        <div class="filter-actions">
                            <a href="progress.php" class="btn btn-outline">
                                <i data-lucide="refresh-cw"></i>
                                Clear Filters
                            </a>
                            <button type="submit" form="filterForm" class="btn btn-primary">
                                <i data-lucide="filter"></i>
                                Apply Filters
                            </button>
                        </div>
                    </div>
                    
                    <form id="filterForm" method="GET" action="progress.php">
                        <div class="filters-grid">
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Student</label>
                                <select name="user_id" class="form-select">
                                    <option value="0">All Students</option>
                                    <?php foreach ($students as $student): ?>
                                        <option value="<?php echo $student['id']; ?>" 
                                            <?php echo $user_filter == $student['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($student['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">From Date</label>
                                <input type="date" name="date_from" class="form-input" 
                                       value="<?php echo htmlspecialchars($date_from); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">To Date</label>
                                <input type="date" name="date_to" class="form-input" 
                                       value="<?php echo htmlspecialchars($date_to); ?>">
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Completed Tasks Messages -->
                <?php if (!empty($completed_tasks)): ?>
                <div class="completion-messages-container">
                    <div class="completion-messages-header">
                        <h3 class="completion-messages-title">
                            <i data-lucide="check-circle-2"></i>
                            Recently Completed Tasks
                            <span class="completion-badge"><?php echo count($completed_tasks); ?></span>
                        </h3>
                    </div>
                    <div class="completion-messages-body">
                        <?php foreach ($completed_tasks as $task): 
                            // Use completed_at if available, otherwise use updated_at
                            $completion_date = !empty($task['completed_at']) ? $task['completed_at'] : $task['updated_at'];
                            
                            // Calculate completion time only if we have both dates
                            $time_taken = '';
                            if (!empty($task['completed_at'])) {
                                $created = new DateTime($task['created_at']);
                                $completed = new DateTime($task['completed_at']);
                                $interval = $created->diff($completed);
                                
                                // Format completion time
                                $days = $interval->days;
                                $hours = $interval->h;
                                $minutes = $interval->i;
                                
                                if ($days > 0) {
                                    $time_taken = $days . ' day' . ($days > 1 ? 's' : '');
                                    if ($hours > 0) {
                                        $time_taken .= ', ' . $hours . ' hour' . ($hours > 1 ? 's' : '');
                                    }
                                } elseif ($hours > 0) {
                                    $time_taken = $hours . ' hour' . ($hours > 1 ? 's' : '');
                                    if ($minutes > 0) {
                                        $time_taken .= ', ' . $minutes . ' minute' . ($minutes > 1 ? 's' : '');
                                    }
                                } else {
                                    $time_taken = $minutes . ' minute' . ($minutes > 1 ? 's' : '');
                                }
                            }
                            
                            // Format completed date/time
                            $completed_date = date('M j, Y', strtotime($completion_date));
                            $completed_time = date('g:i A', strtotime($completion_date));
                        ?>
                        <div class="completion-message">
                            <div class="completion-icon-wrapper">
                                <i data-lucide="trophy"></i>
                            </div>
                            <div class="completion-content">
                                <div class="completion-task-title"><?php echo htmlspecialchars($task['title']); ?></div>
                                <div class="completion-student-name">
                                    Completed by <?php echo htmlspecialchars($task['user_name']); ?>
                                </div>
                                <div class="completion-details">
                                    <div class="completion-detail-item">
                                        <i data-lucide="calendar"></i>
                                        <span><?php echo $completed_date; ?></span>
                                    </div>
                                    <div class="completion-detail-item">
                                        <i data-lucide="clock"></i>
                                        <span><?php echo $completed_time; ?></span>
                                    </div>
                                    <?php if ($task['actual_hours'] > 0): ?>
                                    <div class="completion-detail-item">
                                        <i data-lucide="hourglass"></i>
                                        <span class="completion-time-badge"><?php echo number_format($task['actual_hours'], 1); ?> hours worked</span>
                                    </div>
                                    <?php endif; ?>
                                    <?php if (!empty($time_taken)): ?>
                                    <div class="completion-detail-item">
                                        <i data-lucide="zap"></i>
                                        <span>Completed in <?php echo $time_taken; ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Tasks Table -->
                <div class="tasks-table-container">
                    <div class="table-header">
                        <h3 class="table-title">Task Progress</h3>
                        <div class="filter-actions">
                            <button class="btn btn-success" onclick="refreshProgress()">
                                <i data-lucide="refresh-cw"></i>
                                Refresh
                            </button>
                        </div>
                    </div>
                    
                    <?php if (empty($tasks)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i data-lucide="clipboard-x"></i>
                            </div>
                            <h4 class="empty-title">No tasks found</h4>
                            <p class="empty-description">
                                <?php echo empty($where_conditions) ? 
                                    'No tasks have been assigned yet.' : 
                                    'No tasks match your current filters.'; ?>
                            </p>
                            <?php if (!empty($where_conditions)): ?>
                                <a href="progress.php" class="btn btn-primary">
                                    <i data-lucide="filter"></i>
                                    Clear Filters
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <table class="tasks-table">
                            <thead>
                                <tr>
                                    <th>Task & Student</th>
                                    <th>Status</th>
                                    <th>Priority</th>
                                    <th>Progress</th>
                                    <th>Due Date</th>
                                    <th>Assigned By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tasks as $task): ?>
                                    <tr>
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar">
                                                    <?php if (!empty($task['profile_picture'])): ?>
                                                        <img src="/<?php echo htmlspecialchars($task['profile_picture']); ?>" 
                                                             alt="<?php echo htmlspecialchars($task['user_name']); ?>">
                                                    <?php else: ?>
                                                        <?php echo strtoupper(substr($task['user_name'], 0, 2)); ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="user-details">
                                                    <h4><?php echo htmlspecialchars($task['user_name']); ?></h4>
                                                    <p><?php echo htmlspecialchars($task['user_email']); ?></p>
                                                    <span class="task-title"><?php echo htmlspecialchars($task['title']); ?></span>
                                                    <?php if ($task['description']): ?>
                                                        <span class="task-description"><?php echo htmlspecialchars($task['description']); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $task['status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="priority-badge priority-<?php echo $task['priority']; ?>">
                                                <?php echo ucfirst($task['priority']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="progress-indicator">
                                                <div class="progress-circle">
                                                    <svg viewBox="0 0 40 40">
                                                        <circle class="circle-bg" cx="20" cy="20" r="16"></circle>
                                                        <circle class="circle-progress" cx="20" cy="20" r="16" 
                                                                stroke-dasharray="<?php echo ($task['progress'] * 100.53) / 100; ?> 100.53">
                                                        </circle>
                                                    </svg>
                                                    <div class="progress-text"><?php echo $task['progress']; ?>%</div>
                                                </div>
                                                <div>
                                                    <div style="font-size: 0.875rem; font-weight: 600;">
                                                        <?php echo $task['progress']; ?>%
                                                    </div>
                                                    <?php if ($task['estimated_hours'] > 0): ?>
                                                        <div style="font-size: 0.75rem; color: var(--text-light);">
                                                            <?php echo $task['actual_hours']; ?>/<?php echo $task['estimated_hours']; ?> hrs
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($task['due_date']): ?>
                                                <div style="font-weight: 600; color: var(--text);">
                                                    <?php echo date('M d, Y', strtotime($task['due_date'])); ?>
                                                </div>
                                                <?php 
                                                    $due_date = strtotime($task['due_date']);
                                                    $today = strtotime('today');
                                                    $days_left = ($due_date - $today) / (60 * 60 * 24);
                                                    
                                                    if ($task['status'] !== 'completed' && $days_left < 0) {
                                                        echo '<div style="font-size: 0.75rem; color: var(--danger);">Overdue</div>';
                                                    } elseif ($task['status'] !== 'completed' && $days_left <= 3) {
                                                        echo '<div style="font-size: 0.75rem; color: var(--warning);">Due soon</div>';
                                                    }
                                                ?>
                                            <?php else: ?>
                                                <span style="color: var(--text-light);">No due date</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($task['admin_name']): ?>
                                                <div style="font-weight: 600;"><?php echo htmlspecialchars($task['admin_name']); ?></div>
                                                <div style="font-size: 0.75rem; color: var(--text-light);">
                                                    <?php echo date('M d, Y', strtotime($task['created_at'])); ?>
                                                </div>
                                            <?php else: ?>
                                                <span style="color: var(--text-light);">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="actions-cell">
                                                <button class="action-btn" 
                                                        onclick="viewTask(<?php echo $task['id']; ?>)"
                                                        title="View Details">
                                                    <i data-lucide="eye"></i>
                                                </button>
                                                <button class="action-btn" 
                                                        onclick="updateProgress(<?php echo $task['id']; ?>, '<?php echo $task['user_name']; ?>')"
                                                        title="Update Progress">
                                                    <i data-lucide="edit"></i>
                                                </button>
                                                <button class="action-btn primary" 
                                                        onclick="sendReminder(<?php echo $task['id']; ?>, <?php echo $task['assignee_id']; ?>"
                                                        title="Send Reminder">
                                                    <i data-lucide="bell"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <!-- Pagination -->
                        <div class="pagination">
                            <div class="pagination-info">
                                Showing <?php echo count($tasks); ?> of <?php echo $stats['total_tasks']; ?> tasks
                            </div>
                            <div class="pagination-controls">
                                <button class="page-btn" disabled>
                                    <i data-lucide="chevron-left"></i>
                                </button>
                                <button class="page-btn active">1</button>
                                <button class="page-btn">
                                    <i data-lucide="chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
    // Initialize icons
    lucide.createIcons();
    
    // Initialize date pickers
    flatpickr('input[type="date"]', {
        dateFormat: 'Y-m-d',
        allowInput: true
    });
    
    // Function to view task details
    function viewTask(taskId) {
        window.location.href = '/admin/task/view-task.php?id=' + taskId;
    }
    
    // Function to update task progress
    function updateProgress(taskId, userName) {
        Swal.fire({
            title: 'Update Progress',
            html: `
                <div style="text-align: left;">
                    <p>Update progress for <strong>${userName}</strong></p>
                    <div style="margin: 20px 0;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Progress Percentage</label>
                        <input type="range" id="progressSlider" min="0" max="100" value="50" 
                               class="swal2-input" style="width: 100%; padding: 0;">
                        <div style="display: flex; justify-content: space-between; margin-top: 8px;">
                            <span>0%</span>
                            <span id="progressValue">50%</span>
                            <span>100%</span>
                        </div>
                    </div>
                    <div style="margin: 20px 0;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Actual Hours</label>
                        <input type="number" id="actualHours" class="swal2-input" placeholder="Enter actual hours" step="0.5" min="0">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Status</label>
                        <select id="statusSelect" class="swal2-input">
                            <option value="pending">Pending</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Update Progress',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                const progress = document.getElementById('progressSlider').value;
                const actualHours = document.getElementById('actualHours').value;
                const status = document.getElementById('statusSelect').value;
                
                return fetch('/admin/api/update-task.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        task_id: taskId,
                        progress: progress,
                        actual_hours: actualHours || null,
                        status: status
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(response.statusText);
                    }
                    return response.json();
                })
                .catch(error => {
                    Swal.showValidationMessage(`Request failed: ${error}`);
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire(
                    'Updated!',
                    'Task progress has been updated successfully.',
                    'success'
                ).then(() => {
                    location.reload();
                });
            }
        });
        
        // Update progress value display
        const slider = document.getElementById('progressSlider');
        const valueDisplay = document.getElementById('progressValue');
        
        slider.addEventListener('input', function() {
            valueDisplay.textContent = this.value + '%';
        });
    }
    
    // Function to send reminder
    function sendReminder(taskId, userId) {
        Swal.fire({
            title: 'Send Reminder',
            input: 'textarea',
            inputLabel: 'Reminder Message',
            inputPlaceholder: 'Type your reminder message here...',
            inputAttributes: {
                'aria-label': 'Type your reminder message here'
            },
            showCancelButton: true,
            confirmButtonText: 'Send Reminder',
            showLoaderOnConfirm: true,
            preConfirm: (message) => {
                return fetch('/admin/api/send-reminder.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        task_id: taskId,
                        user_id: userId,
                        message: message
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(response.statusText);
                    }
                    return response.json();
                })
                .catch(error => {
                    Swal.showValidationMessage(`Request failed: ${error}`);
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire(
                    'Reminder Sent!',
                    'The reminder has been sent successfully.',
                    'success'
                );
            }
        });
    }
    
    // Function to export progress data
    function exportProgress() {
        Swal.fire({
            title: 'Export Progress Data',
            text: 'Select export format:',
            showCancelButton: true,
            confirmButtonText: 'Export',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                return fetch('/admin/api/export-progress.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        status: '<?php echo $status_filter; ?>',
                        user_id: <?php echo $user_filter; ?>,
                        date_from: '<?php echo $date_from; ?>',
                        date_to: '<?php echo $date_to; ?>'
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(response.statusText);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Download the file
                        const link = document.createElement('a');
                        link.href = data.file_url;
                        link.download = 'progress-report-' + new Date().toISOString().split('T')[0] + '.' + data.format;
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                        return data;
                    } else {
                        throw new Error(data.message || 'Export failed');
                    }
                })
                .catch(error => {
                    Swal.showValidationMessage(`Export failed: ${error}`);
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire(
                    'Exported!',
                    'Progress report has been downloaded successfully.',
                    'success'
                );
            }
        });
    }
    
    // Function to refresh progress data
    function refreshProgress() {
        Swal.fire({
            title: 'Refreshing...',
            text: 'Please wait while we refresh the progress data.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
                setTimeout(() => {
                    location.reload();
                }, 1000);
            }
        });
    }
    
    // Update progress circles on load
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        const progressCircles = document.querySelectorAll('.circle-progress');
        progressCircles.forEach(circle => {
            const progress = parseFloat(circle.parentElement.parentElement.querySelector('.progress-text').textContent);
            const circumference = 2 * Math.PI * 16;
            const offset = circumference - (progress / 100) * circumference;
            circle.style.strokeDashoffset = offset;
        });
    });
    </script>
    
    <!-- SweetAlert2 for beautiful alerts -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
</body>
</html>