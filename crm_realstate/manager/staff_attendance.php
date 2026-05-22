<?php 
$page_heading = 'Staff Attendance Monitoring';
include '../views/partials/header.php'; 

$today = date('Y-m-d');
$staff_attendance = [];

if ($pdo !== null) {
    try {
        // Fetch all users and their today's attendance
        $query = "SELECT u.id, u.username, u.role, a.status, a.total_seconds, a.last_action_time, a.check_in, a.check_out, a.id as attendance_id
                  FROM users u 
                  LEFT JOIN attendance a ON u.id = a.user_id AND a.date = ?
                  WHERE u.role != 'admin'
                  ORDER BY u.username ASC";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$today]);
        $staff_attendance = $stmt->fetchAll();
    } catch (PDOException $e) {}
}
?>

<div class="container-fluid py-4">
    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-header bg-white border-0 py-3 px-4 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Today's Staff Attendance</h5>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-2">
                <i class="far fa-calendar-alt me-1"></i> <?php echo date('d M, Y'); ?>
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Staff Member</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Total Duration</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff_attendance as $staff): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm me-3 bg-primary-soft text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 35px; height: 35px; background: rgba(126, 6, 27, 0.1); color: #7E061B;">
                                        <?php echo strtoupper(substr($staff['username'], 0, 1)); ?>
                                    </div>
                                    <span class="fw-600"><?php echo htmlspecialchars($staff['username']); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border rounded-pill">
                                    <?php echo ucfirst(str_replace('_', ' ', $staff['role'])); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $status = $staff['status'] ?? 'not_started';
                                $badge_class = 'bg-secondary';
                                $status_text = 'Not Checked In';
                                
                                if ($status == 'working') {
                                    $badge_class = 'bg-success';
                                    $status_text = 'Working';
                                } elseif ($status == 'break') {
                                    $badge_class = 'bg-warning text-dark';
                                    $status_text = 'On Break';
                                } elseif ($status == 'completed') {
                                    $badge_class = 'bg-info text-white';
                                    $status_text = 'Checked Out';
                                }
                                ?>
                                <span class="badge <?php echo $badge_class; ?> rounded-pill px-3">
                                    <?php echo $status_text; ?>
                                </span>
                            </td>
                            <td><?php echo $staff['check_in'] ? date('h:i A', strtotime($staff['check_in'])) : '-'; ?></td>
                            <td><?php echo $staff['check_out'] ? date('h:i A', strtotime($staff['check_out'])) : '-'; ?></td>
                            <td class="fw-bold">
                                <span class="timer-display" 
                                      data-total="<?php echo $staff['total_seconds'] ?? 0; ?>" 
                                      data-status="<?php echo $status; ?>" 
                                      data-last="<?php echo $staff['last_action_time'] ? strtotime($staff['last_action_time']) : 0; ?>">
                                    00:00:00
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <?php if ($staff['attendance_id']): ?>
                                <button class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="viewLogs(<?php echo $staff['attendance_id']; ?>, '<?php echo $staff['username']; ?>')">
                                    <i class="fas fa-history me-1"></i> Logs
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Logs Modal -->
<div class="modal fade" id="logsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="logsModalLabel">Attendance Logs</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-3" id="modalStaffName"></p>
                <div id="logsContent"></div>
            </div>
        </div>
    </div>
</div>

<script>
var serverNow = <?php echo time() * 1000; ?>;
var clientNow = Date.now();
var serverClientDiff = serverNow - clientNow;

function getServerNow() {
    return Date.now() + serverClientDiff;
}

function formatTime(seconds) {
    if (seconds < 0) seconds = 0;
    let hrs = Math.floor(seconds / 3600);
    let mins = Math.floor((seconds % 3600) / 60);
    let secs = seconds % 60;
    return [hrs, mins, secs].map(v => v < 10 ? "0" + v : v).join(":");
}

function updateTimers() {
    document.querySelectorAll('.timer-display').forEach(el => {
        let total = parseInt(el.dataset.total);
        let status = el.dataset.status;
        let last = parseInt(el.dataset.last) * 1000; // Convert to ms
        
        let currentSeconds = total;
        if (status === 'working' && last > 0) {
            let now = getServerNow();
            currentSeconds += Math.floor((now - last) / 1000);
        }
        el.innerText = formatTime(currentSeconds);
    });
}

setInterval(updateTimers, 1000);
updateTimers();

function viewLogs(attendanceId, username) {
    document.getElementById('modalStaffName').innerText = 'Logs for ' + username;
    const modal = new bootstrap.Modal(document.getElementById('logsModal'));
    
    fetch('get_attendance_logs.php?id=' + attendanceId)
        .then(response => response.text())
        .then(html => {
            document.getElementById('logsContent').innerHTML = html;
            modal.show();
        });
}
</script>

<style>
.bg-primary-soft {
    background-color: rgba(126, 6, 27, 0.1);
}
.timer-display {
    font-family: 'Courier New', Courier, monospace;
}
</style>

<?php include '../views/partials/footer.php'; ?>
