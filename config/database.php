<?php
/**
 * Database Configuration for Clinical Care System
 */

// Set error handling to suppress HTML errors
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Database connection details
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'clinical_care_system');

// Create database connection with error suppression
@$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    // Log the error for debugging
    error_log("Database Connection Error: " . $conn->connect_error);
    
    // Return JSON error response
    header('Content-Type: application/json', true, 500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed. Please ensure MySQL is running and the database exists.',
        'error' => 'Connection Error: ' . $conn->connect_error
    ]);
    exit;
}

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");

// Define timezone
date_default_timezone_set('Africa/Nairobi'); // Change to your timezone

// Set SQL mode for compatibility
$conn->query("SET sql_mode='STRICT_TRANS_TABLES'");

?>

