<?php
/**
 * Nurse Dashboard Page
 * Main dashboard for nurses to manage assigned visits and patients
 */

session_start();
require_once '../../config/database.php';
require_once '../../includes/Auth.php';

// Check if user is logged in and is a nurse
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'nurse') {
    header('Location: ../../index.php');
    exit;
}

$nurse_id = $_SESSION['user_id'];

// Get nurse information
$query = "SELECT first_name, last_name, shift FROM nurses WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $nurse_id);
$stmt->execute();
$nurse = $stmt->get_result()->fetch_assoc();

// Get pending visits count
$query = "SELECT COUNT(*) as visit_count FROM visits WHERE assigned_nurse_id = ? AND status = 'pending'";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $nurse_id);
$stmt->execute();
$pending_visits = $stmt->get_result()->fetch_assoc()['visit_count'];

// Get completed visits count
$query = "SELECT COUNT(*) as visit_count FROM visits WHERE assigned_nurse_id = ? AND status = 'completed'";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $nurse_id);
$stmt->execute();
$completed_visits = $stmt->get_result()->fetch_assoc()['visit_count'];

// Get recent assigned visits
$query = "SELECT v.id, v.visit_date, v.status, m.first_name, m.last_name FROM visits v 
         JOIN mothers m ON v.mother_id = m.id 
         WHERE v.assigned_nurse_id = ? 
         ORDER BY v.visit_date DESC LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $nurse_id);
$stmt->execute();
$recent_visits = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nurse Dashboard - Clinical Care System</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="container">
        <?php include '../../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header>
                <h1>Nurse Dashboard</h1>
                <p>Welcome, <?php echo htmlspecialchars($nurse['first_name'] ?? 'Nurse'); ?> <?php echo htmlspecialchars($nurse['last_name']); ?></p>
            </header>

            <section class="dashboard-stats">
                <div class="stat-card">
                    <h3>Pending Visits</h3>
                    <p class="stat-number"><?php echo $pending_visits; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Completed Visits</h3>
                    <p class="stat-number"><?php echo $completed_visits; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Current Shift</h3>
                    <p><?php echo ucfirst(htmlspecialchars($nurse['shift'] ?? 'Not Set')); ?></p>
                </div>
            </section>

            <section class="recent-visits">
                <h2>Recent Assigned Visits</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Patient Name</th>
                            <th>Visit Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($visit = $recent_visits->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($visit['first_name'] . ' ' . $visit['last_name']); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($visit['visit_date'])); ?></td>
                                <td><span class="status-<?php echo $visit['status']; ?>"><?php echo ucfirst($visit['status']); ?></span></td>
                                <td><a href="visit-details.php?id=<?php echo $visit['id']; ?>">View</a></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </section>

            <section class="actions">
                <a href="assigned-visits.php" class="btn">View All Assigned Visits</a>
                <a href="../../pages/visit-record.php" class="btn">Record Visit</a>
                <a href="profile.php" class="btn">Edit Profile</a>
            </section>
        </main>
    </div>
</body>
</html>
