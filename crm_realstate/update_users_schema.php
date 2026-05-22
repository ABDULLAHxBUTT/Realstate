<?php
require_once 'config.php';

try {
    if ($pdo !== null) {
        // Add earnings fields to users table
        $pdo->exec("ALTER TABLE users 
            ADD COLUMN employment_type ENUM('Fixed Salary', 'Commission Only', 'Hybrid') DEFAULT 'Fixed Salary' AFTER role,
            ADD COLUMN salary DECIMAL(15, 2) DEFAULT NULL AFTER employment_type,
            ADD COLUMN commission_percent DECIMAL(5, 2) DEFAULT NULL AFTER salary;");
        echo "Successfully added earnings fields to 'users' table.<br>";
    } else {
        echo "Database connection failed!";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>