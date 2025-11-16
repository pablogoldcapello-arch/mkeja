<?php
// src/config/config.php
session_start();

define('APP_NAME', 'M~Keja');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/mkeja/public/');

// M-Pesa Configuration (Mock for MVP)
define('MPESA_CALLBACK_URL', BASE_URL . 'mpesa_callback.php');
define('MPESA_CONSUMER_KEY', 'your_consumer_key');
define('MPESA_CONSUMER_SECRET', 'your_consumer_secret');

// Timezone
date_default_timezone_set('Africa/Nairobi');
?>