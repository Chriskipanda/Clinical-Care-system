<?php
/**
 * SMS Templates Management - Admin Panel
 * Create, edit, and manage SMS notification templates for the system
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

// Create templates table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS sms_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    category VARCHAR(100),
    template_text TEXT NOT NULL,
    variables TEXT,
    is_active BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Handle template actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'save_template') {
            $name = trim($_POST['name'] ?? '');
            $category = $_POST['category'] ?? 'other';
            $template_text = trim($_POST['template_text'] ?? '');
            $template_id = isset($_POST['template_id']) ? intval($_POST['template_id']) : 0;

            if ($name && $template_text) {
                if ($template_id > 0) {
                    // Update existing
                    $stmt = $conn->prepare("UPDATE sms_templates SET name=?, category=?, template_text=? WHERE id=?");
                    $stmt->bind_param('sssi', $name, $category, $template_text, $template_id);
                    if ($stmt->execute()) {
                        $message = 'Template updated successfully!';
                        $message_type = 'success';
                    } else {
                        $message = 'Error updating template.';
                        $message_type = 'error';
                    }
                    $stmt->close();
                } else {
                    // Create new
                    $stmt = $conn->prepare("INSERT INTO sms_templates (name, category, template_text) VALUES (?, ?, ?)");
                    $stmt->bind_param('sss', $name, $category, $template_text);
                    if ($stmt->execute()) {
                        $message = 'Template created successfully!';
                        $message_type = 'success';
                    } else {
                        $message = 'Error creating template. Name might already exist.';
                        $message_type = 'error';
                    }
                    $stmt->close();
                }
            } else {
                $message = 'Please fill in all fields.';
                $message_type = 'error';
            }
        } elseif ($_POST['action'] === 'delete_template') {
            $template_id = intval($_POST['template_id'] ?? 0);
            if ($template_id > 0) {
                $stmt = $conn->prepare("DELETE FROM sms_templates WHERE id = ?");
                $stmt->bind_param('i', $template_id);
                if ($stmt->execute()) {
                    $message = 'Template deleted successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Error deleting template.';
                    $message_type = 'error';
                }
                $stmt->close();
            }
        } elseif ($_POST['action'] === 'toggle_active') {
            $template_id = intval($_POST['template_id'] ?? 0);
            if ($template_id > 0) {
                $stmt = $conn->prepare("UPDATE sms_templates SET is_active = NOT is_active WHERE id = ?");
                $stmt->bind_param('i', $template_id);
                if ($stmt->execute()) {
                    $message = 'Template status updated!';
                    $message_type = 'success';
                }
                $stmt->close();
            }
        }
    }
}

// Get all templates
$templates = $conn->query("SELECT * FROM sms_templates ORDER BY category, name");

// Get template for editing if specified
$edit_template = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $result = $conn->query("SELECT * FROM sms_templates WHERE id = $edit_id");
    $edit_template = $result->fetch_assoc();
}

// Default SMS templates
$default_templates = [
    ['name' => 'Appointment Reminder', 'category' => 'appointment', 'text' => 'Hello {PATIENT_NAME}, reminder: You have an appointment on {APPOINTMENT_DATE} at {APPOINTMENT_TIME}. Please confirm your attendance by replying YES or NO.'],
    ['name' => 'Appointment Confirmed', 'category' => 'appointment', 'text' => 'Hello {PATIENT_NAME}, your appointment is confirmed for {APPOINTMENT_DATE} at {APPOINTMENT_TIME}. Thank you!'],
    ['name' => '2 Week Check-up Due', 'category' => 'visit', 'text' => 'Hi {PATIENT_NAME}, it\'s time for your 2-week postpartum check-up. Please call us to schedule. {CLINIC_PHONE}'],
    ['name' => '6 Week Check-up Due', 'category' => 'visit', 'text' => 'Hi {PATIENT_NAME}, it\'s time for your 6-week postpartum check-up. Please contact us at {CLINIC_PHONE} to schedule.'],
    ['name' => 'Health Tip - Breastfeeding', 'category' => 'health_tip', 'text' => 'Health Tip: Ensure proper latch when breastfeeding for baby\'s health and your comfort. Contact your midwife if you have concerns.'],
    ['name' => 'Health Tip - Rest', 'category' => 'health_tip', 'text' => 'Health Tip: Get adequate sleep and rest during recovery. Sleep when your baby sleeps to help your body heal.'],
    ['name' => 'Health Tip - Nutrition', 'category' => 'health_tip', 'text' => 'Health Tip: Eat healthy foods to support milk production and healing. Stay hydrated throughout the day.'],
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Templates - Clinical Care System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        
        #main-content { margin-left: 200px; padding: 0; transition: margin-left 0.3s ease; }
        #main-content.expanded { margin-left: 0; }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 30px; margin-top: 80px; }
        h1 { margin-bottom: 30px; color: #333; }
        h2 { color: #00a8a8; margin: 20px 0 15px 0; font-size: 18px; border-bottom: 2px solid #00a8a8; padding-bottom: 10px; }
        
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .alert.success { background: #d4edda; color: #155724; }
        .alert.error { background: #f8d7da; color: #721c24; }
        
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; }
        
        .section { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #00a8a8;
            box-shadow: 0 0 5px rgba(0, 168, 168, 0.3);
        }
        .form-group textarea { min-height: 100px; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; }
        .btn-primary { background: #00a8a8; color: white; }
        .btn-primary:hover { background: #008080; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f9f9f9; padding: 12px; text-align: left; font-weight: 600; border-bottom: 2px solid #00a8a8; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        tr:hover { background: #f9f9f9; }
        
        .badge { display: inline-block; padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: 600; }
        .badge.active { background: #d4edda; color: #155724; }
        .badge.inactive { background: #f8d7da; color: #721c24; }
        .badge.category { background: #cfe2ff; color: #084298; }
        
        .variable-hint { background: #e8f4f8; border-left: 4px solid #00a8a8; padding: 12px; border-radius: 5px; margin-top: 10px; font-size: 13px; }
        .variable-hint strong { color: #00a8a8; }
        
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
            <h1><i class="fas fa-comment-dots"></i> SMS Templates Management</h1>
            
            <?php if ($message): ?>
                <div class="alert <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="grid-2">
                <!-- Template Editor -->
                <div class="section">
                    <h2><?php echo $edit_template ? 'Edit Template' : 'Create New Template'; ?></h2>
                    <form method="POST">
                        <input type="hidden" name="action" value="save_template">
                        <?php if ($edit_template): ?>
                            <input type="hidden" name="template_id" value="<?php echo $edit_template['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label>Template Name *</label>
                            <input type="text" name="name" value="<?php echo $edit_template ? htmlspecialchars($edit_template['name']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category" required>
                                <option value="appointment" <?php echo $edit_template && $edit_template['category'] === 'appointment' ? 'selected' : ''; ?>>Appointment Reminders</option>
                                <option value="visit" <?php echo $edit_template && $edit_template['category'] === 'visit' ? 'selected' : ''; ?>>Visit Schedules</option>
                                <option value="health_tip" <?php echo $edit_template && $edit_template['category'] === 'health_tip' ? 'selected' : ''; ?>>Health Tips</option>
                                <option value="alert" <?php echo $edit_template && $edit_template['category'] === 'alert' ? 'selected' : ''; ?>>Alerts</option>
                                <option value="other" <?php echo $edit_template && $edit_template['category'] === 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Template Message *</label>
                            <textarea name="template_text" required><?php echo $edit_template ? htmlspecialchars($edit_template['template_text']) : ''; ?></textarea>
                            
                            <div class="variable-hint">
                                <strong><i class="fas fa-info-circle"></i> Available Variables:</strong><br>
                                {PATIENT_NAME}, {APPOINTMENT_DATE}, {APPOINTMENT_TIME}, {CLINIC_NAME}, {CLINIC_PHONE}, {DOCTOR_NAME}, {VISIT_TYPE}
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 10px;">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Template</button>
                            <?php if ($edit_template): ?>
                                <a href="?edit=" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
                <!-- Default Templates -->
                <div class="section">
                    <h2><i class="fas fa-list"></i> Default Templates</h2>
                    <p style="margin-bottom: 15px; color: #666;">Click to use a default template as a starting point:</p>
                    <?php foreach ($default_templates as $template): ?>
                        <div style="background: #f9f9f9; padding: 12px; border-radius: 5px; margin-bottom: 10px; cursor: pointer;" onclick="
                            document.querySelector('input[name=name]').value = '<?php echo addslashes($template['name']); ?>';
                            document.querySelector('select[name=category]').value = '<?php echo $template['category']; ?>';
                            document.querySelector('textarea[name=template_text]').value = '<?php echo addslashes($template['text']); ?>';
                            document.querySelector('input[name=template_id]').value = '';
                            window.scrollTo(0, 0);
                        ">
                            <strong><?php echo $template['name']; ?></strong><br>
                            <small style="color: #666;"><?php echo substr($template['text'], 0, 100) . '...'; ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Templates List -->
            <div class="section">
                <h2><i class="fas fa-database"></i> Your Templates</h2>
                <?php if ($templates && $templates->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Template Name</th>
                                <th>Category</th>
                                <th>Preview</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($template = $templates->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($template['name']); ?></strong></td>
                                    <td><span class="badge category"><?php echo ucwords(str_replace('_', ' ', $template['category'])); ?></span></td>
                                    <td><small><?php echo substr(htmlspecialchars($template['template_text']), 0, 60) . '...'; ?></small></td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="toggle_active">
                                            <input type="hidden" name="template_id" value="<?php echo $template['id']; ?>">
                                            <span class="badge <?php echo $template['is_active'] ? 'active' : 'inactive'; ?>">
                                                <?php echo $template['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                            <button type="submit" style="background: none; border: none; cursor: pointer; color: #00a8a8; text-decoration: underline; padding: 0; margin-left: 5px;">Toggle</button>
                                        </form>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $template['id']; ?>" class="btn btn-secondary" style="font-size: 12px;"><i class="fas fa-edit"></i> Edit</a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this template?');">
                                            <input type="hidden" name="action" value="delete_template">
                                            <input type="hidden" name="template_id" value="<?php echo $template['id']; ?>">
                                            <button type="submit" class="btn btn-danger" style="font-size: 12px;"><i class="fas fa-trash"></i> Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; color: #666;">No templates created yet. Create one using the form on the left.</p>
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
