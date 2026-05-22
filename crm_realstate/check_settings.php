<?php
$pdo = new PDO('mysql:host=localhost;dbname=crm_realstate', 'root', '');
$stmt = $pdo->query("SELECT * FROM system_settings");
$settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($settings);
?>