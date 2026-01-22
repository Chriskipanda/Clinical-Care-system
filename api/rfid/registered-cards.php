<?php
/**
 * Retrieve Registered RFID Cards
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

// Ensure RFID cards table exists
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

@$conn->query($create_table);

// Get recent registered cards
$query = "SELECT 
            rc.id,
            rc.card_number,
            rc.status,
            rc.notes,
            rc.created_at,
            m.id as mother_id,
            m.first_name,
            m.last_name,
            m.phone
          FROM rfid_cards rc
          JOIN mothers m ON rc.mother_id = m.id
          ORDER BY rc.created_at DESC
          LIMIT 10";

$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    $cards = [];
    while ($row = $result->fetch_assoc()) {
        $cards[] = $row;
    }
    echo json_encode(['success' => true, 'cards' => $cards]);
} else {
    echo json_encode(['success' => true, 'cards' => []]);
}

$conn->close();
?>
