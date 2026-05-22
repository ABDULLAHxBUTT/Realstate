<?php
// SAFE Accounting Setup Script
// Run this: http://localhost/realstate/safe_setup.php

$host = 'localhost';
$username = 'root';
$password = '';
$db_name = 'crm_realstate';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h1>Safe Accounting Setup</h1>";

    // Create accounting tables one by one
    echo "<h2>Step 1: Creating Accounting Tables...</h2>";
    
    // Users Table for Accounting
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS users_acc (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) UNIQUE NOT NULL,
            email VARCHAR(255) UNIQUE,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) NOT NULL,
            permissions JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        echo "<p>✓ users_acc table created</p>";
    } catch (Exception $e) {
        echo "<p>users_acc already exists</p>";
    }
    
    // Chart of Accounts
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS accounts_acc (
            id BIGINT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            code VARCHAR(50) UNIQUE NOT NULL,
            type VARCHAR(50) NOT NULL,
            displaySubcategory VARCHAR(255),
            balance DECIMAL(15, 2) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        echo "<p>✓ accounts_acc table created</p>";
    } catch (Exception $e) {
        echo "<p>accounts_acc already exists</p>";
    }
    
    // Transactions
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS transactions_acc (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            date DATE NOT NULL,
            description VARCHAR(255),
            debitAccountId BIGINT,
            creditAccountId BIGINT,
            amount DECIMAL(15, 2) NOT NULL,
            reference VARCHAR(100),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (date),
            INDEX (debitAccountId),
            INDEX (creditAccountId)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        echo "<p>✓ transactions_acc table created</p>";
    } catch (Exception $e) {
        echo "<p>transactions_acc already exists</p>";
    }
    
    // Bulk Transactions
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS bulk_transactions_acc (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            batch_id VARCHAR(100) NOT NULL,
            date DATE NOT NULL,
            description VARCHAR(255),
            debitAccountId BIGINT,
            creditAccountId BIGINT,
            amount DECIMAL(15, 2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (batch_id),
            INDEX (date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        echo "<p>✓ bulk_transactions_acc table created</p>";
    } catch (Exception $e) {
        echo "<p>bulk_transactions_acc already exists</p>";
    }
    
    // Key-Value Store
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS kv_store_acc (
            id INT AUTO_INCREMENT PRIMARY KEY,
            k VARCHAR(100) NOT NULL UNIQUE,
            v LONGTEXT NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        echo "<p>✓ kv_store_acc table created</p>";
    } catch (Exception $e) {
        echo "<p>kv_store_acc already exists</p>";
    }

    // Add admin to users_acc
    echo "<h2>Step 2: Adding Admin User...</h2>";
    
    $check = $pdo->query("SELECT COUNT(*) FROM users_acc WHERE username = 'admin'")->fetchColumn();
    if ($check == 0) {
        $permissions = json_encode([
            'view_transactions' => true,
            'create_transactions' => true,
            'edit_transactions' => true,
            'delete_transactions' => true,
            'view_reports' => true,
            'download_reports' => true,
            'manage_users' => true
        ]);
        
        $stmt = $pdo->prepare("INSERT INTO users_acc (username, email, password, role, permissions) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['admin', 'admin@example.com', 'admin123', 'admin', $permissions]);
        echo "<p style='color: green;'>✓ Admin user added!</p>";
    } else {
        echo "<p>✓ Admin already exists!</p>";
    }

    echo "<hr>";
    echo "<h2 style='color: green;'>✅ SAFE SETUP COMPLETE!</h2>";
    echo "<h3>Now go to CRM, login, and click Accounting!</h3>";

} catch (PDOException $e) {
    echo "<h2 style='color: red;'>ERROR!</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>