<?php
require_once '../config/config.php';
require_login();
$is_in_user_dir = true;


try {
    $user_id = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch();
    if ($user_data) {
        $_SESSION['photo'] = $user_data['profile_picture'] ? '../' . $user_data['profile_picture'] : null;
    }
} catch (Exception $e) {
   
}

$current_month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$current_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

if ($current_month < 1 || $current_month > 12) {
    $current_month = date('n');
}
if ($current_year < 2020 || $current_year > 2030) {
    $current_year = date('Y');
}

try {
    $user_id = $_SESSION['user_id'];
    $start_date = date('Y-m-01', mktime(0, 0, 0, $current_month, 1, $current_year));
    $end_date = date('Y-m-t', mktime(0, 0, 0, $current_month, 1, $current_year));
    
    $stmt = $pdo->prepare("
        SELECT * FROM ojt_entries 
        WHERE user_id = ? 
        AND entry_date BETWEEN ? AND ?
        ORDER BY entry_date DESC, created_at DESC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $entries = $stmt->fetchAll();
    
    $entries_by_date = [];
    foreach ($entries as $entry) {
        $date = $entry['entry_date'];
        if (!isset($entries_by_date[$date])) {
            $entries_by_date[$date] = [];
        }
        $entries_by_date[$date][] = $entry;
    }
} catch (Exception $e) {
    $entries = [];
    $entries_by_date = [];
}

// Handle AJAX requests - return JSON and exit
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    echo json_encode($entries_by_date);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar - Bench OJT Journey</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" type="image/x-icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <link rel="stylesheet" href="../assets/css/calendar.css">
    <link rel="icon" type="image/x-icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="../assets/js/theme.js"></script>
    <style>
        :root {
            --primary-color: #10b981;
            --primary-light: #34d399;
            --primary-gradient: linear-gradient(135deg, #34d399 0%, #10b981 100%);
        }

        /* ── Fix: make entry titles fully readable ── */
        .event-title {
            font-size: 0.72rem !important;
            font-weight: 600 !important;
            color: #1e293b !important;
            white-space: normal !important;
            overflow: hidden !important;
            word-break: break-word !important;
            line-height: 1.3 !important;
            text-overflow: unset !important;
            display: -webkit-box !important;
            -webkit-line-clamp: 3 !important;
            -webkit-box-orient: vertical !important;
        }

        .calendar-day {
            min-height: 140px !important;
            overflow: hidden !important;
        }

        .day-events {
            margin-top: 2rem !important;
            max-height: calc(140px - 2.75rem) !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            padding-right: 0.25rem !important;
        }

        .day-event {
            min-width: 0 !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        /* Thin subtle scrollbar */
        .day-events::-webkit-scrollbar { width: 3px; }
        .day-events::-webkit-scrollbar-track { background: transparent; }
        .day-events::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body>
    <div class="mobile-overlay" id="mobileOverlay"></div>
    
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content" id="mainContent">
        <div class="calendar-container">
            <div class="calendar-header">
                <div>
                    <h1 class="calendar-title">Calendar</h1>
                    <p style="color: #64748b; margin-top: 0.5rem;">View and manage your OJT schedule</p>
                </div>
                
                <div class="calendar-navigation">
                    <button class="calendar-nav-btn" id="prevMonth">
                        <i data-lucide="chevron-left"></i>
                    </button>
                    
                    <div class="current-month-year" id="currentMonthYear">
                        <?php echo date('F Y', mktime(0, 0, 0, $current_month, 1, $current_year)); ?>
                    </div>
                    
                    <button class="calendar-nav-btn" id="nextMonth">
                        <i data-lucide="chevron-right"></i>
                    </button>
                    
                    <button class="calendar-nav-btn today" id="todayBtn">
                        <i data-lucide="calendar"></i>
                        <span style="margin-left: 0.5rem;">Today</span>
                    </button>
                    
                    <div class="view-toggle">
                        <button class="view-toggle-btn active" data-view="month">Month</button>
                        <button class="view-toggle-btn" data-view="week">Week</button>
                        <button class="view-toggle-btn" data-view="day">Day</button>
                    </div>
                </div>
            </div>
            
            <div class="calendar-stats">
                <div class="calendar-stat-card">
                    <div class="calendar-stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <i data-lucide="calendar"></i>
                    </div>
                    <div class="calendar-stat-content">
                        <h3 id="totalEntriesMonth"><?php echo count($entries); ?></h3>
                        <p>Entries this month</p>
                    </div>
                </div>
                
                <div class="calendar-stat-card">
                    <div class="calendar-stat-icon" style="background: linear-gradient(135deg, #10b981 0%, #34d399 100%);">
                        <i data-lucide="check-circle"></i>
                    </div>
                    <div class="calendar-stat-content">
                        <h3 id="completedEntriesMonth">
                            <?php 
                                $completed = array_filter($entries, function($entry) {
                                    return $entry['status'] === 'completed';
                                });
                                echo count($completed);
                            ?>
                        </h3>
                        <p>Completed tasks</p>
                    </div>
                </div>
                
                <div class="calendar-stat-card">
                    <div class="calendar-stat-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);">
                        <i data-lucide="clock"></i>
                    </div>
                    <div class="calendar-stat-content">
                        <h3 id="totalHoursMonth">
                            <?php 
                                $totalHours = array_sum(array_column($entries, 'hours_spent'));
                                echo $totalHours;
                            ?>
                        </h3>
                        <p>Hours logged</p>
                    </div>
                </div>
                
                <div class="calendar-stat-card">
                    <div class="calendar-stat-icon" style="background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);">
                        <i data-lucide="trending-up"></i>
                    </div>
                    <div class="calendar-stat-content">
                        <h3 id="busiestDay">-</h3>
                        <p>Busiest day</p>
                    </div>
                </div>
            </div>
            
            <div class="calendar-grid">
                <div class="days-header">
                    <div class="day-header">Sun</div>
                    <div class="day-header">Mon</div>
                    <div class="day-header">Tue</div>
                    <div class="day-header">Wed</div>
                    <div class="day-header">Thu</div>
                    <div class="day-header">Fri</div>
                    <div class="day-header">Sat</div>
                </div>
                
                <div class="days-grid" id="calendarGrid">
                </div>
            </div>
            
            <div class="selected-day-details" id="selectedDayDetails" style="display: none;">
                <div class="selected-day-header">
                    <div>
                        <h2 class="selected-day-title" id="selectedDayTitle">Selected Day</h2>
                        <div class="selected-date" id="selectedDate"></div>
                    </div>
                </div>
                
                <div class="day-entries-list" id="dayEntriesList">
                </div>
            </div>
        </div>
    </div>
    
    
    <script>
        let currentMonth = <?php echo $current_month; ?>;
        let currentYear = <?php echo $current_year; ?>;
        let selectedDay = null;
        let entriesByDate = <?php echo json_encode($entries_by_date); ?>;
        
        document.addEventListener('DOMContentLoaded', function() {
            generateCalendar();
            setupEventListeners();
            setupMobileSidebar();
            lucide.createIcons();
        });
        
        function generateCalendar() {
            const calendarGrid = document.getElementById('calendarGrid');
            calendarGrid.innerHTML = '';
            
            const firstDay = new Date(currentYear, currentMonth - 1, 1).getDay();
            const daysInMonth = new Date(currentYear, currentMonth, 0).getDate();
            const today = new Date();
            
            for (let i = 0; i < firstDay; i++) {
                const emptyDay = document.createElement('div');
                emptyDay.className = 'calendar-day empty';
                calendarGrid.appendChild(emptyDay);
            }
            
            for (let day = 1; day <= daysInMonth; day++) {
                const dayElement = document.createElement('div');
                dayElement.className = 'calendar-day';
                dayElement.dataset.day = day;
                dayElement.dataset.date = `${currentYear}-${currentMonth.toString().padStart(2, '0')}-${day.toString().padStart(2, '0')}`;
                
                if (currentYear === today.getFullYear() && 
                    currentMonth === today.getMonth() + 1 && 
                    day === today.getDate()) {
                    dayElement.classList.add('today');
                }
                
                if (selectedDay && day === selectedDay.getDate() && 
                    currentMonth === selectedDay.getMonth() + 1 && 
                    currentYear === selectedDay.getFullYear()) {
                    dayElement.classList.add('selected');
                }
                
                const dayNumber = document.createElement('div');
                dayNumber.className = 'day-number';
                dayNumber.textContent = day;
                dayElement.appendChild(dayNumber);
                
                const dateKey = `${currentYear}-${currentMonth.toString().padStart(2, '0')}-${day.toString().padStart(2, '0')}`;
                const dayEvents = entriesByDate[dateKey] || [];
                
                if (dayEvents.length > 0) {
                    const eventsContainer = document.createElement('div');
                    eventsContainer.className = 'day-events';
                    
                    dayEvents.slice(0, 2).forEach(event => {
                        const eventElement = document.createElement('div');
                        eventElement.className = `day-event ${event.status}`;
                        eventElement.title = event.title;
                        
                        eventElement.innerHTML = `
                            <div class="event-title">${event.title}</div>
                            <div class="event-time">
                                <span class="event-dot ${event.status}"></span>
                                ${event.hours_spent} hrs
                            </div>
                        `;
                        
                        eventElement.onclick = (e) => {
                            e.stopPropagation();
                            viewEntry(event.id);
                        };
                        
                        eventsContainer.appendChild(eventElement);
                    });
                    
                    if (dayEvents.length > 2) {
                        const eventCount = document.createElement('div');
                        eventCount.className = 'event-count';
                        eventCount.textContent = `+${dayEvents.length - 2}`;
                        dayElement.appendChild(eventCount);
                    }
                    
                    dayElement.appendChild(eventsContainer);
                }
                
                dayElement.onclick = () => selectDay(day);
                
                calendarGrid.appendChild(dayElement);
            }
            
            document.getElementById('currentMonthYear').textContent = 
                new Date(currentYear, currentMonth - 1).toLocaleDateString('en-US', { 
                    month: 'long', 
                    year: 'numeric' 
                });
        }
        
        function selectDay(day) {
            selectedDay = new Date(currentYear, currentMonth - 1, day);
            
            document.querySelectorAll('.calendar-day').forEach(el => {
                el.classList.remove('selected');
            });
            
            const selectedElement = document.querySelector(`.calendar-day[data-day="${day}"]:not(.empty)`);
            if (selectedElement) {
                selectedElement.classList.add('selected');
            }
            
            showDayDetails(selectedDay);
        }
        
        function showDayDetails(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            const dateKey = `${year}-${month}-${day}`;
            const dayEntries = entriesByDate[dateKey] || [];
            
            document.getElementById('selectedDayTitle').textContent = 
                date.toLocaleDateString('en-US', { weekday: 'long' });
            document.getElementById('selectedDate').textContent = 
                date.toLocaleDateString('en-US', { 
                    year: 'numeric', 
                    month: 'long', 
                    day: 'numeric' 
                });
            
            const entriesList = document.getElementById('dayEntriesList');
            
            if (dayEntries.length > 0) {
                entriesList.innerHTML = dayEntries.map(entry => `
                    <div class="day-entry-item ${entry.status}">
                        <div class="entry-content">
                            <div class="entry-title">${entry.title}</div>
                            <div class="entry-description">${entry.description}</div>
                            <div class="entry-meta">
                                <div class="entry-meta-item">
                                    <i data-lucide="clock" style="width: 14px; height: 14px;"></i>
                                    <span>${entry.hours_spent} hours</span>
                                </div>
                                <div class="entry-status-badge status-${entry.status}">
                                    ${entry.status.replace('_', ' ')}
                                </div>
                                ${entry.supervisor ? `
                                <div class="entry-meta-item">
                                    <i data-lucide="user" style="width: 14px; height: 14px;"></i>
                                    <span>${entry.supervisor}</span>
                                </div>
                                ` : ''}
                            </div>
                        </div>
                        <div class="entry-actions">
                            <button class="entry-action-btn" onclick="viewEntry(${entry.id})" title="View">
                                <i data-lucide="eye"></i>
                            </button>
                            <button class="entry-action-btn" onclick="editEntry(${entry.id})" title="Edit">
                                <i data-lucide="edit"></i>
                            </button>
                        </div>
                    </div>
                `).join('');
                
                lucide.createIcons();
            } else {
                entriesList.innerHTML = `
                    <div class="no-entries-message">
                        <i data-lucide="calendar"></i>
                        <h3 style="margin-bottom: 0.5rem;">No entries for this day</h3>
                        <p>You have not logged any OJT activities for this date.</p>
                    </div>
                `;
            }
            
            document.getElementById('selectedDayDetails').style.display = 'block';
        }
        
        function prevMonth() {
            currentMonth--;
            if (currentMonth < 1) {
                currentMonth = 12;
                currentYear--;
            }
            updateCalendar();
        }
        
        function nextMonth() {
            currentMonth++;
            if (currentMonth > 12) {
                currentMonth = 1;
                currentYear++;
            }
            updateCalendar();
        }
        
        function goToToday() {
            const today = new Date();
            currentMonth = today.getMonth() + 1;
            currentYear = today.getFullYear();
            selectedDay = today;
            updateCalendar();
            selectDay(today.getDate());
        }
        
        function updateCalendar() {
            // Fetch entries for the new month via AJAX
            fetch(`?month=${currentMonth}&year=${currentYear}&ajax=1`)
                .then(res => res.json())
                .then(data => {
                    entriesByDate = data;
                    generateCalendar();
                    updateCalendarStats();
                    window.history.pushState({}, '', `?month=${currentMonth}&year=${currentYear}`);
                })
                .catch(() => {
                    // fallback: still redraw with existing data
                    generateCalendar();
                    updateCalendarStats();
                    window.history.pushState({}, '', `?month=${currentMonth}&year=${currentYear}`);
                });
        }
        
        
        function viewEntry(id) {
            window.location.href = 'ojtentries.php?action=view&id=' + id;
        }
        
        function editEntry(id) {
            window.location.href = 'ojtentries.php?action=edit&id=' + id;
        }
        
        function updateCalendarStats() {
            const monthEntries = Object.values(entriesByDate).flat().filter(entry => {
               
                const entryDate = new Date(entry.entry_date + 'T00:00:00');
                return entryDate.getMonth() + 1 === currentMonth && 
                       entryDate.getFullYear() === currentYear;
            });
            
            document.getElementById('totalEntriesMonth').textContent = monthEntries.length;
            
            const completed = monthEntries.filter(e => e.status === 'completed').length;
            document.getElementById('completedEntriesMonth').textContent = completed;
            
            const totalHours = monthEntries.reduce((sum, entry) => sum + (parseFloat(entry.hours_spent) || 0), 0);
            document.getElementById('totalHoursMonth').textContent = totalHours;
            
            let busiestDay = '';
            let maxEntries = 0;
            for (const [date, entries] of Object.entries(entriesByDate)) {
                
                const entryDate = new Date(date + 'T00:00:00');
                if (entryDate.getMonth() + 1 === currentMonth && 
                    entryDate.getFullYear() === currentYear &&
                    entries.length > maxEntries) {
                    maxEntries = entries.length;
                    busiestDay = entryDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                }
            }
            
            document.getElementById('busiestDay').textContent = busiestDay || '-';
        }
        
        function setupEventListeners() {
            document.getElementById('prevMonth').onclick = prevMonth;
            document.getElementById('nextMonth').onclick = nextMonth;
            document.getElementById('todayBtn').onclick = goToToday;
            
            document.querySelectorAll('.view-toggle-btn').forEach(btn => {
                btn.onclick = function() {
                    document.querySelectorAll('.view-toggle-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    alert('Switched to ' + this.dataset.view + ' view\nIn a real implementation, this would change the calendar view.');
                };
            });
            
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
        
        setTimeout(() => {
            if (!selectedDay) {
                goToToday();
            }
        }, 100);
    </script>
</body>
</html>