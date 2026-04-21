<?php
// BENCH_OJT_JOURNEY/includes/ReportGenerator.php

class ReportGenerator {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    /**
     * Get user details for report header
     */
    public function getUserDetails($user_id) {
        $stmt = $this->conn->prepare("
            SELECT id, name as full_name, email, department, company, position,
                   supervisor, student_id, start_date, end_date, ojt_hours
            FROM users WHERE id = ? AND role = 'student'
        ");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user) return null;

        // department_name fallback
        $user['department_name'] = $user['department'] ?? 'N/A';
        return $user;
    }

    /**
     * Get DTR data for a user for a month (optionally filtered by week)
     * Returns array keyed by day number (1-31)
     * Each record has: day, date, check_in, lunch_out, lunch_in, check_out, hours, status
     */
    public function getDTRData($user_id, $month, $year, $week = null) {
        // Ensure consistent timezone for future-date comparison
        $tz = date_default_timezone_get();
        date_default_timezone_set('Asia/Manila');
        // Build date range
        $firstDay = mktime(0, 0, 0, $month, 1, $year);
        $lastDay  = mktime(0, 0, 0, $month + 1, 0, $year);
        $daysInMonth = date('t', $firstDay);

        // Fetch all attendance records for this user in this month.
        // Strategy: fetch by exact date range using a BETWEEN on the resolved date.
        // `a.date` is the authoritative date column (stores the calendar date for
        // all record types, including absent where check_in may be NULL).
        // Falls back to DATE(check_in) for schemas that don't have `a.date`.
        // We detect which column exists once and build the query accordingly.
        static $hasDateCol = null;
        if ($hasDateCol === null) {
            $probe = $this->conn->query("SHOW COLUMNS FROM attendance LIKE 'date'");
            $hasDateCol = ($probe && $probe->num_rows > 0);
        }
        $dateExpr = $hasDateCol ? 'COALESCE(a.date, DATE(a.check_in))' : 'DATE(a.check_in)';
        $monthStart = sprintf('%04d-%02d-01', $year, $month);
        $monthEnd   = date('Y-m-t', strtotime($monthStart));
        $stmt = $this->conn->prepare("
            SELECT a.*,
                   ({$dateExpr}) AS att_date,
                   DAY({$dateExpr}) AS day_num
            FROM attendance a
            WHERE a.user_id = ?
              AND ({$dateExpr}) BETWEEN ? AND ?
            ORDER BY ({$dateExpr}) ASC
        ");
        $stmt->bind_param('iss', $user_id, $monthStart, $monthEnd);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Index by day — priority: present/late > excused > holiday > suspended > absent
        // Within same priority, prefer the record that has check_out (more complete)
        $statusPriority = [
            'present'   => 5,
            'late'      => 5,
            'excused'   => 4,
            'holiday'   => 3,
            'suspended' => 2,
            'absent'    => 1,
        ];
        $byDay = [];
        foreach ($rows as $row) {
            $d = (int)$row['day_num'];

            // Decode holiday / suspended stored as absent + __notes__
            $notes  = trim($row['notes'] ?? '');
            $status = $row['status'];
            if ($status === 'absent' && $notes === '__holiday__')   $status = 'holiday';
            if ($status === 'absent' && $notes === '__suspended__') $status = 'suspended';
            $row['status'] = $status;

            if (!isset($byDay[$d])) {
                $byDay[$d] = $row;
            } else {
                $newPri = $statusPriority[$status]                      ?? 0;
                $curPri = $statusPriority[$byDay[$d]['status']]         ?? 0;
                // Replace if higher priority, or same priority but new one has check_out
                if ($newPri > $curPri ||
                    ($newPri === $curPri && !empty($row['check_out']) && empty($byDay[$d]['check_out']))) {
                    $byDay[$d] = $row;
                }
            }
        }

        $dtr = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $ts      = mktime(0, 0, 0, $month, $d, $year);
            $dayName = date('l', $ts);     // Monday, Tuesday …
            $dateStr = date('Y-m-d', $ts);

            // Week filter: ISO week, week 1 = days 1-7, week 2 = days 8-14 ...
            if ($week !== null) {
                $weekNum = (int)ceil($d / 7);
                if ($weekNum != $week) continue;
            }

            if (isset($byDay[$d])) {
                $rec = $byDay[$d];
                $hours = $this->calculateHours($rec['check_in'], $rec['check_out'], $rec['lunch_out'], $rec['lunch_in']);
                $dtr[$d] = [
                    'day'       => $dayName,
                    'date'      => $dateStr,
                    'check_in'  => $rec['check_in'],
                    'lunch_out' => $rec['lunch_out'],
                    'lunch_in'  => $rec['lunch_in'],
                    'check_out' => $rec['check_out'],
                    'hours'     => $hours,
                    'status'    => $rec['status'],
                ];
            } else {
                // Weekend → 'weekend', future weekday → 'future', past weekday with no record → 'no_record'
                $isWeekend = in_array($dayName, ['Saturday', 'Sunday']);
                $today     = date('Y-m-d', time());
                if ($isWeekend) {
                    $status = 'weekend';
                } elseif ($dateStr > $today) {
                    $status = 'future';
                } else {
                    $status = 'no_record'; // past weekday but no DB record — NOT counted as absent
                }
                $dtr[$d] = [
                    'day'       => $dayName,
                    'date'      => $dateStr,
                    'check_in'  => null,
                    'lunch_out' => null,
                    'lunch_in'  => null,
                    'check_out' => null,
                    'hours'     => 0,
                    'status'    => $status,
                ];
            }
        }
        date_default_timezone_set($tz); // restore
        return $dtr;
    }

    /**
     * Calculate worked hours excluding lunch break
     */
    private function calculateHours($checkIn, $checkOut, $lunchOut, $lunchIn) {
        if (!$checkIn || !$checkOut) return 0;
        $in  = strtotime($checkIn);
        $out = strtotime($checkOut);
        if ($out <= $in) return 0;

        $total = ($out - $in) / 3600;

        // Subtract lunch break
        if ($lunchOut && $lunchIn) {
            $lo = strtotime($lunchOut);
            $li = strtotime($lunchIn);
            if ($li > $lo) {
                $total -= ($li - $lo) / 3600;
            }
        }
        return max(0, round($total, 2));
    }

    /**
     * Get overall OJT progress for a user
     */
    public function getUserProgress($user_id) {
        // Required hours
        $stmt = $this->conn->prepare("SELECT ojt_hours FROM users WHERE id = ?");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $required_raw = $stmt->get_result()->fetch_assoc()['ojt_hours'] ?? 480;
        $stmt->close();

        // Completed hours from attendance (all time) - same formula as progress.php
        // Calculates TIMESTAMPDIFF between check_in/lunch_in and check_out, accounting for midnight edge cases
        $stmt = $this->conn->prepare("
            SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE,
                CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END,
                check_out)), 0) as total_minutes
            FROM attendance
            WHERE user_id = ? AND check_out IS NOT NULL
              AND status NOT IN ('absent')
              AND (notes IS NULL OR notes NOT IN ('__holiday__','__suspended__'))
        ");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $total_minutes = floatval($stmt->get_result()->fetch_assoc()['total_minutes'] ?? 0);
        $completed_raw = round($total_minutes / 60, 2);
        $stmt->close();

        $remaining = max(0, $required_raw - $completed_raw);
        $pct = $required_raw > 0 ? round(($completed_raw / $required_raw) * 100, 1) : 0;

        return [
            'completed_hours'       => $completed_raw,
            'required_hours'        => $required_raw,
            'remaining_hours'       => $remaining,
            'progress_percentage'   => min(100, $pct),
            'formatted_completed'   => $this->formatHours($completed_raw),
            'formatted_required'    => $this->formatHours($required_raw),
            'formatted_remaining'   => $this->formatHours($remaining),
        ];
    }

    /**
     * Get monthly summary stats
     *
     * Hours are calculated with the same SQL TIMESTAMPDIFF formula used by
     * getUserProgress() so the progress-bar total and the summary table always
     * agree.  Day counts still come from getDTRData() so weekend / future /
     * no_record rows are correctly excluded.
     */
    public function getSummary($user_id, $month, $year, $week = null) {
        $dtr = $this->getDTRData($user_id, $month, $year, $week);

        // ── Day counters (from DTR, same as before) ───────────────────────
        $present_days   = 0;
        $absent_days    = 0;
        $late_days      = 0;
        $excused_days   = 0;
        $holiday_days   = 0;
        $suspended_days = 0;
        $total_days     = 0;

        foreach ($dtr as $rec) {
            if (in_array($rec['status'], ['weekend', 'future', 'no_record'])) continue;
            $total_days++;
            switch ($rec['status']) {
                case 'present':   $present_days++;   break;
                case 'absent':    $absent_days++;     break;
                case 'late':      $late_days++;       break;
                case 'excused':   $excused_days++;    break;
                case 'holiday':   $holiday_days++;    break;
                case 'suspended': $suspended_days++;  break;
            }
        }

        // ── Total hours — same SQL formula as getUserProgress() ───────────
        // Detect whether the `date` column exists (same logic as getDTRData).
        static $hasDateCol = null;
        if ($hasDateCol === null) {
            $probe = $this->conn->query("SHOW COLUMNS FROM attendance LIKE 'date'");
            $hasDateCol = ($probe && $probe->num_rows > 0);
        }
        $dateExpr = $hasDateCol ? 'COALESCE(date, DATE(check_in))' : 'DATE(check_in)';

        if ($week !== null) {
            $startDay  = ($week - 1) * 7 + 1;
            $endDay    = min($week * 7, (int)date('t', mktime(0, 0, 0, $month, 1, $year)));
            $startDate = sprintf('%04d-%02d-%02d', $year, $month, $startDay);
            $endDate   = sprintf('%04d-%02d-%02d', $year, $month, $endDay);
            $stmt = $this->conn->prepare("
                SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE,
                    CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END,
                    check_out)), 0) AS total_minutes
                FROM attendance
                WHERE user_id = ?
                  AND check_out IS NOT NULL
                  AND ({$dateExpr}) BETWEEN ? AND ?
                  AND status NOT IN ('absent')
                  AND (notes IS NULL OR notes NOT IN ('__holiday__','__suspended__'))
            ");
            $stmt->bind_param('iss', $user_id, $startDate, $endDate);
        } else {
            $monthStart = sprintf('%04d-%02d-01', $year, $month);
            $monthEnd   = date('Y-m-t', strtotime($monthStart));
            $stmt = $this->conn->prepare("
                SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE,
                    CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END,
                    check_out)), 0) AS total_minutes
                FROM attendance
                WHERE user_id = ?
                  AND check_out IS NOT NULL
                  AND ({$dateExpr}) BETWEEN ? AND ?
                  AND status NOT IN ('absent')
                  AND (notes IS NULL OR notes NOT IN ('__holiday__','__suspended__'))
            ");
            $stmt->bind_param('iss', $user_id, $monthStart, $monthEnd);
        }
        $stmt->execute();
        $total_minutes = floatval($stmt->get_result()->fetch_assoc()['total_minutes'] ?? 0);
        $stmt->close();
        $total_hours = round($total_minutes / 60, 2);

        return [
            'total_hours'     => $total_hours,
            'formatted_hours' => $this->formatHours($total_hours),
            'present_days'    => $present_days,
            'absent_days'     => $absent_days,
            'late_days'       => $late_days,
            'excused_days'    => $excused_days,
            'holiday_days'    => $holiday_days,
            'suspended_days'  => $suspended_days,
            'total_days'      => $total_days,
        ];
    }

    /**
     * Get week-by-week summaries for a month
     */
    public function getMonthWeeksSummary($user_id, $month, $year) {
        $daysInMonth = date('t', mktime(0, 0, 0, $month, 1, $year));
        $weeks = [];

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $weekNum = (int)ceil($d / 7);
            if (!isset($weeks[$weekNum])) $weeks[$weekNum] = ['hours' => 0, 'present' => 0, 'days' => 0];
        }

        $dtr = $this->getDTRData($user_id, $month, $year);
        foreach ($dtr as $dayNum => $rec) {
            $weekNum = (int)ceil($dayNum / 7);
            if ($rec['status'] === 'weekend')   continue;
            if ($rec['status'] === 'future')    continue;
            if ($rec['status'] === 'no_record') continue;
            $weeks[$weekNum]['days']++;
            $weeks[$weekNum]['hours'] += $rec['hours'];
            if ($rec['status'] === 'present' || $rec['status'] === 'late') {
                $weeks[$weekNum]['present']++;
            }
        }

        foreach ($weeks as &$w) {
            $w['formatted_hours'] = $this->formatHours($w['hours']);
        }
        return $weeks;
    }

    public function formatHours($hours) {
        $h = floor($hours);
        $m = round(($hours - $h) * 60);
        return sprintf('%dh %02dm', $h, $m);
    }
}