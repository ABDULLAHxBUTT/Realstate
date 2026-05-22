<?php
$page_heading = 'Investor Dashboard';
include '../views/partials/header.php';

require_once __DIR__ . '/../includes/investor_helpers.php';

$investor_id = getInvestorIdFromSession();
$investor_name = $_SESSION['admin_username'] ?? 'Investor';

$properties = [];
$property_ids = [];
$total_expenses = 0;
$total_bookings = 0;
$total_investment = 0;
$total_booking_value = 0;

if ($pdo !== null && $investor_id > 0) {
    try {
        $properties = getInvestorProperties($pdo, $investor_id);
        $property_ids = getInvestorPropertyIds($pdo, $investor_id);

        foreach ($properties as $p) {
            $total_investment += (float)$p['investment_amount'];
        }

        if (!empty($property_ids)) {
            list($ph, $params) = buildPropertyIdPlaceholders($property_ids);

            $exp_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE property_id IN ($ph)");
            $exp_stmt->execute($params);
            $total_expenses = (float)$exp_stmt->fetchColumn();

            $book_stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE property_id IN ($ph) AND status != 'Cancelled'");
            $book_stmt->execute($params);
            $total_bookings = (int)$book_stmt->fetchColumn();

            $val_stmt = $pdo->prepare("SELECT COALESCE(SUM(total_selling_price), 0) FROM bookings WHERE property_id IN ($ph) AND status != 'Cancelled'");
            $val_stmt->execute($params);
            $total_booking_value = (float)$val_stmt->fetchColumn();
        }
    } catch (PDOException $e) {
    }
}
?>

<style>
    .stat-card {
        border-radius: 16px;
        border: none;
        color: #fff;
        transition: transform 0.2s;
    }
    .stat-card:hover { transform: translateY(-3px); }
    .bg-invest-1 { background: linear-gradient(135deg, #1cc88a, #13855c); }
    .bg-invest-2 { background: linear-gradient(135deg, #4e73df, #224abe); }
    .bg-invest-3 { background: linear-gradient(135deg, #f6c23e, #dda20a); color: #333 !important; }
    .bg-invest-4 { background: linear-gradient(135deg, #e74a3b, #be2617); }
</style>

<div class="container-fluid px-4 pt-4">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Welcome, <?php echo htmlspecialchars($investor_name); ?></h4>
        <p class="text-muted mb-0">Your investment overview — expenses and bookings for your properties only.</p>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="card stat-card bg-invest-1 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-uppercase fw-bold opacity-75">My Properties</div>
                    <h2 class="fw-bold mb-0"><?php echo count($properties); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card stat-card bg-invest-2 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-uppercase fw-bold opacity-75">Total Investment</div>
                    <h2 class="fw-bold mb-0">Rs <?php echo number_format($total_investment, 0); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card stat-card bg-invest-3 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-uppercase fw-bold opacity-75">Total Expenses</div>
                    <h2 class="fw-bold mb-0">Rs <?php echo number_format($total_expenses, 0); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card stat-card bg-invest-4 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-uppercase fw-bold opacity-75">Active Bookings</div>
                    <h2 class="fw-bold mb-0"><?php echo $total_bookings; ?></h2>
                    <small class="opacity-75">Rs <?php echo number_format($total_booking_value, 0); ?> value</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold"><i class="fas fa-building me-2 text-primary"></i>My Properties</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Property</th>
                        <th>Location</th>
                        <th class="text-end pe-4">Investment Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($properties) > 0): ?>
                        <?php foreach ($properties as $p): ?>
                            <tr>
                                <td class="ps-4 fw-semibold"><?php echo htmlspecialchars($p['title']); ?></td>
                                <td><?php echo htmlspecialchars($p['location'] ?: 'N/A'); ?></td>
                                <td class="text-end pe-4 fw-bold text-success">Rs <?php echo number_format($p['investment_amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center py-5 text-muted">
                                No properties assigned yet. Contact admin.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../views/partials/footer.php'; ?>
