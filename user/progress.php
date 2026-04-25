<?php

require_once '../config/config.php';
require_login();
$is_in_user_dir = true;

$user_id = $_SESSION['user_id'];


try {
    $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch();
    if ($user_data) {
        $_SESSION['photo'] = $user_data['profile_picture'] ? '../' . $user_data['profile_picture'] : null;
    }
} catch (Exception $e) {
    
}

$current_year = date('Y');


try {
  
    $stmt = $pdo->prepare("SELECT ojt_hours FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_result = $stmt->fetch();
    $required_hours = $user_result['ojt_hours'] ?: 480;
    
   
    // Total hours from attendance — same formula as reports.php OJT Hours Progress
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE,
            CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END,
            check_out)), 0) as total_minutes
        FROM attendance
        WHERE user_id = ? AND check_out IS NOT NULL
          AND status NOT IN ('absent')
          AND (notes IS NULL OR notes NOT IN ('__holiday__','__suspended__'))
    ");
    $stmt->execute([$user_id]);
    $total_hours = round(($stmt->fetchColumn() ?: 0) / 60, 2);
    $progress_percentage = min(100, round(($total_hours / $required_hours) * 100, 1));
    
   
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_entries FROM ojt_entries WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_entries = $stmt->fetch()['total_entries'];
    
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as completed_entries FROM ojt_entries WHERE user_id = ? AND status = 'completed'");
    $stmt->execute([$user_id]);
    $completed_entries = $stmt->fetch()['completed_entries'];
  
    // Average hours per attendance day — same filter as reports.php
    $stmt = $pdo->prepare("
        SELECT AVG(TIMESTAMPDIFF(MINUTE,
            CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END,
            check_out)) / 60 as avg_hours
        FROM attendance
        WHERE user_id = ? AND check_out IS NOT NULL
          AND status NOT IN ('absent')
          AND (notes IS NULL OR notes NOT IN ('__holiday__','__suspended__'))
    ");
    $stmt->execute([$user_id]);
    $avg_hours = $stmt->fetchColumn() ?: 0;
    
    
    $weekly_data = [];
    for ($week = 1; $week <= 52; $week++) {
        $weekly_data[$week] = 0;
    }
    
    $stmt = $pdo->prepare("
        SELECT WEEK(check_in, 1) as week_number,
               SUM(TIMESTAMPDIFF(MINUTE,
                   CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END,
                   check_out)) / 60 as hours
        FROM attendance
        WHERE user_id = ? AND YEAR(check_in) = ?
          AND check_out IS NOT NULL
          AND status NOT IN ('absent')
          AND (notes IS NULL OR notes NOT IN ('__holiday__','__suspended__'))
        GROUP BY WEEK(check_in, 1)
        ORDER BY week_number
    ");
    $stmt->execute([$user_id, $current_year]);
    $weekly_results = $stmt->fetchAll();
    
    foreach ($weekly_results as $row) {
        $weekly_data[$row['week_number']] = (float)$row['hours'];
    }
    
    
    $monthly_data = [];
    for ($month = 1; $month <= 12; $month++) {
        $monthly_data[$month] = 0;
    }
    
    $stmt = $pdo->prepare("
        SELECT MONTH(check_in) as month_number,
               SUM(TIMESTAMPDIFF(MINUTE,
                   CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END,
                   check_out)) / 60 as hours
        FROM attendance
        WHERE user_id = ? AND YEAR(check_in) = ?
          AND check_out IS NOT NULL
          AND status NOT IN ('absent')
          AND (notes IS NULL OR notes NOT IN ('__holiday__','__suspended__'))
        GROUP BY MONTH(check_in)
        ORDER BY month_number
    ");
    $stmt->execute([$user_id, $current_year]);
    $monthly_results = $stmt->fetchAll();
    
    foreach ($monthly_results as $row) {
        $monthly_data[$row['month_number']] = (float)$row['hours'];
    }
   
    $stmt = $pdo->prepare("
        SELECT status, COUNT(*) as count 
        FROM ojt_entries 
        WHERE user_id = ? 
        GROUP BY status
    ");
    $stmt->execute([$user_id]);
    $status_data = $stmt->fetchAll();
    
    $status_counts = ['pending' => 0, 'in_progress' => 0, 'completed' => 0];
    foreach ($status_data as $row) {
        $status_counts[$row['status']] = (int)$row['count'];
    }
    
   
    $stmt = $pdo->prepare("
        SELECT * FROM ojt_entries 
        WHERE user_id = ? 
        AND status = 'completed'
        ORDER BY entry_date DESC 
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $recent_milestones = $stmt->fetchAll();
    
   
    $remaining_hours = $required_hours - $total_hours;
    if ($avg_hours > 0) {
        $days_needed = ceil($remaining_hours / $avg_hours);
        $estimated_completion = date('Y-m-d', strtotime("+$days_needed days"));
    } else {
        $estimated_completion = null;
    }
    
    
    $stmt = $pdo->prepare("
        SELECT skills, SUM(hours_spent) as hours 
        FROM ojt_entries 
        WHERE user_id = ? 
        AND skills IS NOT NULL 
        AND skills != ''
        AND status = 'completed'
        GROUP BY skills
        ORDER BY hours DESC
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $category_data = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Error loading progress data: " . $e->getMessage();
    $total_hours = 0;
    $progress_percentage = 0;
    $total_entries = 0;
    $completed_entries = 0;
    $avg_hours = 0;
    $weekly_data = [];
    $monthly_data = [];
    $status_counts = ['pending' => 0, 'in_progress' => 0, 'completed' => 0];
    $recent_milestones = [];
    $estimated_completion = null;
    $category_data = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress - Bench OJT Journey</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/progress.css">
    <link rel="icon" type="image/x-icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #10b981;
            --primary-light: #34d399;
            --primary-gradient: linear-gradient(135deg, #34d399 0%, #10b981 100%);
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding-top: 60px;
            }
            .progress-container {
                padding: 12px;
            }
            .progress-stats {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            .content-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
        }
        
        @media (max-width: 480px) {
            .progress-stats {
                grid-template-columns: 1fr;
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
    <style>
        /* Remove margins — stretch to full content area */
        .progress-container {
            max-width: 100% !important;
            margin: 0 !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            padding-top: 0 !important;
        }
    </style>
</head>
<body>
    <div class="mobile-overlay" id="mobileOverlay"></div>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content" id="mainContent">
        <div class="progress-container">
            <div class="progress-header">
                <div>
                    <h1 class="progress-title">Progress Tracking</h1>
                    <p style="color: #64748b; margin-top: 0.5rem;">Monitor your OJT journey and track your achievements</p>
                </div>
            </div>
            <div class="main-progress-card">
                <div class="progress-goal">
                    <div>
                        <h2 class="goal-title">OJT Completion Goal</h2>
                        <p class="goal-subtitle">Target: <?php echo $required_hours; ?> hours of On-the-Job Training</p>
                    </div>
                    <div class="goal-stats">
                        <div class="goal-percentage" id="progressPercentage"><?php echo $progress_percentage; ?>%</div>
                        <p class="goal-text"><?php echo $total_hours; ?> of <?php echo $required_hours; ?> hours completed</p>
                    </div>
                </div>
                
                <div class="progress-bar-container">
                    <div class="progress-bar">
                        <div class="progress-fill" id="progressFill" style="width: <?php echo $progress_percentage; ?>%;"></div>
                    </div>
                    
                    <div class="progress-milestones" id="progressMilestones">
                    </div>
                </div>
            </div>
            
            <div class="progress-stats-grid">
                <div class="progress-stat-card">
                    <div class="progress-stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <i data-lucide="clock"></i>
                    </div>
                    <div class="progress-stat-content">
                        <h3 id="totalHours"><?php echo $total_hours; ?></h3>
                        <p>Total Hours Logged</p>
                    </div>
                </div>
                
                <div class="progress-stat-card">
                    <div class="progress-stat-icon" style="background: linear-gradient(135deg, #10b981 0%, #34d399 100%);">
                        <i data-lucide="check-circle"></i>
                    </div>
                    <div class="progress-stat-content">
                        <h3 id="completedEntries"><?php echo $completed_entries; ?></h3>
                        <p>Completed Tasks</p>
                    </div>
                </div>
                
                <div class="progress-stat-card">
                    <div class="progress-stat-icon" style="background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);">
                        <i data-lucide="bar-chart-3"></i>
                    </div>
                    <div class="progress-stat-content">
                        <h3 id="avgHours"><?php echo round($avg_hours, 1); ?></h3>
                        <p>Average Hours/Day</p>
                    </div>
                </div>
                
                <div class="progress-stat-card">
                    <div class="progress-stat-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);">
                        <i data-lucide="target"></i>
                    </div>
                    <div class="progress-stat-content">
                        <h3 id="remainingHours"><?php echo max(0, $required_hours - $total_hours); ?></h3>
                        <p>Hours Remaining</p>
                    </div>
                </div>
            </div>
            
            <div class="charts-container">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Weekly Progress</h3>
                        <div class="chart-actions">
                            <button class="chart-action-btn active" data-chart="weekly">Weekly</button>
                            <button class="chart-action-btn" data-chart="monthly">Monthly</button>
                        </div>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="weeklyChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Progress Distribution</h3>
                        <div class="chart-actions">
                            <button class="chart-action-btn active" data-chart="doughnut">Doughnut</button>
                            <button class="chart-action-btn" data-chart="pie">Pie</button>
                            <button class="chart-action-btn" data-chart="bar">Bar</button>
                        </div>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="distributionChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="progress-details">
                <div class="details-card">
                    <div class="details-card-header">
                        <h3 class="details-card-title">
                            <i data-lucide="pie-chart"></i>
                            <span>Status Distribution</span>
                        </h3>
                    </div>
                    <div class="status-distribution">
                        <?php if ($status_counts['completed'] > 0): ?>
                        <div class="status-item">
                            <div class="status-info">
                                <span class="status-dot completed"></span>
                                <span class="status-name">Completed</span>
                            </div>
                            <span class="status-count"><?php echo $status_counts['completed']; ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($status_counts['in_progress'] > 0): ?>
                        <div class="status-item">
                            <div class="status-info">
                                <span class="status-dot in-progress"></span>
                                <span class="status-name">In Progress</span>
                            </div>
                            <span class="status-count"><?php echo $status_counts['in_progress']; ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($status_counts['pending'] > 0): ?>
                        <div class="status-item">
                            <div class="status-info">
                                <span class="status-dot pending"></span>
                                <span class="status-name">Pending</span>
                            </div>
                            <span class="status-count"><?php echo $status_counts['pending']; ?></span>
                        </div>
                        <?php endif; ?>

                        <?php if ($status_counts['completed'] == 0 && $status_counts['in_progress'] == 0 && $status_counts['pending'] == 0): ?>
                        <div style="text-align: center; padding: 2rem; color: #94a3b8;">
                            <p>No entries yet. Start creating OJT entries to track your progress!</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="details-card">
                    <div class="details-card-header">
                        <h3 class="details-card-title">
                            <i data-lucide="award"></i>
                            <span>Recent Milestones</span>
                        </h3>
                    </div>
                    
                    <div class="milestones-list">
                        <?php if (!empty($recent_milestones)): ?>
                            <?php foreach ($recent_milestones as $milestone): ?>
                                <div class="milestone-item">
                                    <div class="milestone-icon">
                                        <i data-lucide="star"></i>
                                    </div>
                                    <div class="milestone-content">
                                        <div class="milestone-title"><?php echo htmlspecialchars($milestone['title']); ?></div>
                                        <div class="milestone-date">
                                            <?php echo date('F j, Y', strtotime($milestone['entry_date'])); ?>
                                        </div>
                                        <div class="milestone-hours">
                                            <i data-lucide="clock" style="width: 12px; height: 12px;"></i>
                                            <span><?php echo $milestone['hours_spent']; ?> hours</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-milestones">
                                <i data-lucide="star"></i>
                                <h3 style="margin-bottom: 0.5rem;">No milestones yet</h3>
                                <p style="margin-bottom: 1.5rem;">Complete your first OJT task to earn a milestone</p>
                                <a href="ojtentries.php" class="btn-primary">
                                    <i data-lucide="plus"></i>
                                    <span>Add Entry</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php if (!empty($category_data)): ?>
            <div class="chart-card">
                <div class="chart-header">
                    <h3 class="chart-title">Skills Development</h3>
                    <div class="chart-actions">
                        <button class="chart-action-btn active" onclick="sortSkills('hours')">By Hours</button>
                        <button class="chart-action-btn" onclick="sortSkills('alphabetical')">Alphabetical</button>
                    </div>
                </div>
                
                <div class="skills-breakdown">
                    <?php foreach ($category_data as $skill): ?>
                        <?php 
                        $skill_name = htmlspecialchars($skill['skills']);
                        $skill_hours = (float)$skill['hours'];
                        $max_hours = max(array_column($category_data, 'hours'));
                        $percentage = $max_hours > 0 ? ($skill_hours / $max_hours) * 100 : 0;
                        ?>
                        <div class="skill-item" data-hours="<?php echo $skill_hours; ?>" data-name="<?php echo $skill_name; ?>">
                            <div class="skill-header">
                                <span class="skill-name"><?php echo $skill_name; ?></span>
                                <span class="skill-hours"><?php echo $skill_hours; ?> hrs</span>
                            </div>
                            <div class="skill-bar">
                                <div class="skill-fill" style="width: <?php echo $percentage; ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($estimated_completion): ?>
            <div class="completion-estimate" onclick="openEstimatedCompletionModal()" style="cursor: pointer;">
                <h3 class="estimate-title">Estimated Completion Date</h3>
                <div class="estimate-date"><?php echo date('F j, Y', strtotime($estimated_completion)); ?></div>
                <p class="estimate-note">
                    Based on your current pace of <?php echo round($avg_hours, 1); ?> hours per day
                </p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    

    <div id="chartDetailsModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="chartModalTitle">Chart Details</h2>
                <button class="modal-close" onclick="closeChartDetailsModal()">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <div class="modal-body">
                <div id="chartModalContent" style="max-height: 400px; overflow-y: auto;"></div>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeChartDetailsModal()">Close</button>
            </div>
        </div>
    </div>

 
    <div id="completionModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Estimated Completion Details</h2>
                <button class="modal-close" onclick="closeEstimatedCompletionModal()">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <div class="modal-body">
                <div style="padding: 1.5rem 0;">
                    <div style="margin-bottom: 1.5rem;">
                        <h3 style="font-size: 0.875rem; color: #64748b; font-weight: 500; margin-bottom: 0.5rem;">Estimated Completion Date</h3>
                        <p style="font-size: 1.5rem; font-weight: 600; color: #667eea;"><?php echo date('F j, Y', strtotime($estimated_completion)); ?></p>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                        <div>
                            <h4 style="font-size: 0.875rem; color: #64748b; font-weight: 500; margin-bottom: 0.5rem;">Total Hours Logged</h4>
                            <p style="font-size: 1.25rem; font-weight: 600;"><?php echo $total_hours; ?> hours</p>
                        </div>
                        <div>
                            <h4 style="font-size: 0.875rem; color: #64748b; font-weight: 500; margin-bottom: 0.5rem;">Required Hours</h4>
                            <p style="font-size: 1.25rem; font-weight: 600;"><?php echo $required_hours; ?> hours</p>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                        <div>
                            <h4 style="font-size: 0.875rem; color: #64748b; font-weight: 500; margin-bottom: 0.5rem;">Remaining Hours</h4>
                            <p style="font-size: 1.25rem; font-weight: 600;"><?php echo max(0, $required_hours - $total_hours); ?> hours</p>
                        </div>
                        <div>
                            <h4 style="font-size: 0.875rem; color: #64748b; font-weight: 500; margin-bottom: 0.5rem;">Average Hours/Day</h4>
                            <p style="font-size: 1.25rem; font-weight: 600;"><?php echo round($avg_hours, 1); ?> hours</p>
                        </div>
                    </div>

                    <div style="background: #f1f5f9; border-radius: 0.5rem; padding: 1rem; margin-bottom: 1.5rem;">
                        <h4 style="font-size: 0.875rem; color: #64748b; font-weight: 500; margin-bottom: 0.5rem;">Calculation</h4>
                        <p style="font-size: 0.875rem; color: #475569; line-height: 1.6;">
                            Days needed: <?php echo max(0, ceil((max(0, $required_hours - $total_hours)) / (max(0.1, $avg_hours)))); ?> days<br>
                            Based on: Remaining hours ÷ Average hours per day<br>
                            Pace: <?php echo round($avg_hours, 1); ?> hours per day
                        </p>
                    </div>

                    <div style="background: #f0fdf4; border-left: 4px solid #10b981; padding: 1rem; border-radius: 0.25rem;">
                        <p style="font-size: 0.875rem; color: #166534;">
                            <strong>💡 Tip:</strong> Maintain your current pace to complete your OJT requirements on time. Increase your daily hours to complete sooner.
                        </p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeEstimatedCompletionModal()">Close</button>
            </div>
        </div>
    </div>
    
    <script>
      
        let weeklyChartInstance = null;
        let distributionChartInstance = null;
        let chartType = 'weekly';
        let distributionType = 'doughnut';
        
       
        document.addEventListener('DOMContentLoaded', function() {
            lucide.createIcons();
            setupMobileSidebar();
            initializeCharts();
            setupMilestones();
            animateProgress();
            setupChartClickListeners();
        });
        
      
        function initializeCharts() {
         
            const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
            
        
            const weeklyData = <?php echo json_encode(array_values($weekly_data)); ?>;
            const monthlyData = <?php echo json_encode(array_values($monthly_data)); ?>;
            
            weeklyChartInstance = new Chart(weeklyCtx, {
                type: 'line',
                data: {
                    labels: chartType === 'weekly' 
                        ? Array.from({length: 52}, (_, i) => `Week ${i + 1}`)
                        : ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                    datasets: [{
                        label: 'Hours Completed',
                        data: chartType === 'weekly' ? weeklyData : monthlyData,
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#667eea',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            callbacks: {
                                label: function(context) {
                                    return `Hours: ${context.raw}`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                drawBorder: false
                            },
                            title: {
                                display: true,
                                text: 'Hours'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
            
          
            const distributionCtx = document.getElementById('distributionChart').getContext('2d');
            const statusData = [
                <?php echo $status_counts['completed']; ?>,
                <?php echo $status_counts['in_progress']; ?>,
                <?php echo $status_counts['pending']; ?>
            ];
            
           
            const allLabels = ['Completed', 'In Progress', 'Pending'];
            const allColors = ['rgba(16, 185, 129, 0.8)', 'rgba(59, 130, 246, 0.8)', 'rgba(245, 158, 11, 0.8)'];
            const allBorderColors = ['#10b981', '#3b82f6', '#f59e0b'];
            
            const filteredLabels = [];
            const filteredData = [];
            const filteredColors = [];
            const filteredBorderColors = [];
            
            statusData.forEach((value, index) => {
                if (value > 0) {
                    filteredLabels.push(allLabels[index]);
                    filteredData.push(value);
                    filteredColors.push(allColors[index]);
                    filteredBorderColors.push(allBorderColors[index]);
                }
            });
            
            distributionChartInstance = new Chart(distributionCtx, {
                type: distributionType,
                data: {
                    labels: filteredLabels.length > 0 ? filteredLabels : ['No Entries'],
                    datasets: [{
                        data: filteredData.length > 0 ? filteredData : [1],
                        backgroundColor: filteredColors.length > 0 ? filteredColors : ['rgba(200, 200, 200, 0.8)'],
                        borderColor: filteredBorderColors.length > 0 ? filteredBorderColors : ['#c8c8c8'],
                        borderWidth: 2,
                        hoverOffset: 15
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true,
                                pointStyle: 'circle'
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    return `${label}: ${value} entries (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });
        
            document.querySelectorAll('.chart-action-btn[data-chart]').forEach(btn => {
                btn.addEventListener('click', function() {
                    const chartGroup = this.parentElement;
                    const chartType = this.dataset.chart;
                    
                   
                    chartGroup.querySelectorAll('.chart-action-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                   
                    if (chartType === 'weekly' || chartType === 'monthly') {
                        updateTimeChart(chartType);
                    } else {
                        updateDistributionChart(chartType);
                    }
                });
            });
        }
        
       
        function updateTimeChart(type) {
            chartType = type;
            
         
            weeklyChartInstance.data.labels = type === 'weekly' 
                ? Array.from({length: 52}, (_, i) => `Week ${i + 1}`)
                : ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            
         
            weeklyChartInstance.data.datasets[0].data = type === 'weekly' 
                ? <?php echo json_encode(array_values($weekly_data)); ?>
                : <?php echo json_encode(array_values($monthly_data)); ?>;
            
            weeklyChartInstance.update();
        }
     
        function updateDistributionChart(type) {
            distributionType = type;
            
            const chartWrapper = document.querySelector('.chart-wrapper');
            
         
            chartWrapper.classList.add('fade-out');
            
            setTimeout(() => {
                
                if (distributionChartInstance) {
                    distributionChartInstance.destroy();
                }
                
            
                const statusData = [
                    <?php echo $status_counts['completed']; ?>,
                    <?php echo $status_counts['in_progress']; ?>,
                    <?php echo $status_counts['pending']; ?>
                ];
                
                const allLabels = ['Completed', 'In Progress', 'Pending'];
                const allColors = ['rgba(16, 185, 129, 0.8)', 'rgba(59, 130, 246, 0.8)', 'rgba(245, 158, 11, 0.8)'];
                const allBorderColors = ['#10b981', '#3b82f6', '#f59e0b'];
                
                const filteredLabels = [];
                const filteredData = [];
                const filteredColors = [];
                const filteredBorderColors = [];
                
                statusData.forEach((value, index) => {
                    if (value > 0) {
                        filteredLabels.push(allLabels[index]);
                        filteredData.push(value);
                        filteredColors.push(allColors[index]);
                        filteredBorderColors.push(allBorderColors[index]);
                    }
                });
                
               
                const distributionCtx = document.getElementById('distributionChart').getContext('2d');
                
                let chartConfig = {
                    type: type,
                    data: {
                        labels: filteredLabels.length > 0 ? filteredLabels : ['No Entries'],
                        datasets: [{
                            label: 'Entry Count',
                            data: filteredData.length > 0 ? filteredData : [1],
                            backgroundColor: filteredColors.length > 0 ? filteredColors : ['rgba(200, 200, 200, 0.8)'],
                            borderColor: filteredBorderColors.length > 0 ? filteredBorderColors : ['#c8c8c8'],
                            borderWidth: 2,
                            hoverOffset: type === 'bar' ? 0 : 15
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: {
                            duration: 600,
                            easing: 'easeInOutQuart'
                        },
                        plugins: {
                            legend: {
                                position: type === 'bar' ? 'top' : 'bottom',
                                labels: {
                                    usePointStyle: true,
                                    padding: 15,
                                    font: {
                                        size: 12,
                                        weight: '500'
                                    },
                                    color: '#64748b'
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.label + ': ' + context.parsed.y || context.parsed + ' entries';
                                    }
                                }
                            }
                        }
                    }
                };
                
              
                if (type === 'bar') {
                    chartConfig.options.scales = {
                        y: {
                            beginAtZero: true,
                            grid: {
                                drawBorder: false,
                                color: 'rgba(0, 0, 0, 0.05)'
                            },
                            ticks: {
                                font: {
                                    size: 11
                                },
                                color: '#64748b'
                            }
                        },
                        x: {
                            grid: {
                                display: false,
                                drawBorder: false
                            },
                            ticks: {
                                font: {
                                    size: 11
                                },
                                color: '#64748b'
                            }
                        }
                    };
                }
                
                distributionChartInstance = new Chart(distributionCtx, chartConfig);
             
                chartWrapper.classList.remove('fade-out');
                chartWrapper.classList.add('fade-in');
             
                setTimeout(() => {
                    chartWrapper.classList.remove('fade-in');
                }, 500);
           
                const distributionChartCanvas = document.getElementById('distributionChart');
                if (distributionChartCanvas) {
                    distributionChartCanvas.onclick = null;
                    distributionChartCanvas.addEventListener('click', function(evt) {
                        const elements = distributionChartInstance.getElementsAtEventForMode(evt, 'nearest', {intersect: true}, true);
                        
                        if (elements.length > 0) {
                            const element = elements[0];
                            const label = distributionChartInstance.data.labels[element.index];
                            const value = distributionChartInstance.data.datasets[0].data[element.index];
                            const chartType = distributionType;
                            
                            showDistributionChartDetails(label, value, chartType);
                        }
                    });
                }
            }, 300);
        }
        
        function setupMilestones() {
            const milestonesContainer = document.getElementById('progressMilestones');
            const milestones = [
                { percentage: 25, label: '25%' },
                { percentage: 50, label: 'Halfway' },
                { percentage: 75, label: '75%' },
                { percentage: 100, label: 'Complete' }
            ];
            
            milestones.forEach(milestone => {
                const marker = document.createElement('div');
                marker.className = 'milestone-marker';
                marker.style.left = `${milestone.percentage}%`;
                
                if (milestone.percentage <= <?php echo $progress_percentage; ?>) {
                    marker.classList.add('active');
                }
                
                const label = document.createElement('div');
                label.className = 'milestone-label';
                label.style.left = `${milestone.percentage}%`;
                label.textContent = milestone.label;
                
                if (milestone.percentage <= <?php echo $progress_percentage; ?>) {
                    label.classList.add('active');
                }
                
                milestonesContainer.appendChild(marker);
                milestonesContainer.appendChild(label);
            });
        }
        
        function animateProgress() {
            const progressFill = document.getElementById('progressFill');
            const progressPercentage = document.getElementById('progressPercentage');
            const currentPercentage = <?php echo $progress_percentage; ?>;
            let animatedPercentage = 0;
            
            const animation = setInterval(() => {
                if (animatedPercentage >= currentPercentage) {
                    clearInterval(animation);
                    progressPercentage.textContent = currentPercentage + '%';
                } else {
                    animatedPercentage++;
                    progressFill.style.width = animatedPercentage + '%';
                    progressPercentage.textContent = animatedPercentage + '%';
                }
            }, 20);
        }
        
    
        function sortSkills(method) {
            const skillsContainer = document.querySelector('.skills-breakdown');
            const skillItems = Array.from(skillsContainer.querySelectorAll('.skill-item'));
            
            if (method === 'hours') {
                skillItems.sort((a, b) => {
                    const aHours = parseFloat(a.dataset.hours);
                    const bHours = parseFloat(b.dataset.hours);
                    return bHours - aHours;
                });
            } else {
                skillItems.sort((a, b) => {
                    const aName = a.dataset.name.toLowerCase();
                    const bName = b.dataset.name.toLowerCase();
                    return aName.localeCompare(bName);
                });
            }
            
         
            skillItems.forEach(item => skillsContainer.appendChild(item));
            
         
            document.querySelectorAll('.chart-actions .chart-action-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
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
      
        setInterval(() => {
          
         
            const now = new Date();
            const timeElement = document.querySelector('.progress-header p');
            if (timeElement) {
                timeElement.innerHTML = `Last updated: ${now.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}`;
            }
        }, 60000); 

   
        function setupChartClickListeners() {
            const weeklyChartCanvas = document.getElementById('weeklyChart');
            const distributionChartCanvas = document.getElementById('distributionChart');
            
            if (weeklyChartCanvas) {
                weeklyChartCanvas.addEventListener('click', function(evt) {
                    const canvasPosition = Chart.helpers.getRelativePosition(evt, weeklyChartInstance);
                    const dataX = weeklyChartInstance.scales.x.getValueForPixel(canvasPosition.x);
                    const dataY = weeklyChartInstance.scales.y.getValueForPixel(canvasPosition.y);
                    
                    if (dataX !== undefined && dataY !== undefined) {
                        const label = weeklyChartInstance.data.labels[Math.round(dataX)];
                        const value = weeklyChartInstance.data.datasets[0].data[Math.round(dataX)];
                        
                        if (label && value) {
                            showWeeklyChartDetails(label, value);
                        }
                    }
                });
            }
            
            if (distributionChartCanvas) {
                distributionChartCanvas.addEventListener('click', function(evt) {
                    const canvasPosition = Chart.helpers.getRelativePosition(evt, distributionChartInstance);
                    const dataX = distributionChartInstance.scales && distributionChartInstance.scales.x 
                        ? distributionChartInstance.scales.x.getValueForPixel(canvasPosition.x)
                        : null;
                    const dataY = distributionChartInstance.scales && distributionChartInstance.scales.y 
                        ? distributionChartInstance.scales.y.getValueForPixel(canvasPosition.y)
                        : null;
                    
                   
                    const elements = distributionChartInstance.getElementsAtEventForMode(evt, 'nearest', {intersect: true}, true);
                    
                    if (elements.length > 0) {
                        const element = elements[0];
                        const label = distributionChartInstance.data.labels[element.index];
                        const value = distributionChartInstance.data.datasets[0].data[element.index];
                        const chartType = distributionType;
                        
                        showDistributionChartDetails(label, value, chartType);
                    }
                });
            }
        }

        function showWeeklyChartDetails(label, value) {
            const title = chartType === 'weekly' ? 'Weekly Progress Details' : 'Monthly Progress Details';
            const content = `
                <div style="padding: 1rem 0;">
                    <div style="margin-bottom: 1.5rem;">
                        <h4 style="font-size: 0.875rem; color: #64748b; font-weight: 500; margin-bottom: 0.5rem;">Period</h4>
                        <p style="font-size: 1.25rem; font-weight: 600;">${label}</p>
                    </div>
                    <div style="margin-bottom: 1.5rem;">
                        <h4 style="font-size: 0.875rem; color: #64748b; font-weight: 500; margin-bottom: 0.5rem;">Hours Completed</h4>
                        <p style="font-size: 1.25rem; font-weight: 600; color: #667eea;">${value} hours</p>
                    </div>
                    <div style="background: #f1f5f9; border-radius: 0.5rem; padding: 1rem;">
                        <p style="font-size: 0.875rem; color: #475569;">
                            You logged <strong>${value} hours</strong> during <strong>${label}</strong>. 
                            ${value > 0 ? `That's an excellent effort! Keep up the good work.` : `No entries found for this period. Start logging your tasks!`}
                        </p>
                    </div>
                </div>
            `;
            
            document.getElementById('chartModalTitle').textContent = title;
            document.getElementById('chartModalContent').innerHTML = content;
            document.getElementById('chartDetailsModal').style.display = 'flex';
        }

    
        function showDistributionChartDetails(label, value, chartType) {
            const statusEmojis = {
                'Completed': '✓',
                'In Progress': '⏳',
                'Pending': '⭕'
            };
            
            const statusColors = {
                'Completed': '#10b981',
                'In Progress': '#3b82f6',
                'Pending': '#f59e0b'
            };
            
            const total = distributionChartInstance.data.datasets[0].data.reduce((a, b) => a + b, 0);
            const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
            
            const content = `
                <div style="padding: 1rem 0;">
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem;">
                        <div style="width: 40px; height: 40px; border-radius: 50%; background: ${statusColors[label] || '#667eea'}; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.25rem; font-weight: bold;">
                            ${statusEmojis[label] || '•'}
                        </div>
                        <div>
                            <h4 style="font-size: 0.875rem; color: #64748b; font-weight: 500;">Status</h4>
                            <p style="font-size: 1.25rem; font-weight: 600;">${label}</p>
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                        <div>
                            <h4 style="font-size: 0.875rem; color: #64748b; font-weight: 500; margin-bottom: 0.5rem;">Count</h4>
                            <p style="font-size: 1.25rem; font-weight: 600;">${value} entries</p>
                        </div>
                        <div>
                            <h4 style="font-size: 0.875rem; color: #64748b; font-weight: 500; margin-bottom: 0.5rem;">Percentage</h4>
                            <p style="font-size: 1.25rem; font-weight: 600;">${percentage}%</p>
                        </div>
                    </div>

                    <div style="background: #f1f5f9; border-radius: 0.5rem; padding: 1rem; margin-bottom: 1rem;">
                        <div style="width: 100%; height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden;">
                            <div style="width: ${percentage}%; height: 100%; background: ${statusColors[label] || '#667eea'}; transition: width 0.3s ease;"></div>
                        </div>
                        <p style="font-size: 0.75rem; color: #64748b; margin-top: 0.5rem;">${percentage}% of total entries</p>
                    </div>

                    <div style="background: #f0fdf4; border-left: 4px solid #10b981; padding: 1rem; border-radius: 0.25rem;">
                        <p style="font-size: 0.875rem; color: #166534;">
                            <strong>Chart Type:</strong> ${chartType.charAt(0).toUpperCase() + chartType.slice(1)}<br>
                            <strong>Total Entries:</strong> ${total}
                        </p>
                    </div>
                </div>
            `;
            
            document.getElementById('chartModalTitle').textContent = `${label} - Distribution Details`;
            document.getElementById('chartModalContent').innerHTML = content;
            document.getElementById('chartDetailsModal').style.display = 'flex';
        }

    
        function closeChartDetailsModal() {
            document.getElementById('chartDetailsModal').style.display = 'none';
        }

    
        function openEstimatedCompletionModal() {
            document.getElementById('completionModal').style.display = 'flex';
        }

    
        function closeEstimatedCompletionModal() {
            document.getElementById('completionModal').style.display = 'none';
        }

     
        window.addEventListener('click', function(event) {
            const chartModal = document.getElementById('chartDetailsModal');
            const completionModal = document.getElementById('completionModal');
            const exportModal = document.getElementById('exportModal');
            
            if (event.target === chartModal) {
                chartModal.style.display = 'none';
            }
            if (event.target === completionModal) {
                completionModal.style.display = 'none';
            }
            if (event.target === exportModal) {
                exportModal.style.display = 'none';
            }
        });
    </script>
</body>
</html>