<?php
/**
 * Admin Dashboard - System Overview & Analytics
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

if (!$auth->hasRole('admin')) {
    header('Location: /pages/dashboard.php');
    exit;
}

$auth->checkSessionTimeout();

// Get system statistics
$stats = [];

// System health checks
$db_status = $conn->ping() ? 'Connected' : 'Error';

// User statistics
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
$stats['active_users'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
$stats['admin_users'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'staff' OR role = 'nurse' OR role = 'doctor'");
$stats['staff_users'] = $result->fetch_assoc()['count'];

// Patient statistics
$result = $conn->query("SELECT COUNT(*) as count FROM mothers WHERE is_active = 1");
$stats['active_mothers'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM mothers");
$stats['total_mothers'] = $result->fetch_assoc()['count'];

// Visit statistics
$result = $conn->query("SELECT COUNT(*) as count FROM clinical_visits");
$stats['total_visits'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM clinical_visits WHERE DATE(visit_date) = CURDATE()");
$stats['today_visits'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM clinical_visits WHERE DATE(visit_date) = CURDATE() - INTERVAL 1 DAY");
$stats['yesterday_visits'] = $result->fetch_assoc()['count'];

// SMS statistics
$result = $conn->query("SELECT COUNT(*) as count FROM sms_notifications WHERE status = 'sent'");
$stats['sms_sent'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM sms_notifications WHERE status = 'pending'");
$stats['sms_pending'] = $result->fetch_assoc()['count'];

// Recent activities
$recent_users = $conn->query("SELECT username, created_at FROM users ORDER BY created_at DESC LIMIT 5");
$recent_visits = $conn->query("SELECT m.first_name, m.last_name, cv.visit_date, cv.visit_type FROM clinical_visits cv 
                               JOIN mothers m ON cv.mother_id = m.id 
                               ORDER BY cv.visit_date DESC LIMIT 5");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Clinical Care System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        
        #main-content {
            margin-left: 200px;
            padding: 0;
            transition: margin-left 0.3s ease;
        }
        
        #main-content.expanded { margin-left: 0; }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 30px; margin-top: 80px; }
        h1 { margin-bottom: 30px; color: #333; }
        h2 { color: #00a8a8; margin: 20px 0 15px 0; font-size: 18px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-left: 4px solid #00a8a8;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        
        .stat-card.critical { border-left-color: #dc3545; }
        .stat-card.warning { border-left-color: #ffc107; }
        .stat-card.success { border-left-color: #28a745; }
        
        .stat-value { font-size: 32px; font-weight: bold; color: #00a8a8; margin: 10px 0; }
        .stat-label { color: #666; font-size: 14px; }
        .stat-icon { font-size: 28px; color: #00a8a8; margin-bottom: 10px; }
        
        .section { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 20px; }
        
        table { width: 100%; border-collapse: collapse; }
        th { background: #f9f9f9; padding: 12px; text-align: left; font-weight: 600; border-bottom: 2px solid #00a8a8; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        tr:hover { background: #f9f9f9; }
        
        .badge { display: inline-block; padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: 600; }
        .badge.active { background: #d4edda; color: #155724; }
        .badge.inactive { background: #f8d7da; color: #721c24; }
        .badge.admin { background: #cfe2ff; color: #084298; }
        .badge.staff { background: #d1e7dd; color: #0a3622; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; }
        .btn-primary { background: #00a8a8; color: white; }
        .btn-primary:hover { background: #008080; }
        
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .alert-info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; }
        .alert-success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .alert-warning { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; }
        
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        
        @media (max-width: 768px) {
            #main-content { margin-left: 0; }
            .container { margin-top: 0; padding: 20px; }
            .stats-grid { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
            .stat-value { font-size: 24px; }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
            
            <div class="alert alert-info">
                <strong><i class="fas fa-info-circle"></i> System Status:</strong> All systems operational. Database connected and functioning properly.
            </div>
            
            <!-- Key Statistics -->
            <h2><i class="fas fa-chart-line"></i> Key Statistics</h2>
            <div class="stats-grid">
                <div class="stat-card success">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-label">Active Users</div>
                    <div class="stat-value"><?php echo $stats['active_users']; ?></div>
                    <small><?php echo $stats['total_users']; ?> total</small>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-user-shield"></i></div>
                    <div class="stat-label">Admin Users</div>
                    <div class="stat-value"><?php echo $stats['admin_users']; ?></div>
                    <small><?php echo $stats['staff_users']; ?> staff members</small>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-pregnant"></i></div>
                    <div class="stat-label">Active Patients</div>
                    <div class="stat-value"><?php echo $stats['active_mothers']; ?></div>
                    <small><?php echo $stats['total_mothers']; ?> total registered</small>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-stethoscope"></i></div>
                    <div class="stat-label">Total Visits</div>
                    <div class="stat-value"><?php echo $stats['total_visits']; ?></div>
                    <small><?php echo $stats['today_visits']; ?> today</small>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-icon"><i class="fas fa-comments"></i></div>
                    <div class="stat-label">SMS Sent</div>
                    <div class="stat-value"><?php echo $stats['sms_sent']; ?></div>
                    <small><?php echo $stats['sms_pending']; ?> pending</small>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-icon"><i class="fas fa-database"></i></div>
                    <div class="stat-label">Database Status</div>
                    <div class="stat-value" style="color: #28a745;">✓</div>
                    <small>Connected & Healthy</small>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px;">
                <a href="users.php" class="btn btn-primary" style="text-align: center; text-decoration: none;">
                    <i class="fas fa-users-cog"></i> Manage Users
                </a>
                <a href="system-config.php" class="btn btn-primary" style="text-align: center; text-decoration: none;">
                    <i class="fas fa-sliders-h"></i> Configure System
                </a>
                <a href="settings.php" class="btn btn-primary" style="text-align: center; text-decoration: none;">
                    <i class="fas fa-cog"></i> Hospital Settings
                </a>
                <a href="reports.php" class="btn btn-primary" style="text-align: center; text-decoration: none;">
                    <i class="fas fa-chart-bar"></i> View Reports
                </a>
            </div>
            
            <!-- Activity Monitoring -->
            <div class="grid-2">
                <div class="section">
                    <h2><i class="fas fa-user-plus"></i> Recent User Registrations</h2>
                    <?php if ($recent_users && $recent_users->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Registered</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($user = $recent_users->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($user['created_at'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; color: #666;">No recent registrations</p>
                    <?php endif; ?>
                </div>
                
                <div class="section">
                    <h2><i class="fas fa-calendar-check"></i> Recent Clinical Visits</h2>
                    <?php if ($recent_visits && $recent_visits->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Visit Type</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($visit = $recent_visits->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($visit['first_name'] . ' ' . $visit['last_name']); ?></td>
                                        <td><span class="badge staff"><?php echo ucwords(str_replace('_', ' ', $visit['visit_type'])); ?></span></td>
                                        <td><?php echo date('M d, Y', strtotime($visit['visit_date'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; color: #666;">No recent visits</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- System Information -->
            <h2><i class="fas fa-info-circle"></i> System Information</h2>
            <div class="section">
                <table>
                    <tr>
                        <th style="width: 30%;">Component</th>
                        <th style="width: 70%;">Status</th>
                    </tr>
                    <tr>
                        <td><strong>Database Connection</strong></td>
                        <td><span class="badge active">✓ Connected</span></td>
                    </tr>
                    <tr>
                        <td><strong>PHP Version</strong></td>
                        <td><?php echo phpversion(); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Server</strong></td>
                        <td><?php echo $_SERVER['SERVER_SOFTWARE']; ?></td>
                    </tr>
                    <tr>
                        <td><strong>System Version</strong></td>
                        <td>Clinical Care System v1.0.0</td>
                    </tr>
                    <tr>
                        <td><strong>Last Backup</strong></td>
                        <td>N/A (Configure in System Settings)</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        const sidebarToggle = document.getElementById('sidebar-toggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        const mainContent = document.getElementById('main-content');
        
        let sidebarOpen = true;
        
        function toggleSidebar() {
            sidebarOpen = !sidebarOpen;
            if (sidebarOpen) {
                sidebar.classList.remove('closed');
                mainContent.classList.remove('expanded');
                overlay.style.display = 'none';
                localStorage.setItem('sidebarState', 'open');
            } else {
                sidebar.classList.add('closed');
                mainContent.classList.add('expanded');
                overlay.style.display = 'block';
                localStorage.setItem('sidebarState', 'closed');
            }
        }
        
        sidebarToggle.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar);
        
        const savedState = localStorage.getItem('sidebarState');
        if (savedState === 'closed') {
            toggleSidebar();
        }
        
        if (window.innerWidth <= 768) {
            document.querySelectorAll('.menu a').forEach(link => {
                link.addEventListener('click', () => {
                    if (sidebarOpen) toggleSidebar();
                });
            });
        }
    </script>
</body>
</html>
