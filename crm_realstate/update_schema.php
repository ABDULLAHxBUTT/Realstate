<?php
require_once 'config.php';

try {
    if ($pdo !== null) {
        // Add requirements column
        $pdo->exec("ALTER TABLE leads ADD COLUMN requirements TEXT AFTER source;");
        echo "Successfully added 'requirements' column to 'leads' table.<br>";
    } else {
        echo "Database connection failed!";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>