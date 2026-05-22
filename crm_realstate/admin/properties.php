<?php
$page_heading = 'Property Management';
include '../views/partials/header.php';

// Function to get accounting database connection (uses main CRM DB)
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

// Handle Add Property
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_property'])) {
    $title = trim($_POST['title']);
    $location = trim($_POST['location']);

    if (empty($title)) {
        $error = "Please fill in property name!";
    } else {
        if ($pdo !== null) {
            try {
                $stmt = $pdo->prepare("INSERT INTO properties (title, location, status, type, price_min, price_max) VALUES (?, ?, 'Available', 'Land', 0, 0)");
                $stmt->execute([$title, $location]);
                
                // Now create property account in Accounting database (ASSET)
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
                        
                        // Step 3: Calculate next id and code for ASSET accounts
                        $next_id = 1;
                        $next_code = 1001;
                        if (!empty($accounts)) {
                            $next_id = max(array_column($accounts, 'id')) + 1;
                            $asset_accounts = array_filter($accounts, function($a) { 
                                return strtolower($a['type'] ?? '') === 'asset'; 
                            });
                            if (!empty($asset_accounts)) {
                                $codes = array_map(function($a) { return intval($a['code']); }, $asset_accounts);
                                $next_code = max($codes) + 1;
                            }
                        }
                        
                        // Step 4: Create new account object (ASSET - Property)
                        $new_account = [
                            'id' => $next_id,
                            'name' => $title,
                            'code' => (string)$next_code,
                            'type' => 'asset',
                            'displaySubcategory' => 'Property',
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
                                                                   VALUES (?, ?, ?, 'asset', 'Property', 0.00) 
                                                                   ON DUPLICATE KEY UPDATE 
                                                                   name = VALUES(name), 
                                                                   code = VALUES(code), 
                                                                   type = VALUES(type), 
                                                                   displaySubcategory = VALUES(displaySubcategory), 
                                                                   balance = VALUES(balance)");
                        $stmt_insert_acc->execute([$next_id, $title, $next_code]);
                        
                        $success = "Property added successfully! Account created in Accounting!";
                    } catch (Exception $e) {
                        $success = "Property added successfully! (Account creation failed: " . $e->getMessage() . ")";
                    }
                } else {
                    $success = "Property added successfully! (Accounting DB not available)";
                }
                
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Database connection not available!";
        }
    }
}

// Handle Bulk Add Flats/Units
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_flats_bulk'])) {
    $property_id = $_POST['property_id'];
    
    if (isset($_POST['units']) && is_array($_POST['units'])) {
        $count = 0;
        foreach ($_POST['units'] as $unit) {
            $unit_number = trim($unit['unit_number']);
            $unit_type = trim($unit['unit_type']);
            $covered_area = trim($unit['covered_area']);
            $min_price = !empty($unit['min_price']) ? floatval($unit['min_price']) : null;
            $max_price = !empty($unit['max_price']) ? floatval($unit['max_price']) : null;
            $status = trim($unit['status'] ?? 'Available');
            
            if (!empty($unit_number) && !empty($unit_type)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO property_units (property_id, unit_number, unit_type, covered_area, min_price, max_price, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$property_id, $unit_number, $unit_type, $covered_area, $min_price, $max_price, $status]);
                    $count++;
                } catch (PDOException $e) {
                    // Continue with other units
                }
            }
        }
        if ($count > 0) {
            $success = $count . " Flat(s)/Unit(s) added successfully!";
        } else {
            $error = "Please fill in at least one flat!";
        }
    } else {
        $error = "No flats data received!";
    }
}

// Handle Edit Property
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_property'])) {
    $property_id = $_POST['property_id'];
    $title = trim($_POST['title']);
    $location = trim($_POST['location']);

    if (empty($title)) {
        $error = "Please fill in property name!";
    } else {
        if ($pdo !== null) {
            try {
                // Get old title
                $old_title_stmt = $pdo->prepare("SELECT title FROM properties WHERE id = ? LIMIT 1");
                $old_title_stmt->execute([$property_id]);
                $old_property = $old_title_stmt->fetch();
                $old_title = $old_property['title'] ?? '';
                
                // Update property in CRM database
                $stmt = $pdo->prepare("UPDATE properties SET title = ?, location = ? WHERE id = ?");
                $stmt->execute([$title, $location, $property_id]);
                
                // Update property name in Accounting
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
                            if (($acc['displaySubcategory'] ?? '') === 'Property' && ($acc['name'] ?? '') === $old_title) {
                                $acc['name'] = $title;
                            }
                        }
                        
                        // Step 3: Save to kv_store
                        $value = json_encode($accounts);
                        $stmt_kv = $pdo_acc->prepare("INSERT INTO kv_store (k, v) VALUES ('accounts', ?) ON DUPLICATE KEY UPDATE v = VALUES(v)");
                        $stmt_kv->execute([$value]);
                        
                        // Step 4: Update accounts_acc
                        $stmt_update_acc = $pdo_acc->prepare("UPDATE accounts_acc SET name = ? WHERE displaySubcategory = 'Property' AND name = ?");
                        $stmt_update_acc->execute([$title, $old_title]);
                        
                    } catch (Exception $e) {
                        // Ignore accounting errors
                    }
                }
                
                $success = "Property updated successfully!";
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Database connection not available!";
        }
    }
}

// Handle Delete Property
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_property'])) {
    $property_id = $_POST['property_id'];
    
    // First get the property title before deleting
    $property_title = '';
    if ($pdo !== null) {
        try {
            $stmt_get = $pdo->prepare("SELECT title FROM properties WHERE id = ? LIMIT 1");
            $stmt_get->execute([$property_id]);
            $property = $stmt_get->fetch();
            $property_title = $property['title'] ?? '';
        } catch (PDOException $e) {}
    }
    
    // Delete from CRM database
    if ($pdo !== null) {
        $blockers = propertyDeleteBlockers($pdo, (int)$property_id);
        if (!empty($blockers)) {
            $error = formatDeleteBlockers($blockers, 'property');
        } else {
        try {
            $pdo->beginTransaction();

            // Investor links — property delete par khud hat jayen
            try {
                $pdo->prepare('DELETE FROM property_investors WHERE property_id = ?')->execute([(int)$property_id]);
            } catch (PDOException $e) {
            }

            $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ?");
            $stmt->execute([$property_id]);
            
            // Now delete from Accounting database
            if (!empty($property_title)) {
                $pdo_acc = getAccountingDB();
                if ($pdo_acc !== null) {
                    try {
                        // Step 1: Load existing accounts
                        $stmt_acc = $pdo_acc->query("SELECT id, name, code, type, displaySubcategory, balance FROM accounts_acc ORDER BY code");
                        $rows = $stmt_acc->fetchAll(PDO::FETCH_ASSOC);
                        $accounts = [];
                        $deleted_id = null;
                        foreach ($rows as $row) {
                            if (($row['displaySubcategory'] ?? '') === 'Property' && ($row['name'] ?? '') === $property_title) {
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
            
            $success = "Property deleted successfully!";
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = friendlyDeleteError($e, 'property');
        }
        }
    } else {
        $error = "Database connection not available!";
    }
}

// Get filter values
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_location = isset($_GET['location']) ? trim($_GET['location']) : '';

// Fetch Properties
$properties = [];
$locations = [];
$all_properties = [];
if ($pdo !== null) {
    try {
        // Get all properties for filter
        $prop_stmt = $pdo->query("SELECT id, title FROM properties ORDER BY title");
        $all_properties = $prop_stmt->fetchAll();
        
        // Get all unique locations for filter
        $loc_stmt = $pdo->query("SELECT DISTINCT location FROM properties WHERE location IS NOT NULL AND location != '' ORDER BY location");
        $locations = $loc_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Build query with filters
        $sql = "SELECT p.*, 
                COALESCE((SELECT SUM(e.amount) FROM expenses e WHERE e.property_id = p.id), 0) AS total_expenses, 
                COALESCE((SELECT COUNT(u.id) FROM property_units u WHERE u.property_id = p.id), 0) AS total_flats 
                FROM properties p 
                WHERE 1=1";
        $params = [];
        
        if (!empty($search_query)) {
            $sql .= " AND (p.title LIKE ? OR p.location LIKE ?)";
            $params[] = "%$search_query%";
            $params[] = "%$search_query%";
        }
        
        if (!empty($filter_location)) {
            $sql .= " AND p.location = ?";
            $params[] = $filter_location;
        }
        
        $sql .= " ORDER BY p.created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $properties = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = "Error fetching properties: " . $e->getMessage();
    }
}
?>

<style>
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
    .filter-section {
        background: white;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        margin-bottom: 24px;
    }
    .quick-stats-card {
        border-radius: 20px;
        border: none;
        overflow: hidden;
        position: relative;
    }
    .quick-stats-card::after {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100px;
        height: 100%;
        background: linear-gradient(90deg, transparent 0%, rgba(255,255,255,0.1) 100%);
    }
    .prop-icon {
        width: 60px;
        height: 60px;
        background: rgba(255,255,255,0.2);
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: white;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }
</style>

<div class="container-fluid px-4 pt-4">
    <!-- Quick Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="prop-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-home"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;"><?php echo count($properties); ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Total Properties</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6">
            <div class="card quick-stats-card shadow-sm h-100" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                <div class="card-body d-flex align-items-center flex-column p-2">
                    <div class="prop-icon mb-1" style="width: 40px; height: 40px; font-size: 16px;">
                        <i class="fas fa-door-open"></i>
                    </div>
                    <div class="text-white text-center">
                        <h3 class="fw-bold mb-0" style="font-size: 1.2rem;">
                            <?php 
                            $total_all_flats = 0;
                            foreach ($properties as $p) {
                                $total_all_flats += $p['total_flats'] ?? 0;
                            }
                            echo $total_all_flats;
                            ?>
                        </h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.6rem;">Total Flats</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <form method="GET" id="filterForm">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Search Property</label>
                    <select name="search" class="form-select select2-search" id="searchFilter">
                        <option value="">All Properties</option>
                        <?php foreach ($all_properties as $prop): ?>
                        <option value="<?php echo htmlspecialchars($prop['title']); ?>" <?php echo $search_query === $prop['title'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($prop['title']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Filter by Location</label>
                    <select name="location" class="form-select select2-search" id="locationFilter">
                        <option value="">All Locations</option>
                        <?php foreach ($locations as $loc): ?>
                        <option value="<?php echo htmlspecialchars($loc); ?>" <?php echo $filter_location === $loc ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($loc); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-dark me-2">
                        <i class="fas fa-filter me-2"></i>Apply Filters
                    </button>
                    <a href="properties.php" class="btn btn-outline-secondary">
                        <i class="fas fa-redo me-2"></i>Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0"><i class="fas fa-building me-2" style="color: #7E061B;"></i>Properties (<?php echo count($properties); ?>)</h4>
        <button type="button" class="btn text-white px-4 py-2 fw-bold" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%);" onclick="openAddPropertyModal()">
            <i class="fas fa-plus-circle me-2"></i>Add Property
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

    <!-- Properties Table -->
    <div class="table-container mb-4">
        <div class="card-header bg-white py-3 border-0">
        </div>
        <div class="table-responsive">
            <table class="table custom-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Property Name</th>
                        <th>Location</th>
                        <th>Total Flats</th>
                        <th>Total Expenses</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($properties) > 0): ?>
                        <?php foreach ($properties as $property): ?>
                            <tr onclick="window.location.href='property_flats.php?property_id=<?php echo $property['id']; ?>'" style="cursor: pointer;">
                                <td class="ps-4">
                                    <div class="fw-bold text-dark">
                                        <?php echo htmlspecialchars($property['title']); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-dark"><?php echo htmlspecialchars($property['location'] ?: 'N/A'); ?></div>
                                </td>
                                <td>
                                    <div class="fw-bold text-primary">
                                        <i class="fas fa-door-open me-1"></i>
                                        <?php echo $property['total_flats'] ?? 0; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-bold text-danger">
                                        <i class="fas fa-money-bill-wave me-1"></i>
                                        Rs <?php echo number_format($property['total_expenses'] ?? 0, 0); ?>
                                    </div>
                                </td>
                                <td class="text-end pe-4" onclick="event.stopPropagation();">
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="openBulkAddFlatsModal(<?php echo $property['id']; ?>, '<?php echo htmlspecialchars($property['title']); ?>')">
                                            <i class="fas fa-plus"></i> Add Flats
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="window.location.href='property_ledger.php?property_id=<?php echo $property['id']; ?>'">
                                            <i class="fas fa-book"></i> Property Ledger
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-dark" onclick="openEditPropertyModal(<?php echo $property['id']; ?>, '<?php echo htmlspecialchars($property['title']); ?>', '<?php echo htmlspecialchars($property['location']); ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="" method="POST" class="d-inline ms-1" onsubmit="return confirm('Are you sure you want to delete this property?');">
                                            <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                                            <button type="submit" name="delete_property" class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="py-4">
                                    <i class="fas fa-home fa-3x text-light mb-3"></i>
                                    <p class="text-muted h6">No properties found.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Property Modal -->
<div class="modal fade" id="addPropertyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%); color: white;">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Property</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Property Name *</label>
                        <input type="text" name="title" class="form-control" placeholder="Property Name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Location</label>
                        <input type="text" name="location" class="form-control" placeholder="Location">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_property" class="btn text-white" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%);">
                        <i class="fas fa-plus-circle me-2"></i>Add Property
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Property Modal -->
<div class="modal fade" id="editPropertyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%); color: white;">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Property</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="property_id" id="edit_property_id">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Property Name *</label>
                        <input type="text" name="title" id="edit_property_title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Location</label>
                        <input type="text" name="location" id="edit_property_location" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_property" class="btn text-white" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%);">
                        <i class="fas fa-save me-2"></i>Update Property
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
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
    }, 300);
});

function openAddPropertyModal() {
    new bootstrap.Modal(document.getElementById('addPropertyModal')).show();
}

function openEditPropertyModal(id, title, location) {
    document.getElementById('edit_property_id').value = id;
    document.getElementById('edit_property_title').value = title;
    document.getElementById('edit_property_location').value = location;
    new bootstrap.Modal(document.getElementById('editPropertyModal')).show();
}

let currentPropertyId = 0;
let currentPropertyTitle = '';
let flatCounter = 0;

function openBulkAddFlatsModal(propertyId, propertyTitle) {
    currentPropertyId = propertyId;
    currentPropertyTitle = propertyTitle;
    document.getElementById('bulk_add_property_id').value = propertyId;
    document.getElementById('bulk_add_property_title').textContent = propertyTitle;
    
    // Clear previous fields
    const container = document.getElementById('flat_fields_container');
    container.innerHTML = '';
    flatCounter = 0;
    
    // Add one initial field
    addFlatField();
    
    new bootstrap.Modal(document.getElementById('bulkAddFlatsModal')).show();
}

function addFlatField() {
    flatCounter++;
    const container = document.getElementById('flat_fields_container');
    
    const fieldHtml = `
        <div class="flat-field mb-3 p-3 bg-light rounded-3" id="flat_field_${flatCounter}">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold text-primary">Flat #${flatCounter}</span>
                ${flatCounter > 1 ? `<button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFlatField(${flatCounter})">
                    <i class="fas fa-times"></i>
                </button>` : ''}
            </div>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Unit / Flat Number</label>
                    <input type="text" name="units[${flatCounter}][unit_number]" class="form-control" placeholder="e.g., 101 or G-A" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Unit Type</label>
                    <select name="units[${flatCounter}][unit_type]" class="form-select" required>
                        <option value="">Select Type</option>
                        <option value="Studio">Studio</option>
                        <option value="1-Bed">1-Bed</option>
                        <option value="2-Bed DD">2-Bed DD</option>
                        <option value="3-Bed DD">3-Bed DD</option>
                        <option value="4-Bed">4-Bed</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">Covered Area</label>
                    <input type="number" name="units[${flatCounter}][covered_area]" class="form-control" placeholder="1250">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">Min Price (Rs)</label>
                    <input type="number" name="units[${flatCounter}][min_price]" class="form-control" placeholder="100000" step="0.01">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">Max Price (Rs)</label>
                    <input type="number" name="units[${flatCounter}][max_price]" class="form-control" placeholder="150000" step="0.01">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">Status</label>
                    <select name="units[${flatCounter}][status]" class="form-select">
                        <option value="Available" selected>Available</option>
                        <option value="Reserved">Reserved</option>
                        <option value="Sold">Sold</option>
                    </select>
                </div>
            </div>
            <div class="mt-2">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addFlatField()">
                    <i class="fas fa-plus"></i> Add More
                </button>
            </div>
        </div>
    `;
    
    container.insertAdjacentHTML('beforeend', fieldHtml);
}

function removeFlatField(fieldId) {
    const field = document.getElementById('flat_field_' + fieldId);
    if (field) {
        field.remove();
    }
}
</script>

<!-- Bulk Add Flats Modal -->
<div class="modal fade" id="bulkAddFlatsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%); color: white;">
                <h5 class="modal-title">
                    <i class="fas fa-door-open me-2"></i>
                    Add Flats - <span id="bulk_add_property_title"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="property_id" id="bulk_add_property_id">
                    
                    <div id="flat_fields_container">
                        <!-- Dynamic flat fields will be added here -->
                    </div>
                    
                    <div class="mt-3">
                        <button type="button" class="btn btn-outline-primary" onclick="addFlatField()">
                            <i class="fas fa-plus-circle me-2"></i>Add Another Flat
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_flats_bulk" class="btn text-white" style="background: linear-gradient(135deg, #7E061B 0%, #5c0414 100%);">
                        <i class="fas fa-save me-2"></i>Save All Flats
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../views/partials/footer.php'; ?>
