<?php
require_once __DIR__ . '/includes/booking_accounting.php';
require '../config.php';

if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_flats' && isset($_GET['property_id'])) {
    header('Content-Type: application/json');
    $property_id = intval($_GET['property_id']);
    if ($pdo !== null) {
        try {
            $stmt = $pdo->prepare("SELECT id, unit_number, unit_type, min_price, max_price FROM property_units WHERE property_id = ? AND status = 'Available' ORDER BY unit_number");
            $stmt->execute([$property_id]);
            echo json_encode($stmt->fetchAll());
        } catch (PDOException $e) {
            echo json_encode([]);
        }
    } else {
        echo json_encode([]);
    }
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_flat_price' && isset($_GET['flat_id'])) {
    header('Content-Type: application/json');
    $flat_id = intval($_GET['flat_id']);
    if ($pdo !== null) {
        try {
            $stmt = $pdo->prepare("SELECT min_price, max_price FROM property_units WHERE id = ? LIMIT 1");
            $stmt->execute([$flat_id]);
            $flat = $stmt->fetch();
            echo json_encode($flat ?: ['min_price' => null, 'max_price' => null]);
        } catch (PDOException $e) {
            echo json_encode(['min_price' => null, 'max_price' => null]);
        }
    } else {
        echo json_encode(['min_price' => null, 'max_price' => null]);
    }
    exit;
}

$success = '';
$error = '';

ensureBookingInstallmentsTable($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_booking'])) {
    $customer_id = intval($_POST['customer_id']);
    $property_id = intval($_POST['property_id']);
    $flat_id = intval($_POST['flat_id']);
    $total_price = floatval($_POST['total_selling_price']);
    $down_percent_raw = $_POST['down_payment_percent'] ?? '';
    $down_percent = ($down_percent_raw === 'custom')
        ? floatval($_POST['custom_down_percent'] ?? 0)
        : floatval($down_percent_raw);
    $duration = intval($_POST['duration_months'] ?? 0);
    $booking_date = $_POST['booking_date'];
    $payment_account_id = intval($_POST['payment_account_id'] ?? 0);

    $down_amount = $total_price * ($down_percent / 100);
    $remaining = $total_price - $down_amount;
    $monthly = $duration > 0 ? $remaining / $duration : 0;

    // Determine if it's a full payment
    $is_full_payment = $down_percent == 100;

    if ($pdo !== null) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO bookings (customer_id, property_id, flat_id, total_selling_price, down_payment_percent, down_payment_amount, remaining_balance, duration_months, monthly_installment, booking_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$customer_id, $property_id, $flat_id, $total_price, $down_percent, $down_amount, $remaining, $duration, $monthly, $booking_date]);
            $booking_id = $pdo->lastInsertId();

            // Update flat status: Sold if full payment, otherwise Reserved
            $flat_status = $is_full_payment ? 'Sold' : 'Reserved';
            $update_flat = $pdo->prepare("UPDATE property_units SET status = ? WHERE id = ?");
            $update_flat->execute([$flat_status, $flat_id]);

            $cust_stmt = $pdo->prepare("SELECT name FROM customers WHERE id = ? LIMIT 1");
            $cust_stmt->execute([$customer_id]);
            $customer_name = $cust_stmt->fetch()['name'] ?? '';

            $flat_stmt = $pdo->prepare("SELECT p.title as property_name, pu.unit_number FROM property_units pu LEFT JOIN properties p ON pu.property_id = p.id WHERE pu.id = ? LIMIT 1");
            $flat_stmt->execute([$flat_id]);
            $flat_data = $flat_stmt->fetch();
            $flat_desc = ($flat_data['property_name'] ?? 'Property') . ' - Flat ' . ($flat_data['unit_number'] ?? '');

            $pdo_acc = getAccountingDB();
            if ($pdo_acc !== null) {
                $payment_account_name = 'Cash';
                if ($payment_account_id > 0) {
                    $pa = $pdo_acc->prepare("SELECT name FROM accounts_acc WHERE id = ? LIMIT 1");
                    $pa->execute([$payment_account_id]);
                    $prow = $pa->fetch();
                    if ($prow) {
                        $payment_account_name = $prow['name'];
                    }
                }
                syncBookingAccounting($pdo_acc, $customer_name, $flat_desc, $booking_date, $total_price, $down_amount, $payment_account_name);
            }

            $pdo->commit();
            header('Location: booking.php?success=1');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Error: ' . $e->getMessage();
        }
    } else {
        $error = 'Database connection not available!';
    }
}

$page_heading = 'New Booking';
include '../views/partials/header.php';

$customers = [];
$properties = [];
$cash_bank_accounts = [];

if ($pdo !== null) {
    try {
        $customers = $pdo->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();
        $properties = $pdo->query("SELECT id, title FROM properties ORDER BY title")->fetchAll();
    } catch (PDOException $e) {
        $error = 'Error fetching data: ' . $e->getMessage();
    }
}

$pdo_acc = getAccountingDB();
if ($pdo_acc !== null) {
    $cash_bank_accounts = getCashBankAccounts($pdo_acc);
}
if (empty($cash_bank_accounts)) {
    $cash_bank_accounts = [
        ['id' => 0, 'name' => 'Cash', 'code' => ''],
        ['id' => 0, 'name' => 'Bank', 'code' => ''],
    ];
}
?>

<div class="container-fluid px-4 pt-4">
    <div class="mb-3">
        <a href="booking.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Bookings
        </a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold"><i class="fas fa-file-contract me-2 text-primary"></i>New Booking & Allotment</h5>
        </div>
        <div class="card-body">
            <form action="" method="POST" id="bookingForm">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Customer *</label>
                        <select name="customer_id" id="customer_id" class="form-select" required>
                            <option value="">Select Customer</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Property *</label>
                        <select name="property_id" id="property_id" class="form-select" required>
                            <option value="">Select Property</option>
                            <?php foreach ($properties as $p): ?>
                                <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Flat / Unit *</label>
                        <select name="flat_id" id="flat_id" class="form-select" required disabled>
                            <option value="">Select Property First</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Total Selling Price (Rs) *</label>
                        <input type="number" name="total_selling_price" id="total_selling_price" class="form-control" step="0.01" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Down Payment % *</label>
                        <select name="down_payment_percent" id="down_payment_percent" class="form-select" required>
                            <option value="">Select Percentage</option>
                            <option value="20">20%</option>
                            <option value="30">30%</option>
                            <option value="50">50%</option>
                            <option value="100">100% (Full Payment)</option>
                            <option value="custom">Custom</option>
                        </select>
                        <input type="number" name="custom_down_percent" id="custom_down_percent" class="form-control mt-2 d-none" placeholder="Enter custom %" step="0.01">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Down Payment Account *</label>
                        <select name="payment_account_id" id="payment_account_id" class="form-select" required>
                            <option value="">Select Account</option>
                            <?php foreach ($cash_bank_accounts as $acc): ?>
                                <option value="<?php echo (int)$acc['id']; ?>">
                                    <?php echo htmlspecialchars(($acc['code'] ?? '') . ' - ' . $acc['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3" id="duration_container">
                        <label class="form-label fw-semibold">Installment Duration *</label>
                        <select name="duration_months" id="duration_months" class="form-select" required>
                            <option value="">Select Duration</option>
                            <option value="12">1 Year (12 Months)</option>
                            <option value="24">2 Years (24 Months)</option>
                            <option value="36">3 Years (36 Months)</option>
                            <option value="48">4 Years (48 Months)</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Booking Date *</label>
                        <input type="date" name="booking_date" id="booking_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>

                <div class="card bg-light border-0 mb-4">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3"><i class="fas fa-calculator me-2 text-primary"></i>Calculation Preview</h6>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Down Payment Amount</label>
                                <div class="fs-4 fw-bold text-success" id="down_payment_amount_display">Rs 0.00</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Remaining Balance</label>
                                <div class="fs-4 fw-bold text-danger" id="remaining_balance_display">Rs 0.00</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Monthly Installment</label>
                                <div class="fs-4 fw-bold text-primary" id="monthly_installment_display">Rs 0.00</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Total Months</label>
                                <div class="fs-4 fw-bold text-secondary" id="total_months_display">0</div>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" name="add_booking" class="btn btn-primary">
                    <i class="fas fa-check me-2"></i>Create Booking
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const propertySelect = document.getElementById('property_id');
    const flatSelect = document.getElementById('flat_id');
    const totalPriceInput = document.getElementById('total_selling_price');
    const downPercentSelect = document.getElementById('down_payment_percent');
    const customPercentInput = document.getElementById('custom_down_percent');
    const durationSelect = document.getElementById('duration_months');
    const durationContainer = document.getElementById('duration_container');

    function updateDurationVisibility() {
        const isFullPayment = downPercentSelect.value === '100';
        durationContainer.classList.toggle('d-none', isFullPayment);
        durationSelect.required = !isFullPayment;
        if (isFullPayment) {
            durationSelect.value = '0';
        }
    }

    propertySelect.addEventListener('change', function() {
        const propertyId = this.value;
        flatSelect.innerHTML = '<option value="">Loading...</option>';
        flatSelect.disabled = true;
        if (propertyId) {
            fetch('new_booking.php?ajax=get_flats&property_id=' + propertyId)
                .then(r => r.json())
                .then(flats => {
                    flatSelect.innerHTML = '<option value="">Select Flat</option>';
                    flats.forEach(flat => {
                        const opt = document.createElement('option');
                        opt.value = flat.id;
                        opt.textContent = flat.unit_number + ' - ' + flat.unit_type;
                        flatSelect.appendChild(opt);
                    });
                    flatSelect.disabled = false;
                });
        }
    });

    flatSelect.addEventListener('change', function() {
        if (!this.value) return;
        fetch('new_booking.php?ajax=get_flat_price&flat_id=' + this.value)
            .then(r => r.json())
            .then(data => {
                if (data.max_price) totalPriceInput.value = parseFloat(data.max_price);
                else if (data.min_price) totalPriceInput.value = parseFloat(data.min_price);
                calculate();
            });
    });

    downPercentSelect.addEventListener('change', function() {
        const custom = this.value === 'custom';
        customPercentInput.classList.toggle('d-none', !custom);
        customPercentInput.required = custom;
        updateDurationVisibility();
        calculate();
    });

    [customPercentInput, totalPriceInput, durationSelect].forEach(el => el.addEventListener('input', calculate));
    downPercentSelect.addEventListener('change', calculate);

    function calculate() {
        const total = parseFloat(totalPriceInput.value) || 0;
        let pct = downPercentSelect.value === 'custom'
            ? (parseFloat(customPercentInput.value) || 0)
            : (parseFloat(downPercentSelect.value) || 0);
        const months = parseInt(durationSelect.value) || 0;
        const down = total * (pct / 100);
        const remaining = total - down;
        const monthly = months > 0 ? remaining / months : 0;
        document.getElementById('down_payment_amount_display').textContent = 'Rs ' + down.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('remaining_balance_display').textContent = 'Rs ' + remaining.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('monthly_installment_display').textContent = 'Rs ' + monthly.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('total_months_display').textContent = months;
    }

    // Initialize
    updateDurationVisibility();
});
</script>

<?php include '../views/partials/footer.php'; ?>
