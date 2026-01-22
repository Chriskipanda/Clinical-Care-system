<?php
/**
 * Doctor Registration API
 * Handles new doctor registration
 */

header('Content-Type: application/json');

require_once '../../config/database.php';
require_once '../../config/constants.php';

$response = [];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);

        // Validate required fields
        $required_fields = ['first_name', 'last_name', 'email', 'phone', 'specialization', 'license_number', 'password'];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                http_response_code(400);
                $response['success'] = false;
                $response['message'] = "Missing required field: $field";
                echo json_encode($response);
                exit;
            }
        }

        // Check if email already exists
        $check_query = "SELECT id FROM doctors WHERE email = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param('s', $data['email']);
        $check_stmt->execute();

        if ($check_stmt->get_result()->num_rows > 0) {
            http_response_code(409);
            $response['success'] = false;
            $response['message'] = 'Email already registered';
            echo json_encode($response);
            exit;
        }

        // Hash password
        $hashed_password = password_hash($data['password'], PASSWORD_BCRYPT);

        // Insert new doctor
        $insert_query = "INSERT INTO doctors (first_name, last_name, email, phone, specialization, license_number, password, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param('sssssss', 
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            $data['phone'],
            $data['specialization'],
            $data['license_number'],
            $hashed_password
        );

        if ($insert_stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Doctor registered successfully';
            $response['doctor_id'] = $conn->insert_id;
        } else {
            http_response_code(500);
            $response['success'] = false;
            $response['message'] = 'Registration failed';
        }
    } else {
        http_response_code(405);
        $response['success'] = false;
        $response['message'] = 'Method not allowed';
    }
} catch (Exception $e) {
    http_response_code(500);
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
