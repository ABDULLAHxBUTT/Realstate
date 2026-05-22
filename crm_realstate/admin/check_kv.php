<?php
require_once dirname(__DIR__) . '/config.php';

echo "<h2>Checking kv_store for accounts...</h2>";

try {
    // Check kv_store
    $stmt = $pdo->prepare("SELECT * FROM kv_store WHERE k = 'accounts'");
    $stmt->execute();
    $kv = $stmt->fetch();
    
    if ($kv) {
        echo "<p>Found kv_store entry!</p>";
        echo "<pre>";
        print_r(json_decode($kv['v'], true));
        echo "</pre>";
    } else {
        echo "<p>No kv_store entry for accounts!</p>";
    }
    
    // Check accounts_acc
    echo "<h3>accounts_acc table:</h3>";
    $stmt_acc = $pdo->query("SELECT * FROM accounts_acc");
    $accs = $stmt_acc->fetchAll();
    echo "<pre>";
    print_r($accs);
    echo "</pre>";
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
}
?>