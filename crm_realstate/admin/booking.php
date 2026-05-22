<?php
require_once __DIR__ . '/includes/booking_accounting.php';
require '../config.php';

ensureBookingInstallmentsTable($pdo);

$success = isset($_GET['success']) ? trim($_GET['success']) : '';
if ($success === '1') {
    $success = 'Booking created successfully!';
}
if (isset($_GET['deleted'])) {
    $success = 'Booking deleted successfully. Accounting reversed and flat is available again.';
}
$error = isset($_GET['error']) ? trim($_GET['error']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_booking'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    if ($booking_id <= 0) {
        header('Location: booking.php?error=' . urlencode('Invalid booking.'));
        exit;
    }
    if ($pdo === null) {
        header('Location: booking.php?error=' . urlencode('Database connection not available.'));
        exit;
    }
    $pdo_acc = getAccountingDB();
    if ($pdo_acc === null) {
        header('Location: booking.php?error=' . urlencode('Accounting database available nahi.'));
        exit;
    }
    try {
        $pdo->beginTransaction();
        deleteBookingFully($pdo, $pdo_acc, $booking_id);
        $pdo->commit();
        header('Location: booking.php?deleted=1');
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header('Location: booking.php?error=' . urlencode(friendlyDeleteError($e, 'booking')));
        exit;
    }
}

$page_heading = 'Bookings';
include '../views/partials/header.php';

$bookings = [];

// Get filter values
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';

if ($pdo !== null) {
    try {
        // Build query with search
        $sql = "SELECT b.*, c.name AS customer_name, p.title AS property_name, pu.unit_number, pu.unit_type
            FROM bookings b
            LEFT JOIN customers c ON b.customer_id = c.id
            LEFT JOIN properties p ON b.property_id = p.id
            LEFT JOIN property_units pu ON b.flat_id = pu.id
            WHERE 1=1";
        $params = [];
        
        if (!empty($search_query)) {
            $sql .= " AND (c.name LIKE ? OR p.title LIKE ? OR pu.unit_number LIKE ?)";
            $params[] = "%$search_query%";
            $params[] = "%$search_query%";
            $params[] = "%$search_query%";
        }
        
        if (!empty($filter_status)) {
            $sql .= " AND b.status = ?";
            $params[] = $filter_status;
        }
        
        $sql .= " ORDER BY b.booking_date DESC, b.id DESC";
        
        $bookings_stmt = $pdo->prepare($sql);
        $bookings_stmt->execute($params);
        $bookings = $bookings_stmt->fetchAll();
    } catch (PDOException $e) {
        $error = 'Error fetching bookings: ' . $e->getMessage();
    }
}

// Calculate stats
$total_bookings = count($bookings);
$total_revenue = 0;
$count_booked = 0;
$count_completed = 0;
foreach ($bookings as $b) {
    $total_revenue += $b['total_selling_price'] ?? 0;
    if ($b['status'] === 'Booked') $count_booked++;
    if ($b['status'] === 'Completed') $count_completed++;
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
        <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Quick Stats -->
    <div class="row g-3 mb-4">
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-file-contract"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo $total_bookings; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Total Bookings</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #10b981 0%, #34d399 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.9rem;">Rs <?php echo number_format($total_revenue, 0); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Total Revenue</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo $count_booked; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Active Bookings</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo $count_completed; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Completed</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <form method="GET" id="filterForm">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Search Bookings</label>
                    <input type="text" name="search" class="form-control" placeholder="Search by customer, property, or flat..." value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="Booked" <?php echo $filter_status === 'Booked' ? 'selected' : ''; ?>>Booked</option>
                        <option value="Completed" <?php echo $filter_status === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="Cancelled" <?php echo $filter_status === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-dark me-2 w-50">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="booking.php" class="btn btn-outline-secondary w-50">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0"><i class="fas fa-file-contract me-2 text-primary"></i>Bookings & Allotments</h4>
        <a href="new_booking.php" class="btn text-white shadow-sm px-4 py-2 fw-bold" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);">
            <i class="fas fa-plus me-2"></i>New Booking
        </a>
    </div>

    <div class="table-container">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold">All Bookings (<?php echo count($bookings); ?>)</h5>
        </div>
        <div class="table-responsive">
            <table class="table custom-table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th class="ps-4">Customer</th>
                        <th>Property</th>
                        <th>Flat</th>
                        <th>Total Price</th>
                        <th>Down Payment</th>
                        <th>Remaining</th>
                        <th>Monthly</th>
                        <th>Status</th>
                        <th>Booking Date</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($bookings) > 0): ?>
                        <?php foreach ($bookings as $b): ?>
                            <?php
                            $status_class = 'bg-secondary';
                            if ($b['status'] === 'Booked') {
                                $status_class = 'bg-success';
                            } elseif ($b['status'] === 'Cancelled') {
                                $status_class = 'bg-danger';
                            } elseif ($b['status'] === 'Completed') {
                                $status_class = 'bg-info text-dark';
                            }
                            $can_pay = $b['status'] === 'Booked' && (float)$b['remaining_balance'] > 0;
                            ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?php echo htmlspecialchars($b['customer_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($b['property_name'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="badge bg-primary">
                                        <?php echo htmlspecialchars($b['unit_number'] ?? 'N/A'); ?>
                                        <?php if (!empty($b['unit_type'])): ?>(<?php echo htmlspecialchars($b['unit_type']); ?>)<?php endif; ?>
                                    </span>
                                </td>
                                <td>Rs <?php echo number_format($b['total_selling_price'], 2); ?></td>
                                <td>Rs <?php echo number_format($b['down_payment_amount'], 2); ?> <small class="text-muted">(<?php echo $b['down_payment_percent']; ?>%)</small></td>
                                <td class="fw-bold text-danger">Rs <?php echo number_format($b['remaining_balance'], 2); ?></td>
                                <td class="text-primary fw-semibold">Rs <?php echo number_format($b['monthly_installment'], 2); ?></td>
                                <td><span class="badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($b['status']); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($b['booking_date'])); ?></td>
                                <td class="text-end pe-4">
                                    <div class="btn-group" role="group">
                                    <?php if ($b['status'] !== 'Cancelled'): ?>
                                        <a href="receive_installment.php?booking_id=<?php echo (int)$b['id']; ?>" class="btn btn-sm <?php echo $can_pay ? 'btn-success' : 'btn-outline-primary'; ?>">
                                            <i class="fas fa-<?php echo $can_pay ? 'money-bill-wave' : 'list'; ?> me-1"></i>
                                            <?php echo $can_pay ? 'Receive' : 'Manage'; ?>
                                        </a>
                                    <?php endif; ?>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Kya aap is booking ko delete karna chahte hain? Saari installments aur accounting entries reverse ho jayengi. Flat dubara Available ho jayega.');">
                                            <input type="hidden" name="booking_id" value="<?php echo (int)$b['id']; ?>">
                                            <button type="submit" name="delete_booking" class="btn btn-sm btn-outline-danger" title="Delete booking">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <i class="fas fa-file-contract fa-3x text-light mb-3 d-block"></i>
                                <p class="text-muted h6 mb-3">No bookings yet.</p>
                                <a href="new_booking.php" class="btn btn-primary btn-sm">Create First Booking</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../views/partials/footer.php'; ?>
