<?php
require 'config.php';
$stmt = $pdo->query('DESCRIBE lead_history');
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}
?>