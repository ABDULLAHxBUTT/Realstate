<?php
$page_heading = 'All Flats / Units';
include '../views/partials/header.php';

// Handle Status Update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
    $flat_id = $_POST['flat_id'];
    $status = trim($_POST['status']);
    if ($pdo !== null) {
        try {
            $stmt = $pdo->prepare("UPDATE property_units SET status = ? WHERE id = ?");
            $stmt->execute([$status, $flat_id]);
            $success = "Status updated successfully!";
        } catch (PDOException $e) {
            $error = "Error updating status: " . $e->getMessage();
        }
    }
}

// Get filter values
$filter_property = isset($_GET['property_id']) ? intval($_GET['property_id']) : 0;
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$filter_type = isset($_GET['unit_type']) ? trim($_GET['unit_type']) : '';

// Fetch all properties for filter
$properties = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->query("SELECT id, title, project_name FROM properties ORDER BY title");
        $properties = $stmt->fetchAll();
    } catch (PDOException $e) {}
}

// Build query - INNER JOIN to only show flats with existing properties
$sql = "SELECT pu.*, p.title as property_name, p.project_name FROM property_units pu INNER JOIN properties p ON pu.property_id = p.id WHERE 1=1";
$params = [];

if ($filter_property > 0) {
    $sql .= " AND pu.property_id = ?";
    $params[] = $filter_property;
}
if (!empty($filter_status)) {
    $sql .= " AND pu.status = ?";
    $params[] = $filter_status;
}
if (!empty($filter_type)) {
    $sql .= " AND pu.unit_type = ?";
    $params[] = $filter_type;
}

$sql .= " ORDER BY p.title, pu.unit_number";

// Fetch filtered flats
$flats = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $flats = $stmt->fetchAll();
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}

// Helper to get status badge class
function getStatusClass($status) {
    switch($status) {
        case 'Available': return 'bg-success';
        case 'Sold': return 'bg-secondary';
        case 'Reserved': return 'bg-warning text-dark';
        default: return 'bg-primary';
    }
}

// Calculate stats
$count_available = 0;
$count_reserved = 0;
$count_sold = 0;
foreach ($flats as $f) {
    if ($f['status'] === 'Available') $count_available++;
    elseif ($f['status'] === 'Reserved') $count_reserved++;
    elseif ($f['status'] === 'Sold') $count_sold++;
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
    .status-available { color: #10b981; }
    .status-reserved { color: #f59e0b; }
    .status-sold { color: #3b82f6; }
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

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-door-open"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo count($flats); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Total Flats</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #10b981 0%, #34d399 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo $count_available; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Available</small>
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
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo $count_reserved; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Reserved</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="stat-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo $count_sold; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Sold</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <form action="" method="GET">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Property</label>
                    <select name="property_id" class="form-select select2-search">
                        <option value="">All Properties</option>
                        <?php foreach ($properties as $prop): ?>
                            <option value="<?php echo $prop['id']; ?>" <?php echo $filter_property == $prop['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($prop['title'] ?: $prop['project_name'] ?: 'Property ' . $prop['id']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select select2-search">
                        <option value="">All Statuses</option>
                        <option value="Available" <?php echo $filter_status === 'Available' ? 'selected' : ''; ?>>Available</option>
                        <option value="Sold" <?php echo $filter_status === 'Sold' ? 'selected' : ''; ?>>Sold</option>
                        <option value="Reserved" <?php echo $filter_status === 'Reserved' ? 'selected' : ''; ?>>Reserved</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Unit Type</label>
                    <select name="unit_type" class="form-select select2-search">
                        <option value="">All Types</option>
                        <option value="Studio" <?php echo $filter_type === 'Studio' ? 'selected' : ''; ?>>Studio</option>
                        <option value="1-Bed" <?php echo $filter_type === '1-Bed' ? 'selected' : ''; ?>>1-Bed</option>
                        <option value="2-Bed DD" <?php echo $filter_type === '2-Bed DD' ? 'selected' : ''; ?>>2-Bed DD</option>
                        <option value="3-Bed DD" <?php echo $filter_type === '3-Bed DD' ? 'selected' : ''; ?>>3-Bed DD</option>
                        <option value="4-Bed" <?php echo $filter_type === '4-Bed' ? 'selected' : ''; ?>>4-Bed</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-dark me-2 w-50">
                        <i class="fas fa-filter"></i> Apply
                    </button>
                    <a href="all_flats.php" class="btn btn-outline-secondary w-50">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Flats Table -->
    <div class="table-container mb-4">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold"><i class="fas fa-door-open me-2 text-primary"></i>All Flats / Units (<?php echo count($flats); ?>)</h5>
        </div>
        <div class="table-responsive">
            <table class="table custom-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Property</th>
                        <th>Unit #</th>
                        <th>Type</th>
                        <th>Area</th>
                        <th>Price Range</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($flats) > 0): ?>
                        <?php foreach ($flats as $flat): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-dark">
                                    <?php echo htmlspecialchars($flat['property_name'] ?: 'N/A'); ?>
                                </td>
                                <td class="fw-semibold"><?php echo htmlspecialchars($flat['unit_number']); ?></td>
                                <td><span class="badge bg-primary"><?php echo htmlspecialchars($flat['unit_type']); ?></span></td>
                                <td><?php echo htmlspecialchars($flat['covered_area'] ?: 'N/A'); ?> Sq. Ft</td>
                                <td>
                                    <?php if (!empty($flat['min_price']) && !empty($flat['max_price'])): ?>
                                        <span class="fw-bold text-success">Rs <?php echo number_format($flat['min_price'], 2); ?> - Rs <?php echo number_format($flat['max_price'], 2); ?></span>
                                    <?php elseif (!empty($flat['min_price'])): ?>
                                        <span class="fw-bold text-info">Rs <?php echo number_format($flat['min_price'], 2); ?>+</span>
                                    <?php elseif (!empty($flat['max_price'])): ?>
                                        <span class="fw-bold text-warning">Up to Rs <?php echo number_format($flat['max_price'], 2); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $status_class = 'status-available';
                                    if ($flat['status'] === 'Reserved') $status_class = 'status-reserved';
                                    elseif ($flat['status'] === 'Sold') $status_class = 'status-sold';
                                    ?>
                                    <span class="fw-bold <?php echo $status_class; ?>">
                                        <i class="fas fa-circle me-1" style="font-size: 10px;"></i>
                                        <?php echo htmlspecialchars($flat['status']); ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <form action="" method="POST" class="d-flex align-items-center gap-2 justify-content-end">
                                        <input type="hidden" name="flat_id" value="<?php echo $flat['id']; ?>">
                                        <select name="status" class="form-select form-select-sm" style="width: auto;">
                                            <option value="Available" <?php echo $flat['status'] === 'Available' ? 'selected' : ''; ?>>Available</option>
                                            <option value="Reserved" <?php echo $flat['status'] === 'Reserved' ? 'selected' : ''; ?>>Reserved</option>
                                            <option value="Sold" <?php echo $flat['status'] === 'Sold' ? 'selected' : ''; ?>>Sold</option>
                                        </select>
                                        <button type="submit" name="update_status" class="btn btn-sm btn-primary">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="py-4">
                                    <i class="fas fa-door-open fa-3x text-light mb-3"></i>
                                    <p class="text-muted h6">No flats found for the selected filters.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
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
</script>

<?php include '../views/partials/footer.php'; ?>
