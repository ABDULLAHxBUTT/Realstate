<?php
$page_heading = 'Sales Reports';
include '../views/partials/header.php';

// Role Check: Only Manager and Admin can access this folder
if ($role != 'manager' && $role != 'admin') {
    header("Location: ../login.php");
    exit();
}

$error = '';

// 1. FILTERS LOGIC
$filter_agent = isset($_GET['agent_id']) && $_GET['agent_id'] !== '' ? $_GET['agent_id'] : null;
$filter_from = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$filter_to = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');

// Fetch agents for filter dropdown
$agents_list = $pdo->query("SELECT id, username FROM users WHERE role != 'admin' ORDER BY username ASC")->fetchAll();

try {
    // 2. STATS DATA
    $total_leads = $pdo->query("SELECT COUNT(*) FROM leads")->fetchColumn();
    $new_leads = $pdo->query("SELECT COUNT(*) FROM leads WHERE status = 'New'")->fetchColumn();
    $closed_leads = $pdo->query("SELECT COUNT(*) FROM leads WHERE status = 'Closed' OR status = 'Lost'")->fetchColumn();
    $total_properties = $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn();
    $available_properties = $pdo->query("SELECT COUNT(*) FROM properties WHERE status = 'Available'")->fetchColumn();
    $sold_properties = $pdo->query("SELECT COUNT(*) FROM properties WHERE status = 'Sold'")->fetchColumn();
    $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_agents = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('sales_agent', 'manager')")->fetchColumn();

    // 3. DETAILED LIST QUERY
    $query = "SELECT l.name as client_name, l.closing_amount, l.updated_at as close_date, 
                     u.username as agent_name, p.title as property_title
              FROM leads l
              JOIN users u ON l.assigned_to = u.id
              LEFT JOIN property_leads pl ON l.id = pl.lead_id
              LEFT JOIN properties p ON pl.property_id = p.id
              WHERE l.status = 'Closed' 
              AND DATE(l.updated_at) BETWEEN :from AND :to";

    if ($filter_agent) { $query .= " AND u.id = :agent_id"; }
    $query .= " ORDER BY l.updated_at DESC";

    $stmt = $pdo->prepare($query);
    $params = [':from' => $filter_from, ':to' => $filter_to];
    if ($filter_agent) { $params[':agent_id'] = $filter_agent; }
    $stmt->execute($params);
    $sales_data = $stmt->fetchAll();

} catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
}
?>

<style>
    /* Select2 Custom Styling to match bg-light */
    .select2-container--default .select2-selection--single {
        background-color: #f8f9fa !important;
        border: none !important;
        height: 38px !important;
        border-radius: 8px !important;
        display: flex;
        align-items: center;
        font-size: 0.875rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px !important;
        padding-left: 12px !important;
        color: #6c757d !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px !important;
    }
    .select2-dropdown {
        border: 1px solid #dee2e6 !important;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        border-radius: 8px !important;
        overflow: hidden;
    }
    .select2-results__option--highlighted[aria-selected] {
        background-color: #7E061B !important;
    }

    .report-card {
        border-radius: 15px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: none;
    }
    .report-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
    }
    .stats-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        font-size: 1.25rem;
    }
    .filter-section {
        background: #fff;
        border-radius: 15px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.03);
    }
    .table-container {
        background: #fff;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0,0,0,0.03);
    }
    .custom-table thead th {
        background-color: #f8f9fa;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        font-weight: 700;
        color: #6c757d;
        border-bottom: 2px solid #edf2f7;
        padding: 1.25rem 1rem;
    }
    .custom-table tbody td {
        padding: 1.25rem 1rem;
        vertical-align: middle;
        border-bottom: 1px solid #edf2f7;
    }
    .agent-pill {
        background: #f1f5f9;
        color: #475569;
        padding: 4px 12px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.85rem;
    }
    .revenue-text {
        color: #7E061B;
        font-weight: 800;
    }
</style>

<div class="container-fluid px-4">
    <div class="d-flex justify-content-end flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4">
        <div class="btn-toolbar mb-2 mb-md-0">
            <button type="button" class="btn btn-outline-dark btn-sm me-2" onclick="window.print()">
                <i class="fas fa-print me-2"></i>Print Report
            </button>
        </div>
    </div>

    <!-- Stats Overview -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card report-card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="stats-icon bg-danger bg-opacity-10 text-danger me-3">
                            <i class="fas fa-funnel-dollar"></i>
                        </div>
                        <h6 class="card-title mb-0 fw-bold">Leads Performance</h6>
                    </div>
                    <div class="row text-center">
                        <div class="col-4 border-end">
                            <h4 class="fw-bold mb-0"><?php echo $total_leads; ?></h4>
                            <small class="text-muted">Total</small>
                        </div>
                        <div class="col-4 border-end">
                            <h4 class="fw-bold text-info mb-0"><?php echo $new_leads; ?></h4>
                            <small class="text-muted">New</small>
                        </div>
                        <div class="col-4">
                            <h4 class="fw-bold text-success mb-0"><?php echo $closed_leads; ?></h4>
                            <small class="text-muted">Closed</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card report-card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="stats-icon bg-primary bg-opacity-10 text-primary me-3">
                            <i class="fas fa-home"></i>
                        </div>
                        <h6 class="card-title mb-0 fw-bold">Property Status</h6>
                    </div>
                    <div class="row text-center">
                        <div class="col-4 border-end">
                            <h4 class="fw-bold mb-0"><?php echo $total_properties; ?></h4>
                            <small class="text-muted">Total</small>
                        </div>
                        <div class="col-4 border-end">
                            <h4 class="fw-bold text-success mb-0"><?php echo $available_properties; ?></h4>
                            <small class="text-muted">Active</small>
                        </div>
                        <div class="col-4">
                            <h4 class="fw-bold text-danger mb-0"><?php echo $sold_properties; ?></h4>
                            <small class="text-muted">Sold</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card report-card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="stats-icon bg-warning bg-opacity-10 text-warning me-3">
                            <i class="fas fa-users"></i>
                        </div>
                        <h6 class="card-title mb-0 fw-bold">Team Overview</h6>
                    </div>
                    <div class="row text-center">
                        <div class="col-6 border-end">
                            <h4 class="fw-bold mb-0"><?php echo $total_users; ?></h4>
                            <small class="text-muted">Total Users</small>
                        </div>
                        <div class="col-6">
                            <h4 class="fw-bold text-info mb-0"><?php echo $total_agents; ?></h4>
                            <small class="text-muted">Sales Agents</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="filter-section p-4 mb-4">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted">Filter by Agent</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-0"><i class="fas fa-user-tie text-muted"></i></span>
                    <select name="agent_id" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                        <option value="">All Agents</option>
                        <?php foreach($agents_list as $ag): ?>
                            <option value="<?php echo $ag['id']; ?>" <?php echo $filter_agent == $ag['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($ag['username']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">From Date</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-0"><i class="fas fa-calendar-alt text-muted"></i></span>
                    <input type="date" name="from_date" value="<?php echo $filter_from; ?>" class="form-control border-0 bg-light" onchange="this.form.submit()">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">To Date</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-0"><i class="fas fa-calendar-check text-muted"></i></span>
                    <input type="date" name="to_date" value="<?php echo $filter_to; ?>" class="form-control border-0 bg-light" onchange="this.form.submit()">
                </div>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark w-100 shadow-sm">
                    <i class="fas fa-filter me-2"></i>Apply
                </button>
                <a href="reports.php" class="btn btn-outline-secondary shadow-sm">
                    <i class="fas fa-sync"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Detailed Sales Report Table -->
    <div class="table-container mb-4">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold"><i class="fas fa-list-ul me-2 text-danger"></i>Sales Performance Log</h5>
            <?php if ($sales_data): ?>
                <span class="badge bg-soft-success text-success px-3 py-2 rounded-pill border">
                    Total Revenue: AED <?php echo number_format(array_sum(array_column($sales_data, 'closing_amount')), 2); ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table custom-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Sales Representative</th>
                        <th>Property Title</th>
                        <th>Client Details</th>
                        <th>Closing Date</th>
                        <th class="text-end pe-4">Revenue (AED)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($sales_data): ?>
                        <?php foreach ($sales_data as $sale): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm bg-light text-dark rounded-circle me-2 d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 0.8rem;">
                                        <?php echo strtoupper(substr($sale['agent_name'], 0, 1)); ?>
                                    </div>
                                    <span class="fw-semibold"><?php echo htmlspecialchars($sale['agent_name']); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-primary border px-2 py-1">
                                    <i class="fas fa-building me-1"></i><?php echo htmlspecialchars($sale['property_title'] ?: 'Direct Sale'); ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($sale['client_name']); ?></div>
                                <small class="text-muted">Verified Deal</small>
                            </td>
                            <td>
                                <span class="text-muted"><i class="far fa-clock me-1"></i><?php echo date('d M, Y', strtotime($sale['close_date'])); ?></span>
                            </td>
                            <td class="text-end pe-4">
                                <span class="revenue-text h6 mb-0">AED <?php echo number_format($sale['closing_amount'], 2); ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="py-4">
                                    <i class="fas fa-folder-open fa-3x text-light mb-3"></i>
                                    <p class="text-muted h6">No closed deals found for the selected period.</p>
                                    <small class="text-muted">Try adjusting your date filters or agent selection.</small>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Initialize Select2 -->
<script>
$(document).ready(function() {
    $('.select2').select2({
        theme: 'default',
        width: '100%',
        placeholder: 'Select an option'
    });

    // Auto-focus search field when Select2 opens
    $(document).on('select2:open', () => {
        const searchField = document.querySelector('.select2-search__field');
        if (searchField) {
            searchField.focus();
        }
    });
});
</script>

<?php include '../views/partials/footer.php'; ?>