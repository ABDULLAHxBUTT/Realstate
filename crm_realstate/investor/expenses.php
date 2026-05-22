<?php
$page_heading = 'My Expenses';
include '../views/partials/header.php';

require_once __DIR__ . '/../includes/investor_helpers.php';

$investor_id = getInvestorIdFromSession();
$expenses = [];
$total_expenses = 0;
$filter_property = isset($_GET['property_id']) ? (int)$_GET['property_id'] : 0;
$properties = [];

if ($pdo !== null && $investor_id > 0) {
    try {
        $properties = getInvestorProperties($pdo, $investor_id);
        $property_ids = getInvestorPropertyIds($pdo, $investor_id);

        if (!empty($property_ids)) {
            list($ph, $params) = buildPropertyIdPlaceholders($property_ids);

            if ($filter_property > 0 && in_array($filter_property, $property_ids, true)) {
                $sql = "SELECT e.*, p.title AS property_title, v.name AS vendor_name, cat.name AS category_name
                    FROM expenses e
                    LEFT JOIN properties p ON e.property_id = p.id
                    LEFT JOIN vendors v ON e.vendor_id = v.id
                    LEFT JOIN expense_categories cat ON e.category_id = cat.id
                    WHERE e.property_id = ?
                    ORDER BY e.expense_date DESC, e.created_at DESC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$filter_property]);
            } else {
                $sql = "SELECT e.*, p.title AS property_title, v.name AS vendor_name, cat.name AS category_name
                    FROM expenses e
                    LEFT JOIN properties p ON e.property_id = p.id
                    LEFT JOIN vendors v ON e.vendor_id = v.id
                    LEFT JOIN expense_categories cat ON e.category_id = cat.id
                    WHERE e.property_id IN ($ph)
                    ORDER BY e.expense_date DESC, e.created_at DESC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            }
            $expenses = $stmt->fetchAll();

            foreach ($expenses as $e) {
                $total_expenses += (float)$e['amount'];
            }
        }
    } catch (PDOException $e) {
    }
}
?>

<div class="container-fluid px-4 pt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-file-invoice-dollar me-2 text-danger"></i>Property Expenses</h4>
            <p class="text-muted mb-0">Expenses for your invested properties only.</p>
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

    <div class="card shadow-sm border-0 mb-4" style="background: linear-gradient(45deg, #ef4444, #b91c1c); color: white;">
        <div class="card-body py-3">
            <div class="d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Total Expenses</span>
                <span class="fs-4 fw-bold">Rs <?php echo number_format($total_expenses, 2); ?></span>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold">Expense List (<?php echo count($expenses); ?>)</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Date</th>
                        <th>Property</th>
                        <th>Category</th>
                        <th>Vendor</th>
                        <th>Description</th>
                        <th class="text-end pe-4">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($expenses) > 0): ?>
                        <?php foreach ($expenses as $e): ?>
                            <tr>
                                <td class="ps-4"><?php echo date('d M Y', strtotime($e['expense_date'])); ?></td>
                                <td><?php echo htmlspecialchars($e['property_title'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($e['category_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($e['vendor_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($e['description'] ?? '-'); ?></td>
                                <td class="text-end pe-4 fw-bold text-danger">Rs <?php echo number_format($e['amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No expenses found for your properties.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../views/partials/footer.php'; ?>
