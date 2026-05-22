<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_role'] != 'admin' && $_SESSION['admin_role'] != 'manager')) {
    die('Unauthorized');
}

$id = $_GET['id'] ?? 0;

try {
    $stmt = $pdo->prepare("SELECT * FROM attendance_logs WHERE attendance_id = ? ORDER BY action_time ASC");
    $stmt->execute([$id]);
    $logs = $stmt->fetchAll();

    if (!$logs) {
        echo '<div class="alert alert-light border">No logs found.</div>';
    } else {
        echo '<div class="list-group list-group-flush border rounded-3">';
        foreach ($logs as $log) {
            $action = str_replace('_', ' ', ucfirst($log['action']));
            $time = date('h:i:s A', strtotime($log['action_time']));
            $icon = 'fa-info-circle';
            $color = 'text-primary';
            
            if ($log['action'] == 'check_in') { $icon = 'fa-sign-in-alt'; $color = 'text-success'; }
            elseif ($log['action'] == 'check_out') { $icon = 'fa-sign-out-alt'; $color = 'text-danger'; }
            elseif ($log['action'] == 'break_start') { $icon = 'fa-pause'; $color = 'text-warning'; }
            elseif ($log['action'] == 'break_end') { $icon = 'fa-play'; $color = 'text-primary'; }

            $note_html = '';
            if (!empty($log['action_note'])) {
                $note_html = "<div class='small text-muted mt-1'><i class='fas fa-info-circle me-1'></i>" . htmlspecialchars($log['action_note']) . "</div>";
            }

            echo "<div class='list-group-item d-flex justify-content-between align-items-start py-3'>
                    <div>
                        <i class='fas $icon $color me-3'></i>
                        <span class='fw-bold'>$action</span>
                        $note_html
                    </div>
                    <span class='text-muted'>$time</span>
                  </div>";
        }
        echo '</div>';
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
?>
