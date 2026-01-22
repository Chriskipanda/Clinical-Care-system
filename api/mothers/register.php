<?php
/**
 * Register New Mother API
 */

require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/Mother.php';
require_once '../../includes/RFIDCard.php';
require_once '../../includes/Auth.php';

header('Content-Type: application/json');

session_start();

$auth = new Auth($conn);
if (!$auth->isLoggedIn() || !$auth->hasRole(['admin', 'nurse', 'receptionist'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    
    // Validate required fields
    $required_fields = ['first_name', 'last_name', 'phone', 'date_of_birth'];
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            echo json_encode(['success' => false, 'message' => ucfirst(str_replace('_', ' ', $field)) . ' is required']);
            exit;
        }
    }
    
    $mother = new Mother($conn);
    $mother_id = $mother->register($data);
    
    if ($mother_id) {
        // Generate RFID card
        $rfid = new RFIDCard($conn);
        $card_number = $rfid->generateCard($mother_id);
        
        // Update mother with RFID card number
        $conn->query("UPDATE mothers SET rfid_card_number = '$card_number' WHERE id = '$mother_id'");
        
        echo json_encode([
            'success' => true,
            'message' => 'Mother registered successfully',
            'mother_id' => $mother_id,
            'rfid_card' => $card_number
        ]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Failed to register mother. Phone number may already exist.']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

?>
