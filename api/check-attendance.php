<?php
// Set Philippine timezone FIRST before anything else
date_default_timezone_set('Asia/Manila');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set JSON header immediately
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('X-Content-Type-Options: nosniff');

ob_start();

// Custom error handler to catch all errors
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log("PHP Error [$errno]: $errstr in $errfile on line $errline");
    return false;
});

try {
    error_log('========== CHECK-ATTENDANCE API CALLED ==========');
    error_log('Time: ' . date('Y-m-d H:i:s'));
    error_log('Method: ' . $_SERVER['REQUEST_METHOD']);
    error_log('Session ID: ' . session_id());
    error_log('Session user_id: ' . ($_SESSION['user_id'] ?? 'NOT SET'));

    $session_file = __DIR__ . '/../includes/session.php';
    $config_file  = __DIR__ . '/../config/database.php';

    error_log("Including session file: $session_file");
    if (!file_exists($session_file)) throw new Exception("Session file not found: $session_file");
    require_once $session_file;

    error_log("Including config file: $config_file");
    if (!file_exists($config_file)) throw new Exception("Config file not found: $config_file");
    require_once $config_file;

    error_log('Files included successfully');
    error_log('Session user_id after includes: ' . ($_SESSION['user_id'] ?? 'NOT SET'));

    if (!isset($_SESSION['user_id'])) {
        error_log('ERROR: User not authenticated');
        http_response_code(401);
        throw new Exception('User not authenticated - please log in again');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        error_log('ERROR: Invalid request method: ' . $_SERVER['REQUEST_METHOD']);
        http_response_code(405);
        throw new Exception('Invalid request method. POST required.');
    }

    $raw_input = file_get_contents('php://input');
    error_log('Raw input length: ' . strlen($raw_input));
    error_log('Raw input: ' . substr($raw_input, 0, 200));

    $input = json_decode($raw_input, true);
    if (!$input || !is_array($input)) {
        error_log('ERROR: Invalid JSON input: ' . $raw_input);
        http_response_code(400);
        throw new Exception('Invalid JSON format in request: ' . json_last_error_msg());
    }

    $user_id  = $_SESSION['user_id'];
    $action   = isset($input['action']) ? trim($input['action']) : 'checkin';
    $lat      = floatval($input['lat']      ?? 0);
    $lng      = floatval($input['lng']      ?? 0);
    $accuracy = floatval($input['accuracy'] ?? 0);

    error_log("Parsed input - user_id=$user_id, action=$action, lat=$lat, lng=$lng, accuracy=$accuracy");

    $valid_actions = ['checkin', 'checkout', 'lunch_out', 'lunch_in', 'absent', 'halfday', 'auto_absent_sweep'];
    if (!in_array($action, $valid_actions)) {
        error_log("ERROR: Invalid action: $action");
        http_response_code(400);
        throw new Exception('Invalid action. Use: ' . implode(', ', $valid_actions));
    }

    try {
        error_log("Attempting database connection - Host: " . DB_HOST . ", DB: " . DB_NAME);
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        error_log('Database connection established successfully');
        $pdo->exec("SET time_zone = '+08:00'");
        error_log('MySQL timezone set to Asia/Manila');

    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        http_response_code(500);
        throw new Exception('Database connection failed: ' . $e->getMessage());
    }

} catch (Exception $e) {
    ob_end_clean();
    $error_msg     = $e->getMessage();
    $response_code = http_response_code() ?: 500;

    error_log("API Exception ($response_code): $error_msg");
    error_log("Stack trace: " . $e->getTraceAsString());

    http_response_code($response_code);
    echo json_encode([
        'success'    => false,
        'message'    => $error_msg,
        'error_code' => $response_code,
        'timestamp'  => date('Y-m-d H:i:s')
    ]);
    error_log('========== API REQUEST ENDED WITH ERROR ==========');
    exit();
}


$current_date = date('Y-m-d');

// ─────────────────────────────────────────────────────────────────────────────
// TIME-WINDOW HELPERS
// ─────────────────────────────────────────────────────────────────────────────
$cur_h  = (int) date('H');   // 0-23
$cur_m  = (int) date('i');   // 0-59
$cur_hm = $cur_h * 60 + $cur_m; // minutes since midnight

function inWindow(int $startH, int $startM, int $endH, int $endM, int $hm): bool {
    return $hm >= ($startH * 60 + $startM) && $hm < ($endH * 60 + $endM);
}

// ─────────────────────────────────────────────────────────────────────────────
// MORNING CHECK-IN  (07:50 – 10:00; absent if past 10:00)
// ─────────────────────────────────────────────────────────────────────────────
if ($action === 'checkin') {
    try {
        $stmt = $pdo->prepare("SELECT id, check_in FROM attendance WHERE user_id = ? AND DATE(check_in) = ?");
        $stmt->execute([$user_id, $current_date]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $check_in_time = date('h:i A', strtotime($existing['check_in']));
            ob_end_clean();
            echo json_encode([
                'success'           => true,
                'message'           => 'Already checked in today',
                'time'              => $check_in_time,
                'already_checked_in'=> true
            ]);
        } elseif (!inWindow(7, 50, 10, 0, $cur_hm)) {
            // Outside the allowed check-in window
            ob_end_clean();
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $cur_hm < (7*60+50)
                    ? 'Check-in window not yet open (opens 7:50 AM)'
                    : 'Check-in window closed (was 7:50 AM – 10:00 AM)'
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO attendance (user_id, check_in, location_lat, location_lng, accuracy, status, created_at)
                VALUES (?, NOW(), ?, ?, ?, 'present', NOW())
            ");
            $executeResult = $stmt->execute([$user_id, $lat, $lng, $accuracy]);

            if (!$executeResult) {
                throw new Exception('Failed to insert attendance record: ' . json_encode($stmt->errorInfo()));
            }

            ob_end_clean();
            echo json_encode([
                'success' => true,
                'message' => 'Checked in successfully',
                'time'    => date('h:i A')
            ]);
        }
    } catch (Exception $e) {
        ob_end_clean();
        error_log('Check-in error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Check-in error: ' . $e->getMessage()]);
    }

// ─────────────────────────────────────────────────────────────────────────────
// LUNCH CHECK-OUT  (11:50 AM – 1:00 PM)
// ─────────────────────────────────────────────────────────────────────────────
} elseif ($action === 'lunch_out') {
    try {
        if (!inWindow(11, 50, 13, 0, $cur_hm)) {
            ob_end_clean();
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Lunch check-out window is 11:50 AM – 1:00 PM only'
            ]);
        } else {
            $stmt = $pdo->prepare("
                SELECT id FROM attendance
                WHERE user_id = ? AND DATE(check_in) = ? AND lunch_out IS NULL AND check_out IS NULL
            ");
            $stmt->execute([$user_id, $current_date]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$record) {
                ob_end_clean();
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'No active morning check-in found, or lunch already checked out']);
            } else {
                $stmt = $pdo->prepare("UPDATE attendance SET lunch_out = NOW() WHERE id = ? AND user_id = ?");
                $stmt->execute([$record['id'], $user_id]);
                ob_end_clean();
                echo json_encode(['success' => true, 'message' => 'Lunch check-out recorded', 'time' => date('h:i A')]);
            }
        }
    } catch (Exception $e) {
        ob_end_clean();
        error_log('Lunch checkout error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Lunch check-out error: ' . $e->getMessage()]);
    }

// ─────────────────────────────────────────────────────────────────────────────
// LUNCH CHECK-IN  (1:00 PM – 1:20 PM)
// ─────────────────────────────────────────────────────────────────────────────
} elseif ($action === 'lunch_in') {
    try {
        if (!inWindow(13, 0, 13, 20, $cur_hm)) {
            ob_end_clean();
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Lunch check-in window is 1:00 PM – 1:20 PM only'
            ]);
        } else {
            $stmt = $pdo->prepare("
                SELECT id FROM attendance
                WHERE user_id = ? AND DATE(check_in) = ? AND lunch_out IS NOT NULL AND lunch_in IS NULL AND check_out IS NULL
            ");
            $stmt->execute([$user_id, $current_date]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$record) {
                ob_end_clean();
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'No lunch check-out found, or lunch already resumed']);
            } else {
                $stmt = $pdo->prepare("UPDATE attendance SET lunch_in = NOW() WHERE id = ? AND user_id = ?");
                $stmt->execute([$record['id'], $user_id]);
                ob_end_clean();
                echo json_encode(['success' => true, 'message' => 'Lunch check-in recorded — welcome back!', 'time' => date('h:i A')]);
            }
        }
    } catch (Exception $e) {
        ob_end_clean();
        error_log('Lunch check-in error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Lunch check-in error: ' . $e->getMessage()]);
    }

// ─────────────────────────────────────────────────────────────────────────────
// PM CHECK-OUT  (5:00 PM – 5:59 PM)
// ─────────────────────────────────────────────────────────────────────────────
} elseif ($action === 'checkout') {
    try {
        if (!inWindow(17, 0, 18, 0, $cur_hm)) {
            ob_end_clean();
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'PM check-out window is 5:00 PM – 5:59 PM only'
            ]);
        } else {
            $stmt = $pdo->prepare("
                SELECT id FROM attendance WHERE user_id = ? AND DATE(check_in) = ? AND check_out IS NULL
            ");
            $stmt->execute([$user_id, $current_date]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$record) {
                ob_end_clean();
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'No active check-in found for today']);
            } else {
                $stmt = $pdo->prepare("UPDATE attendance SET check_out = NOW() WHERE user_id = ? AND DATE(check_in) = ?");
                $stmt->execute([$user_id, $current_date]);
                ob_end_clean();
                echo json_encode(['success' => true, 'message' => 'Checked out successfully', 'time' => date('h:i A')]);
            }
        }
    } catch (Exception $e) {
        ob_end_clean();
        error_log('Checkout error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Checkout error: ' . $e->getMessage()]);
    }

// ─────────────────────────────────────────────────────────────────────────────
// MARK ABSENT or HALF-DAY (client-triggered by auto-logic)
//
//  Half-day rule:
//    User checked in morning (check_in IS NOT NULL)
//    AND did lunch_out (lunch_out IS NOT NULL)
//    AND did NOT return from lunch (lunch_in IS NULL)
//    AND past 1:20 PM deadline
//    → status = 'halfday'
//
//  Full absent rule:
//    User never checked in at all, OR is fully absent scenario
//    → status = 'absent'
// ─────────────────────────────────────────────────────────────────────────────
} elseif ($action === 'absent') {
    try {
        // Check if there is an existing record today
        $stmt = $pdo->prepare("
            SELECT id, check_in, lunch_out, lunch_in, check_out, status
            FROM attendance
            WHERE user_id = ? AND DATE(check_in) = ?
        ");
        $stmt->execute([$user_id, $current_date]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            // No check-in record at all — insert a pure absent row
            $stmt = $pdo->prepare("
                INSERT INTO attendance (user_id, check_in, status, notes, created_at)
                VALUES (?, NOW(), 'absent', '__auto_absent__', NOW())
            ");
            $stmt->execute([$user_id]);
            ob_end_clean();
            echo json_encode(['success' => true, 'message' => 'Marked absent — no morning check-in recorded']);
        } elseif (in_array($record['status'], ['absent', 'halfday'])) {
            // Already handled
            ob_end_clean();
            echo json_encode(['success' => true, 'message' => 'Already handled', 'already_handled' => true]);
        } else {
            // Has a check-in record — determine if halfday or absent
            $isHalfDay = !empty($record['check_in'])
                      && !empty($record['lunch_out'])
                      && empty($record['lunch_in'])
                      && empty($record['check_out']);

            $newStatus = $isHalfDay ? 'halfday' : 'absent';

            $stmt = $pdo->prepare("
                UPDATE attendance SET status = ?, check_out = NULL
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$newStatus, $record['id'], $user_id]);

            ob_end_clean();
            echo json_encode([
                'success'  => true,
                'status'   => $newStatus,
                'halfday'  => $isHalfDay,
                'message'  => $isHalfDay
                    ? 'Marked as Half-Day — morning present, did not return from lunch'
                    : 'Marked as Absent — no PM check-out recorded within allowed window'
            ]);
        }
    } catch (Exception $e) {
        ob_end_clean();
        error_log('Absent/halfday mark error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Mark error: ' . $e->getMessage()]);
    }

// ─────────────────────────────────────────────────────────────────────────────
// EXPLICIT HALF-DAY ACTION (called directly by auto-logic after 1:20 PM)
// ─────────────────────────────────────────────────────────────────────────────
} elseif ($action === 'halfday') {
    try {
        $stmt = $pdo->prepare("
            SELECT id, lunch_out, lunch_in, check_out, status
            FROM attendance
            WHERE user_id = ? AND DATE(check_in) = ?
        ");
        $stmt->execute([$user_id, $current_date]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            ob_end_clean();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No attendance record found for today']);
        } elseif (in_array($record['status'], ['halfday', 'absent'])) {
            ob_end_clean();
            echo json_encode(['success' => true, 'message' => 'Already marked', 'already_handled' => true]);
        } else {
            // Must have had lunch_out but no lunch_in to be a valid halfday
            $validHalfDay = !empty($record['lunch_out'])
                         && empty($record['lunch_in'])
                         && empty($record['check_out']);

            if (!$validHalfDay) {
                ob_end_clean();
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Does not qualify for half-day status']);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE attendance
                    SET status = 'halfday', check_out = NULL, notes = '__auto_halfday__'
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([$record['id'], $user_id]);
                ob_end_clean();
                echo json_encode([
                    'success' => true,
                    'status'  => 'halfday',
                    'message' => 'Marked Half-Day — morning present, did not return from lunch by 1:20 PM'
                ]);
            }
        }
    } catch (Exception $e) {
        ob_end_clean();
        error_log('Half-day mark error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Half-day error: ' . $e->getMessage()]);
    }

// ─────────────────────────────────────────────────────────────────────────────
// AUTO ABSENT SWEEP (server-side safety net, run at/after 6 PM)
// Also marks half-day for those who had morning + lunch_out but no lunch_in
// ─────────────────────────────────────────────────────────────────────────────
} elseif ($action === 'auto_absent_sweep') {
    try {
        $current_hour = (int) date('H');
        if ($current_hour < 18) {
            ob_end_clean();
            echo json_encode([
                'success' => true,
                'message' => 'Sweep skipped — it is not yet 6:00 PM',
                'swept'   => 0
            ]);
        } else {
            // Half-day: checked in + had lunch_out but never came back (no lunch_in, no check_out)
            $stmt = $pdo->prepare("
                UPDATE attendance
                SET status = 'halfday', notes = COALESCE(notes, '__auto_halfday__')
                WHERE DATE(check_in) = ?
                  AND check_in IS NOT NULL
                  AND lunch_out IS NOT NULL
                  AND lunch_in IS NULL
                  AND check_out IS NULL
                  AND status NOT IN ('absent','halfday','excused','holiday','suspended')
            ");
            $stmt->execute([$current_date]);
            $halfSwept = $stmt->rowCount();

            // Full absent: checked in but no check_out (and not already halfday/absent)
            $stmt = $pdo->prepare("
                UPDATE attendance
                SET status = 'absent'
                WHERE DATE(check_in) = ?
                  AND check_out IS NULL
                  AND status NOT IN ('absent','halfday','excused','holiday','suspended')
            ");
            $stmt->execute([$current_date]);
            $absentSwept = $stmt->rowCount();

            ob_end_clean();
            echo json_encode([
                'success'      => true,
                'message'      => "Sweep complete — {$halfSwept} half-day, {$absentSwept} absent record(s) updated",
                'halfday_swept'=> $halfSwept,
                'absent_swept' => $absentSwept,
                'swept'        => $halfSwept + $absentSwept,
            ]);
        }
    } catch (Exception $e) {
        ob_end_clean();
        error_log('Auto absent sweep error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Sweep error: ' . $e->getMessage()]);
    }

} else {
    ob_end_clean();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>