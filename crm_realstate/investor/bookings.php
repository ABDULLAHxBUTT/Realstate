<?php
$page_heading = 'My Bookings';
include '../views/partials/header.php';

require_once __DIR__ . '/../includes/investor_helpers.php';

$investor_id = getInvestorIdFromSession();
$bookings = [];
$filter_property = isset($_GET['property_id']) ? (int)$_GET['property_id'] : 0;
$properties = [];

if ($pdo !== null && $investor_id > 0) {
    try {
        $properties = getInvestorProperties($pdo, $investor_id);
        $property_ids = getInvestorPropertyIds($pdo, $investor_id);

        if (!empty($property_ids)) {
            list($ph, $params) = buildPropertyIdPlaceholders($property_ids);

            if ($filter_property > 0 && in_array($filter_property, $property_ids, true)) {
                $sql = "SELECT b.*, c.name AS customer_name, p.title AS property_name, pu.unit_number, pu.unit_type
                    FROM bookings b
                    LEFT JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN properties p ON b.property_id = p.id
                    LEFT JOIN property_units pu ON b.flat_id = pu.id
                    WHERE b.property_id = ?
                    ORDER BY b.booking_date DESC, b.id DESC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$filter_property]);
            } else {
                $sql = "SELECT b.*, c.name AS customer_name, p.title AS property_name, pu.unit_number, pu.unit_type
                    FROM bookings b
                    LEFT JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN properties p ON b.property_id = p.id
                    LEFT JOIN property_units pu ON b.flat_id = pu.id
                    WHERE b.property_id IN ($ph)
                    ORDER BY b.booking_date DESC, b.id DESC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            }
            $bookings = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
    }
}
?>

<div class="container-fluid px-4 pt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-file-contract me-2 text-primary"></i>Property Bookings</h4>
            <p class="text-muted mb-0">Bookings for your invested properties only (read-only).</p>
        </div>
        <?php if (count($properties) > 1): ?>
            <form method="GET" class="d-flex align-items-center gap-2">
                <select name="property_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0">All Properties</option>
                    <?php foreach ($properties as $p): ?>
                        <option value="<?php echo (int)$p['id']; ?>" <?php echo $filter_property === (int)$p['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($p['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php endif; ?>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold">All Bookings (<?php echo count($bookings); ?>)</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Customer</th>
                        <th>Property</th>
                        <th>Flat</th>
                        <th>Total Price</th>
                        <th>Down Payment</th>
                        <th>Remaining</th>
                        <th>Monthly</th>
                        <th>Status</th>
                        <th class="pe-4">Booking Date</th>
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
                                $status_class = 'bg-info';
                            }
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
                                <td class="pe-4"><?php echo date('d M Y', strtotime($b['booking_date'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">No bookings found for your properties.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../views/partials/footer.php'; ?>
