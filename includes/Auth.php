<?php
/**
 * Authentication and Session Handler
 */

require_once __DIR__ . '/../config/constants.php';

session_start();

class Auth {
    private $conn;
    
    public function __construct($db_conn) {
        $this->conn = $db_conn;
    }
    
    /**
     * Register a new user
     */
    public function registerUser($username, $password, $email, $full_name, $role = 'nurse') {
        $username = $this->conn->real_escape_string($username);
        $email = $this->conn->real_escape_string($email);
        $full_name = $this->conn->real_escape_string($full_name);
        
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        
        $query = "INSERT INTO users (username, password, email, full_name, role) 
                 VALUES ('$username', '$hashed_password', '$email', '$full_name', '$role')";
        
        return $this->conn->query($query);
    }
    
    /**
     * Login user by email (NEW PRIMARY METHOD)
     */
    public function loginByEmail($email, $password) {
        $email = $this->conn->real_escape_string($email);
        
        $query = "SELECT id, username, password, email, full_name, phone, role, is_active FROM users WHERE email = '$email'";
        $result = $this->conn->query($query);
        
        if ($result && $result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if ($user['is_active'] && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['phone'] = $user['phone'] ?? '';
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['role'] = $user['role']; // Keep for backward compatibility
                $_SESSION['email'] = $user['email'];
                $_SESSION['login_time'] = time();
                
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Login user by username (LEGACY METHOD)
     */
    public function login($username, $password) {
        $username = $this->conn->real_escape_string($username);
        
        $query = "SELECT id, username, password, email, full_name, phone, role, is_active FROM users WHERE username = '$username'";
        $result = $this->conn->query($query);
        
        if ($result && $result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if ($user['is_active'] && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['phone'] = $user['phone'] ?? '';
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['role'] = $user['role']; // Keep for backward compatibility
                $_SESSION['email'] = $user['email'];
                $_SESSION['login_time'] = time();
                
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    /**
     * Check user role
     */
    public function hasRole($required_role) {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        if (is_array($required_role)) {
            return in_array($_SESSION['role'], $required_role);
        }
        
        return $_SESSION['role'] === $required_role;
    }
    
    /**
     * Get current user ID
     */
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Logout user
     */
    public function logout() {
        session_destroy();
        return true;
    }
    
    /**
     * Check session timeout
     */
    public function checkSessionTimeout($timeout = SESSION_TIMEOUT) {
        if ($this->isLoggedIn()) {
            if (time() - $_SESSION['login_time'] > $timeout) {
                $this->logout();
                return false;
            }
            $_SESSION['login_time'] = time();
            return true;
        }
        return false;
    }
}

?>
