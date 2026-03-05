<?php
// Set Philippine timezone
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    header('Location: ../auth/login.php');
    exit();
}

$current_page = 'attendance.php';

$company_name = "OBX Solution Technology";
$company_address = "3rd Floor, OBX Building, Tech District";
$target_lat = 8.4546642;  
$target_lng = 124.62339999999999; 
$allowed_radius = 100; 

require_once __DIR__ . '/../config/database.php';
$conn = getDBConnection();

$user_id = $_SESSION['user_id'];
$current_date = date('Y-m-d');

$query = "SELECT * FROM attendance WHERE user_id = '$user_id' AND DATE(check_in) = '$current_date'";
$result = $conn->query($query);
$today_attendance = $result->fetch_assoc();

$query = "
    SELECT a.*
    FROM attendance a
    WHERE a.user_id = '$user_id'
    ORDER BY a.check_in DESC
    LIMIT 30
";
$result = $conn->query($query);
$history = [];
while($row = $result->fetch_assoc()) {
    $history[] = $row; 
}


$query = "
    SELECT * FROM ojt_entries 
    WHERE user_id = '$user_id' 
    AND status = 'active'
    ORDER BY created_at DESC 
    LIMIT 1
";
$result = $conn->query($query);
$current_ojt_entry = $result->fetch_assoc();

$page_title = "Attendance Tracking";
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - OJT Journal</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/attendance.css">
    <link rel="stylesheet" href="../assets/css/dark-mode-enhanced.css">
    <style>
        /* Absent status badge — added for auto-absent feature */
        .status-badge.status-absent-badge {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        [data-theme="dark"] .status-badge.status-absent-badge {
            background: rgba(220, 38, 38, 0.15);
            color: #f87171;
            border-color: rgba(220, 38, 38, 0.3);
        }
        .status-badge.status-late-badge {
            background: #fffbeb;
            color: #d97706;
            border: 1px solid #fde68a;
        }
        [data-theme="dark"] .status-badge.status-late-badge {
            background: rgba(245, 158, 11, 0.15);
            color: #fbbf24;
            border-color: rgba(245, 158, 11, 0.3);
        }
        .status-badge.status-excused-badge {
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #bfdbfe;
        }
        [data-theme="dark"] .status-badge.status-excused-badge {
            background: rgba(59, 130, 246, 0.15);
            color: #60a5fa;
            border-color: rgba(59, 130, 246, 0.3);
        }
    </style>
    <link rel="icon" type="image/x-icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <script src="../assets/js/theme.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include_once __DIR__ . '/../includes/header.php'; ?>
    <?php include_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="main-content" id="mainContent">
        <div class="attendance-container">
            <div class="attendance-header">
                <div class="header-left">
                    <h1>
                        <i data-lucide="check-circle"></i>
                        Attendance Tracking
                    </h1>
                    <p class="subtitle">Automated attendance system with geofencing</p>
                </div>
                <div class="header-right">
                    <div class="date-badge">
                        <i data-lucide="calendar"></i>
                        <?php echo date('F d, Y'); ?>
                    </div>
                </div>
            </div>
            <div class="attendance-status-card">
                <div class="status-header">
                    <h2>Today's Attendance</h2>
                    <div class="status-indicator <?php echo $today_attendance ? 'status-present' : 'status-absent'; ?>">
                        <i data-lucide="<?php echo $today_attendance ? 'check-circle' : 'clock'; ?>"></i>
                        <?php echo $today_attendance ? 'Present' : 'Not Checked In'; ?>
                    </div>
                </div>
                <div class="status-details">
                    <div class="detail-item">
                        <i data-lucide="building"></i>
                        <div>
                            <span class="label">Current OJT Company</span>
                            <span class="value"><?php echo $current_ojt_entry['title'] ?? 'OBX Solution Technology'; ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <i data-lucide="map-pin"></i>
                        <div>
                            <span class="label">Location</span>
                            <span class="value"><?php echo $company_address; ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <i data-lucide="clock"></i>
                        <div>
                            <span class="label">Check-in Time</span>
                            <span class="value time-value">
                                <?php 
                                if ($today_attendance) {
                                    $noTime = in_array($today_attendance['status'], ['absent','excused']);
                                    echo $noTime ? '--:--' : date('h:i A', strtotime($today_attendance['check_in']));
                                } else {
                                    echo '--:--';
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <i data-lucide="log-out"></i>
                        <div>
                            <span class="label">Check-out Time</span>
                            <span class="value checkout-time-value">
                                <?php 
                                if ($today_attendance && in_array($today_attendance['status'], ['absent','excused'])) {
                                    echo '--:--';
                                } elseif ($today_attendance && $today_attendance['check_out']) {
                                    echo date('h:i A', strtotime($today_attendance['check_out']));
                                } else {
                                    echo '--:--';
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
                <button class="check-btn <?php echo $today_attendance ? 'checked' : ''; ?>" 
                        id="autoCheckBtn" 
                        onclick="checkAttendance()"
                        <?php echo $today_attendance ? 'disabled' : ''; ?>>
                    <div class="check-icon">
                        <i data-lucide="check-circle"></i>
                    </div>
                    <div class="check-text">
                        <span class="check-title">
                            <?php echo $today_attendance ? 'Already Checked In' : 'Auto Check Attendance'; ?>
                        </span>
                        <span class="check-subtitle">
                            <?php if($today_attendance): ?>
                                <?php if(in_array($today_attendance['status'], ['absent','excused'])): ?>
                                    Marked <?php echo ucfirst($today_attendance['status']); ?> for today
                                <?php else: ?>
                                    Checked at <?php echo date('h:i A', strtotime($today_attendance['check_in'])); ?>
                                <?php endif; ?>
                            <?php else: ?>
                                Automatically checks when at OBX Solution Technology
                            <?php endif; ?>
                        </span>
                    </div>
                </button>
                <div class="location-status" id="locationStatus">
                    <div class="location-icon">
                        <i data-lucide="map-pin"></i>
                    </div>
                    <div class="location-text">
                        <span class="location-title">Location Status</span>
                        <span class="location-subtitle" id="locationMessage">
                            Getting your location...
                        </span>
                    </div>
                    <div class="location-distance" id="distanceDisplay">
                        -- m away
                    </div>
                </div>
            </div>

            <div class="attendance-history">
                <div class="history-header">
                    <h2>Attendance History</h2>
                    <div class="stats">
                        <div class="stat-item">
                            <i data-lucide="calendar"></i>
                            <span>30 days</span>
                        </div>
                    </div>
                </div>
                
                <div class="table-container">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Day</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Duration</th>
                                <th>Location</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($history)): ?>
                                <tr>
                                    <td colspan="7" class="no-data">
                                        <i data-lucide="calendar-x"></i>
                                        <span>No attendance records found</span>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($history as $record): ?>
                                <tr>
                                    <td class="date-cell">
                                        <?php echo date('M d, Y', strtotime($record['check_in'])); ?>
                                    </td>
                                    <td class="day-cell">
                                        <?php echo date('D', strtotime($record['check_in'])); ?>
                                    </td>
                                    <?php $noTime = in_array($record['status'], ['absent', 'excused']); ?>
                                    <td class="time-cell">
                                        <?php if($noTime): ?>
                                            <span class="na">--:--</span>
                                        <?php else: ?>
                                            <i data-lucide="clock"></i>
                                            <?php echo date('h:i A', strtotime($record['check_in'])); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="time-cell">
                                        <?php if($noTime): ?>
                                            <span class="na">--:--</span>
                                        <?php elseif($record['check_out']): ?>
                                            <i data-lucide="clock"></i>
                                            <?php echo date('h:i A', strtotime($record['check_out'])); ?>
                                        <?php else: ?>
                                            <span class="na">--:--</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="duration-cell">
                                        <?php 
                                        if(!$noTime && $record['check_out']) {
                                            $check_in  = new DateTime($record['check_in']);
                                            $check_out = new DateTime($record['check_out']);
                                            $interval  = $check_in->diff($check_out);
                                            echo $interval->format('%hh %im');
                                        } else {
                                            echo '--:--';
                                        }
                                        ?>
                                    </td>
                                    <td class="location-cell">
                                        <i data-lucide="map-pin"></i>
                                        OBX Solution Technology
                                    </td>
                                    <td class="status-cell">
                                        <?php
                                        $st = $record['status'];
                                        $badgeClass = match($st) {
                                            'absent'  => 'status-absent-badge',
                                            'late'    => 'status-late-badge',
                                            'excused' => 'status-excused-badge',
                                            default   => 'status-present',
                                        };
                                        $icon = match($st) {
                                            'absent'  => 'x-circle',
                                            'late'    => 'clock',
                                            'excused' => 'clipboard',
                                            default   => 'check-circle',
                                        };
                                        $label = ucfirst($st);
                                        ?>
                                        <span class="status-badge <?php echo $badgeClass; ?>">
                                            <i data-lucide="<?php echo $icon; ?>"></i>
                                            <?php echo $label; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>


    <?php include_once __DIR__ . '/../includes/footer.php'; ?>

   
    <script>
     
        const TARGET_LAT = <?php echo $target_lat; ?>;
        const TARGET_LNG = <?php echo $target_lng; ?>;
        const ALLOWED_RADIUS = <?php echo $allowed_radius; ?>;
        
        let userLocation = null;
        let watchId = null;

       
        document.addEventListener('DOMContentLoaded', function() {
            if (!navigator.geolocation) {
                updateLocationStatus('Geolocation is not supported by your browser', 'error');
                return;
            }
            
           
            watchId = navigator.geolocation.watchPosition(
                handleLocationSuccess,
                handleLocationError,
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
            
            // Start the time-based absent/checkout checker
            // (fires even when GPS doesn't update, covers late site visits)
            startAutoCheckoutTimer();

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });

        function handleLocationSuccess(position) {
            userLocation = {
                lat: position.coords.latitude,
                lng: position.coords.longitude,
                accuracy: position.coords.accuracy
            };
            
        
            const distance = calculateDistance(
                userLocation.lat,
                userLocation.lng,
                TARGET_LAT,
                TARGET_LNG
            );
            
            console.log('Location update - Distance:', Math.round(distance) + 'm', 'Accuracy:', position.coords.accuracy);
            
            
            updateLocationStatus(distance);
            
            
            if (distance <= ALLOWED_RADIUS && !hasCheckedIn) {
                console.log('Within geofence! Automatically checking in...');
                
                setTimeout(() => {
                    autoCheckAttendance();
                }, 1000);
            }
            
            // Always pass distance so absent/checkout logic fires even when outside fence
            checkAutoCheckout(distance);
        }

        function handleLocationError(error) {
            let message = '';
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    message = 'Location permission denied. Please enable location services.';
                    break;
                case error.POSITION_UNAVAILABLE:
                    message = 'Location information unavailable.';
                    break;
                case error.TIMEOUT:
                    message = 'Location request timed out.';
                    break;
                default:
                    message = 'An unknown error occurred.';
                    break;
            }
            updateLocationStatus(message, 'error');
        }

        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371000; 
            const φ1 = lat1 * Math.PI / 180;
            const φ2 = lat2 * Math.PI / 180;
            const Δφ = (lat2 - lat1) * Math.PI / 180;
            const Δλ = (lon2 - lon1) * Math.PI / 180;

            const a = Math.sin(Δφ/2) * Math.sin(Δφ/2) +
                      Math.cos(φ1) * Math.cos(φ2) *
                      Math.sin(Δλ/2) * Math.sin(Δλ/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));

            return R * c;
        }

        function updateLocationStatus(distance, error = null) {
            const locationMessage = document.getElementById('locationMessage');
            const distanceDisplay = document.getElementById('distanceDisplay');
            
            if (error) {
                locationMessage.textContent = error;
                locationMessage.style.color = '#ef4444';
                distanceDisplay.textContent = 'Error';
                distanceDisplay.style.color = '#ef4444';
                return;
            }
            
            if (distance <= ALLOWED_RADIUS) {
                locationMessage.textContent = 'You are at OBX Solution Technology';
                locationMessage.style.color = '#22c55e';
                distanceDisplay.textContent = 'At location ✓';
                distanceDisplay.style.color = '#22c55e';
            } else {
                locationMessage.textContent = 'You are not at the required location';
                locationMessage.style.color = '#ef4444';
                distanceDisplay.textContent = Math.round(distance) + ' m away';
                distanceDisplay.style.color = '#ef4444';
            }
        }

        let hasCheckedIn = false;
        
        async function autoCheckAttendance() {
            const checkBtn = document.getElementById('autoCheckBtn');
            
          
            if (hasCheckedIn || checkBtn.disabled || checkBtn.classList.contains('checked')) {
                return;
            }
            
           
            if (!userLocation) {
                showNotification('Location not available. Please enable location services.', 'error');
                return;
            }
            
           
            hasCheckedIn = true;
            
       
            checkBtn.innerHTML = `
                <div class="check-icon">
                    <i data-lucide="loader" class="spinning"></i>
                </div>
                <div class="check-text">
                    <span class="check-title">Checking in...</span>
                    <span class="check-subtitle">Verifying location</span>
                </div>
            `;
            lucide.createIcons();
            
            let retries = 5;
            let success = false;
            let lastError = '';
            
            while (retries > 0 && !success) {
                try {
                    const requestData = {
                        action: 'checkin',
                        lat: userLocation.lat,
                        lng: userLocation.lng,
                        accuracy: userLocation.accuracy
                    };
                    
                    console.log(`Attempt ${6 - retries}/5: Sending check-in request`, requestData);
                    
                    const controller = new AbortController();
                    const timeoutId = setTimeout(() => controller.abort(), 15000); // 15 second timeout
                    
                    const response = await fetch('../api/check-attendance.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(requestData),
                        signal: controller.signal
                    });
                    
                    clearTimeout(timeoutId);
                    console.log(`Response status: ${response.status}`);
                    
                    if (!response.ok) {
                        throw new Error(`HTTP Error ${response.status}: ${response.statusText}`);
                    }
                    
                    const text = await response.text();
                    console.log('Raw response text:', text);
                    
                    if (!text) {
                        throw new Error('Empty response from server');
                    }
                    
                    const result = JSON.parse(text);
                    console.log('Parsed JSON response:', result);
                    
                    if (result.success) {
                    
                        checkBtn.classList.add('checked');
                        checkBtn.disabled = true;
                        checkBtn.innerHTML = `
                            <div class="check-icon">
                                <i data-lucide="check-circle"></i>
                            </div>
                            <div class="check-text">
                                <span class="check-title">Checked In</span>
                                <span class="check-subtitle">at ${result.time}</span>
                            </div>
                        `;
                        
                     
                        const statusIndicator = document.querySelector('.status-indicator');
                        if (statusIndicator) {
                            statusIndicator.className = 'status-indicator status-present';
                            const icon = statusIndicator.querySelector('i');
                            if (icon) {
                                icon.setAttribute('data-lucide', 'check-circle');
                            }
                            const statusText = statusIndicator.querySelector('span');
                            if (statusText) {
                                statusText.textContent = 'Present';
                            }
                        }
                
                        const timeValue = document.querySelector('.time-value');
                        if (timeValue) {
                            timeValue.textContent = result.time;
                        }
                        
                        lucide.createIcons();
                        
                 
                        showNotification('✓ Attendance checked in successfully!', 'success');
                        
                      
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                        
                        success = true;
                    } else if (result.already_checked_in) {
                       
                        checkBtn.classList.add('checked');
                        checkBtn.disabled = true;
                        showNotification(`Already checked in at ${result.time}`, 'success');
                        success = true;
                        
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    } else {
                        throw new Error(result.message || 'Check-in failed without error message');
                    }
                } catch (error) {
                    lastError = error.message;
                    console.error(`Check-in attempt ${6 - retries} failed:`, {
                        error: error.message,
                        stack: error.stack,
                        type: error.name
                    });
                    
                    retries--;
                    
                    if (retries > 0) {
                        const waitTime = 2000; 
                        console.log(`Retrying in 2 seconds... (${retries} attempts remaining)`);
                        showNotification(`Retrying... (${retries} attempts left)`, 'info');
                        
                     
                        await new Promise(resolve => setTimeout(resolve, waitTime));
                    }
                }
            }
            
            if (!success) {
                console.error('All check-in attempts failed. Last error:', lastError);
                resetCheckButton();
                hasCheckedIn = false;
            
                let errorMessage = 'Unable to check in. ';
                if (lastError.includes('HTTP')) {
                    errorMessage += 'Server error occurred.';
                } else if (lastError.includes('timeout') || lastError.includes('aborted')) {
                    errorMessage += 'Connection timeout. Please try again.';
                } else if (lastError.includes('Empty response')) {
                    errorMessage += 'Server did not respond properly.';
                } else if (lastError.includes('JSON')) {
                    errorMessage += 'Invalid server response.';
                } else {
                    errorMessage += lastError;
                }
                
                showNotification(errorMessage, 'error');
            }
        }

        // ── Auto-checkout / absent window constants (PH time) ──────────────
        // Checkout window : 17:00 (5:00 PM) – 17:59 (5:59 PM)
        // Hard cutoff     : 18:00 (6:00 PM) → mark absent if no checkout yet
        // Auto-checkout fires when the user is AT the location within window.
        // Absent fires when:
        //   a) User is OUTSIDE location during 5–6 PM window, OR
        //   b) It is 6:00 PM or later and checkout is still missing.
        // ─────────────────────────────────────────────────────────────────────

        let autoCheckoutFired  = false; // prevent duplicate checkout calls
        let autoAbsentFired    = false; // prevent duplicate absent calls

        /**
         * Called every time a location update arrives (and on page-load timer).
         * distance = metres from the geofence centre (pass null if unknown yet).
         */
        function checkAutoCheckout(distance) {
            const checkoutTimeValue = document.querySelector('.checkout-time-value');

            // Nothing to do if already checked out / marked absent on this page
            if (!checkoutTimeValue || checkoutTimeValue.textContent.trim() !== '--:--') return;

            // Also skip if the user never checked in today
            const checkinTimeValue = document.querySelector('.time-value');
            if (!checkinTimeValue || checkinTimeValue.textContent.trim() === '--:--') return;

            const now     = new Date();
            const hours   = now.getHours();   // 0-23, PH timezone (page timezone = Manila)
            const minutes = now.getMinutes();

            const inCheckoutWindow = (hours === 17);                   // 17:00 – 17:59
            const pastCutoff       = (hours >= 18);                    // 18:00+

            if (pastCutoff) {
                // ── 6:00 PM or later → always mark absent ──────────────────
                if (!autoAbsentFired) {
                    autoAbsentFired = true;
                    console.log('Past 6 PM cutoff — marking absent');
                    performAutoAbsent('No checkout recorded before 6:00 PM deadline');
                }
                return;
            }

            if (inCheckoutWindow) {
                if (distance !== null && distance <= ALLOWED_RADIUS) {
                    // ── Within geofence → auto checkout ────────────────────
                    if (!autoCheckoutFired) {
                        autoCheckoutFired = true;
                        console.log('In checkout window & at location — auto checkout');
                        performAutoCheckout();
                    }
                } else if (distance !== null && distance > ALLOWED_RADIUS) {
                    // ── Outside geofence during window → absent ─────────────
                    if (!autoAbsentFired) {
                        autoAbsentFired = true;
                        console.log('In checkout window but outside location — marking absent');
                        performAutoAbsent('Outside required location during checkout window (5–6 PM)');
                    }
                }
                // distance === null means location not yet known → wait for next update
            }
        }

        async function performAutoCheckout() {
            try {
                const response = await fetch('../api/check-attendance.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action: 'checkout',
                        lat: userLocation?.lat || 0,
                        lng: userLocation?.lng || 0
                    })
                });

                const result = await response.json();

                if (result.success) {
                    const checkoutTimeValue = document.querySelector('.checkout-time-value');
                    if (checkoutTimeValue) checkoutTimeValue.textContent = result.time;
                    showNotification('✓ Auto-checked out successfully!', 'success');
                    setTimeout(() => window.location.reload(), 2000);
                } else if (!result.success && result.message) {
                    console.warn('Auto-checkout response:', result.message);
                }
            } catch (error) {
                console.error('Auto-checkout error:', error);
                autoCheckoutFired = false; // allow retry on next location update
            }
        }

        async function performAutoAbsent(reason) {
            try {
                console.log('Marking absent — reason:', reason);
                const response = await fetch('../api/check-attendance.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action: 'absent',
                        lat: userLocation?.lat || 0,
                        lng: userLocation?.lng || 0
                    })
                });

                const result = await response.json();

                if (result.success && !result.already_handled) {
                    showNotification('⚠ Marked as Absent — ' + reason, 'error');
                    setTimeout(() => window.location.reload(), 3000);
                } else if (result.already_handled) {
                    // Already processed, just reload to refresh UI
                    setTimeout(() => window.location.reload(), 1000);
                }
            } catch (error) {
                console.error('Auto-absent error:', error);
                autoAbsentFired = false; // allow retry
            }
        }

        /**
         * Periodic checker that runs even when no new GPS update arrives.
         * This covers the scenario where the user opens the site at e.g. 5:30 PM
         * but GPS hasn't refreshed — we still need to act on the time.
         */
        function startAutoCheckoutTimer() {
            // Run immediately on load, then every 30 seconds
            runTimedAbsentCheck();
            setInterval(runTimedAbsentCheck, 30000);
        }

        function runTimedAbsentCheck() {
            // Pass the last known distance (or null if no location yet)
            let distance = null;
            if (userLocation) {
                distance = calculateDistance(
                    userLocation.lat, userLocation.lng,
                    TARGET_LAT, TARGET_LNG
                );
            }
            checkAutoCheckout(distance);
        }

        function checkAttendance() {
            if (!userLocation) {
                showNotification('Getting your location... Please wait.', 'warning');
                return;
            }
            
            const distance = calculateDistance(
                userLocation.lat,
                userLocation.lng,
                TARGET_LAT,
                TARGET_LNG
            );
            
            if (distance > ALLOWED_RADIUS) {
                showNotification(`You need to be at OBX Solution Technology (${Math.round(distance)}m away)`, 'error');
                return;
            }
            
            autoCheckAttendance();
        }

        function resetCheckButton() {
            const checkBtn = document.getElementById('autoCheckBtn');
            checkBtn.innerHTML = `
                <div class="check-icon">
                    <i data-lucide="check-circle"></i>
                </div>
                <div class="check-text">
                    <span class="check-title">Auto Check Attendance</span>
                    <span class="check-subtitle">Automatically checks when at OBX Solution Technology</span>
                </div>
            `;
            lucide.createIcons();
        }

        function showNotification(message, type = 'info') {
          
            const existing = document.querySelector('.notification-toast');
            if (existing) existing.remove();
            
         
            const notification = document.createElement('div');
            notification.className = `notification-toast notification-${type}`;
            notification.innerHTML = `
                <i data-lucide="${type === 'success' ? 'check-circle' : type === 'error' ? 'alert-circle' : 'info'}"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            lucide.createIcons();
            
         
            setTimeout(() => notification.classList.add('show'), 10);
            
        
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => notification.remove(), 300);
            }, 5000);
        }

        window.addEventListener('beforeunload', function() {
            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
            }
        });
    </script>
</body>
</html>