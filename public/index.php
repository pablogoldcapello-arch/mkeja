<?php
// public/index.php
require_once '../src/config/config.php';
require_once '../src/config/database.php';

$database = new Database();
$db = $database->getConnection();

// Check if user is logged in
if (!isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) != 'login.php') {
    header("Location: login.php");
    exit;
}

// Route based on user role
if (isset($_SESSION['user_role'])) {
    switch ($_SESSION['user_role']) {
        case 'landlord':
            header("Location: landlord/dashboard.php");
            break;
        case 'manager':
            header("Location: manager/dashboard.php");
            break;
        case 'tenant':
            header("Location: tenant/dashboard.php");
            break;
        default:
            header("Location: login.php");
            break;
    }
} else {
    header("Location: login.php");
}
exit;
?>