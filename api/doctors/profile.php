<?php
/**
 * Doctor Profile API
 * Handles doctor profile management and data retrieval
 */

header('Content-Type: application/json');

// Include necessary files
require_once '../../config/database.php';
require_once '../../includes/Auth.php';

// Initialize response
$response = [];

try {
    // Check authentication
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        $response['success'] = false;
        $response['message'] = 'Unauthorized access';
        echo json_encode($response);
        exit;
    }

    // Handle different request methods
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get doctor profile
        $doctor_id = $_GET['doctor_id'] ?? $_SESSION['user_id'];
        
        $query = "SELECT id, first_name, last_name, email, phone, specialization, license_number, created_at FROM doctors WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $doctor_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $response['success'] = true;
            $response['data'] = $result->fetch_assoc();
        } else {
            http_response_code(404);
            $response['success'] = false;
            $response['message'] = 'Doctor not found';
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Update doctor profile
        $data = json_decode(file_get_contents('php://input'), true);
        
        $first_name = $data['first_name'] ?? null;
        $last_name = $data['last_name'] ?? null;
        $specialization = $data['specialization'] ?? null;

        $query = "UPDATE doctors SET first_name = ?, last_name = ?, specialization = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('sssi', $first_name, $last_name, $specialization, $_SESSION['user_id']);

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
