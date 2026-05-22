<?php
require_once 'config.php';

echo "<h2>Setting up database tables...</h2>";

try {
    // 1. Add total_expenses column to properties table
    echo "<p>1. Adding total_expenses to properties table...</p>";
    $pdo->exec("ALTER TABLE properties ADD COLUMN IF NOT EXISTS total_expenses DECIMAL(15,2) DEFAULT 0.00");
    echo "<p style='color:green;'>✓ Done!</p>";

    // 2. Create vendors table
    echo "<p>2. Creating vendors table...</p>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS vendors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        phone VARCHAR(50),
        email VARCHAR(255),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "<p style='color:green;'>✓ Done!</p>";

    // 3. Create investors table
    echo "<p>3. Creating investors table...</p>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS investors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        phone VARCHAR(50),
        email VARCHAR(255),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "<p style='color:green;'>✓ Done!</p>";

    // 4. Create property_investors table (many-to-many)
    echo "<p>4. Creating property_investors table...</p>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS property_investors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        property_id INT NOT NULL,
        investor_id INT NOT NULL,
        investment_amount DECIMAL(15,2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
        FOREIGN KEY (investor_id) REFERENCES investors(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "<p style='color:green;'>✓ Done!</p>";

    // 5. Create expenses table
    echo "<p>5. Creating expenses table...</p>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS expenses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        property_id INT NOT NULL,
        vendor_id INT,
        expense_date DATE NOT NULL,
        description TEXT NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        category VARCHAR(100),
        payment_method VARCHAR(50),
        reference_number VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
        FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "<p style='color:green;'>✓ Done!</p>";

    echo "<h2 style='color:green;'>All tables created successfully!</h2>";
    echo "<p><a href='admin/dashboard.php'>Go to Dashboard</a></p>";

} catch (PDOException $e) {
    echo "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
}
?>