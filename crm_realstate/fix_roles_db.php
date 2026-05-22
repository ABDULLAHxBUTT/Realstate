<?php
require_once 'config.php';

try {
    // 1. Alter the table to allow new roles
    echo "Altering table users...\n";
    $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'manager', 'sales_agent') DEFAULT 'sales_agent'");
    echo "Table altered successfully.\n";

    // 2. Update existing users based on their usernames/emails to restore correct roles
    echo "Updating existing user roles...\n";
    
    // Update manager
    $pdo->exec("UPDATE users SET role = 'manager' WHERE email = 'manager@gmail.com' OR username LIKE '%manager%'");
    
    // Update agents
    $pdo->exec("UPDATE users SET role = 'sales_agent' WHERE username LIKE 'agent%' OR email LIKE 'agent%' OR username = 'agent3'");
    
    echo "Users updated successfully.\n";

    // 3. Verify changes
    echo "\n--- Updated Users and Roles ---\n";
    $stmt = $pdo->query("SELECT id, username, email, role FROM users");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>