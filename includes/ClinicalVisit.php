<?php
/**
 * Clinical Visit Management Class
 */

class ClinicalVisit {
    private $conn;
    
    public function __construct($db_conn) {
        $this->conn = $db_conn;
    }
    
    /**
     * Record a new clinical visit
     */
    public function recordVisit($data) {
        $mother_id = intval($data['mother_id']);
        $visit_date = $this->conn->real_escape_string($data['visit_date']);
        $visit_type = $this->conn->real_escape_string($data['visit_type']);
        $staff_id = intval($data['staff_id']);
        $bp_sys = isset($data['bp_systolic']) ? intval($data['bp_systolic']) : 0;
        $bp_dia = isset($data['bp_diastolic']) ? intval($data['bp_diastolic']) : 0;
        $weight = isset($data['weight']) ? floatval($data['weight']) : 0;
        $temperature = isset($data['temperature']) ? floatval($data['temperature']) : 0;
        $pulse = isset($data['pulse_rate']) ? intval($data['pulse_rate']) : 0;
        $notes = $this->conn->real_escape_string($data['notes'] ?? '');
        $next_visit = $this->conn->real_escape_string($data['next_visit_date'] ?? '');
        
        $query = "INSERT INTO clinical_visits 
                 (mother_id, visit_date, visit_type, staff_id, bp_systolic, bp_diastolic, weight, temperature, pulse_rate, notes, next_visit_date)
                 VALUES ('$mother_id', '$visit_date', '$visit_type', '$staff_id', '$bp_sys', '$bp_dia', '$weight', '$temperature', '$pulse', '$notes', '$next_visit')";
        
        if ($this->conn->query($query)) {
            return $this->conn->insert_id;
        }
        
        return false;
    }
    
    /**
     * Record postpartum assessment
     */
    public function recordAssessment($visit_id, $mother_id, $data) {
        $visit_id = intval($visit_id);
        $mother_id = intval($mother_id);
        
        $fields = [];
        $assessment_fields = [
            'vaginal_bleeding', 'lochia_color', 'wound_healing_status',
            'breast_examination', 'breastfeeding_status', 'emotional_status',
            'fatigue_level', 'pain_level', 'sleep_quality', 'appetite'
        ];
        
        foreach ($assessment_fields as $field) {
            if (isset($data[$field])) {
                $value = $this->conn->real_escape_string($data[$field]);
                $fields[] = "$field = '$value'";
            }
        }
        
        // Handle boolean fields
        $boolean_fields = ['perineal_pain', 'breast_pain', 'signs_infection', 'vaccination_given'];
        foreach ($boolean_fields as $field) {
            if (isset($data[$field])) {
                $value = ($data[$field] === true || $data[$field] === '1') ? 1 : 0;
                $fields[] = "$field = $value";
            }
        }
        
        $query = "INSERT INTO postpartum_assessment (visit_id, mother_id, " . implode(', ', array_keys($data)) . ")
                 VALUES ('$visit_id', '$mother_id', " . implode(', ', array_values($data)) . ")
                 ON DUPLICATE KEY UPDATE " . implode(', ', $fields);
        
        return $this->conn->query($query);
    }
    
    /**
     * Get visit history for a mother
     */
    public function getMotherVisits($mother_id, $limit = 50) {
        $mother_id = intval($mother_id);
        
        $query = "SELECT cv.*, u.full_name as staff_name, u.role
                 FROM clinical_visits cv
                 JOIN users u ON cv.staff_id = u.id
                 WHERE cv.mother_id = '$mother_id'
                 ORDER BY cv.visit_date DESC
                 LIMIT $limit";
        
        return $this->conn->query($query);
    }
    
    /**
     * Get visit details with assessment
     */
    public function getVisitDetails($visit_id) {
        $visit_id = intval($visit_id);
        
        $query = "SELECT cv.*, u.full_name, pa.*
                 FROM clinical_visits cv
                 LEFT JOIN users u ON cv.staff_id = u.id
                 LEFT JOIN postpartum_assessment pa ON cv.id = pa.visit_id
                 WHERE cv.id = '$visit_id'";
        
        $result = $this->conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return false;
    }
    
    /**
     * Get upcoming visits
     */
    public function getUpcomingVisits($days = 7) {
        $query = "SELECT m.*, cv.next_visit_date
                 FROM mothers m
                 LEFT JOIN (
                     SELECT mother_id, MAX(next_visit_date) as next_visit_date
                     FROM clinical_visits
                     WHERE next_visit_date IS NOT NULL
                     GROUP BY mother_id
                 ) cv ON m.id = cv.mother_id
                 WHERE m.is_active = 1
                 AND cv.next_visit_date IS NOT NULL
                 AND cv.next_visit_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL $days DAY)
                 ORDER BY cv.next_visit_date ASC";
        
        return $this->conn->query($query);
    }
    
    /**
     * Get overdue visits
     */
    public function getOverdueVisits() {
        $query = "SELECT m.*, MAX(cv.next_visit_date) as due_date
                 FROM mothers m
                 LEFT JOIN clinical_visits cv ON m.id = cv.mother_id
                 WHERE m.is_active = 1
                 AND cv.next_visit_date < CURDATE()
                 GROUP BY m.id
                 ORDER BY cv.next_visit_date ASC";
        
        return $this->conn->query($query);
    }
    
    /**
     * Update visit
     */
    public function updateVisit($visit_id, $data) {
        $visit_id = intval($visit_id);
        
        $updates = [];
        $allowed_fields = ['bp_systolic', 'bp_diastolic', 'weight', 'temperature', 'pulse_rate', 'notes', 'next_visit_date'];
        
        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $value = $this->conn->real_escape_string($data[$field]);
                $updates[] = "$field = '$value'";
            }
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $query = "UPDATE clinical_visits SET " . implode(', ', $updates) . " WHERE id = '$visit_id'";
        
        return $this->conn->query($query);
    }
    
    /**
     * Add prescription to visit
     */
    public function addPrescription($visit_id, $mother_id, $data) {
        $visit_id = intval($visit_id);
        $mother_id = intval($mother_id);
        $medicine = $this->conn->real_escape_string($data['medicine_name']);
        $dosage = $this->conn->real_escape_string($data['dosage']);
        $frequency = $this->conn->real_escape_string($data['frequency']);
        $duration = $this->conn->real_escape_string($data['duration']);
        $prescribed_by = intval($data['prescribed_by']);
        $notes = $this->conn->real_escape_string($data['notes'] ?? '');
        
        $query = "INSERT INTO prescriptions 
                 (visit_id, mother_id, medicine_name, dosage, frequency, duration, prescribed_by, notes)
                 VALUES ('$visit_id', '$mother_id', '$medicine', '$dosage', '$frequency', '$duration', '$prescribed_by', '$notes')";
        
        return $this->conn->query($query);
    }
}

?>
