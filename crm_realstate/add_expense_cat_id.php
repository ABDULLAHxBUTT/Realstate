<?php
require_once 'config.php';

echo "<h2>Adding category_id to expenses table...</h2>";

try {
    // Add category_id column
    echo "<p>1. Adding category_id column...</p>";
    try {
        $pdo->exec("ALTER TABLE expenses ADD COLUMN category_id INT NULL AFTER category");
    } catch (Exception $e) {
        echo "<p style='color:orange;'>Column might already exist</p>";
    }
    
    // Add foreign key
    try {
        $pdo->exec("ALTER TABLE expenses ADD FOREIGN KEY (category_id) REFERENCES expense_categories(id) ON DELETE SET NULL");
    } catch (Exception $e) {
        echo "<p style='color:orange;'>Foreign key might already exist</p>";
    }
    
    echo "<p style='color:green;'>✓ Done!</p>";
    echo "<h2 style='color:green;'>Update complete!</h2>";
    echo "<p><a href='admin/dashboard.php'>Go to Dashboard</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
}
?>