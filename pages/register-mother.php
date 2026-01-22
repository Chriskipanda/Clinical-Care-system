<?php
/**
 * Register New Mother Page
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

if (!$auth->hasRole(['admin', 'nurse', 'receptionist'])) {
    http_response_code(403);
    echo "Access denied";
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Mother - Clinical Care System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 700px; margin: 0 auto; background: white; margin-top: 80px; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); }
        h1 { margin-bottom: 20px; color: #333; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #333; font-weight: 500; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-family: inherit; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #00a8a8; }
        button { background: #00a8a8; color: white; padding: 12px 30px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        button:hover { background: #008080; }
        .message { padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .success { background: #efe; color: #3c3; border: 1px solid #3c3; }
        .error { background: #fee; color: #c33; border: 1px solid #c33; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        
        #main-content {
            margin-left: 200px;
            padding: 0;
            transition: margin-left 0.3s ease;
        }
        
        #main-content.expanded {
            margin-left: 0;
        }
        
        @media (max-width: 768px) {
            #main-content {
                margin-left: 0;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .container {
                margin-top: 0;
            }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-user-plus"></i> Register New Mother</h1>
            
            <div id="message"></div>
            
            <form id="register-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" required placeholder="+254712345678">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email">
                    </div>
                </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="date_of_birth">Date of Birth *</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" required>
                </div>
                <div class="form-group">
                    <label for="national_id">National ID</label>
                    <input type="text" id="national_id" name="national_id">
                </div>
            </div>
            
            <div class="form-group">
                <label for="address">Address</label>
                <input type="text" id="address" name="address" placeholder="Residential address">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="emergency_contact">Emergency Contact</label>
                    <input type="tel" id="emergency_contact" name="emergency_contact">
                </div>
                <div class="form-group">
                    <label for="marital_status">Marital Status</label>
                    <select id="marital_status" name="marital_status">
                        <option value="married">Married</option>
                        <option value="single">Single</option>
                        <option value="divorced">Divorced</option>
                        <option value="widowed">Widowed</option>
                    </select>
                </div>
            </div>
            
            <button type="submit">Register Mother</button>
            </form>
        </div>
    </div>
    
    <script>
        document.getElementById('register-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('/api/mothers/register.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const msgDiv = document.getElementById('message');
                if (data.success) {
                    msgDiv.className = 'message success';
                    msgDiv.innerHTML = '✓ Mother registered successfully! RFID Card: <strong>' + data.rfid_card + '</strong>';
                    document.getElementById('register-form').reset();
                } else {
                    msgDiv.className = 'message error';
                    msgDiv.innerHTML = '✗ ' + data.message;
                }
            })
            .catch(error => {
                document.getElementById('message').className = 'message error';
                document.getElementById('message').innerHTML = 'Error: ' + error;
            });
        });
    </script>
</body>
</html>
