<?php
/**
 * Doctor Patient Details Page
 * Display comprehensive patient information and visit history
 */

session_start();
require_once '../../config/database.php';
require_once '../../includes/Auth.php';

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'doctor') {
    header('Location: ../../index.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: patients.php');
    exit;
}

$patient_id = $_GET['id'];
$doctor_id = $_SESSION['user_id'];

// Get patient details - verify doctor access
$query = "SELECT * FROM mothers WHERE id = ? AND assigned_doctor_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('ii', $patient_id, $doctor_id);
$stmt->execute();
$patient = $stmt->get_result()->fetch_assoc();

if (!$patient) {
    header('Location: patients.php');
    exit;
}

// Get patient's visit history
$visits_query = "SELECT id, visit_date, status, notes, diagnosis FROM visits WHERE mother_id = ? ORDER BY visit_date DESC";
$visits_stmt = $conn->prepare($visits_query);
$visits_stmt->bind_param('i', $patient_id);
$visits_stmt->execute();
$visits = $visits_stmt->get_result();

// Get RFID card info if exists
$rfid_query = "SELECT card_id, registered_at FROM rfid_cards WHERE mother_id = ? LIMIT 1";
$rfid_stmt = $conn->prepare($rfid_query);
$rfid_stmt->bind_param('i', $patient_id);
$rfid_stmt->execute();
$rfid = $rfid_stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Details - Doctor Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .patient-details-container {
            max-width: 1000px;
            margin: 20px auto;
        }

        .patient-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .patient-header h1 {
            margin: 0;
            font-size: 28px;
        }

        .patient-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }

        .info-label {
            font-size: 12px;
            color: #999;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 16px;
            color: #333;
            font-weight: 500;
        }

        .section {
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }

        .visits-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .visits-table thead {
            background-color: #f8f9fa;
        }

        .visits-table th,
        .visits-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        .visits-table th {
            font-weight: 600;
            color: #333;
        }

        .visits-table tr:hover {
            background-color: #f8f9fa;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-completed {
            background-color: #d4edda;
            color: #155724;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background-color: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background-color: #5568d3;
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #545b62;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #999;
            background: #f9f9f9;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include '../../includes/sidebar.php'; ?>
        
        <main class="main-content patient-details-container">
            <div class="patient-header">
                <h1><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></h1>
                <p>Patient ID: <?php echo $patient_id; ?></p>
            </div>

            <div class="patient-info-grid">
                <div class="info-card">
                    <div class="info-label">Date of Birth</div>
                    <div class="info-value"><?php echo date('F j, Y', strtotime($patient['date_of_birth'])); ?></div>
                </div>

                <div class="info-card">
                    <div class="info-label">Phone Number</div>
                    <div class="info-value"><?php echo htmlspecialchars($patient['phone']); ?></div>
                </div>

                <div class="info-card">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?php echo htmlspecialchars($patient['email']); ?></div>
                </div>

                <div class="info-card">
                    <div class="info-label">Blood Type</div>
                    <div class="info-value"><?php echo htmlspecialchars($patient['blood_type'] ?? 'Not Set'); ?></div>
                </div>

                <?php if ($rfid): ?>
                <div class="info-card">
                    <div class="info-label">RFID Card ID</div>
                    <div class="info-value"><?php echo htmlspecialchars($rfid['card_id']); ?></div>
                </div>
                <?php endif; ?>

                <div class="info-card">
                    <div class="info-label">Registration Date</div>
                    <div class="info-value"><?php echo date('F j, Y', strtotime($patient['created_at'])); ?></div>
                </div>
            </div>

            <div class="section">
                <h2 class="section-title">Visit History</h2>
                <?php if ($visits->num_rows > 0): ?>
                    <table class="visits-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Diagnosis</th>
                                <th>Notes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($visit = $visits->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M j, Y H:i', strtotime($visit['visit_date'])); ?></td>
                                    <td><span class="status-<?php echo $visit['status']; ?>"><?php echo ucfirst($visit['status']); ?></span></td>
                                    <td><?php echo htmlspecialchars($visit['diagnosis'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars(substr($visit['notes'] ?? '', 0, 50)) . (strlen($visit['notes'] ?? '') > 50 ? '...' : ''); ?></td>
                                    <td><a href="visit-detail.php?id=<?php echo $visit['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">View</a></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data">No visits recorded yet</div>
                <?php endif; ?>
            </div>

            <div class="action-buttons">
                <a href="../../pages/visit-record.php?patient_id=<?php echo $patient_id; ?>" class="btn btn-primary">Record New Visit</a>
                <a href="patients.php" class="btn btn-secondary">Back to Patients</a>
            </div>
        </main>
    </div>
</body>
</html>
