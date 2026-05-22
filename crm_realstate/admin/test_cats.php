<?php
require_once dirname(__DIR__) . '/config.php';

echo "<h2>Checking expense_categories table...</h2>";

try {
    // Check if table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'expense_categories'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color:green;'>✓ Table exists!</p>";
        
        // Fetch existing categories
        $cats = $pdo->query("SELECT * FROM expense_categories")->fetchAll();
        echo "<p>Found " . count($cats) . " categories:</p>";
        echo "<ul>";
        foreach ($cats as $cat) {
            echo "<li>ID: {$cat['id']} - {$cat['name']}</li>";
        }
        echo "</ul>";
        
        // Test adding a category
        echo "<p>Testing add category...</p>";
        $test_name = "Test Category " . time();
        $insert = $pdo->prepare("INSERT INTO expense_categories (name) VALUES (?)");
        $insert->execute([$test_name]);
        echo "<p style='color:green;'>✓ Test category added: {$test_name}</p>";
        
    } else {
        echo "<p style='color:red;'>Table doesn't exist!</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
}
?>