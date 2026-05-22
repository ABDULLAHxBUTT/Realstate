<?php 
$page_heading = 'Team Monitoring';
include '../views/partials/header.php'; 

// Role Check: Only Manager and Admin can access this folder
if ($_SESSION['admin_role'] != 'manager' && $_SESSION['admin_role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$agents_list = [];
$filter_agent = isset($_GET['agent_id']) ? trim($_GET['agent_id']) : '';
$filter_capacity = isset($_GET['capacity']) ? trim($_GET['capacity']) : '';
$filter_activity = isset($_GET['activity']) ? trim($_GET['activity']) : '';

$activity_cutoff = new DateTime('-7 days');

// Fetch all agents and their current workload
$agents_workload = [];
if ($pdo !== null) {
    try {
        $agents_list = $pdo->query("SELECT id, username FROM users WHERE role = 'sales_agent' ORDER BY username ASC")->fetchAll();

        $query = "SELECT u.id, u.username, u.email,
                  COUNT(l.id) as total_active_leads,
                  SUM(CASE WHEN l.status = 'New' THEN 1 ELSE 0 END) as new_leads,
                  SUM(CASE WHEN l.status = 'Follow-up' THEN 1 ELSE 0 END) as follow_ups,
                  SUM(CASE WHEN l.status = 'Interested' THEN 1 ELSE 0 END) as interested_leads,
                  (SELECT MAX(created_at) FROM lead_history lh WHERE lh.user_id = u.id) as last_activity
                  FROM users u
                  LEFT JOIN leads l ON u.id = l.assigned_to AND l.status NOT IN ('Closed', 'Lost')
                  WHERE u.role = 'sales_agent'";
        $params = [];

        if ($filter_agent !== '') {
            $query .= " AND u.id = :agent_id";
            $params[':agent_id'] = $filter_agent;
        }

        $query .= " GROUP BY u.id";

        if ($filter_capacity === 'low') {
            $query .= " HAVING COUNT(l.id) <= 5";
        } elseif ($filter_capacity === 'medium') {
            $query .= " HAVING COUNT(l.id) BETWEEN 6 AND 12";
        } elseif ($filter_capacity === 'high') {
            $query .= " HAVING COUNT(l.id) > 12";
        }

        $query .= " ORDER BY total_active_leads DESC, u.username ASC";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $agents_workload = $stmt->fetchAll();

        if ($filter_activity === 'active') {
            $agents_workload = array_values(array_filter($agents_workload, function ($agent) use ($activity_cutoff) {
                if (empty($agent['last_activity'])) return false;
                return new DateTime($agent['last_activity']) >= $activity_cutoff;
            }));
        } elseif ($filter_activity === 'inactive') {
            $agents_workload = array_values(array_filter($agents_workload, function ($agent) use ($activity_cutoff) {
                if (empty($agent['last_activity'])) return true;
                return new DateTime($agent['last_activity']) < $activity_cutoff;
            }));
        }
    } catch (PDOException $e) {}
}
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-users-cog me-2 text-primary"></i>Live Team Workload</h5>
                    <button class="btn btn-sm btn-outline-primary rounded-pill" onclick="location.reload()">
                        <i class="fas fa-sync-alt me-1"></i> Refresh Data
                    </button>
                </div>
                <div class="card-body border-bottom">
                    <form method="GET" class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Agent</label>
                            <select name="agent_id" id="agentFilterSelect" class="form-select form-select-sm select2-agent-filter">
                                <option value="">All Agents</option>
                                <?php foreach ($agents_list as $ag): ?>
                                    <option value="<?php echo $ag['id']; ?>" <?php echo $filter_agent == $ag['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($ag['username']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-muted">Capacity</label>
                            <select name="capacity" class="form-select form-select-sm">
                                <option value="">All</option>
                                <option value="low" <?php echo $filter_capacity === 'low' ? 'selected' : ''; ?>>Low (0-5)</option>
                                <option value="medium" <?php echo $filter_capacity === 'medium' ? 'selected' : ''; ?>>Medium (6-12)</option>
                                <option value="high" <?php echo $filter_capacity === 'high' ? 'selected' : ''; ?>>High (13+)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-muted">Activity</label>
                            <select name="activity" class="form-select form-select-sm">
                                <option value="">All</option>
                                <option value="active" <?php echo $filter_activity === 'active' ? 'selected' : ''; ?>>Active (last 7 days)</option>
                                <option value="inactive" <?php echo $filter_activity === 'inactive' ? 'selected' : ''; ?>>Inactive (7+ days)</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-sm btn-dark w-100">Apply</button>
                            <a href="team_monitoring.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th>Agent Name</th>
                                    <th>Active Workload</th>
                                    <th>Status Breakup</th>
                                    <th>Last Activity</th>
                                    <th>Capacity</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($agents_workload as $agent): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary bg-opacity-10 p-2 rounded-circle me-3 text-primary fw-bold" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                                                <?php echo strtoupper(substr($agent['username'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($agent['username']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($agent['email']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="h5 fw-bold mb-0"><?php echo $agent['total_active_leads']; ?></span>
                                        <small class="text-muted">Leads</small>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25" title="New">
                                                N: <?php echo $agent['new_leads']; ?>
                                            </span>
                                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25" title="Follow-up">
                                                F: <?php echo $agent['follow_ups']; ?>
                                            </span>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" title="Interested">
                                                I: <?php echo $agent['interested_leads']; ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($agent['last_activity']): ?>
                                            <small class="text-dark fw-medium"><?php echo date('d M, h:i A', strtotime($agent['last_activity'])); ?></small>
                                        <?php else: ?>
                                            <small class="text-muted">No recent activity</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $load_percent = min(($agent['total_active_leads'] / 20) * 100, 100); // Assuming 20 is max capacity
                                        $bar_color = 'bg-success';
                                        if ($load_percent > 80) $bar_color = 'bg-danger';
                                        elseif ($load_percent > 50) $bar_color = 'bg-warning';
                                        ?>
                                        <div class="progress" style="height: 6px; width: 100px;">
                                            <div class="progress-bar <?php echo $bar_color; ?>" role="progressbar" style="width: <?php echo $load_percent; ?>%"></div>
                                        </div>
                                        <small class="text-muted"><?php echo round($load_percent); ?>% load</small>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="leads.php?assigned_to=<?php echo $agent['id']; ?>" class="btn btn-sm btn-light border" title="View Leads">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="user_management.php?action=edit&id=<?php echo $agent['id']; ?>" class="btn btn-sm btn-light border" title="Manage Agent">
                                                <i class="fas fa-user-edit"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($agents_workload)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No agents found for selected filters.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Activity Feed -->
    <div class="row">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark">Recent Team Updates</h5>
                </div>
                <div class="card-body">
                    <div class="activity-timeline">
                        <?php
                        $activities_query = "SELECT lh.*, l.name as lead_name, u.username 
                                            FROM lead_history lh 
                                            JOIN leads l ON lh.lead_id = l.id 
                                            JOIN users u ON lh.user_id = u.id 
                                            WHERE 1=1";
                        $activities_params = [];
                        if ($filter_agent !== '') {
                            $activities_query .= " AND u.id = :agent_id";
                            $activities_params[':agent_id'] = $filter_agent;
                        }
                        $activities_query .= " ORDER BY lh.created_at DESC LIMIT 10";
                        $stmt_activities = $pdo->prepare($activities_query);
                        $stmt_activities->execute($activities_params);
                        $activities = $stmt_activities->fetchAll();
                        foreach ($activities as $act):
                        ?>
                        <div class="d-flex mb-3">
                            <div class="me-3">
                                <div class="bg-light p-2 rounded-circle">
                                    <i class="fas fa-history text-muted small"></i>
                                </div>
                            </div>
                            <div>
                                <div class="small">
                                    <strong><?php echo htmlspecialchars($act['username']); ?></strong> 
                                    <?php echo htmlspecialchars($act['action']); ?> 
                                    for lead <strong><?php echo htmlspecialchars($act['lead_name']); ?></strong>
                                </div>
                                <div class="text-muted" style="font-size: 0.7rem;">
                                    <?php echo date('h:i A, d M', strtotime($act['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark">Lead Distribution Status</h5>
                </div>
                <div class="card-body">
                    <?php
                    $sources_query = "SELECT source, COUNT(*) as count FROM leads WHERE 1=1";
                    $sources_params = [];
                    if ($filter_agent !== '') {
                        $sources_query .= " AND assigned_to = :agent_id";
                        $sources_params[':agent_id'] = $filter_agent;
                    }
                    $sources_query .= " GROUP BY source";
                    $stmt_sources = $pdo->prepare($sources_query);
                    $stmt_sources->execute($sources_params);
                    $sources = $stmt_sources->fetchAll();
                    $total = array_sum(array_column($sources, 'count'));
                    foreach ($sources as $source):
                        $percent = $total > 0 ? ($source['count'] / $total) * 100 : 0;
                    ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small fw-bold"><?php echo $source['source']; ?></span>
                            <span class="small text-muted"><?php echo $source['count']; ?> leads (<?php echo round($percent); ?>%)</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $percent; ?>%"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#agentFilterSelect').select2({
        width: '100%',
        placeholder: 'Search agent...',
        allowClear: true
    });
});
</script>

<?php include '../views/partials/footer.php'; ?>