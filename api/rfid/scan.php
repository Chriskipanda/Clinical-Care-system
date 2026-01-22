<?php
/**
 * RFID Scan Handler - Get patient details when card is scanned
 */

require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/RFIDCard.php';
require_once '../../includes/Auth.php';

header('Content-Type: application/json');

session_start();

// Check authentication
$auth = new Auth($conn);
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Only allow nurses and doctors
if (!$auth->hasRole(['nurse', 'doctor'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $card_number = $_POST['card_number'] ?? '';
    
    if (empty($card_number)) {
        echo json_encode(['success' => false, 'message' => 'Card number is required']);
        exit;
    }
    
    $rfid = new RFIDCard($conn);
    
    // Check if card is valid
    if (!$rfid->isCardValid($card_number)) {
        echo json_encode(['success' => false, 'message' => 'Invalid or inactive card']);
        exit;
    }
    
    // Get mother details
    $mother = $rfid->getMotherByCard($card_number);
    
    if (!$mother) {
        echo json_encode(['success' => false, 'message' => 'Mother record not found']);
        exit;
    }
    
    // Get visit history
    $query = "SELECT * FROM clinical_visits WHERE mother_id = " . intval($mother['id']) . " ORDER BY visit_date DESC LIMIT 5";
    $visits = $conn->query($query);
    $visit_history = [];
    
    while ($visit = $visits->fetch_assoc()) {
        $visit_history[] = $visit;
    }
    
    echo json_encode([
        'success' => true,
        'mother' => $mother,
        'recent_visits' => $visit_history,
        'message' => 'Mother record retrieved successfully'
    ]);
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

?>
