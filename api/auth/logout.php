<?php
/**
 * Logout API Endpoint
 */

require_once '../../config/database.php';
require_once '../../includes/Auth.php';

$auth = new Auth($conn);
$auth->logout();

// Redirect silently to home page
header('Location: /clinical%20care%20system/', true, 302);
exit;
