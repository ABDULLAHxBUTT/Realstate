<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/booking_accounting.php';

$customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
if ($customer_id <= 0) {
    header('Location: customers.php');
    exit;
}

$customer = null;
if ($pdo !== null) {
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ? LIMIT 1');
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch();
}
if (!$customer) {
    header('Location: customers.php');
    exit;
}

$pdo_acc = getAccountingDB();
$customer_account = null;
$customer_acc_id = null;
$remaining_balance = 0.0;
$final_ledger = [];
$all_accs = [];

if ($pdo_acc !== null) {
    $customer_acc_id = findCustomerAccountId($pdo_acc, $customer['name']);
    if ($customer_acc_id) {
        $customer_account = getCustomerAccountingAccount($pdo_acc, $customer['name']);
        $remaining_balance = getCustomerReceivableBalance($pdo_acc, $customer_acc_id);

        $stmt_acc = $pdo_acc->query('SELECT id, name, code, type, displaySubcategory FROM accounts_acc ORDER BY code');
        $all_accs = $stmt_acc->fetchAll();

        $trans_stmt = $pdo_acc->prepare('SELECT * FROM transactions_acc WHERE debitAccountId = ? OR creditAccountId = ? ORDER BY date ASC, id ASC');
        $trans_stmt->execute([$customer_acc_id, $customer_acc_id]);
        $all_trans = $trans_stmt->fetchAll();

        foreach ($all_trans as $trans) {
            $debit_acc_name = '';
            $credit_acc_name = '';
            foreach ($all_accs as $acc) {
                if ((int)$acc['id'] === (int)$trans['debitAccountId']) {
                    $debit_acc_name = $acc['name'];
                }
                if ((int)$acc['id'] === (int)$trans['creditAccountId']) {
                    $credit_acc_name = $acc['name'];
                }
            }

            $is_debit = ((int)$trans['debitAccountId'] === (int)$customer_acc_id);
            $is_credit = ((int)$trans['creditAccountId'] === (int)$customer_acc_id);

            $final_ledger[] = [
                'date' => $trans['date'],
                'type' => $is_debit ? 'Booking' : 'Payment Received',
                'desc' => $trans['description'] ?? 'Transaction',
                'other_acc' => $is_debit ? $credit_acc_name : $debit_acc_name,
                'debit' => $is_debit ? (float)$trans['amount'] : 0,
                'credit' => $is_credit ? (float)$trans['amount'] : 0,
                'balance' => 0,
                'time' => strtotime($trans['date']),
            ];
        }
    }
}

$run_balance = 0.0;
for ($i = 0; $i < count($final_ledger); $i++) {
    $run_balance += $final_ledger[$i]['debit'];
    $run_balance -= $final_ledger[$i]['credit'];
    $final_ledger[$i]['balance'] = $run_balance;
}

$tot_debit = 0;
$tot_credit = 0;
foreach ($final_ledger as $entry) {
    $tot_debit += $entry['debit'];
    $tot_credit += $entry['credit'];
}

$page_heading = 'Customer Ledger';
include '../views/partials/header.php';
?>

<style>
    .customer-card { border-radius: 15px; transition: all 0.3s ease; border: none; color: white; }
    .quick-stats-card {
        border-radius: 20px;
        border: none;
        overflow: hidden;
        position: relative;
        transition: transform 0.3s;
    }
    .quick-stats-card:hover { transform: translateY(-3px); }
    .card-customer { background: linear-gradient(45deg, #4e73df 0%, #224abe 100%); }
    .card-debits { background: linear-gradient(45deg, #e74a3b 0%, #c23a2c 100%); }
    .card-credits { background: linear-gradient(45deg, #1cc88a 0%, #13855c 100%); }
    .card-balance { background: linear-gradient(45deg, #4e73df 0%, #224abe 100%); }
    .table-container { background: #fff; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
    .custom-table thead th { background-color: #f8f9fa; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; font-weight: 700; color: #6c757d; border-bottom: 2px solid #edf2f7; padding: 1.25rem 1rem; }
    .custom-table tbody td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid #edf2f7; }
    .debit-text { color: #e74a3b; font-weight: 600; }
    .credit-text { color: #1cc88a; font-weight: 600; }
    .balance-negative { color: #e74a3b; font-weight: 700; }
    .balance-positive { color: #1cc88a; font-weight: 700; }
    .stats-icon {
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
</style>

<div class="container-fluid px-4 pt-4">
    <div class="mb-4">
        <a href="customers.php" class="btn btn-outline-dark">
            <i class="fas fa-arrow-left me-2"></i>Back to Customers
        </a>
    </div>

    <?php if (!$customer_acc_id): ?>
        <div class="alert alert-warning rounded-3">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Customer ka accounting account nahi mila. Nayi booking ya customer dubara save karein.
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-3">
            <div class="card customer-card card-customer quick-stats-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stats-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;"><i class="fas fa-user"></i></div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.7rem;"><?php echo htmlspecialchars(substr($customer['name'], 0, 8)); ?><?php echo strlen($customer['name']) > 8 ? '...' : ''; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Customer</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card card-debits quick-stats-card shadow-sm h-100 text-white" style="background: linear-gradient(45deg, #e74a3b 0%, #c23a2c 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stats-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;"><i class="fas fa-file-contract"></i></div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.9rem;">Rs <?php echo number_format($tot_debit, 0); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Total Bookings</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card card-credits quick-stats-card shadow-sm h-100 text-white" style="background: linear-gradient(45deg, #1cc88a 0%, #13855c 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stats-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;"><i class="fas fa-hand-holding-usd"></i></div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.9rem;">Rs <?php echo number_format($tot_credit, 0); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Total Received</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card card-balance quick-stats-card shadow-sm h-100 text-white" style="background: linear-gradient(45deg, #4e73df 0%, #224abe 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stats-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;"><i class="fas fa-wallet"></i></div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.9rem;">Rs <?php echo number_format($remaining_balance, 0); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Remaining Balance</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="table-container mb-4">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold"><i class="fas fa-book me-2 text-primary"></i>Customer Ledger (<?php echo count($final_ledger); ?> entries)</h5>
        </div>
        <div class="table-responsive">
            <table class="table custom-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">#</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>With / To</th>
                        <th class="text-end">Debit (Booking)</th>
                        <th class="text-end">Credit (Received)</th>
                        <th class="text-end pe-4">Balance Due</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($final_ledger) > 0): ?>
                        <?php foreach ($final_ledger as $idx => $entry): ?>
                            <tr style="border-left: 4px solid <?php echo $entry['type'] === 'Booking' ? '#e74a3b' : '#1cc88a'; ?>;">
                                <td class="ps-4 fw-bold"><?php echo $idx + 1; ?></td>
                                <td><?php echo htmlspecialchars($entry['date']); ?></td>
                                <td>
                                    <span class="badge <?php echo $entry['type'] === 'Booking' ? 'bg-danger' : 'bg-success'; ?>">
                                        <?php echo htmlspecialchars($entry['type']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($entry['desc']); ?></td>
                                <td><?php echo htmlspecialchars($entry['other_acc'] ?: 'N/A'); ?></td>
                                <td class="text-end debit-text"><?php echo $entry['debit'] > 0 ? 'Rs ' . number_format($entry['debit'], 2) : '-'; ?></td>
                                <td class="text-end credit-text"><?php echo $entry['credit'] > 0 ? 'Rs ' . number_format($entry['credit'], 2) : '-'; ?></td>
                                <td class="text-end pe-4 <?php echo $entry['balance'] > 0 ? 'balance-negative' : 'balance-positive'; ?>">
                                    Rs <?php echo number_format($entry['balance'], 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-info">
                            <td class="ps-4 fw-bold text-uppercase" colspan="5"><i class="fas fa-calculator me-2"></i>Totals</td>
                            <td class="text-end fw-bold debit-text">Rs <?php echo number_format($tot_debit, 2); ?></td>
                            <td class="text-end fw-bold credit-text">Rs <?php echo number_format($tot_credit, 2); ?></td>
                            <td class="text-end pe-4 fw-bold <?php echo $remaining_balance > 0 ? 'balance-negative' : 'balance-positive'; ?>">
                                Rs <?php echo number_format($remaining_balance, 2); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="py-4">
                                    <i class="fas fa-book fa-3x text-light mb-3"></i>
                                    <p class="text-muted h6">No ledger entries yet. Booking ya installment add karein.</p>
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
