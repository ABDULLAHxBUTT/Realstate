<?php 
$page_heading = 'My Attendance';
include '../views/partials/header.php'; 

$user_id = $_SESSION['admin_id'];
$today = date('Y-m-d');
$active_attendance = null;
$status = 'not_started';
$total_seconds = 0;
$last_action_time = null;

// Filters
$filter_month = $_GET['month'] ?? date('Y-m');
$filter_date = $_GET['date'] ?? '';

if ($pdo !== null) {
    try {
        // Get today's attendance record
        $stmt = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = ?");
        $stmt->execute([$user_id, $today]);
        $today_attendance = $stmt->fetch();

        $active_attendance = $today_attendance;
        $status = $today_attendance ? $today_attendance['status'] : 'not_started';
        $total_seconds = $today_attendance ? $today_attendance['total_seconds'] : 0;
        $last_action_time = $today_attendance ? $today_attendance['last_action_time'] : null;

        // Build query for logs based on filters
        $query_parts = ["user_id = ?"];
        $params = [$user_id];

        if ($filter_date) {
            $query_parts[] = "date = ?";
            $params[] = $filter_date;
        } else {
            $month_start = $filter_month . '-01';
            $month_end = date('Y-m-t', strtotime($month_start));
            $query_parts[] = "date BETWEEN ? AND ?";
            $params[] = $month_start;
            $params[] = $month_end;
        }

        $where_clause = implode(" AND ", $query_parts);

        // Get total seconds for filtered range
        $stmt = $pdo->prepare("SELECT SUM(total_seconds) FROM attendance WHERE $where_clause");
        $stmt->execute($params);
        $filtered_total_seconds = $stmt->fetchColumn() ?: 0;

        // If active session is within filtered range, add live seconds to filtered total
        if ($active_attendance && $status === 'working') {
            $is_in_range = false;
            if ($filter_date) {
                if ($filter_date === $today) $is_in_range = true;
            } else {
                if (date('Y-m', strtotime($today)) === $filter_month) $is_in_range = true;
            }

            if ($is_in_range) {
                $live_seconds = time() - strtotime($active_attendance['last_action_time']);
                $filtered_total_seconds += $live_seconds;
            }
        }

        // Get all sessions for filtered range
        $stmt = $pdo->prepare("SELECT * FROM attendance WHERE $where_clause ORDER BY date DESC, check_in DESC");
        $stmt->execute($params);
        $sessions = $stmt->fetchAll();
        
        // Group sessions by date
        $grouped_sessions = [];
        foreach ($sessions as $session) {
            $date_key = $session['date'];
            if (!isset($grouped_sessions[$date_key])) {
                $grouped_sessions[$date_key] = [
                    'total_seconds' => 0,
                    'segments' => []
                ];
            }
            
            // Fetch ALL logs for this specific session to create segments
            $stmt_logs = $pdo->prepare("SELECT * FROM attendance_logs WHERE attendance_id = ? ORDER BY action_time ASC");
            $stmt_logs->execute([$session['id']]);
            $logs = $stmt_logs->fetchAll();
            
            $segments = [];
            $current_segment = null;
            
            foreach ($logs as $log) {
                if ($log['action'] == 'check_in' || $log['action'] == 'break_end') {
                    $current_segment = [
                        'type' => 'work',
                        'start' => $log['action_time'],
                        'end' => null,
                        'duration' => 0
                    ];
                } elseif ($log['action'] == 'break_start') {
                    if ($current_segment) {
                        $current_segment['end'] = $log['action_time'];
                        $current_segment['duration'] = strtotime($current_segment['end']) - strtotime($current_segment['start']);
                        $segments[] = $current_segment;
                    }
                    $current_segment = [
                        'type' => 'break',
                        'start' => $log['action_time'],
                        'end' => null,
                        'duration' => 0
                    ];
                } elseif ($log['action'] == 'check_out') {
                    if ($current_segment) {
                        $current_segment['end'] = $log['action_time'];
                        $current_segment['duration'] = strtotime($current_segment['end']) - strtotime($current_segment['start']);
                        $segments[] = $current_segment;
                    }
                    $current_segment = null;
                }
            }
            if ($current_segment) {
                $segments[] = $current_segment;
            }
            
            $grouped_sessions[$date_key]['segments'] = array_merge($grouped_sessions[$date_key]['segments'], $segments);
            
            // Add live seconds to daily total if it's the active working session
            $session_total = $session['total_seconds'];
            if ($active_attendance && $active_attendance['id'] == $session['id'] && $status == 'working') {
                $session_total += (time() - strtotime($active_attendance['last_action_time']));
            }
            $grouped_sessions[$date_key]['total_seconds'] += $session_total;
        }
    } catch (PDOException $e) {}
}

function formatSeconds($seconds) {
    $hrs = floor($seconds / 3600);
    $mins = floor(($seconds % 3600) / 60);
    $secs = $seconds % 60;
    return sprintf('%02d:%02d:%02d', $hrs, $mins, $secs);
}
?>

<div class="container-fluid py-4 bg-light min-vh-100">
    <div class="row g-4">
        <!-- Left Sidebar: Tracker & Filters -->
        <div class="col-xl-4 col-lg-5">
            <!-- Live Tracker Card -->
            <div class="card shadow-sm border-0 rounded-4 mb-4 text-center p-4">
                <p class="text-uppercase small fw-bold text-muted mb-4">Live Work Tracker</p>
                <div class="timer-container mb-3">
                    <span id="timer" class="display-3 fw-bold text-dark">00:00:00</span>
                </div>

                <div class="mb-4">
                    <p class="text-uppercase mb-1" style="font-size: 0.7rem; font-weight: 800; color: #7E061B; letter-spacing: 1px;">Today's Total</p>
                    <h4 class="fw-bold text-dark mb-0" id="today-total-display">
                        <?php 
                        // Add live seconds if currently working for initial display
                        $display_total = $total_seconds;
                        if ($status === 'working' && $last_action_time) {
                            $display_total += (time() - strtotime($last_action_time));
                        }
                        echo formatSeconds($display_total); 
                        ?>
                    </h4>
                </div>
                
                <div class="tracker-actions">
                    <?php if ($status == 'not_started' || $status == 'completed'): ?>
                        <button id="check-in-btn" class="btn btn-success btn-lg px-5 py-3 rounded-pill fw-bold shadow-sm">
                            <i class="fas fa-play me-2"></i> START WORK
                        </button>
                    <?php elseif ($status == 'working'): ?>
                        <div class="d-grid gap-3">
                            <button id="check-out-btn" class="btn btn-danger btn-lg py-3 rounded-pill fw-bold shadow-sm">
                                <i class="fas fa-stop me-2"></i> CHECK OUT
                            </button>
                            <button id="break-btn" class="btn btn-warning btn-lg py-3 rounded-pill fw-bold shadow-sm">
                                <i class="fas fa-pause me-2"></i> TAKE BREAK
                            </button>
                        </div>
                    <?php elseif ($status == 'break'): ?>
                        <button id="resume-btn" class="btn btn-primary btn-lg px-5 py-3 rounded-pill fw-bold shadow-sm">
                            <i class="fas fa-play me-2"></i> RESUME WORK
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="card shadow-sm border-0 rounded-4 p-4">
                <form action="" method="GET">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted small">Month:</label>
                        <input type="month" name="month" class="form-control rounded-3 py-2" value="<?php echo $filter_month; ?>">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold text-muted small">Date:</label>
                        <input type="date" name="date" class="form-control rounded-3 py-2" value="<?php echo $filter_date; ?>">
                    </div>
                    <div class="row g-2">
                        <div class="col-7">
                            <button type="submit" class="btn btn-dark w-100 py-2 rounded-3 fw-bold">Filter</button>
                        </div>
                        <div class="col-5">
                            <a href="attendance.php" class="btn btn-outline-secondary w-100 py-2 rounded-3 fw-bold">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Right Content: Work Logs -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
                <div class="card-header bg-white border-0 p-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Work Logs</h5>
                    <div class="bg-dark text-white px-3 py-2 rounded-3 fw-bold small">
                        <?php 
                        if ($filter_date) {
                            echo "TOTAL (" . date('d M', strtotime($filter_date)) . "): ";
                        } else {
                            echo "MONTHLY TOTAL (" . date('M Y', strtotime($filter_month . '-01')) . "): ";
                        }
                        ?>
                        <span id="header-total-duration"><?php 
                            $th = floor($filtered_total_seconds / 3600);
                            $tm = floor(($filtered_total_seconds % 3600) / 60);
                            $ts = $filtered_total_seconds % 60;
                            echo sprintf('%02d:%02d:%02d', $th, $tm, $ts);
                        ?></span>
                    </div>
                </div>
                
                <div class="card-body p-0">
                    <div class="accordion accordion-flush" id="attendanceAccordion">
                        <?php if (empty($grouped_sessions)): ?>
                            <div class="p-5 text-center text-muted">
                                <i class="fas fa-clock fa-3x mb-3 opacity-25"></i>
                                <p class="mb-0">No work logs found for the selected period.</p>
                            </div>
                        <?php else: ?>
                            <?php $i = 0; foreach ($grouped_sessions as $date => $data): $i++; ?>
                                <div class="accordion-item border-bottom">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button <?php echo ($i > 1) ? 'collapsed' : ''; ?> px-4 py-3 bg-white shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $i; ?>">
                                            <div class="d-flex justify-content-between align-items-center w-100 me-3">
                                                <div>
                                                    <span class="fw-bold"><?php echo date('d M, Y', strtotime($date)); ?></span>
                                                    <span class="badge bg-light text-primary border rounded-pill ms-2 small fw-normal"><?php echo date('l', strtotime($date)); ?></span>
                                                </div>
                                                <div class="text-primary fw-bold">
                                                    <span class="daily-total" data-date="<?php echo $date; ?>" data-seconds="<?php echo $data['total_seconds']; ?>">
                                                        <?php 
                                                        $h = floor($data['total_seconds'] / 3600);
                                                        $m = floor(($data['total_seconds'] % 3600) / 60);
                                                        $s = $data['total_seconds'] % 60;
                                                        echo sprintf('%02d:%02d:%02d', $h, $m, $s);
                                                        ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="collapse<?php echo $i; ?>" class="accordion-collapse collapse <?php echo ($i == 1) ? 'show' : ''; ?>" data-bs-parent="#attendanceAccordion">
                                        <div class="accordion-body p-0 bg-white">
                                            <div class="table-responsive">
                                                <table class="table table-hover align-middle mb-0">
                                                    <thead class="bg-light-subtle">
                                                        <tr class="small text-uppercase text-muted">
                                                            <th class="ps-4 border-0">Check In</th>
                                                            <th class="border-0">Check Out</th>
                                                            <th class="border-0">Duration</th>
                                                            <th class="text-end pe-4 border-0">Action</th>
                                                        </tr>
                                                    </thead>
                                            <tbody>
                                                <?php foreach ($data['segments'] as $segment): ?>
                                                    <tr class="<?php echo ($segment['type'] == 'break') ? 'bg-light text-muted' : ''; ?>">
                                                        <td class="ps-4">
                                                            <div class="fw-bold"><?php echo date('h:i A', strtotime($segment['start'])); ?></div>
                                                        </td>
                                                        <td>
                                                            <?php if ($segment['end'] === null): ?>
                                                                <span class="badge <?php echo ($segment['type'] == 'break') ? 'bg-warning text-dark' : 'bg-success'; ?> rounded-pill px-3">
                                                                    <?php echo ($segment['type'] == 'break') ? 'On Break' : 'Active'; ?>
                                                                </span>
                                                            <?php else: ?>
                                                                <div class="fw-bold"><?php echo date('h:i A', strtotime($segment['end'])); ?></div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <div class="fw-600">
                                                                <span class="segment-duration" <?php if($segment['end'] === null): ?>data-start="<?php echo strtotime($segment['start']); ?>"<?php endif; ?>>
                                                                    <?php 
                                                                    $dur = $segment['duration'];
                                                                    if ($segment['end'] === null) {
                                                                        $dur = time() - strtotime($segment['start']);
                                                                    }
                                                                    $h = floor($dur / 3600);
                                                                    $m = floor(($dur % 3600) / 60);
                                                                    $s = $dur % 60;
                                                                    echo sprintf('%02d:%02d:%02d', $h, $m, $s);
                                                                    ?>
                                                                </span>
                                                            </div>
                                                        </td>
                                                        <td class="text-end pe-4">
                                                            <?php if ($segment['type'] == 'break'): ?>
                                                                <i class="fas fa-coffee opacity-25"></i>
                                                            <?php else: ?>
                                                                <button class="btn btn-sm text-danger opacity-50 hover-opacity-100" title="Delete Log (Demo)">
                                                                    <i class="far fa-trash-alt"></i>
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
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
let totalSeconds = <?php echo $total_seconds; ?>;
let headerTotalSeconds = <?php echo $filtered_total_seconds; ?>;
let status = '<?php echo $status; ?>';
let serverNow = <?php echo time() * 1000; ?>;
let clientNow = Date.now();
let serverClientDiff = serverNow - clientNow;
let todayDate = '<?php echo $today; ?>';
let lastUserActivityAt = Date.now();
let lastTickAt = Date.now();
let autoBreakTriggered = false;
const AUTO_BREAK_INACTIVITY_MS = 5 * 60 * 1000; // 5 minutes

function getServerNow() {
    return Date.now() + serverClientDiff;
}

let lastActionTime = <?php echo $last_action_time ? strtotime($last_action_time) * 1000 : 'null'; ?>;
let timerInterval;

function formatTime(seconds) {
    if (seconds < 0) seconds = 0;
    let hrs = Math.floor(seconds / 3600);
    let mins = Math.floor((seconds % 3600) / 60);
    let secs = seconds % 60;
    return [hrs, mins, secs].map(v => v < 10 ? "0" + v : v).join(":");
}

function updateTimer() {
    let now = getServerNow();
    let diff = 0;
    if (status === 'working' && lastActionTime) {
        diff = Math.floor((now - lastActionTime) / 1000);
    }
    
    // Update main live tracker
    document.getElementById('timer').innerText = formatTime(totalSeconds + diff);

    // Update today's total display
    let todayTotalElem = document.getElementById('today-total-display');
    if (todayTotalElem) todayTotalElem.innerText = formatTime(totalSeconds + diff);

    if (status === 'working') {
        // Update header total
        document.getElementById('header-total-duration').innerText = formatTime(headerTotalSeconds + diff);

        // Update today's daily total in accordion
        let dailySpan = document.querySelector(`.daily-total[data-date="${todayDate}"]`);
        if (dailySpan) {
            let baseSeconds = parseInt(dailySpan.dataset.seconds);
            dailySpan.innerText = formatTime(baseSeconds + diff);
        }

        // Update active segment duration
        let activeSegmentSpan = document.querySelector('.segment-duration[data-start]');
        if (activeSegmentSpan) {
            let segmentStart = parseInt(activeSegmentSpan.dataset.start) * 1000;
            let segmentDiff = Math.floor((now - segmentStart) / 1000);
            activeSegmentSpan.innerText = formatTime(segmentDiff);
        }
    }
}

if (status === 'working') {
    timerInterval = setInterval(updateTimer, 1000);
} else {
    updateTimer();
}

function handleAction(action) {
    const formData = new FormData();
    formData.append('action', action);

    fetch('attendance_action.php', {
        method: 'POST',
        body: formData,
        keepalive: true
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message);
        }
    });
}

function sendAutoAction(action) {
    const formData = new FormData();
    formData.append('action', action);
    fetch('attendance_action.php', {
        method: 'POST',
        body: formData,
        keepalive: true
    }).catch(() => {});
}

const checkInBtn = document.getElementById('check-in-btn');
const breakBtn = document.getElementById('break-btn');
const resumeBtn = document.getElementById('resume-btn');
const checkOutBtn = document.getElementById('check-out-btn');

if (checkInBtn) checkInBtn.addEventListener('click', () => handleAction('check_in'));
if (breakBtn) breakBtn.addEventListener('click', () => handleAction('break_start'));
if (resumeBtn) resumeBtn.addEventListener('click', () => handleAction('break_end'));
if (checkOutBtn) checkOutBtn.addEventListener('click', () => handleAction('check_out'));

['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach((eventName) => {
    window.addEventListener(eventName, () => {
        lastUserActivityAt = Date.now();
        if (status === 'working') {
            autoBreakTriggered = false;
        }
    }, { passive: true });
});

window.addEventListener('focus', () => {
    lastUserActivityAt = Date.now();
    autoBreakTriggered = false;
});

setInterval(() => {
    if (status !== 'working') return;

    const now = Date.now();
    const inactiveFor = now - lastUserActivityAt;
    const jump = now - lastTickAt; // detects system sleep/wake jumps
    lastTickAt = now;

    if (!autoBreakTriggered && (inactiveFor >= AUTO_BREAK_INACTIVITY_MS || jump > 120000)) {
        autoBreakTriggered = true;
        sendAutoAction('auto_break');
        setTimeout(() => location.reload(), 800);
    }
}, 15000);
</script>

<style>
#timer {
    font-variant-numeric: tabular-nums;
    letter-spacing: -2px;
}
.bg-primary {
    background-color: #7E061B !important;
}
.text-primary {
    color: #7E061B !important;
}
.card {
    transition: transform 0.3s ease;
}
.btn-lg {
    padding: 0.8rem;
    font-weight: 700;
    font-size: 1rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.fw-600 {
    font-weight: 600;
}
.accordion-button:not(.collapsed) {
    background-color: rgba(126, 6, 27, 0.05);
    color: #7E061B;
    box-shadow: none;
}
.accordion-button:focus {
    box-shadow: none;
    border-color: rgba(0,0,0,.125);
}
.hover-opacity-100:hover {
    opacity: 1 !important;
}
@media (max-width: 768px) {
    .border-end {
        border-end: none !important;
        border-bottom: 1px solid rgba(255,255,255,0.1) !important;
    }
}
</style>

<?php include '../views/partials/footer.php'; ?>
