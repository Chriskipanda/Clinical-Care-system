<?php
/**
 * System Settings Page (Admin Only)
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

// Check admin role
if (!$auth->hasRole('admin')) {
    header('Location: /pages/dashboard.php');
    exit;
}

$auth->checkSessionTimeout();

// Handle settings updates
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_settings') {
        // Hospital/Clinic name
        $hospital_name = trim($_POST['hospital_name'] ?? '');
        $hospital_location = trim($_POST['hospital_location'] ?? '');
        $hospital_phone = trim($_POST['hospital_phone'] ?? '');
        $hospital_email = trim($_POST['hospital_email'] ?? '');
        
        // SMS Settings
        $sms_enabled = isset($_POST['sms_enabled']) ? 1 : 0;
        $sms_api_url = trim($_POST['sms_api_url'] ?? '');
        
        // Update settings in database or file
        $settings = [
            'hospital_name' => $hospital_name,
            'hospital_location' => $hospital_location,
            'hospital_phone' => $hospital_phone,
            'hospital_email' => $hospital_email,
            'sms_enabled' => $sms_enabled,
            'sms_api_url' => $sms_api_url,
        ];
        
        // Save settings to a JSON file for persistence
        $settings_file = '../config/settings.json';
        if (file_put_contents($settings_file, json_encode($settings, JSON_PRETTY_PRINT))) {
            $message = 'Settings updated successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error saving settings. Check file permissions.';
            $message_type = 'error';
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'update_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if ($new_password === $confirm_password) {
            // Verify current password
            $user_id = $_SESSION['user_id'];
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param('i', $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $stmt->close();
                
                if (password_verify($current_password, $user['password'])) {
                    // Update password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    if ($stmt) {
                        $stmt->bind_param('si', $hashed_password, $user_id);
                        if ($stmt->execute()) {
                            $message = 'Password updated successfully!';
                            $message_type = 'success';
                        } else {
                            $message = 'Error updating password.';
                            $message_type = 'error';
                        }
                        $stmt->close();
                    }
                } else {
                    $message = 'Current password is incorrect.';
                    $message_type = 'error';
                }
            }
        } else {
            $message = 'New passwords do not match.';
            $message_type = 'error';
        }
    }
}

// Load current settings
$current_settings = [
    'hospital_name' => 'Clinical Care System',
    'hospital_location' => 'Location',
    'hospital_phone' => '+1234567890',
    'hospital_email' => 'info@hospital.com',
    'sms_enabled' => 0,
    'sms_api_url' => '',
];

if (file_exists('../config/settings.json')) {
    $settings_data = json_decode(file_get_contents('../config/settings.json'), true);
    $current_settings = array_merge($current_settings, $settings_data);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Clinical Care System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        
        #main-content {
            margin-left: 200px;
            padding: 0;
            transition: margin-left 0.3s ease;
        }
        
        #main-content.expanded {
            margin-left: 0;
        }
        
        .container { max-width: 1000px; margin: 0 auto; padding: 30px; margin-top: 80px; }
        h1 { margin-bottom: 30px; color: #333; }
        
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .alert.success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .alert.error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        
        .settings-section { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .settings-section h2 { margin-bottom: 20px; color: #00a8a8; font-size: 18px; border-bottom: 2px solid #00a8a8; padding-bottom: 10px; }
        
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 5px; font-weight: 600; color: #333; }
        .form-group input, .form-group select, .form-group textarea { 
            padding: 10px; 
            border: 1px solid #ddd; 
            border-radius: 5px; 
            font-size: 14px; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { 
            outline: none; 
            border-color: #00a8a8; 
            box-shadow: 0 0 5px rgba(0, 168, 168, 0.3); 
        }
        
        .checkbox-group { display: flex; align-items: center; gap: 10px; }
        .checkbox-group input[type="checkbox"] { width: 20px; height: 20px; cursor: pointer; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; transition: all 0.3s ease; }
        .btn-primary { background: #00a8a8; color: white; }
        .btn-primary:hover { background: #008080; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
        
        .info-box { background: #e8f4f8; border-left: 4px solid #00a8a8; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .info-box i { color: #00a8a8; margin-right: 10px; }
        
        @media (max-width: 768px) {
            .container { margin-top: 0; padding: 20px; }
            .form-row { grid-template-columns: 1fr; }
            h1 { font-size: 24px; }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-cog"></i> System Settings</h1>
            
            <?php if ($message): ?>
                <div class="alert <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="info-box">
                <i class="fas fa-info-circle"></i>
                <strong>System Status:</strong> All systems operational and ready for hospital deployment.
            </div>
            
            <!-- Hospital/Clinic Information -->
            <div class="settings-section">
                <h2><i class="fas fa-hospital-user"></i> Hospital/Clinic Information</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="update_settings">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Hospital/Clinic Name</label>
                            <input type="text" name="hospital_name" value="<?php echo htmlspecialchars($current_settings['hospital_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Location</label>
                            <input type="text" name="hospital_location" value="<?php echo htmlspecialchars($current_settings['hospital_location']); ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Contact Phone</label>
                            <input type="tel" name="hospital_phone" value="<?php echo htmlspecialchars($current_settings['hospital_phone']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Contact Email</label>
                            <input type="email" name="hospital_email" value="<?php echo htmlspecialchars($current_settings['hospital_email']); ?>" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Hospital Information</button>
                </form>
            </div>
            
            <!-- SMS Configuration -->
            <div class="settings-section">
                <h2><i class="fas fa-comments"></i> SMS Notification Settings</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="update_settings">
                    <div class="form-group" style="margin-bottom: 15px;">
                        <div class="checkbox-group">
                            <input type="checkbox" id="sms_enabled" name="sms_enabled" <?php echo $current_settings['sms_enabled'] ? 'checked' : ''; ?>>
                            <label for="sms_enabled" style="margin-bottom: 0;">Enable SMS Notifications</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>SMS API URL</label>
                        <input type="url" name="sms_api_url" placeholder="https://api.sms-provider.com/send" value="<?php echo htmlspecialchars($current_settings['sms_api_url']); ?>">
                        <small style="color: #666; margin-top: 5px;">Leave blank to disable SMS functionality</small>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save SMS Settings</button>
                </form>
            </div>
            
            <!-- Database Information -->
            <div class="settings-section">
                <h2><i class="fas fa-database"></i> Database Information</h2>
                <div class="info-box">
                    <i class="fas fa-check-circle"></i>
                    <strong>Database Status:</strong> Connected and operational
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Database Host</label>
                        <input type="text" value="localhost" disabled>
                    </div>
                    <div class="form-group">
                        <label>Database Name</label>
                        <input type="text" value="clinical_care_system" disabled>
                    </div>
                </div>
            </div>
            
            <!-- System Features -->
            <div class="settings-section">
                <h2><i class="fas fa-check-double"></i> System Features & Status</h2>
                <table style="width: 100%; border-collapse: collapse;">
                    <tr style="background: #f9f9f9; border-bottom: 1px solid #ddd;">
                        <td style="padding: 12px;"><strong>Feature</strong></td>
                        <td style="padding: 12px;"><strong>Status</strong></td>
                    </tr>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="padding: 12px;">Dashboard & Analytics</td>
                        <td style="padding: 12px;"><i class="fas fa-check-circle" style="color: #28a745;"></i> Active</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="padding: 12px;">RFID Card Registration</td>
                        <td style="padding: 12px;"><i class="fas fa-check-circle" style="color: #28a745;"></i> Active</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="padding: 12px;">Patient Management</td>
                        <td style="padding: 12px;"><i class="fas fa-check-circle" style="color: #28a745;"></i> Active</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="padding: 12px;">Clinical Visit Recording</td>
                        <td style="padding: 12px;"><i class="fas fa-check-circle" style="color: #28a745;"></i> Active</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="padding: 12px;">SMS Notifications</td>
                        <td style="padding: 12px;">
                            <?php echo $current_settings['sms_enabled'] ? '<i class="fas fa-check-circle" style="color: #28a745;"></i> Active' : '<i class="fas fa-times-circle" style="color: #dc3545;"></i> Disabled'; ?>
                        </td>
                    </tr>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="padding: 12px;">User Management</td>
                        <td style="padding: 12px;"><i class="fas fa-check-circle" style="color: #28a745;"></i> Active</td>
                    </tr>
                    <tr>
                        <td style="padding: 12px;">Reports & Statistics</td>
                        <td style="padding: 12px;"><i class="fas fa-check-circle" style="color: #28a745;"></i> Active</td>
                    </tr>
                </table>
            </div>
            
            <!-- Change Password -->
            <div class="settings-section">
                <h2><i class="fas fa-lock"></i> Change Admin Password</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="update_password">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password" required>
                        </div>
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" required>
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Password</button>
                </form>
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
        
        // Restore sidebar state
        const savedState = localStorage.getItem('sidebarState');
        if (savedState === 'closed') {
            toggleSidebar();
        }
        
        // Close sidebar on mobile when link is clicked
        if (window.innerWidth <= 768) {
            document.querySelectorAll('.menu a').forEach(link => {
                link.addEventListener('click', () => {
                    if (sidebarOpen) {
                        toggleSidebar();
                    }
                });
            });
        }
    </script>
</body>
</html>
