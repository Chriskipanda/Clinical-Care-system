<?php
/**
 * Data Import/Export Management - Admin Panel
 * Bulk import patient data, export records, and manage data operations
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

// Handle file upload and import
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'import_data') {
        if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['import_file']['tmp_name'];
            $file_type = pathinfo($_FILES['import_file']['name'], PATHINFO_EXTENSION);
            
            if (in_array($file_type, ['csv', 'xlsx'])) {
                // Read CSV/XLSX and import
                $import_type = $_POST['import_type'] ?? 'mothers';
                $imported_count = 0;
                $errors = [];
                
                if ($file_type === 'csv') {
                    $file = fopen($file_tmp, 'r');
                    $headers = fgetcsv($file); // Skip header row
                    
                    while (($row = fgetcsv($file)) !== FALSE) {
                        if (empty(array_filter($row))) continue; // Skip empty rows
                        
                        if ($import_type === 'mothers') {
                            $first_name = $row[0] ?? '';
                            $last_name = $row[1] ?? '';
                            $phone = $row[2] ?? '';
                            $email = $row[3] ?? '';
                            $dob = $row[4] ?? '';
                            
                            if ($first_name && $last_name) {
                                $stmt = $conn->prepare("INSERT INTO mothers (first_name, last_name, phone, email, date_of_birth, is_active) VALUES (?, ?, ?, ?, ?, 1)");
                                $stmt->bind_param('sssss', $first_name, $last_name, $phone, $email, $dob);
                                if ($stmt->execute()) {
                                    $imported_count++;
                                } else {
                                    $errors[] = "Row error: $first_name $last_name";
                                }
                                $stmt->close();
                            }
                        } elseif ($import_type === 'users') {
                            $username = $row[0] ?? '';
                            $email = $row[1] ?? '';
                            $password = $row[2] ?? '';
                            $role = $row[3] ?? 'staff';
                            
                            if ($username && $email && $password) {
                                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                                $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)");
                                $stmt->bind_param('ssss', $username, $email, $hashed_password, $role);
                                if ($stmt->execute()) {
                                    $imported_count++;
                                } else {
                                    $errors[] = "User error: $username";
                                }
                                $stmt->close();
                            }
                        }
                    }
                    fclose($file);
                }
                
                if ($imported_count > 0) {
                    $message = "Successfully imported $imported_count records!";
                    $message_type = 'success';
                    if (count($errors) > 0) {
                        $message .= ' (' . count($errors) . ' errors)';
                    }
                } else {
                    $message = 'No records imported. Please check file format.';
                    $message_type = 'error';
                }
            } else {
                $message = 'Only CSV and XLSX files are supported.';
                $message_type = 'error';
            }
        }
    }
}

// Handle exports
if (isset($_GET['export'])) {
    $export_type = $_GET['export'];
    
    if ($export_type === 'mothers') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=mothers_export_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'First Name', 'Last Name', 'Phone', 'Email', 'DOB', 'Active', 'Created']);
        
        $result = $conn->query("SELECT id, first_name, last_name, phone, email, date_of_birth, is_active, created_at FROM mothers");
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;
    } elseif ($export_type === 'visits') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=visits_export_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Visit ID', 'Patient Name', 'Visit Type', 'Visit Date', 'Health Status', 'Notes']);
        
        $result = $conn->query("SELECT cv.id, CONCAT(m.first_name, ' ', m.last_name) as patient, cv.visit_type, cv.visit_date, cv.health_status, cv.notes 
                              FROM clinical_visits cv 
                              JOIN mothers m ON cv.mother_id = m.id 
                              ORDER BY cv.visit_date DESC");
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;
    } elseif ($export_type === 'users') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=users_export_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Username', 'Email', 'Role', 'Active', 'Created']);
        
        $result = $conn->query("SELECT id, username, email, role, is_active, created_at FROM users");
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;
    }
}

// Get statistics
$mother_count = $conn->query("SELECT COUNT(*) as count FROM mothers")->fetch_assoc()['count'];
$visit_count = $conn->query("SELECT COUNT(*) as count FROM clinical_visits")->fetch_assoc()['count'];
$user_count = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Import/Export - Clinical Care System</title>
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
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; margin-right: 10px; }
        .btn-primary { background: #00a8a8; color: white; }
        .btn-primary:hover { background: #008080; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-success { background: #28a745; color: white; }
        
        .upload-box { border: 2px dashed #00a8a8; padding: 30px; border-radius: 8px; text-align: center; margin: 15px 0; }
        .upload-box input[type="file"] { display: none; }
        
        .stat-card { background: linear-gradient(135deg, #00a8a8 0%, #008080 100%); color: white; padding: 20px; border-radius: 8px; text-align: center; }
        .stat-value { font-size: 32px; font-weight: bold; }
        .stat-label { font-size: 14px; opacity: 0.9; }
        
        .download-btn { display: inline-block; padding: 10px 15px; background: #00a8a8; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .download-btn:hover { background: #008080; }
        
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
            <h1><i class="fas fa-exchange-alt"></i> Data Import/Export Management</h1>
            
            <?php if ($message): ?>
                <div class="alert <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics -->
            <div class="grid-2">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $mother_count; ?></div>
                    <div class="stat-label">Total Patients (Mothers)</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $visit_count; ?></div>
                    <div class="stat-label">Total Clinical Visits</div>
                </div>
            </div>
            
            <!-- Import Section -->
            <div class="grid-2">
                <div class="section">
                    <h2><i class="fas fa-upload"></i> Import Data</h2>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="import_data">
                        
                        <div class="form-group">
                            <label>Import Type *</label>
                            <select name="import_type" required>
                                <option value="mothers">Patient Records (Mothers)</option>
                                <option value="users">User Accounts</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>CSV File *</label>
                            <div class="upload-box" onclick="document.getElementById('fileInput').click()">
                                <i class="fas fa-cloud-upload-alt" style="font-size: 36px; color: #00a8a8; margin-bottom: 10px;"></i><br>
                                <strong>Click to upload or drag & drop</strong><br>
                                <small>CSV format (Max 5MB)</small>
                                <input type="file" id="fileInput" name="import_file" accept=".csv" required>
                            </div>
                            <small style="color: #666;">
                                <strong>Mothers CSV Format:</strong> First Name, Last Name, Phone, Email, DOB (YYYY-MM-DD)<br>
                                <strong>Users CSV Format:</strong> Username, Email, Password, Role (admin/staff/nurse/doctor)
                            </small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> Import Data</button>
                    </form>
                </div>
                
                <!-- Export Section -->
                <div class="section">
                    <h2><i class="fas fa-download"></i> Export Data</h2>
                    <p style="margin-bottom: 20px; color: #666;">Download your data as CSV files for backup or external analysis:</p>
                    
                    <div style="display: grid; grid-template-columns: 1fr; gap: 10px;">
                        <a href="?export=mothers" class="download-btn" style="text-align: center;">
                            <i class="fas fa-users"></i> Export Patients
                        </a>
                        <a href="?export=visits" class="download-btn" style="text-align: center;">
                            <i class="fas fa-calendar"></i> Export Visits
                        </a>
                        <a href="?export=users" class="download-btn" style="text-align: center;">
                            <i class="fas fa-user-tie"></i> Export Users
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Data Maintenance -->
            <div class="section">
                <h2><i class="fas fa-tools"></i> Data Maintenance</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div style="background: #f9f9f9; padding: 15px; border-radius: 5px;">
                        <strong><i class="fas fa-database"></i> Database Size</strong><br>
                        <small>Total records can be managed through export/import</small>
                    </div>
                    <div style="background: #f9f9f9; padding: 15px; border-radius: 5px;">
                        <strong><i class="fas fa-shield-alt"></i> Data Privacy</strong><br>
                        <small>All exported data is for authorized admin use only</small>
                    </div>
                    <div style="background: #f9f9f9; padding: 15px; border-radius: 5px;">
                        <strong><i class="fas fa-sync"></i> Backup Frequency</strong><br>
                        <small>Configure in System Settings for automatic backups</small>
                    </div>
                </div>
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
        
        // Drag & drop upload
        const uploadBox = document.querySelector('.upload-box');
        uploadBox.addEventListener('dragover', e => {
            e.preventDefault();
            uploadBox.style.backgroundColor = '#e8f4f8';
        });
        uploadBox.addEventListener('dragleave', () => {
            uploadBox.style.backgroundColor = 'transparent';
        });
        uploadBox.addEventListener('drop', e => {
            e.preventDefault();
            document.getElementById('fileInput').files = e.dataTransfer.files;
            uploadBox.style.backgroundColor = 'transparent';
        });
    </script>
</body>
</html>
