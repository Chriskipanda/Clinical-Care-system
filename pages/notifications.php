<?php
/**
 * Notification Center - User Page
 * View system notifications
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

$auth->checkSessionTimeout();

// Mark notification as read
if (isset($_GET['mark_read'])) {
    $notif_id = (int)$_GET['mark_read'];
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1, read_count = read_count + 1 WHERE id = ?");
    $stmt->bind_param('i', $notif_id);
    $stmt->execute();
    $stmt->close();
}

// Get user's role
$user_role = $_SESSION['role'];

// Get notifications for user
$query = "SELECT * FROM notifications 
         WHERE (target_users = 'all' OR target_users = ? OR target_users = ?)
         AND (expires_at IS NULL OR expires_at > NOW())
         ORDER BY is_read ASC, created_at DESC
         LIMIT 50";

$stmt = $conn->prepare($query);
$all_users = 'all';
$stmt->bind_param('ss', $user_role, $all_users);
$stmt->execute();
$notifications = $stmt->get_result();
$stmt->close();

// Get statistics
$unread_count = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE (target_users = 'all' OR target_users = '$user_role') AND is_read = 0 AND (expires_at IS NULL OR expires_at > NOW())")->fetch_assoc()['count'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notification Center - Clinical Care System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        
        #main-content { margin-left: 200px; padding: 0; transition: margin-left 0.3s ease; }
        #main-content.expanded { margin-left: 0; }
        
        .container { max-width: 900px; margin: 0 auto; padding: 0; margin-top: 80px; }
        
        .page-header {
            background: linear-gradient(135deg, #00a8a8 0%, #008080 100%);
            color: white;
            padding: 40px 30px;
            border-radius: 0;
            box-shadow: 0 4px 12px rgba(0, 168, 168, 0.15);
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            font-size: 32px;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .page-header i {
            font-size: 36px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .page-content { padding: 0 30px 30px 30px; }
        
        .notifications-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .unread-badge { background: #dc3545; color: white; padding: 8px 14px; border-radius: 20px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }
        
        .notification-item { 
            background: white; 
            padding: 20px; 
            border-radius: 8px; 
            margin-bottom: 15px; 
            border-left: 5px solid #00a8a8;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.2s;
        }
        
        .notification-item:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .notification-item.unread { background: #f0f8f8; }
        
        .notification-item.info { border-left-color: #0c5460; }
        .notification-item.success { border-left-color: #155724; }
        .notification-item.warning { border-left-color: #856404; }
        .notification-item.alert { border-left-color: #721c24; }
        .notification-item.update { border-left-color: #004085; }
        
        .notif-header { display: flex; align-items: flex-start; gap: 15px; margin-bottom: 10px; }
        .notif-icon { font-size: 24px; color: #00a8a8; flex-shrink: 0; margin-top: 2px; }
        
        .notif-content { flex: 1; }
        .notif-title { font-size: 16px; font-weight: 600; color: #333; margin-bottom: 5px; }
        .notif-message { color: #666; line-height: 1.5; margin-bottom: 10px; }
        
        .notif-meta { display: flex; gap: 15px; font-size: 12px; color: #999; margin-top: 10px; }
        .notif-badge { display: inline-block; padding: 4px 8px; border-radius: 15px; font-weight: 600; }
        
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-alert { background: #f8d7da; color: #721c24; }
        .badge-update { background: #cce5ff; color: #004085; }
        
        .badge-high { background: #f8d7da; color: #721c24; }
        .badge-normal { background: #d1ecf1; color: #0c5460; }
        .badge-low { background: #d4edda; color: #155724; }
        
        .badge-unread { background: #dc3545; color: white; }
        
        .empty-state { text-align: center; padding: 60px 20px; color: #999; }
        .empty-state i { font-size: 64px; color: #ddd; margin-bottom: 15px; }
        
        @media (max-width: 768px) {
            #main-content { margin-left: 0; }
            .container { margin-top: 0; padding: 20px; }
            .notifications-header { flex-direction: column; align-items: flex-start; gap: 10px; }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="page-header">
            <h1><i class="fas fa-bell"></i> Notification Center</h1>
        </div>
        
        <div class="container">
            <div class="page-content">
                <div class="notifications-header">
                    <div></div>
                    <?php if ($unread_count > 0): ?>
                        <span class="unread-badge"><i class="fas fa-dot-circle"></i> <?php echo $unread_count; ?> Unread</span>
                    <?php endif; ?>
                </div>
                
                <?php if ($notifications->num_rows === 0): ?>
                    <div class="empty-state">
                        <i class="fas fa-bell-slash"></i>
                        <h2>No Notifications</h2>
                        <p>You're all caught up! No new notifications at this time.</p>
                    </div>
                <?php else: ?>
                    <?php while ($notif = $notifications->fetch_assoc()): ?>
                        <div class="notification-item <?php echo $notif['notification_type']; ?> <?php echo !$notif['is_read'] ? 'unread' : ''; ?>">
                            <div class="notif-header">
                                <i class="<?php echo htmlspecialchars($notif['icon']); ?> notif-icon"></i>
                            <div class="notif-content">
                                <div class="notif-title">
                                    <?php echo htmlspecialchars($notif['title']); ?>
                                    <?php if (!$notif['is_read']): ?>
                                        <span class="notif-badge badge-unread" style="margin-left: 10px;">NEW</span>
                                    <?php endif; ?>
                                </div>
                                <div class="notif-message">
                                    <?php echo nl2br(htmlspecialchars($notif['message'])); ?>
                                </div>
                                <div class="notif-meta">
                                    <span><i class="fas fa-clock"></i> <?php echo date('M d, Y H:i', strtotime($notif['created_at'])); ?></span>
                                    <span class="notif-badge badge-<?php echo $notif['notification_type']; ?>">
                                        <i class="fas fa-tag"></i> <?php echo ucfirst($notif['notification_type']); ?>
                                    </span>
                                    <span class="notif-badge badge-<?php echo $notif['priority']; ?>">
                                        <i class="fas fa-exclamation-circle"></i> <?php echo ucfirst($notif['priority']); ?>
                                    </span>
                                    <?php if ($notif['expires_at']): ?>
                                        <span><i class="fas fa-hourglass-end"></i> Expires: <?php echo date('M d, Y', strtotime($notif['expires_at'])); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if (!$notif['is_read']): ?>
                                    <div style="margin-top: 10px;">
                                        <a href="?mark_read=<?php echo $notif['id']; ?>" style="color: #00a8a8; text-decoration: none; font-size: 12px;">
                                            <i class="fas fa-check"></i> Mark as Read
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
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
        if (savedState === 'closed') toggleSidebar();
        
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
