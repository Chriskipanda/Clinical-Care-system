<?php
/**
 * Sidebar Navigation Template
 * Include this in all pages for consistent sidebar functionality
 */

// Get unread notifications count
require_once __DIR__ . '/../config/database.php';
$unread_notifs = 0;
if (isset($conn) && isset($_SESSION['role'])) {
    // Ensure notifications table exists
    $table_query = "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        message LONGTEXT NOT NULL,
        notification_type VARCHAR(50),
        icon VARCHAR(100),
        priority VARCHAR(20),
        target_users VARCHAR(100),
        created_by INT,
        is_read BOOLEAN DEFAULT 0,
        read_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NULL,
        INDEX idx_created_at (created_at),
        INDEX idx_is_read (is_read)
    )";
    @$conn->query($table_query);
    
    $result = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE (target_users = 'all' OR target_users = '" . $_SESSION['role'] . "') AND is_read = 0 AND (expires_at IS NULL OR expires_at > NOW())");
    if ($result) {
        $unread_notifs = $result->fetch_assoc()['count'];
    }
}

// Get system config for logo
$system_config = array();
$config_file = __DIR__ . '/../config/system_config.json';
if (file_exists($config_file)) {
    $config_data = json_decode(file_get_contents($config_file), true);
    if (is_array($config_data)) {
        $system_config = $config_data;
    }
}
?>
<nav class="navbar">
    <div class="navbar-left">
        <button id="sidebar-toggle" class="sidebar-toggle" title="Toggle Sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <?php if (!empty($system_config['logo_uploaded'])): ?>
            <img src="../uploads/<?php echo htmlspecialchars($system_config['logo_uploaded']); ?>" alt="Hospital Logo" class="navbar-logo">
        <?php endif; ?>
        <h2><i class="fas fa-hospital-user"></i> Clinical Care System</h2>
    </div>
    <div class="navbar-right">
        <a href="notifications.php" class="notification-bell" title="Notifications">
            <i class="fas fa-bell"></i>
            <?php if ($unread_notifs > 0): ?>
                <span class="notification-badge"><?php echo $unread_notifs; ?></span>
            <?php endif; ?>
        </a>
        <span class="welcome-text">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo $_SESSION['role']; ?>)</span>
        <a href="#" class="btn-logout" id="logout-btn">
            <span class="logout-text">Logout</span>
            <span class="logout-spinner hidden"><i class="fas fa-spinner"></i></span>
        </a>
    </div>
</nav>

<div id="logout-preloader-overlay" class="logout-preloader-overlay hidden">
    <div class="logout-preloader-content">
        <div class="logout-preloader"></div>
        <p class="logout-preloader-text">Logging Out</p>
    </div>
</div>

<div class="sidebar" id="sidebar">
    <ul class="menu">
        <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="notifications.php"><i class="fas fa-bell"></i> Notifications <?php if ($unread_notifs > 0): ?><span style="background: #dc3545; color: white; padding: 2px 6px; border-radius: 10px; font-size: 11px; margin-left: 5px;"><?php echo $unread_notifs; ?></span><?php endif; ?></a></li>
        <li><a href="rfid-scan.php"><i class="fas fa-qrcode"></i> RFID Scan</a></li>
        <li><a href="register-mother.php"><i class="fas fa-user-plus"></i> Register Mother</a></li>
        <li><a href="mothers.php"><i class="fas fa-users"></i> Mothers List</a></li>
        <li><a href="visit-record.php"><i class="fas fa-clipboard-list"></i> Record Visit</a></li>
        <li><a href="sms-notifications.php"><i class="fas fa-comments"></i> Send SMS</a></li>
        <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
        <?php if (isset($auth) && $auth->hasRole('admin')): ?>
            <li style="border-top: 1px solid #f0f0f0; margin: 15px 0; padding-top: 10px;">
                <strong style="padding: 0 20px; font-size: 12px; color: #999; text-transform: uppercase;">Admin Panel</strong>
            </li>
            <li><a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> Admin Dashboard</a></li>
            <li><a href="system-config.php"><i class="fas fa-sliders-h"></i> System Config</a></li>
            <li><a href="users.php"><i class="fas fa-users-cog"></i> Manage Users</a></li>
            <li><a href="notification-management.php"><i class="fas fa-bell"></i> Send Notifications</a></li>
            <li><a href="sms-templates.php"><i class="fas fa-envelope-open-text"></i> SMS Templates</a></li>
            <li><a href="email-templates.php"><i class="fas fa-envelope"></i> Email Templates</a></li>
            <li><a href="health-tips.php"><i class="fas fa-heart"></i> Health Tips</a></li>
            <li><a href="data-import-export.php"><i class="fas fa-exchange-alt"></i> Data Import/Export</a></li>
            <li><a href="system-logs.php"><i class="fas fa-history"></i> Audit Logs</a></li>
            <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
        <?php endif; ?>
    </ul>
</div>

<div class="overlay" id="overlay"></div>

<style>
* {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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

.navbar-logo {
    height: 40px;
    max-width: 120px;
    object-fit: contain;
    border-radius: 3px;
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

.notification-bell {
    position: relative;
    color: white;
    font-size: 20px;
    cursor: pointer;
    text-decoration: none;
    transition: transform 0.3s ease;
}

.notification-bell:hover {
    transform: scale(1.1);
}

.notification-badge {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #dc3545;
    color: white;
    padding: 2px 6px;
    border-radius: 50%;
    font-size: 11px;
    font-weight: bold;
    min-width: 20px;
    text-align: center;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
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

.logout-spinner {
    display: inline-block;
    margin-left: 6px;
    animation: spin 1s linear infinite;
}

.logout-spinner.hidden {
    display: none;
}

@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

.logout-preloader-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.3);
    backdrop-filter: blur(4px);
    z-index: 9999;
    display: flex !important;
    align-items: center;
    justify-content: center;
    transition: opacity 0.3s ease;
}

.logout-preloader-overlay.hidden {
    display: none !important;
}

.logout-preloader-content {
    text-align: center;
}

.logout-preloader {
    width: 60px;
    height: 60px;
    border: 4px solid rgba(0, 168, 168, 0.2);
    border-radius: 50%;
    border-top: 4px solid #00d4d4;
    animation: spin 1s linear infinite;
    margin: 0 auto 20px;
}

.logout-preloader-text {
    font-size: 16px;
    color: #333;
    font-weight: 500;
    margin: 0;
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
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    const mainContent = document.getElementById('main-content') || document.querySelector('.main-content') || document.querySelector('.container');
    let sidebarOpen = true;
    
    function toggleSidebar() {
        sidebarOpen = !sidebarOpen;
        
        if (sidebarOpen) {
            sidebar.classList.remove('closed');
            if (mainContent) mainContent.classList.remove('expanded');
            overlay.classList.remove('active');
            localStorage.setItem('sidebarState', 'open');
        } else {
            sidebar.classList.add('closed');
            if (mainContent) mainContent.classList.add('expanded');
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
    
    // Mark active link
    const currentPath = window.location.pathname;
    document.querySelectorAll('.menu a').forEach(link => {
        const href = link.getAttribute('href');
        if (href && currentPath.includes(href.replace(/^\/pages\//, ''))) {
            link.classList.add('active');
        }
    });
    
    // Handle logout button click
    const logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const overlay = document.getElementById('logout-preloader-overlay');
            console.log('Logout clicked, overlay:', overlay);
            if (overlay) {
                overlay.classList.remove('hidden');
                console.log('Overlay classes:', overlay.className);
                // Redirect after 2 seconds
                setTimeout(function() {
                    window.location.href = '../api/auth/logout.php';
                }, 2000);
            }
        });
    }
});
</script>
