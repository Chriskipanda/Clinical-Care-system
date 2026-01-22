<?php
/**
 * Advanced System Configuration & Customization Page (Admin Only)
 * Allows hospital administrators to customize the entire system at scale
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

$message = '';
$message_type = '';

// Load current configuration
$config_file = '../config/system_config.json';
$default_config = [
    'hospital_name' => 'Clinical Care System',
    'hospital_code' => 'CCS-001',
    'hospital_type' => 'maternity_center',
    'address' => '',
    'city' => '',
    'country' => '',
    'phone' => '+1234567890',
    'email' => 'admin@hospital.com',
    'website' => '',
    'primary_color' => '#00a8a8',
    'secondary_color' => '#008080',
    'accent_color' => '#00d4d4',
    'logo_uploaded' => false,
    'favicon_uploaded' => false,
    'working_days' => json_encode(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']),
    'working_hours_start' => '08:00',
    'working_hours_end' => '18:00',
    'max_patients_per_day' => 50,
    'appointment_duration' => 30,
    'enable_sms' => 1,
    'enable_email' => 1,
    'enable_whatsapp' => 0,
    'language' => 'english',
    'timezone' => 'UTC',
    'enable_patient_portal' => 1,
    'enable_reports' => 1,
    'data_retention_days' => 2555,
    'backup_enabled' => 1,
    'backup_frequency' => 'daily',
];

if (file_exists($config_file)) {
    $current_config = array_merge($default_config, json_decode(file_get_contents($config_file), true));
} else {
    $current_config = $default_config;
}

// Create uploads directory if not exists
$uploads_dir = '../uploads';
if (!is_dir($uploads_dir)) {
    mkdir($uploads_dir, 0755, true);
}

// Handle logo/image uploads
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['logo_file'])) {
    $upload_type = $_POST['upload_type'] ?? '';
    $file = $_FILES['logo_file'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_ext, $allowed_exts)) {
            $filename = $upload_type . '_' . time() . '.' . $file_ext;
            $filepath = $uploads_dir . '/' . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                if ($upload_type === 'logo') {
                    $current_config['logo_uploaded'] = $filename;
                } elseif ($upload_type === 'favicon') {
                    $current_config['favicon_uploaded'] = $filename;
                }
                
                // Save config
                if (!is_dir('../config')) {
                    mkdir('../config', 0755, true);
                }
                file_put_contents('../config/system_config.json', json_encode($current_config, JSON_PRETTY_PRINT));
                $message = ucfirst($upload_type) . ' uploaded successfully!';
                $message_type = 'success';
            }
        } else {
            $message = 'Invalid file type. Only JPG, PNG, GIF, WEBP allowed.';
            $message_type = 'error';
        }
    }
}

// Handle configuration updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'save_config') {
        $config_updates = [
            'hospital_name' => trim($_POST['hospital_name'] ?? ''),
            'hospital_code' => trim($_POST['hospital_code'] ?? ''),
            'hospital_type' => $_POST['hospital_type'] ?? 'maternity_center',
            'address' => trim($_POST['address'] ?? ''),
            'city' => trim($_POST['city'] ?? ''),
            'country' => trim($_POST['country'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'website' => trim($_POST['website'] ?? ''),
            'primary_color' => $_POST['primary_color'] ?? '#00a8a8',
            'secondary_color' => $_POST['secondary_color'] ?? '#008080',
            'accent_color' => $_POST['accent_color'] ?? '#00d4d4',
            'working_days' => json_encode($_POST['working_days'] ?? []),
            'working_hours_start' => $_POST['working_hours_start'] ?? '08:00',
            'working_hours_end' => $_POST['working_hours_end'] ?? '18:00',
            'max_patients_per_day' => intval($_POST['max_patients_per_day'] ?? 50),
            'appointment_duration' => intval($_POST['appointment_duration'] ?? 30),
            'enable_sms' => isset($_POST['enable_sms']) ? 1 : 0,
            'enable_email' => isset($_POST['enable_email']) ? 1 : 0,
            'enable_whatsapp' => isset($_POST['enable_whatsapp']) ? 1 : 0,
            'language' => $_POST['language'] ?? 'english',
            'timezone' => $_POST['timezone'] ?? 'UTC',
            'enable_patient_portal' => isset($_POST['enable_patient_portal']) ? 1 : 0,
            'enable_reports' => isset($_POST['enable_reports']) ? 1 : 0,
            'data_retention_days' => intval($_POST['data_retention_days'] ?? 2555),
            'backup_enabled' => isset($_POST['backup_enabled']) ? 1 : 0,
            'backup_frequency' => $_POST['backup_frequency'] ?? 'daily',
        ];

        $current_config = array_merge($current_config, $config_updates);

        if (file_put_contents($config_file, json_encode($config_updates, JSON_PRETTY_PRINT))) {
            $message = 'System configuration saved successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error saving configuration. Check file permissions.';
            $message_type = 'error';
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'reset_config') {
        if (file_put_contents($config_file, json_encode($default_config, JSON_PRETTY_PRINT))) {
            $current_config = $default_config;
            $message = 'System configuration reset to defaults.';
            $message_type = 'success';
        } else {
            $message = 'Error resetting configuration.';
            $message_type = 'error';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Configuration - Clinical Care System</title>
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
        
        .container { max-width: 1200px; margin: 0 auto; padding: 30px; margin-top: 80px; }
        h1 { margin-bottom: 30px; color: #333; }
        h2 { color: #00a8a8; margin-bottom: 20px; font-size: 20px; padding-bottom: 10px; border-bottom: 2px solid #00a8a8; }
        
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .alert.success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .alert.error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        
        .config-section { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 30px; }
        
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input, .form-group select, .form-group textarea {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #00a8a8;
            box-shadow: 0 0 5px rgba(0, 168, 168, 0.3);
        }
        
        .checkbox-group { display: flex; align-items: center; gap: 10px; margin: 10px 0; }
        .checkbox-group input[type="checkbox"] { width: 18px; height: 18px; cursor: pointer; }
        
        .color-picker-group { display: flex; gap: 10px; align-items: flex-end; }
        .color-picker-group input[type="color"] { width: 50px; height: 50px; border: none; cursor: pointer; }
        .color-display { padding: 10px 15px; border-radius: 5px; color: white; font-weight: 600; flex: 1; }
        
        .btn { padding: 12px 24px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; transition: all 0.3s; }
        .btn-primary { background: #00a8a8; color: white; }
        .btn-primary:hover { background: #008080; }
        .btn-secondary { background: #6c757d; color: white; margin-left: 10px; }
        .btn-secondary:hover { background: #5a6268; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }
        
        .info-box { background: #e8f4f8; border-left: 4px solid #00a8a8; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .info-box strong { color: #00a8a8; }
        
        .checkbox-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; }
        
        .preview-box { background: #f9f9f9; padding: 20px; border-radius: 5px; margin-top: 15px; }
        .preview-color { display: inline-block; width: 30px; height: 30px; border-radius: 5px; margin-right: 10px; vertical-align: middle; }
        
        @media (max-width: 768px) {
            #main-content { margin-left: 0; }
            .container { margin-top: 0; padding: 20px; }
            .form-row { grid-template-columns: 1fr; }
            .btn { width: 100%; }
            .btn-secondary { margin-left: 0; margin-top: 10px; }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-sliders-h"></i> System Configuration & Customization</h1>
            
            <?php if ($message): ?>
                <div class="alert <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="info-box">
                <strong><i class="fas fa-info-circle"></i> Enterprise Customization</strong><br>
                Configure your hospital's identity, branding, working hours, and system-wide settings. All changes will be applied throughout the system.
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="save_config">
                
                <!-- Hospital Identity Section -->
                <div class="config-section">
                    <h2><i class="fas fa-hospital-user"></i> Hospital Identity</h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Hospital/Clinical Center Name *</label>
                            <input type="text" name="hospital_name" value="<?php echo htmlspecialchars($current_config['hospital_name']); ?>" required>
                            <small style="color: #666;">Primary name of your clinical facility</small>
                        </div>
                        <div class="form-group">
                            <label>Hospital Code *</label>
                            <input type="text" name="hospital_code" value="<?php echo htmlspecialchars($current_config['hospital_code']); ?>" required>
                            <small style="color: #666;">Unique identifier (e.g., CCS-001)</small>
                        </div>
                        <div class="form-group">
                            <label>Hospital Type *</label>
                            <select name="hospital_type" required>
                                <option value="maternity_center" <?php echo $current_config['hospital_type'] === 'maternity_center' ? 'selected' : ''; ?>>Maternity Center</option>
                                <option value="clinic" <?php echo $current_config['hospital_type'] === 'clinic' ? 'selected' : ''; ?>>General Clinic</option>
                                <option value="hospital" <?php echo $current_config['hospital_type'] === 'hospital' ? 'selected' : ''; ?>>Hospital</option>
                                <option value="health_center" <?php echo $current_config['hospital_type'] === 'health_center' ? 'selected' : ''; ?>>Health Center</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Street Address</label>
                            <input type="text" name="address" value="<?php echo htmlspecialchars($current_config['address']); ?>">
                        </div>
                        <div class="form-group">
                            <label>City</label>
                            <input type="text" name="city" value="<?php echo htmlspecialchars($current_config['city']); ?>">
                        </div>
                        <div class="form-group">
                            <label>Country</label>
                            <input type="text" name="country" value="<?php echo htmlspecialchars($current_config['country']); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Contact Phone</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($current_config['phone']); ?>">
                        </div>
                        <div class="form-group">
                            <label>Contact Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($current_config['email']); ?>">
                        </div>
                        <div class="form-group">
                            <label>Website URL</label>
                            <input type="url" name="website" value="<?php echo htmlspecialchars($current_config['website']); ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Logo & Image Upload Section -->
                <div class="config-section">
                    <h2><i class="fas fa-image"></i> Logo & Images</h2>
                    
                    <div class="form-row">
                        <div class="form-group" style="flex: 1;">
                            <label>Hospital Logo (PNG/JPG) *</label>
                            <div style="border: 2px dashed #00a8a8; padding: 20px; border-radius: 8px; text-align: center;">
                                <?php if ($current_config['logo_uploaded']): ?>
                                    <div style="margin-bottom: 15px;">
                                        <img src="../uploads/<?php echo htmlspecialchars($current_config['logo_uploaded']); ?>" style="max-width: 200px; max-height: 150px;">
                                    </div>
                                <?php else: ?>
                                    <i class="fas fa-image" style="font-size: 48px; color: #00a8a8; margin-bottom: 10px;"></i><br>
                                    <small style="color: #666;">No logo uploaded yet</small>
                                <?php endif; ?>
                                <form method="POST" enctype="multipart/form-data" style="margin-top: 10px;">
                                    <input type="hidden" name="upload_type" value="logo">
                                    <input type="file" name="logo_file" accept="image/*" onchange="this.form.submit()" style="cursor: pointer;">
                                    <small style="display: block; color: #666; margin-top: 10px;">Max 5MB | PNG/JPG recommended</small>
                                </form>
                            </div>
                        </div>
                        
                        <div class="form-group" style="flex: 1;">
                            <label>Favicon (Small Icon)</label>
                            <div style="border: 2px dashed #008080; padding: 20px; border-radius: 8px; text-align: center;">
                                <?php if ($current_config['favicon_uploaded']): ?>
                                    <div style="margin-bottom: 15px;">
                                        <img src="../uploads/<?php echo htmlspecialchars($current_config['favicon_uploaded']); ?>" style="max-width: 100px; max-height: 100px;">
                                    </div>
                                <?php else: ?>
                                    <i class="fas fa-star" style="font-size: 48px; color: #008080; margin-bottom: 10px;"></i><br>
                                    <small style="color: #666;">No favicon uploaded yet</small>
                                <?php endif; ?>
                                <form method="POST" enctype="multipart/form-data" style="margin-top: 10px;">
                                    <input type="hidden" name="upload_type" value="favicon">
                                    <input type="file" name="logo_file" accept="image/*" onchange="this.form.submit()" style="cursor: pointer;">
                                    <small style="display: block; color: #666; margin-top: 10px;">Max 5MB | Square format recommended</small>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Branding Section -->
                <div class="config-section">
                    <h2><i class="fas fa-palette"></i> Branding & Appearance</h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Primary Color</label>
                            <div class="color-picker-group">
                                <input type="color" name="primary_color" value="<?php echo htmlspecialchars($current_config['primary_color']); ?>">
                                <div class="color-display" style="background-color: <?php echo htmlspecialchars($current_config['primary_color']); ?>;">Primary</div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Secondary Color</label>
                            <div class="color-picker-group">
                                <input type="color" name="secondary_color" value="<?php echo htmlspecialchars($current_config['secondary_color']); ?>">
                                <div class="color-display" style="background-color: <?php echo htmlspecialchars($current_config['secondary_color']); ?>;">Secondary</div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Accent Color</label>
                            <div class="color-picker-group">
                                <input type="color" name="accent_color" value="<?php echo htmlspecialchars($current_config['accent_color']); ?>">
                                <div class="color-display" style="background-color: <?php echo htmlspecialchars($current_config['accent_color']); ?>;">Accent</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Operating Hours Section -->
                <div class="config-section">
                    <h2><i class="fas fa-clock"></i> Operating Hours & Scheduling</h2>
                    
                    <div class="form-group">
                        <label>Working Days</label>
                        <div class="checkbox-list">
                            <?php
                            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                            $working_days = json_decode($current_config['working_days'], true) ?: [];
                            foreach ($days as $day) {
                                $checked = in_array($day, $working_days) ? 'checked' : '';
                                echo "<div class='checkbox-group'>";
                                echo "<input type='checkbox' name='working_days[]' value='$day' id='day_$day' $checked>";
                                echo "<label for='day_$day'>$day</label>";
                                echo "</div>";
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Working Hours Start</label>
                            <input type="time" name="working_hours_start" value="<?php echo htmlspecialchars($current_config['working_hours_start']); ?>">
                        </div>
                        <div class="form-group">
                            <label>Working Hours End</label>
                            <input type="time" name="working_hours_end" value="<?php echo htmlspecialchars($current_config['working_hours_end']); ?>">
                        </div>
                        <div class="form-group">
                            <label>Max Patients Per Day</label>
                            <input type="number" name="max_patients_per_day" value="<?php echo $current_config['max_patients_per_day']; ?>" min="1">
                        </div>
                        <div class="form-group">
                            <label>Appointment Duration (minutes)</label>
                            <input type="number" name="appointment_duration" value="<?php echo $current_config['appointment_duration']; ?>" min="5" step="5">
                        </div>
                    </div>
                </div>
                
                <!-- Communication Section -->
                <div class="config-section">
                    <h2><i class="fas fa-comments"></i> Communication Channels</h2>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="enable_sms" name="enable_sms" <?php echo $current_config['enable_sms'] ? 'checked' : ''; ?>>
                        <label for="enable_sms"><strong>Enable SMS Notifications</strong> - Send appointment reminders and health tips via SMS</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="enable_email" name="enable_email" <?php echo $current_config['enable_email'] ? 'checked' : ''; ?>>
                        <label for="enable_email"><strong>Enable Email Notifications</strong> - Send notifications via email</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="enable_whatsapp" name="enable_whatsapp" <?php echo $current_config['enable_whatsapp'] ? 'checked' : ''; ?>>
                        <label for="enable_whatsapp"><strong>Enable WhatsApp Integration</strong> - Send messages via WhatsApp</label>
                    </div>
                </div>
                
                <!-- System Settings Section -->
                <div class="config-section">
                    <h2><i class="fas fa-cog"></i> System Settings</h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>System Language</label>
                            <select name="language">
                                <option value="english" <?php echo $current_config['language'] === 'english' ? 'selected' : ''; ?>>English</option>
                                <option value="spanish" <?php echo $current_config['language'] === 'spanish' ? 'selected' : ''; ?>>Spanish</option>
                                <option value="french" <?php echo $current_config['language'] === 'french' ? 'selected' : ''; ?>>French</option>
                                <option value="portuguese" <?php echo $current_config['language'] === 'portuguese' ? 'selected' : ''; ?>>Portuguese</option>
                                <option value="swahili" <?php echo $current_config['language'] === 'swahili' ? 'selected' : ''; ?>>Swahili</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Timezone</label>
                            <select name="timezone">
                                <option value="UTC" <?php echo $current_config['timezone'] === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                                <option value="Africa/Nairobi" <?php echo $current_config['timezone'] === 'Africa/Nairobi' ? 'selected' : ''; ?>>Africa/Nairobi</option>
                                <option value="Africa/Johannesburg" <?php echo $current_config['timezone'] === 'Africa/Johannesburg' ? 'selected' : ''; ?>>Africa/Johannesburg</option>
                                <option value="Europe/London" <?php echo $current_config['timezone'] === 'Europe/London' ? 'selected' : ''; ?>>Europe/London</option>
                                <option value="America/New_York" <?php echo $current_config['timezone'] === 'America/New_York' ? 'selected' : ''; ?>>America/New_York</option>
                                <option value="Asia/Dubai" <?php echo $current_config['timezone'] === 'Asia/Dubai' ? 'selected' : ''; ?>>Asia/Dubai</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Data Retention (days)</label>
                            <input type="number" name="data_retention_days" value="<?php echo $current_config['data_retention_days']; ?>" min="90">
                            <small style="color: #666;">How long to keep archived records (default: 7 years)</small>
                        </div>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="enable_patient_portal" name="enable_patient_portal" <?php echo $current_config['enable_patient_portal'] ? 'checked' : ''; ?>>
                        <label for="enable_patient_portal"><strong>Enable Patient Portal</strong> - Allow patients to view their records</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="enable_reports" name="enable_reports" <?php echo $current_config['enable_reports'] ? 'checked' : ''; ?>>
                        <label for="enable_reports"><strong>Enable Advanced Reports</strong> - Analytics and statistics features</label>
                    </div>
                </div>
                
                <!-- Backup Settings Section -->
                <div class="config-section">
                    <h2><i class="fas fa-database"></i> Backup & Data Management</h2>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="backup_enabled" name="backup_enabled" <?php echo $current_config['backup_enabled'] ? 'checked' : ''; ?>>
                        <label for="backup_enabled"><strong>Enable Automatic Backups</strong></label>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Backup Frequency</label>
                            <select name="backup_frequency">
                                <option value="hourly" <?php echo $current_config['backup_frequency'] === 'hourly' ? 'selected' : ''; ?>>Hourly</option>
                                <option value="daily" <?php echo $current_config['backup_frequency'] === 'daily' ? 'selected' : ''; ?>>Daily</option>
                                <option value="weekly" <?php echo $current_config['backup_frequency'] === 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                                <option value="monthly" <?php echo $current_config['backup_frequency'] === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div style="text-align: right; margin-top: 30px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Configuration</button>
                    <button type="button" class="btn btn-secondary" onclick="if(confirm('Reset all settings to default? This cannot be undone.')) { document.querySelector('input[name=action]').value='reset_config'; this.form.submit(); }">
                        <i class="fas fa-redo"></i> Reset to Default
                    </button>
                </div>
            </form>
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
