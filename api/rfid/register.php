<?php
/**
 * RFID Card Registration API
 */

require_once '../../config/database.php';
require_once '../../includes/Auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$auth = new Auth($conn);
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Allow admin, nurse, and doctor roles
if (!$auth->hasRole(['admin', 'nurse', 'doctor'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$mother_id = $_POST['mother_id'] ?? null;
$card_number = $_POST['card_number'] ?? null;
$status = $_POST['status'] ?? 'active';
$notes = $_POST['notes'] ?? '';

if (!$mother_id || !$card_number) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate mother exists
$check_mother = $conn->query("SELECT id FROM mothers WHERE id = " . (int)$mother_id);
if (!$check_mother || $check_mother->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Mother not found']);
    exit;
}

// Check if card already registered
$check_card = $conn->query("SELECT id FROM mothers WHERE rfid_card_number = '" . $conn->real_escape_string($card_number) . "' AND id != " . (int)$mother_id);
if ($check_card && $check_card->num_rows > 0) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'This RFID card is already registered to another mother']);
    exit;
}

// Create RFID registry table if not exists
$create_table = "CREATE TABLE IF NOT EXISTS rfid_cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mother_id INT NOT NULL,
    card_number VARCHAR(100) NOT NULL UNIQUE,
    status VARCHAR(20) DEFAULT 'active',
    notes LONGTEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (mother_id) REFERENCES mothers(id),
    INDEX idx_card_number (card_number),
    INDEX idx_mother_id (mother_id),
    INDEX idx_status (status)
)";

$conn->query($create_table);

// Update mother's RFID card
$update_mother = "UPDATE mothers SET rfid_card_number = '" . $conn->real_escape_string($card_number) . "' WHERE id = " . (int)$mother_id;

if (!$conn->query($update_mother)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update mother record: ' . $conn->error]);
    exit;
}

// Insert into RFID cards registry
$user_id = $_SESSION['user_id'] ?? null;
$insert_card = "INSERT INTO rfid_cards (mother_id, card_number, status, notes, created_by) 
                VALUES (" . (int)$mother_id . ", '" . $conn->real_escape_string($card_number) . "', '" . $conn->real_escape_string($status) . "', '" . $conn->real_escape_string($notes) . "', " . ($user_id ? (int)$user_id : 'NULL') . ")
                ON DUPLICATE KEY UPDATE 
                status = '" . $conn->real_escape_string($status) . "',
                notes = '" . $conn->real_escape_string($notes) . "',
                updated_at = CURRENT_TIMESTAMP";

if ($conn->query($insert_card)) {
    // Get the registered card details for printing
    $card_query = $conn->query("SELECT m.id, m.first_name, m.last_name, m.phone, m.date_of_birth, rc.card_number, rc.created_at FROM rfid_cards rc JOIN mothers m ON rc.mother_id = m.id WHERE rc.card_number = '" . $conn->real_escape_string($card_number) . "'");
    
    $card_details = null;
    if ($card_query && $card_query->num_rows > 0) {
        $card_details = $card_query->fetch_assoc();
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'RFID card registered successfully',
        'card' => $card_details
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to register card: ' . $conn->error]);
}

$conn->close();
?>
