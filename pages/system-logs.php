<?php
/**
 * System Audit Logs - Admin Panel
 * View and manage system activity, user actions, and data modifications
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

// Create audit_logs table if not exists
$table_query = "CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    username VARCHAR(255),
    action VARCHAR(255) NOT NULL,
    entity_type VARCHAR(100),
    entity_id INT,
    old_value LONGTEXT,
    new_value LONGTEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    status VARCHAR(50),
    details LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
)";
$conn->query($table_query);

// Add missing columns if table already exists (for backwards compatibility)
$alter_queries = [
    "ALTER TABLE audit_logs ADD COLUMN IF NOT EXISTS username VARCHAR(255)",
    "ALTER TABLE audit_logs ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45)",
    "ALTER TABLE audit_logs ADD COLUMN IF NOT EXISTS user_agent VARCHAR(255)",
    "ALTER TABLE audit_logs ADD COLUMN IF NOT EXISTS status VARCHAR(50)",
    "ALTER TABLE audit_logs ADD COLUMN IF NOT EXISTS details LONGTEXT",
];
foreach ($alter_queries as $alter_query) {
    @$conn->query($alter_query);
}

// Get filter parameters
$filter_action = $_GET['action'] ?? '';
$filter_user = $_GET['user'] ?? '';
$filter_date = $_GET['date'] ?? '';
$filter_status = $_GET['status'] ?? '';

// Build query
$query = "SELECT al.*, u.username, u.email FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id WHERE 1=1";

if ($filter_action) {
    $filter_action = $conn->real_escape_string($filter_action);
    $query .= " AND al.action = '$filter_action'";
}

if ($filter_user) {
    $filter_user = $conn->real_escape_string($filter_user);
    $query .= " AND al.username = '$filter_user'";
}

if ($filter_date) {
    $filter_date = $conn->real_escape_string($filter_date);
    $query .= " AND DATE(al.created_at) = '$filter_date'";
}

if ($filter_status) {
    $filter_status = $conn->real_escape_string($filter_status);
    $query .= " AND al.status = '$filter_status'";
}

$query .= " ORDER BY al.created_at DESC LIMIT 500";

$logs = $conn->query($query);

// Get unique values for filters
$actions = $conn->query("SELECT DISTINCT action FROM audit_logs ORDER BY action");
$users = $conn->query("SELECT DISTINCT COALESCE(username, CONCAT('User ID: ', user_id)) as username FROM audit_logs WHERE username IS NOT NULL OR user_id IS NOT NULL ORDER BY username");
$statuses = $conn->query("SELECT DISTINCT status FROM audit_logs WHERE status IS NOT NULL ORDER BY status");

// Get statistics
$total_logs = $conn->query("SELECT COUNT(*) as count FROM audit_logs")->fetch_assoc()['count'];
$success_logs = $conn->query("SELECT COUNT(*) as count FROM audit_logs WHERE status='success'")->fetch_assoc()['count'];
$error_logs = $conn->query("SELECT COUNT(*) as count FROM audit_logs WHERE status='error'")->fetch_assoc()['count'];
$today_logs = $conn->query("SELECT COUNT(*) as count FROM audit_logs WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];

// Handle export
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=audit_logs_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Timestamp', 'User', 'Action', 'Entity Type', 'Entity ID', 'Status', 'IP Address', 'Details']);
    
    $export_query = "SELECT created_at, COALESCE(username, 'System') as username, action, entity_type, entity_id, status, ip_address, details FROM audit_logs ORDER BY created_at DESC";
    $export_result = $conn->query($export_query);
    
    while ($row = $export_result->fetch_assoc()) {
        fputcsv($output, [
            $row['created_at'],
            $row['username'],
            $row['action'],
            $row['entity_type'],
            $row['entity_id'],
            $row['status'],
            $row['ip_address'],
            $row['details']
        ]);
    }
    fclose($output);
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Audit Logs - Clinical Care System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        
        #main-content { margin-left: 200px; padding: 0; transition: margin-left 0.3s ease; }
        #main-content.expanded { margin-left: 0; }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 30px; margin-top: 80px; }
        h1 { margin-bottom: 20px; color: #333; }
        h2 { color: #00a8a8; margin: 20px 0 15px 0; font-size: 18px; border-bottom: 2px solid #00a8a8; padding-bottom: 10px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 30px; }
        .stat-box { background: white; padding: 20px; border-radius: 8px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .stat-value { font-size: 28px; font-weight: bold; color: #00a8a8; }
        .stat-label { font-size: 13px; color: #666; margin-top: 5px; }
        
        .filters-section { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .filters-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { font-size: 12px; font-weight: 600; color: #333; margin-bottom: 5px; }
        .filter-group select, .filter-group input { padding: 8px; border: 1px solid #ddd; border-radius: 5px; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; }
        .btn-primary { background: #00a8a8; color: white; }
        .btn-primary:hover { background: #008080; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        
        .logs-section { background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); overflow: hidden; }
        
        .logs-table { width: 100%; border-collapse: collapse; }
        .logs-table th { background: #f0f0f0; padding: 15px; text-align: left; font-weight: 600; border-bottom: 2px solid #ddd; }
        .logs-table td { padding: 12px 15px; border-bottom: 1px solid #e0e0e0; }
        .logs-table tbody tr:hover { background: #f9f9f9; }
        
        .badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-error { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-warning { background: #fff3cd; color: #856404; }
        
        .action-badge { padding: 4px 8px; border-radius: 3px; font-size: 11px; font-weight: 600; }
        .action-create { background: #d4edda; color: #155724; }
        .action-update { background: #cce5ff; color: #004085; }
        .action-delete { background: #f8d7da; color: #721c24; }
        .action-login { background: #e7d4f5; color: #5a1f7d; }
        .action-export { background: #fff3cd; color: #856404; }
        
        .timestamp { font-size: 12px; color: #666; }
        .details-link { color: #00a8a8; cursor: pointer; text-decoration: underline; }
        .modal-backdrop { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal { display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 8px; z-index: 1001; max-width: 500px; width: 90%; max-height: 80vh; overflow-y: auto; }
        .modal.active { display: block; }
        .modal-backdrop.active { display: block; }
        .modal-close { float: right; cursor: pointer; font-size: 24px; color: #666; }
        
        @media (max-width: 768px) {
            #main-content { margin-left: 0; }
            .container { margin-top: 0; padding: 20px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .filters-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-history"></i> System Audit Logs</h1>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-value"><?php echo $total_logs; ?></div>
                    <div class="stat-label">Total Log Entries</div>
                </div>
                <div class="stat-box">
                    <div class="stat-value"><?php echo $success_logs; ?></div>
                    <div class="stat-label">Successful Actions</div>
                </div>
                <div class="stat-box">
                    <div class="stat-value"><?php echo $error_logs; ?></div>
                    <div class="stat-label">Errors/Failures</div>
                </div>
                <div class="stat-box">
                    <div class="stat-value"><?php echo $today_logs; ?></div>
                    <div class="stat-label">Today's Activity</div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filters-section">
                <h2><i class="fas fa-filter"></i> Filter Logs</h2>
                <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
                    <div class="filter-group">
                        <label>Action</label>
                        <select name="action">
                            <option value="">All Actions</option>
                            <?php
                            $actions->data_seek(0);
                            while ($act = $actions->fetch_assoc()):
                            ?>
                            <option value="<?php echo $act['action']; ?>" <?php echo $filter_action === $act['action'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($act['action']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>User</label>
                        <select name="user">
                            <option value="">All Users</option>
                            <?php
                            $users->data_seek(0);
                            while ($usr = $users->fetch_assoc()):
                            ?>
                            <option value="<?php echo $usr['username']; ?>" <?php echo $filter_user === $usr['username'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($usr['username']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Date</label>
                        <input type="date" name="date" value="<?php echo $filter_date; ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="success" <?php echo $filter_status === 'success' ? 'selected' : ''; ?>>Success</option>
                            <option value="error" <?php echo $filter_status === 'error' ? 'selected' : ''; ?>>Error</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Filter</button>
                    <a href="?export=1" class="btn btn-secondary btn-sm"><i class="fas fa-download"></i> Export</a>
                </form>
            </div>
            
            <!-- Logs Table -->
            <div class="logs-section">
                <table class="logs-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Entity</th>
                            <th>Status</th>
                            <th>IP Address</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($log = $logs->fetch_assoc()): ?>
                        <tr>
                            <td class="timestamp">
                                <i class="fas fa-clock"></i> <?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($log['username'] ?? 'System'); ?></strong><br>
                                <small style="color: #999;"><?php echo htmlspecialchars($log['email'] ?? ''); ?></small>
                            </td>
                            <td>
                                <span class="action-badge action-<?php echo strtolower(str_replace(' ', '-', $log['action'])); ?>">
                                    <i class="fas fa-<?php 
                                        echo strtolower($log['action']) == 'create' ? 'plus-circle' : 
                                            (strtolower($log['action']) == 'update' ? 'edit' : 
                                            (strtolower($log['action']) == 'delete' ? 'trash' : 'info-circle')); 
                                    ?>"></i>
                                    <?php echo htmlspecialchars($log['action']); ?>
                                </span>
                            </td>
                            <td>
                                <small>
                                    <?php echo htmlspecialchars($log['entity_type'] ?? 'N/A'); ?> 
                                    <?php echo $log['entity_id'] ? "(ID: {$log['entity_id']})" : ''; ?>
                                </small>
                            </td>
                            <td>
                                <?php 
                                    $status_class = $log['status'] == 'success' ? 'badge-success' : 'badge-error';
                                    echo '<span class="badge ' . $status_class . '">' . htmlspecialchars($log['status'] ?? 'N/A') . '</span>';
                                ?>
                            </td>
                            <td>
                                <small style="color: #666; font-family: monospace;">
                                    <?php echo htmlspecialchars($log['ip_address'] ?? 'N/A'); ?>
                                </small>
                            </td>
                            <td>
                                <a class="details-link" onclick="showDetails('<?php echo base64_encode(json_encode($log)); ?>')">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <?php if ($logs->num_rows === 0): ?>
                    <div style="text-align: center; padding: 40px 20px; color: #999;">
                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px;"></i><br>
                        <strong>No audit logs found.</strong> System activity will appear here.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal -->
    <div class="modal-backdrop" id="detailsModal"></div>
    <div class="modal" id="detailsContent">
        <span class="modal-close" onclick="closeDetails()">&times;</span>
        <h2>Log Details</h2>
        <div id="modalBody" style="margin-top: 20px; font-size: 14px;"></div>
    </div>
    
    <script>
        function showDetails(encodedData) {
            const data = JSON.parse(atob(encodedData));
            let html = '<table style="width: 100%; border-collapse: collapse;">';
            
            const fields = [
                { label: 'Timestamp', key: 'created_at' },
                { label: 'User', key: 'username' },
                { label: 'Action', key: 'action' },
                { label: 'Entity Type', key: 'entity_type' },
                { label: 'Entity ID', key: 'entity_id' },
                { label: 'Status', key: 'status' },
                { label: 'IP Address', key: 'ip_address' },
                { label: 'Details', key: 'details' },
                { label: 'Old Value', key: 'old_value' },
                { label: 'New Value', key: 'new_value' }
            ];
            
            fields.forEach(field => {
                if (data[field.key]) {
                    html += '<tr style="border-bottom: 1px solid #ddd;"><td style="padding: 8px; font-weight: 600; color: #00a8a8;">' + field.label + ':</td><td style="padding: 8px;">' + (typeof data[field.key] === 'string' ? data[field.key].substring(0, 100) : data[field.key]) + '</td></tr>';
                }
            });
            
            html += '</table>';
            document.getElementById('modalBody').innerHTML = html;
            document.getElementById('detailsModal').classList.add('active');
            document.getElementById('detailsContent').classList.add('active');
        }
        
        function closeDetails() {
            document.getElementById('detailsModal').classList.remove('active');
            document.getElementById('detailsContent').classList.remove('active');
        }
        
        document.getElementById('detailsModal').addEventListener('click', closeDetails);
        
        // Sidebar toggle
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
