<?php
require_once 'config.php';

try {
    // Check if system_settings table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'system_settings'");
    $exists = $stmt->rowCount() > 0;

    if (!$exists) {
        $pdo->exec("CREATE TABLE system_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(50) UNIQUE NOT NULL,
            setting_value TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        echo "Table 'system_settings' created.\n";
    }

    // Add SMTP settings if not exists
    $settings = [
        'brand_name' => 'CRM Realstate',
        'logo_path' => '',
        'favicon_path' => '',
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => '587',
        'smtp_user' => '',
        'smtp_pass' => '',
        'smtp_from_name' => 'CRM Realstate'
    ];

    foreach ($settings as $key => $value) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
        $stmt->execute([$key, $value]);
    }
    
    echo "SMTP settings initialized in database.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>