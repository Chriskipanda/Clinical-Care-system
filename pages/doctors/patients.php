<?php
/**
 * Doctor Patients List Page
 * Display all patients assigned to the doctor
 */

session_start();
require_once '../../config/database.php';
require_once '../../includes/Auth.php';

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'doctor') {
    header('Location: ../../index.php');
    exit;
}

$doctor_id = $_SESSION['user_id'];
$page = $_GET['page'] ?? 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Get patients assigned to this doctor
$query = "SELECT id, first_name, last_name, date_of_birth, phone, email FROM mothers 
         WHERE assigned_doctor_id = ? 
         ORDER BY first_name ASC 
         LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('iii', $doctor_id, $limit, $offset);
$stmt->execute();
$patients = $stmt->get_result();

// Get total count
$count_query = "SELECT COUNT(*) as total FROM mothers WHERE assigned_doctor_id = ?";
$count_stmt = $conn->prepare($count_query);
$count_stmt->bind_param('i', $doctor_id);
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Patients - Doctor Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="container">
        <?php include '../../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header>
                <h1>My Patients</h1>
                <p>Total: <?php echo $total; ?> patients</p>
            </header>

            <table class="patients-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Date of Birth</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($patient = $patients->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($patient['date_of_birth'])); ?></td>
                            <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                            <td><?php echo htmlspecialchars($patient['email']); ?></td>
                            <td>
                                <a href="patient-detail.php?id=<?php echo $patient['id']; ?>">View</a>
                                <a href="../../pages/visit-record.php?patient_id=<?php echo $patient['id']; ?>">Record Visit</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=1">First</a>
                    <a href="?page=<?php echo $page - 1; ?>">Previous</a>
                <?php endif; ?>

                <span>Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>">Next</a>
                    <a href="?page=<?php echo $total_pages; ?>">Last</a>
                <?php endif; ?>
            </div>

            <a href="dashboard.php" class="btn">Back to Dashboard</a>
        </main>
    </div>
</body>
</html>
