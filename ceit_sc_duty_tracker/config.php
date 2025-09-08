<?php
// CEIT-SC Office Duty Tracker - Database Configuration (Updated)
$servername = "localhost";
$username = "root";
$password = "password123";  // Default XAMPP MySQL password is empty
$dbname = "ceit_sc_duty_tracker";

// Create connection
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    // Database created successfully or already exists
} else {
    echo "Error creating database: " . $conn->error;
}

// Close connection and reconnect to the database
$conn->close();

// Reconnect to the specific database
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");

date_default_timezone_set("Asia/Manila");

// Start session
session_start();

// Helper function to sanitize input
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to check if user exists
function user_exists($student_number) {
    global $conn;
    $stmt = $conn->prepare("SELECT student_number FROM users WHERE student_number = ?");
    $stmt->bind_param("s", $student_number);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

// Function to register a new user
function register_user($full_name, $student_number, $committee, $position, $course_year_section, $age, $contact_number, $address) {
    global $conn;
    
    // Check if user already exists
    if (user_exists($student_number)) {
        return array('success' => false, 'message' => 'Student number already exists');
    }
    
    $stmt = $conn->prepare("INSERT INTO users (full_name, student_number, committee, position, course_year_section, age, contact_number, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssiss", $full_name, $student_number, $committee, $position, $course_year_section, $age, $contact_number, $address);
    
    if ($stmt->execute()) {
        return array('success' => true, 'message' => 'User registered successfully');
    } else {
        return array('success' => false, 'message' => 'Error registering user: ' . $conn->error);
    }
}

// Function to log in for duty - automatically starts duty tracking
function log_in_duty($student_number, $password = null) {
    global $conn;

    // Get user information
    $stmt = $conn->prepare("SELECT * FROM users WHERE student_number = ?");
    $stmt->bind_param("s", $student_number);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        return array('success' => false, 'message' => 'User not found');
    }

    $user = $result->fetch_assoc();
    $position = $user['position'];

    // Define positions that require a password
    $password_required_positions = ['AMBUSH', 'Vice Chairperson', 'Secretary General', 'Assistant Secretary General'];
    $default_password = 'CSCoftheYear2026';

    // Check if password is required for the user's position
    if (in_array($position, $password_required_positions)) {
        if (empty($password) || $password !== $default_password) {
            return array('success' => false, 'message' => 'Password required for this position or incorrect password');
        }
    }

    // Check if user already has an active duty today
    $stmt = $conn->prepare("SELECT log_id FROM duty_logs WHERE student_number = ? AND status = 'Ongoing' AND duty_date = CURDATE()");
    $stmt->bind_param("s", $student_number);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        return array('success' => false, 'message' => 'You already have an active duty today');
    }

    // Create new duty log - automatically starts duty tracking
    $stmt = $conn->prepare("INSERT INTO duty_logs (student_number, full_name, committee, position, duty_date, time_in, total_hours, status) VALUES (?, ?, ?, ?, CURDATE(), NOW(), 0, 'Ongoing')");
    $stmt->bind_param("ssss", $student_number, $user['full_name'], $user['committee'], $user['position']);

    if ($stmt->execute()) {
        return array('success' => true, 'message' => 'Successfully logged in for duty - tracking started automatically', 'log_id' => $conn->insert_id);
    } else {
        return array('success' => false, 'message' => 'Failed to log in for duty: ' . $conn->error);
    }
}

// Function to log out from duty - calculates total hours (Time In - Time Out)
function log_out_duty($log_id) {
    global $conn;
    
    // Get duty log information
    $stmt = $conn->prepare("SELECT * FROM duty_logs WHERE log_id = ? AND status = 'Ongoing'");
    $stmt->bind_param("i", $log_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return array('success' => false, 'message' => 'Duty log not found or already completed');
    }
    
    $duty_log = $result->fetch_assoc();
    
    // Calculate total duty hours (Time In - Time Out)
    $time_in = new DateTime($duty_log['duty_date'] . ' ' . $duty_log['time_in']);
    $time_out = new DateTime();
    
    // Calculate the difference in minutes
    $interval = $time_in->diff($time_out);
    $total_minutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i + ($interval->s / 60);
    
    // Convert to hours (minimum 0)
    $total_hours = max(0, $total_minutes / 60);
    
    // Update duty log with time out and completion
    $stmt = $conn->prepare("UPDATE duty_logs SET time_out = ?, total_hours = ?, status = 'Completed' WHERE log_id = ?");
    $time_out_str = $time_out->format('H:i:s');
    $stmt->bind_param("sdi", $time_out_str, $total_hours, $log_id);
    
    if ($stmt->execute()) {
        return array('success' => true, 'message' => 'Successfully logged out from duty', 'total_hours' => $total_hours, 'log_id' => $log_id, 'redirect_to_receipt' => true);
    } else {
        return array('success' => false, 'message' => 'Failed to log out from duty: ' . $conn->error);
    }
}

// Function to get duty logs with real-time tracking
function get_duty_logs() {
    global $conn;
    
    $sql = "SELECT log_id, student_number, full_name, committee, position, duty_date, time_in, time_out, total_hours, status
            FROM duty_logs 
            WHERE duty_date = CURDATE() 
            ORDER BY time_in DESC";
    
    $result = $conn->query($sql);
    $duty_logs = array();
    
    while ($row = $result->fetch_assoc()) {
        if ($row['status'] === 'Ongoing') {
            // Calculate real-time hours for ongoing duties
            $time_in = new DateTime($row['duty_date'] . ' ' . $row['time_in']);
            $current_time = new DateTime();
            
            // Calculate the difference using DateInterval
            $interval = $time_in->diff($current_time);
            $total_minutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i + ($interval->s / 60);
            $row['total_hours'] = max(0, $total_minutes / 60);
        } else {
            // For completed duties, use the stored total_hours value
            $row['total_hours'] = (float)$row['total_hours'];
        }
        
        $duty_logs[] = $row;
    }
    
    return $duty_logs;
}

// Function to get officer statistics
function get_officer_stats() {
    global $conn;
    
    // Get total number of officers
    $result = $conn->query("SELECT COUNT(*) as total_officers FROM users");
    $total_officers = $result->fetch_assoc()['total_officers'];
    
    // Get number of active duties today
    $result = $conn->query("SELECT COUNT(*) as active_duties FROM duty_logs WHERE duty_date = CURDATE() AND status = 'Ongoing'");
    $active_duties = $result->fetch_assoc()['active_duties'];
    
    return array('total_officers' => $total_officers, 'active_duties' => $active_duties);
}

// Function to get committee statistics
function get_committee_stats() {
    global $conn;
    
    $sql = "SELECT committee, COUNT(*) as count FROM users GROUP BY committee ORDER BY count DESC, committee ASC";
    $result = $conn->query($sql);
    
    $committee_stats = array();
    while ($row = $result->fetch_assoc()) {
        $committee_stats[] = $row;
    }
    
    return $committee_stats;
}

// Function to get user profile
function get_user_profile($student_number) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE student_number = ?");
    $stmt->bind_param("s", $student_number);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return array('success' => false, 'message' => 'User not found');
    }
    
    $user = $result->fetch_assoc();
    return array('success' => true, 'user' => $user);
}

// Function to authenticate admin
function authenticate_admin($username, $password) {
    // Simple admin authentication (for demo purposes)
    if ($username === 'AdminCEIT' && $password === 'CSCoftheYear2026') {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        return array('success' => true, 'message' => 'Login successful');
    } else {
        return array('success' => false, 'message' => 'Invalid username or password');
    }
}

// Function to get duty logs with filtering for admin
function get_all_duty_logs($filter_committee = '', $filter_date = '', $filter_month = '') {
    global $conn;
    
    $sql = "SELECT log_id, student_number, full_name, committee, position, duty_date, time_in, time_out, total_hours, status 
            FROM duty_logs WHERE 1=1";
    
    $params = array();
    $types = "";
    
    if (!empty($filter_committee)) {
        $sql .= " AND committee = ?";
        $params[] = $filter_committee;
        $types .= "s";
    }
    
    if (!empty($filter_date)) {
        $sql .= " AND duty_date = ?";
        $params[] = $filter_date;
        $types .= "s";
    } elseif (!empty($filter_month)) {
        $sql .= " AND DATE_FORMAT(duty_date, '%Y-%m') = ?";
        $params[] = $filter_month;
        $types .= "s";
    }
    
    $sql .= " ORDER BY duty_date DESC, time_in DESC";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($sql);
    }
    
    $duty_logs = array();
    
    while ($row = $result->fetch_assoc()) {
        if ($row['status'] === 'Ongoing') {
            // Calculate real-time hours for ongoing duties
            $time_in = new DateTime($row['duty_date'] . ' ' . $row['time_in']);
            $current_time = new DateTime();
            
            // Calculate the difference using DateInterval
            $interval = $time_in->diff($current_time);
            $total_minutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i + ($interval->s / 60);
            $row['total_hours'] = max(0, $total_minutes / 60);
        } else {
            // For completed duties, use the stored total_hours value
            $row['total_hours'] = (float)$row['total_hours'];
        }
        
        $duty_logs[] = $row;
    }
    
    return $duty_logs;
}

// Function to format hours and minutes
function format_hours_minutes($total_hours) {
    $hours = floor($total_hours);
    $minutes = round(($total_hours - $hours) * 60);
    
    if ($hours > 0 && $minutes > 0) {
        return $hours . ' hrs ' . $minutes . ' mins';
    } elseif ($hours > 0) {
        return $hours . ' hrs';
    } elseif ($minutes > 0) {
        return $minutes . ' mins';
    } else {
        return '0 mins';
    }
}

// Function to format hours, minutes, and seconds for real-time display
function format_hours_minutes_seconds($total_hours) {
    $total_seconds = $total_hours * 3600;
    $hours = floor($total_seconds / 3600);
    $minutes = floor(($total_seconds % 3600) / 60);
    $seconds = floor($total_seconds % 60);
    
    return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
}

// Function to get duty receipt data
function get_duty_receipt($log_id) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT dl.*, u.* 
        FROM duty_logs dl 
        JOIN users u ON dl.student_number = u.student_number 
        WHERE dl.log_id = ? AND dl.status = 'Completed'
    ");
    $stmt->bind_param("i", $log_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return array('success' => false, 'message' => 'Receipt not found or duty not completed');
    }
    
    $receipt_data = $result->fetch_assoc();
    return array('success' => true, 'data' => $receipt_data);
}

// Function to export duty logs to CSV (simple export)
function export_duty_logs_csv($filter_committee = '', $filter_date = '', $filter_month = '') {
    $duty_logs = get_all_duty_logs($filter_committee, $filter_date, $filter_month);
    
    $filename = 'duty_logs_' . date('Y-m-d_H-i-s') . '.csv';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // CSV headers
    fputcsv($output, array('Name', 'Committee', 'Position', 'Student Number', 'Date', 'Time In', 'Time Out', 'Total Hours', 'Status'));
    
    // CSV data
    foreach ($duty_logs as $log) {
        fputcsv($output, array(
            $log['full_name'],
            $log['committee'],
            $log['position'],
            $log['student_number'],
            $log['duty_date'],
            $log['time_in'],
            $log['time_out'] ?? 'N/A',
            format_hours_minutes($log['total_hours']),
            $log['status']
        ));
    }
    
    fclose($output);
    exit();
}

?>

