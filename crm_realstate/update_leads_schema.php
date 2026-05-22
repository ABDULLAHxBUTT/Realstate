<?php
require_once 'config.php';

try {
    if ($pdo !== null) {
        // Add closing_amount column to leads table
        $pdo->exec("ALTER TABLE leads ADD COLUMN closing_amount DECIMAL(15, 2) DEFAULT NULL AFTER status;");
        echo "Successfully added 'closing_amount' column to 'leads' table.<br>";
    } else {
        echo "Database connection failed!";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>