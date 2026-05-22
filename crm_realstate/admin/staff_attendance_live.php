<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_role'] != 'admin' && $_SESSION['admin_role'] != 'manager')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$today = date('Y-m-d');
$filter_date = $_GET['date'] ?? $today;
$filter_staff_id = $_GET['staff_id'] ?? '';
$filter_role = $_GET['role'] ?? '';

try {
    $conditions = ["u.role != 'admin'"];
    $params = [$filter_date];

    if (!empty($filter_staff_id)) {
        $conditions[] = "u.id = ?";
        $params[] = $filter_staff_id;
    }

    if (!empty($filter_role)) {
        $conditions[] = "u.role = ?";
        $params[] = $filter_role;
    }

    $where_clause = implode(" AND ", $conditions);

    $query = "SELECT u.id, u.username, u.role, a.status, a.total_seconds, a.last_action_time, a.check_in, a.check_out, a.id as attendance_id
              FROM users u
              LEFT JOIN attendance a ON u.id = a.user_id AND a.date = ?
              WHERE $where_clause
              ORDER BY u.username ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $present = 0;
    $working = 0;
    $on_break = 0;

    foreach ($rows as &$row) {
        $status = $row['status'] ?? 'not_started';
        if (!empty($row['status'])) $present++;
        if ($status === 'working') $working++;
        if ($status === 'break') $on_break++;

        $row['check_in_formatted'] = $row['check_in'] ? date('h:i A', strtotime($row['check_in'])) : '-';
        $row['check_out_formatted'] = $row['check_out'] ? date('h:i A', strtotime($row['check_out'])) : '-';
        $row['last_action_unix'] = $row['last_action_time'] ? strtotime($row['last_action_time']) : 0;
    }
    unset($row);

    echo json_encode([
        'success' => true,
        'stats' => [
            'present' => $present,
            'working' => $working,
            'on_break' => $on_break,
            'total_staff' => count($rows)
        ],
        'rows' => $rows
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
