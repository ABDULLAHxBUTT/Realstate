<?php
require_once __DIR__ . '/includes/booking_accounting.php';
require '../config.php';

$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
if ($booking_id <= 0) {
    header('Location: booking.php');
    exit;
}

ensureBookingInstallmentsTable($pdo);

$success = isset($_GET['success']) ? 'Installment received and accounting updated successfully!' : '';
if (isset($_GET['deleted'])) {
    $success = 'Installment deleted and accounting reversed successfully!';
}
$error = '';

$booking = null;
if ($pdo !== null) {
    $stmt = $pdo->prepare("SELECT b.*, c.name AS customer_name, c.phone AS customer_phone,
        p.title AS property_name, pu.unit_number, pu.unit_type
        FROM bookings b
        LEFT JOIN customers c ON b.customer_id = c.id
        LEFT JOIN properties p ON b.property_id = p.id
        LEFT JOIN property_units pu ON b.flat_id = pu.id
        WHERE b.id = ? LIMIT 1");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();
}

if (!$booking) {
    header('Location: booking.php');
    exit;
}

$flat_desc = ($booking['property_name'] ?? 'Property') . ' - Flat ' . ($booking['unit_number'] ?? '');
$pdo_acc = getAccountingDB();

// Handle POST before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_installment'])) {
    $installment_id = intval($_POST['installment_id'] ?? 0);
    try {
        $pdo->beginTransaction();

        $inst_stmt = $pdo->prepare("SELECT * FROM booking_installments WHERE id = ? AND booking_id = ? LIMIT 1");
        $inst_stmt->execute([$installment_id, $booking_id]);
        $installment = $inst_stmt->fetch();

        if (!$installment) {
            throw new RuntimeException('Installment not found.');
        }

        if ($pdo_acc) {
            reverseInstallmentAccounting($pdo_acc, $installment, $booking['customer_name'], $flat_desc);
        }

        $del = $pdo->prepare("DELETE FROM booking_installments WHERE id = ? AND booking_id = ?");
        $del->execute([$installment_id, $booking_id]);

        $new_remaining = (float)$booking['remaining_balance'] + (float)$installment['amount'];
        $original_remaining = (float)$booking['total_selling_price'] - (float)$booking['down_payment_amount'];
        if ($new_remaining > $original_remaining) {
            $new_remaining = $original_remaining;
        }
        $upd = $pdo->prepare("UPDATE bookings SET remaining_balance = ?, status = 'Booked' WHERE id = ?");
        $upd->execute([$new_remaining, $booking_id]);

        renumberBookingInstallments($pdo, $booking_id);

        $pdo->commit();
        header('Location: receive_installment.php?booking_id=' . $booking_id . '&deleted=1');
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = friendlyDbError($e, 'delete', 'installment');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['receive_installment'])) {
    $amount = floatval($_POST['amount']);
    $payment_date = $_POST['payment_date'];
    $installment_month = $_POST['installment_month'] . '-01';
    $payment_account_id = intval($_POST['payment_account_id']);
    $installment_number = intval($_POST['installment_number']);

    if ($amount <= 0) {
        $error = 'Amount must be greater than zero.';
    } elseif ($amount > (float)$booking['remaining_balance'] + 0.01) {
        $error = 'Amount cannot exceed remaining balance (Rs ' . number_format($booking['remaining_balance'], 2) . ').';
    } elseif ($payment_account_id <= 0) {
        $error = 'Please select a payment account.';
    } elseif ($booking['status'] !== 'Booked') {
        $error = 'This booking is not active.';
    } else {
        try {
            $pdo->beginTransaction();

            $acc_name = '';
            if ($pdo_acc) {
                $pa = $pdo_acc->prepare("SELECT name FROM accounts_acc WHERE id = ? LIMIT 1");
                $pa->execute([$payment_account_id]);
                $acc_name = $pa->fetch()['name'] ?? '';
            }

            $ins = $pdo->prepare("INSERT INTO booking_installments (booking_id, installment_number, installment_month, amount, payment_date, payment_account_id, payment_account_name, accounting_tx_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $accounting_tx_id = 0;
            if ($pdo_acc) {
                $month_label = formatInstallmentMonthLabel($installment_month);
                $accounting_tx_id = syncInstallmentAccounting($pdo_acc, $booking['customer_name'], $flat_desc, $payment_date, $amount, $payment_account_id, $month_label);
            }
            $ins->execute([$booking_id, $installment_number, $installment_month, $amount, $payment_date, $payment_account_id, $acc_name, $accounting_tx_id ?: null]);

            $new_remaining = max(0, (float)$booking['remaining_balance'] - $amount);
            $new_status = $new_remaining <= 0.009 ? 'Completed' : 'Booked';
            $upd = $pdo->prepare("UPDATE bookings SET remaining_balance = ?, status = ? WHERE id = ?");
            $upd->execute([$new_remaining, $new_status, $booking_id]);

            $pdo->commit();
            header('Location: receive_installment.php?booking_id=' . $booking_id . '&success=1');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = friendlyDbError($e, 'delete', 'installment');
        }
    }
}

$page_heading = 'Receive Installment';
include '../views/partials/header.php';

$paid_stmt = $pdo->prepare("SELECT COUNT(*) FROM booking_installments WHERE booking_id = ?");
$paid_stmt->execute([$booking_id]);
$paid_count = (int)$paid_stmt->fetchColumn();

$next_number = $paid_count + 1;
$next_month = computeNextInstallmentMonth($booking['booking_date'], $paid_count);
$suggested_amount = min((float)$booking['remaining_balance'], (float)$booking['monthly_installment']);
if ($suggested_amount < 0) {
    $suggested_amount = 0;
}

$customer_account = $pdo_acc ? getCustomerAccountingAccount($pdo_acc, $booking['customer_name']) : null;
$cash_bank_accounts = $pdo_acc ? getCashBankAccounts($pdo_acc) : [];

$history = [];
if ($pdo !== null) {
    $h = $pdo->prepare("SELECT * FROM booking_installments WHERE booking_id = ? ORDER BY installment_number ASC");
    $h->execute([$booking_id]);
    $history = $h->fetchAll();

    $stmt = $pdo->prepare("SELECT b.*, c.name AS customer_name, c.phone AS customer_phone,
        p.title AS property_name, pu.unit_number, pu.unit_type
        FROM bookings b
        LEFT JOIN customers c ON b.customer_id = c.id
        LEFT JOIN properties p ON b.property_id = p.id
        LEFT JOIN property_units pu ON b.flat_id = pu.id
        WHERE b.id = ? LIMIT 1");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();

    $paid_stmt->execute([$booking_id]);
    $paid_count = (int)$paid_stmt->fetchColumn();
    $next_number = $paid_count + 1;
    $next_month = computeNextInstallmentMonth($booking['booking_date'], $paid_count);
    $suggested_amount = min((float)$booking['remaining_balance'], (float)$booking['monthly_installment']);

    if ($pdo_acc && $booking) {
        $customer_account = getCustomerAccountingAccount($pdo_acc, $booking['customer_name']);
    }
}
?>

<div class="container-fluid px-4 pt-4">
    <div class="mb-3">
        <a href="booking.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Bookings
        </a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase small fw-bold mb-3">Customer Account</h6>
                    <p class="mb-1 fw-bold fs-5"><?php echo htmlspecialchars($booking['customer_name']); ?></p>
                    <?php if ($customer_account): ?>
                        <p class="mb-1 text-muted small">A/C: <?php echo htmlspecialchars($customer_account['code'] . ' - ' . $customer_account['name']); ?></p>
                        <p class="mb-0"><span class="badge bg-primary">Receivable (from accounting)</span></p>
                    <?php else: ?>
                        <p class="mb-0 text-warning small">No accounting account linked yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase small fw-bold mb-3">Booking Details</h6>
                    <p class="mb-1"><strong><?php echo htmlspecialchars($booking['property_name']); ?></strong></p>
                    <p class="mb-1">Flat: <?php echo htmlspecialchars($booking['unit_number'] . ' (' . ($booking['unit_type'] ?? '') . ')'); ?></p>
                    <p class="mb-0 small text-muted">Booked: <?php echo date('d M Y', strtotime($booking['booking_date'])); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 bg-light">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase small fw-bold mb-3">Balance Summary</h6>
                    <p class="mb-1">Monthly Installment: <strong class="text-primary">Rs <?php echo number_format($booking['monthly_installment'], 2); ?></strong></p>
                    <p class="mb-1">Paid Installments: <strong><?php echo $paid_count; ?> / <?php echo (int)$booking['duration_months']; ?></strong></p>
                    <p class="mb-0 fs-5 fw-bold text-danger">Remaining: Rs <?php echo number_format($booking['remaining_balance'], 2); ?></p>
                </div>
            </div>
        </div>
    </div>

    <?php if ((float)$booking['remaining_balance'] > 0 && $booking['status'] === 'Booked'): ?>
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold"><i class="fas fa-money-bill-wave me-2 text-success"></i>Receive Installment</h5>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="installment_number" value="<?php echo $next_number; ?>">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Installment #</label>
                        <input type="text" class="form-control" value="<?php echo $next_number; ?>" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">For Month *</label>
                        <input type="month" name="installment_month" class="form-control" value="<?php echo date('Y-m', strtotime($next_month)); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Payment Date *</label>
                        <input type="date" name="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Amount (Rs) *</label>
                        <input type="number" name="amount" class="form-control" step="0.01" value="<?php echo number_format($suggested_amount, 2, '.', ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Receive In Account *</label>
                        <select name="payment_account_id" class="form-select" required>
                            <option value="">Select Cash / Bank Account</option>
                            <?php foreach ($cash_bank_accounts as $acc): ?>
                                <option value="<?php echo (int)$acc['id']; ?>">
                                    <?php echo htmlspecialchars($acc['code'] . ' - ' . $acc['name'] . ($acc['displaySubcategory'] ? ' (' . $acc['displaySubcategory'] . ')' : '')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <button type="submit" name="receive_installment" class="btn btn-success btn-lg">
                            <i class="fas fa-check me-2"></i>Receive Installment
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <?php elseif ($booking['status'] === 'Completed'): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>All installments have been paid. Booking completed.</div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold"><i class="fas fa-history me-2 text-primary"></i>Installment Payment History</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">#</th>
                        <th>For Month</th>
                        <th>Payment Date</th>
                        <th>Amount</th>
                        <th>Received In</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($history) > 0): ?>
                        <?php foreach ($history as $row): ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?php echo (int)$row['installment_number']; ?></td>
                                <td><?php echo formatInstallmentMonthLabel($row['installment_month']); ?></td>
                                <td><?php echo date('d M Y', strtotime($row['payment_date'])); ?></td>
                                <td class="fw-bold text-success">Rs <?php echo number_format($row['amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($row['payment_account_name'] ?? '—'); ?></td>
                                <td class="text-end pe-4">
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this installment? Accounting entry will be reversed and remaining balance restored.');">
                                        <input type="hidden" name="installment_id" value="<?php echo (int)$row['id']; ?>">
                                        <button type="submit" name="delete_installment" class="btn btn-sm btn-outline-danger" title="Delete & reverse">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No installments received yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../views/partials/footer.php'; ?>
