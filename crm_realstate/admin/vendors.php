<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/booking_accounting.php';

$success = isset($_GET['success']) ? trim($_GET['success']) : '';
$error = isset($_GET['error']) ? trim($_GET['error']) : '';

// Vendor payment — must run before header (redirect)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_vendor'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $vendor_id = (int)($_POST['vendor_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $payment_date = trim($_POST['payment_date'] ?? '');
    $payment_account_id = (int)($_POST['payment_account_id'] ?? 0);
    $reference = trim($_POST['reference'] ?? '');

    if ($vendor_id <= 0 || $amount <= 0 || $payment_date === '' || $payment_account_id <= 0) {
        header('Location: vendors.php?error=' . urlencode('Amount, date aur payment account zaroori hain.'));
        exit;
    }

    if ($pdo !== null) {
        try {
            $stmt = $pdo->prepare('SELECT name FROM vendors WHERE id = ? LIMIT 1');
            $stmt->execute([$vendor_id]);
            $vendor = $stmt->fetch();
            if (!$vendor) {
                header('Location: vendors.php?error=' . urlencode('Vendor not found.'));
                exit;
            }
            $pdo_acc = getAccountingDB();
            if ($pdo_acc === null) {
                header('Location: vendors.php?error=' . urlencode('Accounting database available nahi.'));
                exit;
            }
            syncVendorPayment($pdo_acc, $vendor['name'], $payment_date, $amount, $payment_account_id, $reference ?: null);
            header('Location: vendors.php?success=' . urlencode('Vendor payment recorded successfully!'));
            exit;
        } catch (Exception $e) {
            header('Location: vendors.php?error=' . urlencode(friendlyDbError($e, 'save', 'vendor')));
            exit;
        }
    }
    header('Location: vendors.php?error=' . urlencode('Database connection not available.'));
    exit;
}

$page_heading = 'Vendor Management';
include '../views/partials/header.php';

$success = $success ?: '';
$error = $error ?: '';

// Handle Add/Edit Vendor
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_vendor']) || isset($_POST['edit_vendor'])) {
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        $email = trim($_POST['email']);
        $address = trim($_POST['address']);

        if (empty($name)) {
            $error = "Please fill in vendor name!";
        } else {
            if ($pdo !== null) {
                try {
                    if (isset($_POST['add_vendor'])) {
                        // First insert vendor into CRM database
                        $stmt = $pdo->prepare("INSERT INTO vendors (name, phone, email, address) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$name, $phone, $email, $address]);
                        
                        // Now create vendor account in Accounting database
                        $pdo_acc = getAccountingDB();
                        if ($pdo_acc !== null) {
                            try {
                                // Step 1: Ensure accounts_acc table exists
                                $pdo_acc->exec("CREATE TABLE IF NOT EXISTS accounts_acc (
                                    id BIGINT PRIMARY KEY,
                                    name VARCHAR(255) NOT NULL,
                                    code VARCHAR(50) UNIQUE NOT NULL,
                                    type VARCHAR(50) NOT NULL,
                                    balance DECIMAL(15, 2) DEFAULT 0,
                                    displaySubcategory VARCHAR(255),
                                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                                
                                // Add displaySubcategory column if not exists
                                try {
                                    $pdo_acc->exec("ALTER TABLE accounts_acc ADD COLUMN displaySubcategory VARCHAR(255) AFTER type");
                                } catch (Exception $e) {}
                                
                                // Step 2: Load existing accounts
                                $stmt_acc = $pdo_acc->query("SELECT id, name, code, type, displaySubcategory, balance FROM accounts_acc ORDER BY code");
                                $rows = $stmt_acc->fetchAll(PDO::FETCH_ASSOC);
                                $accounts = [];
                                foreach ($rows as $row) {
                                    $accounts[] = [
                                        'id' => (int)$row['id'],
                                        'name' => $row['name'],
                                        'code' => $row['code'],
                                        'type' => $row['type'],
                                        'displaySubcategory' => $row['displaySubcategory'],
                                        'balance' => (float)$row['balance']
                                    ];
                                }
                                
                                // Step 3: Calculate next id and code
                                $next_id = 1;
                                $next_code = 2001;
                                if (!empty($accounts)) {
                                    $next_id = max(array_column($accounts, 'id')) + 1;
                                    $liability_accounts = array_filter($accounts, function($a) { 
                                        return strtolower($a['type'] ?? '') === 'liability'; 
                                    });
                                    if (!empty($liability_accounts)) {
                                        $codes = array_map(function($a) { return intval($a['code']); }, $liability_accounts);
                                        $next_code = max($codes) + 1;
                                    }
                                }
                                
                                // Step 4: Create new account object
                                $new_account = [
                                    'id' => $next_id,
                                    'name' => $name,
                                    'code' => (string)$next_code,
                                    'type' => 'liability',
                                    'displaySubcategory' => 'Vendor',
                                    'balance' => 0.00
                                ];
                                $accounts[] = $new_account;
                                
                                // Step 5: Save to kv_store in accounting DB
                                $pdo_acc->exec("CREATE TABLE IF NOT EXISTS kv_store (
                                    id INT AUTO_INCREMENT PRIMARY KEY,
                                    k VARCHAR(100) NOT NULL UNIQUE,
                                    v LONGTEXT NOT NULL,
                                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                                
                                $value = json_encode($accounts);
                                $stmt_kv = $pdo_acc->prepare("INSERT INTO kv_store (k, v) VALUES ('accounts', ?) ON DUPLICATE KEY UPDATE v = VALUES(v)");
                                $stmt_kv->execute([$value]);
                                
                                // Step 6: Also insert into accounts_acc table
                                $stmt_insert_acc = $pdo_acc->prepare("INSERT INTO accounts_acc (id, name, code, type, displaySubcategory, balance) 
                                                                       VALUES (?, ?, ?, 'liability', 'Vendor', 0.00) 
                                                                       ON DUPLICATE KEY UPDATE 
                                                                       name = VALUES(name), 
                                                                       code = VALUES(code), 
                                                                       type = VALUES(type), 
                                                                       displaySubcategory = VALUES(displaySubcategory), 
                                                                       balance = VALUES(balance)");
                                $stmt_insert_acc->execute([$next_id, $name, $next_code]);
                                
                                $success = "Vendor added successfully! Account created in Accounting!";
                            } catch (Exception $e) {
                                $success = "Vendor added successfully! (Account creation failed: " . $e->getMessage() . ")";
                            }
                        } else {
                            $success = "Vendor added successfully! (Accounting DB not available)";
                        }
                        
                    } elseif (isset($_POST['edit_vendor'])) {
                        $vendor_id = $_POST['vendor_id'];
                        
                        // Get old name
                        $old_name_stmt = $pdo->prepare("SELECT name FROM vendors WHERE id = ? LIMIT 1");
                        $old_name_stmt->execute([$vendor_id]);
                        $old_vendor = $old_name_stmt->fetch();
                        $old_name = $old_vendor['name'] ?? '';
                        
                        // Update vendor in CRM database
                        $stmt = $pdo->prepare("UPDATE vendors SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?");
                        $stmt->execute([$name, $phone, $email, $address, $vendor_id]);
                        
                        // Update vendor name in Accounting
                        $pdo_acc = getAccountingDB();
                        if ($pdo_acc !== null) {
                            try {
                                // Step 1: Load existing accounts
                                $stmt_acc = $pdo_acc->query("SELECT id, name, code, type, displaySubcategory, balance FROM accounts_acc ORDER BY code");
                                $rows = $stmt_acc->fetchAll(PDO::FETCH_ASSOC);
                                $accounts = [];
                                foreach ($rows as $row) {
                                    $accounts[] = [
                                        'id' => (int)$row['id'],
                                        'name' => $row['name'],
                                        'code' => $row['code'],
                                        'type' => $row['type'],
                                        'displaySubcategory' => $row['displaySubcategory'],
                                        'balance' => (float)$row['balance']
                                    ];
                                }
                                
                                // Step 2: Update account name
                                foreach ($accounts as &$acc) {
                                    if (($acc['displaySubcategory'] ?? '') === 'Vendor' && ($acc['name'] ?? '') === $old_name) {
                                        $acc['name'] = $name;
                                    }
                                }
                                
                                // Step 3: Save to kv_store
                                $value = json_encode($accounts);
                                $stmt_kv = $pdo_acc->prepare("INSERT INTO kv_store (k, v) VALUES ('accounts', ?) ON DUPLICATE KEY UPDATE v = VALUES(v)");
                                $stmt_kv->execute([$value]);
                                
                                // Step 4: Update accounts_acc
                                $stmt_update_acc = $pdo_acc->prepare("UPDATE accounts_acc SET name = ? WHERE displaySubcategory = 'Vendor' AND name = ?");
                                $stmt_update_acc->execute([$name, $old_name]);
                                
                            } catch (Exception $e) {
                                // Ignore accounting errors
                            }
                        }
                        
                        $success = "Vendor updated successfully!";
                    }
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            } else {
                $error = "Database connection not available!";
            }
        }
    }

    // Handle Delete Vendor
    if (isset($_POST['delete_vendor'])) {
        $vendor_id = $_POST['vendor_id'];
        
        // First get the vendor name before deleting
        $vendor_name = '';
        if ($pdo !== null) {
            try {
                $stmt_get = $pdo->prepare("SELECT name FROM vendors WHERE id = ? LIMIT 1");
                $stmt_get->execute([$vendor_id]);
                $vendor = $stmt_get->fetch();
                $vendor_name = $vendor['name'] ?? '';
            } catch (PDOException $e) {}
        }
        
        // Delete from CRM database
        if ($pdo !== null) {
            $blockers = vendorDeleteBlockers($pdo, (int)$vendor_id);
            if (!empty($blockers)) {
                $error = formatDeleteBlockers($blockers, 'vendor');
            } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM vendors WHERE id = ?");
                $stmt->execute([$vendor_id]);
                
                // Now delete from Accounting database
                if (!empty($vendor_name)) {
                    $pdo_acc = getAccountingDB();
                    if ($pdo_acc !== null) {
                        try {
                            // Step 1: Load existing accounts
                            $stmt_acc = $pdo_acc->query("SELECT id, name, code, type, displaySubcategory, balance FROM accounts_acc ORDER BY code");
                            $rows = $stmt_acc->fetchAll(PDO::FETCH_ASSOC);
                            $accounts = [];
                            $deleted_id = null;
                            foreach ($rows as $row) {
                                if (($row['displaySubcategory'] ?? '') === 'Vendor' && ($row['name'] ?? '') === $vendor_name) {
                                    $deleted_id = $row['id'];
                                } else {
                                    $accounts[] = [
                                        'id' => (int)$row['id'],
                                        'name' => $row['name'],
                                        'code' => $row['code'],
                                        'type' => $row['type'],
                                        'displaySubcategory' => $row['displaySubcategory'],
                                        'balance' => (float)$row['balance']
                                    ];
                                }
                            }
                            
                            // Step 2: Save updated accounts to kv_store
                            $value = json_encode($accounts);
                            $stmt_kv = $pdo_acc->prepare("INSERT INTO kv_store (k, v) VALUES ('accounts', ?) ON DUPLICATE KEY UPDATE v = VALUES(v)");
                            $stmt_kv->execute([$value]);
                            
                            // Step 3: Delete from accounts_acc table
                            if ($deleted_id !== null) {
                                $stmt_delete_acc = $pdo_acc->prepare("DELETE FROM accounts_acc WHERE id = ?");
                                $stmt_delete_acc->execute([$deleted_id]);
                            }
                        } catch (Exception $e) {
                            // Ignore accounting errors
                        }
                    }
                }
                
                $success = "Vendor deleted successfully!";
            } catch (PDOException $e) {
                $error = friendlyDeleteError($e, 'vendor');
            }
            }
        } else {
            $error = "Database connection not available!";
        }
    }
}

// Get filter values
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch Vendors with accounting balances
$vendors = [];
if ($pdo !== null) {
    try {
        // Build query with search
        $sql = "SELECT * FROM vendors WHERE 1=1";
        $params = [];
        
        if (!empty($search_query)) {
            $sql .= " AND (name LIKE ? OR phone LIKE ? OR email LIKE ?)";
            $params[] = "%$search_query%";
            $params[] = "%$search_query%";
            $params[] = "%$search_query%";
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $vendors = $stmt->fetchAll();
        
        // Fetch accounting accounts to get balances
        $pdo_acc = getAccountingDB();
        if ($pdo_acc !== null) {
            try {
                $acc_stmt = $pdo_acc->query("SELECT id, name, code, type, balance FROM accounts_acc ORDER BY code");
                $acc_accounts = $acc_stmt->fetchAll();
                
                // Add balance to each vendor
                foreach ($vendors as &$vendor) {
                    $vendor['balance'] = 0;
                    $vendor['payable'] = 0;
                    $vendor['account_id'] = null;
                    foreach ($acc_accounts as $acc) {
                        if (($acc['name'] ?? '') === $vendor['name'] && strtolower($acc['type'] ?? '') === 'liability') {
                            $vendor['account_id'] = (int)$acc['id'];
                            $vendor['payable'] = getVendorPayableBalance($pdo_acc, (int)$acc['id']);
                            $vendor['balance'] = $vendor['payable'];
                            break;
                        }
                    }
                }
                unset($vendor);
            } catch (PDOException $e) {}
        }
    } catch (PDOException $e) {
        $error = "Error fetching vendors: " . $e->getMessage();
    }
}

// Calculate stats
$total_balance = 0;
foreach ($vendors as $v) {
    $total_balance += $v['balance'] ?? 0;
}

$pdo_acc = getAccountingDB();
$cash_bank_accounts = $pdo_acc ? getCashBankAccounts($pdo_acc) : [];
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
    <!-- Quick Stats -->
    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #a855f7 0%, #7c3aed 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo count($vendors); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Total Vendors</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-4">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);">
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
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #10b981 0%, #34d399 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo count(array_filter($vendors, function($v) { return ($v['balance'] ?? 0) <= 0; })); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Paid Vendors</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <form method="GET" id="filterForm">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Search Vendors</label>
                    <input type="text" name="search" class="form-control" placeholder="Search by name, phone, or email..." value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-dark me-2 w-50">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <a href="vendors.php" class="btn btn-outline-secondary w-50">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="d-flex justify-content-end mb-4">
        <button type="button" class="btn text-white shadow-sm px-4 py-2 fw-bold" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%);" onclick="openAddVendorModal()">
            <i class="fas fa-plus-circle me-2"></i>Add Vendor
        </button>
    </div>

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

    <!-- Vendors Table -->
    <div class="table-container mb-4">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold"><i class="fas fa-truck me-2 text-primary"></i>Vendors List (<?php echo count($vendors); ?>)</h5>
        </div>
        <div class="table-responsive">
            <table class="table custom-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Vendor Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Created At</th>
                        <th class="text-end">Remaining Balance</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($vendors) > 0): ?>
                        <?php foreach ($vendors as $vendor): ?>
                            <tr style="cursor: pointer;" onclick="window.location.href='vendor_ledger.php?vendor_id=<?php echo $vendor['id']; ?>'">
                                <td class="ps-4">
                                    <div class="fw-bold text-dark">
                                        <?php echo htmlspecialchars($vendor['name']); ?>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($vendor['phone'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($vendor['email'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($vendor['address'] ?: 'N/A'); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($vendor['created_at'])); ?></td>
                                <td class="text-end">
                                    <span class="fw-bold <?php echo ($vendor['balance'] ?? 0) > 0 ? 'text-danger' : 'text-success'; ?>">
                                        Rs <?php echo number_format($vendor['balance'] ?? 0, 2); ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group" onclick="event.stopPropagation();">
                                        <?php if (($vendor['payable'] ?? 0) > 0.01): ?>
                                            <button type="button" class="btn btn-sm btn-success" title="Pay Vendor"
                                                onclick="openPayVendorModal(<?php echo $vendor['id']; ?>, '<?php echo htmlspecialchars($vendor['name'], ENT_QUOTES); ?>', <?php echo number_format((float)$vendor['payable'], 2, '.', ''); ?>)">
                                                <i class="fas fa-money-bill-wave"></i> Pay
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-outline-dark" onclick="openEditVendorModal(<?php echo $vendor['id']; ?>, '<?php echo htmlspecialchars($vendor['name']); ?>', '<?php echo htmlspecialchars($vendor['phone']); ?>', '<?php echo htmlspecialchars($vendor['email']); ?>', '<?php echo htmlspecialchars($vendor['address']); ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="" method="POST" class="d-inline ms-1" onsubmit="event.stopPropagation(); return confirm('Are you sure you want to delete this vendor?');">
                                            <input type="hidden" name="vendor_id" value="<?php echo $vendor['id']; ?>">
                                            <button type="submit" name="delete_vendor" class="btn btn-sm btn-outline-danger">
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
                                    <i class="fas fa-truck fa-3x text-light mb-3"></i>
                                    <p class="text-muted h6">No vendors found.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Vendor Modal -->
<div class="modal fade" id="addVendorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%); color: white;">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Vendor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Vendor Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Vendor Name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone</label>
                        <input type="text" name="phone" class="form-control" placeholder="Phone Number">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="Email">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Address</label>
                        <textarea name="address" class="form-control" rows="3" placeholder="Address"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_vendor" class="btn text-white" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%);">
                        <i class="fas fa-plus-circle me-2"></i>Add Vendor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Pay Vendor Modal -->
<div class="modal fade" id="payVendorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-money-bill-wave me-2"></i>Pay Vendor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="vendor_id" id="pay_vendor_id">
                    <div class="alert alert-light border mb-3">
                        <div class="fw-bold" id="pay_vendor_name_display"></div>
                        <small class="text-muted">Outstanding: </small>
                        <span class="fw-bold text-danger" id="pay_vendor_outstanding_display"></span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Payment Amount (Rs) *</label>
                        <input type="number" name="amount" id="pay_amount" class="form-control" step="0.01" min="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Payment Date *</label>
                        <input type="date" name="payment_date" id="pay_payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pay From (Cash / Bank) *</label>
                        <select name="payment_account_id" id="pay_payment_account_id" class="form-select" required>
                            <option value="">Select account</option>
                            <?php foreach ($cash_bank_accounts as $acc): ?>
                                <option value="<?php echo (int)$acc['id']; ?>">
                                    <?php echo htmlspecialchars(($acc['code'] ?? '') . ' - ' . ($acc['name'] ?? '')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($cash_bank_accounts)): ?>
                            <small class="text-danger">Accounting mein Cash/Bank account add karein.</small>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reference / Note</label>
                        <input type="text" name="reference" id="pay_reference" class="form-control" placeholder="Cheque no, receipt, etc.">
                    </div>
                    <p class="small text-muted mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        Accounting: <strong>Debit Vendor</strong> (payable kam), <strong>Credit Cash/Bank</strong> (paise nikle).
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="pay_vendor" class="btn btn-success" <?php echo empty($cash_bank_accounts) ? 'disabled' : ''; ?>>
                        <i class="fas fa-check me-2"></i>Record Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Vendor Modal -->
<div class="modal fade" id="editVendorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%); color: white;">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Vendor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="vendor_id" id="edit_vendor_id">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Vendor Name</label>
                        <input type="text" name="name" id="edit_vendor_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone</label>
                        <input type="text" name="phone" id="edit_vendor_phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" id="edit_vendor_email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Address</label>
                        <textarea name="address" id="edit_vendor_address" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_vendor" class="btn text-white" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%);">
                        <i class="fas fa-save me-2"></i>Update Vendor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAddVendorModal() {
    new bootstrap.Modal(document.getElementById('addVendorModal')).show();
}

function openEditVendorModal(id, name, phone, email, address) {
    document.getElementById('edit_vendor_id').value = id;
    document.getElementById('edit_vendor_name').value = name;
    document.getElementById('edit_vendor_phone').value = phone;
    document.getElementById('edit_vendor_email').value = email;
    document.getElementById('edit_vendor_address').value = address;
    new bootstrap.Modal(document.getElementById('editVendorModal')).show();
}

function openPayVendorModal(id, name, outstanding) {
    document.getElementById('pay_vendor_id').value = id;
    document.getElementById('pay_vendor_name_display').textContent = name;
    document.getElementById('pay_vendor_outstanding_display').textContent = 'Rs ' + Number(outstanding).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('pay_amount').value = outstanding;
    document.getElementById('pay_payment_date').value = new Date().toISOString().split('T')[0];
    document.getElementById('pay_reference').value = '';
    document.getElementById('pay_payment_account_id').value = '';
    new bootstrap.Modal(document.getElementById('payVendorModal')).show();
}
</script>

<?php include '../views/partials/footer.php'; ?>
