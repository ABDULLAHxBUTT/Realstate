<?php
session_start();

require_once '../config.php';

if (isset($_SESSION['admin_id']) && $pdo !== null) {
    $user_id = $_SESSION['admin_id'];
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');

    try {
        // Ensure optional reason column exists for logout checkout logs
        try {
            $pdo->exec("ALTER TABLE attendance_logs ADD COLUMN action_note VARCHAR(255) NULL AFTER action_time");
        } catch (Exception $e) {
            // Column may already exist
        }

        $stmt = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = ?");
        $stmt->execute([$user_id, $today]);
        $attendance = $stmt->fetch();

        if ($attendance && $attendance['status'] !== 'completed') {
            $new_total = $attendance['total_seconds'];

            if ($attendance['status'] === 'working') {
                $last_start = strtotime($attendance['last_action_time']);
                $current_time = strtotime($now);
                $duration = $current_time - $last_start;
                $new_total += $duration;
            }

            $stmt = $pdo->prepare("UPDATE attendance SET status = 'completed', total_seconds = ?, check_out = ?, last_action_time = ? WHERE id = ?");
            $stmt->execute([$new_total, $now, $now, $attendance['id']]);

            // Logged as check_out with reason so admin sees why it happened
            $stmt = $pdo->prepare("INSERT INTO attendance_logs (attendance_id, action, action_time, action_note) VALUES (?, 'check_out', ?, ?)");
            $stmt->execute([$attendance['id'], $now, 'Auto checkout due to logout']);
        }
    } catch (Exception $e) {
        // Ignore logout attendance errors to avoid blocking logout
    }
}

session_destroy();
require_once __DIR__ . '/../config.php';
redirect_to_home();
