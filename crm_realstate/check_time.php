<?php
require_once 'config.php';
date_default_timezone_set('UTC'); // Let's check UTC first
echo "PHP Time (UTC): " . date("Y-m-d H:i:s") . "\n";
date_default_timezone_set('Asia/Karachi'); // Assuming Pakistan time for user
echo "PHP Time (Asia/Karachi): " . date("Y-m-d H:i:s") . "\n";

$stmt = $pdo->query("SELECT NOW() as mysql_time");
$row = $stmt->fetch();
echo "MySQL Time: " . $row['mysql_time'] . "\n";

$stmt = $pdo->query("SELECT email, reset_otp, otp_expiry FROM users WHERE email = 'abamir042@gmail.com'");
$user = $stmt->fetch();
if ($user) {
    echo "User Email: " . $user['email'] . "\n";
    echo "DB OTP: " . $user['reset_otp'] . "\n";
    echo "DB Expiry: " . $user['otp_expiry'] . "\n";
} else {
    echo "User not found in DB\n";
}
?>