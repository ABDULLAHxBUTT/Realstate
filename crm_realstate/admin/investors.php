<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/booking_accounting.php';

$success = isset($_GET['success']) ? trim($_GET['success']) : '';
$error = isset($_GET['error']) ? trim($_GET['error']) : '';

// Investor payment — before header (redirect)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_investor'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $investor_id = (int)($_POST['investor_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $payment_date = trim($_POST['payment_date'] ?? '');
    $payment_account_id = (int)($_POST['payment_account_id'] ?? 0);
    $reference = trim($_POST['reference'] ?? '');

    if ($investor_id <= 0 || $amount <= 0 || $payment_date === '' || $payment_account_id <= 0) {
        header('Location: investors.php?error=' . urlencode('Amount, date aur payment account zaroori hain.'));
        exit;
    }

    if ($pdo !== null) {
        try {
            $stmt = $pdo->prepare('SELECT name FROM investors WHERE id = ? LIMIT 1');
            $stmt->execute([$investor_id]);
            $investor = $stmt->fetch();
            if (!$investor) {
                header('Location: investors.php?error=' . urlencode('Investor not found.'));
                exit;
            }
            $pdo_acc = getAccountingDB();
            if ($pdo_acc === null) {
                header('Location: investors.php?error=' . urlencode('Accounting database available nahi.'));
                exit;
            }
            syncInvestorPayment($pdo_acc, $investor['name'], $payment_date, $amount, $payment_account_id, $reference ?: null);
            header('Location: investors.php?success=' . urlencode('Investor payment recorded successfully!'));
            exit;
        } catch (Exception $e) {
            header('Location: investors.php?error=' . urlencode(friendlyDbError($e, 'save', 'investor')));
            exit;
        }
    }
    header('Location: investors.php?error=' . urlencode('Database connection not available.'));
    exit;
}

$page_heading = 'Investor Management';
include '../views/partials/header.php';

// Handle Add/Edit Investor
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_investor']) || isset($_POST['edit_investor'])) {
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        $email = trim($_POST['email']);
        $address = trim($_POST['address']);

        if (empty($name)) {
            $error = "Please fill in investor name!";
        } else {
            if ($pdo !== null) {
                try {
                    if (isset($_POST['add_investor'])) {
                        // First insert investor into CRM database
                        $stmt = $pdo->prepare("INSERT INTO investors (name, phone, email, address) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$name, $phone, $email, $address]);
                        
                        // Now create investor account in Accounting database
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
                                    'displaySubcategory' => 'Investor',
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
                                                                       VALUES (?, ?, ?, 'liability', 'Investor', 0.00) 
                                                                       ON DUPLICATE KEY UPDATE 
                                                                       name = VALUES(name), 
                                                                       code = VALUES(code), 
                                                                       type = VALUES(type), 
                                                                       displaySubcategory = VALUES(displaySubcategory), 
                                                                       balance = VALUES(balance)");
                                $stmt_insert_acc->execute([$next_id, $name, $next_code]);
                                
                                $success = "Investor added successfully! Account created in Accounting!";
                            } catch (Exception $e) {
                                $success = "Investor added successfully! (Account creation failed: " . $e->getMessage() . ")";
                            }
                        } else {
                            $success = "Investor added successfully! (Accounting DB not available)";
                        }
                        
                    } elseif (isset($_POST['edit_investor'])) {
                        $investor_id = $_POST['investor_id'];
                        
                        // Get old name
                        $old_name_stmt = $pdo->prepare("SELECT name FROM investors WHERE id = ? LIMIT 1");
                        $old_name_stmt->execute([$investor_id]);
                        $old_investor = $old_name_stmt->fetch();
                        $old_name = $old_investor['name'] ?? '';
                        
                        // Update investor in CRM database
                        $stmt = $pdo->prepare("UPDATE investors SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?");
                        $stmt->execute([$name, $phone, $email, $address, $investor_id]);
                        
                        // Update investor name in Accounting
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
                                    if (($acc['displaySubcategory'] ?? '') === 'Investor' && ($acc['name'] ?? '') === $old_name) {
                                        $acc['name'] = $name;
                                    }
                                }
                                
                                // Step 3: Save to kv_store
                                $value = json_encode($accounts);
                                $stmt_kv = $pdo_acc->prepare("INSERT INTO kv_store (k, v) VALUES ('accounts', ?) ON DUPLICATE KEY UPDATE v = VALUES(v)");
                                $stmt_kv->execute([$value]);
                                
                                // Step 4: Update accounts_acc
                                $stmt_update_acc = $pdo_acc->prepare("UPDATE accounts_acc SET name = ? WHERE displaySubcategory = 'Investor' AND name = ?");
                                $stmt_update_acc->execute([$name, $old_name]);
                                
                            } catch (Exception $e) {
                                // Ignore accounting errors
                            }
                        }
                        
                        $success = "Investor updated successfully!";
                    }
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            } else {
                $error = "Database connection not available!";
            }
        }
    }

    // Handle Delete Investor
    if (isset($_POST['delete_investor'])) {
        $investor_id = $_POST['investor_id'];
        
        // First get the investor name before deleting
        $investor_name = '';
        if ($pdo !== null) {
            try {
                $stmt_get = $pdo->prepare("SELECT name FROM investors WHERE id = ? LIMIT 1");
                $stmt_get->execute([$investor_id]);
                $investor = $stmt_get->fetch();
                $investor_name = $investor['name'] ?? '';
            } catch (PDOException $e) {}
        }
        
        // Delete from CRM database
        if ($pdo !== null) {
            $blockers = investorDeleteBlockers($pdo, (int)$investor_id);
            if (!empty($blockers)) {
                $error = formatDeleteBlockers($blockers, 'investor');
            } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM investors WHERE id = ?");
                $stmt->execute([$investor_id]);
                
                // Now delete from Accounting database
                if (!empty($investor_name)) {
                    $pdo_acc = getAccountingDB();
                    if ($pdo_acc !== null) {
                        try {
                            // Step 1: Load existing accounts
                            $stmt_acc = $pdo_acc->query("SELECT id, name, code, type, displaySubcategory, balance FROM accounts_acc ORDER BY code");
                            $rows = $stmt_acc->fetchAll(PDO::FETCH_ASSOC);
                            $accounts = [];
                            $deleted_id = null;
                            foreach ($rows as $row) {
                                if (($row['displaySubcategory'] ?? '') === 'Investor' && ($row['name'] ?? '') === $investor_name) {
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
                
                $success = "Investor deleted successfully!";
            } catch (PDOException $e) {
                $error = friendlyDeleteError($e, 'investor');
            }
            }
        } else {
            $error = "Database connection not available!";
        }
    }
}

// Get filter values
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch Investors with accounting balances
$investors = [];
if ($pdo !== null) {
    try {
        // Build query with search
        $sql = "SELECT * FROM investors WHERE 1=1";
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
        $investors = $stmt->fetchAll();
        
        // Fetch accounting accounts to get balances
        $pdo_acc = getAccountingDB();
        if ($pdo_acc !== null) {
            try {
                $acc_stmt = $pdo_acc->query("SELECT id, name, code, type, balance FROM accounts_acc ORDER BY code");
                $acc_accounts = $acc_stmt->fetchAll();
                
                // Add balance to each investor
                foreach ($investors as &$investor) {
                    $investor['balance'] = 0;
                    $investor['payable'] = 0;
                    foreach ($acc_accounts as $acc) {
                        if (($acc['name'] ?? '') === $investor['name'] && strtolower($acc['type'] ?? '') === 'liability') {
                            $investor['payable'] = getVendorPayableBalance($pdo_acc, (int)$acc['id']);
                            $investor['balance'] = $investor['payable'];
                            break;
                        }
                    }
                }
                unset($investor);
            } catch (PDOException $e) {}
        }
    } catch (PDOException $e) {
        $error = "Error fetching investors: " . $e->getMessage();
    }
}

// Calculate stats
$total_balance = 0;
foreach ($investors as $i) {
    $total_balance += $i['balance'] ?? 0;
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
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #10b981 0%, #34d399 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo count($investors); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Total Investors</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-4">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);">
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
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo count(array_filter($investors, function($i) { return ($i['balance'] ?? 0) <= 0; })); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Paid Investors</small>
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
                    <label class="form-label fw-semibold">Search Investors</label>
                    <input type="text" name="search" class="form-control" placeholder="Search by name, phone, or email..." value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-dark me-2 w-50">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <a href="investors.php" class="btn btn-outline-secondary w-50">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="d-flex justify-content-end mb-4">
        <button type="button" class="btn text-white shadow-sm px-4 py-2 fw-bold" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);" onclick="openAddInvestorModal()">
            <i class="fas fa-plus-circle me-2"></i>Add Investor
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

    <!-- Investors Table -->
    <div class="table-container mb-4">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold"><i class="fas fa-hand-holding-usd me-2 text-primary"></i>Investors List (<?php echo count($investors); ?>)</h5>
        </div>
        <div class="table-responsive">
            <table class="table custom-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Investor Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Created At</th>
                        <th class="text-end">Remaining Balance</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($investors) > 0): ?>
                        <?php foreach ($investors as $investor): ?>
                            <tr style="cursor: pointer;" onclick="window.location.href='investor_ledger.php?investor_id=<?php echo $investor['id']; ?>'">
                                <td class="ps-4">
                                    <div class="fw-bold text-dark">
                                        <?php echo htmlspecialchars($investor['name']); ?>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($investor['phone'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($investor['email'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($investor['address'] ?: 'N/A'); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($investor['created_at'])); ?></td>
                                <td class="text-end">
                                    <span class="fw-bold <?php echo ($investor['balance'] ?? 0) > 0 ? 'text-success' : 'text-danger'; ?>">
                                        Rs <?php echo number_format($investor['balance'] ?? 0, 2); ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group" onclick="event.stopPropagation();">
                                        <?php if (($investor['payable'] ?? 0) > 0.01): ?>
                                            <button type="button" class="btn btn-sm btn-success" title="Pay Investor"
                                                onclick="openPayInvestorModal(<?php echo $investor['id']; ?>, '<?php echo htmlspecialchars($investor['name'], ENT_QUOTES); ?>', <?php echo number_format((float)$investor['payable'], 2, '.', ''); ?>)">
                                                <i class="fas fa-money-bill-wave"></i> Pay
                                            </button>
                                        <?php endif; ?>
                                        <a href="investor_portal.php?investor_id=<?php echo $investor['id']; ?>" class="btn btn-sm btn-outline-primary" title="Portal Setup">
                                            <i class="fas fa-user-shield"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-success" onclick="openEditInvestorModal(<?php echo $investor['id']; ?>, '<?php echo htmlspecialchars($investor['name']); ?>', '<?php echo htmlspecialchars($investor['phone']); ?>', '<?php echo htmlspecialchars($investor['email']); ?>', '<?php echo htmlspecialchars($investor['address']); ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="" method="POST" class="d-inline ms-1" onsubmit="event.stopPropagation(); return confirm('Are you sure you want to delete this investor?');">
                                            <input type="hidden" name="investor_id" value="<?php echo $investor['id']; ?>">
                                            <button type="submit" name="delete_investor" class="btn btn-sm btn-outline-danger">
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
                                    <i class="fas fa-hand-holding-usd fa-3x text-light mb-3"></i>
                                    <p class="text-muted h6">No investors found.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Investor Modal -->
<div class="modal fade" id="addInvestorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white;">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Investor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Investor Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Investor Name" required>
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
                    <button type="submit" name="add_investor" class="btn text-white" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                        <i class="fas fa-plus-circle me-2"></i>Add Investor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Pay Investor Modal -->
<div class="modal fade" id="payInvestorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-money-bill-wave me-2"></i>Pay Investor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="investor_id" id="pay_investor_id">
                    <div class="alert alert-light border mb-3">
                        <div class="fw-bold" id="pay_investor_name_display"></div>
                        <small class="text-muted">Outstanding: </small>
                        <span class="fw-bold text-danger" id="pay_investor_outstanding_display"></span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Payment Amount (Rs) *</label>
                        <input type="number" name="amount" id="pay_investor_amount" class="form-control" step="0.01" min="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Payment Date *</label>
                        <input type="date" name="payment_date" id="pay_investor_payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pay From (Cash / Bank) *</label>
                        <select name="payment_account_id" id="pay_investor_payment_account_id" class="form-select" required>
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
                        <input type="text" name="reference" id="pay_investor_reference" class="form-control" placeholder="Cheque no, receipt, etc.">
                    </div>
                    <p class="small text-muted mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        Accounting: <strong>Debit Investor</strong> (payable kam), <strong>Credit Cash/Bank</strong> (paise nikle).
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="pay_investor" class="btn btn-success" <?php echo empty($cash_bank_accounts) ? 'disabled' : ''; ?>>
                        <i class="fas fa-check me-2"></i>Record Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Investor Modal -->
<div class="modal fade" id="editInvestorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white;">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Investor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="investor_id" id="edit_investor_id">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Investor Name</label>
                        <input type="text" name="name" id="edit_investor_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone</label>
                        <input type="text" name="phone" id="edit_investor_phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" id="edit_investor_email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Address</label>
                        <textarea name="address" id="edit_investor_address" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_investor" class="btn text-white" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                        <i class="fas fa-save me-2"></i>Update Investor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAddInvestorModal() {
    new bootstrap.Modal(document.getElementById('addInvestorModal')).show();
}

function openEditInvestorModal(id, name, phone, email, address) {
    document.getElementById('edit_investor_id').value = id;
    document.getElementById('edit_investor_name').value = name;
    document.getElementById('edit_investor_phone').value = phone;
    document.getElementById('edit_investor_email').value = email;
    document.getElementById('edit_investor_address').value = address;
    new bootstrap.Modal(document.getElementById('editInvestorModal')).show();
}

function openPayInvestorModal(id, name, outstanding) {
    document.getElementById('pay_investor_id').value = id;
    document.getElementById('pay_investor_name_display').textContent = name;
    document.getElementById('pay_investor_outstanding_display').textContent = 'Rs ' + Number(outstanding).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('pay_investor_amount').value = outstanding;
    document.getElementById('pay_investor_payment_date').value = new Date().toISOString().split('T')[0];
    document.getElementById('pay_investor_reference').value = '';
    document.getElementById('pay_investor_payment_account_id').value = '';
    new bootstrap.Modal(document.getElementById('payInvestorModal')).show();
}
</script>

<?php include '../views/partials/footer.php'; ?>
