<?php
/**
 * Doctor Patients API
 * Handles retrieving patients assigned to a doctor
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
        // Get all patients assigned to this doctor
        $doctor_id = $_SESSION['user_id'];
        $page = $_GET['page'] ?? 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $query = "SELECT id, first_name, last_name, date_of_birth, phone, email FROM mothers 
                 WHERE assigned_doctor_id = ? LIMIT ? OFFSET ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('iii', $doctor_id, $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();

        $patients = [];
        while ($row = $result->fetch_assoc()) {
            $patients[] = $row;
        }

        $response['success'] = true;
        $response['data'] = $patients;
        $response['page'] = $page;
    }
} catch (Exception $e) {
    http_response_code(500);
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
