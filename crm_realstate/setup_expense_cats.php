<?php
require_once 'config.php';

echo "<h2>Adding expense categories table...</h2>";

try {
    // Create expense_categories table
    echo "<p>1. Creating expense_categories table...</p>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS expense_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Insert default categories
    echo "<p>2. Inserting default categories...</p>";
    $default_categories = [
        'Construction',
        'Materials',
        'Labor',
        'Legal Fees',
        'Permits',
        'Marketing',
        'Insurance',
        'Taxes',
        'Utilities',
        'Maintenance',
        'Other'
    ];
    
    foreach ($default_categories as $cat) {
        try {
            $stmt = $pdo->prepare("INSERT IGNORE INTO expense_categories (name) VALUES (?)");
            $stmt->execute([$cat]);
        } catch (Exception $e) {
            // Ignore if already exists
        }
    }
    
    echo "<p style='color:green;'>✓ Done!</p>";
    echo "<h2 style='color:green;'>Expense categories setup complete!</h2>";
    echo "<p><a href='admin/dashboard.php'>Go to Dashboard</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
}
?>