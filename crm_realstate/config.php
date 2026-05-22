<?php
// Set Timezone
date_default_timezone_set('Asia/Karachi');

// ============================================
// SMART ENVIRONMENT DETECTION & CONFIG
// ============================================
$isCLI = php_sapi_name() === 'cli';
$httpHost = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';

// Detect environment
$isLocalhost = $isCLI || (
    strpos($httpHost, 'localhost') !== false ||
    strpos($httpHost, '127.0.0.1') !== false ||
    strpos($httpHost, '::1') !== false
);

// Set database credentials based on environment
if ($isLocalhost) {
    // ========== LOCALHOST CONFIGURATION ==========
    $host = 'localhost';
    $db_name = 'crm_realstate';
    $username = 'root';
    $password = '';
    $ENV = 'LOCALHOST';
} else {
    // ========== LIVE SERVER CONFIGURATION (UPDATE THIS FOR CLIENT) ==========
    $host = 'localhost'; // Usually 'localhost' on cPanel
    $db_name = ''; // Client's database name (e.g., client_crmrealstate)
    $username = ''; // Client's database username
    $password = ''; // Client's database password
    $ENV = 'PRODUCTION';
}

// ============================================
// DATABASE CONNECTION
// ============================================
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pdo = null;
    $db_error = $e->getMessage();
}

require_once __DIR__ . '/includes/user_friendly_errors.php';
require_once __DIR__ . '/includes/app_paths.php';
?>