<?php
/**
 * Debug Session Test
 * Verify login and session are working
 */

session_start();

$session_info = [
    'user_id' => $_SESSION['user_id'] ?? 'NOT SET',
    'email' => $_SESSION['email'] ?? 'NOT SET',
    'username' => $_SESSION['username'] ?? 'NOT SET',
    'full_name' => $_SESSION['full_name'] ?? 'NOT SET',
    'user_role' => $_SESSION['user_role'] ?? 'NOT SET',
    'phone' => $_SESSION['phone'] ?? 'NOT SET',
    'login_time' => $_SESSION['login_time'] ?? 'NOT SET'
];

$logged_in = isset($_SESSION['user_id']);
$is_doctor = ($_SESSION['user_role'] ?? '') === 'doctor';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Debug - Clinical Care System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .status-box {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        
        .status-success {
            background: #c8e6c9;
            color: #2e7d32;
            border-left: 4px solid #4caf50;
        }
        
        .status-error {
            background: #ffcdd2;
            color: #c62828;
            border-left: 4px solid #f44336;
        }
        
        .info-box {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 600;
            color: #333;
        }
        
        .info-value {
            color: #666;
            text-align: right;
            word-break: break-all;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }
        
        a {
            display: inline-block;
            padding: 10px 20px;
            background: #00a8a8;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        a:hover {
            background: #008080;
        }
        
        a.logout {
            background: #f44336;
        }
        
        a.logout:hover {
            background: #da190b;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Session Debug Information</h1>
        
        <?php if ($logged_in): ?>
            <div class="status-box status-success">
                ✓ User is logged in
            </div>
        <?php else: ?>
            <div class="status-box status-error">
                ✗ User is NOT logged in
            </div>
        <?php endif; ?>
        
        <?php if ($is_doctor): ?>
            <div class="status-box status-success">
                ✓ User role is DOCTOR
            </div>
        <?php elseif ($logged_in): ?>
            <div class="status-box status-error">
                ✗ User is not a doctor (Role: <?php echo htmlspecialchars($_SESSION['user_role']); ?>)
            </div>
        <?php endif; ?>
        
        <div class="info-box">
            <h2 style="margin-bottom: 15px; color: #333;">Session Variables</h2>
            <?php foreach ($session_info as $key => $value): ?>
                <div class="info-row">
                    <span class="info-label"><?php echo ucfirst(str_replace('_', ' ', $key)); ?></span>
                    <span class="info-value">
                        <?php 
                        if ($value === 'NOT SET') {
                            echo '<span style="color: #f44336;">NOT SET</span>';
                        } else {
                            echo htmlspecialchars($value);
                        }
                        ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="action-buttons">
            <?php if ($logged_in && $is_doctor): ?>
                <a href="/clinical%20care%20system/pages/doctors/dashboard.php">
                    → Go to Doctor Dashboard
                </a>
            <?php elseif ($logged_in): ?>
                <a href="/clinical%20care%20system/pages/dashboard.php">
                    → Go to Dashboard
                </a>
            <?php else: ?>
                <a href="/clinical%20care%20system/index.php">
                    → Go to Login
                </a>
            <?php endif; ?>
            
            <?php if ($logged_in): ?>
                <a href="/clinical%20care%20system/api/auth/logout.php" class="logout">
                    ← Logout
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
