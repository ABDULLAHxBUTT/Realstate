<?php
require_once 'config.php';
try {
    echo "--- Table Structure (users) ---\n";
    $stmt = $pdo->query("DESCRIBE users");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }
    
    echo "\n--- Current Users and Roles ---\n";
    $stmt = $pdo->query("SELECT id, username, email, role FROM users");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>