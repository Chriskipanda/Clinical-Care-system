<?php
/**
 * Doctor Visit Details API
 * Handles retrieving detailed visit information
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
        if (!isset($_GET['visit_id'])) {
            http_response_code(400);
            $response['success'] = false;
            $response['message'] = 'Visit ID required';
            echo json_encode($response);
            exit;
        }

        $visit_id = $_GET['visit_id'];
        $doctor_id = $_SESSION['user_id'];

        // Get visit details and verify doctor access
        $query = "SELECT v.*, m.first_name, m.last_name, m.date_of_birth, m.phone, m.email, m.blood_type
                 FROM visits v
                 JOIN mothers m ON v.mother_id = m.id
                 WHERE v.id = ? AND (m.assigned_doctor_id = ? OR v.recorded_by = ?)";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param('iii', $visit_id, $doctor_id, $doctor_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $response['success'] = true;
            $response['data'] = $result->fetch_assoc();
        } else {
            http_response_code(403);
            $response['success'] = false;
            $response['message'] = 'Visit not found or access denied';
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Update visit details
        $data = json_decode(file_get_contents('php://input'), true);
        $visit_id = $_GET['visit_id'] ?? null;

        if (!$visit_id) {
            http_response_code(400);
            $response['success'] = false;
            $response['message'] = 'Visit ID required';
            echo json_encode($response);
            exit;
        }

        $doctor_id = $_SESSION['user_id'];

        // Verify doctor can update this visit
        $verify_query = "SELECT v.id FROM visits v 
                        JOIN mothers m ON v.mother_id = m.id 
                        WHERE v.id = ? AND v.recorded_by = ?";
        $verify_stmt = $conn->prepare($verify_query);
        $verify_stmt->bind_param('ii', $visit_id, $doctor_id);
        $verify_stmt->execute();

        if ($verify_stmt->get_result()->num_rows === 0) {
            http_response_code(403);
            $response['success'] = false;
            $response['message'] = 'Cannot update this visit';
            echo json_encode($response);
            exit;
        }

        // Update visit
        $notes = $data['notes'] ?? null;
        $status = $data['status'] ?? null;
        $diagnosis = $data['diagnosis'] ?? null;

        $update_query = "UPDATE visits SET notes = ?, status = ?, diagnosis = ?, updated_at = NOW() WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param('sssi', $notes, $status, $diagnosis, $visit_id);

        if ($update_stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Visit updated successfully';
        } else {
            http_response_code(500);
            $response['success'] = false;
            $response['message'] = 'Failed to update visit';
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
