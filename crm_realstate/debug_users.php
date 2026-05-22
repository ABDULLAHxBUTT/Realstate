<?php
require_once 'config.php';
$stmt = $pdo->query("SELECT id, username, role FROM users");
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
file_put_contents('debug_users.txt', print_r($results, true));
?>