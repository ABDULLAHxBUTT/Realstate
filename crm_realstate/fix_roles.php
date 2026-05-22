<?php
require_once 'config.php';
$pdo->exec("UPDATE users SET role = 'sales_agent' WHERE role = '' OR role IS NULL OR role NOT IN ('admin', 'manager', 'sales_agent')");
echo "Users roles updated.";
?>