<?php
/**
 * Reports Page
 */

require_once '../config/database.php';
require_once '../includes/Auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$auth = new Auth($conn);
if (!$auth->isLoggedIn()) {
    header('Location: /');
    exit;
}

// Get statistics
$stats = [];

// Total mothers
$result = $conn->query("SELECT COUNT(*) as count FROM mothers WHERE is_active = 1");
$stats['total_mothers'] = $result->fetch_assoc()['count'];

// Total visits
$result = $conn->query("SELECT COUNT(*) as count FROM clinical_visits");
$stats['total_visits'] = $result->fetch_assoc()['count'];

// Visits this month
$result = $conn->query("SELECT COUNT(*) as count FROM clinical_visits WHERE MONTH(visit_date) = MONTH(NOW()) AND YEAR(visit_date) = YEAR(NOW())");
$stats['visits_this_month'] = $result->fetch_assoc()['count'];

// Overdue visits
$result = $conn->query("SELECT COUNT(DISTINCT m.id) as count FROM mothers m LEFT JOIN clinical_visits cv ON m.id = cv.mother_id WHERE m.is_active = 1 AND (cv.next_visit_date < CURDATE() OR cv.next_visit_date IS NULL)");
$stats['overdue'] = $result->fetch_assoc()['count'];

// SMS sent
$result = $conn->query("SELECT COUNT(*) as count FROM sms_notifications WHERE status = 'sent'");
$stats['sms_sent'] = $result->fetch_assoc()['count'];

// SMS pending
$result = $conn->query("SELECT COUNT(*) as count FROM sms_notifications WHERE status = 'pending'");
$stats['sms_pending'] = $result->fetch_assoc()['count'];

// Get visit types distribution
$visit_dist = $conn->query("SELECT visit_type, COUNT(*) as count FROM clinical_visits GROUP BY visit_type");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Clinical Care System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 30px; margin-top: 80px; }
        h1 { margin-bottom: 30px; color: white; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); }
        .stat-card h3 { color: #00a8a8; margin-bottom: 5px; }
        .stat-card .number { font-size: 32px; font-weight: bold; color: #333; }
        .section { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); margin-bottom: 20px; }
        .section h2 { margin-bottom: 15px; color: #333; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; font-weight: 600; }
        tr:hover { background: #f9f9f9; }
        .download-btn { background: #00a8a8; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
        .download-btn:hover { background: #008080; }
        
        .navbar {
            background: linear-gradient(135deg, #00a8a8 0%, #008080 100%);
            color: white;
            padding: 15px 30px;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 100;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        #main-content {
            margin-left: 200px;
            padding: 0;
            transition: margin-left 0.3s ease;
        }
        
        #main-content.expanded {
            margin-left: 0;
        }
        
        @media (max-width: 768px) {
            #main-content {
                margin-left: 0;
            }
            
            .container {
                margin-top: 0;
            }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-chart-bar"></i> Reports & Statistics</h1>
            
            <div style="margin-bottom: 20px;">
                <button class="download-btn" onclick="printReport()"><i class="fas fa-print"></i> Print Report</button>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Mothers</h3>
                    <div class="number"><?php echo $stats['total_mothers']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Visits</h3>
                <div class="number"><?php echo $stats['total_visits']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Visits This Month</h3>
                <div class="number"><?php echo $stats['visits_this_month']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Overdue Visits</h3>
                <div class="number" style="color: #d9534f;"><?php echo $stats['overdue']; ?></div>
            </div>
            <div class="stat-card">
                <h3>SMS Sent</h3>
                <div class="number"><?php echo $stats['sms_sent']; ?></div>
            </div>
            <div class="stat-card">
                <h3>SMS Pending</h3>
                <div class="number"><?php echo $stats['sms_pending']; ?></div>
            </div>
        </div>
        
        <!-- Visit Types Distribution -->
        <div class="section">
            <h2>Visit Types Distribution</h2>
            <table>
                <thead>
                    <tr>
                        <th>Visit Type</th>
                        <th>Number of Visits</th>
                        <th>Percentage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $total = $stats['total_visits'];
                    while ($row = $visit_dist->fetch_assoc()) {
                        $percentage = $total > 0 ? round(($row['count'] / $total) * 100, 2) : 0;
                        echo '<tr>';
                        echo '<td>' . ucfirst(str_replace('_', ' ', $row['visit_type'])) . '</td>';
                        echo '<td>' . $row['count'] . '</td>';
                        echo '<td><div style="width: 200px; background: #ddd; border-radius: 4px; overflow: hidden;"><div style="width: ' . $percentage . '%; background: #00a8a8; height: 20px; display: flex; align-items: center; justify-content: center; color: white; font-size: 12px;">' . $percentage . '%</div></div></td>';
                        echo '</tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
        
        <!-- Monthly Activity -->
        <div class="section">
            <h2>Activity Last 6 Months</h2>
            <table>
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Visits</th>
                        <th>SMS Sent</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    for ($i = 5; $i >= 0; $i--) {
                        $date = date('Y-m-01', strtotime('-' . $i . ' months'));
                        $month_name = date('F Y', strtotime($date));
                        
                        $result = $conn->query("SELECT COUNT(*) as count FROM clinical_visits WHERE MONTH(visit_date) = MONTH('$date') AND YEAR(visit_date) = YEAR('$date')");
                        $visits = $result->fetch_assoc()['count'];
                        
                        $result = $conn->query("SELECT COUNT(*) as count FROM sms_notifications WHERE status = 'sent' AND MONTH(sent_date) = MONTH('$date') AND YEAR(sent_date) = YEAR('$date')");
                        $sms = $result->fetch_assoc()['count'];
                        
                        echo '<tr>';
                        echo '<td>' . $month_name . '</td>';
                        echo '<td>' . $visits . '</td>';
                        echo '<td>' . $sms . '</td>';
                        echo '</tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        function printReport() {
            window.print();
        }
    </script>
</body>
</html>
