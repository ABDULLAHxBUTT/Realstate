<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/investor_helpers.php';

if (!isset($_SESSION['admin_id']) || strtolower(trim($_SESSION['admin_role'] ?? '')) !== 'admin') {
    header('Location: ../login.php');
    exit;
}

ensureInvestorPortalSchema($pdo);

$investor_id = isset($_GET['investor_id']) ? (int)$_GET['investor_id'] : 0;
$success = isset($_GET['success']) ? trim($_GET['success']) : '';
$error = '';

if ($investor_id <= 0) {
    header('Location: investors.php');
    exit;
}

$investor = null;
if ($pdo !== null) {
    $stmt = $pdo->prepare('SELECT * FROM investors WHERE id = ? LIMIT 1');
    $stmt->execute([$investor_id]);
    $investor = $stmt->fetch();
}
if (!$investor) {
    header('Location: investors.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_properties']) && $pdo !== null) {
        try {
            $selected = isset($_POST['property_ids']) && is_array($_POST['property_ids']) ? $_POST['property_ids'] : [];
            $amounts = isset($_POST['investment_amounts']) && is_array($_POST['investment_amounts']) ? $_POST['investment_amounts'] : [];

            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM property_investors WHERE investor_id = ?')->execute([$investor_id]);

            $insert = $pdo->prepare('INSERT INTO property_investors (property_id, investor_id, investment_amount) VALUES (?, ?, ?)');
            foreach ($selected as $property_id) {
                $property_id = (int)$property_id;
                if ($property_id <= 0) {
                    continue;
                }
                $amount = isset($amounts[$property_id]) ? (float)$amounts[$property_id] : 0;
                $insert->execute([$property_id, $investor_id, $amount]);
            }
            $pdo->commit();
            header('Location: investor_portal.php?investor_id=' . $investor_id . '&success=' . urlencode('Property assignments saved.'));
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Error saving properties: ' . $e->getMessage();
        }
    }

    if (isset($_POST['save_portal_login']) && $pdo !== null) {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $portal_user = getInvestorPortalUser($pdo, $investor_id);

        if ($username === '' || $email === '') {
            $error = 'Username and email are required for portal login.';
        } elseif (emailBelongsToStaffUser($pdo, $email)) {
            $error = 'Yeh email admin ya staff ki hai. Investor ke liye alag email use karein — admin account change nahi hoga.';
        } elseif (!$portal_user && $password === '') {
            $error = 'Password is required when creating a new portal login.';
        } else {
            try {
                if ($portal_user) {
                    if (!isDedicatedInvestorPortalUser($portal_user, $investor_id)) {
                        $error = 'Invalid portal account. Please contact support.';
                    } elseif (emailBelongsToStaffUser($pdo, $email) && (int)$portal_user['id'] !== (int)($_SESSION['admin_id'] ?? 0)) {
                        $error = 'Yeh email staff account par registered hai.';
                    } else {
                        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
                        $dup->execute([$email, $portal_user['id']]);
                        if ($dup->fetch()) {
                            $error = 'Yeh email kisi aur user par pehle se registered hai.';
                        } else {
                            $params = [$username, $email, $investor_id, $portal_user['id']];
                            $sql = 'UPDATE users SET username = ?, email = ?, investor_id = ?, role = \'investor\'';
                            if ($password !== '') {
                                $sql .= ', password = ?';
                                $params = [$username, $email, password_hash($password, PASSWORD_DEFAULT), $investor_id, $portal_user['id']];
                            }
                            $sql .= ' WHERE id = ? AND role = \'investor\'';
                            $pdo->prepare($sql)->execute($params);
                            header('Location: investor_portal.php?investor_id=' . $investor_id . '&success=' . urlencode('Portal login updated.'));
                            exit;
                        }
                    }
                } else {
                    $check = $pdo->prepare('SELECT id, role FROM users WHERE email = ? LIMIT 1');
                    $check->execute([$email]);
                    $existing = $check->fetch();
                    if ($existing) {
                        if (isStaffUserRole($existing['role'] ?? '')) {
                            $error = 'Yeh email admin/staff ki hai. Investor portal ke liye nayi alag email banayein.';
                        } else {
                            $error = 'Yeh email pehle se kisi aur user par registered hai.';
                        }
                    } else {
                        $hashed = password_hash($password, PASSWORD_DEFAULT);
                        $pdo->prepare('INSERT INTO users (username, email, password, role, investor_id, created_at) VALUES (?, ?, ?, \'investor\', ?, NOW())')
                            ->execute([$username, $email, $hashed, $investor_id]);
                        header('Location: investor_portal.php?investor_id=' . $investor_id . '&success=' . urlencode('Portal login created (separate from admin).'));
                        exit;
                    }
                }
            } catch (Exception $e) {
                $error = 'Error saving portal login: ' . $e->getMessage();
            }
        }
    }
}

$page_heading = 'Investor Portal Setup';
include '../views/partials/header.php';

$all_properties = [];
$assigned = [];
$portal_user = null;

if ($pdo !== null) {
    try {
        $all_properties = $pdo->query('SELECT id, title, location FROM properties ORDER BY title ASC')->fetchAll();
        $stmt = $pdo->prepare('SELECT property_id, investment_amount FROM property_investors WHERE investor_id = ?');
        $stmt->execute([$investor_id]);
        foreach ($stmt->fetchAll() as $row) {
            $assigned[(int)$row['property_id']] = (float)$row['investment_amount'];
        }
        $portal_user = getInvestorPortalUser($pdo, $investor_id);
    } catch (PDOException $e) {
        $error = $error ?: ('Error loading data: ' . $e->getMessage());
    }
}

$suggested_portal_email = suggestInvestorPortalEmail($investor);
$portal_email_value = $portal_user['email'] ?? $suggested_portal_email;
$portal_username_value = $portal_user['username'] ?? ($investor['name'] . ' (Investor)');
?>

<div class="container-fluid px-4 pt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-user-shield me-2 text-success"></i>Investor Portal Setup</h4>
            <p class="text-muted mb-0"><?php echo htmlspecialchars($investor['name']); ?></p>
        </div>
        <a href="investors.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Back to Investors</a>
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

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-building me-2 text-primary"></i>Assigned Properties</h5>
                    <small class="text-muted">Investor will only see expenses and bookings for selected properties.</small>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php if (count($all_properties) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">Select</th>
                                            <th>Property</th>
                                            <th>Location</th>
                                            <th>Investment (Rs)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($all_properties as $property): ?>
                                            <?php $pid = (int)$property['id']; $checked = isset($assigned[$pid]); ?>
                                            <tr>
                                                <td class="ps-3">
                                                    <input type="checkbox" class="form-check-input" name="property_ids[]" value="<?php echo $pid; ?>" <?php echo $checked ? 'checked' : ''; ?>>
                                                </td>
                                                <td class="fw-semibold"><?php echo htmlspecialchars($property['title']); ?></td>
                                                <td><?php echo htmlspecialchars($property['location'] ?: 'N/A'); ?></td>
                                                <td style="max-width: 160px;">
                                                    <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="investment_amounts[<?php echo $pid; ?>]" value="<?php echo $checked ? number_format($assigned[$pid], 2, '.', '') : '0.00'; ?>">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <button type="submit" name="save_properties" class="btn btn-success mt-3">
                                <i class="fas fa-save me-2"></i>Save Properties
                            </button>
                        <?php else: ?>
                            <p class="text-muted mb-0">No properties found. Add properties first.</p>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-key me-2 text-warning"></i>Portal Login</h5>
                    <small class="text-muted">Investor can login and view expenses & bookings only.</small>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning py-2 small mb-3">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        Investor portal <strong>alag login</strong> banega. Admin / staff wali email mat use karein.
                    </div>
                    <?php if ($portal_user): ?>
                        <div class="alert alert-info py-2 small mb-3">
                            <i class="fas fa-info-circle me-1"></i> Portal login exists. Leave password blank to keep current password.
                        </div>
                    <?php endif; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Username</label>
                            <input type="text" name="username" class="form-control" required value="<?php echo htmlspecialchars($portal_username_value); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email (Login)</label>
                            <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($portal_email_value); ?>">
                            <small class="text-muted">Suggested: <?php echo htmlspecialchars($suggested_portal_email); ?></small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password <?php echo $portal_user ? '(optional)' : ''; ?></label>
                            <input type="password" name="password" class="form-control" <?php echo $portal_user ? '' : 'required'; ?> autocomplete="new-password">
                        </div>
                        <button type="submit" name="save_portal_login" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i><?php echo $portal_user ? 'Update Login' : 'Create Login'; ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../views/partials/footer.php'; ?>
