<?php
// Create Admin User Script
// Run this file in browser: http://localhost/realstate/create_admin.php

$host = 'localhost';
$username = 'root';
$password = '';
$db_name = 'crm_realstate';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h2>Creating Admin User...</h2>";

    // Check if admin already exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'admin' OR email = 'admin@crm.com'");
    $stmt->execute();
    $existing_admin = $stmt->fetch();

    if ($existing_admin) {
        echo "<p style='color: orange;'>Admin already exists!</p>";
        echo "<p><strong>Email:</strong> " . $existing_admin['email'] . "</p>";
        echo "<p><strong>Username:</strong> " . $existing_admin['username'] . "</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
    } else {
        // Create new admin
        $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['Admin', 'admin@crm.com', $adminPass, 'admin']);
        
        echo "<p style='color: green;'><strong>Admin created successfully!</strong></p>";
        echo "<p><strong>Email:</strong> admin@crm.com</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
    }

    echo "<hr>";
    echo "<h3>Login Credentials:</h3>";
    echo "<p><strong>Email:</strong> admin@crm.com</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    echo "<hr>";
    echo "<a href='crm_realstate/login.php' style='font-size: 18px;'>Go to Login Page →</a>";

} catch (PDOException $e) {
    echo "<h2 style='color: red;'>Error: " . $e->getMessage() . "</h2>";
    echo "<p>Please make sure your database 'crm_realstate' exists and you have the correct credentials.</p>";
}
?>