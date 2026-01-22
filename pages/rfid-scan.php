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
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); }
        h1 { margin-bottom: 20px; color: #333; }
        .scan-box { margin: 30px 0; padding: 20px; border: 2px dashed #00a8a8; border-radius: 8px; text-align: center; }
        .scan-box input { width: 100%; padding: 15px; font-size: 18px; border: 1px solid #ddd; border-radius: 5px; }
        .scan-box label { display: block; margin-bottom: 10px; color: #666; }
        
        .tabs { display: flex; gap: 10px; margin-bottom: 30px; border-bottom: 2px solid #ddd; }
        .tab-button { padding: 12px 24px; background: none; border: none; cursor: pointer; font-size: 16px; color: #666; transition: all 0.3s ease; border-bottom: 3px solid transparent; margin-bottom: -2px; }
        .tab-button:hover { color: #00a8a8; background: #f5f5f5; }
        .tab-button.active { color: #00a8a8; border-bottom-color: #00a8a8; font-weight: 600; }
        
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; font-family: inherit; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #00a8a8; box-shadow: 0 0 0 3px rgba(0, 168, 168, 0.1); }
        
        .btn-primary { background: linear-gradient(135deg, #00a8a8 0%, #008080 100%); color: white; padding: 12px 30px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; font-weight: 600; transition: transform 0.2s ease; }
        .btn-primary:hover { transform: translateY(-2px); }
        
        .btn-secondary { background: #ccc; color: #333; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; }
        .btn-secondary:hover { background: #bbb; }
        
        .success { color: #3c3; background: #efe; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: #c33; background: #fee; padding: 10px; border-radius: 5px; margin: 10px 0; }
        
        .card-item { background: white; padding: 15px; border-radius: 5px; border-left: 4px solid #00a8a8; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        .card-item-info h4 { margin-bottom: 5px; color: #333; }
        .card-item-info p { font-size: 13px; color: #666; margin: 3px 0; }
        
        .card-status { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-active { background: #efe; color: #3c3; }
        .status-inactive { background: #fdd; color: #c33; }
        .status-blocked { background: #fee; color: #c00; }
        
        #main-content { margin-left: 200px; padding: 90px 30px 30px 30px; transition: margin-left 0.3s ease; }
        #main-content.expanded { margin-left: 0; }
        
        @media (max-width: 768px) {
            #main-content { margin-left: 0; padding: 80px 15px 15px 15px; }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-qrcode"></i> RFID Card Management</h1>
            
            <div class="tabs">
                <button class="tab-button active" onclick="switchTab('scan')"><i class="fas fa-search"></i> Scan Card</button>
                <button class="tab-button" onclick="switchTab('register')"><i class="fas fa-plus-circle"></i> Register Card</button>
            </div>
            
            <div id="scan-tab" class="tab-content active">
                <h2>Scan Mother's RFID Card</h2>
                <div class="scan-box">
                    <label for="rfid-input"><i class="fas fa-hand-pointer"></i> Place RFID card on reader or enter card number:</label>
                    <input type="text" id="rfid-input" placeholder="Card will appear here..." autofocus>
                </div>
                <div id="message"></div>
                <div id="patient-details"></div>
            </div>
            
            <div id="register-tab" class="tab-content">
                <h2>Register New RFID Card</h2>
                <div class="register-form" style="background: #f9f9f9; padding: 30px; border-radius: 8px; margin: 20px 0;">
                    <h3>Register New Card</h3>
                    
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
                        <textarea id="card-notes" placeholder="Any additional notes..." rows="3"></textarea>
                    </div>
                    
                    <button onclick="registerCard()" class="btn-primary"><i class="fas fa-save"></i> Register Card</button>
                    <div id="register-message"></div>
                </div>
                
                <div id="registered-cards" style="margin-top: 40px;">
                    <h3>Recently Registered Cards</h3>
                    <div id="cards-list"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function switchTab(tab) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.tab-button').forEach(el => el.classList.remove('active'));
        document.getElementById(tab + '-tab').classList.add('active');
        event.target.closest('.tab-button').classList.add('active');
        if (tab === 'register') loadRegisteredCards();
    }

    document.getElementById('rfid-input').addEventListener('change', function() {
        const cardNumber = this.value.trim();
        if (!cardNumber) {
            document.getElementById('message').innerHTML = '<div class="error">Card number cannot be empty</div>';
            return;
        }
        fetch('/api/rfid/scan.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'card_number=' + encodeURIComponent(cardNumber)
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const m = data.mother;
                let html = '<div class="success">✓ Mother record found</div>';
                html += '<div style="margin: 20px 0; padding: 20px; background: #f9f9f9; border-radius: 8px;">';
                html += '<h3>' + m.first_name + ' ' + m.last_name + '</h3>';
                html += '<p><strong>Phone:</strong> ' + m.phone + '</p>';
                html += '<p><strong>Age:</strong> ' + getAge(m.date_of_birth) + ' years</p>';
                html += '<p><strong>RFID Card:</strong> ' + m.rfid_card_number + '</p></div>';
                document.getElementById('patient-details').innerHTML = html;
            } else {
                document.getElementById('message').innerHTML = '<div class="error">✗ ' + data.message + '</div>';
                document.getElementById('patient-details').innerHTML = '';
            }
            document.getElementById('rfid-input').value = '';
            document.getElementById('rfid-input').focus();
        })
        .catch(error => {
            document.getElementById('message').innerHTML = '<div class="error">Error: ' + error + '</div>';
        });
    });

    function registerCard() {
        const mid = document.getElementById('mother-select').value;
        const card = document.getElementById('new-rfid-card').value.trim();
        const status = document.getElementById('card-status').value;
        const notes = document.getElementById('card-notes').value.trim();
        
        if (!mid || !card) {
            document.getElementById('register-message').innerHTML = '<div class="error">Please select mother and enter card number</div>';
            return;
        }
        
        fetch('/api/rfid/register.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'mother_id=' + mid + '&card_number=' + encodeURIComponent(card) + '&status=' + status + '&notes=' + encodeURIComponent(notes)
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('register-message').innerHTML = '<div class="success">✓ Card registered successfully!</div>';
                if (data.card) showPrintOption(data.card);
                document.getElementById('new-rfid-card').value = '';
                document.getElementById('mother-select').value = '';
                document.getElementById('card-notes').value = '';
                setTimeout(loadRegisteredCards, 1000);
            } else {
                document.getElementById('register-message').innerHTML = '<div class="error">✗ ' + data.message + '</div>';
            }
        });
    }

    function showPrintOption(card) {
        let html = '<div style="padding: 15px; background: #e8f4f8; border: 1px solid #00a8a8; border-radius: 5px; margin: 15px 0;" id="print-box">';
        html += '<h4 style="margin: 0 0 10px 0; color: #00a8a8;">🖨️ Print Card</h4>';
        html += '<p style="margin: 0 0 15px 0; color: #333;">Print and give to mother</p>';
        html += '<button onclick="printCard(\'' + JSON.stringify(card).replace(/'/g, "\\'") + '\')" class="btn-primary" style="margin-right: 10px;">Print</button>';
        html += '<button onclick="document.getElementById(\'print-box\').remove()" class="btn-secondary">Skip</button>';
        html += '</div>';
        document.getElementById('register-message').innerHTML += html;
    }

    function printCard(cardData) {
        const card = JSON.parse(cardData);
        const w = window.open('', '', 'width=800,height=600');
        const html = `<!DOCTYPE html><html><head><style>
            body { font-family: Arial; display: flex; justify-content: center; align-items: center; min-height: 100vh; background: #f5f5f5; }
            .card { background: linear-gradient(135deg, #00a8a8 0%, #008080 100%); color: white; padding: 40px; border-radius: 12px; max-width: 500px; box-shadow: 0 8px 16px rgba(0,0,0,0.2); }
            .header { text-align: center; border-bottom: 2px solid rgba(255,255,255,0.3); padding-bottom: 15px; margin-bottom: 20px; }
            .header h2 { margin: 0; font-size: 20px; }
            .field { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.2); }
            .footer { text-align: center; padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.3); margin-top: 15px; font-size: 12px; }
        </style></head><body><div class="card">
            <div class="header"><h2>Clinical Care System</h2><p style="margin: 5px 0 0; font-size: 12px;">Mother & Child Health Card</p></div>
            <div class="field"><span><b>Card ID:</b></span><span>${card.card_number}</span></div>
            <div class="field"><span><b>Mother:</b></span><span>${card.first_name} ${card.last_name}</span></div>
            <div class="field"><span><b>Phone:</b></span><span>${card.phone}</span></div>
            <div class="field"><span><b>Valid From:</b></span><span>${new Date(card.created_at).toLocaleDateString()}</span></div>
            <div class="footer">⚠️ Keep this card safe</div>
        </div></body></html>`;
        w.document.write(html);
        w.document.close();
        w.print();
    }

    function loadRegisteredCards() {
        fetch('/api/rfid/registered-cards.php')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.cards.length > 0) {
                let html = '';
                data.cards.forEach(c => {
                    const sc = 'status-' + c.status.toLowerCase();
                    html += '<div class="card-item"><div class="card-item-info"><h4>' + c.first_name + ' ' + c.last_name + '</h4>';
                    html += '<p><strong>Card:</strong> ' + c.card_number + '</p><p><strong>Phone:</strong> ' + c.phone + '</p>';
                    html += '<p><strong>Registered:</strong> ' + new Date(c.created_at).toLocaleDateString() + '</p></div>';
                    html += '<span class="card-status ' + sc + '">' + c.status.toUpperCase() + '</span></div>';
                });
                document.getElementById('cards-list').innerHTML = html;
            } else {
                document.getElementById('cards-list').innerHTML = '<div style="text-align: center; padding: 30px; color: #999;">No registered cards yet</div>';
            }
        });
    }

    function getAge(dob) {
        const today = new Date(), birth = new Date(dob);
        let age = today.getFullYear() - birth.getFullYear();
        if (today.getMonth() < birth.getMonth() || (today.getMonth() === birth.getMonth() && today.getDate() < birth.getDate())) age--;
        return age;
    }
    </script>
</body>
</html>
