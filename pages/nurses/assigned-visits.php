<?php
/**
 * Nurse Assigned Visits Page
 * Display all visits assigned to the nurse
 */

session_start();
require_once '../../config/database.php';
require_once '../../includes/Auth.php';

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'nurse') {
    header('Location: ../../index.php');
    exit;
}

$nurse_id = $_SESSION['user_id'];
$page = $_GET['page'] ?? 1;
$status = $_GET['status'] ?? 'all';
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query based on status filter
$query = "SELECT v.id, v.visit_date, v.status, m.first_name, m.last_name FROM visits v 
         JOIN mothers m ON v.mother_id = m.id 
         WHERE v.assigned_nurse_id = ?";

$count_query = "SELECT COUNT(*) as total FROM visits WHERE assigned_nurse_id = ?";

if ($status !== 'all') {
    $query .= " AND v.status = ?";
    $count_query .= " AND status = ?";
}

$query .= " ORDER BY v.visit_date DESC LIMIT ? OFFSET ?";

$stmt = $conn->prepare($query);
if ($status !== 'all') {
    $stmt->bind_param('isii', $nurse_id, $status, $limit, $offset);
} else {
    $stmt->bind_param('iii', $nurse_id, $limit, $offset);
}
$stmt->execute();
$visits = $stmt->get_result();

// Get total count
$count_stmt = $conn->prepare($count_query);
if ($status !== 'all') {
    $count_stmt->bind_param('is', $nurse_id, $status);
} else {
    $count_stmt->bind_param('i', $nurse_id);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assigned Visits - Nurse Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="container">
        <?php include '../../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header>
                <h1>My Assigned Visits</h1>
                <p>Total: <?php echo $total; ?> visits</p>
            </header>

            <!-- Status Filter -->
            <div class="filter-section">
                <a href="?status=all" class="<?php echo $status === 'all' ? 'active' : ''; ?>">All</a>
                <a href="?status=pending" class="<?php echo $status === 'pending' ? 'active' : ''; ?>">Pending</a>
                <a href="?status=completed" class="<?php echo $status === 'completed' ? 'active' : ''; ?>">Completed</a>
                <a href="?status=cancelled" class="<?php echo $status === 'cancelled' ? 'active' : ''; ?>">Cancelled</a>
            </div>

            <table class="visits-table">
                <thead>
                    <tr>
                        <th>Patient Name</th>
                        <th>Visit Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($visit = $visits->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($visit['first_name'] . ' ' . $visit['last_name']); ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($visit['visit_date'])); ?></td>
                            <td><span class="status-<?php echo $visit['status']; ?>"><?php echo ucfirst($visit['status']); ?></span></td>
                            <td>
                                <a href="visit-details.php?id=<?php echo $visit['id']; ?>">View</a>
                                <?php if ($visit['status'] === 'pending'): ?>
                                    <a href="../../pages/visit-record.php?visit_id=<?php echo $visit['id']; ?>">Record</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=1&status=<?php echo $status; ?>">First</a>
                    <a href="?page=<?php echo $page - 1; ?>&status=<?php echo $status; ?>">Previous</a>
                <?php endif; ?>

                <span>Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&status=<?php echo $status; ?>">Next</a>
                    <a href="?page=<?php echo $total_pages; ?>&status=<?php echo $status; ?>">Last</a>
                <?php endif; ?>
            </div>

            <a href="dashboard.php" class="btn">Back to Dashboard</a>
        </main>
    </div>
</body>
</html>
