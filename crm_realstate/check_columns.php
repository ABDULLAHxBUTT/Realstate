<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=crm_realstate', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("DESCRIBE properties");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Columns in 'properties' table:\n";
    foreach ($columns as $column) {
        echo "- $column\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
