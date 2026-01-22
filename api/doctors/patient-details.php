<?php
/**
 * Doctor Patient Details API
 * Handles retrieving detailed patient information
 */

header('Content-Type: application/json');

require_once '../../config/database.php';
require_once '../../includes/Auth.php';

$response = [];

try {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        $response['success'] = false;
        $response['message'] = 'Unauthorized access';
        echo json_encode($response);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (!isset($_GET['patient_id'])) {
            http_response_code(400);
            $response['success'] = false;
            $response['message'] = 'Patient ID required';
            echo json_encode($response);
            exit;
        }

        $patient_id = $_GET['patient_id'];
        $doctor_id = $_SESSION['user_id'];

        // Get patient details - verify doctor has access
        $query = "SELECT * FROM mothers WHERE id = ? AND assigned_doctor_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('ii', $patient_id, $doctor_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $patient = $result->fetch_assoc();
            
            // Get patient's visit history
            $visits_query = "SELECT id, visit_date, status, notes FROM visits WHERE mother_id = ? ORDER BY visit_date DESC LIMIT 10";
            $visits_stmt = $conn->prepare($visits_query);
            $visits_stmt->bind_param('i', $patient_id);
            $visits_stmt->execute();
            $visits = $visits_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            // Get RFID card info if exists
            $rfid_query = "SELECT card_id, registered_at FROM rfid_cards WHERE mother_id = ? LIMIT 1";
            $rfid_stmt = $conn->prepare($rfid_query);
            $rfid_stmt->bind_param('i', $patient_id);
            $rfid_stmt->execute();
            $rfid = $rfid_stmt->get_result()->fetch_assoc();

            $response['success'] = true;
            $response['data'] = [
                'patient' => $patient,
                'visits' => $visits,
                'rfid_card' => $rfid
            ];
        } else {
            http_response_code(403);
            $response['success'] = false;
            $response['message'] = 'Patient not found or access denied';
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
