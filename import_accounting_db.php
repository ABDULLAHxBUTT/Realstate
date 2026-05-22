<?php
// Import Accounting Database Script
// Run this: http://localhost/realstate/import_accounting_db.php

$host = 'localhost';
$username = 'root';
$password = '';
$db_name = 'crm_realstate';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h1>Importing Accounting Database...</h1>";

    // Read and execute acc.sql
    $sql_file = __DIR__ . '/Acc/acc.sql';
    if (file_exists($sql_file)) {
        $sql = file_get_contents($sql_file);
        
        // Replace table names to use _acc suffix to avoid conflict
        $sql = str_replace('CREATE TABLE `accounts`', 'CREATE TABLE IF NOT EXISTS `accounts_acc`', $sql);
        $sql = str_replace('CREATE TABLE `bulk_transactions`', 'CREATE TABLE IF NOT EXISTS `bulk_transactions_acc`', $sql);
        $sql = str_replace('CREATE TABLE `kv_store`', 'CREATE TABLE IF NOT EXISTS `kv_store_acc`', $sql);
        $sql = str_replace('CREATE TABLE `transactions`', 'CREATE TABLE IF NOT EXISTS `transactions_acc`', $sql);
        $sql = str_replace('CREATE TABLE `users`', 'CREATE TABLE IF NOT EXISTS `users_acc`', $sql);
        
        // Also replace INSERT statements
        $sql = str_replace('INSERT INTO `accounts`', 'INSERT IGNORE INTO `accounts_acc`', $sql);
        $sql = str_replace('INSERT INTO `bulk_transactions`', 'INSERT IGNORE INTO `bulk_transactions_acc`', $sql);
        $sql = str_replace('INSERT INTO `kv_store`', 'INSERT IGNORE INTO `kv_store_acc`', $sql);
        $sql = str_replace('INSERT INTO `transactions`', 'INSERT IGNORE INTO `transactions_acc`', $sql);
        $sql = str_replace('INSERT INTO `users`', 'INSERT IGNORE INTO `users_acc`', $sql);
        
        // Execute the SQL
        $pdo->exec($sql);
        echo "<p style='color: green;'>✓ Accounting tables imported successfully!</p>";
        
    } else {
        echo "<p style='color: red;'>✗ acc.sql file not found!</p>";
    }

    // Make sure admin user exists in users_acc
    echo "<h2>Step 2: Ensuring Admin User Exists...</h2>";
    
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
        echo "<p style='color: green;'>✓ Admin user added to users_acc!</p>";
    } else {
        echo "<p style='color: orange;'>✓ Admin already exists!</p>";
    }

    echo "<hr>";
    echo "<h2 style='color: green;'>✅ ALL DONE!</h2>";
    echo "<h3>Now go to CRM, login, and click Accounting!</h3>";
    echo "<p>Credentials: admin@crm.com / admin123</p>";

} catch (PDOException $e) {
    echo "<h2 style='color: red;'>ERROR!</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>