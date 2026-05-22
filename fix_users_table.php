<?php
// Fix Users Table Script
// Run this: http://localhost/realstate/fix_users_table.php

$host = 'localhost';
$username = 'root';
$password = '';
$db_name = 'crm_realstate';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h1>Fixing Users Table...</h1>";

    // Add accounting fields to users table
    echo "<h2>Step 1: Adding Accounting Fields to Users Table</h2>";
    
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN email_acc VARCHAR(255) UNIQUE AFTER email");
        echo "<p>✓ Added email_acc field</p>";
    } catch (Exception $e) {
        echo "<p>email_acc already exists</p>";
    }
    
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN password_acc VARCHAR(255) AFTER password");
        echo "<p>✓ Added password_acc field</p>";
    } catch (Exception $e) {
        echo "<p>password_acc already exists</p>";
    }
    
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN role_acc VARCHAR(50) AFTER role");
        echo "<p>✓ Added role_acc field</p>";
    } catch (Exception $e) {
        echo "<p>role_acc already exists</p>";
    }
    
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN permissions_acc JSON AFTER role_acc");
        echo "<p>✓ Added permissions_acc field</p>";
    } catch (Exception $e) {
        echo "<p>permissions_acc already exists</p>";
    }
    
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN status VARCHAR(20) DEFAULT 'active' AFTER permissions_acc");
        echo "<p>✓ Added status field</p>";
    } catch (Exception $e) {
        echo "<p>status already exists</p>";
    }

    // Update existing admin with accounting info
    echo "<h2>Step 2: Updating Admin with Accounting Details</h2>";
    
    $adminPassAcc = 'admin123';
    $permissions = json_encode([
        'view_transactions' => true,
        'create_transactions' => true,
        'edit_transactions' => true,
        'delete_transactions' => true,
        'view_reports' => true,
        'download_reports' => true,
        'manage_users' => true
    ]);
    
    $stmt = $pdo->prepare("UPDATE users SET 
        email_acc = 'admin@example.com',
        password_acc = ?,
        role_acc = 'admin',
        permissions_acc = ?,
        status = 'active'
        WHERE role = 'admin'");
    $stmt->execute([$adminPassAcc, $permissions]);
    echo "<p>✓ Admin updated with accounting details</p>";

    // Make sure we have the accounting tables too
    echo "<h2>Step 3: Ensuring Accounting Tables Exist</h2>";
    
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
    echo "<p>✓ users_acc table ready</p>";

    // Copy admin to users_acc
    $check = $pdo->query("SELECT COUNT(*) FROM users_acc WHERE username = 'admin'")->fetchColumn();
    if ($check == 0) {
        $stmt = $pdo->prepare("INSERT INTO users_acc (username, email, password, role, permissions) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['admin', 'admin@example.com', 'admin123', 'admin', $permissions]);
        echo "<p>✓ Admin added to users_acc</p>";
    } else {
        echo "<p>✓ Admin already exists in users_acc</p>";
    }

    echo "<hr>";
    echo "<h2 style='color: green;'>✅ ALL DONE!</h2>";
    echo "<h3>Now go to: <a href='crm_realstate/login.php'>CRM Login</a></h3>";
    echo "<p>Use: <strong>admin@crm.com</strong> / <strong>admin123</strong></p>";
    echo "<p>After login, click Accounting and it will work!</p>";

} catch (PDOException $e) {
    echo "<h2 style='color: red;'>ERROR!</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>