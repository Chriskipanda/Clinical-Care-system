<?php
/**
 * Doctor Visit Details Page
 * Display detailed visit information with ability to edit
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
    header('Location: dashboard.php');
    exit;
}

$visit_id = $_GET['id'];
$doctor_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $diagnosis = $_POST['diagnosis'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $status = $_POST['status'] ?? '';

    $update_query = "UPDATE visits SET diagnosis = ?, notes = ?, status = ?, updated_at = NOW() WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param('sssi', $diagnosis, $notes, $status, $visit_id);

    if ($update_stmt->execute()) {
        $message = 'Visit updated successfully!';
    } else {
        $error = 'Failed to update visit. Please try again.';
    }
}

// Get visit details and verify doctor access
$query = "SELECT v.*, m.first_name, m.last_name, m.date_of_birth, m.phone, m.email
         FROM visits v
         JOIN mothers m ON v.mother_id = m.id
         WHERE v.id = ? AND (m.assigned_doctor_id = ? OR v.recorded_by = ?)";

$stmt = $conn->prepare($query);
$stmt->bind_param('iii', $visit_id, $doctor_id, $doctor_id);
$stmt->execute();
$visit = $stmt->get_result()->fetch_assoc();

if (!$visit) {
    header('Location: dashboard.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visit Details - Doctor Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .visit-details-container {
            max-width: 900px;
            margin: 20px auto;
        }

        .visit-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .visit-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .info-card {
            background: white;
            padding: 15px;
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
            font-size: 15px;
            color: #333;
            font-weight: 500;
        }

        .form-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .form-section h3 {
            margin-top: 0;
            color: #333;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            font-family: inherit;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.5);
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .btn {
            padding: 10px 30px;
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

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
            padding: 5px 10px;
            border-radius: 4px;
            display: inline-block;
        }

        .status-completed {
            background-color: #d4edda;
            color: #155724;
            padding: 5px 10px;
            border-radius: 4px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include '../../includes/sidebar.php'; ?>
        
        <main class="main-content visit-details-container">
            <div class="visit-header">
                <h1>Visit Details</h1>
                <p>Patient: <?php echo htmlspecialchars($visit['first_name'] . ' ' . $visit['last_name']); ?></p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="visit-info-grid">
                <div class="info-card">
                    <div class="info-label">Visit Date</div>
                    <div class="info-value"><?php echo date('F j, Y H:i', strtotime($visit['visit_date'])); ?></div>
                </div>

                <div class="info-card">
                    <div class="info-label">Current Status</div>
                    <div class="info-value"><span class="status-<?php echo $visit['status']; ?>"><?php echo ucfirst($visit['status']); ?></span></div>
                </div>

                <div class="info-card">
                    <div class="info-label">Patient Phone</div>
                    <div class="info-value"><?php echo htmlspecialchars($visit['phone']); ?></div>
                </div>

                <div class="info-card">
                    <div class="info-label">Patient Email</div>
                    <div class="info-value"><?php echo htmlspecialchars($visit['email']); ?></div>
                </div>
            </div>

            <form method="POST">
                <div class="form-section">
                    <h3>Visit Information</h3>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <option value="pending" <?php echo $visit['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="completed" <?php echo $visit['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $visit['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="diagnosis">Diagnosis</label>
                        <input type="text" id="diagnosis" name="diagnosis" value="<?php echo htmlspecialchars($visit['diagnosis'] ?? ''); ?>" placeholder="Enter diagnosis">
                    </div>

                    <div class="form-group">
                        <label for="notes">Clinical Notes</label>
                        <textarea id="notes" name="notes" placeholder="Enter clinical notes and observations"><?php echo htmlspecialchars($visit['notes'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="patient-detail.php?id=<?php echo $visit['mother_id']; ?>" class="btn btn-secondary">Back to Patient</a>
                </div>
            </form>
        </main>
    </div>
</body>
</html>
