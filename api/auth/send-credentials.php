<?php
/**
 * Send User Credentials via SMS/Email
 * This API sends new user credentials to the user
 */

header('Content-Type: application/json');

require_once '../../config/database.php';
require_once '../../includes/Auth.php';
require_once '../../includes/SMSNotification.php';

$response = [];

try {
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check authentication and admin role
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        $response['success'] = false;
        $response['message'] = 'Access denied. Admin only.';
        echo json_encode($response);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['user_id']) || !isset($data['method'])) {
            http_response_code(400);
            $response['success'] = false;
            $response['message'] = 'User ID and method are required';
            echo json_encode($response);
            exit;
        }

        $user_id = intval($data['user_id']);
        $method = $data['method']; // 'sms', 'email', or 'both'
        $password = $data['password'] ?? null; // Optional: if not provided, generate new one

        // Get user details
        $user_query = "SELECT id, username, email, role FROM users WHERE id = ?";
        $user_stmt = $conn->prepare($user_query);
        $user_stmt->bind_param('i', $user_id);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();

        if ($user_result->num_rows === 0) {
            http_response_code(404);
            $response['success'] = false;
            $response['message'] = 'User not found';
            echo json_encode($response);
            exit;
        }

        $user = $user_result->fetch_assoc();

        // Prepare credentials message
        $username = $user['username'];
        $email = $user['email'];
        $role = ucfirst($user['role']);
        $login_url = "http://localhost/clinical%20care%20system/index.php";

        $email_body = "
Dear {$username},

Your account has been created in the Clinical Care System. Here are your login credentials:

Username: {$username}
Password: [Your temporary password will be set by the administrator]
Role: {$role}
Login URL: {$login_url}

Please log in using the credentials provided by your administrator.

If you have any issues accessing the system, please contact your administrator.

Best regards,
Clinical Care System Administration
";

        $sms_message = "Welcome to Clinical Care System! Your username is: {$username}. Role: {$role}. Please contact your administrator for password. Visit: {$login_url}";

        $success_count = 0;
        $errors = [];

        // Send via SMS
        if ($method === 'sms' || $method === 'both') {
            // Get phone number from mothers table or users table
            $phone_query = "SELECT phone FROM mothers WHERE assigned_doctor_id = ? OR assigned_nurse_id = ? LIMIT 1";
            $phone_stmt = $conn->prepare($phone_query);
            $phone_stmt->bind_param('ii', $user_id, $user_id);
            $phone_stmt->execute();
            $phone_result = $phone_stmt->get_result();
            $phone_row = $phone_result->fetch_assoc();

            if ($phone_row && !empty($phone_row['phone'])) {
                // Send SMS using SMSNotification class
                $sms = new SMSNotification($conn);
                if ($sms->sendSMS(null, $phone_row['phone'], $sms_message, 'user_credentials')) {
                    $success_count++;
                    $response['sms_sent'] = true;
                } else {
                    $errors[] = 'Failed to send SMS';
                    $response['sms_sent'] = false;
                }
            } else {
                $errors[] = 'No phone number found for this user';
                $response['sms_sent'] = false;
            }
        }

        // Send via Email
        if ($method === 'email' || $method === 'both') {
            $email_subject = "Clinical Care System - Account Created";
            $email_headers = "MIME-Version: 1.0" . "\r\n";
            $email_headers .= "Content-type: text/plain; charset=UTF-8" . "\r\n";
            $email_headers .= "From: admin@clinicalcaresystem.local" . "\r\n";

            if (mail($email, $email_subject, $email_body, $email_headers)) {
                $success_count++;
                $response['email_sent'] = true;
            } else {
                $errors[] = 'Failed to send email';
                $response['email_sent'] = false;
            }
        }

        if ($success_count > 0) {
            http_response_code(200);
            $response['success'] = true;
            $response['message'] = 'Credentials sent successfully via ' . $method;
            
            // Log the credential sharing
            $log_query = "INSERT INTO credential_logs (user_id, method, sent_at) VALUES (?, ?, NOW())";
            $log_stmt = $conn->prepare($log_query);
            $log_stmt->bind_param('is', $user_id, $method);
            $log_stmt->execute();
        } else {
            http_response_code(500);
            $response['success'] = false;
            $response['message'] = 'Failed to send credentials: ' . implode(', ', $errors);
        }

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }
    } else {
        http_response_code(405);
        $response['success'] = false;
        $response['message'] = 'Method not allowed';
    }
} catch (Exception $e) {
    http_response_code(500);
    $response['success'] = false;
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>
