<?php
/**
 * Nurse Assigned Visits API
 * Handles retrieving and managing visits assigned to a nurse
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
        // Get visits assigned to this nurse
        $nurse_id = $_SESSION['user_id'];
        $status = $_GET['status'] ?? 'all';
        $page = $_GET['page'] ?? 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $query = "SELECT v.id, v.mother_id, v.visit_date, v.status, m.first_name, m.last_name 
                 FROM visits v 
                 JOIN mothers m ON v.mother_id = m.id 
                 WHERE v.assigned_nurse_id = ?";
        
        if ($status !== 'all') {
            $query .= " AND v.status = ?";
        }
        
        $query .= " LIMIT ? OFFSET ?";
        $stmt = $conn->prepare($query);

        if ($status !== 'all') {
            $stmt->bind_param('isii', $nurse_id, $status, $limit, $offset);
        } else {
            $stmt->bind_param('iii', $nurse_id, $limit, $offset);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $visits = [];
        while ($row = $result->fetch_assoc()) {
            $visits[] = $row;
        }

        $response['success'] = true;
        $response['data'] = $visits;
        $response['page'] = $page;
    }
} catch (Exception $e) {
    http_response_code(500);
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
