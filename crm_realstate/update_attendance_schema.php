<?php
require_once 'config.php';

try {
    if ($pdo === null) {
        throw new Exception("Database connection failed.");
    }

    // Create attendance table
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        date DATE NOT NULL,
        status ENUM('working', 'break', 'completed') DEFAULT 'completed',
        total_seconds INT DEFAULT 0,
        last_action_time DATETIME DEFAULT NULL,
        check_in DATETIME DEFAULT NULL,
        check_out DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");

    // Create attendance_logs table
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        attendance_id INT NOT NULL,
        action ENUM('check_in', 'break_start', 'break_end', 'check_out') NOT NULL,
        action_time DATETIME NOT NULL,
        action_note VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (attendance_id) REFERENCES attendance(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");

    // Backward compatibility: add reason column if logs table already existed
    try {
        $pdo->exec("ALTER TABLE attendance_logs ADD COLUMN action_note VARCHAR(255) NULL AFTER action_time");
    } catch (Exception $e) {
        // Column may already exist
    }

    echo "Attendance tables created successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
