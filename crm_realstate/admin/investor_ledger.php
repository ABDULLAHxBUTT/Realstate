<?php
// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

$page_heading = 'Investor Ledger';
include '../views/partials/header.php';

// Function to get accounting database connection
function getAccountingDB() {
    global $host, $db_name, $username, $password;
    try {
        $pdo_acc = new PDO(
            "mysql:host=$host;dbname=$db_name;charset=utf8mb4",
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        return $pdo_acc;
    } catch (PDOException $e) {
        return null;
    }
}

// Get investor ID from URL
$investor_id = isset($_GET['investor_id']) ? intval($_GET['investor_id']) : 0;

if ($investor_id === 0) {
    header('Location: investors.php');
    exit;
}

// Fetch investor details
$investor = null;
if ($pdo !== null) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM investors WHERE id = ? LIMIT 1");
        $stmt->execute([$investor_id]);
        $investor = $stmt->fetch();
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}

if (!$investor) {
    header('Location: investors.php');
    exit;
}

// Fetch investor's accounting account info
$investor_account = null;
$pdo_acc = getAccountingDB();
if ($pdo_acc !== null) {
    try {
        $stmt_acc = $pdo_acc->query("SELECT id, name, code, type, balance FROM accounts_acc ORDER BY code");
        $all_accs = $stmt_acc->fetchAll();
        foreach ($all_accs as $acc) {
            if (($acc['name'] ?? '') === $investor['name'] && strtolower($acc['type'] ?? '') === 'liability') {
                $investor_account = $acc;
                break;
            }
        }
    } catch (PDOException $e) {}
}

// Fetch all transactions for this investor
$final_ledger = [];
$investor_acc_id = $investor_account['id'] ?? null;

if ($pdo_acc !== null && $investor_acc_id !== null) {
    try {
        $trans_stmt = $pdo_acc->prepare("SELECT * FROM transactions_acc WHERE debitAccountId = ? OR creditAccountId = ? ORDER BY date ASC, id ASC");
        $trans_stmt->execute([$investor_acc_id, $investor_acc_id]);
        $all_trans = $trans_stmt->fetchAll();
        
        foreach ($all_trans as $trans) {
            $debit_acc_name = '';
            $credit_acc_name = '';
            
            // Find account names
            foreach ($all_accs as $acc) {
                if ($acc['id'] == $trans['debitAccountId']) {
                    $debit_acc_name = $acc['name'];
                }
                if ($acc['id'] == $trans['creditAccountId']) {
                    $credit_acc_name = $acc['name'];
                }
            }
            
            $is_debit = ($trans['debitAccountId'] == $investor_acc_id);
            $is_credit = ($trans['creditAccountId'] == $investor_acc_id);
            
            $final_ledger[] = [
                'date' => $trans['date'],
                'type' => $is_debit ? 'Payment' : 'Investment',
                'desc' => $trans['description'] ?? 'Transaction',
                'other_acc' => $is_debit ? $debit_acc_name : $credit_acc_name,
                'debit' => $is_debit ? floatval($trans['amount']) : 0,
                'credit' => $is_credit ? floatval($trans['amount']) : 0,
                'balance' => 0,
                'time' => strtotime($trans['date'])
            ];
        }
    } catch (PDOException $e) {}
}

// Calculate running balance
$run_balance = floatval($investor_account['balance'] ?? 0);
for ($i = count($final_ledger) - 1; $i >= 0; $i--) {
    $final_ledger[$i]['balance'] = $run_balance;
    $run_balance -= $final_ledger[$i]['debit'];
    $run_balance += $final_ledger[$i]['credit'];
}

// Reverse to show in chronological order (oldest first)
$final_ledger = array_reverse($final_ledger);

// Calculate totals
$tot_debit = 0;
$tot_credit = 0;
foreach ($final_ledger as $entry) {
    $tot_debit += $entry['debit'];
    $tot_credit += $entry['credit'];
}
?>

<style>
    .investor-card { border-radius: 15px; transition: all 0.3s ease; border: none; color: white; }
    .quick-stats-card {
        border-radius: 20px;
        border: none;
        overflow: hidden;
        position: relative;
        transition: transform 0.3s;
    }
    .quick-stats-card:hover { transform: translateY(-3px); }
    .card-investor { background: linear-gradient(45deg, #1cc88a 0%, #0f6848 100%); }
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
        <a href="investors.php" class="btn btn-outline-dark">
            <i class="fas fa-arrow-left me-2"></i>Back to Investors
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-3">
            <div class="card investor-card card-investor quick-stats-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stats-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;"><i class="fas fa-hand-holding-usd"></i></div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.7rem;"><?php echo htmlspecialchars(substr($investor['name'], 0, 8)); ?><?php echo strlen($investor['name']) > 8 ? '...' : ''; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Investor</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card card-debits quick-stats-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stats-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;"><i class="fas fa-arrow-down"></i></div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.9rem;">Rs <?php echo number_format($tot_debit, 0); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Total Payments</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card card-credits quick-stats-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stats-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;"><i class="fas fa-arrow-up"></i></div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.9rem;">Rs <?php echo number_format($tot_credit, 0); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Total Investments</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card card-balance quick-stats-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stats-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;"><i class="fas fa-wallet"></i></div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.9rem;">Rs <?php echo number_format(floatval($investor_account['balance'] ?? 0), 0); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Remaining Balance</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="table-container mb-4">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold"><i class="fas fa-book me-2 text-primary"></i>Investor Ledger (<?php echo count($final_ledger); ?> entries)</h5>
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
                        <th class="text-end">Debit (Payment)</th>
                        <th class="text-end">Credit (Investment)</th>
                        <th class="text-end pe-4">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($final_ledger) > 0): ?>
                        <?php foreach ($final_ledger as $idx => $entry): ?>
                            <tr style="border: 3px solid <?php echo $entry['type'] === 'Investment' ? '#1cc88a' : '#e74a3b'; ?>;">
                                <td class="ps-4 fw-bold text-<?php echo $entry['type'] === 'Investment' ? 'success' : 'danger'; ?>">[<?php echo $idx + 1; ?>]</td>
                                <td><?php echo $entry['date']; ?></td>
                                <td>
                                    <span class="badge <?php echo $entry['type'] === 'Investment' ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo $entry['type']; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($entry['desc']); ?></td>
                                <td><?php echo htmlspecialchars($entry['other_acc'] ?: 'N/A'); ?></td>
                                <td class="text-end debit-text"><?php echo $entry['debit'] > 0 ? 'Rs ' . number_format($entry['debit'], 2) : '-'; ?></td>
                                <td class="text-end credit-text"><?php echo $entry['credit'] > 0 ? 'Rs ' . number_format($entry['credit'], 2) : '-'; ?></td>
                                <td class="text-end pe-4 <?php echo $entry['balance'] < 0 ? 'balance-negative' : 'balance-positive'; ?>">
                                    Rs <?php echo number_format($entry['balance'], 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-info">
                            <td class="ps-4 fw-bold text-uppercase" colspan="5"><i class="fas fa-calculator me-2"></i>Totals</td>
                            <td class="text-end fw-bold debit-text">Rs <?php echo number_format($tot_debit, 2); ?></td>
                            <td class="text-end fw-bold credit-text">Rs <?php echo number_format($tot_credit, 2); ?></td>
                            <td class="text-end pe-4 fw-bold <?php echo floatval($investor_account['balance'] ?? 0) < 0 ? 'balance-negative' : 'balance-positive'; ?>">
                                Rs <?php echo number_format(floatval($investor_account['balance'] ?? 0), 2); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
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
