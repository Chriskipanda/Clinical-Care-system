<?php
/**
 * Health Tips Management - Admin Panel
 * Create and manage customizable health education content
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

// Create health_tips table if not exists
$table_query = "CREATE TABLE IF NOT EXISTS health_tips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    category VARCHAR(100),
    content LONGTEXT NOT NULL,
    image_url VARCHAR(255),
    source VARCHAR(255),
    target_audience VARCHAR(100),
    frequency VARCHAR(50),
    is_active BOOLEAN DEFAULT 1,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($table_query);

// Add/Update health tip
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_tip') {
    $id = $_POST['id'] ?? null;
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $source = trim($_POST['source'] ?? '');
    $target_audience = trim($_POST['target_audience'] ?? '');
    $frequency = trim($_POST['frequency'] ?? 'weekly');
    
    if ($title && $content) {
        $user_id = $auth->getUserId();
        
        if ($id) {
            $stmt = $conn->prepare("UPDATE health_tips SET title=?, category=?, content=?, source=?, target_audience=?, frequency=?, updated_at=NOW() WHERE id=?");
            $stmt->bind_param('ssssssi', $title, $category, $content, $source, $target_audience, $frequency, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO health_tips (title, category, content, source, target_audience, frequency, is_active, created_by) VALUES (?, ?, ?, ?, ?, ?, 1, ?)");
            $stmt->bind_param('ssssssi', $title, $category, $content, $source, $target_audience, $frequency, $user_id);
        }
        
        if ($stmt->execute()) {
            $message = $id ? 'Health tip updated successfully!' : 'Health tip created successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error saving health tip: ' . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    } else {
        $message = 'Please fill in all required fields.';
        $message_type = 'error';
    }
}

// Toggle active status
if (isset($_GET['toggle'])) {
    $tip_id = (int)$_GET['toggle'];
    $result = $conn->query("SELECT is_active FROM health_tips WHERE id=$tip_id");
    $tip = $result->fetch_assoc();
    $new_status = !$tip['is_active'];
    
    $stmt = $conn->prepare("UPDATE health_tips SET is_active=? WHERE id=?");
    $stmt->bind_param('ii', $new_status, $tip_id);
    $stmt->execute();
    $stmt->close();
    
    header('Location: health-tips.php');
    exit;
}

// Delete tip
if (isset($_GET['delete'])) {
    $tip_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM health_tips WHERE id=?");
    $stmt->bind_param('i', $tip_id);
    $stmt->execute();
    $stmt->close();
    
    $message = 'Health tip deleted successfully!';
    $message_type = 'success';
}

// Get tips
$tips = $conn->query("SELECT * FROM health_tips ORDER BY created_at DESC");
$edit_id = $_GET['edit'] ?? null;
$edit_tip = null;

if ($edit_id) {
    $result = $conn->query("SELECT * FROM health_tips WHERE id=$edit_id");
    $edit_tip = $result->fetch_assoc();
}

// Get statistics
$total_tips = $conn->query("SELECT COUNT(*) as count FROM health_tips")->fetch_assoc()['count'];
$active_tips = $conn->query("SELECT COUNT(*) as count FROM health_tips WHERE is_active=1")->fetch_assoc()['count'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Tips Management - Clinical Care System</title>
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
        
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 30px; }
        .stat-box { background: white; padding: 20px; border-radius: 8px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .stat-value { font-size: 28px; font-weight: bold; color: #00a8a8; }
        .stat-label { font-size: 13px; color: #666; margin-top: 5px; }
        
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; }
        
        .section { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-family: inherit; }
        .form-group textarea { min-height: 200px; resize: vertical; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; margin-right: 10px; }
        .btn-primary { background: #00a8a8; color: white; }
        .btn-primary:hover { background: #008080; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-small { padding: 5px 10px; font-size: 12px; }
        
        .tips-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-top: 20px; }
        .tip-card { background: #f9f9f9; border: 1px solid #ddd; border-radius: 8px; padding: 20px; transition: transform 0.2s, box-shadow 0.2s; }
        .tip-card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .tip-title { font-size: 16px; font-weight: bold; color: #00a8a8; margin-bottom: 10px; }
        .tip-meta { font-size: 12px; color: #999; margin-bottom: 10px; }
        .tip-content { font-size: 14px; color: #666; line-height: 1.5; margin-bottom: 15px; max-height: 120px; overflow: hidden; }
        .tip-badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; margin-right: 5px; }
        .tip-category { background: #e8f4f8; color: #00a8a8; }
        .tip-audience { background: #f0f0f0; color: #666; }
        .tip-actions { margin-top: 15px; display: flex; gap: 5px; }
        
        .badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        
        @media (max-width: 768px) {
            #main-content { margin-left: 0; }
            .container { margin-top: 0; padding: 20px; }
            .grid-2 { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-heart"></i> Health Tips Management</h1>
            
            <?php if ($message): ?>
                <div class="alert <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-value"><?php echo $total_tips; ?></div>
                    <div class="stat-label">Total Tips</div>
                </div>
                <div class="stat-box">
                    <div class="stat-value"><?php echo $active_tips; ?></div>
                    <div class="stat-label">Active Tips</div>
                </div>
                <div class="stat-box">
                    <div class="stat-value"><?php echo $total_tips - $active_tips; ?></div>
                    <div class="stat-label">Inactive Tips</div>
                </div>
                <div class="stat-box">
                    <div class="stat-value"><?php echo round(($active_tips / max($total_tips, 1)) * 100); ?>%</div>
                    <div class="stat-label">Active Rate</div>
                </div>
            </div>
            
            <div class="grid-2">
                <!-- Editor -->
                <div class="section">
                    <h2><?php echo $edit_tip ? 'Edit Health Tip' : 'Create New Health Tip'; ?></h2>
                    <form method="POST">
                        <input type="hidden" name="action" value="save_tip">
                        <?php if ($edit_tip): ?>
                            <input type="hidden" name="id" value="<?php echo $edit_tip['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label>Title *</label>
                            <input type="text" name="title" placeholder="e.g., Benefits of Regular Exercise" value="<?php echo $edit_tip ? htmlspecialchars($edit_tip['title']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category" required>
                                <option value="">-- Select Category --</option>
                                <option value="nutrition" <?php echo $edit_tip && $edit_tip['category'] == 'nutrition' ? 'selected' : ''; ?>>Nutrition</option>
                                <option value="exercise" <?php echo $edit_tip && $edit_tip['category'] == 'exercise' ? 'selected' : ''; ?>>Exercise</option>
                                <option value="mental_health" <?php echo $edit_tip && $edit_tip['category'] == 'mental_health' ? 'selected' : ''; ?>>Mental Health</option>
                                <option value="pregnancy" <?php echo $edit_tip && $edit_tip['category'] == 'pregnancy' ? 'selected' : ''; ?>>Pregnancy</option>
                                <option value="child_care" <?php echo $edit_tip && $edit_tip['category'] == 'child_care' ? 'selected' : ''; ?>>Child Care</option>
                                <option value="disease_prevention" <?php echo $edit_tip && $edit_tip['category'] == 'disease_prevention' ? 'selected' : ''; ?>>Disease Prevention</option>
                                <option value="other" <?php echo $edit_tip && $edit_tip['category'] == 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Target Audience *</label>
                            <select name="target_audience" required>
                                <option value="">-- Select Audience --</option>
                                <option value="mothers" <?php echo $edit_tip && $edit_tip['target_audience'] == 'mothers' ? 'selected' : ''; ?>>Mothers</option>
                                <option value="children" <?php echo $edit_tip && $edit_tip['target_audience'] == 'children' ? 'selected' : ''; ?>>Children</option>
                                <option value="all" <?php echo $edit_tip && $edit_tip['target_audience'] == 'all' ? 'selected' : ''; ?>>All Patients</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Frequency *</label>
                            <select name="frequency" required>
                                <option value="daily" <?php echo $edit_tip && $edit_tip['frequency'] == 'daily' ? 'selected' : ''; ?>>Daily</option>
                                <option value="weekly" <?php echo $edit_tip && $edit_tip['frequency'] == 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                                <option value="monthly" <?php echo $edit_tip && $edit_tip['frequency'] == 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                                <option value="once" <?php echo $edit_tip && $edit_tip['frequency'] == 'once' ? 'selected' : ''; ?>>One-time</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Content *</label>
                            <textarea name="content" placeholder="Enter detailed health tip content..." required><?php echo $edit_tip ? htmlspecialchars($edit_tip['content']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Source/Reference (Optional)</label>
                            <input type="text" name="source" placeholder="e.g., WHO, CDC, Medical Journal" value="<?php echo $edit_tip ? htmlspecialchars($edit_tip['source']) : ''; ?>">
                        </div>
                        
                        <div style="display: flex; gap: 10px;">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Tip</button>
                            <?php if ($edit_tip): ?>
                                <a href="health-tips.php" class="btn btn-secondary">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
                <!-- Guidelines -->
                <div class="section">
                    <h2><i class="fas fa-lightbulb"></i> Content Guidelines</h2>
                    
                    <div style="background: #f0f8f0; padding: 15px; border-radius: 5px; margin-bottom: 15px;">
                        <h3 style="color: #008080; font-size: 14px; margin-bottom: 10px;"><i class="fas fa-check-circle"></i> Best Practices:</h3>
                        <ul style="list-style: none; padding: 0;">
                            <li style="margin: 8px 0;"><small>✓ Keep titles clear and actionable</small></li>
                            <li style="margin: 8px 0;"><small>✓ Use simple, understandable language</small></li>
                            <li style="margin: 8px 0;"><small>✓ Include practical tips and actionable advice</small></li>
                            <li style="margin: 8px 0;"><small>✓ Reference medical sources when applicable</small></li>
                            <li style="margin: 8px 0;"><small>✓ Keep content between 200-500 words</small></li>
                            <li style="margin: 8px 0;"><small>✓ Avoid medical jargon where possible</small></li>
                        </ul>
                    </div>
                    
                    <div style="background: #f9f4e8; padding: 15px; border-radius: 5px;">
                        <h3 style="color: #cc7722; font-size: 14px; margin-bottom: 10px;"><i class="fas fa-exclamation-triangle"></i> Important:</h3>
                        <small>Health tips should be general information only and not replace professional medical advice. Always encourage users to consult healthcare providers for medical concerns.</small>
                    </div>
                </div>
            </div>
            
            <!-- Tips Display -->
            <div class="section">
                <h2><i class="fas fa-list"></i> Health Tips Library</h2>
                
                <div class="tips-grid">
                    <?php
                    $tips->data_seek(0);
                    while ($tip = $tips->fetch_assoc()):
                    ?>
                    <div class="tip-card">
                        <div class="tip-title"><?php echo htmlspecialchars($tip['title']); ?></div>
                        <div class="tip-meta">
                            <i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($tip['created_at'])); ?>
                            <?php echo $tip['is_active'] ? ' • <span class="badge badge-success">Active</span>' : ' • <span class="badge badge-danger">Inactive</span>'; ?>
                        </div>
                        <div style="margin-bottom: 10px;">
                            <span class="tip-badge tip-category"><i class="fas fa-tag"></i> <?php echo ucfirst(str_replace('_', ' ', $tip['category'])); ?></span>
                            <span class="tip-badge tip-audience"><i class="fas fa-users"></i> <?php echo ucfirst($tip['target_audience']); ?></span>
                        </div>
                        <div class="tip-content"><?php echo htmlspecialchars(substr($tip['content'], 0, 150)); ?>...</div>
                        <div class="tip-actions">
                            <a href="?edit=<?php echo $tip['id']; ?>" class="btn btn-primary btn-small"><i class="fas fa-edit"></i> Edit</a>
                            <a href="?toggle=<?php echo $tip['id']; ?>" class="btn btn-secondary btn-small"><i class="fas fa-<?php echo $tip['is_active'] ? 'eye-slash' : 'eye'; ?>"></i></a>
                            <a href="?delete=<?php echo $tip['id']; ?>" class="btn btn-secondary btn-small" onclick="return confirm('Delete this tip?');"><i class="fas fa-trash"></i></a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                
                <?php if ($total_tips === 0): ?>
                    <div style="text-align: center; padding: 40px 20px; color: #999;">
                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px;"></i><br>
                        <strong>No health tips yet.</strong> Create your first tip to get started!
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
