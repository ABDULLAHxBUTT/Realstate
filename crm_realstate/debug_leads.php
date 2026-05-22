<?php
require_once 'config.php';
$stmt = $pdo->query("SELECT id, name, status, assigned_to, created_at FROM leads ORDER BY id DESC");
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
file_put_contents('debug_output.txt', print_r($results, true));
?>