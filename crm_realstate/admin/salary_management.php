<?php
ob_start();
$page_heading = 'Salary Management';
include '../views/partials/header.php';
global $pdo;

// 1. GET FILTERS FROM URL
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('m');
$selected_year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$filter_agent = isset($_GET['agent_id']) && $_GET['agent_id'] !== '' ? $_GET['agent_id'] : null;
$filter_type = isset($_GET['emp_type']) && $_GET['emp_type'] !== '' ? $_GET['emp_type'] : null;
$filter_status = isset($_GET['status']) && $_GET['status'] !== '' ? $_GET['status'] : null;
$view = isset($_GET['view']) ? $_GET['view'] : 'payment';

// 2. POST HANDLER FOR MARK AS PAID
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_paid'])) {
    $user_id = $_POST['user_id'];
    $amount = $_POST['total_amount'];
    $fixed = $_POST['fixed_amount'];
    $comm = $_POST['commission_amount'];
    $m = $_POST['month'];
    $y = $_POST['year'];
    
    try {
        // Check if already paid for this month/year
        $check = $pdo->prepare("SELECT id FROM salary_payments WHERE user_id = ? AND month = ? AND year = ?");
        $check->execute([$user_id, $m, $y]);
        $existing = $check->fetch();
        
        if ($existing) {
            // Update existing payment if amount changed (e.g. new sale added)
            $stmt = $pdo->prepare("UPDATE salary_payments SET amount = ?, fixed_amount = ?, commission_amount = ?, payment_date = CURDATE() WHERE id = ?");
            $stmt->execute([$amount, $fixed, $comm, $existing['id']]);
            $success_msg = "Salary payment updated with new balance!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO salary_payments (user_id, amount, fixed_amount, commission_amount, month, year, payment_date) VALUES (?, ?, ?, ?, ?, ?, CURDATE())");
            $stmt->execute([$user_id, $amount, $fixed, $comm, $m, $y]);
            $success_msg = "Salary marked as paid successfully!";
        }
    } catch (PDOException $e) {
        $error = "Error marking payment: " . $e->getMessage();
    }
}

// 2b. POST HANDLER FOR DELETE PAYMENT HISTORY
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_payment'])) {
    $payment_id = isset($_POST['payment_id']) ? (int)$_POST['payment_id'] : 0;
    $redirect_params = [
        'view=history',
        'month=' . urlencode($selected_month),
        'year=' . urlencode($selected_year)
    ];

    if ($filter_agent) {
        $redirect_params[] = 'agent_id=' . urlencode($filter_agent);
    }
    if ($filter_type) {
        $redirect_params[] = 'emp_type=' . urlencode($filter_type);
    }

    if ($payment_id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM salary_payments WHERE id = ?");
            $stmt->execute([$payment_id]);
            $success_msg = "Payment history deleted successfully!";
        } catch (PDOException $e) {
            $error = friendlyDeleteError($e, 'payment');
        }
    } else {
        $error = "Invalid payment record selected.";
    }
}

// 3. FETCH AGENTS LIST FOR DROPDOWN
$agents_list = $pdo->query("SELECT id, username FROM users WHERE role != 'admin' ORDER BY username ASC")->fetchAll();

// Summary Stats Initialization
$total_payroll = 0;
$total_fixed = 0;
$total_commissions = 0;
$active_agents_count = 0;

if ($view === 'payment') {
    try {
        // 3. MAIN QUERY: Join Users with Closed Leads and Properties
        $query = "SELECT 
                    u.id as user_id, u.username, u.employment_type, u.salary as fixed_salary, u.commission_percent,
                    l.name as client_name, l.closing_amount, l.updated_at as closing_date,
                    p.title as property_title,
                    (SELECT id FROM salary_payments WHERE user_id = u.id AND month = :month AND year = :year LIMIT 1) as payment_id,
                    (SELECT amount FROM salary_payments WHERE user_id = u.id AND month = :month AND year = :year LIMIT 1) as paid_amount
                  FROM users u
                  LEFT JOIN leads l ON u.id = l.assigned_to AND l.status = 'Closed' 
                  AND MONTH(l.updated_at) = :month AND YEAR(l.updated_at) = :year
                  LEFT JOIN property_leads pl ON l.id = pl.lead_id
                  LEFT JOIN properties p ON pl.property_id = p.id
                  WHERE u.role != 'admin'";

        // Apply Dynamic Filters
        if ($filter_agent) { $query .= " AND u.id = :agent_id"; }
        if ($filter_type) { $query .= " AND u.employment_type = :emp_type"; }
        
        // Apply Paid/Unpaid Filter
        if ($filter_status === 'paid') {
            $query .= " AND EXISTS (SELECT 1 FROM salary_payments WHERE user_id = u.id AND month = :month AND year = :year)";
        } elseif ($filter_status === 'unpaid') {
            $query .= " AND NOT EXISTS (SELECT 1 FROM salary_payments WHERE user_id = u.id AND month = :month AND year = :year)";
        }

        $query .= " ORDER BY u.username ASC";

        $stmt = $pdo->prepare($query);
        $params = [':month' => $selected_month, ':year' => $selected_year];
        if ($filter_agent) { $params[':agent_id'] = $filter_agent; }
        if ($filter_type) { $params[':emp_type'] = $filter_type; }
        
        $stmt->execute($params);
        $records = $stmt->fetchAll();

        // 4. GROUP DATA BY AGENT
        $ledger = [];
        foreach ($records as $row) {
            $ledger[$row['username']]['info'] = [
                'id' => $row['user_id'],
                'type' => $row['employment_type'],
                'fixed' => $row['fixed_salary'],
                'perc' => $row['commission_percent'],
                'is_paid' => $row['payment_id'] ? true : false,
                'paid_amount' => $row['paid_amount'] ?: 0
            ];
            if ($row['closing_amount']) {
                $ledger[$row['username']]['deals'][] = $row;
            }
        }

        // Calculate Summary Stats
        foreach ($ledger as $agent => $data) {
            $active_agents_count++;
            $fixed = ($data['info']['type'] == 'Commission Only') ? 0 : $data['info']['fixed'];
            $total_fixed += $fixed;
            
            $agent_comm = 0;
            if (isset($data['deals'])) {
                foreach ($data['deals'] as $deal) {
                    $agent_comm += ($deal['closing_amount'] * $data['info']['perc']) / 100;
                }
            }
            $total_commissions += $agent_comm;
        }
        $total_payroll = $total_fixed + $total_commissions;

    } catch (PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
} else {
    // HISTORY VIEW
    $history_records = [];
    $hist_total_fixed = 0;
    $hist_total_comm = 0;
    $hist_total_amount = 0;
    
    try {
        $hist_query = "SELECT sp.*, u.username, u.employment_type 
                      FROM salary_payments sp 
                      JOIN users u ON sp.user_id = u.id 
                      WHERE 1=1";
        
        if ($filter_agent) { $hist_query .= " AND sp.user_id = :agent_id"; }
        if ($filter_type) { $hist_query .= " AND u.employment_type = :emp_type"; }
        if ($selected_month) { $hist_query .= " AND sp.month = :month"; }
        if ($selected_year) { $hist_query .= " AND sp.year = :year"; }
        
        $hist_query .= " ORDER BY sp.payment_date DESC";
        
        $stmt = $pdo->prepare($hist_query);
        $params = [];
        if ($filter_agent) { $params[':agent_id'] = $filter_agent; }
        if ($filter_type) { $params[':emp_type'] = $filter_type; }
        if ($selected_month) { $params[':month'] = $selected_month; }
        if ($selected_year) { $params[':year'] = $selected_year; }
        
        $stmt->execute($params);
        $history_records = $stmt->fetchAll();

        // Calculate Totals for History
        foreach ($history_records as $record) {
            $hist_total_fixed += $record['fixed_amount'];
            $hist_total_comm += $record['commission_amount'];
            $hist_total_amount += $record['amount'];
        }
    } catch (PDOException $e) {
        $error = "History Error: " . $e->getMessage();
    }
}
?>

<style>
    .nav-tabs-custom {
        border-bottom: 2px solid #eee;
        margin-bottom: 30px;
    }
    .nav-tabs-custom .nav-link {
        border: none;
        color: #6c757d;
        font-weight: 600;
        padding: 12px 25px;
        position: relative;
        transition: all 0.3s;
    }
    .nav-tabs-custom .nav-link.active {
        color: #7E061B;
        background: transparent;
    }
    .nav-tabs-custom .nav-link.active::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        width: 100%;
        height: 2px;
        background-color: #7E061B;
    }
    .salary-card {
        border-radius: 15px;
        border: none;
        transition: transform 0.3s ease;
    }
    .salary-card:hover {
        transform: translateY(-5px);
    }
    .stat-card {
        border-radius: 20px;
        border: none;
        color: white;
        overflow: hidden;
        position: relative;
    }
    .card-total { background: linear-gradient(135deg, #7E061B 0%, #a80a24 100%); }
    .card-fixed { background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); }
    .card-comm { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
    .card-agents { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
    
    .stats-icon {
        position: absolute;
        right: 15px;
        bottom: 15px;
        font-size: 3rem;
        opacity: 0.2;
        transform: rotate(-15deg);
    }
    .slip-header {
        background: #1a1c1e;
        color: white;
        border-bottom: 2px solid #7E061B;
    }
    .slip-header h4 {
        color: #fff !important;
    }
    .slip-header .text-muted {
        color: rgba(255,255,255,0.6) !important;
    }
    .slip-header .badge {
        background-color: #7E061B !important;
        color: white !important;
    }
    .filter-section {
        background: #fff;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    /* Select2 Custom Styling to match bg-light */
    .select2-container--default .select2-selection--single {
        background-color: #f8f9fa !important;
        border: none !important;
        height: 41px !important;
        border-radius: 8px !important;
        display: flex;
        align-items: center;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #212529 !important;
        padding-left: 12px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 41px !important;
    }
    .select2-dropdown {
        border: 1px solid #eee !important;
        border-radius: 10px !important;
        box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
    }
    .select2-search__field {
        border-radius: 5px !important;
        padding: 8px !important;
    }
    /* Keep Select2 Search Active/Visible */
    .select2-container--open .select2-dropdown--below {
        margin-top: 5px !important;
    }
    /* If the user wants the search to be always ready, we can auto-open it or use focus */

    @media print {
        .no-print { display: none !important; }
        .card { border: 1px solid #ddd !important; box-shadow: none !important; }
        .stat-card { display: none !important; }
        .filter-section { display: none !important; }
        .page-break { page-break-after: always; }
    }
</style>

<div class="container-fluid pb-5">
    <!-- Tab Navigation -->
    <ul class="nav nav-tabs-custom no-print">
        <li class="nav-item">
            <a class="nav-link <?php echo $view === 'payment' ? 'active' : ''; ?>" href="salary_management.php?view=payment">
                <i class="fas fa-money-bill-wave me-2"></i>Make Payment
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $view === 'history' ? 'active' : ''; ?>" href="salary_management.php?view=history">
                <i class="fas fa-history me-2"></i>Payment History
            </a>
        </li>
    </ul>

    <?php if (isset($success_msg)): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($view === 'payment'): ?>
        <!-- Quick Stats -->
        <div class="row g-4 mb-4 mt-1">
            <div class="col-md-3">
                <div class="card stat-card card-total shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-uppercase fw-bold text-white-50 small mb-1">Total Payroll</h6>
                        <h2 class="fw-bold mb-0">AED <?php echo number_format($total_payroll, 0); ?></h2>
                        <i class="fas fa-money-check-alt stats-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card card-fixed shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-uppercase fw-bold text-white-50 small mb-1">Fixed Salaries</h6>
                        <h2 class="fw-bold mb-0">AED <?php echo number_format($total_fixed, 0); ?></h2>
                        <i class="fas fa-user-tie stats-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card card-comm shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-uppercase fw-bold text-white-50 small mb-1">Commissions</h6>
                        <h2 class="fw-bold mb-0">AED <?php echo number_format($total_commissions, 0); ?></h2>
                        <i class="fas fa-percentage stats-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card card-agents shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-uppercase fw-bold text-white-50 small mb-1">Active Agents</h6>
                        <h2 class="fw-bold mb-0"><?php echo $active_agents_count; ?></h2>
                        <i class="fas fa-users stats-icon"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters for Make Payment -->
        <div class="filter-section mb-4 no-print">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-sliders-h me-2 text-primary"></i>Payment Filters</h5>
                <a href="salary_management.php?view=payment" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="fas fa-redo me-1 small"></i> Reset
                </a>
            </div>
            <form method="GET" class="row g-3 align-items-end">
                <input type="hidden" name="view" value="payment">
                <div class="col-md-3">
                    <label class="form-label fw-bold text-muted small">Search Agent</label>
                    <select name="agent_id" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                        <option value="">All Agents</option>
                        <?php foreach($agents_list as $ag): ?>
                            <option value="<?php echo $ag['id']; ?>" <?php echo $filter_agent == $ag['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($ag['username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small">Type</label>
                    <select name="emp_type" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                        <option value="">All Types</option>
                        <option value="Fixed Salary" <?php echo $filter_type == 'Fixed Salary' ? 'selected' : ''; ?>>Fixed Salary</option>
                        <option value="Commission Only" <?php echo $filter_type == 'Commission Only' ? 'selected' : ''; ?>>Commission Only</option>
                        <option value="Hybrid" <?php echo $filter_type == 'Hybrid' ? 'selected' : ''; ?>>Hybrid</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small">Status</label>
                    <select name="status" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                        <option value="">All Status</option>
                        <option value="paid" <?php echo $filter_status == 'paid' ? 'selected' : ''; ?>>Paid</option>
                        <option value="unpaid" <?php echo $filter_status == 'unpaid' ? 'selected' : ''; ?>>Unpaid</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small">Month</label>
                    <select name="month" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                        <option value="">Select Month</option>
                        <?php for($m=1; $m<=12; $m++): $m_val = sprintf('%02d', $m); ?>
                            <option value="<?php echo $m_val; ?>" <?php echo $selected_month == $m_val ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small">Year</label>
                    <select name="year" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                        <?php for($y=date('Y'); $y>=2024; $y--): ?>
                            <option value="<?php echo $y; ?>" <?php echo $selected_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-dark w-100 shadow-sm">
                        <i class="fas fa-filter me-2"></i>Apply
                    </button>
                    <button type="button" onclick="window.print()" class="btn btn-outline-dark shadow-sm">
                        <i class="fas fa-print"></i>
                    </button>
                </div>
            </form>
        </div>

        <!-- Ledger / Slips -->
        <div class="row">
            <?php if (!empty($ledger)): ?>
                <?php foreach ($ledger as $agent => $data): 
                    $total_commission = 0;
                    $fixed_pay = ($data['info']['type'] == 'Commission Only') ? 0 : $data['info']['fixed'];
                ?>
                <div class="col-12 mb-4 page-break">
                    <div class="card salary-card shadow-sm overflow-hidden">
                        <div class="card-header slip-header p-4 d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($agent); ?></h4>
                                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3">
                                    <?php echo $data['info']['type']; ?>
                                </span>
                                <span class="text-muted small ms-2">
                                    <i class="far fa-calendar-alt me-1"></i>
                                    <?php echo date('F Y', mktime(0, 0, 0, $selected_month, 1, $selected_year)); ?>
                                </span>
                            </div>
                            <div class="text-end">
                                <div class="small text-muted mb-1 text-uppercase fw-bold">Fixed Pay</div>
                                <h5 class="fw-bold mb-0">AED <?php echo number_format($fixed_pay, 2); ?></h5>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th class="ps-4 py-3 border-0 small text-uppercase text-muted">Deal Details</th>
                                            <th class="py-3 border-0 small text-uppercase text-muted text-center">Closing Amount</th>
                                            <th class="py-3 border-0 small text-uppercase text-muted text-center">Commission %</th>
                                            <th class="pe-4 py-3 border-0 small text-uppercase text-muted text-end">Commission Earned</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (isset($data['deals'])): ?>
                                            <?php foreach ($data['deals'] as $deal): 
                                                $earning = ($deal['closing_amount'] * $data['info']['perc']) / 100;
                                                $total_commission += $earning;
                                            ?>
                                            <tr>
                                                <td class="ps-4 py-3">
                                                    <div class="fw-bold"><?php echo htmlspecialchars($deal['property_title']); ?></div>
                                                    <div class="small text-muted"><?php echo htmlspecialchars($deal['client_name']); ?> • <?php echo date('d M, Y', strtotime($deal['closing_date'])); ?></div>
                                                </td>
                                                <td class="text-center">AED <?php echo number_format($deal['closing_amount'], 2); ?></td>
                                                <td class="text-center">
                                                    <span class="badge bg-light text-dark border"><?php echo number_format($data['info']['perc'], 2); ?>%</span>
                                                </td>
                                                <td class="pe-4 text-end fw-bold text-success">+ AED <?php echo number_format($earning, 2); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-5">
                                                    <i class="fas fa-hand-holding-usd fa-2x mb-2 opacity-25"></i>
                                                    <p class="mb-0">No closed deals this month.</p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                    <tfoot class="border-top" style="background-color: #fcfcfc;">
                                        <tr>
                                            <td colspan="3" class="text-end py-4">
                                                <div class="text-muted small text-uppercase fw-bold mb-1">Commission Total</div>
                                                <h6 class="fw-bold mb-0">AED <?php echo number_format($total_commission, 2); ?></h6>
                                            </td>
                                            <td class="pe-4 text-end py-4">
                                                <div class="text-primary small text-uppercase fw-bold mb-1">Net Payable</div>
                                                <h4 class="fw-bold mb-0 text-primary">AED <?php echo number_format($fixed_pay + $total_commission, 2); ?></h4>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer bg-white p-3 no-print d-flex justify-content-end align-items-center">
                            <?php 
                            $current_payable = $fixed_pay + $total_commission;
                            $is_already_paid = $data['info']['is_paid'];
                            $previously_paid_amount = $data['info']['paid_amount'];
                            
                            // Condition: Agar payment ho chuki hai LEKIN ab payable amount zyada hai (nayi sale ki wajah se)
                            // Tab "Mark as Paid" button wapis dikhana hai.
                            $show_pay_button = !$is_already_paid || ($current_payable > $previously_paid_amount);
                            
                            if (!$show_pay_button): ?>
                                <span class="badge bg-success py-2 px-3 rounded-pill me-2">
                                    <i class="fas fa-check-double me-1"></i> Already Paid (AED <?php echo number_format($previously_paid_amount, 2); ?>)
                                </span>
                            <?php else: ?>
                                <?php if ($is_already_paid): ?>
                                    <span class="badge bg-warning text-dark py-2 px-3 rounded-pill me-2">
                                        <i class="fas fa-exclamation-triangle me-1"></i> Balance Due: AED <?php echo number_format($current_payable - $previously_paid_amount, 2); ?>
                                    </span>
                                <?php endif; ?>
                                <form method="POST" onsubmit="return confirm('<?php echo $is_already_paid ? "Update payment with new balance?" : "Mark this as paid?"; ?>')">
                                    <input type="hidden" name="user_id" value="<?php echo $data['info']['id']; ?>">
                                    <input type="hidden" name="total_amount" value="<?php echo $current_payable; ?>">
                                    <input type="hidden" name="fixed_amount" value="<?php echo $fixed_pay; ?>">
                                    <input type="hidden" name="commission_amount" value="<?php echo $total_commission; ?>">
                                    <input type="hidden" name="month" value="<?php echo $selected_month; ?>">
                                    <input type="hidden" name="year" value="<?php echo $selected_year; ?>">
                                    <button type="submit" name="mark_paid" class="btn btn-sm <?php echo $is_already_paid ? 'btn-warning' : 'btn-primary'; ?>">
                                        <i class="fas fa-check-circle me-1"></i> <?php echo $is_already_paid ? 'Pay Remaining Balance' : 'Mark as Paid'; ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <div class="bg-light d-inline-block p-5 rounded-circle mb-4">
                        <i class="fas fa-search fa-4x text-muted"></i>
                    </div>
                    <h3>No records found</h3>
                    <p class="text-muted">Try adjusting your filters to find what you're looking for.</p>
                    <a href="salary_management.php" class="btn btn-dark mt-3 px-4">Clear All Filters</a>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- History View Content -->
        <!-- Filters for Payment History -->
        <div class="filter-section mb-4 no-print">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-history me-2 text-primary"></i>History Filters</h5>
                <a href="salary_management.php?view=history" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="fas fa-redo me-1 small"></i> Reset
                </a>
            </div>
            <form method="GET" class="row g-3 align-items-end">
                <input type="hidden" name="view" value="history">
                <div class="col-md-3">
                    <label class="form-label fw-bold text-muted small">Search Agent</label>
                    <select name="agent_id" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                        <option value="">All Agents</option>
                        <?php foreach($agents_list as $ag): ?>
                            <option value="<?php echo $ag['id']; ?>" <?php echo $filter_agent == $ag['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($ag['username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small">Type</label>
                    <select name="emp_type" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                        <option value="">All Types</option>
                        <option value="Fixed Salary" <?php echo $filter_type == 'Fixed Salary' ? 'selected' : ''; ?>>Fixed Salary</option>
                        <option value="Commission Only" <?php echo $filter_type == 'Commission Only' ? 'selected' : ''; ?>>Commission Only</option>
                        <option value="Hybrid" <?php echo $filter_type == 'Hybrid' ? 'selected' : ''; ?>>Hybrid</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small">Month</label>
                    <select name="month" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                        <option value="">All Months</option>
                        <?php for($m=1; $m<=12; $m++): $m_val = sprintf('%02d', $m); ?>
                            <option value="<?php echo $m_val; ?>" <?php echo $selected_month == $m_val ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small">Year</label>
                    <select name="year" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                        <option value="">All Years</option>
                        <?php for($y=date('Y'); $y>=2024; $y--): ?>
                            <option value="<?php echo $y; ?>" <?php echo $selected_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 shadow-sm">
                        <i class="fas fa-search me-2"></i>Search History
                    </button>
                    <button type="button" onclick="window.print()" class="btn btn-outline-dark shadow-sm">
                        <i class="fas fa-print"></i>
                    </button>
                </div>
            </form>
        </div>

        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-dark text-white">
                            <tr>
                                <th class="ps-4 py-3 border-0 small text-uppercase">Agent Name</th>
                                <th class="py-3 border-0 small text-uppercase">Period</th>
                                <th class="py-3 border-0 small text-uppercase">Fixed Pay</th>
                                <th class="py-3 border-0 small text-uppercase">Commission</th>
                                <th class="py-3 border-0 small text-uppercase">Total Amount</th>
                                <th class="py-3 border-0 small text-uppercase">Payment Date</th>
                                <th class="py-3 border-0 small text-uppercase text-center">Action</th>
                                <th class="pe-4 py-3 border-0 small text-uppercase text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($history_records)): ?>
                                <?php foreach ($history_records as $record): ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($record['username']); ?></div>
                                        <div class="small text-muted"><?php echo $record['employment_type']; ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo date('F', mktime(0, 0, 0, $record['month'], 1)) . ' ' . $record['year']; ?>
                                        </span>
                                    </td>
                                    <td>AED <?php echo number_format($record['fixed_amount'], 2); ?></td>
                                    <td>AED <?php echo number_format($record['commission_amount'], 2); ?></td>
                                    <td class="fw-bold text-primary">AED <?php echo number_format($record['amount'], 2); ?></td>
                                    <td><?php echo date('d M, Y', strtotime($record['payment_date'])); ?></td>
                                    <td class="text-center">
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this payment history record?');">
                                            <input type="hidden" name="payment_id" value="<?php echo (int) $record['id']; ?>">
                                            <button type="submit" name="delete_payment" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <span class="badge bg-success-subtle text-success border-success-subtle px-3 py-2 rounded-pill">
                                            <i class="fas fa-check-circle me-1"></i> Paid
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fas fa-history fa-3x mb-3 opacity-25"></i>
                                        <p>No payment history found.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($history_records)): ?>
                        <tfoot class="bg-light fw-bold border-top">
                            <tr>
                                <td colspan="2" class="ps-4 py-3 text-uppercase small text-muted">Total</td>
                                <td class="py-3">AED <?php echo number_format($hist_total_fixed, 2); ?></td>
                                <td class="py-3">AED <?php echo number_format($hist_total_comm, 2); ?></td>
                                <td class="py-3 text-primary">AED <?php echo number_format($hist_total_amount, 2); ?></td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../views/partials/footer.php'; ?>

<script>
$(document).ready(function() {
    // Custom Select2 initialization to make it very fast and "Active"
    $('.select2').each(function() {
        $(this).select2({
            width: '100%',
            placeholder: 'Search Agent...',
            allowClear: true,
            dropdownParent: $(this).parent()
        });
    });

    // Auto-open select2 on focus OR hover to make it "active" instantly
    $(document).on('focus', '.select2-container', function (e) {
        $(this).prev('select').select2('open');
    });

    // Ensure the search box is focused as soon as it opens
    $(document).on('select2:open', () => {
        document.querySelector('.select2-search__field').focus();
    });
});
</script>
