<?php
$page_heading = 'Team Management';
include '../views/partials/header.php';

// Role Check: Only Manager and Admin can access this folder
if ($role != 'manager' && $role != 'admin') {
    header("Location: ../login.php");
    exit();
}

global $pdo;
?>

<style>
    /* Select2 Custom Styling to match bg-light */
    .select2-container--default .select2-selection--single {
        background-color: #f8f9fa !important;
        border: none !important;
        height: 31px !important;
        border-radius: 6px !important;
        display: flex;
        align-items: center;
        font-size: 0.875rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #212529 !important;
        padding-left: 10px !important;
        line-height: 31px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 31px !important;
    }
    .select2-dropdown {
        border: 1px solid #eee !important;
        border-radius: 10px !important;
        box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
        font-size: 0.875rem;
    }
    .select2-search__field {
        border-radius: 5px !important;
        padding: 6px !important;
    }
    .select2-container--open .select2-dropdown--below {
        margin-top: 5px !important;
    }
</style>

<?php
$success = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['register_user'])) {
        // Permission check: Managers can only register sales agents
        $role = strtolower(trim($_POST['role']));
        if ($_SESSION['admin_role'] == 'manager' && $role != 'sales_agent') {
            $error = "Managers can only register Sales Agents!";
        } else {
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $password = $_POST['password'];
            $employment_type = $_POST['employment_type'];
            $salary = !empty($_POST['salary']) ? $_POST['salary'] : null;
            $commission_percent = !empty($_POST['commission_percent']) ? $_POST['commission_percent'] : null;

            if (!empty($username) && !empty($email) && !empty($password) && !empty($role)) {
                try {
                    if ($pdo !== null) {
                        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                        $check->execute([$email]);

                        if ($check->fetch()) {
                            $error = "Email already exists!";
                        } else {
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, employment_type, salary, commission_percent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                            $stmt->execute([$username, $email, $hashed_password, $role, $employment_type, $salary, $commission_percent]);

                            $success = "User registered successfully!";
                        }
                    } else {
                        $error = "Database connection not available!";
                    }
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            } else {
                $error = "Please fill in all fields!";
            }
        }
    }

    if (isset($_POST['delete_user'])) {
        // Permission check: Only admin can delete users
        if ($_SESSION['admin_role'] != 'admin') {
            $error = "Only Administrators can delete users!";
        } else {
            $user_id = $_POST['user_id'];
            try {
                if ($pdo !== null) {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $success = "User deleted successfully!";
                } else {
                    $error = "Database connection not available!";
                }
            } catch (PDOException $e) {
                $error = "Cannot delete this user!";
            }
        }
    }

    if (isset($_POST['update_user'])) {
        $user_id = $_POST['user_id'];
        $role = strtolower(trim($_POST['role']));
        
        // Permission check: Managers can only update to sales_agent
        if ($_SESSION['admin_role'] == 'manager' && $role != 'sales_agent') {
            $error = "Managers can only manage Sales Agents!";
        } else {
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $employment_type = $_POST['employment_type'];
            $salary = !empty($_POST['salary']) ? $_POST['salary'] : null;
            $commission_percent = !empty($_POST['commission_percent']) ? $_POST['commission_percent'] : null;

            if (!empty($username) && !empty($email) && !empty($role)) {
                try {
                    if ($pdo !== null) {
                        // Managers cannot update admins or other managers
                        if ($_SESSION['admin_role'] == 'manager') {
                            $check_role = $pdo->prepare("SELECT role FROM users WHERE id = ?");
                            $check_role->execute([$user_id]);
                            $target_role = $check_role->fetchColumn();
                            if ($target_role != 'sales_agent') {
                                die("Unauthorized access.");
                            }
                        }

                        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, role = ?, employment_type = ?, salary = ?, commission_percent = ? WHERE id = ?");
                        $stmt->execute([$username, $email, $role, $employment_type, $salary, $commission_percent, $user_id]);
                        $success = "User updated successfully!";
                    } else {
                        $error = "Database connection not available!";
                    }
                } catch (PDOException $e) {
                    $error = "Cannot update user!";
                }
            } else {
                $error = "Please fill in all fields!";
            }
        }
    }
}

// 1. FILTERS LOGIC
$filter_role = isset($_GET['role']) && $_GET['role'] !== '' ? $_GET['role'] : null;
$filter_employment = isset($_GET['employment_type']) && $_GET['employment_type'] !== '' ? $_GET['employment_type'] : null;
$filter_date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$filter_date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$filter_search = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    if ($pdo !== null) {
        $query = "SELECT id, username, email, role, employment_type, salary, commission_percent, created_at FROM users WHERE 1=1";
        $params = [];

        // Permission check: Managers can only see sales agents
        if ($_SESSION['admin_role'] == 'manager') {
            $query .= " AND role = 'sales_agent'";
        }

        if ($filter_role) {
            $query .= " AND role = :role";
            $params[':role'] = $filter_role;
        }

        if ($filter_employment) {
            $query .= " AND employment_type = :employment";
            $params[':employment'] = $filter_employment;
        }

        if ($filter_date_from) {
            $query .= " AND DATE(created_at) >= :date_from";
            $params[':date_from'] = $filter_date_from;
        }

        if ($filter_date_to) {
            $query .= " AND DATE(created_at) <= :date_to";
            $params[':date_to'] = $filter_date_to;
        }

        if ($filter_search) {
            $query .= " AND (username LIKE :search OR email LIKE :search)";
            $params[':search'] = "%$filter_search%";
        }

        $query .= " ORDER BY created_at DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $users = $stmt->fetchAll();
    } else {
        $users = [];
    }
} catch (PDOException $e) {
    $users = [];
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">User Management</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-sm" style="background-color: #7E061B; color: white;" onclick="openRegisterModal()">
            <i class="fas fa-user-plus me-2"></i>Register New User
        </button>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filters Section -->
<div class="card mb-4 shadow-sm border-0">
    <div class="card-body p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Search User</label>
                <div class="position-relative">
                    <select name="search" class="form-select border-0 bg-light select2-user-search" onchange="this.form.submit()">
                        <option value="">Search Username or Email...</option>
                        <?php 
                        // Fetch users for the searchable dropdown (Restricted for managers)
                        $search_query = "SELECT username, email FROM users";
                        if ($_SESSION['admin_role'] == 'manager') {
                            $search_query .= " WHERE role = 'sales_agent'";
                        }
                        $search_query .= " ORDER BY username ASC";
                        $all_users_stmt = $pdo->query($search_query);
                        $all_users_list = $all_users_stmt->fetchAll();
                        foreach($all_users_list as $u): 
                            $u_val = $u['username'];
                        ?>
                            <option value="<?php echo htmlspecialchars($u_val); ?>" <?php echo $filter_search == $u_val ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($u['username']); ?> (<?php echo htmlspecialchars($u['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted">User Role</label>
                <select name="role" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                    <?php if ($_SESSION['admin_role'] == 'admin'): ?>
                        <option value="">All Roles</option>
                        <option value="admin" <?php echo $filter_role == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="manager" <?php echo $filter_role == 'manager' ? 'selected' : ''; ?>>Manager</option>
                    <?php endif; ?>
                    <option value="sales_agent" <?php echo ($filter_role == 'sales_agent' || $_SESSION['admin_role'] == 'manager') ? 'selected' : ''; ?>>Sales Agent</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted">Employment Type</label>
                <select name="employment_type" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <option value="Fixed Salary" <?php echo $filter_employment == 'Fixed Salary' ? 'selected' : ''; ?>>Fixed Salary</option>
                    <option value="Commission Only" <?php echo $filter_employment == 'Commission Only' ? 'selected' : ''; ?>>Commission Only</option>
                    <option value="Hybrid" <?php echo $filter_employment == 'Hybrid' ? 'selected' : ''; ?>>Hybrid</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted">From Date</label>
                <input type="date" name="date_from" value="<?php echo $filter_date_from; ?>" class="form-control form-control-sm border-0 bg-light" onchange="this.form.submit()">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted">To Date</label>
                <input type="date" name="date_to" value="<?php echo $filter_date_to; ?>" class="form-control form-control-sm border-0 bg-light" onchange="this.form.submit()">
            </div>
            <div class="col-md-1 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-dark w-100 shadow-sm">
                    <i class="fas fa-filter"></i>
                </button>
                <a href="user_management.php" class="btn btn-sm btn-outline-secondary shadow-sm">
                    <i class="fas fa-sync"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white">
        <h5 class="card-title mb-0"><i class="fas fa-users me-2 text-primary"></i>All Users (<?php echo count($users); ?>)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th><i class="fas fa-hashtag me-1"></i>ID</th>
                        <th><i class="fas fa-user me-1"></i>Username</th>
                        <th><i class="fas fa-envelope me-1"></i>Email</th>
                        <th><i class="fas fa-user-tag me-1"></i>Role</th>
                        <th><i class="fas fa-calendar me-1"></i>Created</th>
                        <th><i class="fas fa-cog me-1"></i>Actions</th>
                        <th><i class="fas fa-wallet me-2"></i>Salary</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($users) > 0): ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <?php
                                    $role_badge_class = '';
                                    $role_icon = '';
                                    switch($user['role']) {
                                        case 'admin':
                                            $role_badge_class = 'bg-danger';
                                            $role_icon = 'fa-user-shield';
                                            break;
                                        case 'manager':
                                            $role_badge_class = 'bg-warning text-dark';
                                            $role_icon = 'fa-user-tie';
                                            break;
                                        case 'sales_agent':
                                            $role_badge_class = 'bg-primary';
                                            $role_icon = 'fa-user';
                                            break;
                                        default:
                                            $role_badge_class = 'bg-secondary';
                                            $role_icon = 'fa-user';
                                    }
                                    ?>
                                    <span class="badge <?php echo $role_badge_class; ?>">
                                        <i class="fas <?php echo $role_icon; ?> me-1"></i><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="openEditModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>', '<?php echo htmlspecialchars($user['email']); ?>', '<?php echo $user['role']; ?>', '<?php echo $user['employment_type']; ?>', '<?php echo $user['salary']; ?>', '<?php echo $user['commission_percent']; ?>')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($_SESSION['admin_role'] == 'admin'): ?>
                                    <form action="" method="POST" class="d-inline ms-1" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" name="delete_user" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </td>

                                <!-- manual-enter -->
                                 <td>
                                    <?php if($user['employment_type'] == 'Fixed Salary'): ?>
                                        <small class="text-muted">Fixed:</small> <strong>AED <?php echo number_format($user['salary'], 2); ?></strong>
                                    <?php elseif($user['employment_type'] == 'Commission Only'): ?>
                                        <small class="text-muted">Comm:</small> <strong><?php echo $user['commission_percent']; ?>%</strong>
                                    <?php else: ?>
                                        <small class="text-muted">Hybrid:</small> <strong>AED <?php echo number_format($user['salary'], 2); ?> + <?php echo $user['commission_percent']; ?>%</strong>
                                    <?php endif; ?>
                                </td>
                                <!-- manual-enter -->


                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <p class="mb-0">No users found. Register your first user!</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Register User Modal -->
<div class="modal fade" id="registerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #7E061B; color: white;">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Register New User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-user text-muted"></i></span>
                            <input type="text" name="username" class="form-control border-start-0" placeholder="Enter username" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-envelope text-muted"></i></span>
                            <input type="email" name="email" class="form-control border-start-0" placeholder="name@example.com" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted"></i></span>
                            <input type="password" name="password" class="form-control border-start-0" placeholder="Enter password" required minlength="6">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="sales_agent">Sales Agent</option>
                            <?php if ($_SESSION['admin_role'] == 'admin'): ?>
                                <option value="manager">Manager</option>
                                <option value="admin">Admin</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <!-- Earnings Settings Section -->
                    <div class="mt-4 pt-3 border-top">
                        <h6 class="fw-bold mb-3 text-primary"><i class="fas fa-coins me-2"></i>Earnings Settings</h6>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Employment Type</label>
                            <select name="employment_type" id="reg_employment_type" class="form-select" onchange="toggleEarningsFields('reg')">
                                <option value="Fixed Salary">Fixed Salary</option>
                                <option value="Commission Only">Commission Only</option>
                                <option value="Hybrid">Hybrid</option>
                            </select>
                        </div>

                        <div id="reg_salary_div" class="mb-3">
                            <label class="form-label fw-semibold">Monthly Salary</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" name="salary" class="form-control" placeholder="0.00" step="0.01">
                            </div>
                        </div>

                        <div id="reg_commission_div" class="mb-3" style="display: none;">
                            <label class="form-label fw-semibold">Commission Percentage</label>
                            <div class="input-group">
                                <input type="number" name="commission_percent" class="form-control" placeholder="0.00" step="0.01" min="0" max="100">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="register_user" class="btn text-white" style="background-color: #7E061B;">
                        <i class="fas fa-user-plus me-2"></i>Register
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openRegisterModal() {
    document.getElementById('reg_employment_type').value = 'Fixed Salary';
    toggleEarningsFields('reg');
    var modal = new bootstrap.Modal(document.getElementById('registerModal'));
    modal.show();
}

function toggleEarningsFields(prefix) {
    const type = document.getElementById(prefix + '_employment_type').value;
    const salaryDiv = document.getElementById(prefix + '_salary_div');
    const commissionDiv = document.getElementById(prefix + '_commission_div');

    if (type === 'Fixed Salary') {
        salaryDiv.style.display = 'block';
        commissionDiv.style.display = 'none';
    } else if (type === 'Commission Only') {
        salaryDiv.style.display = 'none';
        commissionDiv.style.display = 'block';
    } else if (type === 'Hybrid') {
        salaryDiv.style.display = 'block';
        commissionDiv.style.display = 'block';
    }
}

function openEditModal(id, username, email, role, employment_type, salary, commission_percent) {
    document.getElementById('edit_user_id').value = id;
    document.getElementById('edit_username').value = username;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_role').value = role;
    
    // Set earnings fields
    document.getElementById('edit_employment_type').value = employment_type || 'Fixed Salary';
    document.getElementById('edit_salary').value = salary || '';
    document.getElementById('edit_commission_percent').value = commission_percent || '';
    
    toggleEarningsFields('edit');
    
    var modal = new bootstrap.Modal(document.getElementById('editModal'));
    modal.show();
}
</script>

<!-- Edit User Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #7E061B; color: white;">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-user text-muted"></i></span>
                            <input type="text" name="username" id="edit_username" class="form-control border-start-0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-envelope text-muted"></i></span>
                            <input type="email" name="email" id="edit_email" class="form-control border-start-0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Role</label>
                        <select name="role" id="edit_role" class="form-select" required>
                            <option value="sales_agent">Sales Agent</option>
                            <?php if ($_SESSION['admin_role'] == 'admin'): ?>
                                <option value="manager" id="edit_role_manager">Manager</option>
                                <option value="admin" id="edit_role_admin">Admin</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <!-- Earnings Settings Section -->
                    <div class="mt-4 pt-3 border-top">
                        <h6 class="fw-bold mb-3 text-primary"><i class="fas fa-coins me-2"></i>Earnings Settings</h6>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Employment Type</label>
                            <select name="employment_type" id="edit_employment_type" class="form-select" onchange="toggleEarningsFields('edit')">
                                <option value="Fixed Salary">Fixed Salary</option>
                                <option value="Commission Only">Commission Only</option>
                                <option value="Hybrid">Hybrid</option>
                            </select>
                        </div>

                        <div id="edit_salary_div" class="mb-3">
                            <label class="form-label fw-semibold">Monthly Salary</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" name="salary" id="edit_salary" class="form-control" placeholder="0.00" step="0.01">
                            </div>
                        </div>

                        <div id="edit_commission_div" class="mb-3" style="display: none;">
                            <label class="form-label fw-semibold">Commission Percentage</label>
                            <div class="input-group">
                                <input type="number" name="commission_percent" id="edit_commission_percent" class="form-control" placeholder="0.00" step="0.01" min="0" max="100">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_user" class="btn text-white" style="background-color: #7E061B;">
                        <i class="fas fa-save me-2"></i>Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../views/partials/footer.php'; ?>

<script>
$(document).ready(function() {
    // Custom Select2 initialization for User Management filters
    $('.select2, .select2-user-search').each(function() {
        $(this).select2({
            width: '100%',
            placeholder: $(this).hasClass('select2-user-search') ? 'Search Username or Email...' : 'Select...',
            allowClear: true,
            dropdownParent: $(this).parent()
        });
    });

    // Auto-open select2 on focus to make it "active" instantly
    $(document).on('focus', '.select2-container', function (e) {
        $(this).prev('select').select2('open');
    });

    // Ensure the search box is focused as soon as it opens
    $(document).on('select2:open', () => {
        const searchField = document.querySelector('.select2-search__field');
        if(searchField) searchField.focus();
    });
});
</script>