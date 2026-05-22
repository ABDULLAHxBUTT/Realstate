<?php
// COMPLETE SETUP SCRIPT
// Run this in browser: http://localhost/realstate/complete_setup.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$username = 'root';
$password = '';
$db_name = 'crm_realstate';

echo "<h1>Complete System Setup</h1>";

try {
    // Step 1: Connect to MySQL server (without database)
    echo "<h2>Step 1: Connecting to MySQL...</h2>";
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✓ Connected to MySQL successfully!</p>";

    // Step 2: Create database
    echo "<h2>Step 2: Creating database '$db_name'...</h2>";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$db_name`");
    echo "<p style='color: green;'>✓ Database created/selected!</p>";

    // Step 3: Create CRM tables
    echo "<h2>Step 3: Creating CRM tables...</h2>";
    
    // Users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'manager', 'sales_agent') DEFAULT 'sales_agent',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "<p>✓ Users table created</p>";

    // Leads table
    $pdo->exec("CREATE TABLE IF NOT EXISTS leads (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(150),
        phone VARCHAR(30),
        source VARCHAR(100),
        status ENUM('New', 'Assigned', 'Contacted', 'Follow-up', 'Interested', 'Closed', 'Lost') DEFAULT 'New',
        assigned_to INT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");
    echo "<p>✓ Leads table created</p>";

    // Properties table
    $pdo->exec("CREATE TABLE IF NOT EXISTS properties (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        developer VARCHAR(255),
        project_name VARCHAR(255),
        price_min DECIMAL(15, 2),
        price_max DECIMAL(15, 2),
        type ENUM('Villa', 'Apartment', 'Townhouse', 'Penthouse', 'Land') NOT NULL,
        status ENUM('Available', 'Reserved', 'Sold') DEFAULT 'Available',
        location VARCHAR(255),
        bedrooms INT,
        bathrooms INT,
        area_sqft INT,
        image_url VARCHAR(255),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "<p>✓ Properties table created</p>";

    // System settings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS system_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "<p>✓ System settings table created</p>";

    // Step 4: Create Accounting tables
    echo "<h2>Step 4: Creating Accounting tables...</h2>";
    
    // Key-value store for accounting
    $pdo->exec("CREATE TABLE IF NOT EXISTS kv_store (
        id INT AUTO_INCREMENT PRIMARY KEY,
        k VARCHAR(100) NOT NULL UNIQUE,
        v LONGTEXT NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "<p>✓ kv_store table created</p>";

    // Accounting users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users_acc (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) UNIQUE NOT NULL,
        email VARCHAR(255) UNIQUE,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(50) NOT NULL,
        permissions JSON,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "<p>✓ Accounting users table created</p>";

    // Chart of Accounts
    $pdo->exec("CREATE TABLE IF NOT EXISTS accounts_acc (
        id BIGINT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        code VARCHAR(50) UNIQUE NOT NULL,
        type VARCHAR(50) NOT NULL,
        balance DECIMAL(15, 2) DEFAULT 0,
        displaySubcategory VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "<p>✓ Chart of Accounts table created</p>";

    // Transactions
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
    ) ENGINE=InnoDB");
    echo "<p>✓ Transactions table created</p>";

    // Bulk transactions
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
    ) ENGINE=InnoDB");
    echo "<p>✓ Bulk transactions table created</p>";

    // Step 5: Create Admin User for CRM
    echo "<h2>Step 5: Creating CRM Admin User...</h2>";
    
    $checkAdmin = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($checkAdmin == 0) {
        $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['Admin', 'admin@crm.com', $adminPass, 'admin']);
        echo "<p style='color: green;'>✓ CRM Admin created!</p>";
    } else {
        echo "<p style='color: orange;'>✓ CRM Admin already exists!</p>";
    }

    // Step 6: Create Admin User for Accounting
    echo "<h2>Step 6: Creating Accounting Admin User...</h2>";
    
    $checkAccAdmin = $pdo->query("SELECT COUNT(*) FROM users_acc WHERE username = 'admin'")->fetchColumn();
    if ($checkAccAdmin == 0) {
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
        echo "<p style='color: green;'>✓ Accounting Admin created!</p>";
    } else {
        echo "<p style='color: orange;'>✓ Accounting Admin already exists!</p>";
    }

    // Step 7: Insert default settings
    echo "<h2>Step 7: Inserting default settings...</h2>";
    
    $default_settings = [
        'brand_name' => 'CRM Realstate',
        'site_address' => '123 Business Avenue, DXB',
        'site_email' => 'info@crmrealstate.com',
        'site_phone' => '+971 50 000 0000'
    ];
    
    foreach ($default_settings as $key => $value) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
        $stmt->execute([$key, $value]);
    }
    echo "<p style='color: green;'>✓ Default settings inserted!</p>";

    echo "<hr>";
    echo "<h2 style='color: green;'>✅ SETUP COMPLETE!</h2>";
    echo "<h3>Your Login Credentials:</h3>";
    echo "<table style='border: 1px solid #ccc; padding: 10px;'>";
    echo "<tr><td><strong>CRM Email:</strong></td><td>admin@crm.com</td></tr>";
    echo "<tr><td><strong>CRM Password:</strong></td><td>admin123</td></tr>";
    echo "<tr><td><strong>Accounting Username:</strong></td><td>admin</td></tr>";
    echo "<tr><td><strong>Accounting Password:</strong></td><td>admin123</td></tr>";
    echo "</table>";
    echo "<br>";
    echo "<a href='crm_realstate/login.php' style='font-size: 20px; padding: 10px 20px; background: #7E061B; color: white; text-decoration: none; border-radius: 5px;'>Go to CRM Login →</a>";

} catch (PDOException $e) {
    echo "<h2 style='color: red;'>❌ ERROR!</h2>";
    echo "<p><strong>Message:</strong> " . $e->getMessage() . "</p>";
    echo "<p>Please make sure:</p>";
    echo "<ul>";
    echo "<li>XAMPP is running</li>";
    echo "<li>MySQL is started</li>";
    echo "<li>Your MySQL credentials are correct (root with no password)</li>";
    echo "</ul>";
}
?>