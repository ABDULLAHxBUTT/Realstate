<?php
$page_heading = 'Expense Management';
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

$success = '';
$error = '';

// --- FIRST: Handle ALL POST actions ---

// Handle Add/Edit Category
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_category'])) {
    $cat_name = trim($_POST['category_name']);
    if (!empty($cat_name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO expense_categories (name) VALUES (?)");
            $stmt->execute([$cat_name]);
            $success = "Category added successfully!";
        } catch (PDOException $e) {
            $error = "Category already exists!";
        }
    }
}

// Handle Delete Category
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_category'])) {
    $cat_id = $_POST['category_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM expense_categories WHERE id = ?");
        $stmt->execute([$cat_id]);
        $success = "Category deleted successfully!";
    } catch (PDOException $e) {
        $error = friendlyDeleteError($e, 'category');
    }
}

// Handle Add/Edit Expense
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_expense']) || isset($_POST['edit_expense'])) {
        $property_id = $_POST['property_id'];
        $vendor_id = !empty($_POST['vendor_id']) ? $_POST['vendor_id'] : null;
        $expense_date = $_POST['expense_date'];
        $description = trim($_POST['description']);
        $amount = $_POST['amount'];
        $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
        $debit_account_id = !empty($_POST['debit_account_id']) ? $_POST['debit_account_id'] : null;
        $credit_account_id = !empty($_POST['credit_account_id']) ? $_POST['credit_account_id'] : null;
        $reference_number = trim($_POST['reference_number']);

        if (empty($property_id) || empty($expense_date) || empty($description) || empty($amount)) {
            $error = "Please fill in all required fields!";
        } else {
            if ($pdo !== null) {
                try {
                    // Get category name
                    $category_name = null;
                    if ($category_id) {
                        $cat_stmt = $pdo->prepare("SELECT name FROM expense_categories WHERE id = ?");
                        $cat_stmt->execute([$category_id]);
                        $cat = $cat_stmt->fetch();
                        $category_name = $cat['name'] ?? null;
                    }
                    
                    if (isset($_POST['add_expense'])) {
                        $stmt = $pdo->prepare("INSERT INTO expenses (property_id, vendor_id, expense_date, description, amount, category, category_id, reference_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$property_id, $vendor_id, $expense_date, $description, $amount, $category_name, $category_id, $reference_number]);
                        $expense_id = $pdo->lastInsertId();
                        
                        $accounting_tx_id = null;
                        
                        // Create transaction in Accounting if accounts selected
                        if ($debit_account_id && $credit_account_id) {
                            $pdo_acc = getAccountingDB();
                            if ($pdo_acc !== null) {
                                try {
                                    $acc_stmt = $pdo_acc->prepare("SELECT MAX(id) as max_id FROM transactions_acc");
                                    $acc_stmt->execute();
                                    $max_t = $acc_stmt->fetch();
                                    $next_t_id = ($max_t['max_id'] ?? 0) + 1;
                                    
                                    $insert_t = $pdo_acc->prepare("INSERT INTO transactions_acc (id, date, description, debitAccountId, creditAccountId, amount, reference) VALUES (?, ?, ?, ?, ?, ?, ?)");
                                    $insert_t->execute([$next_t_id, $expense_date, $description, $debit_account_id, $credit_account_id, $amount, $reference_number]);
                                    
                                    // Update account balances
                                    $update_debit = $pdo_acc->prepare("UPDATE accounts_acc SET balance = balance + ? WHERE id = ?");
                                    $update_debit->execute([$amount, $debit_account_id]);
                                    
                                    $update_credit = $pdo_acc->prepare("UPDATE accounts_acc SET balance = balance - ? WHERE id = ?");
                                    $update_credit->execute([$amount, $credit_account_id]);
                                    
                                    $accounting_tx_id = $next_t_id;
                                } catch (Exception $e) {
                                    // Ignore
                                }
                            }
                        }
                        
                        // Update expense with accounting transaction ID
                        if ($accounting_tx_id !== null) {
                            $update_tx = $pdo->prepare("UPDATE expenses SET accounting_tx_id = ? WHERE id = ?");
                            $update_tx->execute([$accounting_tx_id, $expense_id]);
                        }
                        
                        $success = "Expense added successfully!";
                    } elseif (isset($_POST['edit_expense'])) {
                        $expense_id = $_POST['expense_id'];
                        $stmt = $pdo->prepare("UPDATE expenses SET property_id = ?, vendor_id = ?, expense_date = ?, description = ?, amount = ?, category = ?, category_id = ?, reference_number = ? WHERE id = ?");
                        $stmt->execute([$property_id, $vendor_id, $expense_date, $description, $amount, $category_name, $category_id, $reference_number, $expense_id]);
                        $success = "Expense updated successfully!";
                    }
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            } else {
                $error = "Database connection not available!";
            }
        }
    }

    // Handle Delete Expense
    if (isset($_POST['delete_expense'])) {
        $expense_id = $_POST['expense_id'];
        if ($pdo !== null) {
            try {
                // First get the accounting transaction ID
                $stmt = $pdo->prepare("SELECT accounting_tx_id FROM expenses WHERE id = ?");
                $stmt->execute([$expense_id]);
                $expense = $stmt->fetch();
                $accounting_tx_id = $expense['accounting_tx_id'] ?? null;
                
                // If there's an accounting transaction, reverse it
                if ($accounting_tx_id !== null) {
                    $pdo_acc = getAccountingDB();
                    if ($pdo_acc !== null) {
                        try {
                            // Get the transaction details
                            $tx_stmt = $pdo_acc->prepare("SELECT debitAccountId, creditAccountId, amount FROM transactions_acc WHERE id = ?");
                            $tx_stmt->execute([$accounting_tx_id]);
                            $tx = $tx_stmt->fetch();
                            
                            if ($tx) {
                                // Reverse the balances: swap debit and credit
                                $reverse_debit = $pdo_acc->prepare("UPDATE accounts_acc SET balance = balance - ? WHERE id = ?");
                                $reverse_debit->execute([$tx['amount'], $tx['debitAccountId']]);
                                
                                $reverse_credit = $pdo_acc->prepare("UPDATE accounts_acc SET balance = balance + ? WHERE id = ?");
                                $reverse_credit->execute([$tx['amount'], $tx['creditAccountId']]);
                                
                                // Delete the transaction
                                $delete_tx = $pdo_acc->prepare("DELETE FROM transactions_acc WHERE id = ?");
                                $delete_tx->execute([$accounting_tx_id]);
                            }
                        } catch (Exception $e) {
                            // Ignore
                        }
                    }
                }
                
                // Delete the expense
                $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ?");
                $stmt->execute([$expense_id]);
                $success = "Expense deleted successfully!";
            } catch (PDOException $e) {
                $error = friendlyDeleteError($e, 'expense');
            }
        } else {
            $error = "Database connection not available!";
        }
    }
}

// Handle Add Investor Expense
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_investor_expense'])) {
    $property_id = $_POST['property_id'];
    $investor_id = !empty($_POST['investor_id']) ? $_POST['investor_id'] : null;
    $expense_date = $_POST['expense_date'];
    $description = trim($_POST['description']);
    $amount = $_POST['amount'];
    $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    $debit_account_id = !empty($_POST['debit_account_id']) ? $_POST['debit_account_id'] : null;
    $credit_account_id = !empty($_POST['credit_account_id']) ? $_POST['credit_account_id'] : null;
    $reference_number = trim($_POST['reference_number']);

    if (empty($property_id) || empty($investor_id) || empty($expense_date) || empty($description) || empty($amount)) {
        $error = "Please fill in all required fields!";
    } else {
        if ($pdo !== null) {
            try {
                // Insert into expenses
                $stmt = $pdo->prepare("INSERT INTO expenses (property_id, vendor_id, investor_id, expense_date, description, amount, category_id, reference_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$property_id, null, $investor_id, $expense_date, $description, $amount, $category_id, $reference_number]);
                $expense_id = $pdo->lastInsertId();
                
                $accounting_tx_id = null;
                
                // Create transaction in Accounting if accounts selected
                if ($debit_account_id && $credit_account_id) {
                    $pdo_acc = getAccountingDB();
                    if ($pdo_acc !== null) {
                        try {
                            $acc_stmt = $pdo_acc->prepare("SELECT MAX(id) as max_id FROM transactions_acc");
                            $acc_stmt->execute();
                            $max_t = $acc_stmt->fetch();
                            $next_t_id = ($max_t['max_id'] ?? 0) + 1;
                            
                            $insert_t = $pdo_acc->prepare("INSERT INTO transactions_acc (id, date, description, debitAccountId, creditAccountId, amount, reference) VALUES (?, ?, ?, ?, ?, ?, ?)");
                            $insert_t->execute([$next_t_id, $expense_date, $description, $debit_account_id, $credit_account_id, $amount, $reference_number]);
                            
                            // Update account balances
                            $update_debit = $pdo_acc->prepare("UPDATE accounts_acc SET balance = balance + ? WHERE id = ?");
                            $update_debit->execute([$amount, $debit_account_id]);
                            
                            $update_credit = $pdo_acc->prepare("UPDATE accounts_acc SET balance = balance - ? WHERE id = ?");
                            $update_credit->execute([$amount, $credit_account_id]);
                            
                            $accounting_tx_id = $next_t_id;
                        } catch (Exception $e) {
                            // Ignore
                        }
                    }
                }
                
                // Update expense with accounting transaction ID
                if ($accounting_tx_id !== null) {
                    $update_tx = $pdo->prepare("UPDATE expenses SET accounting_tx_id = ? WHERE id = ?");
                    $update_tx->execute([$accounting_tx_id, $expense_id]);
                }
                
                $success = "Investor Expense added successfully!";
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Database connection not available!";
        }
    }
}

// --- SECOND: Fetch ALL data after handling POST ---

// Fetch Properties
$properties = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->query("SELECT id, title FROM properties ORDER BY title ASC");
        $properties = $stmt->fetchAll();
    } catch (PDOException $e) {
    }
}

// Fetch Vendors
$vendors = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->query("SELECT id, name FROM vendors ORDER BY name ASC");
        $vendors = $stmt->fetchAll();
    } catch (PDOException $e) {
    }
}

// Fetch Investors
$investors = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->query("SELECT id, name FROM investors ORDER BY name ASC");
        $investors = $stmt->fetchAll();
    } catch (PDOException $e) {
    }
}

// Fetch Expense Categories
$expense_categories = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->query("SELECT * FROM expense_categories ORDER BY name ASC");
        $expense_categories = $stmt->fetchAll();
    } catch (PDOException $e) {
    }
}

// Fetch Accounting Accounts (from acc database)
$acc_accounts = [];
$pdo_acc = getAccountingDB();
if ($pdo_acc !== null) {
    try {
        $stmt = $pdo_acc->query("SELECT id, name, code, type FROM accounts_acc ORDER BY code ASC");
        $acc_accounts = $stmt->fetchAll();
    } catch (PDOException $e) {
    }
}

// Get filter values
$filter_property = isset($_GET['property']) ? trim($_GET['property']) : '';
$filter_category = isset($_GET['category']) ? trim($_GET['category']) : '';

// Fetch Expenses
$expenses = [];
$total_expenses = 0;
if ($pdo !== null) {
    try {
        // Build query with filters
        $sql = "SELECT e.*, p.title as property_title, v.name as vendor_name, inv.name as investor_name, cat.name as category_name
                               FROM expenses e 
                               LEFT JOIN properties p ON e.property_id = p.id 
                               LEFT JOIN vendors v ON e.vendor_id = v.id 
                               LEFT JOIN investors inv ON e.investor_id = inv.id
                               LEFT JOIN expense_categories cat ON e.category_id = cat.id
                               WHERE 1=1";
        $params = [];
        
        if (!empty($filter_property)) {
            $sql .= " AND e.property_id = ?";
            $params[] = $filter_property;
        }
        if (!empty($filter_category)) {
            $sql .= " AND e.category_id = ?";
            $params[] = $filter_category;
        }
        
        $sql .= " ORDER BY e.expense_date DESC, e.created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $expenses = $stmt->fetchAll();
        
        $total_sql = "SELECT SUM(amount) FROM expenses WHERE 1=1";
        $total_params = [];
        if (!empty($filter_property)) {
            $total_sql .= " AND property_id = ?";
            $total_params[] = $filter_property;
        }
        if (!empty($filter_category)) {
            $total_sql .= " AND category_id = ?";
            $total_params[] = $filter_category;
        }
        $total_stmt = $pdo->prepare($total_sql);
        $total_stmt->execute($total_params);
        $total_expenses = $total_stmt->fetchColumn() ?: 0;
    } catch (PDOException $e) {
        $error = "Error fetching expenses: " . $e->getMessage();
    }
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
    <!-- Quick Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.9rem;">Rs <?php echo number_format($total_expenses, 0); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Total Expenses</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-list"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo count($expenses); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Total Transactions</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section - Select2 Dropdowns -->
    <div class="filter-section">
        <form method="GET" id="filterForm">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Property</label>
                    <select name="property" class="form-select select2-search">
                        <option value="">All Properties</option>
                        <?php foreach ($properties as $prop): ?>
                            <option value="<?php echo $prop['id']; ?>" <?php echo $filter_property == $prop['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($prop['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Category</label>
                    <select name="category" class="form-select select2-search">
                        <option value="">All Categories</option>
                        <?php foreach ($expense_categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $filter_category == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-dark me-2 w-50">
                        <i class="fas fa-filter"></i> Apply
                    </button>
                    <a href="expenses.php" class="btn btn-outline-secondary w-50">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="d-flex justify-content-end gap-2 mb-4">
        <button type="button" class="btn btn-secondary shadow-sm px-4 py-2 fw-bold" onclick="openAddCategoryModal()">
            <i class="fas fa-tag me-2"></i>Add Category
        </button>
        <button type="button" class="btn btn-dark shadow-sm px-4 py-2 fw-bold" onclick="openAddExpenseModal()">
            <i class="fas fa-plus-circle me-2"></i>Add Expense
        </button>
        <button type="button" class="btn btn-success shadow-sm px-4 py-2 fw-bold" onclick="openAddInvestorExpenseModal()">
            <i class="fas fa-user-tie me-2"></i>Add Investor Expense
        </button>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Expenses Table -->
    <div class="table-container mb-4">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold"><i class="fas fa-file-invoice-dollar me-2 text-danger"></i>Expenses List (<?php echo count($expenses); ?>)</h5>
            <div>
                <span class="fw-bold text-muted me-3">Categories:</span>
                <?php foreach ($expense_categories as $cat): ?>
                    <span class="badge bg-secondary me-1"><?php echo htmlspecialchars($cat['name']); ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table custom-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Date</th>
                        <th>Property</th>
                        <th>Vendor / Investor</th>
                        <th>Description</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($expenses) > 0): ?>
                        <?php foreach ($expenses as $expense): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark">
                                        <?php echo date('Y-m-d', strtotime($expense['expense_date'])); ?>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($expense['property_title'] ?: 'N/A'); ?></td>
                                <td>
                                    <?php if (!empty($expense['vendor_name'])): ?>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($expense['vendor_name']); ?></span>
                                    <?php elseif (!empty($expense['investor_name'])): ?>
                                        <span class="badge bg-success"><?php echo htmlspecialchars($expense['investor_name']); ?></span>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($expense['description']); ?></td>
                                <td><?php echo htmlspecialchars($expense['category_name'] ?: 'N/A'); ?></td>
                                <td><div class="fw-bold text-danger">Rs <?php echo number_format($expense['amount'], 2); ?></div></td>
                                <td class="text-end pe-4">
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-dark" onclick="openEditExpenseModal(<?php echo $expense['id']; ?>, <?php echo $expense['property_id']; ?>, <?php echo $expense['vendor_id'] ?: 'null'; ?>, '<?php echo $expense['expense_date']; ?>', '<?php echo htmlspecialchars($expense['description']); ?>', <?php echo $expense['amount']; ?>, <?php echo $expense['category_id'] ?: 'null'; ?>, '<?php echo htmlspecialchars($expense['reference_number']); ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="" method="POST" class="d-inline ms-1" onsubmit="return confirm('Are you sure you want to delete this expense?');">
                                            <input type="hidden" name="expense_id" value="<?php echo $expense['id']; ?>">
                                            <button type="submit" name="delete_expense" class="btn btn-sm btn-outline-danger">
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
                                    <i class="fas fa-file-invoice-dollar fa-3x text-light mb-3"></i>
                                    <p class="text-muted h6">No expenses found.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: white;">
                <h5 class="modal-title"><i class="fas fa-tag me-2"></i>Add Expense Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="" method="POST" id="addCategoryForm">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category Name</label>
                        <input type="text" name="category_name" class="form-control" placeholder="Category name" required>
                    </div>
                </form>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Existing Categories</label>
                    <div class="border rounded p-3">
                        <?php foreach ($expense_categories as $cat): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold"><?php echo htmlspecialchars($cat['name']); ?></span>
                                <form action="" method="POST" class="d-inline" onsubmit="return confirm('Delete this category?');">
                                    <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                    <button type="submit" name="delete_category" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="add_category" form="addCategoryForm" class="btn text-white" style="background-color: #6366f1;">
                    <i class="fas fa-plus-circle me-2"></i>Add Category
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add Expense Modal -->
<div class="modal fade" id="addExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #ef4444; color: white;">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Expense</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Property *</label>
                            <select name="property_id" id="ae_property_id" class="form-select" onchange="updateRegExpenseAccounts()" required>
                                <option value="">Select Property</option>
                                <?php foreach ($properties as $prop): ?>
                                    <option value="<?php echo $prop['id']; ?>" data-name="<?php echo htmlspecialchars($prop['title']); ?>"><?php echo htmlspecialchars($prop['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Vendor</label>
                            <select name="vendor_id" id="ae_vendor_id" class="form-select" onchange="updateRegExpenseAccounts()">
                                <option value="">Select Vendor</option>
                                <?php foreach ($vendors as $vendor): ?>
                                    <option value="<?php echo $vendor['id']; ?>" data-name="<?php echo htmlspecialchars($vendor['name']); ?>"><?php echo htmlspecialchars($vendor['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Expense Date *</label>
                            <input type="date" name="expense_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Amount *</label>
                            <input type="number" name="amount" class="form-control" step="0.01" placeholder="0.00" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description *</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Expense description" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Category</label>
                            <select name="category_id" class="form-select">
                                <option value="">Select Category</option>
                                <?php foreach ($expense_categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Debit Account (From) - Property</label>
                            <input type="text" id="ae_debit_account_display" class="form-control bg-light" readonly placeholder="Select property first">
                            <input type="hidden" name="debit_account_id" id="ae_debit_account_id">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Credit Account (To) - Vendor</label>
                            <input type="text" id="ae_credit_account_display" class="form-control bg-light" readonly placeholder="Select vendor first">
                            <input type="hidden" name="credit_account_id" id="ae_credit_account_id">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reference #</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="Invoice/Reference">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_expense" class="btn text-white" style="background-color: #ef4444;">
                        <i class="fas fa-plus-circle me-2"></i>Add Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Expense Modal -->
<div class="modal fade" id="editExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #ef4444; color: white;">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Expense</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="expense_id" id="edit_expense_id">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Property *</label>
                            <select name="property_id" id="edit_property_id" class="form-select" required>
                                <option value="">Select Property</option>
                                <?php foreach ($properties as $prop): ?>
                                    <option value="<?php echo $prop['id']; ?>"><?php echo htmlspecialchars($prop['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Vendor</label>
                            <select name="vendor_id" id="edit_vendor_id" class="form-select">
                                <option value="">Select Vendor</option>
                                <?php foreach ($vendors as $vendor): ?>
                                    <option value="<?php echo $vendor['id']; ?>"><?php echo htmlspecialchars($vendor['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Expense Date *</label>
                            <input type="date" name="expense_date" id="edit_expense_date" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Amount *</label>
                            <input type="number" name="amount" id="edit_amount" class="form-control" step="0.01" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description *</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Category</label>
                            <select name="category_id" id="edit_category_id" class="form-select">
                                <option value="">Select Category</option>
                                <?php foreach ($expense_categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Debit Account (From)</label>
                            <select name="debit_account_id" id="edit_debit_account_id" class="form-select">
                                <option value="">Select Account</option>
                                <?php foreach ($acc_accounts as $acc): ?>
                                    <option value="<?php echo $acc['id']; ?>"><?php echo htmlspecialchars($acc['code'] . ' - ' . $acc['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Credit Account (To)</label>
                            <select name="credit_account_id" id="edit_credit_account_id" class="form-select">
                                <option value="">Select Account</option>
                                <?php foreach ($acc_accounts as $acc): ?>
                                    <option value="<?php echo $acc['id']; ?>"><?php echo htmlspecialchars($acc['code'] . ' - ' . $acc['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reference #</label>
                        <input type="text" name="reference_number" id="edit_reference_number" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_expense" class="btn text-white" style="background-color: #ef4444;">
                        <i class="fas fa-save me-2"></i>Update Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Investor Expense Modal -->
<div class="modal fade" id="addInvestorExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #10b981; color: white;">
                <h5 class="modal-title"><i class="fas fa-user-tie me-2"></i>Add Investor Expense</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST" id="investorExpenseForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Property *</label>
                            <select name="property_id" id="ie_property_id" class="form-select" required onchange="updateInvestorAccounts()">
                                <option value="">Select Property</option>
                                <?php foreach ($properties as $prop): ?>
                                    <option value="<?php echo $prop['id']; ?>"><?php echo htmlspecialchars($prop['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Investor *</label>
                            <select name="investor_id" id="ie_investor_id" class="form-select" required onchange="updateInvestorAccounts()">
                                <option value="">Select Investor</option>
                                <?php foreach ($investors as $inv): ?>
                                    <option value="<?php echo $inv['id']; ?>" data-name="<?php echo htmlspecialchars($inv['name']); ?>"><?php echo htmlspecialchars($inv['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Expense Date *</label>
                            <input type="date" name="expense_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Amount *</label>
                            <input type="number" name="amount" class="form-control" step="0.01" placeholder="0.00" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description *</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Expense description" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Category</label>
                            <select name="category_id" class="form-select">
                                <option value="">Select Category</option>
                                <?php foreach ($expense_categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Debit Account (From) - Property</label>
                            <input type="text" id="ie_debit_account_display" class="form-control bg-light" readonly placeholder="Select property first">
                            <input type="hidden" name="debit_account_id" id="ie_debit_account_id">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Credit Account (To) - Investor</label>
                            <input type="text" id="ie_credit_account_display" class="form-control bg-light" readonly placeholder="Select investor first">
                            <input type="hidden" name="credit_account_id" id="ie_credit_account_id">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reference #</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="Invoice/Reference">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_investor_expense" class="btn text-white" style="background-color: #10b981;">
                        <i class="fas fa-plus-circle me-2"></i>Add Investor Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Store all accounts in a JS array for easy lookup
const allAccounts = [
    <?php foreach ($acc_accounts as $acc): ?>
    {
        id: <?php echo $acc['id']; ?>,
        name: '<?php echo addslashes($acc['name']); ?>',
        code: '<?php echo addslashes($acc['code']); ?>',
        type: '<?php echo addslashes($acc['type']); ?>'
    },
    <?php endforeach; ?>
];

// Initialize Select2 on page load
document.addEventListener('DOMContentLoaded', function() {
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

function openAddCategoryModal() {
    new bootstrap.Modal(document.getElementById('addCategoryModal')).show();
}

function openAddExpenseModal() {
    // Reset form
    const form = document.querySelector('#addExpenseModal form');
    if (form) form.reset();
    document.getElementById('ae_debit_account_display').value = '';
    document.getElementById('ae_debit_account_id').value = '';
    document.getElementById('ae_credit_account_display').value = '';
    document.getElementById('ae_credit_account_id').value = '';
    new bootstrap.Modal(document.getElementById('addExpenseModal')).show();
}

function openAddInvestorExpenseModal() {
    // Reset form
    document.getElementById('investorExpenseForm').reset();
    document.getElementById('ie_debit_account_display').value = '';
    document.getElementById('ie_debit_account_id').value = '';
    document.getElementById('ie_credit_account_display').value = '';
    document.getElementById('ie_credit_account_id').value = '';
    new bootstrap.Modal(document.getElementById('addInvestorExpenseModal')).show();
}

function updateRegExpenseAccounts() {
    const propertySelect = document.getElementById('ae_property_id');
    const vendorSelect = document.getElementById('ae_vendor_id');
    const debitDisplay = document.getElementById('ae_debit_account_display');
    const debitId = document.getElementById('ae_debit_account_id');
    const creditDisplay = document.getElementById('ae_credit_account_display');
    const creditId = document.getElementById('ae_credit_account_id');
    
    // Get selected property name
    const selectedPropertyOption = propertySelect.options[propertySelect.selectedIndex];
    const propertyName = selectedPropertyOption ? selectedPropertyOption.textContent : '';
    
    // Auto-find and set property account (Asset)
    if (propertyName) {
        const foundPropertyAcc = allAccounts.find(acc => 
            acc.type && acc.type.toLowerCase() === 'asset' && 
            acc.name && acc.name.toLowerCase().includes(propertyName.toLowerCase())
        );
        
        if (foundPropertyAcc) {
            debitDisplay.value = foundPropertyAcc.code + ' - ' + foundPropertyAcc.name;
            debitId.value = foundPropertyAcc.id;
        } else {
            debitDisplay.value = 'Property account not found!';
            debitId.value = '';
        }
    } else {
        debitDisplay.value = '';
        debitId.value = '';
    }
    
    // Get selected vendor name
    const selectedVendorOption = vendorSelect.options[vendorSelect.selectedIndex];
    const vendorName = selectedVendorOption ? selectedVendorOption.getAttribute('data-name') : '';
    
    // Auto-find and set vendor account (Liability)
    if (vendorName) {
        const foundVendorAcc = allAccounts.find(acc => 
            acc.name && acc.name.toLowerCase() === vendorName.toLowerCase()
        );
        
        if (foundVendorAcc) {
            creditDisplay.value = foundVendorAcc.code + ' - ' + foundVendorAcc.name;
            creditId.value = foundVendorAcc.id;
        } else {
            creditDisplay.value = 'Vendor account not found!';
            creditId.value = '';
        }
    } else {
        creditDisplay.value = '';
        creditId.value = '';
    }
}

function updateInvestorAccounts() {
    const propertySelect = document.getElementById('ie_property_id');
    const investorSelect = document.getElementById('ie_investor_id');
    const debitDisplay = document.getElementById('ie_debit_account_display');
    const debitId = document.getElementById('ie_debit_account_id');
    const creditDisplay = document.getElementById('ie_credit_account_display');
    const creditId = document.getElementById('ie_credit_account_id');
    
    // Get selected property name
    const selectedPropertyOption = propertySelect.options[propertySelect.selectedIndex];
    const propertyName = selectedPropertyOption ? selectedPropertyOption.textContent : '';
    
    // Auto-find and set property account (Asset)
    if (propertyName) {
        const foundPropertyAcc = allAccounts.find(acc => 
            acc.type && acc.type.toLowerCase() === 'asset' && 
            acc.name && acc.name.toLowerCase().includes(propertyName.toLowerCase())
        );
        
        if (foundPropertyAcc) {
            debitDisplay.value = foundPropertyAcc.code + ' - ' + foundPropertyAcc.name;
            debitId.value = foundPropertyAcc.id;
        } else {
            debitDisplay.value = 'Property account not found!';
            debitId.value = '';
        }
    } else {
        debitDisplay.value = '';
        debitId.value = '';
    }
    
    // Get selected investor name
    const selectedInvestorOption = investorSelect.options[investorSelect.selectedIndex];
    const investorName = selectedInvestorOption ? selectedInvestorOption.getAttribute('data-name') : '';
    
    // Auto-find and set investor account (Liability)
    if (investorName) {
        const foundInvestorAcc = allAccounts.find(acc => 
            acc.name && acc.name.toLowerCase() === investorName.toLowerCase()
        );
        
        if (foundInvestorAcc) {
            creditDisplay.value = foundInvestorAcc.code + ' - ' + foundInvestorAcc.name;
            creditId.value = foundInvestorAcc.id;
        } else {
            creditDisplay.value = 'Investor account not found!';
            creditId.value = '';
        }
    } else {
        creditDisplay.value = '';
        creditId.value = '';
    }
}

function openEditExpenseModal(id, property_id, vendor_id, expense_date, description, amount, category_id, reference_number) {
    document.getElementById('edit_expense_id').value = id;
    document.getElementById('edit_property_id').value = property_id;
    document.getElementById('edit_vendor_id').value = vendor_id;
    document.getElementById('edit_expense_date').value = expense_date;
    document.getElementById('edit_description').value = description;
    document.getElementById('edit_amount').value = amount;
    document.getElementById('edit_category_id').value = category_id;
    document.getElementById('edit_reference_number').value = reference_number;
    new bootstrap.Modal(document.getElementById('editExpenseModal')).show();
}
</script>

<?php include '../views/partials/footer.php'; ?>