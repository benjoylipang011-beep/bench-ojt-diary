<?php
// manage-tasks.php - Modern Task Management Dashboard
require_once '../../includes/session.php';
requireAdmin();

$user_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';
$admin_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin';

// Database connection
require_once '../../config/database.php';
$conn = getDBConnection();

// Get task statistics
try {
    // Total Tasks
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks");
    $stmt->execute();
    $total_tasks = $stmt->get_result()->fetch_assoc()['count'];
    
    // Tasks by Status
    $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM tasks GROUP BY status");
    $stmt->execute();
    $status_counts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Pending Tasks
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks WHERE status = 'pending'");
    $stmt->execute();
    $pending_tasks = $stmt->get_result()->fetch_assoc()['count'];
    
    // In Progress Tasks
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks WHERE status = 'in_progress'");
    $stmt->execute();
    $in_progress_tasks = $stmt->get_result()->fetch_assoc()['count'];
    
    // Completed Tasks
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks WHERE status = 'completed'");
    $stmt->execute();
    $completed_tasks = $stmt->get_result()->fetch_assoc()['count'];
    
    // Overdue Tasks
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks WHERE status != 'completed' AND due_date < CURDATE()");
    $stmt->execute();
    $overdue_tasks = $stmt->get_result()->fetch_assoc()['count'];
    
    // Recent Tasks
    $stmt = $conn->prepare("
        SELECT t.*, u.name as assignee_name, a.name as assigned_by_name 
        FROM tasks t 
        LEFT JOIN users u ON t.assignee_id = u.id 
        LEFT JOIN admins a ON t.assigned_by = a.id 
        ORDER BY t.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $recent_tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // High Priority Tasks
    $stmt = $conn->prepare("
        SELECT t.*, u.name as assignee_name 
        FROM tasks t 
        LEFT JOIN users u ON t.assignee_id = u.id 
        WHERE t.priority IN ('high', 'urgent') AND t.status != 'completed'
        ORDER BY t.due_date ASC 
        LIMIT 5
    ");
    $stmt->execute();
    $high_priority_tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $conn->close();
    
} catch (Exception $e) {
    $total_tasks = 0;
    $pending_tasks = 0;
    $in_progress_tasks = 0;
    $completed_tasks = 0;
    $overdue_tasks = 0;
    $recent_tasks = [];
    $high_priority_tasks = [];
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $user_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Management - Bench OJT Journey</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="../assets/css/admin-main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/icon" href="../../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    
    <style>
        /* Task Management Specific Styles */
        .task-management-container {
            padding: 1.5rem;
            max-width: 100%;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .header-content h1 {
            font-size: 1.875rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .header-content p {
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .header-actions {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .btn-primary, .btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 500;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all var(--transition-fast);
            white-space: nowrap;
        }

        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            box-shadow: var(--shadow-sm);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-secondary {
            background: var(--bg-card);
            color: var(--text-primary);
            border: 1px solid var(--border-light);
        }

        .btn-secondary:hover {
            background: var(--bg-tertiary);
        }

        /* Task Overview Cards */
        .task-overview-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.25rem;
            margin-bottom: 2rem;
        }

        .overview-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            border: 1px solid var(--border-light);
            transition: all var(--transition-fast);
        }

        .overview-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .card-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .overview-card.total .card-icon {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .overview-card.pending .card-icon {
            background: var(--gradient-warning);
            color: white;
        }

        .overview-card.in-progress .card-icon {
            background: var(--gradient-secondary);
            color: white;
        }

        .overview-card.completed .card-icon {
            background: var(--gradient-success);
            color: white;
        }

        .overview-card.overdue .card-icon {
            background: var(--gradient-danger);
            color: white;
        }

        .card-stats {
            text-align: right;
        }

        .card-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1;
            margin-bottom: 0.25rem;
        }

        .card-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
            font-weight: 500;
        }

        /* Search Bar */
        .task-search {
            margin-bottom: 1.5rem;
        }

        .search-bar {
            position: relative;
            background: var(--bg-card);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            padding: 0 1rem;
            gap: 0.75rem;
            transition: all var(--transition-fast);
        }

        .search-bar:focus-within {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }

        .search-icon {
            color: var(--text-secondary);
            font-size: 1rem;
        }

        .search-input {
            flex: 1;
            border: none;
            outline: none;
            background: transparent;
            color: var(--text-primary);
            font-size: 0.95rem;
            padding: 0.85rem 0;
            font-family: var(--font-sans);
        }

        .search-input::placeholder {
            color: var(--text-secondary);
        }

        .search-clear-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border: none;
            border-radius: 50%;
            background: var(--bg-tertiary);
            color: var(--text-secondary);
            cursor: pointer;
            font-size: 0.75rem;
            transition: all var(--transition-fast);
        }

        .search-clear-btn:hover {
            background: var(--bg-secondary);
            color: var(--text-primary);
        }

        /* Tasks Table */
        .task-table-container {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-light);
            overflow: hidden;
        }

        .task-table {
            width: 100%;
            border-collapse: collapse;
        }

        .task-table thead {
            background: var(--bg-secondary);
            border-bottom: 2px solid var(--border-light);
        }

        .task-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.875rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .task-table tbody tr {
            border-bottom: 1px solid var(--border-light);
            transition: all var(--transition-fast);
        }

        .task-table tbody tr:hover {
            background: var(--bg-secondary);
        }

        .task-table td {
            padding: 1rem;
            color: var(--text-primary);
            font-size: 0.9rem;
        }

        /* Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.375rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-badge.pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-badge.in-progress {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-badge.completed {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.overdue {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Priority Badges */
        .priority-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.625rem;
            border-radius: var(--radius-sm);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .priority-badge.low {
            background: #e0f2fe;
            color: #075985;
        }

        .priority-badge.medium {
            background: #fef3c7;
            color: #92400e;
        }

        .priority-badge.high {
            background: #fed7aa;
            color: #9a3412;
        }

        .priority-badge.urgent {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border: none;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition-fast);
            font-size: 0.875rem;
        }

        .action-btn.view {
            background: #dbeafe;
            color: #1e40af;
        }

        .action-btn.view:hover {
            background: #bfdbfe;
        }

        .action-btn.edit {
            background: #fef3c7;
            color: #92400e;
        }

        .action-btn.edit:hover {
            background: #fde68a;
        }

        .action-btn.delete {
            background: #fee2e2;
            color: #991b1b;
        }

        .action-btn.delete:hover {
            background: #fecaca;
        }

        /* Accepted Badge */
        .accepted-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .accepted-badge.accepted {
            background: #d1fae5;
            color: #065f46;
        }

        .accepted-badge.rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .accepted-badge.pending {
            background: #fef3c7;
            color: #92400e;
        }

        .accepted-date {
            display: block;
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-top: 3px;
            font-weight: 400;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 1.5rem;
            color: var(--text-secondary);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .empty-state h3 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }

        .empty-state p {
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
        }

        /* Mobile Header */
        .mobile-header {
            display: none;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            background: var(--bg-card);
            border-bottom: 1px solid var(--border-light);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .mobile-header-title h1 {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .mobile-header-actions {
            display: flex;
            gap: 0.5rem;
        }

        .notifications-btn {
            position: relative;
            width: 40px;
            height: 40px;
            border: none;
            border-radius: var(--radius-md);
            background: var(--bg-secondary);
            color: var(--text-primary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-fast);
        }

        .notifications-btn:hover {
            background: var(--bg-tertiary);
        }

        .notification-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            background: var(--danger);
            color: white;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: var(--radius-full);
            min-width: 18px;
            text-align: center;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .mobile-header {
                display: flex;
            }

            .task-management-container {
                padding: 1rem;
            }

            .page-header {
                flex-direction: column;
                align-items: stretch;
            }

            .header-content h1 {
                font-size: 1.5rem;
            }

            .header-actions {
                width: 100%;
            }

            .header-actions button {
                flex: 1;
            }

            .task-overview-cards {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.875rem;
            }

            .overview-card {
                padding: 1rem;
            }

            .card-icon {
                width: 40px;
                height: 40px;
                font-size: 1.25rem;
            }

            .card-value {
                font-size: 1.5rem;
            }

            /* Hide table, show cards on mobile */
            .task-table-container {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .task-overview-cards {
                grid-template-columns: 1fr;
            }
        }

        /* Delete Modal Styles */
        .delete-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.2s ease;
        }

        .delete-modal-overlay.active {
            display: flex;
        }

        .delete-modal-content {
            background: var(--bg-card);
            border-radius: var(--radius-xl);
            max-width: 420px;
            width: 90%;
            box-shadow: var(--shadow-2xl);
            animation: slideUp 0.3s ease;
            overflow: hidden;
        }

        .delete-modal-header {
            padding: 2rem 1.5rem 1rem;
            text-align: center;
        }

        .delete-icon-circle {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            border-radius: 50%;
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: #dc2626;
            animation: pulse 2s infinite;
        }

        .delete-modal-body {
            padding: 0 1.5rem 1.5rem;
            text-align: center;
        }

        .delete-modal-body h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.75rem;
        }

        .delete-modal-body p {
            color: var(--text-secondary);
            line-height: 1.5;
        }

        .delete-modal-footer {
            display: flex;
            gap: 0.75rem;
            padding: 1.5rem;
            background: var(--bg-secondary);
            border-top: 1px solid var(--border-light);
        }

        .delete-modal-footer .btn-cancel,
        .delete-modal-footer .btn-danger {
            flex: 1;
            padding: 0.75rem 1.5rem;
            font-size: 0.95rem;
            font-weight: 500;
            border: none;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all var(--transition-fast);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .delete-modal-footer .btn-cancel {
            background: var(--bg-card);
            color: var(--text-primary);
            border: 1px solid var(--border-light);
        }

        .delete-modal-footer .btn-cancel:hover {
            background: var(--bg-tertiary);
        }

        .delete-modal-footer .btn-danger {
            background: var(--danger);
            color: white;
        }

        .delete-modal-footer .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from {
                transform: translateY(20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }
    </style>
</head>
<body data-theme="<?php echo $user_theme; ?>">
    <div class="admin-container">
        <?php include '../admin_sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content-wrapper" id="mainContent">
            <!-- Mobile Header -->
            <div class="mobile-header">
                <div class="mobile-header-title">
                    <h1>Task Management</h1>
                </div>
                <div class="mobile-header-actions">
                    <button class="notifications-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?php echo $pending_tasks; ?></span>
                    </button>
                </div>
            </div>
            
            <!-- Task Management Container -->
            <div class="task-management-container">
                <!-- Page Header -->
                <div class="page-header">
                    <div class="header-content">
                        <h1>Task Management</h1>
                        <p>Manage and track all OJT tasks and assignments</p>
                    </div>
                    <div class="header-actions">
                        <button class="btn-primary" onclick="window.location.href='assign-task.php'">
                            <i class="fas fa-plus"></i>
                            Assign New Task
                        </button>
                        <button class="btn-secondary" id="bulkDeleteBtn" onclick="confirmBulkDelete()" style="display: none; background: var(--danger); color: white; border: none;">
                            <i class="fas fa-trash-alt"></i>
                            <span>Delete (0)</span>
                        </button>
                    </div>
                </div>
                
                <!-- Task Overview Cards -->
                <div class="task-overview-cards">
                    <div class="overview-card total">
                        <div class="card-content">
                            <div class="card-icon">
                                <i class="fas fa-tasks"></i>
                            </div>
                            <div class="card-stats">
                                <div class="card-value"><?php echo $total_tasks; ?></div>
                                <div class="card-label">Total Tasks</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="overview-card pending">
                        <div class="card-content">
                            <div class="card-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="card-stats">
                                <div class="card-value"><?php echo $pending_tasks; ?></div>
                                <div class="card-label">Pending</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="overview-card in-progress">
                        <div class="card-content">
                            <div class="card-icon">
                                <i class="fas fa-spinner"></i>
                            </div>
                            <div class="card-stats">
                                <div class="card-value"><?php echo $in_progress_tasks; ?></div>
                                <div class="card-label">In Progress</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="overview-card completed">
                        <div class="card-content">
                            <div class="card-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="card-stats">
                                <div class="card-value"><?php echo $completed_tasks; ?></div>
                                <div class="card-label">Completed</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="overview-card overdue">
                        <div class="card-content">
                            <div class="card-icon">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="card-stats">
                                <div class="card-value"><?php echo $overdue_tasks; ?></div>
                                <div class="card-label">Overdue</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Search Bar -->
                <div class="task-search">
                    <div class="search-bar">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" id="taskSearchInput" class="search-input" placeholder="Search tasks by title, assignee, status..." oninput="searchTasks()">
                        <button class="search-clear-btn" id="searchClearBtn" onclick="clearSearch()" style="display: none;">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Tasks Table -->
                <div class="task-table-container" id="tableView">
                    <table class="task-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;">
                                    <input type="checkbox" id="selectAll" onchange="toggleSelectAll()" title="Select All">
                                </th>
                                <th>Task</th>
                                <th>Assignee</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Due Date</th>
                                <th>Accepted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="taskTableBody">
                            <?php if (empty($recent_tasks)): ?>
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <i class="fas fa-inbox"></i>
                                            <h3>No Tasks Found</h3>
                                            <p>Get started by assigning your first task</p>
                                            <button class="btn-primary" onclick="window.location.href='assign-task.php'">
                                                <i class="fas fa-plus"></i>
                                                Assign Task
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_tasks as $task): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="task-checkbox" value="<?php echo $task['id']; ?>" onchange="updateBulkDeleteButton()">
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($task['title']); ?></strong>
                                            <?php if ($task['description']): ?>
                                                <br><small style="color: var(--text-secondary);"><?php echo htmlspecialchars(substr($task['description'], 0, 50)) . (strlen($task['description']) > 50 ? '...' : ''); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($task['assignee_name'] ?? 'Unassigned'); ?></td>
                                        <td>
                                            <span class="priority-badge <?php echo $task['priority']; ?>">
                                                <?php echo ucfirst($task['priority']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo $task['status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            $due_date = new DateTime($task['due_date']);
                                            echo $due_date->format('M d, Y'); 
                                            ?>
                                        </td>
                                        <td>
                                            <?php if ($task['accepted_status'] == 'accepted'): ?>
                                                <span class="accepted-badge accepted">
                                                    <i class="fas fa-check"></i> Accepted
                                                </span>
                                            <?php elseif ($task['accepted_status'] == 'rejected'): ?>
                                                <span class="accepted-badge rejected">
                                                    <i class="fas fa-times"></i> Rejected
                                                </span>
                                            <?php else: ?>
                                                <span class="accepted-badge pending">
                                                    <i class="fas fa-clock"></i> Pending
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="action-btn view" onclick="viewTask(<?php echo $task['id']; ?>)" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="action-btn edit" onclick="editTask(<?php echo $task['id']; ?>)" title="Edit Task">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="action-btn delete" onclick="confirmDelete(<?php echo $task['id']; ?>)" title="Delete Task">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="delete-modal-overlay" id="deleteModal">
        <div class="delete-modal-content">
            <div class="delete-modal-header">
                <div class="delete-icon-circle">
                    <i class="fas fa-trash-alt"></i>
                </div>
            </div>
            <div class="delete-modal-body">
                <h2>Delete Task?</h2>
                <p>Are you sure you want to delete this task? This action cannot be undone.</p>
            </div>
            <div class="delete-modal-footer">
                <button class="btn-cancel" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i>
                    Cancel
                </button>
                <button class="btn-danger" onclick="deleteTask()">
                    <i class="fas fa-trash"></i>
                    Delete
                </button>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        let taskToDelete = null;

        // Search functionality
        function searchTasks() {
            const input = document.getElementById('taskSearchInput');
            const filter = input.value.toLowerCase();
            const clearBtn = document.getElementById('searchClearBtn');
            const tbody = document.getElementById('taskTableBody');
            const rows = tbody.getElementsByTagName('tr');

            // Show/hide clear button
            clearBtn.style.display = filter ? 'flex' : 'none';

            // Filter rows
            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const text = row.textContent || row.innerText;
                
                if (text.toLowerCase().indexOf(filter) > -1) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        }

        function clearSearch() {
            document.getElementById('taskSearchInput').value = '';
            document.getElementById('searchClearBtn').style.display = 'none';
            searchTasks();
        }

        // View task
        function viewTask(taskId) {
            window.location.href = `view-task.php?id=${taskId}`;
        }

        // Edit task
        function editTask(taskId) {
            window.location.href = `edit-task.php?id=${taskId}`;
        }

        // Delete confirmation
        function confirmDelete(taskId) {
            taskToDelete = taskId;
            document.getElementById('deleteModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
            document.body.style.overflow = '';
            taskToDelete = null;
        }

        function deleteTask() {
            if (taskToDelete) {
                // Send delete request
                fetch(`../api/delete-task.php?id=${taskToDelete}`, {
                    method: 'GET'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        closeDeleteModal();
                        // Refresh page to update counts
                        location.reload();
                    } else {
                        alert('Error deleting task: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error deleting task');
                });
            }
        }
        
        // Bulk delete functions
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.task-checkbox');
            checkboxes.forEach(cb => cb.checked = selectAll.checked);
            updateBulkDeleteButton();
        }
        
        function updateBulkDeleteButton() {
            const checkboxes = document.querySelectorAll('.task-checkbox:checked');
            const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
            if (checkboxes.length > 0) {
                bulkDeleteBtn.style.display = 'inline-flex';
                bulkDeleteBtn.querySelector('span').textContent = `Delete (${checkboxes.length})`;
            } else {
                bulkDeleteBtn.style.display = 'none';
            }
        }
        
        function confirmBulkDelete() {
            const checkboxes = document.querySelectorAll('.task-checkbox:checked');
            if (checkboxes.length === 0) {
                alert('Please select at least one task to delete');
                return;
            }
            
            const count = checkboxes.length;
            if (confirm(`Are you sure you want to delete ${count} task(s)? This action cannot be undone.`)) {
                const taskIds = Array.from(checkboxes).map(cb => cb.value);
                bulkDeleteTasks(taskIds);
            }
        }
        
        function bulkDeleteTasks(taskIds) {
            let completed = 0;
            let failed = 0;
            
            Promise.all(taskIds.map(id => 
                fetch(`../api/delete-task.php?id=${id}`, {
                    method: 'GET'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        completed++;
                    } else {
                        failed++;
                    }
                })
                .catch(error => {
                    console.error('Error deleting task:', id, error);
                    failed++;
                })
            ))
            .then(() => {
                if (failed > 0) {
                    alert(`Deleted ${completed} task(s). Failed to delete ${failed} task(s).`);
                } else {
                    alert(`Successfully deleted ${completed} task(s)`);
                }
                location.reload();
            });
        }

        // View toggle (placeholder)

        // Close modal on escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeDeleteModal();
            }
        });

        // Close modal on outside click
        document.getElementById('deleteModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeDeleteModal();
            }
        });
    </script>
</body>
</html>