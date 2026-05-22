<?php 
$page_heading = 'Staff Attendance Monitoring';
include '../views/partials/header.php'; 


$today = date('Y-m-d');
$filter_month = $_GET['month'] ?? date('Y-m');
$filter_date = $_GET['date'] ?? $today;
$filter_staff_id = $_GET['staff_id'] ?? '';
$filter_role = $_GET['role'] ?? '';
$staff_attendance = [];
$all_staff = [];

if ($pdo !== null) {
    try {
        // Fetch all staff for the dropdown
        $stmt_all = $pdo->query("SELECT id, username FROM users WHERE role != 'admin' ORDER BY username ASC");
        $all_staff = $stmt_all->fetchAll();

        // Build conditions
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

        // Fetch all users and their attendance for selected date
        $query = "SELECT u.id, u.username, u.role, a.status, a.total_seconds, a.last_action_time, a.check_in, a.check_out, a.id as attendance_id
                  FROM users u 
                  LEFT JOIN attendance a ON u.id = a.user_id AND a.date = ?
                  WHERE $where_clause
                  ORDER BY u.username ASC";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $staff_attendance = $stmt->fetchAll();
    } catch (PDOException $e) {}
}
?>

<div class="container-fluid py-4 bg-light min-vh-100">
    <div class="row g-4">
        <!-- Left Sidebar: Filters -->
        <div class="col-xl-3 col-lg-4">
            <div class="card shadow-sm border-0 rounded-4 p-4 sticky-top bg-white" style="top: 80px; z-index: 100; border-top: 4px solid #7E061B !important;">
                <h5 class="fw-bold mb-4 d-flex align-items-center">
                    <i class="fas fa-filter me-2 text-muted small"></i> Filters
                </h5>
                <form action="" method="GET">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted small">Select Date:</label>
                        <input type="date" name="date" class="form-control rounded-3 py-2" value="<?php echo $filter_date; ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted small">Staff Member:</label>
                        <select name="staff_id" id="staffSelect" class="form-select select2 rounded-3">
                            <option value="">All Staff Members</option>
                            <?php foreach ($all_staff as $staff): ?>
                                <option value="<?php echo $staff['id']; ?>" <?php echo $filter_staff_id == $staff['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($staff['username']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold text-muted small">Role:</label>
                        <select name="role" class="form-select rounded-3 py-2">
                            <option value="">All Roles</option>
                            <option value="sales_agent" <?php echo $filter_role === 'sales_agent' ? 'selected' : ''; ?>>Sales Agent</option>
                            <option value="manager" <?php echo $filter_role === 'manager' ? 'selected' : ''; ?>>Manager</option>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-12 mb-2">
                            <button type="submit" class="btn btn-dark w-100 py-2 rounded-3 fw-bold">Apply Filters</button>
                        </div>
                        <div class="col-12">
                            <a href="staff_attendance.php" class="btn btn-outline-secondary w-100 py-2 rounded-3 fw-bold">Reset Filters</a>
                        </div>
                    </div>
                </form>

                <hr class="my-4 opacity-50">
            </div>
        </div>

        <!-- Right Content: Staff Table -->
        <div class="col-xl-9 col-lg-8">
            <!-- Stats Cards Row -->
            <div class="row g-3 mb-4">
                <?php
                $present = 0;
                $working = 0;
                $on_break = 0;
                foreach ($staff_attendance as $s) {
                    if ($s['status']) $present++;
                    if ($s['status'] == 'working') $working++;
                    if ($s['status'] == 'break') $on_break++;
                }
                ?>
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 rounded-4 p-3 bg-primary-subtle h-100">
                        <div class="d-flex align-items-center">
                            <div class="stats-icon bg-primary text-white rounded-3 p-2 me-3">
                                <i class="fas fa-users fa-lg"></i>
                            </div>
                            <div>
                                <p class="text-primary small fw-bold mb-0 text-uppercase opacity-75">Present Today</p>
                                <h4 class="fw-bold mb-0 text-primary" id="stat-present"><?php echo $present; ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 rounded-4 p-3 bg-success-subtle h-100">
                        <div class="d-flex align-items-center">
                            <div class="stats-icon bg-success text-white rounded-3 p-2 me-3">
                                <i class="fas fa-briefcase fa-lg"></i>
                            </div>
                            <div>
                                <p class="text-success small fw-bold mb-0 text-uppercase opacity-75">Currently Working</p>
                                <h4 class="fw-bold mb-0 text-success" id="stat-working"><?php echo $working; ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 rounded-4 p-3 bg-warning-subtle h-100">
                        <div class="d-flex align-items-center">
                            <div class="stats-icon bg-warning text-dark rounded-3 p-2 me-3">
                                <i class="fas fa-coffee fa-lg"></i>
                            </div>
                            <div>
                                <p class="text-warning-emphasis small fw-bold mb-0 text-uppercase opacity-75">On Break</p>
                                <h4 class="fw-bold mb-0 text-warning-emphasis" id="stat-break"><?php echo $on_break; ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
                <div class="card-header bg-white border-0 p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold mb-1">Staff Attendance Monitoring</h5>
                        <p class="text-muted small mb-0">Viewing records for: <span class="fw-bold text-dark"><?php echo date('d M, Y', strtotime($filter_date)); ?></span></p>
                    </div>
                    <div class="bg-dark text-white px-3 py-2 rounded-3 fw-bold small">
                        TOTAL STAFF: <span id="stat-total-staff"><?php echo count($staff_attendance); ?></span>
                    </div>
                </div>
                
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-dark text-white">
                                <tr class="small text-uppercase">
                                    <th class="ps-4 border-0 py-3">Staff Member</th>
                                    <th class="border-0 py-3">Role</th>
                                    <th class="border-0 py-3">Status</th>
                                    <th class="border-0 py-3">Check In</th>
                                    <th class="border-0 py-3">Check Out</th>
                                    <th class="border-0 py-3">Total Duration</th>
                                    <th class="text-end pe-4 border-0 py-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="attendanceTableBody">
                                <?php foreach ($staff_attendance as $staff): 
                                    $status = $staff['status'] ?? 'not_started';
                                    $row_bg = '';
                                    if ($status == 'working') $row_bg = 'bg-success-subtle bg-opacity-10';
                                    elseif ($status == 'break') $row_bg = 'bg-warning-subtle bg-opacity-25';
                                    elseif ($status == 'completed') $row_bg = 'bg-light';
                                ?>
                                <tr class="<?php echo $row_bg; ?>" data-user-id="<?php echo $staff['id']; ?>">
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm me-3 rounded-circle d-flex align-items-center justify-content-center fw-bold text-white shadow-sm" style="width: 38px; height: 38px; background: #7E061B;">
                                                <?php echo strtoupper(substr($staff['username'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold">
                                                    <a href="view_staff_attendance.php?user_id=<?php echo $staff['id']; ?>" class="text-dark text-decoration-none hover-primary">
                                                        <?php echo htmlspecialchars($staff['username']); ?>
                                                    </a>
                                                </div>
                                                <small class="text-muted opacity-75">ID: #<?php echo $staff['id']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border rounded-pill px-3 fw-normal">
                                            <?php echo ucfirst(str_replace('_', ' ', $staff['role'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $status = $staff['status'] ?? 'not_started';
                                        $badge_class = 'bg-secondary';
                                        $status_text = 'Offline';
                                        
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
                                        <div class="d-flex align-items-center">
                                            <span class="badge <?php echo $badge_class; ?> rounded-pill px-3 py-1">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold small"><?php echo $staff['check_in'] ? date('h:i A', strtotime($staff['check_in'])) : '-'; ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-bold small"><?php echo $staff['check_out'] ? date('h:i A', strtotime($staff['check_out'])) : '-'; ?></div>
                                    </td>
                                    <td class="fw-bold text-primary">
                                        <span class="timer-display" 
                                              data-total="<?php echo $staff['total_seconds'] ?? 0; ?>" 
                                              data-status="<?php echo $status; ?>" 
                                              data-last="<?php echo $staff['last_action_time'] ? strtotime($staff['last_action_time']) : 0; ?>">
                                            00:00:00
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group">
                                            <a href="view_staff_attendance.php?user_id=<?php echo $staff['id']; ?>" class="btn btn-sm btn-dark rounded-pill px-3 fw-bold me-2">
                                                <i class="fas fa-eye me-1"></i> View
                                            </a>
                                            <?php if ($staff['attendance_id']): ?>
                                            <button class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-bold view-logs-btn" data-attendance-id="<?php echo $staff['attendance_id']; ?>" data-username="<?php echo htmlspecialchars($staff['username'], ENT_QUOTES); ?>">
                                                <i class="fas fa-list-ul me-1"></i> Logs
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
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

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function getStatusMeta(status) {
    if (status === 'working') return { badge: 'bg-success', text: 'Working', row: 'bg-success-subtle bg-opacity-10' };
    if (status === 'break') return { badge: 'bg-warning text-dark', text: 'On Break', row: 'bg-warning-subtle bg-opacity-25' };
    if (status === 'completed') return { badge: 'bg-info text-white', text: 'Checked Out', row: 'bg-light' };
    return { badge: 'bg-secondary', text: 'Offline', row: '' };
}

function renderAttendanceRows(rows) {
    const tbody = document.getElementById('attendanceTableBody');
    if (!tbody) return;

    let html = '';
    rows.forEach((staff) => {
        const meta = getStatusMeta(staff.status);
        const roleLabel = escapeHtml((staff.role || '').replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase()));
        const username = escapeHtml(staff.username || '');
        const checkIn = staff.check_in_formatted || '-';
        const checkOut = staff.check_out_formatted || '-';
        const timerStatus = staff.status || 'not_started';
        const totalSeconds = parseInt(staff.total_seconds || 0, 10);
        const lastTs = parseInt(staff.last_action_unix || 0, 10);

        html += `
            <tr class="${meta.row}" data-user-id="${staff.id}">
                <td class="ps-4">
                    <div class="d-flex align-items-center">
                        <div class="avatar-sm me-3 rounded-circle d-flex align-items-center justify-content-center fw-bold text-white shadow-sm" style="width: 38px; height: 38px; background: #7E061B;">
                            ${username ? username.charAt(0).toUpperCase() : '?'}
                        </div>
                        <div>
                            <div class="fw-bold">
                                <a href="view_staff_attendance.php?user_id=${staff.id}" class="text-dark text-decoration-none hover-primary">${username}</a>
                            </div>
                            <small class="text-muted opacity-75">ID: #${staff.id}</small>
                        </div>
                    </div>
                </td>
                <td>
                    <span class="badge bg-light text-dark border rounded-pill px-3 fw-normal">${roleLabel}</span>
                </td>
                <td>
                    <div class="d-flex align-items-center">
                        <span class="badge ${meta.badge} rounded-pill px-3 py-1">${meta.text}</span>
                    </div>
                </td>
                <td><div class="fw-bold small">${checkIn}</div></td>
                <td><div class="fw-bold small">${checkOut}</div></td>
                <td class="fw-bold text-primary">
                    <span class="timer-display" data-total="${totalSeconds}" data-status="${timerStatus}" data-last="${lastTs}">00:00:00</span>
                </td>
                <td class="text-end pe-4">
                    <div class="btn-group">
                        <a href="view_staff_attendance.php?user_id=${staff.id}" class="btn btn-sm btn-dark rounded-pill px-3 fw-bold me-2">
                            <i class="fas fa-eye me-1"></i> View
                        </a>
                        ${staff.attendance_id ? `
                        <button class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-bold view-logs-btn"
                                data-attendance-id="${staff.attendance_id}"
                                data-username="${username}">
                            <i class="fas fa-list-ul me-1"></i> Logs
                        </button>` : ''}
                    </div>
                </td>
            </tr>
        `;
    });

    if (!rows.length) {
        html = `<tr><td colspan="7" class="text-center text-muted py-4">No staff found for selected filters.</td></tr>`;
    }

    tbody.innerHTML = html;
    updateTimers();
}

function fetchLiveAttendance() {
    const form = document.querySelector('form[action=""]');
    const params = new URLSearchParams(new FormData(form));

    fetch('staff_attendance_live.php?' + params.toString(), { cache: 'no-store' })
        .then((response) => response.json())
        .then((data) => {
            if (!data.success) return;

            document.getElementById('stat-present').innerText = data.stats.present;
            document.getElementById('stat-working').innerText = data.stats.working;
            document.getElementById('stat-break').innerText = data.stats.on_break;
            document.getElementById('stat-total-staff').innerText = data.stats.total_staff;

            renderAttendanceRows(data.rows || []);
        })
        .catch(() => {});
}

const liveTableBody = document.getElementById('attendanceTableBody');
if (liveTableBody) {
    liveTableBody.addEventListener('click', function(e) {
        const btn = e.target.closest('.view-logs-btn');
        if (!btn) return;
        viewLogs(btn.dataset.attendanceId, btn.dataset.username);
    });
}

setInterval(fetchLiveAttendance, 15000);

// Auto-focus and open Select2 on page load
$(document).ready(function() {
    $('#staffSelect').select2({
        width: '100%',
        placeholder: 'Search staff member...',
        allowClear: true
    }).select2('open');
    
    // Ensure the search box is focused immediately
    setTimeout(function() {
        document.querySelector('.select2-search__field').focus();
    }, 100);
});
</script>

<style>
.bg-primary-soft {
    background-color: rgba(126, 6, 27, 0.1);
}
.timer-display {
    font-family: 'Courier New', Courier, monospace;
}
.hover-primary:hover {
    color: #7E061B !important;
}
.cursor-pointer {
    cursor: pointer;
}
.hover-bg-light:hover {
    background-color: #f8f9fa;
}
</style>

<?php include '../views/partials/footer.php'; ?>
