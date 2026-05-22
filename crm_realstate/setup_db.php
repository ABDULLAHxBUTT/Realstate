<?php
/**
 * CRM Realstate - Database Setup Script
 * Is file ko browser mein run karein (http://localhost/crm_realstate/setup_db.php)
 * Yeh script database aur tables khud bana dega.
 */

$host = 'localhost';
$username = 'root';
$password = '';
$db_name = 'crm_realstate';

try {
    // 1. Connection without database selection
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. Create Database
    echo "Creating database '$db_name'...<br>";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$db_name`");
    echo "Database created/selected successfully.<br><br>";

    // 3. Create Users Table
    echo "Creating 'users' table...<br>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'manager', 'sales_agent') DEFAULT 'sales_agent',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");

    // 4. Create Leads Table
    echo "Creating 'leads' table...<br>";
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
    ) ENGINE=InnoDB;");

    // 5. Create Lead History Table
    echo "Creating 'lead_history' table...<br>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS lead_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lead_id INT NOT NULL,
        user_id INT,
        action VARCHAR(255) NOT NULL,
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;");

    // 6. Create Properties Table
    echo "Creating 'properties' table...<br>";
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
    ) ENGINE=InnoDB;");

    // 7. Create Property Leads (Link table)
    echo "Creating 'property_leads' link table...<br>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS property_leads (
        property_id INT NOT NULL,
        lead_id INT NOT NULL,
        PRIMARY KEY (property_id, lead_id),
        FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
        FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");

    // 8. Add Default Admin if not exists
    $checkAdmin = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($checkAdmin == 0) {
        echo "Adding default admin user...<br>";
        $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO users (username, email, password, role) VALUES ('Admin', 'admin@crm.com', '$adminPass', 'admin')");
        echo "<b>Default Login:</b> admin@crm.com / admin123<br>";
    }

    echo "<br><h3 style='color: green;'>Setup Complete!</h3>";
    echo "<a href='index.php'>Go to Landing Page</a> | <a href='login.php'>Go to Login</a>";

} catch (PDOException $e) {
    die("<h3 style='color: red;'>Error: " . $e->getMessage() . "</h3>");
}
?>