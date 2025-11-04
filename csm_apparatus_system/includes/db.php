<?php
// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'csm_apparatus_system';

// Create connection
$conn = mysqli_connect($host, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset to utf8mb4
mysqli_set_charset($conn, 'utf8mb4');

/**
 * Add activity log entry
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID performing the action
 * @param string $action Action performed (e.g., "Login", "Approve Request")
 * @param string $description Optional detailed description
 * @return bool Success status
 */
function add_log($conn, $user_id, $action, $description = '') {
    $stmt = mysqli_prepare($conn, "INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    mysqli_stmt_bind_param($stmt, 'isss', $user_id, $action, $description, $ip_address);
    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $result;
}

/**
 * Check if apparatus is available
 * 
 * @param mysqli $conn Database connection
 * @param int $apparatus_id Apparatus ID
 * @param int $quantity Requested quantity
 * @return array ['available' => bool, 'current_stock' => int, 'name' => string]
 */
function check_apparatus_availability($conn, $apparatus_id, $quantity) {
    $stmt = mysqli_prepare($conn, "SELECT name, quantity FROM apparatus WHERE apparatus_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $apparatus_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        return [
            'available' => $row['quantity'] >= $quantity,
            'current_stock' => $row['quantity'],
            'name' => $row['name']
        ];
    }
    
    return ['available' => false, 'current_stock' => 0, 'name' => 'Unknown'];
}

/**
 * Calculate penalty for late return
 * 
 * @param string $due_date Expected return date
 * @param string $return_date Actual return date
 * @param float $penalty_per_day Penalty amount per day (default: 50.00)
 * @return float Total penalty amount
 */
function calculate_late_penalty($due_date, $return_date, $penalty_per_day = 50.00) {
    $due = new DateTime($due_date);
    $returned = new DateTime($return_date);
    
    if ($returned > $due) {
        $days_late = $returned->diff($due)->days;
        return $days_late * $penalty_per_day;
    }
    
    return 0;
}

/**
 * Get user statistics
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @param string $role User role
 * @return array Statistics array
 */
function get_user_stats($conn, $user_id, $role) {
    $stats = [];
    
    if ($role === 'student') {
        // Student statistics
        $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_requests WHERE student_id = $user_id");
        $stats['total_requests'] = mysqli_fetch_assoc($result)['total'];
        
        $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_requests WHERE student_id = $user_id AND status = 'pending'");
        $stats['pending'] = mysqli_fetch_assoc($result)['total'];
        
        $result = mysqli_query($conn, "
            SELECT SUM(p.amount) as total 
            FROM penalties p
            LEFT JOIN transactions t ON p.transaction_id = t.transaction_id
            LEFT JOIN borrow_requests br ON t.request_id = br.request_id
            WHERE br.student_id = $user_id
        ");
        $stats['penalties'] = mysqli_fetch_assoc($result)['total'] ?? 0;
        
    } elseif ($role === 'faculty') {
        // Faculty statistics
        $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_requests WHERE faculty_id = $user_id AND status = 'pending'");
        $stats['pending_approvals'] = mysqli_fetch_assoc($result)['total'];
        
        $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_requests WHERE faculty_id = $user_id AND status = 'approved'");
        $stats['approved'] = mysqli_fetch_assoc($result)['total'];
        
    } elseif ($role === 'admin' || $role === 'assistant') {
        // Admin/Assistant statistics
        $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM apparatus");
        $stats['total_apparatus'] = mysqli_fetch_assoc($result)['total'];
        
        $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_requests WHERE status = 'pending'");
        $stats['pending_requests'] = mysqli_fetch_assoc($result)['total'];
        
        $result = mysqli_query($conn, "SELECT SUM(amount) as total FROM penalties");
        $stats['total_penalties'] = mysqli_fetch_assoc($result)['total'] ?? 0;
    }
    
    return $stats;
}

/**
 * Sanitize input
 * 
 * @param mixed $data Input data
 * @return mixed Sanitized data
 */
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Format date for display
 * 
 * @param string $date Date string
 * @param string $format Output format
 * @return string Formatted date
 */
function format_date($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Check if user has permission
 * 
 * @param string $user_role Current user's role
 * @param array $allowed_roles Allowed roles for action
 * @return bool Permission status
 */
function has_permission($user_role, $allowed_roles) {
    return in_array($user_role, $allowed_roles);
}

/**
 * Get apparatus categories
 * 
 * @param mysqli $conn Database connection
 * @return array List of categories
 */
function get_categories($conn) {
    $categories = [];
    $result = mysqli_query($conn, "SELECT DISTINCT category FROM apparatus ORDER BY category");
    
    while ($row = mysqli_fetch_assoc($result)) {
        $categories[] = $row['category'];
    }
    
    return $categories;
}

/**
 * Send system notification (placeholder for future email/SMS)
 * 
 * @param int $user_id User to notify
 * @param string $title Notification title
 * @param string $message Notification message
 * @return bool Success status
 */
function send_notification($user_id, $title, $message) {
    // This is a placeholder function
    // In production, implement email/SMS sending here
    // For now, just log it
    error_log("Notification to user $user_id: $title - $message");
    return true;
}

/**
 * Get recent activities
 * 
 * @param mysqli $conn Database connection
 * @param int $limit Number of activities to retrieve
 * @return mysqli_result Activity logs
 */
function get_recent_activities($conn, $limit = 10) {
    $query = "
        SELECT l.*, u.full_name, u.role
        FROM activity_logs l
        LEFT JOIN users u ON l.user_id = u.user_id
        ORDER BY l.timestamp DESC
        LIMIT $limit
    ";
    return mysqli_query($conn, $query);
}

/**
 * Check for overdue returns
 * 
 * @param mysqli $conn Database connection
 * @return mysqli_result Overdue requests
 */
function get_overdue_returns($conn) {
    $today = date('Y-m-d');
    $query = "
        SELECT br.*, s.full_name AS student_name, a.name AS apparatus_name
        FROM borrow_requests br
        LEFT JOIN users s ON br.student_id = s.user_id
        LEFT JOIN apparatus a ON br.apparatus_id = a.apparatus_id
        WHERE br.status IN ('approved', 'released')
        AND br.date_needed < '$today'
        ORDER BY br.date_needed ASC
    ";
    return mysqli_query($conn, $query);
}

/**
 * Validate WMSU email
 * 
 * @param string $email Email address to validate
 * @return bool Validation result
 */
function is_wmsu_email($email) {
    return strpos($email, '@wmsu.edu.ph') !== false;
}

/**
 * Generate unique transaction code
 * 
 * @return string Unique transaction code
 */
function generate_transaction_code() {
    return 'TXN-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

/**
 * Get borrowing history for a student
 * 
 * @param mysqli $conn Database connection
 * @param int $student_id Student user ID
 * @return mysqli_result Borrowing history
 */
function get_borrowing_history($conn, $student_id) {
    $query = "
        SELECT br.*, a.name AS apparatus_name, a.category,
               f.full_name AS faculty_name,
               t.date_borrowed, t.date_returned
        FROM borrow_requests br
        LEFT JOIN apparatus a ON br.apparatus_id = a.apparatus_id
        LEFT JOIN users f ON br.faculty_id = f.user_id
        LEFT JOIN transactions t ON br.request_id = t.request_id
        WHERE br.student_id = $student_id
        ORDER BY br.date_requested DESC
    ";
    return mysqli_query($conn, $query);
}

/**
 * Check if student has pending penalties
 * 
 * @param mysqli $conn Database connection
 * @param int $student_id Student user ID
 * @return array ['has_penalties' => bool, 'total_amount' => float]
 */
function check_student_penalties($conn, $student_id) {
    $query = "
        SELECT SUM(p.amount) as total_penalties
        FROM penalties p
        LEFT JOIN transactions t ON p.transaction_id = t.transaction_id
        LEFT JOIN borrow_requests br ON t.request_id = br.request_id
        WHERE br.student_id = $student_id
    ";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    $total = $row['total_penalties'] ?? 0;
    
    return [
        'has_penalties' => $total > 0,
        'total_amount' => $total
    ];
}

/**
 * Update apparatus quantity
 * 
 * @param mysqli $conn Database connection
 * @param int $apparatus_id Apparatus ID
 * @param int $quantity_change Quantity to add (positive) or subtract (negative)
 * @return bool Success status
 */
function update_apparatus_quantity($conn, $apparatus_id, $quantity_change) {
    $stmt = mysqli_prepare($conn, "
        UPDATE apparatus 
        SET quantity = GREATEST(0, quantity + ?) 
        WHERE apparatus_id = ?
    ");
    mysqli_stmt_bind_param($stmt, 'ii', $quantity_change, $apparatus_id);
    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $result;
}

/**
 * Check for low stock items
 * 
 * @param mysqli $conn Database connection
 * @param int $threshold Stock threshold (default: 5)
 * @return mysqli_result Low stock items
 */
function get_low_stock_items($conn, $threshold = 5) {
    $query = "
        SELECT apparatus_id, name, category, quantity
        FROM apparatus
        WHERE quantity <= $threshold AND quantity > 0
        ORDER BY quantity ASC
    ";
    return mysqli_query($conn, $query);
}

/**
 * Archive old records
 * 
 * @param mysqli $conn Database connection
 * @param int $days_old Days threshold for archiving
 * @return int Number of archived records
 */
function archive_old_records($conn, $days_old = 365) {
    $cutoff_date = date('Y-m-d', strtotime("-$days_old days"));
    
    // Archive completed requests older than specified days
    $query = "
        UPDATE borrow_requests 
        SET archived = 1 
        WHERE status IN ('returned', 'rejected') 
        AND date_requested < '$cutoff_date'
    ";
    mysqli_query($conn, $query);
    
    return mysqli_affected_rows($conn);
}

?>