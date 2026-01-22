<?php
/**
 * Record Clinical Visit Page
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

// Allow admin, nurse, and doctor roles
if (!$auth->hasRole(['admin', 'nurse', 'doctor'])) {
    http_response_code(403);
    echo "Access denied";
    exit;
}

// Get mothers list
$mother_obj = new Mother($conn);
$mothers = $mother_obj->getAll(1000, 0);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Clinical Visit - Clinical Care System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; margin-top: 80px; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); }
        h1 { margin-bottom: 20px; color: #333; }
        .form-group { margin-bottom: 15px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        label { display: block; margin-bottom: 5px; color: #333; font-weight: 500; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-family: inherit; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #00a8a8; }
        textarea { resize: vertical; min-height: 80px; }
        button { background: #00a8a8; color: white; padding: 12px 30px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        button:hover { background: #008080; }
        .message { padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .success { background: #efe; color: #3c3; }
        .error { background: #fee; color: #c33; }
        .section-title { background: #f9f9f9; padding: 10px; margin: 20px 0 15px; font-weight: 600; border-left: 4px solid #00a8a8; }
        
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
            <h1><i class="fas fa-clipboard-list"></i> Record Clinical Visit</h1>
            
            <div id="message"></div>
        
        <form id="visit-form">
            <h2>Patient Information</h2>
            
            <div class="form-group">
                <label for="mother_id">Select Mother *</label>
                <select id="mother_id" name="mother_id" required>
                    <option value="">-- Choose Mother --</option>
                    <?php
                    if ($mothers && $mothers->num_rows > 0) {
                        while ($mother = $mothers->fetch_assoc()) {
                            echo '<option value="' . $mother['id'] . '">' . htmlspecialchars($mother['first_name'] . ' ' . $mother['last_name']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="visit_date">Visit Date *</label>
                    <input type="datetime-local" id="visit_date" name="visit_date" required>
                </div>
                <div class="form-group">
                    <label for="visit_type">Visit Type *</label>
                    <select id="visit_type" name="visit_type" required>
                        <option value="2_weeks">2 Weeks Postpartum</option>
                        <option value="6_weeks">6 Weeks Postpartum</option>
                        <option value="3_months">3 Months Checkup</option>
                        <option value="6_months">6 Months Checkup</option>
                        <option value="routine">Routine Visit</option>
                    </select>
                </div>
            </div>
            
            <div class="section-title">Vital Signs</div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="bp_systolic">Blood Pressure (Systolic)</label>
                    <input type="number" id="bp_systolic" name="bp_systolic" placeholder="e.g., 120">
                </div>
                <div class="form-group">
                    <label for="bp_diastolic">Blood Pressure (Diastolic)</label>
                    <input type="number" id="bp_diastolic" name="bp_diastolic" placeholder="e.g., 80">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="weight">Weight (kg)</label>
                    <input type="number" id="weight" name="weight" step="0.1" placeholder="e.g., 65.5">
                </div>
                <div class="form-group">
                    <label for="temperature">Temperature (°C)</label>
                    <input type="number" id="temperature" name="temperature" step="0.1" placeholder="e.g., 37.5">
                </div>
            </div>
            
            <div class="form-group">
                <label for="pulse_rate">Pulse Rate (bpm)</label>
                <input type="number" id="pulse_rate" name="pulse_rate" placeholder="e.g., 72">
            </div>
            
            <div class="section-title">Postpartum Assessment</div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="vaginal_bleeding">Vaginal Bleeding</label>
                    <select id="vaginal_bleeding" name="assessment[vaginal_bleeding]">
                        <option value="">-- Select --</option>
                        <option value="normal">Normal</option>
                        <option value="heavy">Heavy</option>
                        <option value="excessive">Excessive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="breastfeeding_status">Breastfeeding Status</label>
                    <select id="breastfeeding_status" name="assessment[breastfeeding_status]">
                        <option value="">-- Select --</option>
                        <option value="exclusive">Exclusive</option>
                        <option value="mixed">Mixed</option>
                        <option value="none">Not Breastfeeding</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="emotional_status">Emotional Status</label>
                    <select id="emotional_status" name="assessment[emotional_status]">
                        <option value="">-- Select --</option>
                        <option value="stable">Stable</option>
                        <option value="anxious">Anxious</option>
                        <option value="depressed">Depressed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="fatigue_level">Fatigue Level (1-10)</label>
                    <input type="number" id="fatigue_level" name="assessment[fatigue_level]" min="1" max="10">
                </div>
            </div>
            
            <div class="form-group">
                <label for="notes">Clinical Notes</label>
                <textarea name="notes" id="notes" placeholder="Additional observations..."></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="next_visit_date">Next Visit Date</label>
                    <input type="date" id="next_visit_date" name="next_visit_date">
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="assessment[vaccination_given]" value="1">
                        Vaccination Given
                    </label>
                </div>
            </div>
            
            <button type="submit">Record Visit</button>
        </form>
        </div>
    </div>
    
    <script>
        // Set current date/time
        document.getElementById('visit_date').value = new Date().toISOString().slice(0, 16);
        
        document.getElementById('visit-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('/api/visits/record.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const msgDiv = document.getElementById('message');
                if (data.success) {
                    msgDiv.className = 'message success';
                    msgDiv.innerHTML = '✓ Visit recorded successfully!';
                    document.getElementById('visit-form').reset();
                    document.getElementById('visit_date').value = new Date().toISOString().slice(0, 16);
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
