<?php
/**
 * RFID Card Scan Interface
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

// Allow admin, nurse, and doctor roles
if (!$auth->hasRole(['admin', 'nurse', 'doctor'])) {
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
    <title>RFID Scan - Clinical Care System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; margin-top: 80px; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); }
        h1 { margin-bottom: 20px; color: #333; }
        .scan-box { margin: 30px 0; padding: 20px; border: 2px dashed #00a8a8; border-radius: 8px; text-align: center; }
        .scan-box input { width: 100%; padding: 15px; font-size: 18px; border: 1px solid #ddd; border-radius: 5px; }
        .scan-box label { display: block; margin-bottom: 10px; color: #666; }
        .patient-info { margin: 20px 0; padding: 20px; background: #f9f9f9; border-radius: 8px; }
        .patient-info h3 { margin-bottom: 10px; color: #333; }
        .info-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #ddd; }
        .info-row:last-child { border-bottom: none; }
        .success { color: #3c3; background: #efe; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: #c33; background: #fee; padding: 10px; border-radius: 5px; margin: 10px 0; }
        
        /* Tabs */
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid #ddd;
        }
        
        .tab-button {
            padding: 12px 24px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            color: #666;
            transition: all 0.3s ease;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
        }
        
        .tab-button:hover {
            color: #00a8a8;
            background: #f5f5f5;
        }
        
        .tab-button.active {
            color: #00a8a8;
            border-bottom-color: #00a8a8;
            font-weight: 600;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Form Styles */
        .register-form {
            background: #f9f9f9;
            padding: 30px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #00a8a8;
            box-shadow: 0 0 0 3px rgba(0, 168, 168, 0.1);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #00a8a8 0%, #008080 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 168, 168, 0.3);
        }
        
        .btn-primary:active {
            transform: translateY(0);
        }
        
        .btn-secondary {
            background: #ccc;
            color: #333;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .btn-secondary:hover {
            background: #bbb;
            transform: translateY(-2px);
        }
        
        #registered-cards {
            margin-top: 40px;
        }
        
        #registered-cards h3 {
            margin-bottom: 15px;
            color: #333;
        }
        
        .card-item {
            background: white;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #00a8a8;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-item-info h4 {
            margin-bottom: 5px;
            color: #333;
        }
        
        .card-item-info p {
            font-size: 13px;
            color: #666;
            margin: 3px 0;
        }
        
        .card-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-active {
            background: #efe;
            color: #3c3;
        }
        
        .status-inactive {
            background: #fdd;
            color: #c33;
        }
        
        .status-blocked {
            background: #fee;
            color: #c00;
        }
        
        #register-message {
            margin-top: 15px;
        }
        
        .no-cards {
            text-align: center;
            padding: 30px;
            color: #999;
        }
        
        /* Card Template Styles */
        .card-template-section {
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            margin: 20px 0 30px 0;
            border: 2px solid #00a8a8;
        }
        
        .card-template-section h3 {
            margin-bottom: 10px;
            color: #00a8a8;
            font-size: 18px;
        }
        
        .card-template-section > p {
            color: #666;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .card-template-display {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            align-items: start;
        }
        
        .card-template {
            perspective: 1000px;
        }
        
        .card-front {
            background: linear-gradient(135deg, #00a8a8 0%, #008080 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
            min-height: 250px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            font-family: 'Arial', sans-serif;
            position: relative;
            overflow: hidden;
        }
        
        .card-front::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            animation: shine 3s infinite;
        }
        
        @keyframes shine {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(10px, 10px); }
        }
        
        .card-header {
            position: relative;
            z-index: 1;
            text-align: center;
            border-bottom: 2px solid rgba(255, 255, 255, 0.3);
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        
        .card-header h4 {
            font-size: 18px;
            font-weight: bold;
            margin: 0;
        }
        
        .card-subtitle {
            font-size: 11px;
            margin: 5px 0 0 0;
            opacity: 0.9;
        }
        
        .card-content {
            position: relative;
            z-index: 1;
            font-size: 13px;
        }
        
        .card-field {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .field-label {
            font-weight: bold;
            opacity: 0.9;
        }
        
        .field-value {
            opacity: 0.85;
            font-style: italic;
        }
        
        .card-footer {
            position: relative;
            z-index: 1;
            border-top: 1px solid rgba(255, 255, 255, 0.3);
            padding-top: 10px;
            text-align: center;
        }
        
        .card-warning {
            font-size: 11px;
            margin: 0;
            opacity: 0.9;
        }
        
        .template-info {
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
        }
        
        .template-info h4 {
            color: #00a8a8;
            margin: 15px 0 10px 0;
            font-size: 14px;
        }
        
        .template-info h4:first-child {
            margin-top: 0;
        }
        
        .template-info ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .template-info li {
            padding: 8px 0;
            color: #666;
            font-size: 13px;
            border-bottom: 1px solid #eee;
        }
        
        .template-info li:last-child {
            border-bottom: none;
        }
        
        .status-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        @media (max-width: 900px) {
            .card-template-display {
                grid-template-columns: 1fr;
            }
        }
        
        .register-form h3 {
            margin-top: 0;
            color: #333;
        }
        
        #main-content {
            margin-left: 200px;
            padding: 90px 30px 30px 30px;
            transition: margin-left 0.3s ease;
        }
        
        #main-content.expanded {
            margin-left: 0;
        }
        
        @media (max-width: 768px) {
            #main-content {
                margin-left: 0;
                padding: 80px 15px 15px 15px;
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
            <h1><i class="fas fa-qrcode"></i> RFID Card Management</h1>
            
            <!-- Tabs -->
            <div class="tabs">
                <button class="tab-button active" onclick="switchTab('scan')">
                    <i class="fas fa-search"></i> Scan Card
                </button>
                <button class="tab-button" onclick="switchTab('register')">
                    <i class="fas fa-plus-circle"></i> Register Card
                </button>
            </div>
            
            <!-- Scan Tab -->
            <div id="scan-tab" class="tab-content active">
                <h2>Scan Mother's RFID Card</h2>
                
                <div class="scan-box">
                    <label for="rfid-input"><i class="fas fa-hand-pointer"></i> Place RFID card on reader or enter card number:</label>
                    <input type="text" id="rfid-input" placeholder="Card will appear here..." autofocus>
                </div>
                
                <div id="message"></div>
                <div id="patient-details"></div>
            </div>
            
            <!-- Register Tab -->
            <div id="register-tab" class="tab-content">
                <h2>Register New RFID Card</h2>
                
                <!-- Card Template Reference -->
                <div class="card-template-section">
                    <h3><i class="fas fa-id-card"></i> Standard Health Center RFID Card Template</h3>
                    <p>Below is the standard RFID card design used by this health center. All cards should follow this format.</p>
                    
                    <div class="card-template-display">
                        <div class="card-template">
                            <!-- Front of Card -->
                            <div class="card-front">
                                <div class="card-header">
                                    <h4>Clinical Care System</h4>
                                    <p class="card-subtitle">Mother & Child Health Card</p>
                                </div>
                                
                                <div class="card-content">
                                    <div class="card-field">
                                        <span class="field-label">RFID Card ID:</span>
                                        <span class="field-value">[Card Number]</span>
                                    </div>
                                    <div class="card-field">
                                        <span class="field-label">Mother Name:</span>
                                        <span class="field-value">[To be registered]</span>
                                    </div>
                                    <div class="card-field">
                                        <span class="field-label">Health Center:</span>
                                        <span class="field-value">Community Health Facility</span>
                                    </div>
                                    <div class="card-field">
                                        <span class="field-label">Valid From:</span>
                                        <span class="field-value">[Registration Date]</span>
                                    </div>
                                </div>
                                
                                <div class="card-footer">
                                    <p class="card-warning">⚠️ Keep this card safe. Do not share.</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="template-info">
                            <h4>Card Specifications:</h4>
                            <ul>
                                <li><strong>Card Type:</strong> Standard ID Card Size (85.6mm × 53.98mm)</li>
                                <li><strong>Technology:</strong> RFID (Radio Frequency Identification)</li>
                                <li><strong>Frequency:</strong> 125kHz or 13.56MHz</li>
                                <li><strong>Color:</strong> Teal gradient background (#00a8a8 to #008080)</li>
                                <li><strong>Material:</strong> PVC Plastic</li>
                                <li><strong>Durability:</strong> Waterproof & Durable</li>
                                <li><strong>Uniqueness:</strong> Each card has a unique 8-digit or longer Card ID</li>
                                <li><strong>Purpose:</strong> Quick access to mother's health records during clinical visits</li>
                            </ul>
                            
                            <h4>Card Status Codes:</h4>
                            <ul>
                                <li><span class="status-badge status-active">Active</span> - Card is functional and in use</li>
                                <li><span class="status-badge status-inactive">Inactive</span> - Card is temporarily not in use</li>
                                <li><span class="status-badge status-blocked">Blocked</span> - Card is permanently disabled</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Registration Form -->
                <div class="register-form">
                    <h3>Register New Card</h3>
                    <p style="color: #666; margin-bottom: 20px;">Use the form below to register a new blank RFID card to a mother's record.</p>
                    
                    <div class="form-group">
                        <label for="mother-select">Select Mother:</label>
                        <select id="mother-select" required>
                            <option value="">-- Select a Mother --</option>
                            <?php
                            $mothers = $conn->query("SELECT id, first_name, last_name, phone FROM mothers WHERE is_active = 1 ORDER BY first_name ASC");
                            if ($mothers && $mothers->num_rows > 0) {
                                while ($mother = $mothers->fetch_assoc()) {
                                    echo '<option value="' . $mother['id'] . '">' . htmlspecialchars($mother['first_name'] . ' ' . $mother['last_name'] . ' (' . $mother['phone'] . ')') . '</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="new-rfid-card">RFID Card Number:</label>
                        <input type="text" id="new-rfid-card" placeholder="Enter or scan the RFID card" required>
                        <small style="color: #999; display: block; margin-top: 5px;">Card number should be 8+ characters (numbers or alphanumeric)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="card-status">Card Status:</label>
                        <select id="card-status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="blocked">Blocked</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="card-notes">Notes (Optional):</label>
                        <textarea id="card-notes" placeholder="Any additional notes about this card..." rows="3"></textarea>
                    </div>
                    
                    <button onclick="registerCard()" class="btn-primary">
                        <i class="fas fa-save"></i> Register Card
                    </button>
                    
                    <div id="register-message"></div>
                </div>
                
                <div id="registered-cards">
                    <h3>Recently Registered Cards</h3>
                    <div id="cards-list"></div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Tab switching
        function switchTab(tab) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-button').forEach(el => el.classList.remove('active'));
            
            // Show selected tab
            document.getElementById(tab + '-tab').classList.add('active');
            event.target.closest('.tab-button').classList.add('active');
            
            // Focus on input for scan tab
            if (tab === 'scan') {
                setTimeout(() => document.getElementById('rfid-input').focus(), 100);
            }
            
            // Load registered cards for register tab
            if (tab === 'register') {
                loadRegisteredCards();
            }
        }
        
        // Scan functionality
        document.getElementById('rfid-input').addEventListener('change', function(e) {
            const cardNumber = this.value.trim();
            
            if (!cardNumber) {
                document.getElementById('message').innerHTML = '<div class="error">Card number cannot be empty</div>';
                return;
            }
            
            // Send to server
            fetch('/api/rfid/scan.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'card_number=' + encodeURIComponent(cardNumber)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const mother = data.mother;
                    let html = '<div class="success">✓ Mother record found</div>';
                    html += '<div class="patient-info">';
                    html += '<h3>' + mother.first_name + ' ' + mother.last_name + '</h3>';
                    html += '<div class="info-row"><span>Phone:</span><strong>' + mother.phone + '</strong></div>';
                    html += '<div class="info-row"><span>Age:</span><strong>' + calculateAge(mother.date_of_birth) + ' years</strong></div>';
                    if (mother.babies) {
                        html += '<div class="info-row"><span>Children:</span><strong>' + mother.babies + '</strong></div>';
                    }
                    html += '<div class="info-row"><span>RFID Card:</span><strong>' + mother.rfid_card_number + '</strong></div>';
                    html += '</div>';
                    
                    document.getElementById('patient-details').innerHTML = html;
                    document.getElementById('message').innerHTML = '';
                } else {
                    document.getElementById('message').innerHTML = '<div class="error">✗ ' + data.message + '</div>';
                    document.getElementById('patient-details').innerHTML = '';
                }
                
                // Clear input
                document.getElementById('rfid-input').value = '';
                document.getElementById('rfid-input').focus();
            })
            .catch(error => {
                document.getElementById('message').innerHTML = '<div class="error">Error: ' + error + '</div>';
            });
        });
        
        // Register card functionality
        function registerCard() {
            const motherId = document.getElementById('mother-select').value;
            const cardNumber = document.getElementById('new-rfid-card').value.trim();
            const status = document.getElementById('card-status').value;
            const notes = document.getElementById('card-notes').value.trim();
            
            if (!motherId) {
                document.getElementById('register-message').innerHTML = '<div class="error">Please select a mother</div>';
                return;
            }
            
            if (!cardNumber) {
                document.getElementById('register-message').innerHTML = '<div class="error">Please enter card number</div>';
                return;
            }
            
            // Send to server
            fetch('/api/rfid/register.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'mother_id=' + encodeURIComponent(motherId) + 
                      '&card_number=' + encodeURIComponent(cardNumber) +
                      '&status=' + encodeURIComponent(status) +
                      '&notes=' + encodeURIComponent(notes)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('register-message').innerHTML = '<div class="success">✓ ' + data.message + '</div>';
                    
                    // Show print option
                    if (data.card) {
                        showPrintOption(data.card);
                    }
                    
                    document.getElementById('new-rfid-card').value = '';
                    document.getElementById('mother-select').value = '';
                    document.getElementById('card-notes').value = '';
                    document.getElementById('card-status').value = 'active';
                    
                    // Reload registered cards
                    setTimeout(() => loadRegisteredCards(), 1000);
                } else {
                    document.getElementById('register-message').innerHTML = '<div class="error">✗ ' + data.message + '</div>';
                }
            })
            .catch(error => {
                document.getElementById('register-message').innerHTML = '<div class="error">Error: ' + error + '</div>';
            });
        }
        
        // Show print option after registration
        function showPrintOption(card) {
            const printMsg = document.getElementById('register-message');
            let html = '<div class="success" style="margin-bottom: 15px;">✓ RFID card registered successfully</div>';
            html += '<div style="padding: 15px; background: #e8f4f8; border: 1px solid #00a8a8; border-radius: 5px; margin: 15px 0;" id="print-option-box">';
            html += '<h4 style="margin: 0 0 10px 0; color: #00a8a8;">🖨️ Print Card</h4>';
            html += '<p style="margin: 0 0 15px 0; color: #333; font-size: 14px;">The card has been registered. Print it now and give it to the mother.</p>';
            html += '<button onclick="printCard(' + "'" + JSON.stringify(card).replace(/'/g, "\\'") + "'" + ')" class="btn-primary" style="margin-right: 10px;">';
            html += '<i class="fas fa-print"></i> Print Card';
            html += '</button>';
            html += '<button onclick="document.getElementById(\'print-option-box\').remove()" class="btn-secondary">';
            html += '<i class="fas fa-times"></i> Skip Print';
            html += '</button>';
            html += '</div>';
            printMsg.innerHTML = html;
        }
        
        // Print card functionality
        function printCard(cardData) {
            const card = typeof cardData === 'string' ? JSON.parse(cardData) : cardData;
            const printWindow = window.open('', '', 'width=800,height=600');
            
            const html = `
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Print RFID Card - ${card.first_name} ${card.last_name}</title>
                    <style>
                        * { margin: 0; padding: 0; box-sizing: border-box; }
                        body { 
                            font-family: Arial, sans-serif; 
                            display: flex; 
                            justify-content: center; 
                            align-items: center; 
                            min-height: 100vh; 
                            background: #f5f5f5; 
                            padding: 20px;
                        }
                        .print-container {
                            background: white;
                            padding: 40px;
                            border-radius: 8px;
                            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
                            max-width: 900px;
                        }
                        .print-card {
                            background: linear-gradient(135deg, #00a8a8 0%, #008080 100%);
                            color: white;
                            padding: 40px;
                            border-radius: 12px;
                            width: 100%;
                            max-width: 500px;
                            margin: 0 auto 30px;
                            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
                            font-family: Arial, sans-serif;
                            display: flex;
                            flex-direction: column;
                            justify-content: space-between;
                            min-height: 300px;
                            page-break-inside: avoid;
                        }
                        .card-header {
                            text-align: center;
                            border-bottom: 2px solid rgba(255, 255, 255, 0.3);
                            padding-bottom: 15px;
                            margin-bottom: 20px;
                        }
                        .card-header h2 {
                            font-size: 20px;
                            margin: 0 0 5px 0;
                            font-weight: bold;
                        }
                        .card-subtitle {
                            font-size: 12px;
                            opacity: 0.9;
                            margin: 0;
                        }
                        .card-content {
                            flex: 1;
                            display: flex;
                            flex-direction: column;
                            gap: 12px;
                        }
                        .card-field {
                            display: flex;
                            justify-content: space-between;
                            padding-bottom: 10px;
                            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
                            font-size: 14px;
                        }
                        .field-label {
                            font-weight: bold;
                            opacity: 0.9;
                        }
                        .field-value {
                            opacity: 0.85;
                        }
                        .card-footer {
                            border-top: 1px solid rgba(255, 255, 255, 0.3);
                            padding-top: 15px;
                            text-align: center;
                        }
                        .card-warning {
                            font-size: 12px;
                            opacity: 0.9;
                            margin: 5px 0 0 0;
                        }
                        .barcode-section {
                            text-align: center;
                            padding: 10px 0;
                            margin-top: 10px;
                        }
                        .barcode-text {
                            font-size: 18px;
                            font-weight: bold;
                            letter-spacing: 2px;
                            font-family: monospace;
                            margin-top: 5px;
                        }
                        .print-instructions {
                            background: #f0f0f0;
                            padding: 20px;
                            border-radius: 8px;
                            margin-top: 30px;
                            color: #333;
                        }
                        .print-instructions h3 {
                            margin: 0 0 10px 0;
                            color: #00a8a8;
                        }
                        .print-instructions ul {
                            list-style-position: inside;
                            margin: 0;
                            padding: 0;
                            font-size: 13px;
                        }
                        .print-instructions li {
                            margin: 5px 0;
                        }
                        @media print {
                            body {
                                background: white;
                                padding: 0;
                            }
                            .print-container {
                                box-shadow: none;
                                padding: 0;
                            }
                            .print-instructions {
                                display: none;
                            }
                            .print-card {
                                margin: 0;
                                page-break-inside: avoid;
                            }
                        }
                    </style>
                </head>
                <body>
                    <div class="print-container">
                        <div class="print-card">
                            <div class="card-header">
                                <h2>Clinical Care System</h2>
                                <p class="card-subtitle">Mother & Child Health Card</p>
                            </div>
                            
                            <div class="card-content">
                                <div class="card-field">
                                    <span class="field-label">RFID Card ID:</span>
                                    <span class="field-value">${card.card_number}</span>
                                </div>
                                <div class="card-field">
                                    <span class="field-label">Mother Name:</span>
                                    <span class="field-value">${card.first_name} ${card.last_name}</span>
                                </div>
                                <div class="card-field">
                                    <span class="field-label">Phone:</span>
                                    <span class="field-value">${card.phone}</span>
                                </div>
                                <div class="card-field">
                                    <span class="field-label">Health Center:</span>
                                    <span class="field-value">Community Health Facility</span>
                                </div>
                                <div class="card-field">
                                    <span class="field-label">Valid From:</span>
                                    <span class="field-value">${new Date(card.created_at).toLocaleDateString()}</span>
                                </div>
                            </div>
                            
                            <div class="card-footer">
                                <div class="barcode-section">
                                    <div style="font-size: 11px; opacity: 0.8;">SCAN ID:</div>
                                    <div class="barcode-text">${card.card_number}</div>
                                </div>
                                <p class="card-warning">⚠️ Keep this card safe. Do not share.</p>
                            </div>
                        </div>
                        
                        <div class="print-instructions">
                            <h3>📋 Printing Instructions</h3>
                            <ul>
                                <li>Use standard ID card stock paper (85.6mm × 53.98mm)</li>
                                <li>Ensure card is printed in color for proper gradient display</li>
                                <li>Let ink dry completely before giving to mother</li>
                                <li>Optionally laminate for increased durability</li>
                                <li>Mother should keep card in a safe place</li>
                                <li>Card should be presented at each clinic visit</li>
                            </ul>
                        </div>
                    </div>
                    
                    <script>
                        window.addEventListener('load', function() {
                            window.print();
                        });
                    </script>
                </body>
                </html>
            `;
            
            printWindow.document.write(html);
            printWindow.document.close();
        }
        
        // Load registered cards
        function loadRegisteredCards() {
            fetch('/api/rfid/registered-cards.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.cards.length > 0) {
                    let html = '';
                    data.cards.forEach(card => {
                        const statusClass = 'status-' + card.status.toLowerCase();
                        html += '<div class="card-item">';
                        html += '<div class="card-item-info">';
                        html += '<h4>' + card.first_name + ' ' + card.last_name + '</h4>';
                        html += '<p><strong>Card:</strong> ' + card.card_number + '</p>';
                        html += '<p><strong>Phone:</strong> ' + card.phone + '</p>';
                        html += '<p><strong>Registered:</strong> ' + new Date(card.created_at).toLocaleDateString() + '</p>';
                        if (card.notes) {
                            html += '<p><strong>Notes:</strong> ' + card.notes + '</p>';
                        }
                        html += '</div>';
                        html += '<span class="card-status ' + statusClass + '">' + card.status.charAt(0).toUpperCase() + card.status.slice(1) + '</span>';
                        html += '</div>';
                    });
                    document.getElementById('cards-list').innerHTML = html;
                } else {
                    document.getElementById('cards-list').innerHTML = '<div class="no-cards">No registered cards yet</div>';
                }
            })
            .catch(error => {
                document.getElementById('cards-list').innerHTML = '<div class="error">Error loading cards</div>';
            });
        }
        
        function calculateAge(dob) {
            const today = new Date();
            const birthDate = new Date(dob);
            let age = today.getFullYear() - birthDate.getFullYear();
            const monthDiff = today.getMonth() - birthDate.getMonth();
            
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
                age--;
            }
            
            return age;
        }
    </script>
</body>
</html>
