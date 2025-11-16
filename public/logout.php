<?php
// public/logout.php
require_once '../src/config/config.php';

// Destroy all session data
$_SESSION = array();
session_destroy();

// Redirect to login page
header("Location: login.php");
exit;
?>