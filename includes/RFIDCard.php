<?php
/**
 * RFID Card Management Class
 */

class RFIDCard {
    private $conn;
    
    public function __construct($db_conn) {
        $this->conn = $db_conn;
    }
    
    /**
     * Generate new RFID card
     */
    public function generateCard($mother_id) {
        // Generate unique RFID card number (can be sequential or random)
        $card_number = 'RFID-' . strtoupper(uniqid()) . '-' . date('Ymd');
        $card_number = $this->conn->real_escape_string($card_number);
        
        $query = "INSERT INTO rfid_cards (card_number, mother_id, issued_date, card_status)
                 VALUES ('$card_number', '$mother_id', NOW(), 'active')";
        
        if ($this->conn->query($query)) {
            return $card_number;
        }
        
        return false;
    }
    
    /**
     * Get mother details by RFID card
     */
    public function getMotherByCard($card_number) {
        $card_number = $this->conn->real_escape_string($card_number);
        
        $query = "SELECT m.*, b.baby_name, b.date_of_birth as baby_dob, b.gender as baby_gender
                 FROM mothers m
                 LEFT JOIN babies b ON m.id = b.mother_id
                 WHERE m.rfid_card_number = '$card_number' AND m.is_active = 1
                 LIMIT 1";
        
        $result = $this->conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return false;
    }
    
    /**
     * Get mother details by card ID (for admin)
     */
    public function getMotherByCardId($card_number) {
        $card_number = $this->conn->real_escape_string($card_number);
        
        $query = "SELECT rf.*, m.* FROM rfid_cards rf
                 LEFT JOIN mothers m ON rf.mother_id = m.id
                 WHERE rf.card_number = '$card_number'";
        
        $result = $this->conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return false;
    }
    
    /**
     * Deactivate card
     */
    public function deactivateCard($card_number, $reason = '') {
        $card_number = $this->conn->real_escape_string($card_number);
        $reason = $this->conn->real_escape_string($reason);
        
        $status = ($reason === 'lost') ? 'lost' : 'inactive';
        
        $query = "UPDATE rfid_cards SET card_status = '$status' WHERE card_number = '$card_number'";
        
        return $this->conn->query($query);
    }
    
    /**
     * Report card as lost and issue new one
     */
    public function reportCardLost($card_number, $mother_id) {
        // Deactivate lost card
        if ($this->deactivateCard($card_number, 'lost')) {
            // Generate new card for mother
            return $this->generateCard($mother_id);
        }
        
        return false;
    }
    
    /**
     * Get all active cards
     */
    public function getAllActiveCards() {
        $query = "SELECT rf.*, m.first_name, m.last_name, m.phone
                 FROM rfid_cards rf
                 LEFT JOIN mothers m ON rf.mother_id = m.id
                 WHERE rf.card_status = 'active'
                 ORDER BY rf.issued_date DESC";
        
        return $this->conn->query($query);
    }
    
    /**
     * Validate card status
     */
    public function isCardValid($card_number) {
        $card_number = $this->conn->real_escape_string($card_number);
        
        $query = "SELECT card_status FROM rfid_cards WHERE card_number = '$card_number'";
        $result = $this->conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            $card = $result->fetch_assoc();
            return $card['card_status'] === 'active';
        }
        
        return false;
    }
}

?>
