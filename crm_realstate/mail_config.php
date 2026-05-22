<?php
// SMTP Configuration from Database
require_once 'config.php';

function getMailSetting($pdo, $key, $default = '') {
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return ($row && !empty($row['setting_value'])) ? $row['setting_value'] : $default;
    } catch (PDOException $e) {
        return $default;
    }
}

define('SMTP_HOST', getMailSetting($pdo, 'smtp_host', 'smtp.gmail.com'));
define('SMTP_PORT', getMailSetting($pdo, 'smtp_port', '587'));
define('SMTP_USER', getMailSetting($pdo, 'smtp_user', ''));
define('SMTP_PASS', getMailSetting($pdo, 'smtp_user', '') ? getMailSetting($pdo, 'smtp_pass', '') : ''); // App Password
define('SMTP_FROM', getMailSetting($pdo, 'smtp_user', ''));
define('SMTP_FROM_NAME', getMailSetting($pdo, 'smtp_from_name', 'CRM Realstate'));
?>