<?php
/**
 * Database Connection Handler
 * Location: bench_ojt_journey/config/database.php
 */

// Define database constants if not already defined
// These should ideally be defined in config.php, but we define them here as fallback
if (!defined('DB_HOST')) {
    define('DB_HOST', '127.0.0.1');
}
if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'bench_ojt_journey');
}

/**
 * Get MySQLi Database Connection
 * Returns a new MySQLi connection instance
 * 
 * @return mysqli Database connection object
 * @throws Exception If connection fails
 */
function getDBConnection() {
    static $conn = null;
    
    // Return existing connection if available and still open
    if ($conn !== null) {
        try {
            // Check if connection is still alive
            if (@$conn->ping()) {
                return $conn;
            }
        } catch (Throwable $e) {
            // Connection is closed, will create new one
            $conn = null;
        }
    }
    
    // Create new connection
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        error_log("Database Connection Error: " . $conn->connect_error);
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to utf8mb4
    if (!$conn->set_charset("utf8mb4")) {
        error_log("Error loading character set utf8mb4: " . $conn->error);
    }
    
    // Set timezone to Philippine Standard Time (UTC+8)
    $conn->query("SET time_zone = '+08:00'");
    
    return $conn;
}

/**
 * Clean and escape input data for database queries
 * 
 * @param string $data Data to clean
 * @return string Cleaned and escaped data
 */
function clean_input($data) {
    if (is_array($data)) {
        return array_map('clean_input', $data);
    }
    
    $conn = getDBConnection();
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    $data = $conn->real_escape_string($data);
    
    return $data;
}

/**
 * Execute a prepared statement safely
 * 
 * @param mysqli $conn Database connection
 * @param string $query SQL query with placeholders
 * @param array $params Parameters to bind
 * @param string $types Parameter types (e.g., 'ssi' for string, string, int)
 * @return mysqli_result|bool Query result
 */
function execute_query($conn, $query, $params = [], $types = '') {
    try {
        $stmt = $conn->prepare($query);
        
        if ($stmt === false) {
            error_log("Prepare failed: " . $conn->error);
            return false;
        }
        
        if (!empty($params)) {
            if (empty($types)) {
                // Auto-detect types if not provided
                $types = str_repeat('s', count($params));
            }
            
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        
        if ($stmt->error) {
            error_log("Execute failed: " . $stmt->error);
            return false;
        }
        
        $result = $stmt->get_result();
        $stmt->close();
        
        return $result;
    } catch (Exception $e) {
        error_log("Query execution error: " . $e->getMessage());
        return false;
    }
}

/**
 * Begin database transaction
 * 
 * @param mysqli $conn Database connection
 * @return bool True on success, false on failure
 */
function begin_transaction($conn) {
    return $conn->begin_transaction();
}

/**
 * Commit database transaction
 * 
 * @param mysqli $conn Database connection
 * @return bool True on success, false on failure
 */
function commit_transaction($conn) {
    return $conn->commit();
}

/**
 * Rollback database transaction
 * 
 * @param mysqli $conn Database connection
 * @return bool True on success, false on failure
 */
function rollback_transaction($conn) {
    return $conn->rollback();
}

/**
 * Get last insert ID
 * 
 * @param mysqli $conn Database connection
 * @return int Last inserted ID
 */
function get_last_insert_id($conn) {
    return $conn->insert_id;
}

/**
 * Check if table exists in database
 * 
 * @param mysqli $conn Database connection
 * @param string $table_name Table name to check
 * @return bool True if exists, false otherwise
 */
function table_exists($conn, $table_name) {
    $query = "SHOW TABLES LIKE ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('s', $table_name);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    $stmt->close();
    
    return $exists;
}

/**
 * Get database statistics
 * 
 * @param mysqli $conn Database connection
 * @return array Database statistics
 */
function get_db_stats($conn) {
    $stats = [];
    
    try {
        // Get database size
        $query = "SELECT 
                    ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
                  FROM information_schema.TABLES
                  WHERE table_schema = ?";
        $stmt = $conn->prepare($query);
        $dbName = DB_NAME;
        $stmt->bind_param('s', $dbName);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['size_mb'] = $result->fetch_assoc()['size_mb'];
        $stmt->close();
        
        // Get table count
        $query = "SELECT COUNT(*) as table_count 
                  FROM information_schema.TABLES 
                  WHERE table_schema = ?";
        $stmt = $conn->prepare($query);
        $dbName = DB_NAME;
        $stmt->bind_param('s', $dbName);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['table_count'] = $result->fetch_assoc()['table_count'];
        $stmt->close();
        
        // Connection info
        $stats['host'] = DB_HOST;
        $stats['database'] = DB_NAME;
        $stats['server_version'] = $conn->server_info;
        $stats['client_version'] = $conn->client_info;
        
    } catch (Exception $e) {
        error_log("Error getting database stats: " . $e->getMessage());
    }
    
    return $stats;
}

/**
 * Sanitize table or column name
 * Prevents SQL injection in dynamic queries
 * 
 * @param string $name Table or column name
 * @return string Sanitized name
 */
function sanitize_identifier($name) {
    // Only allow alphanumeric characters and underscores
    return preg_replace('/[^a-zA-Z0-9_]/', '', $name);
}

/**
 * Build WHERE clause from conditions
 * 
 * @param array $conditions Associative array of column => value
 * @param mysqli $conn Database connection
 * @return array Array with 'clause' and 'params'
 */
function build_where_clause($conditions, $conn) {
    $where_parts = [];
    $params = [];
    
    foreach ($conditions as $column => $value) {
        $column = sanitize_identifier($column);
        
        if ($value === null) {
            $where_parts[] = "`$column` IS NULL";
        } elseif (is_array($value)) {
            $placeholders = implode(',', array_fill(0, count($value), '?'));
            $where_parts[] = "`$column` IN ($placeholders)";
            $params = array_merge($params, $value);
        } else {
            $where_parts[] = "`$column` = ?";
            $params[] = $value;
        }
    }
    
    return [
        'clause' => implode(' AND ', $where_parts),
        'params' => $params
    ];
}

/**
 * Close database connection
 * 
 * @param mysqli $conn Database connection
 */
function close_connection($conn) {
    if ($conn instanceof mysqli) {
        $conn->close();
    }
}

/**
 * Test database connection
 * 
 * @return array Result with 'success' and 'message'
 */
function test_connection() {
    try {
        $conn = getDBConnection();
        
        if ($conn->ping()) {
            $version = $conn->server_info;
            close_connection($conn);
            
            return [
                'success' => true,
                'message' => "Connected successfully to MySQL $version"
            ];
        } else {
            return [
                'success' => false,
                'message' => "Connection lost"
            ];
        }
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}