<?php
/**
 * Send SMS Notification API
 */

require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/SMSNotification.php';
require_once '../../includes/Auth.php';

header('Content-Type: application/json');

session_start();

$auth = new Auth($conn);
if (!$auth->isLoggedIn() || !$auth->hasRole(['admin', 'nurse'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mother_id = $_POST['mother_id'] ?? '';
    $phone_number = $_POST['phone_number'] ?? '';
    $message_type = $_POST['message_type'] ?? 'health_tip';
    $custom_message = $_POST['custom_message'] ?? '';
    
    if (empty($mother_id) || empty($phone_number)) {
        echo json_encode(['success' => false, 'message' => 'Mother ID and phone number are required']);
        exit;
    }
    
    $sms = new SMSNotification($conn);
    
    try {
        if ($message_type === 'appointment_reminder') {
            $appointment_date = $_POST['appointment_date'] ?? '';
            $result = $sms->sendAppointmentReminder($mother_id, $phone_number, $appointment_date);
        } elseif ($message_type === 'health_tip') {
            $result = $sms->sendHealthTip($mother_id, $phone_number, $custom_message);
        } elseif ($message_type === 'urgent_alert') {
            $result = $sms->sendUrgentAlert($mother_id, $phone_number, $custom_message);
        } else {
            $result = false;
        }
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'SMS scheduled successfully']);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Failed to send SMS']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

?>
