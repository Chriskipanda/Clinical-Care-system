<?php
/**
 * Nurse Profile API
 * Handles nurse profile management and data retrieval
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
        // Get nurse profile
        $nurse_id = $_GET['nurse_id'] ?? $_SESSION['user_id'];
        
        $query = "SELECT id, first_name, last_name, email, phone, registration_number, shift, created_at FROM nurses WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $nurse_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $response['success'] = true;
            $response['data'] = $result->fetch_assoc();
        } else {
            http_response_code(404);
            $response['success'] = false;
            $response['message'] = 'Nurse not found';
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Update nurse profile
        $data = json_decode(file_get_contents('php://input'), true);
        
        $first_name = $data['first_name'] ?? null;
        $last_name = $data['last_name'] ?? null;
        $shift = $data['shift'] ?? null;

        $query = "UPDATE nurses SET first_name = ?, last_name = ?, shift = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('sssi', $first_name, $last_name, $shift, $_SESSION['user_id']);

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Profile updated successfully';
        } else {
            http_response_code(500);
            $response['success'] = false;
            $response['message'] = 'Failed to update profile';
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
