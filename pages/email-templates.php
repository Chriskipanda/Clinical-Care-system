<?php
/**
 * Email Templates Management - Admin Panel
 * Manage email notifications with templates, categories, and variables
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

// Create email_templates table if not exists
$table_query = "CREATE TABLE IF NOT EXISTS email_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    subject VARCHAR(255) NOT NULL,
    category VARCHAR(100),
    template_text LONGTEXT NOT NULL,
    html_template LONGTEXT,
    variables TEXT,
    is_active BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($table_query);

// Default email templates
$default_templates = [
    [
        'name' => 'Appointment Reminder',
        'subject' => 'Reminder: Your Appointment on {APPOINTMENT_DATE}',
        'category' => 'appointment',
        'template' => 'Dear {PATIENT_NAME},\n\nThis is a reminder about your upcoming appointment at {CLINIC_NAME}.\n\nDate: {APPOINTMENT_DATE}\nTime: {APPOINTMENT_TIME}\n\nPlease arrive 10 minutes early.\n\nFor questions, contact: {CLINIC_PHONE}\n\nBest regards,\n{CLINIC_NAME} Team',
        'variables' => '{PATIENT_NAME}, {APPOINTMENT_DATE}, {APPOINTMENT_TIME}, {CLINIC_NAME}, {CLINIC_PHONE}'
    ],
    [
        'name' => 'Appointment Confirmation',
        'subject' => 'Appointment Confirmed - {APPOINTMENT_DATE}',
        'category' => 'appointment',
        'template' => 'Dear {PATIENT_NAME},\n\nYour appointment has been confirmed.\n\nDate: {APPOINTMENT_DATE}\nTime: {APPOINTMENT_TIME}\nDoctor: {DOCTOR_NAME}\n\nClinic: {CLINIC_NAME}\nPhone: {CLINIC_PHONE}\n\nIf you need to reschedule, please call us.\n\nThank you!',
        'variables' => '{PATIENT_NAME}, {APPOINTMENT_DATE}, {APPOINTMENT_TIME}, {DOCTOR_NAME}, {CLINIC_NAME}, {CLINIC_PHONE}'
    ],
    [
        'name' => 'Visit Summary',
        'subject' => 'Your Visit Summary - {VISIT_DATE}',
        'category' => 'visit',
        'template' => 'Dear {PATIENT_NAME},\n\nThank you for visiting us on {VISIT_DATE}.\n\nVisit Type: {VISIT_TYPE}\nHealth Status: {HEALTH_STATUS}\nDoctor: {DOCTOR_NAME}\n\nPlease follow the prescribed medications and return for follow-up as advised.\n\nFor any concerns, contact: {CLINIC_PHONE}\n\nBest wishes,\n{CLINIC_NAME}',
        'variables' => '{PATIENT_NAME}, {VISIT_DATE}, {VISIT_TYPE}, {HEALTH_STATUS}, {DOCTOR_NAME}, {CLINIC_NAME}, {CLINIC_PHONE}'
    ],
    [
        'name' => 'Health Tip Weekly',
        'subject' => 'Health Tip: {HEALTH_TIP_TITLE}',
        'category' => 'health_tip',
        'template' => 'Dear {PATIENT_NAME},\n\nThis week\'s health tip:\n\n{HEALTH_TIP_CONTENT}\n\nStay healthy!\n\n{CLINIC_NAME}\nPhone: {CLINIC_PHONE}',
        'variables' => '{PATIENT_NAME}, {HEALTH_TIP_TITLE}, {HEALTH_TIP_CONTENT}, {CLINIC_NAME}, {CLINIC_PHONE}'
    ],
    [
        'name' => 'Password Reset',
        'subject' => 'Reset Your Password',
        'category' => 'account',
        'template' => 'Dear {USER_NAME},\n\nClick the link below to reset your password:\n\n{RESET_LINK}\n\nThis link expires in 24 hours.\n\nIf you didn\'t request this, please ignore this email.\n\nRegards,\n{CLINIC_NAME}',
        'variables' => '{USER_NAME}, {RESET_LINK}, {CLINIC_NAME}'
    ],
    [
        'name' => 'Account Notification',
        'subject' => 'Important: {NOTIFICATION_TYPE}',
        'category' => 'account',
        'template' => 'Dear {USER_NAME},\n\n{NOTIFICATION_MESSAGE}\n\nIf you have questions, please contact support at {CLINIC_PHONE}.\n\nThank you,\n{CLINIC_NAME} Team',
        'variables' => '{USER_NAME}, {NOTIFICATION_TYPE}, {NOTIFICATION_MESSAGE}, {CLINIC_PHONE}, {CLINIC_NAME}'
    ],
    [
        'name' => 'Prescription Ready',
        'subject' => 'Your Prescription is Ready - {CLINIC_NAME}',
        'category' => 'alert',
        'template' => 'Dear {PATIENT_NAME},\n\nYour prescription is ready for pickup.\n\nPrescription ID: {PRESCRIPTION_ID}\nReady since: {READY_DATE}\nPickup location: {CLINIC_ADDRESS}\n\nPlease bring a valid ID when picking up.\n\nFor details: {CLINIC_PHONE}\n\nThank you,\n{CLINIC_NAME}',
        'variables' => '{PATIENT_NAME}, {PRESCRIPTION_ID}, {READY_DATE}, {CLINIC_ADDRESS}, {CLINIC_PHONE}, {CLINIC_NAME}'
    ]
];

// Load defaults
if (isset($_POST['action']) && $_POST['action'] === 'load_defaults') {
    foreach ($default_templates as $template) {
        $check = $conn->query("SELECT id FROM email_templates WHERE name='{$template['name']}'");
        if ($check->num_rows == 0) {
            $stmt = $conn->prepare("INSERT INTO email_templates (name, subject, category, template_text, variables, is_active) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->bind_param('sssss', $template['name'], $template['subject'], $template['category'], $template['template'], $template['variables']);
            $stmt->execute();
            $stmt->close();
        }
    }
    $message = 'Default templates loaded successfully!';
    $message_type = 'success';
}

// Add/Update template
if (isset($_POST['action']) && $_POST['action'] === 'save_template') {
    $id = $_POST['id'] ?? null;
    $name = $_POST['name'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $category = $_POST['category'] ?? 'other';
    $template = $_POST['template'] ?? '';
    $variables = $_POST['variables'] ?? '';
    
    if ($name && $subject && $template) {
        if ($id) {
            $stmt = $conn->prepare("UPDATE email_templates SET name=?, subject=?, category=?, template_text=?, variables=?, updated_at=NOW() WHERE id=?");
            $stmt->bind_param('sssssi', $name, $subject, $category, $template, $variables, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO email_templates (name, subject, category, template_text, variables, is_active) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->bind_param('sssss', $name, $subject, $category, $template, $variables);
        }
        
        if ($stmt->execute()) {
            $message = $id ? 'Template updated successfully!' : 'Template created successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error saving template: ' . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}

// Toggle active status
if (isset($_GET['toggle'])) {
    $template_id = (int)$_GET['toggle'];
    $result = $conn->query("SELECT is_active FROM email_templates WHERE id=$template_id");
    $template = $result->fetch_assoc();
    $new_status = !$template['is_active'];
    
    $stmt = $conn->prepare("UPDATE email_templates SET is_active=? WHERE id=?");
    $stmt->bind_param('ii', $new_status, $template_id);
    $stmt->execute();
    $stmt->close();
    
    header('Location: email-templates.php');
    exit;
}

// Delete template
if (isset($_GET['delete'])) {
    $template_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM email_templates WHERE id=?");
    $stmt->bind_param('i', $template_id);
    $stmt->execute();
    $stmt->close();
    
    $message = 'Template deleted successfully!';
    $message_type = 'success';
}

// Get templates
$templates = $conn->query("SELECT * FROM email_templates ORDER BY category, name");
$edit_id = $_GET['edit'] ?? null;
$edit_template = null;

if ($edit_id) {
    $result = $conn->query("SELECT * FROM email_templates WHERE id=$edit_id");
    $edit_template = $result->fetch_assoc();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Templates Management - Clinical Care System</title>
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
        
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; }
        
        .section { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-family: inherit; }
        .form-group textarea { min-height: 150px; resize: vertical; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; margin-right: 10px; }
        .btn-primary { background: #00a8a8; color: white; }
        .btn-primary:hover { background: #008080; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-small { padding: 5px 10px; font-size: 12px; }
        
        .template-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .template-table th { background: #f0f0f0; padding: 12px; text-align: left; font-weight: 600; }
        .template-table td { padding: 12px; border-bottom: 1px solid #ddd; }
        .template-table tr:hover { background: #f9f9f9; }
        
        .badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        
        .var-list { background: #f9f9f9; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .var-list small { display: block; margin: 5px 0; font-family: monospace; }
        
        @media (max-width: 768px) {
            #main-content { margin-left: 0; }
            .container { margin-top: 0; padding: 20px; }
            .grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-envelope"></i> Email Templates Management</h1>
            
            <?php if ($message): ?>
                <div class="alert <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="grid-2">
                <!-- Editor -->
                <div class="section">
                    <h2><?php echo $edit_template ? 'Edit Template' : 'Create New Template'; ?></h2>
                    <form method="POST">
                        <input type="hidden" name="action" value="save_template">
                        <?php if ($edit_template): ?>
                            <input type="hidden" name="id" value="<?php echo $edit_template['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label>Template Name *</label>
                            <input type="text" name="name" placeholder="e.g., Appointment Reminder" value="<?php echo $edit_template ? htmlspecialchars($edit_template['name']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Email Subject *</label>
                            <input type="text" name="subject" placeholder="e.g., Reminder: Your Appointment" value="<?php echo $edit_template ? htmlspecialchars($edit_template['subject']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category" required>
                                <option value="appointment" <?php echo $edit_template && $edit_template['category'] == 'appointment' ? 'selected' : ''; ?>>Appointment</option>
                                <option value="visit" <?php echo $edit_template && $edit_template['category'] == 'visit' ? 'selected' : ''; ?>>Visit</option>
                                <option value="health_tip" <?php echo $edit_template && $edit_template['category'] == 'health_tip' ? 'selected' : ''; ?>>Health Tip</option>
                                <option value="account" <?php echo $edit_template && $edit_template['category'] == 'account' ? 'selected' : ''; ?>>Account</option>
                                <option value="alert" <?php echo $edit_template && $edit_template['category'] == 'alert' ? 'selected' : ''; ?>>Alert</option>
                                <option value="other" <?php echo $edit_template && $edit_template['category'] == 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Email Body (Plain Text) *</label>
                            <textarea name="template" placeholder="Enter email body. Use variables like {PATIENT_NAME}, {APPOINTMENT_DATE}" required><?php echo $edit_template ? htmlspecialchars($edit_template['template_text']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Available Variables (comma-separated)</label>
                            <input type="text" name="variables" placeholder="{PATIENT_NAME}, {APPOINTMENT_DATE}, etc." value="<?php echo $edit_template ? htmlspecialchars($edit_template['variables']) : ''; ?>">
                        </div>
                        
                        <div style="display: flex; gap: 10px;">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Template</button>
                            <?php if ($edit_template): ?>
                                <a href="email-templates.php" class="btn btn-secondary">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
                <!-- Quick Actions -->
                <div class="section">
                    <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                    
                    <form method="POST" style="margin-bottom: 20px;">
                        <input type="hidden" name="action" value="load_defaults">
                        <button type="submit" class="btn btn-primary" style="width: 100%;"><i class="fas fa-download"></i> Load Default Templates</button>
                    </form>
                    
                    <div style="background: #f9f9f9; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                        <h3 style="color: #333; margin-bottom: 10px;"><i class="fas fa-info-circle"></i> Available Variables</h3>
                        <div class="var-list">
                            <strong>Patient Info:</strong><br>
                            <small>{PATIENT_NAME}, {PATIENT_EMAIL}, {PATIENT_PHONE}</small>
                        </div>
                        <div class="var-list">
                            <strong>Appointment:</strong><br>
                            <small>{APPOINTMENT_DATE}, {APPOINTMENT_TIME}, {APPOINTMENT_TYPE}</small>
                        </div>
                        <div class="var-list">
                            <strong>Visit:</strong><br>
                            <small>{VISIT_DATE}, {VISIT_TYPE}, {HEALTH_STATUS}, {DOCTOR_NAME}</small>
                        </div>
                        <div class="var-list">
                            <strong>Clinic:</strong><br>
                            <small>{CLINIC_NAME}, {CLINIC_PHONE}, {CLINIC_ADDRESS}</small>
                        </div>
                    </div>
                    
                    <div style="background: #e8f4f8; padding: 15px; border-radius: 5px;">
                        <strong><i class="fas fa-shield-alt"></i> Tip:</strong><br>
                        <small>Use descriptive template names and include the purpose in the subject line. Variables will be automatically replaced when sending emails.</small>
                    </div>
                </div>
            </div>
            
            <!-- Templates List -->
            <div class="section">
                <h2><i class="fas fa-list"></i> Email Templates Library</h2>
                <table class="template-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Subject</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $templates->data_seek(0);
                        while ($template = $templates->fetch_assoc()):
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($template['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars(substr($template['subject'], 0, 50)); ?>...</td>
                            <td><span class="badge" style="background: #e8f4f8; color: #00a8a8;"><?php echo ucfirst($template['category']); ?></span></td>
                            <td>
                                <?php echo $template['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>'; ?>
                            </td>
                            <td>
                                <a href="?edit=<?php echo $template['id']; ?>" class="btn btn-primary btn-small"><i class="fas fa-edit"></i></a>
                                <a href="?toggle=<?php echo $template['id']; ?>" class="btn btn-secondary btn-small"><i class="fas fa-<?php echo $template['is_active'] ? 'eye-slash' : 'eye'; ?>"></i></a>
                                <a href="?delete=<?php echo $template['id']; ?>" class="btn btn-secondary btn-small" onclick="return confirm('Delete this template?');"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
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
