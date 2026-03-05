<?php
session_start();
require_once '../config/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header('Location: ../auth/login.php');
    exit();
}

$_SESSION['name'] = $user['name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];
$_SESSION['photo'] = $user['profile_picture'] ? '../' . $user['profile_picture'] : null;

$requiredFields = ['phone', 'department', 'student_id', 'company', 'position', 'supervisor', 'start_date', 'end_date'];
$isProfileComplete = true;

foreach ($requiredFields as $field) {
    if (empty($user[$field])) {
        $isProfileComplete = false;
        break;
    }
}

if (!$isProfileComplete) {
    $_SESSION['force_profile_completion'] = true;
    $_SESSION['redirect_message'] = 'Please complete your personal information before accessing the dashboard.';
    header('Location: profile.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - OJT Journey</title>
    
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lucide/0.263.1/lucide.css">
    <link rel="icon" type="image/icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary-color: #10b981;
            --primary-light: #34d399;
            --primary-gradient: linear-gradient(135deg, #34d399 0%, #10b981 100%);
        }
        
        .main-content {
            transition: margin-left 0.3s ease, padding 0.3s ease;
        }
        
        @media (max-width: 1024px) {
            .top-bar-controls {
                flex-wrap: wrap;
                gap: 12px;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 16px;
            }
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding-top: 60px;
            }
            .top-bar {
                flex-direction: column;
                gap: 16px;
            }
            .top-bar-controls {
                flex-wrap: wrap;
                gap: 8px;
            }
            .refresh-btn span, .btn-add-entry span {
                display: none;
            }
            .stats-grid, .content-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            .top-bar-left h1 {
                font-size: 20px;
            }
        }
        
        @media (max-width: 480px) {
            .main-content {
                padding: 8px;
            }
            .top-bar-left h1 {
                font-size: 18px;
            }
            .stat-card {
                padding: 12px;
            }
        }
        
        .mobile-menu-button {
            position: fixed;
            top: 16px;
            left: 16px;
            z-index: 1000;
            background: var(--primary-gradient);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 10px 14px;
            cursor: pointer;
            display: none;
            flex-direction: column;
            gap: 4px;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        @media (max-width: 768px) {
            .mobile-menu-button {
                display: flex;
            }
        }
        
        * {
            transition: all 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="mobile-overlay" id="mobileOverlay"></div>
    
    <?php include '../includes/sidebar.php'; ?>
    
    <?php if (isset($_SESSION['success'])): ?>
    <div class="success-notification" id="successNotification" style="
        position: fixed;
        top: 20px;
        right: 20px;
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        padding: 16px 24px;
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
        z-index: 9999;
        display: flex;
        align-items: center;
        gap: 12px;
        animation: slideInRight 0.3s ease;
    ">
        <i class="fas fa-check-circle" style="font-size: 20px;"></i>
        <span style="font-weight: 500;"><?php echo htmlspecialchars($_SESSION['success']); ?></span>
        <button onclick="this.parentElement.remove()" style="
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            margin-left: 8px;
            opacity: 0.8;
            transition: opacity 0.2s;
        " onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.8'">&times;</button>
    </div>
    <style>
        @keyframes slideInRight {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    </style>
    <script>
        setTimeout(function() {
            var notification = document.getElementById('successNotification');
            if (notification) {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(function() {
                    notification.remove();
                }, 300);
            }
        }, 5000);
    </script>
    <?php 
        unset($_SESSION['success']); 
    ?>
    <?php endif; ?>
    
    <div class="main-content" id="mainContent">
        <div class="top-bar">
            <div class="top-bar-left">
                <h1 class="page-title">Dashboard</h1>
                <p class="page-subtitle">Welcome back, <?php echo htmlspecialchars($user['name']); ?>!</p>
            </div>
            <div class="top-bar-right">
                <div class="top-bar-controls">
                    <div class="live-indicator">
                        <span class="live-dot"></span>
                        <span>Live Updates</span>
                    </div>
                    
                    <div class="auto-refresh-toggle">
                        <span>Auto-refresh</span>
                        <div class="toggle-switch active" id="autoRefreshToggle">
                            <div class="toggle-slider"></div>
                        </div>
                    </div>

                    <button class="refresh-btn" id="refreshBtn">
                        <i data-lucide="refresh-cw"></i>
                        <span>Refresh</span>
                    </button>

                    <div class="date-display">
                        <i data-lucide="calendar"></i>
                        <span><?php echo date('F j, Y'); ?></span>
                    </div>
                    
                    <button class="btn-add-entry" onclick="goToAddEntry()">
                        <i data-lucide="plus-circle"></i>
                        <span>New Entry</span>
                    </button>
                </div>
            </div>
        </div>

       
        <div class="stats-grid">
      
            <div class="stat-card">
                <div class="stat-card-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i data-lucide="clock"></i>
                </div>
                <div class="stat-card-content">
                    <h3 class="stat-card-title">Total Hours</h3>
                    <div class="stat-card-value" id="totalHours">
                        <span id="totalHoursValue">0</span> <span class="stat-card-sub">/ <span id="ojtHoursRequired">480</span> hrs</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" id="hoursProgress" style="width: 0%"></div>
                    </div>
                    <div class="last-update">
                        <i data-lucide="clock" style="width: 12px; height: 12px;"></i>
                        <span id="hoursLastUpdate">Loading...</span>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-card-icon" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                    <i data-lucide="book-open"></i>
                </div>
                <div class="stat-card-content">
                    <h3 class="stat-card-title">Total Entries</h3>
                    <div class="stat-card-value" id="totalEntries">0</div>
                    <p class="stat-card-description">Keep documenting your journey</p>
                    <div class="last-update">
                        <i data-lucide="clock" style="width: 12px; height: 12px;"></i>
                        <span id="entriesLastUpdate">Loading...</span>
                    </div>
                </div>
            </div>

           
            <div class="stat-card">
                <div class="stat-card-icon" style="background: linear-gradient(135deg, #f7971e 0%, #ffd200 100%);">
                    <i data-lucide="trending-up"></i>
                </div>
                <div class="stat-card-content">
                    <h3 class="stat-card-title">OJT Progress</h3>
                    <div class="stat-card-value" id="progressPercentage">0%</div>
                    <div class="progress-bar">
                        <div class="progress-fill" id="progressFill" style="width: 0%"></div>
                    </div>
                    <div class="last-update">
                        <i data-lucide="clock" style="width: 12px; height: 12px;"></i>
                        <span id="progressLastUpdate">Loading...</span>
                    </div>
                </div>
            </div>

          
            <div class="stat-card">
                <div class="stat-card-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i data-lucide="target"></i>
                </div>
                <div class="stat-card-content">
                    <h3 class="stat-card-title">Days Remaining</h3>
                    <div class="stat-card-value" id="daysRemaining">0</div>
                    <p class="stat-card-description">Estimated work days</p>
                    <div class="last-update">
                        <i data-lucide="clock" style="width: 12px; height: 12px;"></i>
                        <span id="daysLastUpdate">Loading...</span>
                    </div>
                </div>
            </div>
        </div>

      
        <div class="content-grid">
           
            <div class="content-card">
                <div class="card-header">
                    <h3>Recent Entries</h3>
                    <a href="#" class="view-all" id="viewAllEntriesBtn">View All</a>
                </div>
                <div class="recent-entries" id="recentEntriesList">
                    <div class="entry-item" style="justify-content: center; padding: 40px;">
                        <p style="color: #888;">Loading recent entries...</p>
                    </div>
                </div>
            </div>

            <div class="content-card">
                <div class="card-header">
                    <h3>Weekly Hours</h3>
                    <span class="chart-info">Hours logged this week</span>
                </div>
                <div class="chart-container">
                    <canvas id="progressChart"></canvas>
                </div>
            </div>

          
            <div class="content-card">
                <div class="card-header">
                    <h3>Quick Actions</h3>
                </div>
                <div class="quick-actions">
                    <a href="#" class="quick-action" onclick="navigateToEntries(event)">
                        <div class="quick-action-icon">
                            <i data-lucide="plus-circle"></i>
                        </div>
                        <span>Add Entry</span>
                    </a>
                    <a href="#" class="quick-action" onclick="openEntriesModal(event)">
                        <div class="quick-action-icon">
                            <i data-lucide="list"></i>
                        </div>
                        <span>View Entries</span>
                    </a>
                    <a href="#" class="quick-action" onclick="navigateToPage(event, './reports.php')">
                        <div class="quick-action-icon">
                            <i data-lucide="bar-chart-2"></i>
                        </div>
                        <span>Reports</span>
                    </a>
                    <a href="#" class="quick-action" onclick="navigateToPage(event, './profile.php')">
                        <div class="quick-action-icon">
                            <i data-lucide="user"></i>
                        </div>
                        <span>Profile</span>
                    </a>
                    <a href="#" class="quick-action" onclick="navigateToPage(event, './calendar.php')">
                        <div class="quick-action-icon">
                            <i data-lucide="calendar"></i>
                        </div>
                        <span>Calendar</span>
                    </a>
                    <a href="#" class="quick-action" onclick="navigateToPage(event, './settings.php')">
                        <div class="quick-action-icon">
                            <i data-lucide="settings"></i>
                        </div>
                        <span>Settings</span>
                    </a>
                </div>
            </div>

           
            <div class="content-card">
                <div class="card-header">
                    <h3>Recent Activity</h3>
                </div>
                <div class="activity-timeline" id="activityTimeline">
                    <div class="activity-item" style="justify-content: center; padding: 40px;">
                        <p style="color: #888;">Loading recent activity...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <div class="modal-overlay" id="entriesModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>All OJT Entries</h2>
                <button class="modal-close" id="modalClose">&times;</button>
            </div>
            <div class="modal-body" id="modalEntriesList">
                <div class="modal-empty">
                    <i data-lucide="inbox"></i>
                    <p>Loading entries...</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <script>
        
        lucide.createIcons();

      
        let progressChart;
        let autoRefreshInterval;
        let isAutoRefreshEnabled = true;
        let previousData = {};

       
        document.addEventListener('DOMContentLoaded', function() {
            initializeChart();
            loadDashboardData();
            setupAutoRefresh();
            setupEventListeners();
            setupMobileSidebar();
        });

       
        function initializeChart() {
            const ctx = document.getElementById('progressChart').getContext('2d');
            progressChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    datasets: [{
                        label: 'Hours Worked',
                        data: [0, 0, 0, 0, 0, 0, 0],
                        backgroundColor: [
                            'rgba(102, 126, 234, 0.8)',
                            'rgba(102, 126, 234, 0.8)',
                            'rgba(102, 126, 234, 0.8)',
                            'rgba(102, 126, 234, 0.8)',
                            'rgba(102, 126, 234, 0.8)',
                            'rgba(118, 75, 162, 0.8)',
                            'rgba(118, 75, 162, 0.8)'
                        ],
                        borderColor: [
                            '#667eea',
                            '#667eea',
                            '#667eea',
                            '#667eea',
                            '#667eea',
                            '#764ba2',
                            '#764ba2'
                        ],
                        borderWidth: 2,
                        borderRadius: 8,
                        barPercentage: 0.7,
                        categoryPercentage: 0.8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    indexAxis: 'x',
                    layout: {
                        padding: {
                            top: 15,
                            bottom: 15,
                            left: 0,
                            right: 0
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            enabled: true,
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            padding: 12,
                            cornerRadius: 8,
                            titleFont: {
                                size: 14,
                                weight: 'bold'
                            },
                            bodyFont: {
                                size: 13
                            },
                            callbacks: {
                                label: function(context) {
                                    return context.parsed.y.toFixed(1) + ' hours';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return value.toFixed(0);
                                },
                                font: {
                                    size: 12
                                },
                                color: '#64748b',
                                padding: 8
                            },
                            grid: {
                                drawBorder: false,
                                color: 'rgba(203, 213, 225, 0.3)',
                                drawTicks: false
                            }
                        },
                        x: {
                            ticks: {
                                font: {
                                    size: 12,
                                    weight: '500'
                                },
                                color: '#64748b',
                                padding: 8
                            },
                            grid: {
                                display: false,
                                drawBorder: false,
                                drawTicks: false
                            }
                        }
                    }
                }
            });
        }

        
        async function loadDashboardData(showIndicator = false) {
            try {
                if (showIndicator) {
                    const refreshBtn = document.getElementById('refreshBtn');
                    refreshBtn.classList.add('refreshing');
                }

                const response = await fetch('../api/dashboard_data.php', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('Failed to fetch dashboard data');
                }

                const data = await response.json();
                
                if (data.success) {
                    updateDashboardUI(data);
                    previousData = data;
                } else {
                    console.error('Error loading data:', data.error);
                }
            } catch (error) {
                console.error('Error fetching dashboard data:', error);
            } finally {
                if (showIndicator) {
                    const refreshBtn = document.getElementById('refreshBtn');
                    refreshBtn.classList.remove('refreshing');
                }
                lucide.createIcons();
            }
        }

        function updateDashboardUI(data) {
            const now = new Date().toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit' 
            });
           
          
            if (data.ojt_hours_required) {
                document.getElementById('ojtHoursRequired').textContent = data.ojt_hours_required;
            }
            
            const totalHoursEl = document.getElementById('totalHoursValue');
            const newTotalHours = data.total_hours_worked || 0;
            if (totalHoursEl.textContent != newTotalHours) {
                animateValue(totalHoursEl, parseFloat(totalHoursEl.textContent) || 0, newTotalHours);
                showChangeBadge(document.getElementById('totalHours'));
            }
            document.getElementById('hoursProgress').style.width = data.progress_percentage + '%';
            document.getElementById('hoursLastUpdate').textContent = `Updated at ${now}`;

            const totalEntriesEl = document.getElementById('totalEntries');
            const newTotalEntries = (data.total_diary_entries || 0) + (data.total_ojt_entries || 0);
            if (totalEntriesEl.textContent != newTotalEntries) {
                animateValue(totalEntriesEl, parseFloat(totalEntriesEl.textContent) || 0, newTotalEntries);
                showChangeBadge(totalEntriesEl);
            }

            document.getElementById('entriesLastUpdate').textContent = `Updated at ${now}`;

            const progressEl = document.getElementById('progressPercentage');
            const newProgress = data.progress_percentage || 0;
            if (progressEl.textContent != newProgress + '%') {
                animateValue(progressEl, parseFloat(progressEl.textContent) || 0, newProgress, '%');
            }

            document.getElementById('progressFill').style.width = newProgress + '%';
            document.getElementById('progressLastUpdate').textContent = `Updated at ${now}`;

            const daysEl = document.getElementById('daysRemaining');
            const newDays = data.days_remaining || 0;
            if (daysEl.textContent != newDays) {
                animateValue(daysEl, parseFloat(daysEl.textContent) || 0, newDays);
            }

            document.getElementById('daysLastUpdate').textContent = `Updated at ${now}`;

            updateRecentEntries(data.recent_diary_entries, data.recent_ojt_entries);

            if (data.weekly_hours) {
                updateChart(data.weekly_hours);
            }

            updateActivityTimeline(data);
        }

     
        function animateValue(element, start, end, suffix = '') {
            element.classList.add('updating');
            const duration = 500;
            const range = end - start;
            const increment = range / (duration / 16);
            let current = start;
            
            const timer = setInterval(() => {
                current += increment;
                if ((increment > 0 && current >= end) || (increment < 0 && current <= end)) {
                    current = end;
                    clearInterval(timer);
                    element.classList.remove('updating');
                }
                element.textContent = Math.round(current) + suffix;
            }, 16);
        }

      
        function showChangeBadge(element) {
            const existingBadge = element.querySelector('.data-change-badge');
            if (existingBadge) {
                existingBadge.remove();
            }
            
            const badge = document.createElement('span');
            badge.className = 'data-change-badge';
            badge.textContent = 'NEW';
            element.appendChild(badge);
            
            setTimeout(() => {
                badge.style.opacity = '0';
                setTimeout(() => badge.remove(), 300);
            }, 3000);
        }

      
        function updateRecentEntries(diaryEntries, ojtEntries) {
            const container = document.getElementById('recentEntriesList');
            const allEntries = [];

            if (diaryEntries && diaryEntries.length > 0) {
                allEntries.push(...diaryEntries.map(e => ({...e, type: 'diary'})));
            }
            if (ojtEntries && ojtEntries.length > 0) {
                allEntries.push(...ojtEntries.map(e => ({...e, type: 'ojt'})));
            }

            if (allEntries.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i data-lucide="inbox"></i>
                        <p>No entries yet</p>
                        <small>Start by adding your first entry</small>
                    </div>
                `;
                return;
            }

    
            allEntries.sort((a, b) => new Date(b.entry_date) - new Date(a.entry_date));
            
            
            const recentEntries = allEntries.slice(0, 5);

            container.innerHTML = recentEntries.map(entry => {
                const date = new Date(entry.entry_date).toLocaleDateString('en-US', { 
                    month: 'short', 
                    day: 'numeric', 
                    year: 'numeric' 
                });
                const hours = entry.hours_worked || entry.hours_spent || 0;
                const status = entry.status || 'pending';
                const statusClass = status === 'approved' || status === 'completed' ? 'success' : 
                                  status === 'rejected' ? 'danger' : 'warning';
                
                return `
                    <div class="entry-item" style="cursor: pointer;" onclick="navigateToEntries()">
                        <div class="entry-icon">
                            <i data-lucide="${entry.type === 'diary' ? 'file-text' : 'briefcase'}"></i>
                        </div>
                        <div class="entry-details">
                            <h4>${entry.title || 'Untitled Entry'}</h4>
                            <p class="entry-date">
                                <i data-lucide="calendar" class="icon-sm"></i>
                                ${date}
                            </p>
                            <p class="entry-hours">
                                <i data-lucide="clock" class="icon-sm"></i>
                                ${hours} hours
                            </p>
                        </div>
                        <div class="entry-status status-${statusClass}">
                            ${status}
                        </div>
                    </div>
                `;
            }).join('');
        }

      
        function updateActivityTimeline(data) {
            const container = document.getElementById('activityTimeline');
            const totalHours = data.total_hours_worked || 0;
            const totalEntries = (data.total_diary_entries || 0) + (data.total_ojt_entries || 0);
            const progress = data.progress_percentage || 0;
            
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour: 'numeric', 
                minute: '2-digit',
                hour12: true 
            });

            container.innerHTML = `
                <div class="activity-item">
                    <div class="activity-icon success">
                        <i data-lucide="check-circle"></i>
                    </div>
                    <div class="activity-content">
                        <p>Successfully logged ${totalHours} hours total</p>
                        <span class="activity-time">Today, ${timeString}</span>
                    </div>
                </div>
                <div class="activity-item">
                    <div class="activity-icon info">
                        <i data-lucide="book-open"></i>
                    </div>
                    <div class="activity-content">
                        <p>${totalEntries} total entries recorded</p>
                        <span class="activity-time">Updated now</span>
                    </div>
                </div>
                <div class="activity-item">
                    <div class="activity-icon ${progress >= 50 ? 'success' : 'warning'}">
                        <i data-lucide="${progress >= 50 ? 'trending-up' : 'alert-circle'}"></i>
                    </div>
                    <div class="activity-content">
                        <p>${progress}% of OJT hours completed</p>
                        <span class="activity-time">${progress >= 50 ? 'Great progress!' : 'Keep going!'}</span>
                    </div>
                </div>
            `;
        }

        function updateChart(weeklyData) {
            if (!progressChart || !weeklyData) return;
            
            progressChart.data.labels = weeklyData.labels || ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
            progressChart.data.datasets[0].data = weeklyData.data || [0, 0, 0, 0, 0, 0, 0];
            progressChart.update();
        }

        function navigateToEntries() {
            window.location.href = '/BENCH_OJT_JOURNEY/user/ojtentries.php';
        }

        function navigateToEntries(event) {
            if (event) event.preventDefault();
            window.location.href = '/BENCH_OJT_JOURNEY/user/ojtentries.php';
        }

        function goToAddEntry() {
            localStorage.setItem('openAddEntryModal', 'true');
            window.location.href = '/BENCH_OJT_JOURNEY/user/ojtentries.php';
        }

        function navigateToPage(event, page) {
            if (event) event.preventDefault();
            window.location.href = page;
        }

        function setupAutoRefresh() {
            const refreshInterval = 30000;
            
            autoRefreshInterval = setInterval(() => {
                if (isAutoRefreshEnabled && document.visibilityState === 'visible') {
                    loadDashboardData(false);
                }
            }, refreshInterval);
        }

      
        async function openEntriesModal(event) {
            if (event) event.preventDefault();
            const modal = document.getElementById('entriesModal');
            const entriesList = document.getElementById('modalEntriesList');
            
            modal.classList.add('active');

            try {
                const response = await fetch('../api/dashboard_data.php', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('Failed to fetch entries');
                }

                const data = await response.json();
                
                if (data.success) {
                    const allEntries = [];
                    
                    if (data.recent_ojt_entries && data.recent_ojt_entries.length > 0) {
                        allEntries.push(...data.recent_ojt_entries.map(e => ({...e, type: 'ojt'})));
                    }
                    if (data.recent_diary_entries && data.recent_diary_entries.length > 0) {
                        allEntries.push(...data.recent_diary_entries.map(e => ({...e, type: 'diary'})));
                    }

                    if (allEntries.length === 0) {
                        entriesList.innerHTML = `
                            <div class="modal-empty">
                                <i data-lucide="inbox"></i>
                                <p>No entries found</p>
                                <small>Start documenting your OJT journey</small>
                            </div>
                        `;
                    } else {
                     
                        allEntries.sort((a, b) => new Date(b.entry_date) - new Date(a.entry_date));

                        entriesList.innerHTML = `<div class="modal-entries">${allEntries.map(entry => {
                            const date = new Date(entry.entry_date).toLocaleDateString('en-US', { 
                                month: 'short', 
                                day: 'numeric', 
                                year: 'numeric' 
                            });
                            const hours = entry.hours_worked || entry.hours_spent || 0;
                            const status = entry.status || 'pending';
                            
                            return `
                                <div class="modal-entry" style="cursor: pointer;" onclick="navigateToEntries()">
                                    <div class="modal-entry-header">
                                        <h3 class="modal-entry-title">${entry.title || 'Untitled Entry'}</h3>
                                        <span class="modal-entry-status ${status}">${status}</span>
                                    </div>
                                    <div class="modal-entry-meta">
                                        <span>
                                            <i data-lucide="calendar" style="width: 14px; height: 14px;"></i>
                                            ${date}
                                        </span>
                                        <span>
                                            <i data-lucide="clock" style="width: 14px; height: 14px;"></i>
                                            ${hours} hours
                                        </span>
                                    </div>
                                    ${entry.description ? `<div class="modal-entry-description">${entry.description}</div>` : ''}
                                </div>
                            `;
                        }).join('')}</div>`;
                    }

                    lucide.createIcons();
                }
            } catch (error) {
                console.error('Error loading entries:', error);
                entriesList.innerHTML = `
                    <div class="modal-empty">
                        <i data-lucide="alert-circle"></i>
                        <p>Error loading entries</p>
                    </div>
                `;
            }
        }

        function closeEntriesModal() {
            const modal = document.getElementById('entriesModal');
            modal.classList.remove('active');
        }

        function setupEventListeners() {
            document.getElementById('refreshBtn').addEventListener('click', function() {
                loadDashboardData(true);
            });

            document.getElementById('autoRefreshToggle').addEventListener('click', function() {
                isAutoRefreshEnabled = !isAutoRefreshEnabled;
                this.classList.toggle('active', isAutoRefreshEnabled);
                
                if (!isAutoRefreshEnabled && autoRefreshInterval) {
                    clearInterval(autoRefreshInterval);
                } else if (isAutoRefreshEnabled) {
                    setupAutoRefresh();
                }
            });

            document.addEventListener('visibilitychange', function() {
                if (document.visibilityState === 'visible' && isAutoRefreshEnabled) {
                    loadDashboardData(false);
                }
            });

          
            const modal = document.getElementById('entriesModal');
            const modalClose = document.getElementById('modalClose');
            const viewAllBtn = document.getElementById('viewAllEntriesBtn');

            viewAllBtn.addEventListener('click', function(e) {
                e.preventDefault();
                openEntriesModal();
            });

            modalClose.addEventListener('click', closeEntriesModal);

            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeEntriesModal();
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.classList.contains('active')) {
                    closeEntriesModal();
                }
            });
        }

        function setupMobileSidebar() {
            const mobileOverlay = document.getElementById('mobileOverlay');
            const sidebar = document.getElementById('sidebarContainer');
            const mainContent = document.getElementById('mainContent');
            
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

      
        const cards = document.querySelectorAll('.stat-card, .content-card');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
        });
    </script>
</body>
</html>