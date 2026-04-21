<?php
// Place this file in: BENCH_OJT_JOURNEY/admin/reports/api/debug_dtr.php
// Visit it in your browser while logged in as admin
// DELETE THIS FILE after debugging is done

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';

echo "<h2>Debug Report</h2>";

// 1. Session contents
echo "<h3>1. SESSION contents</h3><pre>";
print_r($_SESSION);
echo "</pre>";

// 2. Check which keys exist
echo "<h3>2. Auth key check</h3>";
echo "session_id: " . session_id() . "<br>";
echo "\$_SESSION['admin_id'] isset: " . (isset($_SESSION['admin_id']) ? 'YES → ' . $_SESSION['admin_id'] : 'NO') . "<br>";
echo "\$_SESSION['user_id'] isset: "  . (isset($_SESSION['user_id'])  ? 'YES → ' . $_SESSION['user_id']  : 'NO') . "<br>";
echo "\$_SESSION['role'] isset: "     . (isset($_SESSION['role'])     ? 'YES → ' . $_SESSION['role']     : 'NO') . "<br>";

// 3. DB connection test
echo "<h3>3. DB connection</h3>";
try {
    $conn = getDBConnection();
    echo "Connected OK<br>";

    // 4. Raw users query
    echo "<h3>4. Raw users query</h3>";
    $result = $conn->query("SELECT id, name, email, role FROM users LIMIT 10");
    if (!$result) {
        echo "Query error: " . $conn->error;
    } else {
        echo "<table border='1' cellpadding='4'><tr><th>id</th><th>name</th><th>email</th><th>role</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr><td>{$row['id']}</td><td>{$row['name']}</td><td>{$row['email']}</td><td>{$row['role']}</td></tr>";
        }
        echo "</table>";
    }

    // 5. Student-only query (exactly what get_dtr_data.php runs)
    echo "<h3>5. Student-only query</h3>";
    $result2 = $conn->query("SELECT id, name AS full_name, email, department, student_id FROM users WHERE role = 'student' ORDER BY name ASC");
    if (!$result2) {
        echo "Query error: " . $conn->error;
    } else {
        echo "Rows found: " . $result2->num_rows . "<br>";
        echo "<table border='1' cellpadding='4'><tr><th>id</th><th>full_name</th><th>email</th><th>department</th><th>student_id</th></tr>";
        while ($row = $result2->fetch_assoc()) {
            echo "<tr><td>{$row['id']}</td><td>{$row['full_name']}</td><td>{$row['email']}</td><td>{$row['department']}</td><td>{$row['student_id']}</td></tr>";
        }
        echo "</table>";
    }

} catch (Exception $e) {
    echo "DB Error: " . $e->getMessage();
}

// 6. What get_dtr_data.php would return right now
echo "<h3>6. Simulated API response (what the AJAX call gets)</h3>";
echo "<a href='get_dtr_data.php?action=get_users' target='_blank'>Click here to see raw JSON from get_dtr_data.php</a><br>";
echo "(Open DevTools → Network tab, reload the reports page, look for get_dtr_data.php?action=get_users and check its Response)";