<?php
/**
 * User Management Page (Admin Only)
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

// Handle user actions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_user') {
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'staff';
            $phone = trim($_POST['phone'] ?? '');
            $full_name = trim($_POST['full_name'] ?? '');

            if ($username && $email && $password) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, is_active, phone, full_name, created_at) VALUES (?, ?, ?, ?, 1, ?, ?, NOW())");
                if ($stmt) {
                    $stmt->bind_param('ssssss', $username, $email, $hashed_password, $role, $phone, $full_name);
                    if ($stmt->execute()) {
                        $new_user_id = $conn->insert_id;
                        $message = 'User added successfully! User ID: ' . $new_user_id . ' - You can now send credentials via SMS or Email.';
                        $message_type = 'success';
                        $_POST['send_credentials_user_id'] = $new_user_id;
                        $_POST['send_credentials_username'] = $username;
                        $_POST['send_credentials_email'] = $email;
                    } else {
                        $message = 'Error adding user. Username may already exist.';
                        $message_type = 'error';
                    }
                    $stmt->close();
                }
            } else {
                $message = 'Please fill in all fields.';
                $message_type = 'error';
            }
        } elseif ($_POST['action'] === 'delete_user') {
            $user_id = intval($_POST['user_id'] ?? 0);
            if ($user_id > 0 && $user_id != $_SESSION['user_id']) {
                $stmt = $conn->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param('i', $user_id);
                    if ($stmt->execute()) {
                        $message = 'User deactivated successfully!';
                        $message_type = 'success';
                    } else {
                        $message = 'Error deactivating user.';
                        $message_type = 'error';
                    }
                    $stmt->close();
                }
            } else {
                $message = 'Cannot delete your own account.';
                $message_type = 'error';
            }
        } elseif ($_POST['action'] === 'update_role') {
            $user_id = intval($_POST['user_id'] ?? 0);
            $role = $_POST['role'] ?? 'staff';
            if ($user_id > 0 && $user_id != $_SESSION['user_id']) {
                $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param('si', $role, $user_id);
                    if ($stmt->execute()) {
                        $message = 'User role updated successfully!';
                        $message_type = 'success';
                    } else {
                        $message = 'Error updating user role.';
                        $message_type = 'error';
                    }
                    $stmt->close();
                }
            } else {
                $message = 'Cannot modify your own role.';
                $message_type = 'error';
            }
        }
    }
}

// Get all users
$users = $conn->query("SELECT id, username, email, phone, full_name, role, is_active, created_at FROM users ORDER BY created_at DESC");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Clinical Care System</title>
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
        
        .container { max-width: 1200px; margin: 0 auto; padding: 30px; margin-top: 80px; }
        h1 { margin-bottom: 30px; color: #333; }
        
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .alert.success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .alert.error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        
        .form-section { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .form-section h2 { margin-bottom: 20px; color: #00a8a8; font-size: 18px; }
        
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 5px; font-weight: 600; color: #333; }
        .form-group input, .form-group select { padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #00a8a8; box-shadow: 0 0 5px rgba(0, 168, 168, 0.3); }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; }
        .btn-primary { background: #00a8a8; color: white; }
        .btn-primary:hover { background: #008080; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
        
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        th { background: #f9f9f9; padding: 15px; text-align: left; font-weight: 600; color: #333; border-bottom: 2px solid #00a8a8; }
        td { padding: 15px; border-bottom: 1px solid #eee; }
        tr:hover { background: #f9f9f9; }
        
        .badge { display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge.admin { background: #cfe2ff; color: #084298; }
        .badge.staff { background: #d1e7dd; color: #0a3622; }
        .badge.active { background: #d1e7dd; color: #0a3622; }
        .badge.inactive { background: #f8d7da; color: #721c24; }
        
        .actions { display: flex; gap: 10px; }
        .actions form { display: inline; }
        
        .btn-sm { padding: 8px 12px; font-size: 12px; }
        .btn-info { background: #17a2b8; color: white; }
        .btn-info:hover { background: #138496; }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.4);
        }
        
        .modal.show {
            display: block;
        }
        
        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 30px;
            border: 1px solid #888;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
        }
        
        .modal-header h2 {
            margin: 0;
            color: #00a8a8;
        }
        
        .close-btn {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
        }
        
        .close-btn:hover {
            color: #000;
        }
        
        .modal-body {
            margin-bottom: 20px;
        }
        
        .modal-body p {
            margin: 10px 0;
            color: #666;
            font-size: 14px;
        }
        
        .modal-body .info-box {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #00a8a8;
        }
        
        .method-options {
            display: flex;
            gap: 15px;
            margin: 20px 0;
        }
        
        .method-option {
            flex: 1;
        }
        
        .method-option input[type="radio"] {
            display: none;
        }
        
        .method-option label {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .method-option input[type="radio"]:checked + label {
            background: #00a8a8;
            color: white;
            border-color: #00a8a8;
        }
        
        .modal-footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        @media (max-width: 768px) {
            .container { margin-top: 0; padding: 20px; }
            .form-row { grid-template-columns: 1fr; }
            .actions { flex-direction: column; }
            .actions form { width: 100%; }
            .actions button { width: 100%; }
            table { font-size: 14px; }
            th, td { padding: 10px; }
            .modal-content { width: 95%; margin: 20% auto; }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-users-cog"></i> Manage Users</h1>
            
            <?php if ($message): ?>
                <div class="alert <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Add New User Form -->
            <div class="form-section">
                <h2><i class="fas fa-user-plus"></i> Add New User</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="add_user">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="full_name" required>
                        </div>
                        <div class="form-group">
                            <label>Username *</label>
                            <input type="text" name="username" required>
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" placeholder="e.g., +254712345678">
                        </div>
                        <div class="form-group">
                            <label>Password *</label>
                            <input type="password" name="password" required>
                        </div>
                        <div class="form-group">
                            <label>Role *</label>
                            <select name="role" required>
                                <option value="staff">Staff</option>
                                <option value="nurse">Nurse</option>
                                <option value="doctor">Doctor</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add User</button>
                </form>
            </div>
            
            <!-- Users Table -->
            <div class="form-section">
                <h2><i class="fas fa-list"></i> All Users</h2>
                <?php if ($users && $users->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Full Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($user = $users->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['full_name'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['phone'] ?? '-'); ?></td>
                                    <td>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="update_role">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <select name="role" onchange="this.form.submit()" style="padding: 5px 10px; border-radius: 5px; border: 1px solid #ddd;">
                                                    <option value="staff" <?php echo $user['role'] === 'staff' ? 'selected' : ''; ?>>Staff</option>
                                                    <option value="nurse" <?php echo $user['role'] === 'nurse' ? 'selected' : ''; ?>>Nurse</option>
                                                    <option value="doctor" <?php echo $user['role'] === 'doctor' ? 'selected' : ''; ?>>Doctor</option>
                                                    <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                </select>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge <?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                            <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="actions">
                                            <button type="button" class="btn btn-sm btn-info" onclick="openCredentialsModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>', '<?php echo htmlspecialchars($user['email']); ?>')">
                                                <i class="fas fa-key"></i> Send Credentials
                                            </button>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <form method="POST" onsubmit="return confirm('Are you sure you want to deactivate this user?');" style="display: inline;">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-ban"></i> Deactivate</button>
                                                </form>
                                            <?php else: ?>
                                                <span style="color: #666;">Your account</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; color: #666;">No users found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Credentials Modal -->
    <div id="credentialsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-envelope"></i> Send Credentials</h2>
                <button class="close-btn" onclick="closeCredentialsModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p><strong>Username:</strong> <span id="modalUsername"></span></p>
                <p><strong>Email:</strong> <span id="modalEmail"></span></p>
                
                <p style="margin-top: 20px; font-weight: 600;">Select delivery method:</p>
                <div class="method-options">
                    <div class="method-option">
                        <input type="radio" id="methodSMS" name="deliveryMethod" value="sms" checked>
                        <label for="methodSMS">
                            <i class="fas fa-sms"></i> SMS
                        </label>
                    </div>
                    <div class="method-option">
                        <input type="radio" id="methodEmail" name="deliveryMethod" value="email">
                        <label for="methodEmail">
                            <i class="fas fa-envelope"></i> Email
                        </label>
                    </div>
                    <div class="method-option">
                        <input type="radio" id="methodBoth" name="deliveryMethod" value="both">
                        <label for="methodBoth">
                            <i class="fas fa-check-double"></i> Both
                        </label>
                    </div>
                </div>
                
                <div class="info-box">
                    <p><strong>⚠️ Note:</strong> The user's temporary password will be sent via the selected method. They should change it upon first login.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeCredentialsModal()">Cancel</button>
                <button class="btn btn-primary" id="sendCredentialsBtn" onclick="sendCredentials()">Send Credentials</button>
            </div>
        </div>
    </div>
    
    <script>
        const sidebarToggle = document.getElementById('sidebar-toggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        const mainContent = document.getElementById('main-content');
        
        let sidebarOpen = true;
        let currentUserId = null;
        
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
        
        // Credentials Modal Functions
        function openCredentialsModal(userId, username, email) {
            currentUserId = userId;
            document.getElementById('modalUsername').textContent = username;
            document.getElementById('modalEmail').textContent = email;
            document.getElementById('credentialsModal').classList.add('show');
            document.getElementById('methodSMS').checked = true;
        }
        
        function closeCredentialsModal() {
            document.getElementById('credentialsModal').classList.remove('show');
            currentUserId = null;
        }
        
        async function sendCredentials() {
            if (!currentUserId) {
                alert('No user selected');
                return;
            }
            
            const method = document.querySelector('input[name="deliveryMethod"]:checked').value;
            const sendBtn = document.getElementById('sendCredentialsBtn');
            const originalText = sendBtn.innerHTML;
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            
            try {
                const response = await fetch('/clinical%20care%20system/api/auth/send-credentials.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        user_id: currentUserId,
                        method: method
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('Credentials sent successfully via ' + method + '!');
                    closeCredentialsModal();
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Failed to send credentials'));
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error sending credentials: ' + error.message);
            } finally {
                sendBtn.disabled = false;
                sendBtn.innerHTML = originalText;
            }
        }
        
        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('credentialsModal');
            if (event.target === modal) {
                closeCredentialsModal();
            }
        }
    </script>
</body>
</html>
