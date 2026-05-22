<?php
ob_start();
$page_heading = 'Closed Deals';
include '../views/partials/header.php';

// Access Control - Manager aur Admin dono dekh sakte hain
if ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'manager') {
    header("Location: dashboard.php");
    exit();
}

$closed_deals = [];
$filter_agent = isset($_GET['assigned_to']) ? $_GET['assigned_to'] : '';

if ($pdo !== null) {
    try {
        $query = "SELECT l.*, u.username as assigned_agent, p.title as property_title, p.id as property_id 
                  FROM leads l 
                  LEFT JOIN users u ON l.assigned_to = u.id 
                  LEFT JOIN property_leads pl ON l.id = pl.lead_id 
                  LEFT JOIN properties p ON pl.property_id = p.id
                  WHERE l.status = 'Closed'";
        $params = [];

        if ($filter_agent) {
            $query .= " AND l.assigned_to = :agent_id";
            $params[':agent_id'] = $filter_agent;
        }

        $query .= " ORDER BY l.updated_at DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $closed_deals = $stmt->fetchAll();

        // Fetch agents for filter
        $stmt = $pdo->query("SELECT id, username FROM users WHERE role IN ('manager', 'sales_agent') ORDER BY username ASC");
        $agents = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching closed deals: " . $e->getMessage());
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Closed Deals (Team)</h1>
</div>

<!-- Filters -->
<div class="card mb-4 shadow-sm border-0">
    <div class="card-body p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Filter by Agent</label>
                <select name="assigned_to" class="form-select border-0 bg-light" onchange="this.form.submit()">
                    <option value="">All Agents</option>
                    <?php foreach ($agents as $agent): ?>
                        <option value="<?php echo $agent['id']; ?>" <?php echo $filter_agent == $agent['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($agent['username']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <a href="closed_deals.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Property</th>
                        <th>Amount</th>
                        <th>Time to Close</th>
                        <th>Agent</th>
                        <th>Closed Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($closed_deals) > 0): ?>
                        <?php foreach ($closed_deals as $deal): ?>
                            <tr>
                                <td><?php echo $deal['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($deal['name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($deal['phone']); ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($deal['property_title'] ?: 'N/A'); ?>
                                </td>
                                <td>
                                    <span class="fw-bold text-success">AED <?php echo number_format($deal['closing_amount'], 2); ?></span>
                                </td>
                                <td>
                                    <?php 
                                    $created = new DateTime($deal['created_at']);
                                    $updated = new DateTime($deal['updated_at']);
                                    $interval = $created->diff($updated);
                                    
                                    if ($interval->y > 0) echo $interval->y . 'y ';
                                    if ($interval->m > 0) echo $interval->m . 'm ';
                                    if ($interval->d > 0) echo $interval->d . 'd ';
                                    if ($interval->h > 0) echo $interval->h . 'h ';
                                    if ($interval->i > 0) echo $interval->i . 'm';
                                    if ($interval->days == 0 && $interval->h == 0 && $interval->i == 0) echo 'Fast';
                                    ?>
                                </td>
                                <td>
                                    <span class="badge bg-info text-dark"><?php echo htmlspecialchars($deal['assigned_agent'] ?: 'N/A'); ?></span>
                                </td>
                                <td>
                                    <small><?php echo date('M d, Y', strtotime($deal['updated_at'])); ?></small>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewHistory(<?php echo $deal['id']; ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No closed deals found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="historyContainer"></div>

<script>
function viewHistory(id) {
    fetch(`../admin/get_lead_history.php?id=${id}`)
        .then(r => r.text())
        .then(html => {
            document.getElementById('historyContainer').innerHTML = html;
            new bootstrap.Modal(document.getElementById('historyModal')).show();
        });
}
</script>

<?php include '../views/partials/footer.php'; ?>