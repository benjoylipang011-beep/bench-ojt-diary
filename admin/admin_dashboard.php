<?php

require_once '../includes/session.php';
requireAdmin();

$user_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';
$admin_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;


require_once '../config/database.php';
$conn = getDBConnection();


$total_users = 0;
$active_users = 0;
$total_entries = 0;
$pending_entries = 0;
$recent_activities = [];
$recent_users = [];


$total_tasks = 0;
$accepted_tasks = 0;
$rejected_tasks = 0;
$pending_task_responses = 0;
$acceptance_rate = 0;
$overdue_task_responses = 0;

try {
 
    if ($result = $conn->query("SELECT COUNT(*) as count FROM users")) {
        $total_users = $result->fetch_assoc()['count'] ?? 0;
    }
    
 
    $active_users = 0;
    if ($result = $conn->query("SELECT COUNT(DISTINCT user_id) as count FROM attendance WHERE check_in >= DATE_SUB(NOW(), INTERVAL 30 DAY)")) {
        $active_users = $result->fetch_assoc()['count'] ?? 0;
    }
    if ($active_users == 0) {
        if ($result = $conn->query("SELECT COUNT(DISTINCT user_id) as count FROM ojt_entries WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND status != 'deleted'")) {
            $active_users = $result->fetch_assoc()['count'] ?? 0;
        }
    }
    

    if ($result = $conn->query("SELECT COUNT(*) as count FROM ojt_entries WHERE status != 'deleted'")) {
        $total_entries = $result->fetch_assoc()['count'] ?? 0;
    }
    
    
    if ($result = $conn->query("SELECT COUNT(*) as count FROM ojt_entries WHERE status = 'pending'")) {
        $pending_entries = $result->fetch_assoc()['count'] ?? 0;
    }
    
   
    if ($stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_tasks,
            SUM(CASE WHEN accepted_status = 'accepted' THEN 1 ELSE 0 END) as accepted,
            SUM(CASE WHEN accepted_status = 'rejected' THEN 1 ELSE 0 END) as rejected,
            SUM(CASE WHEN accepted_status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN accepted_status = 'pending' AND TIMESTAMPDIFF(HOUR, created_at, NOW()) > 48 THEN 1 ELSE 0 END) as overdue
        FROM tasks
        WHERE assigned_by = ?
    ")) {
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $task_stats = $result->fetch_assoc();
        $stmt->close();
        
        $total_tasks = $task_stats['total_tasks'] ?? 0;
        $accepted_tasks = $task_stats['accepted'] ?? 0;
        $rejected_tasks = $task_stats['rejected'] ?? 0;
        $pending_task_responses = $task_stats['pending'] ?? 0;
        $overdue_task_responses = $task_stats['overdue'] ?? 0;
        
        if ($total_tasks > 0) {
            $acceptance_rate = round(($accepted_tasks / $total_tasks) * 100, 1);
        }
    }
    
  
    $recent_activities = [];
    
   
    if ($result = $conn->query("
        SELECT 
            t.id,
            t.title,
            t.accepted_status,
            t.accepted_at,
            t.created_at,
            u.name as user_name,
            u.email as user_email,
            'task' as type
        FROM tasks t
        LEFT JOIN users u ON t.assignee_id = u.id
        WHERE t.assigned_by = $admin_id 
        AND t.accepted_status IN ('accepted', 'rejected')
        AND t.accepted_at IS NOT NULL
        ORDER BY t.accepted_at DESC 
        LIMIT 10
    ")) {
        while ($row = $result->fetch_assoc()) {
            $action = $row['accepted_status'] == 'accepted' ? 'accepted task' : 'rejected task';
            $icon = $row['accepted_status'] == 'accepted' ? 'fa-check-circle' : 'fa-times-circle';
            $recent_activities[] = [
                'user_name' => $row['user_name'] ?? 'Unknown',
                'action' => $action,
                'description' => $row['title'],
                'created_at' => $row['accepted_at'],
                'icon' => $icon,
                'type' => 'task'
            ];
        }
    }
    
   
    if ($result = $conn->query("
        SELECT 
            t.id,
            t.title,
            t.created_at,
            u.name as user_name,
            TIMESTAMPDIFF(HOUR, t.created_at, NOW()) as hours_pending
        FROM tasks t
        LEFT JOIN users u ON t.assignee_id = u.id
        WHERE t.assigned_by = $admin_id 
        AND t.accepted_status = 'pending'
        ORDER BY t.created_at DESC 
        LIMIT 5
    ")) {
        while ($row = $result->fetch_assoc()) {
            $hours = $row['hours_pending'] ?? 0;
            $status = $hours > 48 ? 'overdue' : 'pending';
            $recent_activities[] = [
                'user_name' => $row['user_name'] ?? 'Unknown',
                'action' => 'pending task response',
                'description' => $row['title'] . ' (' . $status . ')',
                'created_at' => $row['created_at'],
                'icon' => 'fa-clock',
                'type' => 'pending_task'
            ];
        }
    }
    

    // User login & logout activity from users table
    if ($result = $conn->query("
        SELECT name, last_login, last_logout
        FROM users
        WHERE last_login IS NOT NULL OR last_logout IS NOT NULL
        ORDER BY GREATEST(
            COALESCE(last_login, '1970-01-01'),
            COALESCE(last_logout, '1970-01-01')
        ) DESC
        LIMIT 15
    ")) {
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['last_login'])) {
                $recent_activities[] = [
                    'user_name'   => $row['name'],
                    'action'      => 'logged in',
                    'description' => date('l, F j, Y \a\t g:i A', strtotime($row['last_login'])),
                    'created_at'  => $row['last_login'],
                    'icon'        => 'fas fa-right-to-bracket',
                    'type'        => 'login'
                ];
            }
            if (!empty($row['last_logout'])) {
                $recent_activities[] = [
                    'user_name'   => $row['name'],
                    'action'      => 'logged out',
                    'description' => date('l, F j, Y \a\t g:i A', strtotime($row['last_logout'])),
                    'created_at'  => $row['last_logout'],
                    'icon'        => 'fas fa-right-from-bracket',
                    'type'        => 'logout'
                ];
            }
        }
    }

    usort($recent_activities, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    

    $recent_activities = array_slice($recent_activities, 0, 10);
    
  
    if ($result = $conn->query("
        SELECT name, email, created_at, student_id, department 
        FROM users 
        ORDER BY created_at DESC 
        LIMIT 5
    ")) {
        $recent_users = $result->fetch_all(MYSQLI_ASSOC) ?? [];
    }
    
} catch (Exception $e) {
    error_log("Dashboard Error: " . $e->getMessage());
}

$conn->close();

$stats = [
    'total_users' => $total_users,
    'active_users' => $active_users,
    'total_entries' => $total_entries,
    'pending_entries' => $pending_entries,
    'total_tasks' => $total_tasks,
    'accepted_tasks' => $accepted_tasks,
    'rejected_tasks' => $rejected_tasks,
    'pending_task_responses' => $pending_task_responses,
    'overdue_task_responses' => $overdue_task_responses,
    'acceptance_rate' => $acceptance_rate
];

function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;
    
    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }
    
    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $user_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Bench OJT Journey</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="assets/css/admin-sidebar.css">
    <link rel="stylesheet" href="assets/css/admin-main.css">
    <style>
        .activity-icon.login {
            background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            font-size: 16px;
            flex-shrink: 0;
        }
        .activity-icon.logout {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            font-size: 16px;
            flex-shrink: 0;
        }
        .activity-icon.login i,
        .activity-icon.logout i {
            color: #fff !important;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'admin_sidebar.php'; ?>
        <div class="main-content-wrapper">
            <div class="mobile-header">
                <div class="mobile-header-title">
                    <h1>Dashboard</h1>
                </div>
                <div class="mobile-header-actions">
                    <button class="notifications-btn" onclick="toggleNotifications()">
                        <i data-lucide="bell"></i>
                        <span class="notification-badge">3</span>
                    </button>
                </div>
            </div>

            <div class="dashboard-container">

                <div class="welcome-section">
                    <div class="welcome-content">
                        <h1 class="welcome-title">Welcome back, <?php echo htmlspecialchars($admin_name); ?>!</h1>
                        <p class="welcome-subtitle">Here's what's happening with your OJT system today</p>
                        <div class="welcome-stats">
                            <div class="stat-pill">
                                <i data-lucide="users"></i>
                                <span><?php echo $stats['total_users']; ?> Total Users</span>
                            </div>
                            <div class="stat-pill">
                                <i data-lucide="trending-up"></i>
                                <span><?php echo $stats['active_users']; ?> Active</span>
                            </div>
                            <div class="stat-pill">
                                <i data-lucide="clipboard-check"></i>
                                <span><?php echo $stats['total_tasks']; ?> Tasks</span>
                            </div>
                        </div>
                    </div>
                    <div class="welcome-actions">
                        <a href="task/assign-task.php" class="btn-primary">
                            <i data-lucide="plus"></i>
                            Assign New Task
                        </a>
                        <a href="reports/index.php" class="btn-secondary">
                            <i data-lucide="bar-chart-2"></i>
                            View Reports
                        </a>
                    </div>
                </div>

              
                <div class="stats-grid">
                   
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-primary);">
                            <i data-lucide="users"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-title">Total Users</div>
                            <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                            <div class="stat-change positive">
                                <i data-lucide="trending-up"></i>
                                <span><?php echo $stats['active_users']; ?> active</span>
                            </div>
                        </div>
                    </div>

            
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-success);">
                            <i data-lucide="user-check"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-title">Active Users (30 days)</div>
                            <div class="stat-value"><?php echo $stats['active_users']; ?></div>
                            <div class="stat-change positive">
                                <i data-lucide="trending-up"></i>
                                <span><?php echo $stats['active_users'] > 0 ? round(($stats['active_users'] / max($stats['total_users'], 1)) * 100, 1) : 0; ?>% of total</span>
                            </div>
                        </div>
                    </div>

          
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-secondary);">
                            <i data-lucide="file-text"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-title">Total Entries</div>
                            <div class="stat-value"><?php echo $stats['total_entries']; ?></div>
                            <div class="stat-change neutral">
                                <i data-lucide="clock"></i>
                                <span><?php echo $stats['pending_entries']; ?> pending</span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-warning);">
                            <i data-lucide="target"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-title">Task Acceptance Rate</div>
                            <div class="stat-value"><?php echo $stats['acceptance_rate']; ?>%</div>
                            <div class="stat-change <?php echo $stats['acceptance_rate'] >= 70 ? 'positive' : 'negative'; ?>">
                                <i data-lucide="<?php echo $stats['acceptance_rate'] >= 70 ? 'trending-up' : 'trending-down'; ?>"></i>
                                <span><?php echo $stats['accepted_tasks']; ?>/<?php echo $stats['total_tasks']; ?> accepted</span>
                            </div>
                        </div>
                    </div>

                
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-primary);">
                            <i data-lucide="clipboard-list"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-title">Total Tasks</div>
                            <div class="stat-value"><?php echo $stats['total_tasks']; ?></div>
                            <div class="stat-change neutral">
                                <i data-lucide="clock"></i>
                                <span><?php echo $stats['pending_task_responses']; ?> pending responses</span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-danger);">
                            <i data-lucide="alert-circle"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-title">Overdue Responses</div>
                            <div class="stat-value"><?php echo $stats['overdue_task_responses']; ?></div>
                            <div class="stat-change <?php echo $stats['overdue_task_responses'] > 0 ? 'negative' : 'neutral'; ?>">
                                <i data-lucide="<?php echo $stats['overdue_task_responses'] > 0 ? 'alert-triangle' : 'check-circle'; ?>"></i>
                                <span><?php echo $stats['overdue_task_responses'] > 0 ? 'Needs attention' : 'All on track'; ?></span>
                            </div>
                        </div>
                    </div>
                </div>

            
                <div class="analytics-section">
                  
                    <div class="chart-card">
                        <div class="chart-header">
                            <div>
                                <h3>Activity Overview</h3>
                                <p>Track daily OJT entries and task assignments</p>
                            </div>
                            <select id="activityPeriod" class="chart-select">
                                <option value="7d">Last 7 days</option>
                                <option value="30d" selected>Last 30 days</option>
                                <option value="90d">Last 90 days</option>
                            </select>
                        </div>
                        <div class="chart-container">
                            <canvas id="activityChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-card">
                        <div class="chart-header">
                            <div>
                                <h3>Task Responses</h3>
                                <p>Distribution of task acceptance status</p>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="taskAcceptanceChart"></canvas>
                        </div>
                        <div class="task-stats-summary">
                            <div class="task-stat">
                                <div class="task-stat-label">
                                    <span class="task-stat-dot accepted"></span>
                                    Accepted
                                </div>
                                <div class="task-stat-value"><?php echo $stats['accepted_tasks']; ?></div>
                            </div>
                            <div class="task-stat">
                                <div class="task-stat-label">
                                    <span class="task-stat-dot rejected"></span>
                                    Rejected
                                </div>
                                <div class="task-stat-value"><?php echo $stats['rejected_tasks']; ?></div>
                            </div>
                            <div class="task-stat">
                                <div class="task-stat-label">
                                    <span class="task-stat-dot pending"></span>
                                    Pending
                                </div>
                                <div class="task-stat-value"><?php echo $stats['pending_task_responses']; ?></div>
                            </div>
                        </div>
                    </div>
                </div>

               
                <div class="dashboard-grid">
                    
                    <div class="activity-card">
                        <h3 class="activity-card-header">Recent Activities</h3>
                        <?php if (empty($recent_activities)): ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <p>No recent activities</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_activities as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-icon <?php 
                                        if ($activity['type'] === 'login') echo 'login';
                                        elseif ($activity['type'] === 'logout') echo 'logout';
                                        elseif (strpos($activity['icon'], 'check') !== false) echo 'accepted';
                                        elseif (strpos($activity['icon'], 'times') !== false) echo 'rejected';
                                        else echo 'pending';
                                    ?>">
                                        <i class="<?php echo htmlspecialchars($activity['icon']); ?>"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-user"><?php echo htmlspecialchars($activity['user_name']); ?></div>
                                        <div class="activity-action">
                                            <?php echo htmlspecialchars($activity['action']); ?>: 
                                            <strong><?php echo htmlspecialchars($activity['description']); ?></strong>
                                        </div>
                                        <div class="activity-time"><?php echo time_elapsed_string($activity['created_at']); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

              
                    <div class="activity-card">
                        <h3 class="activity-card-header">Recent Users</h3>
                        <?php if (empty($recent_users)): ?>
                            <div class="empty-state">
                                <i class="fas fa-users"></i>
                                <p>No recent users</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_users as $user): ?>
                                <div class="user-item">
                                    <div class="user-avatar">
                                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                    </div>
                                    <div class="user-info">
                                        <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                                        <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    let taskAcceptanceChart = null;
    let activityChart = null;
    let activityPeriodDays = 30;

    function initTaskAcceptanceChart() {
        const ctx = document.getElementById('taskAcceptanceChart');
        if (!ctx) return;

        taskAcceptanceChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Accepted', 'Rejected', 'Pending'],
                datasets: [{
                    data: [
                        <?php echo $stats['accepted_tasks']; ?>,
                        <?php echo $stats['rejected_tasks']; ?>,
                        <?php echo $stats['pending_task_responses']; ?>
                    ],
                    backgroundColor: [
                        'rgba(16, 185, 129, 0.8)',
                        'rgba(239, 68, 68, 0.8)',
                        'rgba(245, 158, 11, 0.8)'
                    ],
                    borderColor: [
                        'rgba(16, 185, 129, 1)',
                        'rgba(239, 68, 68, 1)',
                        'rgba(245, 158, 11, 1)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true
                        }
                    }
                }
            }
        });
    }

    function buildDateRange(days) {
        const labels = [], dates = [];
        const dayNames = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
        for (let i = days - 1; i >= 0; i--) {
            const d = new Date();
            d.setDate(d.getDate() - i);
            dates.push(d.toISOString().split('T')[0]);
            labels.push(dayNames[d.getDay()] + ' ' + d.getDate());
        }
        return { labels, dates };
    }

    async function fetchActivityData(days) {
        const { labels, dates } = buildDateRange(days);
        const startDate = dates[0];

        try {
            const [ojt, tasks] = await Promise.all([
                fetch('get_activity_data.php?type=ojt&start=' + startDate + '&days=' + days)
                    .then(r => r.ok ? r.json() : {}).catch(() => ({})),
                fetch('get_activity_data.php?type=tasks&start=' + startDate + '&days=' + days)
                    .then(r => r.ok ? r.json() : {}).catch(() => ({}))
            ]);

            return {
                labels,
                ojtData:  dates.map(d => ojt[d]   || 0),
                taskData: dates.map(d => tasks[d] || 0)
            };
        } catch (error) {
            console.error('Error fetching activity data:', error);
            return {
                labels,
                ojtData: dates.map(() => 0),
                taskData: dates.map(() => 0)
            };
        }
    }

    function initActivityChart() {
        const ctx = document.getElementById('activityChart');
        if (!ctx) return;

        activityChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'OJT Entries',
                    data: [],
                    backgroundColor: 'rgba(99, 102, 241, 0.15)',
                    borderColor:     'rgba(99, 102, 241, 1)',
                    borderWidth: 2, tension: 0.35, fill: true,
                    pointRadius: 3, pointHoverRadius: 5
                }, {
                    label: 'Tasks Assigned',
                    data: [],
                    backgroundColor: 'rgba(16, 185, 129, 0.15)',
                    borderColor:     'rgba(16, 185, 129, 1)',
                    borderWidth: 2, tension: 0.35, fill: true,
                    pointRadius: 3, pointHoverRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 600 },
                plugins: { legend: { position: 'top' } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } },
                    x: { ticks: { maxTicksLimit: 10, maxRotation: 45 } }
                }
            }
        });

        refreshActivityChart();
    }

    async function refreshActivityChart() {
        if (!activityChart) return;
        const { labels, ojtData, taskData } = await fetchActivityData(activityPeriodDays);
        activityChart.data.labels           = labels;
        activityChart.data.datasets[0].data = ojtData;
        activityChart.data.datasets[1].data = taskData;
        activityChart.update();
    }

    function toggleNotifications() {
        console.log('Notifications toggle clicked');
   
    }
    

    document.addEventListener('DOMContentLoaded', function() {
     
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        
        initActivityChart();
        initTaskAcceptanceChart();
        
       
        document.getElementById('activityPeriod')?.addEventListener('change', function(e) {
            const map = { '7d': 7, '30d': 30, '90d': 90 };
            activityPeriodDays = map[e.target.value] || 30;
            refreshActivityChart();
        });
        
     
        setInterval(refreshActivityChart, 60000);
        
        console.log('📊 Admin Dashboard initialized');
    });
    </script>
</body>
</html>