<?php
// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

$page_heading = 'Property Ledger';
include '../views/partials/header.php';

$property_id = isset($_GET['property_id']) ? intval($_GET['property_id']) : 0;
if ($property_id === 0) {
    header('Location: properties.php');
    exit;
}

$property = null;
if ($pdo !== null) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ? LIMIT 1");
        $stmt->execute([$property_id]);
        $property = $stmt->fetch();
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}

if (!$property) {
    header('Location: properties.php');
    exit;
}

$final_ledger = [];

// Add Flats
if ($pdo !== null) {
    $flat_q = $pdo->prepare("SELECT * FROM property_units WHERE property_id = ? ORDER BY id ASC");
    $flat_q->execute([$property_id]);
    $all_flats = $flat_q->fetchAll();
    foreach ($all_flats as $single_flat) {
        $final_ledger[] = [
            'date' => date('Y-m-d', strtotime($single_flat['created_at'])),
            'type' => 'Flat Added',
            'desc' => "Flat " . $single_flat['unit_number'] . " (" . $single_flat['unit_type'] . ")",
            'debit' => 0,
            'credit' => 0,
            'balance' => 0,
            'time' => strtotime($single_flat['created_at'])
        ];
    }
}

// Add Expenses
if ($pdo !== null) {
    $exp_q = $pdo->prepare("SELECT * FROM expenses WHERE property_id = ? ORDER BY id ASC");
    $exp_q->execute([$property_id]);
    $all_expenses = $exp_q->fetchAll();
    foreach ($all_expenses as $single_exp) {
        $final_ledger[] = [
            'date' => date('Y-m-d', strtotime($single_exp['created_at'])),
            'type' => 'Expense',
            'desc' => $single_exp['description'] ?? 'Expense',
            'debit' => floatval($single_exp['amount'] ?? 0),
            'credit' => 0,
            'balance' => 0,
            'time' => strtotime($single_exp['created_at'])
        ];
    }
}

// Sort final ledger
usort($final_ledger, function($a, $b) {
    return $a['time'] - $b['time'];
});

// Calculate running balance
$run_balance = 0;
for ($i = 0; $i < count($final_ledger); $i++) {
    $run_balance -= $final_ledger[$i]['debit'];
    $run_balance += $final_ledger[$i]['credit'];
    $final_ledger[$i]['balance'] = $run_balance;
}

$tot_debit = 0;
$tot_credit = 0;
foreach ($final_ledger as $entry) {
    $tot_debit += $entry['debit'];
    $tot_credit += $entry['credit'];
}
?>

<style>
    .quick-stats-card {
        border-radius: 20px;
        border: none;
        overflow: hidden;
        position: relative;
        transition: transform 0.3s;
    }
    .quick-stats-card:hover { transform: translateY(-3px); }
    .quick-stats-card::after {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100px;
        height: 100%;
        background: linear-gradient(90deg, transparent 0%, rgba(255,255,255,0.1) 100%);
    }
    .stat-icon {
        width: 55px;
        height: 55px;
        background: rgba(255,255,255,0.2);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        color: white;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }
    .table-container { background: #fff; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
    .custom-table thead th { background-color: #f8f9fa; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; font-weight: 700; color: #6c757d; border-bottom: 2px solid #edf2f7; padding: 1.25rem 1rem; }
    .custom-table tbody td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid #edf2f7; }
    .debit-text { color: #e74a3b; font-weight: 600; }
    .credit-text { color: #1cc88a; font-weight: 600; }
    .balance-negative { color: #e74a3b; font-weight: 700; }
    .balance-positive { color: #1cc88a; font-weight: 700; }
</style>

<div class="container-fluid px-4 pt-4">
    <div class="mb-4">
        <a href="properties.php" class="btn btn-outline-dark">
            <i class="fas fa-arrow-left me-2"></i>Back to Properties
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #a855f7 0%, #7c3aed 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;"><i class="fas fa-building"></i></div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.7rem;"><?php echo htmlspecialchars(substr($property['title'], 0, 8)); ?><?php echo strlen($property['title']) > 8 ? '...' : ''; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Property</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;"><i class="fas fa-arrow-down"></i></div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.9rem;">Rs <?php echo number_format($tot_debit, 0); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Total Debits</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #10b981 0%, #34d399 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;"><i class="fas fa-arrow-up"></i></div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.9rem;">Rs <?php echo number_format($tot_credit, 0); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Total Credits</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;"><i class="fas fa-wallet"></i></div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.9rem;">Rs <?php echo number_format($run_balance, 0); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Net Balance</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="table-container mb-4">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold"><i class="fas fa-book me-2 text-primary"></i>Property Ledger (<?php echo count($final_ledger); ?> entries)</h5>
        </div>
        <div class="table-responsive">
            <table class="table custom-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">#</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end">Credit</th>
                        <th class="text-end pe-4">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($final_ledger) > 0): ?>
                        <?php foreach ($final_ledger as $idx => $entry): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-<?php echo $entry['type'] === 'Expense' ? 'danger' : 'primary'; ?>">[<?php echo $idx + 1; ?>]</td>
                                <td><?php echo $entry['date']; ?></td>
                                <td>
                                    <span class="badge <?php echo $entry['type'] === 'Expense' ? 'bg-danger' : 'bg-primary'; ?>">
                                        <?php echo $entry['type']; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($entry['desc']); ?></td>
                                <td class="text-end debit-text"><?php echo $entry['debit'] > 0 ? 'Rs ' . number_format($entry['debit'], 2) : '-'; ?></td>
                                <td class="text-end credit-text"><?php echo $entry['credit'] > 0 ? 'Rs ' . number_format($entry['credit'], 2) : '-'; ?></td>
                                <td class="text-end pe-4 <?php echo $entry['balance'] < 0 ? 'balance-negative' : 'balance-positive'; ?>">
                                    Rs <?php echo number_format($entry['balance'], 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-info">
                            <td class="ps-4 fw-bold text-uppercase" colspan="4"><i class="fas fa-calculator me-2"></i>Totals</td>
                            <td class="text-end fw-bold debit-text">Rs <?php echo number_format($tot_debit, 2); ?></td>
                            <td class="text-end fw-bold credit-text">Rs <?php echo number_format($tot_credit, 2); ?></td>
                            <td class="text-end pe-4 fw-bold <?php echo $run_balance < 0 ? 'balance-negative' : 'balance-positive'; ?>">
                                Rs <?php echo number_format($run_balance, 2); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="py-4">
                                    <i class="fas fa-book fa-3x text-light mb-3"></i>
                                    <p class="text-muted h6">No ledger entries yet.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../views/partials/footer.php'; ?>
