<?php
/**
 * SMS Notifications Page
 */

require_once '../config/database.php';
require_once '../includes/Auth.php';
require_once '../includes/Mother.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$auth = new Auth($conn);
if (!$auth->isLoggedIn()) {
    header('Location: /');
    exit;
}

if (!$auth->hasRole(['admin', 'nurse'])) {
    http_response_code(403);
    echo "Access denied";
    exit;
}

// Get mothers list for dropdown
$mother_obj = new Mother($conn);
$mothers = $mother_obj->getAll(1000, 0);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Notifications - Clinical Care System</title>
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
        textarea { resize: vertical; min-height: 100px; }
        button { background: #00a8a8; color: white; padding: 12px 30px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        button:hover { background: #008080; }
        .message { padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .success { background: #efe; color: #3c3; border: 1px solid #3c3; }
        .error { background: #fee; color: #c33; border: 1px solid #c33; }
        .tabs { display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #ddd; }
        .tab { padding: 10px 20px; cursor: pointer; border-bottom: 3px solid transparent; }
        .tab.active { border-bottom-color: #00a8a8; color: #00a8a8; font-weight: 600; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .tip-box { background: #f9f9f9; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #00a8a8; }
        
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
            <h1><i class="fas fa-comments"></i> Send SMS Notifications</h1>
            
            <div id="message"></div>
            
            <div class="tabs">
            <div class="tab active" onclick="switchTab('appointment')"><i class="fas fa-calendar-alt"></i> Appointment Reminder</div>
            <div class="tab" onclick="switchTab('health-tip')"><i class="fas fa-lightbulb"></i> Health Tip</div>
            <div class="tab" onclick="switchTab('alert')"><i class="fas fa-exclamation-triangle"></i> Urgent Alert</div>
            <div class="tab" onclick="switchTab('scheduled')"><i class="fas fa-clock"></i> Schedule Message</div>
        </div>
        
        <!-- Appointment Reminder Tab -->
        <div id="appointment" class="tab-content active">
            <form id="appointment-form">
                <div class="form-group">
                    <label for="mother_id">Select Mother *</label>
                    <select id="mother_id" name="mother_id" required>
                        <option value="">-- Choose Mother --</option>
                        <?php
                        if ($mothers && $mothers->num_rows > 0) {
                            while ($mother = $mothers->fetch_assoc()) {
                                echo '<option value="' . $mother['id'] . '">' . htmlspecialchars($mother['first_name'] . ' ' . $mother['last_name'] . ' (' . $mother['phone'] . ')') . '</option>';
                            }
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="appointment_date">Appointment Date *</label>
                    <input type="date" id="appointment_date" name="appointment_date" required>
                </div>
                
                <button type="submit">Send Reminder</button>
            </form>
        </div>
        
        <!-- Health Tip Tab -->
        <div id="health-tip" class="tab-content">
            <form id="health-form">
                <div class="form-group">
                    <label for="mother_id_tip">Select Mother *</label>
                    <select id="mother_id_tip" name="mother_id" required>
                        <option value="">-- Choose Mother --</option>
                        <?php
                        $mothers->data_seek(0);
                        if ($mothers && $mothers->num_rows > 0) {
                            while ($mother = $mothers->fetch_assoc()) {
                                echo '<option value="' . $mother['id'] . '">' . htmlspecialchars($mother['first_name'] . ' ' . $mother['last_name'] . ' (' . $mother['phone'] . ')') . '</option>';
                            }
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="tip_type">Health Tip Type</label>
                    <select id="tip_type" name="tip_type">
                        <option value="random">Random Tip</option>
                        <option value="custom">Custom Message</option>
                    </select>
                </div>
                
                <div class="form-group" id="custom-tip" style="display: none;">
                    <label for="custom_message">Custom Message</label>
                    <textarea name="custom_message" id="custom_message" placeholder="Enter your health tip..."></textarea>
                </div>
                
                <div class="tip-box">
                    <strong>Sample Health Tips:</strong>
                    <ul style="margin-left: 20px; margin-top: 10px;">
                        <li>Breastfeeding: Ensure proper latch for baby's health and your comfort.</li>
                        <li>Rest: Get adequate sleep when baby sleeps to help your body recover.</li>
                        <li>Nutrition: Eat healthy foods to support milk production and healing.</li>
                        <li>Exercise: Gentle postpartum exercises can help restore your strength.</li>
                    </ul>
                </div>
                
                <button type="submit">Send Health Tip</button>
            </form>
        </div>
        
        <!-- Urgent Alert Tab -->
        <div id="alert" class="tab-content">
            <form id="alert-form">
                <div class="form-group">
                    <label for="mother_id_alert">Select Mother *</label>
                    <select id="mother_id_alert" name="mother_id" required>
                        <option value="">-- Choose Mother --</option>
                        <?php
                        $mothers->data_seek(0);
                        if ($mothers && $mothers->num_rows > 0) {
                            while ($mother = $mothers->fetch_assoc()) {
                                echo '<option value="' . $mother['id'] . '">' . htmlspecialchars($mother['first_name'] . ' ' . $mother['last_name'] . ' (' . $mother['phone'] . ')') . '</option>';
                            }
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="alert_message">Alert Message *</label>
                    <textarea name="alert_message" id="alert_message" placeholder="Enter urgent alert message..." required></textarea>
                </div>
                
                <button type="submit">Send Alert</button>
            </form>
        </div>
        
        <!-- Schedule Message Tab -->
        <div id="scheduled" class="tab-content">
            <form id="schedule-form">
                <div class="form-group">
                    <label for="mother_id_schedule">Select Mother *</label>
                    <select id="mother_id_schedule" name="mother_id" required>
                        <option value="">-- Choose Mother --</option>
                        <?php
                        $mothers->data_seek(0);
                        if ($mothers && $mothers->num_rows > 0) {
                            while ($mother = $mothers->fetch_assoc()) {
                                echo '<option value="' . $mother['id'] . '">' . htmlspecialchars($mother['first_name'] . ' ' . $mother['last_name'] . ' (' . $mother['phone'] . ')') . '</option>';
                            }
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="schedule_date">Schedule For *</label>
                    <input type="datetime-local" id="schedule_date" name="schedule_date" required>
                </div>
                
                <div class="form-group">
                    <label for="schedule_message">Message *</label>
                    <textarea name="schedule_message" id="schedule_message" placeholder="Enter message to be sent..." required></textarea>
                </div>
                
                <button type="submit">Schedule Message</button>
            </form>
        </div>
        </div>
    </div>

    <script>
        function switchTab(tab) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab').forEach(el => el.classList.remove('active'));
            
            // Show selected tab
            document.getElementById(tab).classList.add('active');
            event.target.classList.add('active');
        }
        
        // Show/hide custom message
        document.getElementById('tip_type')?.addEventListener('change', function() {
            document.getElementById('custom-tip').style.display = this.value === 'custom' ? 'block' : 'none';
        });
        
        // Appointment reminder form
        document.getElementById('appointment-form')?.addEventListener('submit', function(e) {
            e.preventDefault();
            sendSMS(this, 'appointment_reminder');
        });
        
        // Health tip form
        document.getElementById('health-form')?.addEventListener('submit', function(e) {
            e.preventDefault();
            sendSMS(this, 'health_tip');
        });
        
        // Alert form
        document.getElementById('alert-form')?.addEventListener('submit', function(e) {
            e.preventDefault();
            sendSMS(this, 'urgent_alert');
        });
        
        // Schedule form
        document.getElementById('schedule-form')?.addEventListener('submit', function(e) {
            e.preventDefault();
            sendSMS(this, 'scheduled');
        });
        
        function sendSMS(form, type) {
            const formData = new FormData(form);
            formData.append('message_type', type);
            
            fetch('/api/sms/send.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const msgDiv = document.getElementById('message');
                if (data.success) {
                    msgDiv.className = 'message success';
                    msgDiv.innerHTML = '✓ ' + data.message;
                    form.reset();
                } else {
                    msgDiv.className = 'message error';
                    msgDiv.innerHTML = '✗ ' + data.message;
                }
            })
            .catch(error => {
                document.getElementById('message').className = 'message error';
                document.getElementById('message').innerHTML = 'Error: ' + error;
            });
        }
    </script>
</body>
</html>
