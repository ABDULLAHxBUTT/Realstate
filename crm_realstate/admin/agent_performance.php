<?php 
$page_heading = 'Agent Performance Detail';
include '../views/partials/header.php'; 

// Role Check: Only Manager and Admin can access this folder
if ($_SESSION['admin_role'] != 'manager' && $_SESSION['admin_role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$filter_agent = isset($_GET['agent_id']) ? trim($_GET['agent_id']) : '';
$filter_date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$filter_date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
$sort_by = isset($_GET['sort_by']) ? trim($_GET['sort_by']) : 'revenue';

$agents_list = [];
if ($pdo !== null) {
    try {
        $agents_list = $pdo->query("SELECT id, username FROM users WHERE role = 'sales_agent' ORDER BY username ASC")->fetchAll();
    } catch (PDOException $e) {}
}

// Fetch performance metrics for all agents
$performance_data = [];
if ($pdo !== null) {
    try {
        $lead_join = " LEFT JOIN leads l ON u.id = l.assigned_to";
        $lead_join_conditions = [];
        $params = [];

        if ($filter_date_from !== '') {
            $lead_join_conditions[] = "DATE(l.created_at) >= :date_from";
            $params[':date_from'] = $filter_date_from;
        }
        if ($filter_date_to !== '') {
            $lead_join_conditions[] = "DATE(l.created_at) <= :date_to";
            $params[':date_to'] = $filter_date_to;
        }
        if (!empty($lead_join_conditions)) {
            $lead_join .= " AND " . implode(" AND ", $lead_join_conditions);
        }

        $query = "SELECT u.id, u.username,
                  COUNT(l.id) as total_leads,
                  SUM(CASE WHEN l.status = 'Closed' THEN 1 ELSE 0 END) as closed_deals,
                  SUM(CASE WHEN l.status = 'Lost' THEN 1 ELSE 0 END) as lost_deals,
                  SUM(CASE WHEN l.status = 'Interested' THEN 1 ELSE 0 END) as hot_leads,
                  SUM(CASE WHEN l.status = 'Closed' THEN l.closing_amount ELSE 0 END) as total_revenue,
                  AVG(CASE WHEN l.status = 'Closed' THEN l.closing_amount ELSE NULL END) as avg_deal_size
                  FROM users u
                  {$lead_join}
                  WHERE u.role = 'sales_agent'";

        if ($filter_agent !== '') {
            $query .= " AND u.id = :agent_id";
            $params[':agent_id'] = $filter_agent;
        }

        $query .= " GROUP BY u.id";

        if ($sort_by === 'leads') {
            $query .= " ORDER BY total_leads DESC";
        } elseif ($sort_by === 'closed') {
            $query .= " ORDER BY closed_deals DESC";
        } elseif ($sort_by === 'conversion') {
            $query .= " ORDER BY (CASE WHEN COUNT(l.id) = 0 THEN 0 ELSE (SUM(CASE WHEN l.status = 'Closed' THEN 1 ELSE 0 END) / COUNT(l.id)) END) DESC";
        } else {
            $query .= " ORDER BY total_revenue DESC";
        }

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $performance_data = $stmt->fetchAll();
    } catch (PDOException $e) {}
}
?>

<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted">Agent</label>
                    <select name="agent_id" class="form-select">
                        <option value="">All Agents</option>
                        <?php foreach ($agents_list as $ag): ?>
                            <option value="<?php echo $ag['id']; ?>" <?php echo $filter_agent == $ag['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($ag['username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted">From Date</label>
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted">To Date</label>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted">Sort By</label>
                    <select name="sort_by" class="form-select">
                        <option value="revenue" <?php echo $sort_by === 'revenue' ? 'selected' : ''; ?>>Revenue</option>
                        <option value="conversion" <?php echo $sort_by === 'conversion' ? 'selected' : ''; ?>>Conversion</option>
                        <option value="leads" <?php echo $sort_by === 'leads' ? 'selected' : ''; ?>>Total Leads</option>
                        <option value="closed" <?php echo $sort_by === 'closed' ? 'selected' : ''; ?>>Closed Deals</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-dark w-100">Apply</button>
                    <a href="agent_performance.php" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Top Performers Summary -->
    <div class="row g-4 mb-4">
        <?php 
        $top_agent = !empty($performance_data) ? $performance_data[0] : null;
        if ($top_agent):
        ?>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                <div class="card-body p-0">
                    <div class="p-4 bg-primary text-white">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="text-uppercase fw-bold opacity-75 mb-0 small">Top Performer</h6>
                            <i class="fas fa-crown text-warning fa-2x"></i>
                        </div>
                        <h3 class="fw-bold mb-1"><?php echo htmlspecialchars($top_agent['username']); ?></h3>
                        <p class="mb-0 opacity-75 small">Leading by Revenue</p>
                    </div>
                    <div class="p-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Revenue Generated</span>
                            <span class="fw-bold">AED <?php echo number_format($top_agent['total_revenue']); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Deals Closed</span>
                            <span class="fw-bold"><?php echo $top_agent['closed_deals']; ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Conversion</span>
                            <span class="fw-bold text-success">
                                <?php echo $top_agent['total_leads'] > 0 ? round(($top_agent['closed_deals'] / $top_agent['total_leads']) * 100, 1) : 0; ?>%
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="col-md-8">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark">Revenue Comparison</h5>
                </div>
                <div class="card-body">
                    <?php 
                    $max_rev = !empty($performance_data) ? (float) max(array_column($performance_data, 'total_revenue')) : 0.0;
                    $max_rev = $max_rev > 0 ? $max_rev : 1.0;
                    foreach ($performance_data as $agent): 
                        $agent_revenue = (float) ($agent['total_revenue'] ?? 0);
                        $rev_percent = ($agent_revenue / $max_rev) * 100;
                    ?>
                    <div class="mb-4">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold small"><?php echo htmlspecialchars($agent['username']); ?></span>
                            <span class="fw-bold small">AED <?php echo number_format($agent['total_revenue']); ?></span>
                        </div>
                        <div class="progress" style="height: 12px; border-radius: 10px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $rev_percent; ?>%"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Performance Table -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark">Agent Efficiency Metrics</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Agent</th>
                                    <th>Leads Handled</th>
                                    <th>Closed</th>
                                    <th>Lost</th>
                                    <th>Hot Leads</th>
                                    <th>Conversion %</th>
                                    <th>Avg Deal Size</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($performance_data as $agent): 
                                    $conv_rate = $agent['total_leads'] > 0 ? round(($agent['closed_deals'] / $agent['total_leads']) * 100, 1) : 0;
                                    $row_class = '';
                                    if ($conv_rate > 20) $row_class = 'table-success-soft';
                                ?>
                                <tr class="<?php echo $row_class; ?>">
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($agent['username']); ?></div>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?php echo $agent['total_leads']; ?></span></td>
                                    <td><span class="text-success fw-bold"><?php echo $agent['closed_deals']; ?></span></td>
                                    <td><span class="text-danger"><?php echo $agent['lost_deals']; ?></span></td>
                                    <td><span class="text-warning fw-bold"><?php echo $agent['hot_leads']; ?></span></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="fw-bold me-2"><?php echo $conv_rate; ?>%</div>
                                            <div class="progress flex-grow-1" style="height: 4px; min-width: 50px;">
                                                <div class="progress-bar bg-primary" style="width: <?php echo $conv_rate; ?>%"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>AED <?php echo number_format($agent['avg_deal_size'] ?: 0); ?></td>
                                    <td>
                                        <a href="reports.php?agent_id=<?php echo $agent['id']; ?>" class="btn btn-sm btn-dark rounded-pill px-3">Full Report</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($performance_data)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">No performance data found for selected filters.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .table-success-soft { background-color: rgba(25, 135, 84, 0.05); }
</style>

<?php include '../views/partials/footer.php'; ?>