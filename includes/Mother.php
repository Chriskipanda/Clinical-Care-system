<?php
/**
 * Mother/Patient Management Class
 */

class Mother {
    private $conn;
    
    public function __construct($db_conn) {
        $this->conn = $db_conn;
    }
    
    /**
     * Register a new mother
     */
    public function register($data) {
        $first_name = $this->conn->real_escape_string($data['first_name']);
        $last_name = $this->conn->real_escape_string($data['last_name']);
        $email = $this->conn->real_escape_string($data['email'] ?? '');
        $phone = $this->conn->real_escape_string($data['phone']);
        $dob = $this->conn->real_escape_string($data['date_of_birth']);
        $national_id = $this->conn->real_escape_string($data['national_id'] ?? '');
        $address = $this->conn->real_escape_string($data['address'] ?? '');
        $emergency_contact = $this->conn->real_escape_string($data['emergency_contact'] ?? '');
        $marital_status = $this->conn->real_escape_string($data['marital_status'] ?? 'married');
        
        $query = "INSERT INTO mothers (first_name, last_name, email, phone, date_of_birth, national_id, address, emergency_contact, marital_status)
                 VALUES ('$first_name', '$last_name', '$email', '$phone', '$dob', '$national_id', '$address', '$emergency_contact', '$marital_status')";
        
        if ($this->conn->query($query)) {
            return $this->conn->insert_id;
        }
        
        return false;
    }
    
    /**
     * Get mother by ID
     */
    public function getById($mother_id) {
        $query = "SELECT * FROM mothers WHERE id = '$mother_id'";
        $result = $this->conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return false;
    }
    
    /**
     * Get mother with full details
     */
    public function getFullDetails($mother_id) {
        $mother_id = intval($mother_id);
        
        $query = "SELECT m.*, 
                         GROUP_CONCAT(DISTINCT b.baby_name SEPARATOR ', ') as babies,
                         COUNT(DISTINCT cv.id) as visit_count,
                         MAX(cv.visit_date) as last_visit
                 FROM mothers m
                 LEFT JOIN babies b ON m.id = b.mother_id
                 LEFT JOIN clinical_visits cv ON m.id = cv.mother_id
                 WHERE m.id = '$mother_id'
                 GROUP BY m.id";
        
        $result = $this->conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return false;
    }
    
    /**
     * Update mother details
     */
    public function update($mother_id, $data) {
        $mother_id = intval($mother_id);
        
        $updates = [];
        $allowed_fields = ['first_name', 'last_name', 'email', 'phone', 'address', 'emergency_contact', 'marital_status'];
        
        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $value = $this->conn->real_escape_string($data[$field]);
                $updates[] = "$field = '$value'";
            }
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $query = "UPDATE mothers SET " . implode(', ', $updates) . " WHERE id = '$mother_id'";
        
        return $this->conn->query($query);
    }
    
    /**
     * Search mothers
     */
    public function search($search_term, $limit = 50) {
        $search_term = $this->conn->real_escape_string($search_term);
        
        $query = "SELECT * FROM mothers 
                 WHERE (first_name LIKE '%$search_term%' 
                        OR last_name LIKE '%$search_term%' 
                        OR phone LIKE '%$search_term%'
                        OR rfid_card_number LIKE '%$search_term%')
                 AND is_active = 1
                 LIMIT $limit";
        
        return $this->conn->query($query);
    }
    
    /**
     * Get all active mothers
     */
    public function getAll($limit = 100, $offset = 0) {
        $query = "SELECT * FROM mothers 
                 WHERE is_active = 1
                 ORDER BY created_at DESC
                 LIMIT $limit OFFSET $offset";
        
        return $this->conn->query($query);
    }
    
    /**
     * Get mothers due for visit
     */
    public function getDueForVisit() {
        $query = "SELECT m.*, MAX(cv.next_visit_date) as due_date
                 FROM mothers m
                 LEFT JOIN clinical_visits cv ON m.id = cv.mother_id
                 WHERE m.is_active = 1
                 AND (cv.next_visit_date IS NULL OR cv.next_visit_date <= CURDATE())
                 GROUP BY m.id
                 ORDER BY cv.next_visit_date ASC";
        
        return $this->conn->query($query);
    }
    
    /**
     * Deactivate mother (soft delete)
     */
    public function deactivate($mother_id) {
        $mother_id = intval($mother_id);
        
        $query = "UPDATE mothers SET is_active = 0 WHERE id = '$mother_id'";
        
        return $this->conn->query($query);
    }
}

?>
