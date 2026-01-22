<?php
/**
 * Mothers List Page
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

$page = $_GET['page'] ?? 1;
$search = $_GET['search'] ?? '';
$limit = 20;
$offset = ($page - 1) * $limit;

$mother_obj = new Mother($conn);

if ($search) {
    $results = $mother_obj->search($search, 100);
} else {
    $results = $mother_obj->getAll($limit, $offset);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mothers List - Clinical Care System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; margin-top: 80px; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); }
        h1 { margin-bottom: 20px; color: #333; }
        .search-box { margin: 20px 0; display: flex; gap: 10px; }
        .search-box input { flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .search-box button { background: #00a8a8; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; font-weight: 600; }
        tr:hover { background: #f9f9f9; }
        .btn { padding: 6px 12px; background: #00a8a8; color: white; text-decoration: none; border-radius: 4px; font-size: 12px; }
        .btn:hover { background: #008080; }
        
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
            
            .search-box {
                flex-direction: column;
            }
            
            table {
                font-size: 14px;
            }
            
            .container {
                margin-top: 0;
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div id="main-content">
        <div class="container">
            <h1><i class="fas fa-users"></i> Mothers List</h1>
    </div>
    
    <div class="container">
        <h1>All Registered Mothers</h1>
        
        <div class="search-box">
            <input type="text" id="search-input" placeholder="Search by name, phone, or RFID card...">
            <button onclick="searchMothers()">Search</button>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>RFID Card</th>
                    <th>Age</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($results && $results->num_rows > 0) {
                    while ($row = $results->fetch_assoc()) {
                        $age = date_diff(date_create($row['date_of_birth']), date_create('today'))->y;
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['phone']) . '</td>';
                        echo '<td><code>' . htmlspecialchars($row['rfid_card_number'] ?? 'N/A') . '</code></td>';
                        echo '<td>' . $age . '</td>';
                        echo '<td>' . ($row['is_active'] ? '✓ Active' : '✗ Inactive') . '</td>';
                        echo '<td><a href="/pages/mother-details.php?id=' . $row['id'] . '" class="btn">View</a></td>';
                        echo '</tr>';
                    }
                } else {
                    echo '<tr><td colspan="6">No mothers found</td></tr>';
                }
                ?>
            </tbody>
        </table>
        </div>
    </div>
    
    <script>
        function searchMothers() {
            const search = document.getElementById('search-input').value;
            window.location.href = '/pages/mothers.php?search=' + encodeURIComponent(search);
        }
    </script>
</body>
</html>
