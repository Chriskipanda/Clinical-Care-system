<?php
/**
 * Main Dashboard
 */

require_once '../config/database.php';
require_once '../config/constants.php';
require_once '../includes/Auth.php';
require_once '../includes/Mother.php';
require_once '../includes/ClinicalVisit.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$auth = new Auth($conn);
if (!$auth->isLoggedIn()) {
    header('Location: /');
    exit;
}

$auth->checkSessionTimeout();

// Get statistics
$mother_query = "SELECT COUNT(*) as total_mothers FROM mothers WHERE is_active = 1";
$mother_result = $conn->query($mother_query);
$total_mothers = $mother_result->fetch_assoc()['total_mothers'];

$visit_query = "SELECT COUNT(*) as total_visits FROM clinical_visits WHERE DATE(visit_date) = CURDATE()";
$visit_result = $conn->query($visit_query);
$today_visits = $visit_result->fetch_assoc()['total_visits'];

$overdue_query = "SELECT COUNT(DISTINCT m.id) as overdue FROM mothers m 
                 LEFT JOIN clinical_visits cv ON m.id = cv.mother_id
                 WHERE m.is_active = 1 AND (cv.next_visit_date < CURDATE() OR cv.next_visit_date IS NULL)";
$overdue_result = $conn->query($overdue_query);
$overdue = $overdue_result->fetch_assoc()['overdue'];

// Get upcoming visits
$visit = new ClinicalVisit($conn);
$upcoming = $visit->getUpcomingVisits(7);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Clinical Care System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div class="main-content" id="main-content">
        <h1>Dashboard</h1>
        
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-info">
                    <p>Total Mothers</p>
                    <h3><?php echo $total_mothers; ?></h3>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <p>Today's Visits</p>
                    <h3><?php echo $today_visits; ?></h3>
                </div>
            </div>
            
            <div class="stat-card alert">
                <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-info">
                    <p>Overdue Visits</p>
                    <h3><?php echo $overdue; ?></h3>
                </div>
            </div>
        </div>
        
        <div class="content-section">
            <h2>Upcoming Visits (Next 7 Days)</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Mother Name</th>
                        <th>Phone</th>
                        <th>Scheduled Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($upcoming && $upcoming->num_rows > 0) {
                        while ($visit_row = $upcoming->fetch_assoc()) {
                            echo '<tr>';
                            echo '<td>' . htmlspecialchars($visit_row['first_name'] . ' ' . $visit_row['last_name']) . '</td>';
                            echo '<td>' . htmlspecialchars($visit_row['phone']) . '</td>';
                            echo '<td>' . date('M d, Y', strtotime($visit_row['due_date'])) . '</td>';
                            echo '<td><a href="/pages/mothers.php" class="btn-small">View Details</a></td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="4">No upcoming visits in the next 7 days</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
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
                    overlay.classList.remove('active');
                    localStorage.setItem('sidebarState', 'open');
                } else {
                    sidebar.classList.add('closed');
                    mainContent.classList.add('expanded');
                    overlay.classList.add('active');
                    localStorage.setItem('sidebarState', 'closed');
                }
            }
            
            // Restore sidebar state
            const savedState = localStorage.getItem('sidebarState');
            if (savedState === 'closed') {
                toggleSidebar();
            }
            
            sidebarToggle.addEventListener('click', toggleSidebar);
            overlay.addEventListener('click', toggleSidebar);
            
            // Close sidebar on mobile when link is clicked
            if (window.innerWidth < 768) {
                document.querySelectorAll('.menu a').forEach(link => {
                    link.addEventListener('click', function() {
                        if (sidebarOpen) toggleSidebar();
                    });
                });
            }
        });
    </script>
</body>
</html>

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f5f5f5;
    }
    
    .navbar {
        background: linear-gradient(135deg, #00a8a8 0%, #008080 100%);
        color: white;
        padding: 15px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        position: fixed;
        width: 100%;
        top: 0;
        z-index: 100;
        height: 60px;
    }
    
    .navbar-left {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .sidebar-toggle {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.3);
        padding: 8px 12px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 18px;
        transition: all 0.3s ease;
        display: none;
    }
    
    .sidebar-toggle:hover {
        background: rgba(255, 255, 255, 0.3);
    }
    
    .navbar-left h2 {
        font-size: 20px;
        white-space: nowrap;
        margin: 0;
    }
    
    .navbar-right {
        display: flex;
        align-items: center;
        gap: 20px;
    }
    
    .welcome-text {
        color: rgba(255, 255, 255, 0.9);
        font-size: 14px;
    }
    
    .btn-logout {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        padding: 8px 16px;
        border: 1px solid white;
        border-radius: 5px;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.3s;
        font-size: 14px;
    }
    
    .btn-logout:hover {
        background: rgba(255, 255, 255, 0.3);
    }
    
    .sidebar {
        position: fixed;
        left: 0;
        top: 60px;
        width: 200px;
        height: calc(100vh - 60px);
        background: white;
        box-shadow: 2px 0 4px rgba(0, 0, 0, 0.1);
        padding: 20px 0;
        overflow-y: auto;
        z-index: 99;
        transition: transform 0.3s ease;
    }
    
    .sidebar.closed {
        transform: translateX(-100%);
    }
    
    .overlay {
        display: none;
        position: fixed;
        top: 60px;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 98;
        transition: opacity 0.3s ease;
        opacity: 0;
    }
    
    .overlay.active {
        display: block;
        opacity: 1;
    }
    
    .menu {
        list-style: none;
    }
    
    .menu li {
        margin: 0;
    }
    
    .menu li a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 20px;
        color: #333;
        text-decoration: none;
        transition: all 0.3s ease;
        border-left: 3px solid transparent;
    }
    
    .menu li a:hover,
    .menu li a.active {
        background: #f0f0f0;
        border-left-color: #00a8a8;
        color: #00a8a8;
        padding-left: 25px;
    }
    
    .main-content {
        margin-left: 200px;
        padding: 90px 30px 30px 30px;
        transition: margin-left 0.3s ease;
    }
    
    .main-content.expanded {
        margin-left: 0;
    }
    
    .main-content h1 {
        margin-bottom: 30px;
        color: #333;
    }
    
    .stats-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        display: flex;
        align-items: center;
        gap: 20px;
    }
    
    .stat-card.alert {
        background: #fff3cd;
    }
    
    .stat-icon {
        font-size: 40px;
    }
    
    .stat-info p {
        color: #666;
        margin-bottom: 5px;
    }
    
    .stat-info h3 {
        color: #333;
        font-size: 28px;
    }
    
    .content-section {
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }
    
    .content-section h2 {
        margin-bottom: 20px;
        color: #333;
    }
    
    .table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .table thead {
        background: #f9f9f9;
    }
    
    .table th,
    .table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }
    
    .table th {
        font-weight: 600;
        color: #333;
    }
    
    .table tr:hover {
        background: #f9f9f9;
    }
    
    .btn-small {
        background: #00a8a8;
        color: white;
        padding: 6px 12px;
        border-radius: 4px;
        text-decoration: none;
        font-size: 12px;
        cursor: pointer;
    }
    
    .btn-small:hover {
        background: #008080;
    }
    
    /* Mobile Responsive */
    @media (max-width: 768px) {
        .navbar-left h2 {
            font-size: 16px;
        }
        
        .sidebar-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .navbar-right {
            gap: 10px;
        }
        
        .welcome-text {
            display: none;
        }
        
        .btn-logout {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .sidebar {
            width: 250px;
        }
        
        .main-content {
            margin-left: 0;
            padding: 80px 15px 15px 15px;
        }
        
        .main-content.expanded {
            margin-left: 0;
        }
        
        .stats-container {
            grid-template-columns: 1fr;
        }
        
        .menu li a {
            padding: 10px 15px;
            font-size: 14px;
        }
    }
    
    @media (max-width: 480px) {
        .navbar {
            padding: 10px 15px;
        }
        
        .navbar-left {
            gap: 10px;
        }
        
        .navbar-left h2 {
            font-size: 14px;
        }
        
        .navbar-right {
            gap: 5px;
        }
        
        .btn-logout {
            padding: 5px 10px;
            font-size: 11px;
        }
        
        .main-content {
            padding: 70px 10px 10px 10px;
        }
        
        .main-content h1 {
            font-size: 20px;
            margin-bottom: 15px;
        }
    }
</style>
