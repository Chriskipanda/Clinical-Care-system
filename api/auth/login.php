<?php
/**
 * Login API Endpoint
 */

// Set error handling before including files
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');

// Suppress PHP errors from being output
ob_start();

try {
    require_once '../../config/database.php';
    require_once '../../config/constants.php';
    require_once '../../includes/Auth.php';
    
    // Clear any output buffering
    ob_clean();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Get email or username for backward compatibility
        $email = $_POST['email'] ?? $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Email and password are required']);
            exit;
        }
        
        if (!isset($conn) || !$conn) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database connection not available. Please check your configuration.']);
            exit;
        }
        
        $auth = new Auth($conn);
        
        // Try email login first, fall back to username
        if ($auth->loginByEmail($email, $password)) {
            http_response_code(200);
            
            // Determine redirect based on role
            $role = $_SESSION['user_role'] ?? 'staff';
            $basePath = '/clinical%20care%20system';
            switch ($role) {
                case 'nurse':
                    $redirect_path = $basePath . '/pages/nurses/dashboard.php';
                    break;
                case 'doctor':
                    $redirect_path = $basePath . '/pages/doctors/dashboard.php';
                    break;
                case 'admin':
                    $redirect_path = $basePath . '/pages/admin-dashboard.php';
                    break;
                default:
                    $redirect_path = $basePath . '/pages/dashboard.php';
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Login successful',
                'redirect' => $redirect_path,
                'user' => [
                    'id' => $_SESSION['user_id'],
                    'email' => $_SESSION['email'] ?? '',
                    'full_name' => $_SESSION['full_name'] ?? 'User',
                    'role' => $_SESSION['user_role'] ?? 'staff'
                ]
            ]);
        } else {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
        }
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

ob_end_flush();
?>
