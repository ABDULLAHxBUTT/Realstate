<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/booking_accounting.php';

$page_heading = 'Customers';
include '../views/partials/header.php';

$success = '';
$error = '';

// Handle Add Customer
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_customer'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $cnic = trim($_POST['cnic']);

    if (empty($name)) {
        $error = "Customer name is required!";
    } else {
        if ($pdo !== null) {
            try {
                $pdo->beginTransaction();
                
                // 1. Add customer to CRM
                $stmt = $pdo->prepare("INSERT INTO customers (name, phone, email, address, cnic) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $phone, $email, $address, $cnic]);
                $customer_id = $pdo->lastInsertId();
                
                // 2. Create customer account in accounting (Asset)
                $pdo_acc = getAccountingDB();
                if ($pdo_acc !== null) {
                    try {
                        $existing = findCustomerAccountId($pdo_acc, $name);
                        if (!$existing) {
                            createAccount($pdo_acc, $name, 'asset', 'Customer');
                        }
                    } catch (Exception $e) {
                        // Don't fail CRM insert
                    }
                }
                
                $pdo->commit();
                $success = "Customer added successfully!";
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Database connection not available!";
        }
    }
}

// Handle Edit Customer
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_customer'])) {
    $customer_id = $_POST['customer_id'];
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $cnic = trim($_POST['cnic']);

    if (empty($name)) {
        $error = "Customer name is required!";
    } else {
        if ($pdo !== null) {
            try {
                // First get old name
                $old_stmt = $pdo->prepare("SELECT name FROM customers WHERE id = ? LIMIT 1");
                $old_stmt->execute([$customer_id]);
                $old_name = $old_stmt->fetch()['name'] ?? '';
                
                // Update customer
                $stmt = $pdo->prepare("UPDATE customers SET name = ?, phone = ?, email = ?, address = ?, cnic = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $email, $address, $cnic, $customer_id]);
                
                // Update accounting account if name changed
                if ($old_name !== $name) {
                    $pdo_acc = getAccountingDB();
                    if ($pdo_acc !== null) {
                        try {
                            $acc_id = findCustomerAccountId($pdo_acc, $old_name);
                            if ($acc_id) {
                                $pdo_acc->prepare('UPDATE accounts_acc SET name = ? WHERE id = ?')->execute([$name, $acc_id]);
                            }
                        } catch (PDOException $e) {}
                    }
                }
                
                $success = "Customer updated successfully!";
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Database connection not available!";
        }
    }
}

// Handle Delete Customer
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_customer'])) {
    $customer_id = $_POST['customer_id'];
    if ($pdo !== null) {
        $blockers = customerDeleteBlockers($pdo, (int)$customer_id);
        if (!empty($blockers)) {
            $error = formatDeleteBlockers($blockers, 'customer');
        } else {
            try {
                $stmt = $pdo->prepare("SELECT name FROM customers WHERE id = ? LIMIT 1");
                $stmt->execute([$customer_id]);
                $customer_name = $stmt->fetch()['name'] ?? '';

                $stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
                $stmt->execute([$customer_id]);

                $pdo_acc = getAccountingDB();
                if ($pdo_acc !== null && $customer_name !== '') {
                    try {
                        $acc_id = findCustomerAccountId($pdo_acc, $customer_name);
                        if ($acc_id) {
                            $pdo_acc->prepare('DELETE FROM accounts_acc WHERE id = ?')->execute([$acc_id]);
                        }
                    } catch (PDOException $e) {}
                }

                $success = "Customer deleted successfully!";
            } catch (PDOException $e) {
                $error = friendlyDeleteError($e, 'customer');
            }
        }
    } else {
        $error = "Database connection not available!";
    }
}

// Get filter values
$filter_name = isset($_GET['name']) ? trim($_GET['name']) : '';
$filter_phone = isset($_GET['phone']) ? trim($_GET['phone']) : '';
$filter_email = isset($_GET['email']) ? trim($_GET['email']) : '';

// Fetch all customers with accounting balances
$customers = [];
$all_names = [];
$all_phones = [];
$all_emails = [];

if ($pdo !== null) {
    try {
        // First get all unique values for filters
        $stmt_names = $pdo->query("SELECT DISTINCT name FROM customers ORDER BY name");
        $all_names = $stmt_names->fetchAll(PDO::FETCH_COLUMN);
        
        $stmt_phones = $pdo->query("SELECT DISTINCT phone FROM customers WHERE phone IS NOT NULL AND phone != '' ORDER BY phone");
        $all_phones = $stmt_phones->fetchAll(PDO::FETCH_COLUMN);
        
        $stmt_emails = $pdo->query("SELECT DISTINCT email FROM customers WHERE email IS NOT NULL AND email != '' ORDER BY email");
        $all_emails = $stmt_emails->fetchAll(PDO::FETCH_COLUMN);
        
        // Build query with filters
        $sql = "SELECT * FROM customers WHERE 1=1";
        $params = [];
        
        if (!empty($filter_name)) {
            $sql .= " AND name = ?";
            $params[] = $filter_name;
        }
        if (!empty($filter_phone)) {
            $sql .= " AND phone = ?";
            $params[] = $filter_phone;
        }
        if (!empty($filter_email)) {
            $sql .= " AND email = ?";
            $params[] = $filter_email;
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $customers = $stmt->fetchAll();
        
        // Fetch accounting balances from transactions
        $pdo_acc = getAccountingDB();
        if ($pdo_acc !== null) {
            try {
                foreach ($customers as &$customer) {
                    $customer['balance'] = 0;
                    $acc_id = findCustomerAccountId($pdo_acc, $customer['name']);
                    if ($acc_id) {
                        $customer['balance'] = getCustomerReceivableBalance($pdo_acc, $acc_id);
                    }
                }
                unset($customer);
            } catch (PDOException $e) {}
        }
    } catch (PDOException $e) {
        $error = "Error fetching customers: " . $e->getMessage();
    }
}

// Calculate stats
$total_customers = count($customers);
$total_balance = 0;
$count_active = 0;
foreach ($customers as $c) {
    $total_balance += $c['balance'] ?? 0;
    if (($c['balance'] ?? 0) > 0) $count_active++;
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
    .filter-section {
        background: white;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        margin-bottom: 24px;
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
        padding: 1rem;
        vertical-align: middle;
        border-bottom: 1px solid #edf2f7;
    }
</style>

<div class="container-fluid px-4 pt-4">
    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Quick Stats -->
    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo $total_customers; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Total Customers</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-4">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.9rem;">Rs <?php echo number_format($total_balance, 0); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Total Balance</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-4">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo $count_active; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Active Customers</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section - Select2 Dropdowns -->
    <div class="filter-section">
        <form method="GET" id="filterForm">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Customer Name</label>
                    <select name="name" class="form-select select2-search">
                        <option value="">All Customers</option>
                        <?php foreach ($all_names as $n): ?>
                            <option value="<?php echo htmlspecialchars($n); ?>" <?php echo $filter_name === $n ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($n); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Phone</label>
                    <select name="phone" class="form-select select2-search">
                        <option value="">All Phones</option>
                        <?php foreach ($all_phones as $p): ?>
                            <option value="<?php echo htmlspecialchars($p); ?>" <?php echo $filter_phone === $p ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Email</label>
                    <select name="email" class="form-select select2-search">
                        <option value="">All Emails</option>
                        <?php foreach ($all_emails as $e): ?>
                            <option value="<?php echo htmlspecialchars($e); ?>" <?php echo $filter_email === $e ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($e); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row g-3 mt-2">
                <div class="col-md-12 d-flex justify-content-end">
                    <button type="submit" class="btn btn-dark me-2">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="customers.php" class="btn btn-outline-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0"><i class="fas fa-users me-2 text-primary"></i>Customers List</h4>
        <button type="button" class="btn text-white shadow-sm px-4 py-2 fw-bold" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
            <i class="fas fa-plus"></i> Add Customer
        </button>
    </div>

    <!-- Customers Table -->
    <div class="table-container">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold">All Customers (<?php echo count($customers); ?>)</h5>
        </div>
        <div class="table-responsive">
            <table class="table custom-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Customer Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>CNIC</th>
                        <th>Created At</th>
                        <th class="text-end">Remaining Balance</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($customers) > 0): ?>
                        <?php foreach ($customers as $customer): ?>
                            <tr style="cursor: pointer;" onclick="window.location.href='customer_ledger.php?customer_id=<?php echo $customer['id']; ?>'">
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($customer['name']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($customer['phone'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($customer['email'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($customer['cnic'] ?: 'N/A'); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($customer['created_at'])); ?></td>
                                <td class="text-end">
                                    <span class="fw-bold <?php echo ($customer['balance'] ?? 0) > 0 ? 'text-danger' : 'text-success'; ?>">
                                        Rs <?php echo number_format($customer['balance'] ?? 0, 2); ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group" onclick="event.stopPropagation();">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="openEditCustomerModal(<?php echo $customer['id']; ?>, '<?php echo htmlspecialchars($customer['name']); ?>', '<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>', '<?php echo htmlspecialchars($customer['email'] ?? ''); ?>', '<?php echo htmlspecialchars($customer['address'] ?? ''); ?>', '<?php echo htmlspecialchars($customer['cnic'] ?? ''); ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="" method="POST" class="d-inline ms-1" onsubmit="event.stopPropagation(); return confirm('Are you sure you want to delete this customer?');">
                                            <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
                                            <button type="submit" name="delete_customer" class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="py-4">
                                    <i class="fas fa-users fa-3x text-light mb-3"></i>
                                    <p class="text-muted h6">No customers found.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Customer Modal -->
<div class="modal fade" id="addCustomerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%); color: white;">
                <h5 class="modal-title fw-bold">Add New Customer</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Customer Name *</label>
                        <input type="text" name="name" class="form-control" placeholder="Customer full name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="e.g., +92 300 1234567">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="email@example.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">CNIC</label>
                        <input type="text" name="cnic" class="form-control" placeholder="e.g., 42201-1234567-8">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Address</label>
                        <textarea name="address" class="form-control" rows="2" placeholder="Customer address"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_customer" class="btn text-white" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);">
                        <i class="fas fa-plus"></i> Add Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Customer Modal -->
<div class="modal fade" id="editCustomerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%); color: white;">
                <h5 class="modal-title fw-bold">Edit Customer</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="customer_id" id="edit_customer_id">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Customer Name *</label>
                        <input type="text" name="name" id="edit_customer_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone Number</label>
                        <input type="text" name="phone" id="edit_customer_phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" id="edit_customer_email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">CNIC</label>
                        <input type="text" name="cnic" id="edit_customer_cnic" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Address</label>
                        <textarea name="address" id="edit_customer_address" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_customer" class="btn text-white" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);">
                        <i class="fas fa-save"></i> Update Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let editCustomerModal;
let addCustomerModal;
document.addEventListener('DOMContentLoaded', function() {
    editCustomerModal = new bootstrap.Modal(document.getElementById('editCustomerModal'));
    addCustomerModal = new bootstrap.Modal(document.getElementById('addCustomerModal'));
    
    // Initialize Select2
    setTimeout(function() {
        $('.select2-search').select2({
            width: '100%',
            minimumResultsForSearch: 0,
            placeholder: 'Select an option',
            allowClear: true
        });
        
        // When dropdown opens, automatically focus search field
        $('.select2-search').on('select2:open', function() {
            setTimeout(function() {
                document.querySelector('.select2-search__field').focus();
            }, 50);
        });
    }, 200);
});

function openEditCustomerModal(customerId, name, phone, email, address, cnic) {
    document.getElementById('edit_customer_id').value = customerId;
    document.getElementById('edit_customer_name').value = name;
    document.getElementById('edit_customer_phone').value = phone;
    document.getElementById('edit_customer_email').value = email;
    document.getElementById('edit_customer_address').value = address;
    document.getElementById('edit_customer_cnic').value = cnic;
    editCustomerModal.show();
}
</script>

<?php include '../views/partials/footer.php'; ?>
