<?php
/**
 * Record Clinical Visit API
 */

require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/ClinicalVisit.php';
require_once '../../includes/Auth.php';

header('Content-Type: application/json');

session_start();

$auth = new Auth($conn);
if (!$auth->isLoggedIn() || !$auth->hasRole(['nurse', 'doctor'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    $data['staff_id'] = $auth->getUserId();
    $data['visit_date'] = $data['visit_date'] ?? date('Y-m-d H:i:s');
    
    $visit = new ClinicalVisit($conn);
    $visit_id = $visit->recordVisit($data);
    
    if ($visit_id) {
        // Record postpartum assessment if provided
        if (isset($data['assessment'])) {
            $visit->recordAssessment($visit_id, $data['mother_id'], $data['assessment']);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Visit recorded successfully',
            'visit_id' => $visit_id
        ]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Failed to record visit']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

?>
