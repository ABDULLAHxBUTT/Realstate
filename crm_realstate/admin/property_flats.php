<?php
$page_heading = 'Property Flats / Units';
include '../views/partials/header.php';

// Get property ID from URL
$property_id = isset($_GET['property_id']) ? intval($_GET['property_id']) : 0;

if ($property_id === 0) {
    header('Location: properties.php');
    exit;
}

$success = '';
$error = '';

// Fetch property details
$property = null;
if ($pdo !== null) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ? LIMIT 1");
        $stmt->execute([$property_id]);
        $property = $stmt->fetch();
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

if (!$property) {
    header('Location: properties.php');
    exit;
}

// Handle Edit Flat/Unit
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_flat'])) {
    $flat_id = $_POST['flat_id'];
    $unit_number = trim($_POST['unit_number']);
    $unit_type = trim($_POST['unit_type']);
    $covered_area = trim($_POST['covered_area']);
    $min_price = !empty($_POST['min_price']) ? floatval($_POST['min_price']) : null;
    $max_price = !empty($_POST['max_price']) ? floatval($_POST['max_price']) : null;
    $status = trim($_POST['status'] ?? 'Available');

    if (empty($unit_number) || empty($unit_type)) {
        $error = "Please fill in Unit Number and Unit Type!";
    } else {
        if ($pdo !== null) {
            try {
                $stmt = $pdo->prepare("UPDATE property_units SET unit_number = ?, unit_type = ?, covered_area = ?, min_price = ?, max_price = ?, status = ? WHERE id = ?");
                $stmt->execute([$unit_number, $unit_type, $covered_area, $min_price, $max_price, $status, $flat_id]);
                $success = "Flat/Unit updated successfully!";
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Database connection not available!";
        }
    }
}

// Handle Delete Flat/Unit
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_flat'])) {
    $flat_id = $_POST['flat_id'];
    if ($pdo !== null) {
        $blockers = flatDeleteBlockers($pdo, (int)$flat_id);
        if (!empty($blockers)) {
            $error = formatDeleteBlockers($blockers, 'flat');
        } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM property_units WHERE id = ?");
            $stmt->execute([$flat_id]);
            $success = "Flat/Unit deleted successfully!";
        } catch (PDOException $e) {
            $error = friendlyDeleteError($e, 'flat');
        }
        }
    } else {
        $error = "Database connection not available!";
    }
}

// Get filter values
$filter_type = isset($_GET['type']) ? trim($_GET['type']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';

// Fetch all flats/units for this property with filters
$flats = [];
$all_unit_types = [];
if ($pdo !== null) {
    try {
        // Get distinct unit types for filter
        $type_stmt = $pdo->prepare("SELECT DISTINCT unit_type FROM property_units WHERE property_id = ? AND unit_type IS NOT NULL AND unit_type != '' ORDER BY unit_type");
        $type_stmt->execute([$property_id]);
        $all_unit_types = $type_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Build query with filters
        $sql = "SELECT * FROM property_units WHERE property_id = ?";
        $params = [$property_id];
        
        if (!empty($filter_type)) {
            $sql .= " AND unit_type = ?";
            $params[] = $filter_type;
        }
        
        if (!empty($filter_status)) {
            $sql .= " AND status = ?";
            $params[] = $filter_status;
        }
        
        $sql .= " ORDER BY unit_number ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $flats = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = "Error fetching flats: " . $e->getMessage();
    }
}

// Calculate quick stats
$available_count = 0;
$reserved_count = 0;
$sold_count = 0;
foreach ($flats as $flat) {
    $status = $flat['status'] ?? 'Available';
    if ($status === 'Available') $available_count++;
    elseif ($status === 'Reserved') $reserved_count++;
    elseif ($status === 'Sold') $sold_count++;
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
    .status-available { color: #11998e; }
    .status-reserved { color: #f5576c; }
    .status-sold { color: #434343; }
</style>

<div class="container-fluid px-4 pt-4">
    <!-- Back Button -->
    <div class="mb-4">
        <a href="properties.php" class="btn btn-outline-dark">
            <i class="fas fa-arrow-left me-2"></i>Back to Properties
        </a>
    </div>

    <!-- Quick Stats -->
    <div class="row g-3 mb-4">
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #a855f7 0%, #7c3aed 100%);">
                <div class="card-body d-flex align-items-center flex-column p-1">
                    <div class="stat-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 0.7rem;"><?php echo htmlspecialchars(substr($property['title'], 0, 10)); ?><?php echo strlen($property['title']) > 10 ? '...' : ''; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Property</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-2">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #10b981 0%, #34d399 100%);">
                <div class="card-body d-flex align-items-center flex-column p-1">
                    <div class="stat-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.1rem;"><?php echo $available_count; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Available</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-2">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);">
                <div class="card-body d-flex align-items-center flex-column p-1">
                    <div class="stat-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.1rem;"><?php echo $reserved_count; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Reserved</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-2">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);">
                <div class="card-body d-flex align-items-center flex-column p-1">
                    <div class="stat-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.1rem;"><?php echo $sold_count; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Sold</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-3">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);">
                <div class="card-body d-flex align-items-center flex-column p-1">
                    <div class="stat-icon mb-1" style="width: 35px; height: 35px; font-size: 14px;">
                        <i class="fas fa-door-open"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.1rem;"><?php echo count($flats); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.5rem;">Total Flats</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <form method="GET" id="filterForm">
            <input type="hidden" name="property_id" value="<?php echo $property_id; ?>">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Filter by Unit Type</label>
                    <select name="type" class="form-select select2-search">
                        <option value="">All Types</option>
                        <?php foreach ($all_unit_types as $type): ?>
                        <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $filter_type === $type ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($type); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Filter by Status</label>
                    <select name="status" class="form-select select2-search">
                        <option value="">All Status</option>
                        <option value="Available" <?php echo $filter_status === 'Available' ? 'selected' : ''; ?>>Available</option>
                        <option value="Reserved" <?php echo $filter_status === 'Reserved' ? 'selected' : ''; ?>>Reserved</option>
                        <option value="Sold" <?php echo $filter_status === 'Sold' ? 'selected' : ''; ?>>Sold</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-dark me-2 w-50">
                        <i class="fas fa-filter me-2"></i>Apply
                    </button>
                    <a href="property_flats.php?property_id=<?php echo $property_id; ?>" class="btn btn-outline-secondary w-50">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </div>
        </form>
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

    <!-- Flats Table -->
    <div class="table-container mb-4">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="mb-0 fw-bold"><i class="fas fa-door-open me-2 text-primary"></i>Flats / Units List (<?php echo count($flats); ?>)</h5>
        </div>
        <div class="table-responsive">
            <table class="table custom-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Unit / Flat Number</th>
                        <th>Unit Type</th>
                        <th>Covered Area</th>
                        <th>Price Range</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($flats) > 0): ?>
                        <?php foreach ($flats as $flat): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($flat['unit_number']); ?></div>
                            </td>
                            <td><span class="badge bg-primary"><?php echo htmlspecialchars($flat['unit_type']); ?></span></td>
                            <td><?php echo htmlspecialchars($flat['covered_area'] ?: 'N/A'); ?> Sq. Ft</td>
                            <td>
                                <?php if (!empty($flat['min_price']) && !empty($flat['max_price'])): ?>
                                    <span class="fw-bold text-success">
                                        Rs <?php echo number_format($flat['min_price'], 2); ?> - Rs <?php echo number_format($flat['max_price'], 2); ?>
                                    </span>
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
                                $status = $flat['status'] ?? 'Available';
                                if ($status === 'Reserved') $status_class = 'status-reserved';
                                elseif ($status === 'Sold') $status_class = 'status-sold';
                                ?>
                                <span class="fw-bold <?php echo $status_class; ?>">
                                    <i class="fas fa-circle me-1" style="font-size: 10px;"></i>
                                    <?php echo htmlspecialchars($status); ?>
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="openEditFlatModal(<?php echo $flat['id']; ?>, '<?php echo htmlspecialchars($flat['unit_number']); ?>', '<?php echo htmlspecialchars($flat['unit_type']); ?>', '<?php echo htmlspecialchars($flat['covered_area'] ?? ''); ?>', '<?php echo htmlspecialchars($flat['min_price'] ?? ''); ?>', '<?php echo htmlspecialchars($flat['max_price'] ?? ''); ?>', '<?php echo htmlspecialchars($flat['status'] ?? 'Available'); ?>')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form action="" method="POST" class="d-inline ms-1" onsubmit="return confirm('Are you sure you want to delete this flat?');">
                                        <input type="hidden" name="flat_id" value="<?php echo $flat['id']; ?>">
                                        <button type="submit" name="delete_flat" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="py-4">
                                    <i class="fas fa-door-open fa-3x text-light mb-3"></i>
                                    <p class="text-muted h6">No flats/units added yet.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Flat Modal -->
<div class="modal fade" id="editFlatModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%); color: white;">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Edit Flat / Unit</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="flat_id" id="edit_flat_id">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Unit / Flat Number *</label>
                        <input type="text" name="unit_number" id="edit_unit_number" class="form-control" placeholder="e.g., 101 or G-A" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Unit Type *</label>
                        <select name="unit_type" id="edit_unit_type" class="form-select" required>
                            <option value="">Select Type</option>
                            <option value="Studio">Studio</option>
                            <option value="1-Bed">1-Bed</option>
                            <option value="2-Bed DD">2-Bed DD</option>
                            <option value="3-Bed DD">3-Bed DD</option>
                            <option value="4-Bed">4-Bed</option>
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Covered Area</label>
                            <input type="number" name="covered_area" id="edit_covered_area" class="form-control" placeholder="1250">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Min Price (Rs)</label>
                            <input type="number" name="min_price" id="edit_min_price" class="form-control" placeholder="100000" step="0.01">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Max Price (Rs)</label>
                            <input type="number" name="max_price" id="edit_max_price" class="form-control" placeholder="150000" step="0.01">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" id="edit_status" class="form-select">
                                <option value="Available">Available</option>
                                <option value="Reserved">Reserved</option>
                                <option value="Sold">Sold</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_flat" class="btn text-white" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%);">
                        <i class="fas fa-save"></i> Update Flat
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let editFlatModal;
document.addEventListener('DOMContentLoaded', function() {
    editFlatModal = new bootstrap.Modal(document.getElementById('editFlatModal'));
    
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

function openEditFlatModal(flatId, unitNumber, unitType, coveredArea, minPrice, maxPrice, status) {
    document.getElementById('edit_flat_id').value = flatId;
    document.getElementById('edit_unit_number').value = unitNumber;
    document.getElementById('edit_unit_type').value = unitType;
    document.getElementById('edit_covered_area').value = coveredArea;
    document.getElementById('edit_min_price').value = minPrice;
    document.getElementById('edit_max_price').value = maxPrice;
    document.getElementById('edit_status').value = status || 'Available';
    editFlatModal.show();
}
</script>

<?php include '../views/partials/footer.php'; ?>
