<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

$user_id = $_SESSION['admin_id'];
$action = $_POST['action'] ?? '';
$today = date('Y-m-d');
$now = date('Y-m-d H:i:s');

try {
    // Get attendance record for today (any status)
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = ?");
    $stmt->execute([$user_id, $today]);
    $attendance = $stmt->fetch();

    switch ($action) {
        case 'check_in':
            if ($attendance) {
                if ($attendance['status'] === 'working' || $attendance['status'] === 'break') {
                    die(json_encode(['success' => false, 'message' => 'You already have an active session.']));
                }
                // If already checked out, re-open the session
                $stmt = $pdo->prepare("UPDATE attendance SET status = 'working', last_action_time = ?, check_out = NULL WHERE id = ?");
                $stmt->execute([$now, $attendance['id']]);
                $attendance_id = $attendance['id'];
            } else {
                // First check-in of the day
                $stmt = $pdo->prepare("INSERT INTO attendance (user_id, date, status, last_action_time, check_in) VALUES (?, ?, 'working', ?, ?)");
                $stmt->execute([$user_id, $today, $now, $now]);
                $attendance_id = $pdo->lastInsertId();
            }
            
            // Log action
            $stmt = $pdo->prepare("INSERT INTO attendance_logs (attendance_id, action, action_time) VALUES (?, 'check_in', ?)");
            $stmt->execute([$attendance_id, $now]);
            break;

        case 'break_start':
            if (!$attendance || $attendance['status'] !== 'working') {
                die(json_encode(['success' => false, 'message' => 'Invalid status for break.']));
            }
            
            // Calculate duration until now and update total_seconds
            $last_start = strtotime($attendance['last_action_time']);
            $current_time = strtotime($now);
            $duration = $current_time - $last_start;
            $new_total = $attendance['total_seconds'] + $duration;

            $stmt = $pdo->prepare("UPDATE attendance SET status = 'break', total_seconds = ?, last_action_time = ? WHERE id = ?");
            $stmt->execute([$new_total, $now, $attendance['id']]);

            // Log action
            $stmt = $pdo->prepare("INSERT INTO attendance_logs (attendance_id, action, action_time) VALUES (?, 'break_start', ?)");
            $stmt->execute([$attendance['id'], $now]);
            break;

        case 'break_end':
            if (!$attendance || $attendance['status'] !== 'break') {
                die(json_encode(['success' => false, 'message' => 'Not on break.']));
            }

            $stmt = $pdo->prepare("UPDATE attendance SET status = 'working', last_action_time = ? WHERE id = ?");
            $stmt->execute([$now, $attendance['id']]);

            // Log action
            $stmt = $pdo->prepare("INSERT INTO attendance_logs (attendance_id, action, action_time) VALUES (?, 'break_end', ?)");
            $stmt->execute([$attendance['id'], $now]);
            break;

        case 'check_out':
            if (!$attendance || $attendance['status'] === 'completed') {
                die(json_encode(['success' => false, 'message' => 'Invalid status for check-out.']));
            }

            $new_total = $attendance['total_seconds'];
            if ($attendance['status'] === 'working') {
                $last_start = strtotime($attendance['last_action_time']);
                $current_time = strtotime($now);
                $duration = $current_time - $last_start;
                $new_total += $duration;
            }

            $stmt = $pdo->prepare("UPDATE attendance SET status = 'completed', total_seconds = ?, check_out = ?, last_action_time = ? WHERE id = ?");
            $stmt->execute([$new_total, $now, $now, $attendance['id']]);

            // Log action
            $stmt = $pdo->prepare("INSERT INTO attendance_logs (attendance_id, action, action_time) VALUES (?, 'check_out', ?)");
            $stmt->execute([$attendance['id'], $now]);
            break;

        case 'auto_break':
            if (!$attendance || $attendance['status'] !== 'working') {
                die(json_encode(['success' => false, 'message' => 'Auto break skipped.']));
            }

            $last_start = strtotime($attendance['last_action_time']);
            $current_time = strtotime($now);
            $duration = $current_time - $last_start;
            $new_total = $attendance['total_seconds'] + $duration;

            $stmt = $pdo->prepare("UPDATE attendance SET status = 'break', total_seconds = ?, last_action_time = ? WHERE id = ?");
            $stmt->execute([$new_total, $now, $attendance['id']]);

            // Logged as break_start so it appears in admin logs
            $stmt = $pdo->prepare("INSERT INTO attendance_logs (attendance_id, action, action_time) VALUES (?, 'break_start', ?)");
            $stmt->execute([$attendance['id'], $now]);
            break;

        case 'auto_checkout':
            if (!$attendance || $attendance['status'] === 'completed') {
                die(json_encode(['success' => false, 'message' => 'Auto checkout skipped.']));
            }

            $new_total = $attendance['total_seconds'];
            if ($attendance['status'] === 'working') {
                $last_start = strtotime($attendance['last_action_time']);
                $current_time = strtotime($now);
                $duration = $current_time - $last_start;
                $new_total += $duration;
            }

            $stmt = $pdo->prepare("UPDATE attendance SET status = 'completed', total_seconds = ?, check_out = ?, last_action_time = ? WHERE id = ?");
            $stmt->execute([$new_total, $now, $now, $attendance['id']]);

            // Logged as check_out so it appears in admin logs
            $stmt = $pdo->prepare("INSERT INTO attendance_logs (attendance_id, action, action_time) VALUES (?, 'check_out', ?)");
            $stmt->execute([$attendance['id'], $now]);
            break;

        default:
            die(json_encode(['success' => false, 'message' => 'Invalid action.']));
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
