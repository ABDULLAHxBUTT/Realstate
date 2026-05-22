<?php
require_once 'config.php';

try {
    if ($pdo !== null) {
        // Add OTP fields to users table
        $pdo->exec("ALTER TABLE users 
            ADD COLUMN reset_otp VARCHAR(6) DEFAULT NULL AFTER created_at,
            ADD COLUMN otp_expiry DATETIME DEFAULT NULL AFTER reset_otp;");
        echo "Successfully added OTP fields to 'users' table.<br>";
    } else {
        echo "Database connection failed!";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>