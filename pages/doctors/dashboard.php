<?php
/**
 * Doctor Dashboard
 * Main dashboard for doctors
 */

session_start();

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once '../../config/database.php';
require_once '../../includes/Auth.php';

// Check if user is logged in and is a doctor
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

if ($_SESSION['user_role'] !== 'doctor') {
    header('Location: ../../pages/dashboard.php');
    exit;
}

$doctor_id = $_SESSION['user_id'];
$doctor_name = $_SESSION['full_name'] ?? 'Doctor';

// Get doctor information from session
$doctor_info = [
    'full_name' => $doctor_name,
    'email' => $_SESSION['email'] ?? '',
    'phone' => $_SESSION['phone'] ?? ''
];

// Initialize stats
$stats = [
    'active_patients' => 0,
    'total_visits' => 0,
    'today_visits' => 0
];

// Get number of assigned patients
try {
    $query = "SELECT COUNT(*) as patient_count FROM mothers LIMIT 100";
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['active_patients'] = $result->fetch_assoc()['patient_count'] ?? 0;
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Error fetching patient count: " . $e->getMessage());
}

// Get number of recorded visits
try {
    $query = "SELECT COUNT(*) as visit_count FROM visits LIMIT 100";
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_visits'] = $result->fetch_assoc()['visit_count'] ?? 0;
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Error fetching visit count: " . $e->getMessage());
}

// Get today's visits
try {
    $query = "SELECT COUNT(*) as visit_count FROM visits WHERE DATE(visit_date) = CURDATE()";
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['today_visits'] = $result->fetch_assoc()['visit_count'] ?? 0;
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Error fetching today's visits: " . $e->getMessage());
}

// Get recent visits
$recent_visits = [];
try {
    $query = "SELECT v.id, v.visit_date, v.diagnosis, m.first_name, m.last_name 
             FROM visits v 
             JOIN mothers m ON v.mother_id = m.id 
             ORDER BY v.visit_date DESC LIMIT 5";
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $recent_visits[] = $row;
        }
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Error fetching recent visits: " . $e->getMessage());
}

// Get active mothers
$active_mothers = [];
try {
    $query = "SELECT id, first_name, last_name, phone, email FROM mothers LIMIT 10";
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $active_mothers[] = $row;
        }
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Error fetching active mothers: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - Clinical Care System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f5f5f5;
        }
        
        #main-content {
            margin-left: 200px;
            padding: 0;
            transition: margin-left 0.3s ease;
        }
        
        #main-content.expanded { margin-left: 0; }
        
        .container { 
            max-width: 1400px; 
            margin: 0 auto; 
            padding: 30px; 
            margin-top: 80px; 
        }
        
        h1 { 
            margin-bottom: 30px; 
            color: #333; 
        }
        
        h2 { 
            color: #00a8a8; 
            margin: 20px 0 15px 0; 
            font-size: 18px; 
        }
        
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px; 
            margin-bottom: 30px; 
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-left: 4px solid #00a8a8;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .stat-card:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 4px 12px rgba(0,0,0,0.15); 
        }
        
        .stat-card.success { border-left-color: #28a745; }
        .stat-card.warning { border-left-color: #ffc107; }
        
        .stat-value { 
            font-size: 32px; 
            font-weight: bold; 
            color: #00a8a8; 
            margin: 10px 0; 
        }
        .stat-card.success .stat-value { color: #28a745; }
        .stat-card.warning .stat-value { color: #ffc107; }
        
        .stat-label { 
            color: #666; 
            font-size: 14px; 
        }
        
        .stat-icon { 
            font-size: 28px; 
            color: #00a8a8; 
            margin-bottom: 10px; 
        }
        .stat-card.success .stat-icon { color: #28a745; }
        .stat-card.warning .stat-icon { color: #ffc107; }
        
        .section { 
            background: white; 
            padding: 20px; 
            border-radius: 8px; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.1); 
            margin-bottom: 20px; 
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
        }
        
        th { 
            background: #f9f9f9; 
            padding: 12px; 
            text-align: left; 
            font-weight: 600; 
            border-bottom: 2px solid #00a8a8; 
        }
        
        td { 
            padding: 12px; 
            border-bottom: 1px solid #eee; 
        }
        
        tr:hover { 
            background: #f9f9f9; 
        }
        
        .btn { 
            padding: 10px 20px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-weight: 600; 
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary { 
            background: #00a8a8; 
            color: white; 
        }
        
        .btn-primary:hover { 
            background: #008080; 
        }
        
        .btn-secondary {
            background: #2196F3;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #1976D2;
        }
        
        .btn-small { 
            padding: 6px 12px; 
            font-size: 12px; 
        }
        
        .alert { 
            padding: 15px 20px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
        }
        
        .alert-info { 
            background: #d1ecf1; 
            border: 1px solid #bee5eb; 
            color: #0c5460; 
        }
        
        .grid-2 { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); 
            gap: 20px; 
        }
        
        .user-info-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .user-info-section p {
            margin: 8px 0;
            font-size: 14px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        @media (max-width: 768px) {
            #main-content { margin-left: 0; }
            .container { margin-top: 0; padding: 20px; }
            .stats-grid { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
            .stat-value { font-size: 24px; }
            .grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-stethoscope"></i> Doctor Dashboard</h1>
            
            <div class="alert alert-info">
                <strong><i class="fas fa-info-circle"></i> Status:</strong> Welcome back, Dr. <?php echo htmlspecialchars($doctor_info['full_name']); ?>. All systems operational.
            </div>
            
            <!-- User Information -->
            <div class="user-info-section">
                <p><strong><i class="fas fa-user"></i> Name:</strong> <?php echo htmlspecialchars($doctor_info['full_name']); ?></p>
                <p><strong><i class="fas fa-envelope"></i> Email:</strong> <?php echo htmlspecialchars($doctor_info['email']); ?></p>
                <p><strong><i class="fas fa-phone"></i> Phone:</strong> <?php echo htmlspecialchars($doctor_info['phone'] ?? 'Not provided'); ?></p>
            </div>
            
            <!-- Key Statistics -->
            <h2><i class="fas fa-chart-line"></i> Performance Metrics</h2>
            <div class="stats-grid">
                <div class="stat-card success">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-label">Active Patients</div>
                    <div class="stat-value"><?php echo $stats['active_patients']; ?></div>
                    <small>Under your care</small>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                    <div class="stat-label">Total Visits</div>
                    <div class="stat-value"><?php echo $stats['total_visits']; ?></div>
                    <small><?php echo $stats['today_visits']; ?> today</small>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-icon"><i class="fas fa-heartbeat"></i></div>
                    <div class="stat-label">Health Status</div>
                    <div class="stat-value">✓</div>
                    <small>Up to date</small>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px;">
                <a href="patients.php" class="btn btn-primary" style="text-align: center;">
                    <i class="fas fa-list"></i> View Patients
                </a>
                <a href="../../pages/visit-record.php" class="btn btn-primary" style="text-align: center;">
                    <i class="fas fa-stethoscope"></i> Record Visit
                </a>
                <a href="profile.php" class="btn btn-primary" style="text-align: center;">
                    <i class="fas fa-user-circle"></i> My Profile
                </a>
                <a href="../../pages/reports.php" class="btn btn-primary" style="text-align: center;">
                    <i class="fas fa-chart-bar"></i> View Reports
                </a>
            </div>
            
            <!-- Activity Monitoring -->
            <div class="grid-2">
                <div class="section">
                    <h2><i class="fas fa-history"></i> Recent Visits</h2>
                    <?php if (!empty($recent_visits)): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($recent_visits, 0, 5) as $visit): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($visit['first_name'] . ' ' . $visit['last_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($visit['visit_date'])); ?></td>
                                        <td>
                                            <a href="visit-detail.php?id=<?php echo $visit['id']; ?>" class="btn btn-small btn-secondary">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No visits recorded yet</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="section">
                    <h2><i class="fas fa-user-injured"></i> Active Patients</h2>
                    <?php if (!empty($active_mothers)): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Patient Name</th>
                                    <th>Contact</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($active_mothers, 0, 5) as $mother): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($mother['first_name'] . ' ' . $mother['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($mother['phone'] ?? 'N/A'); ?></td>
                                        <td>
                                            <a href="patient-detail.php?id=<?php echo $mother['id']; ?>" class="btn btn-small btn-secondary">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No active patients</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - Clinical Care System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f5f5f5;
            color: #333;
        }
        
        .layout { display: flex; min-height: 100vh; }
        
        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, #00a8a8 0%, #008080 100%);
            color: white;
            padding: 20px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 8px rgba(0,0,0,0.1);
        }
        
        .sidebar h2 { 
            font-size: 16px; 
            margin-bottom: 30px; 
            border-bottom: 2px solid rgba(255,255,255,0.2); 
            padding-bottom: 15px; 
        }
        
        .sidebar ul { list-style: none; }
        
        .sidebar ul li { margin-bottom: 10px; }
        
        .sidebar ul li a {
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 12px 15px;
            border-radius: 5px;
            transition: all 0.3s;
            font-size: 14px;
        }
        
        .sidebar ul li a:hover,
        .sidebar ul li a.active {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        
        .sidebar ul li a i { margin-right: 12px; width: 18px; }
        
        .sidebar-footer { margin-top: 30px; border-top: 2px solid rgba(255,255,255,0.2); padding-top: 15px; }
        
        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 0;
            background: #f5f5f5;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
            margin-top: 0;
        }
        
        .header {
            background: white;
            padding: 20px 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 { font-size: 28px; color: #333; margin-bottom: 5px; }
        
        .header p { color: #666; font-size: 14px; }
        
        .header-actions { display: flex; gap: 10px; }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            font-size: 14px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #00a8a8 0%, #008080 100%);
            color: white;
        }
        
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,168,168,0.3); }
        
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        
        .btn-warning { background: #FF9800; color: white; }
        .btn-warning:hover { background: #e68900; }
        
        .btn-small { padding: 6px 12px; font-size: 12px; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-left: 4px solid #00a8a8;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        
        .stat-card.success { border-left-color: #4CAF50; }
        .stat-card.warning { border-left-color: #FF9800; }
        
        .stat-icon { font-size: 28px; color: #00a8a8; margin-bottom: 10px; }
        .stat-card.success .stat-icon { color: #4CAF50; }
        .stat-card.warning .stat-icon { color: #FF9800; }
        
        .stat-value { font-size: 32px; font-weight: bold; color: #00a8a8; margin: 10px 0; }
        .stat-card.success .stat-value { color: #4CAF50; }
        .stat-card.warning .stat-value { color: #FF9800; }
        
        .stat-label { color: #666; font-size: 14px; font-weight: 600; }
        .stat-info { color: #999; font-size: 12px; margin-top: 8px; }
        
        .section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .section h2 { color: #00a8a8; margin: 0 0 15px 0; font-size: 18px; font-weight: 600; }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        
        table th {
            background: #f9f9f9;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #00a8a8;
            color: #333;
        }
        
        table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        
        table tbody tr:hover { background: #f9f9f9; }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }
        
        .alert-info { background: #d1ecf1; border-left-color: #0c5460; color: #0c5460; }
        .alert-success { background: #d4edda; border-left-color: #155724; color: #155724; }
        .alert-warning { background: #fff3cd; border-left-color: #856404; color: #856404; }
        
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px; }
        
        .empty-state { text-align: center; padding: 40px; color: #999; }
        .empty-state i { font-size: 48px; margin-bottom: 20px; opacity: 0.5; }
        
        .user-info-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border: 1px solid #eee;
        }
        
        .user-info-card p {
            margin: 10px 0;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }
        
        .user-info-card strong { color: #333; }
        .user-info-card p:last-child { font-size: 12px; color: #999; margin-top: 15px; }
        
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: relative; }
            .main-content { margin-left: 0; padding: 15px; }
            .container { margin-top: 0; padding: 15px; }
            .stats-grid { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
            .header { flex-direction: column; align-items: flex-start; margin-bottom: 20px; }
            .grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="layout">
        <!-- Sidebar Navigation -->
        <div class="sidebar">
            <h2><i class="fas fa-hospital-user"></i> Clinical Care</h2>
            <ul>
                <li><a href="dashboard.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                <li><a href="patients.php"><i class="fas fa-users"></i> Patients</a></li>
                <li><a href="../../pages/visit-record.php"><i class="fas fa-stethoscope"></i> Record Visit</a></li>
                <li><a href="profile.php"><i class="fas fa-user-circle"></i> My Profile</a></li>
                <li><a href="../../pages/reports.php"><i class="fas fa-file-chart-line"></i> Reports</a></li>
            </ul>
            
            <div class="sidebar-footer">
                <a href="../../api/auth/logout.php" style="color: rgba(255,255,255,0.9); text-decoration: none; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div>
                    <h1><i class="fas fa-stethoscope"></i> Doctor Dashboard</h1>
                    <p>Welcome back, Dr. <?php echo htmlspecialchars($doctor_info['full_name']); ?></p>
                </div>
                <div class="header-actions">
                    <a href="../../pages/visit-record.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Visit
                    </a>
                </div>
            </div>
            
            <div class="container">
            
            <!-- Alert -->
            <div class="alert alert-info">
                <strong><i class="fas fa-info-circle"></i> Status:</strong> All systems operational. You have access to your patient records and can record visits.
            </div>

            <!-- User Information Card -->
            <div class="user-info-card">
                <p><i class="fas fa-user"></i> <strong>Name:</strong> <?php echo htmlspecialchars($doctor_info['full_name']); ?></p>
                <p><i class="fas fa-envelope"></i> <strong>Email:</strong> <?php echo htmlspecialchars($doctor_info['email']); ?></p>
                <p><i class="fas fa-phone"></i> <strong>Phone:</strong> <?php echo htmlspecialchars($doctor_info['phone'] ?? 'Not provided'); ?></p>
                <p><em>User ID: <?php echo $doctor_id; ?> | Role: <?php echo htmlspecialchars($_SESSION['user_role']); ?></em></p>
            </div>

            <!-- Dashboard Statistics -->
            <h2 style="color: #00a8a8; margin: 30px 0 15px 0;"><i class="fas fa-chart-bar"></i> Performance Metrics</h2>
            <div class="stats-grid">
                <div class="stat-card success">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-label">Active Patients</div>
                    <div class="stat-value"><?php echo $patient_count; ?></div>
                    <div class="stat-info">Under your care</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                    <div class="stat-label">Total Visits</div>
                    <div class="stat-value"><?php echo $visit_count; ?></div>
                    <div class="stat-info">All recorded visits</div>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-icon"><i class="fas fa-heartbeat"></i></div>
                    <div class="stat-label">Health Status</div>
                    <div class="stat-value">✓</div>
                    <div class="stat-info">Up to date</div>
                </div>
            </div>

            <!-- Recent Activities -->
            <div class="grid-2">
                <!-- Recent Visits -->
                <div class="section">
                    <h2><i class="fas fa-history"></i> Recent Visits</h2>
                    <?php if (!empty($recent_visits)): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($recent_visits, 0, 5) as $visit): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($visit['first_name'] . ' ' . $visit['last_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($visit['visit_date'])); ?></td>
                                        <td>
                                            <a href="visit-detail.php?id=<?php echo $visit['id']; ?>" class="btn btn-small btn-secondary">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No visits recorded yet</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Active Patients -->
                <div class="section">
                    <h2><i class="fas fa-user-injured"></i> Active Patients</h2>
                    <?php if (!empty($active_mothers)): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Patient Name</th>
                                    <th>Contact</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($active_mothers, 0, 5) as $mother): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($mother['first_name'] . ' ' . $mother['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($mother['phone'] ?? 'N/A'); ?></td>
                                        <td>
                                            <a href="patient-detail.php?id=<?php echo $mother['id']; ?>" class="btn btn-small btn-secondary">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No active patients</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <h2 style="color: #00a8a8; margin: 30px 0 15px 0;"><i class="fas fa-bolt"></i> Quick Actions</h2>
            <div class="action-grid">
                <a href="patients.php" class="btn btn-primary" style="justify-content: center; height: 45px;">
                    <i class="fas fa-list"></i> View All Patients
                </a>
                <a href="../../pages/visit-record.php" class="btn btn-primary" style="justify-content: center; height: 45px;">
                    <i class="fas fa-stethoscope"></i> Record Visit
                </a>
                <a href="profile.php" class="btn btn-warning" style="justify-content: center; height: 45px;">
                    <i class="fas fa-edit"></i> Edit Profile
                </a>
                <a href="../../pages/reports.php" class="btn btn-secondary" style="justify-content: center; height: 45px;">
                    <i class="fas fa-chart-bar"></i> View Reports
                </a>
            </div>
            </div>
        </div>
    </div>
</body>
</html>
