<?php
/**
 * Notification Management - Admin Panel
 * Create and send system notifications to users
 */

require_once '../config/database.php';
require_once '../includes/Auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$auth = new Auth($conn);
if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
    header('Location: /');
    exit;
}

$auth->checkSessionTimeout();

$message = '';
$message_type = '';

// Create notifications table if not exists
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
$conn->query($table_query);

// Send notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_notification') {
    $title = trim($_POST['title'] ?? '');
    $message_text = trim($_POST['message'] ?? '');
    $notification_type = trim($_POST['notification_type'] ?? 'info');
    $priority = trim($_POST['priority'] ?? 'normal');
    $target_users = trim($_POST['target_users'] ?? 'all');
    $icon = trim($_POST['icon'] ?? 'fas fa-bell');
    $expires_days = (int)($_POST['expires_days'] ?? 7);
    
    if ($title && $message_text) {
        $user_id = $auth->getUserId();
        $expires_at = date('Y-m-d H:i:s', strtotime("+$expires_days days"));
        
        $stmt = $conn->prepare("INSERT INTO notifications (title, message, notification_type, icon, priority, target_users, created_by, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssssss', $title, $message_text, $notification_type, $icon, $priority, $target_users, $user_id, $expires_at);
        
        if ($stmt->execute()) {
            $message = 'Notification sent to ' . ($target_users === 'all' ? 'all users' : $target_users) . '!';
            $message_type = 'success';
        } else {
            $message = 'Error sending notification: ' . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    } else {
        $message = 'Please fill in all required fields.';
        $message_type = 'error';
    }
}

// Delete notification
if (isset($_GET['delete'])) {
    $notif_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM notifications WHERE id=?");
    $stmt->bind_param('i', $notif_id);
    $stmt->execute();
    $stmt->close();
    
    $message = 'Notification deleted successfully!';
    $message_type = 'success';
}

// Get notifications
$notifications = $conn->query("SELECT n.*, u.username FROM notifications n LEFT JOIN users u ON n.created_by = u.id ORDER BY n.created_at DESC LIMIT 100");

// Get statistics
$total_notifs = $conn->query("SELECT COUNT(*) as count FROM notifications")->fetch_assoc()['count'];
$active_notifs = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE expires_at > NOW() OR expires_at IS NULL")->fetch_assoc()['count'];
$unread_notifs = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0")->fetch_assoc()['count'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notification Management - Clinical Care System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        
        #main-content { margin-left: 200px; padding: 0; transition: margin-left 0.3s ease; }
        #main-content.expanded { margin-left: 0; }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 30px; margin-top: 80px; }
        h1 { margin-bottom: 20px; color: #333; }
        h2 { color: #00a8a8; margin: 20px 0 15px 0; font-size: 18px; border-bottom: 2px solid #00a8a8; padding-bottom: 10px; }
        
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .alert.success { background: #d4edda; color: #155724; }
        .alert.error { background: #f8d7da; color: #721c24; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 30px; }
        .stat-box { background: white; padding: 20px; border-radius: 8px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .stat-value { font-size: 28px; font-weight: bold; color: #00a8a8; }
        .stat-label { font-size: 13px; color: #666; margin-top: 5px; }
        
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; }
        
        .section { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; }
        .form-group textarea { min-height: 150px; resize: vertical; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; }
        .btn-primary { background: #00a8a8; color: white; }
        .btn-primary:hover { background: #008080; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-small { padding: 5px 10px; font-size: 12px; }
        
        .notifications-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .notifications-table th { background: #f0f0f0; padding: 12px; text-align: left; font-weight: 600; }
        .notifications-table td { padding: 12px; border-bottom: 1px solid #ddd; }
        .notifications-table tbody tr:hover { background: #f9f9f9; }
        
        .badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-high { background: #f8d7da; color: #721c24; }
        .badge-normal { background: #d1ecf1; color: #0c5460; }
        .badge-low { background: #d4edda; color: #155724; }
        
        .icon-picker { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
        .icon-option { padding: 10px; border: 2px solid #ddd; border-radius: 5px; text-align: center; cursor: pointer; transition: all 0.2s; }
        .icon-option:hover { border-color: #00a8a8; background: #f0f8f8; }
        .icon-option input { display: none; }
        .icon-option input:checked + label { color: #00a8a8; }
        .icon-option i { font-size: 24px; color: #666; margin-bottom: 5px; display: block; }
        
        @media (max-width: 768px) {
            #main-content { margin-left: 0; }
            .container { margin-top: 0; padding: 20px; }
            .grid-2 { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-bell"></i> Notification Management</h1>
            
            <?php if ($message): ?>
                <div class="alert <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-value"><?php echo $total_notifs; ?></div>
                    <div class="stat-label">Total Notifications</div>
                </div>
                <div class="stat-box">
                    <div class="stat-value"><?php echo $active_notifs; ?></div>
                    <div class="stat-label">Active Notifications</div>
                </div>
                <div class="stat-box">
                    <div class="stat-value"><?php echo $unread_notifs; ?></div>
                    <div class="stat-label">Unread by Users</div>
                </div>
            </div>
            
            <div class="grid-2">
                <!-- Create Notification -->
                <div class="section">
                    <h2><i class="fas fa-plus-circle"></i> Create New Notification</h2>
                    <form method="POST">
                        <input type="hidden" name="action" value="send_notification">
                        
                        <div class="form-group">
                            <label>Title *</label>
                            <input type="text" name="title" placeholder="e.g., System Maintenance Notice" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Message *</label>
                            <textarea name="message" placeholder="Enter notification message..." required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Notification Type</label>
                            <select name="notification_type">
                                <option value="info">Information</option>
                                <option value="success">Success</option>
                                <option value="warning">Warning</option>
                                <option value="alert">Alert</option>
                                <option value="update">Update</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Priority</label>
                            <select name="priority">
                                <option value="low">Low</option>
                                <option value="normal" selected>Normal</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Send To</label>
                            <select name="target_users">
                                <option value="all">All Users</option>
                                <option value="admin">Admins Only</option>
                                <option value="doctors">Doctors Only</option>
                                <option value="nurses">Nurses Only</option>
                                <option value="staff">Staff Only</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Expires In (Days)</label>
                            <input type="number" name="expires_days" value="7" min="1" max="365">
                        </div>
                        
                        <div class="form-group">
                            <label>Icon</label>
                            <input type="text" name="icon" placeholder="fas fa-bell" value="fas fa-bell">
                            <small style="color: #666; display: block; margin-top: 5px;">Font Awesome icon class</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send Notification</button>
                    </form>
                </div>
                
                <!-- Icon Picker Guide -->
                <div class="section">
                    <h2><i class="fas fa-icons"></i> Popular Icons</h2>
                    <p style="margin-bottom: 15px; color: #666; font-size: 13px;">Use these Font Awesome icons in your notifications:</p>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div style="text-align: center; padding: 10px; background: #f9f9f9; border-radius: 5px;">
                            <i class="fas fa-bell" style="font-size: 20px; color: #00a8a8;"></i>
                            <small style="display: block; margin-top: 5px; font-family: monospace;">fas fa-bell</small>
                        </div>
                        <div style="text-align: center; padding: 10px; background: #f9f9f9; border-radius: 5px;">
                            <i class="fas fa-check-circle" style="font-size: 20px; color: #28a745;"></i>
                            <small style="display: block; margin-top: 5px; font-family: monospace;">fas fa-check-circle</small>
                        </div>
                        <div style="text-align: center; padding: 10px; background: #f9f9f9; border-radius: 5px;">
                            <i class="fas fa-exclamation-triangle" style="font-size: 20px; color: #ffc107;"></i>
                            <small style="display: block; margin-top: 5px; font-family: monospace;">fas fa-exclamation-triangle</small>
                        </div>
                        <div style="text-align: center; padding: 10px; background: #f9f9f9; border-radius: 5px;">
                            <i class="fas fa-info-circle" style="font-size: 20px; color: #00a8a8;"></i>
                            <small style="display: block; margin-top: 5px; font-family: monospace;">fas fa-info-circle</small>
                        </div>
                        <div style="text-align: center; padding: 10px; background: #f9f9f9; border-radius: 5px;">
                            <i class="fas fa-tools" style="font-size: 20px; color: #6c757d;"></i>
                            <small style="display: block; margin-top: 5px; font-family: monospace;">fas fa-tools</small>
                        </div>
                        <div style="text-align: center; padding: 10px; background: #f9f9f9; border-radius: 5px;">
                            <i class="fas fa-sync" style="font-size: 20px; color: #007bff;"></i>
                            <small style="display: block; margin-top: 5px; font-family: monospace;">fas fa-sync</small>
                        </div>
                    </div>
                    
                    <div style="margin-top: 15px; padding: 15px; background: #f0f8f8; border-radius: 5px;">
                        <strong style="color: #00a8a8;"><i class="fas fa-lightbulb"></i> Tip:</strong>
                        <small style="display: block; color: #666; margin-top: 5px;">Visit <a href="https://fontawesome.com/icons" target="_blank" style="color: #00a8a8;">fontawesome.com/icons</a> for more icons</small>
                    </div>
                </div>
            </div>
            
            <!-- Active Notifications -->
            <div class="section">
                <h2><i class="fas fa-list"></i> Active Notifications</h2>
                <table class="notifications-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Priority</th>
                            <th>Target</th>
                            <th>Created By</th>
                            <th>Sent</th>
                            <th>Expires</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($notif = $notifications->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($notif['title']); ?></strong><br>
                                <small style="color: #666;"><?php echo htmlspecialchars(substr($notif['message'], 0, 60)); ?>...</small>
                            </td>
                            <td><span class="badge badge-info"><?php echo ucfirst($notif['notification_type']); ?></span></td>
                            <td><span class="badge badge-<?php echo $notif['priority']; ?>"><?php echo ucfirst($notif['priority']); ?></span></td>
                            <td><?php echo ucfirst(str_replace('_', ' ', $notif['target_users'])); ?></td>
                            <td><?php echo htmlspecialchars($notif['username'] ?? 'System'); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($notif['created_at'])); ?></td>
                            <td>
                                <?php 
                                if ($notif['expires_at']) {
                                    $is_expired = strtotime($notif['expires_at']) < time();
                                    echo $is_expired ? '<span style="color: #999;">Expired</span>' : date('M d, Y', strtotime($notif['expires_at']));
                                } else {
                                    echo '<span style="color: #999;">Never</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <a href="?delete=<?php echo $notif['id']; ?>" class="btn btn-secondary btn-small" onclick="return confirm('Delete this notification?');"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <?php if ($total_notifs === 0): ?>
                    <div style="text-align: center; padding: 40px 20px; color: #999;">
                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px;"></i><br>
                        <strong>No notifications yet.</strong> Create your first notification!
                    </div>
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
