<?php
$page_heading = 'Property Inventory';
include '../views/partials/header.php';

// Role Check: Only Manager and Admin can access this folder
if ($_SESSION['admin_role'] != 'manager' && $_SESSION['admin_role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$success = '';
$error = '';

// Handle Add/Edit Property
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_property']) || isset($_POST['edit_property'])) {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $developer = trim($_POST['developer']);
        $project_name = trim($_POST['project_name']);
        $price_min = $_POST['price_min'];
        $price_max = $_POST['price_max'];
        $type = $_POST['type'];
        $status = $_POST['status'];
        $location = trim($_POST['location']);
        $bedrooms = $_POST['bedrooms'];
        $bathrooms = $_POST['bathrooms'];
        $area_sqft = $_POST['area_sqft'];

        if (empty($title) || empty($type) || empty($status)) {
            $error = "Please fill in all required fields (Title, Type, Status)!";
        } else {
            $image_url = '';
            if (isset($_FILES['image']['name']) && $_FILES['image']['error'] == 0) {
                $upload_dir = '../uploads/properties/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $image_name = 'prop_' . time() . '.' . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $image_path = $upload_dir . $image_name;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
                    $image_url = $image_path;
                }
            }

            if ($pdo !== null) {
                try {
                                if (isset($_POST['add_property'])) {
                        // Check for multiple apartment numbers
                        $apt_numbers = isset($_POST['apartment_numbers']) ? $_POST['apartment_numbers'] : [];
                        $apt_numbers = array_filter($apt_numbers, fn($val) => !empty(trim($val)));

                        if ($type === 'Apartment' && count($apt_numbers) > 0) {
                            $stmt = $pdo->prepare("INSERT INTO properties (title, description, developer, project_name, price_min, price_max, type, apartment_number, status, location, bedrooms, bathrooms, area_sqft, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                            $count = 0;
                            foreach ($apt_numbers as $apt_no) {
                                $stmt->execute([$title, $description, $developer, $project_name, $price_min, $price_max, $type, trim($apt_no), $status, $location, $bedrooms, $bathrooms, $area_sqft, $image_url]);
                                $count++;
                            }
                            $success = "$count Units added successfully!";
                        } else {
                            // Single insertion (not apartment or only one/no apartment number provided)
                            $apt_no = ($type === 'Apartment' && count($apt_numbers) === 1) ? trim($apt_numbers[0]) : null;
                            $stmt = $pdo->prepare("INSERT INTO properties (title, description, developer, project_name, price_min, price_max, type, apartment_number, status, location, bedrooms, bathrooms, area_sqft, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$title, $description, $developer, $project_name, $price_min, $price_max, $type, $apt_no, $status, $location, $bedrooms, $bathrooms, $area_sqft, $image_url]);
                            $success = "Property added successfully!";
                        }
                    } elseif (isset($_POST['edit_property'])) {
                        $property_id = $_POST['property_id'];
                        $apt_no = isset($_POST['apartment_number']) ? trim($_POST['apartment_number']) : null;
                        
                        $sql = "UPDATE properties SET title = ?, description = ?, developer = ?, project_name = ?, price_min = ?, price_max = ?, type = ?, apartment_number = ?, status = ?, location = ?, bedrooms = ?, bathrooms = ?, area_sqft = ?";
                        $params = [$title, $description, $developer, $project_name, $price_min, $price_max, $type, $apt_no, $status, $location, $bedrooms, $bathrooms, $area_sqft];

                        if (!empty($image_url)) {
                            $sql .= ", image_url = ?";
                            $params[] = $image_url;
                        }
                        $sql .= " WHERE id = ?";
                        $params[] = $property_id;

                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);
                        $success = "Property updated successfully!";
                    }
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            } else {
                $error = "Database connection not available!";
            }
        }
    }

    // Handle Delete Property
    if (isset($_POST['delete_property'])) {
        $property_id = $_POST['property_id'];
        if ($pdo !== null) {
            try {
                $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ?");
                $stmt->execute([$property_id]);
                $success = "Property deleted successfully!";
            } catch (PDOException $e) {
                $error = "Error deleting property: " . $e->getMessage();
            }
        } else {
            $error = "Database connection not available!";
        }
    }
}

// 1. FILTERS LOGIC
$filter_type = isset($_GET['type']) && $_GET['type'] !== '' ? $_GET['type'] : null;
$filter_status = isset($_GET['status']) && $_GET['status'] !== '' ? $_GET['status'] : null;
$filter_search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch Properties with Filters
$properties = [];
if ($pdo !== null) {
    try {
        $query = "SELECT p.*,
                 (
                    SELECT l2.closing_amount
                    FROM property_leads pl2
                    JOIN leads l2 ON l2.id = pl2.lead_id
                    WHERE pl2.property_id = p.id AND l2.status = 'Closed'
                    ORDER BY l2.updated_at DESC, l2.id DESC
                    LIMIT 1
                 ) AS closing_amount
                 FROM properties p
                 WHERE 1=1";
        
        $params = [];
        
        if ($filter_type) {
            $query .= " AND p.type = :type";
            $params[':type'] = $filter_type;
        }
        
        if ($filter_status) {
            $query .= " AND p.status = :status";
            $params[':status'] = $filter_status;
        }
        
        if ($filter_search) {
            $query .= " AND (p.title LIKE :search OR p.location LIKE :search OR p.project_name LIKE :search)";
            $params[':search'] = "%$filter_search%";
        }
        
        $query .= " ORDER BY p.created_at DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $properties = $stmt->fetchAll();

        // Stats for cards
        $total_count = $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn();
        $available_count = $pdo->query("SELECT COUNT(*) FROM properties WHERE status = 'Available'")->fetchColumn();
        $sold_count = $pdo->query("SELECT COUNT(*) FROM properties WHERE status = 'Sold'")->fetchColumn();

    } catch (PDOException $e) {
        $error = "Error fetching properties: " . $e->getMessage();
    }
} else {
    $error = "Database connection not available!";
}
?>

<style>
/* Select2 Custom Styling to match bg-light */
.select2-container--default .select2-selection--single {
    background-color: #f8f9fa !important;
    border: none !important;
    height: 38px !important;
    border-radius: 8px !important;
    display: flex;
    align-items: center;
    font-size: 0.875rem;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 38px !important;
    padding-left: 12px !important;
    color: #6c757d !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 38px !important;
}

.select2-dropdown {
    border: 1px solid #dee2e6 !important;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
    border-radius: 8px !important;
    overflow: hidden;
}

.select2-results__option--highlighted[aria-selected] {
    background-color: #7E061B !important;
}

    .prop-card {
        border-radius: 15px;
        transition: all 0.3s ease;
        border: none;
        color: white;
    }
    .card-total { background: linear-gradient(45deg, #4e73df 0%, #224abe 100%); }
    .card-available { background: linear-gradient(45deg, #1cc88a 0%, #13855c 100%); }
    .card-sold { background: linear-gradient(45deg, #f6c23e 0%, #dda20a 100%); }
    
    .prop-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.15) !important;
    }
    .stats-icon {
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        font-size: 1.5rem;
        background: rgba(255, 255, 255, 0.2);
        color: white;
    }
    .filter-section {
        background: #fff;
        border-radius: 15px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.03);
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
    .prop-img {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 10px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .price-text {
        color: #7E061B;
        font-weight: 700;
    }
</style>

<div class="container-fluid px-4 pt-4">
    <!-- Quick Stats -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card prop-card card-total shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="stats-icon me-3">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0"><?php echo $total_count; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.75rem;">Total Listings</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card prop-card card-available shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="stats-icon me-3">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0"><?php echo $available_count; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.75rem;">Active / Available</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card prop-card card-sold shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="stats-icon me-3">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0"><?php echo $sold_count; ?></h3>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.75rem;">Sold / Closed</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end mb-4">
        <button type="button" class="btn btn-dark shadow-sm px-4 py-2 fw-bold" onclick="openAddPropertyModal()">
            <i class="fas fa-plus-circle me-2"></i>Add Property
        </button>
    </div>

    <!-- Filters Section -->
    <div class="filter-section p-4 mb-4">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted">Search Property</label>
                <select name="search" class="form-select border-0 bg-light select2-property-search" onchange="this.form.submit()">
                    <option value="">Search Property...</option>
                    <?php 
                    // Fetch all properties for the searchable dropdown
                    $all_props_stmt = $pdo->query("SELECT title, location, project_name FROM properties ORDER BY title ASC");
                    $all_props_list = $all_props_stmt->fetchAll();
                    foreach($all_props_list as $p): 
                        $p_val = $p['title'];
                    ?>
                        <option value="<?php echo htmlspecialchars($p_val); ?>" <?php echo $filter_search == $p_val ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($p['title']); ?> (<?php echo htmlspecialchars($p['project_name']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Property Type</label>
                <select name="type" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <option value="Villa" <?php echo $filter_type == 'Villa' ? 'selected' : ''; ?>>Villa</option>
                    <option value="Apartment" <?php echo $filter_type == 'Apartment' ? 'selected' : ''; ?>>Apartment</option>
                    <option value="Townhouse" <?php echo $filter_type == 'Townhouse' ? 'selected' : ''; ?>>Townhouse</option>
                    <option value="Penthouse" <?php echo $filter_type == 'Penthouse' ? 'selected' : ''; ?>>Penthouse</option>
                    <option value="Land" <?php echo $filter_type == 'Land' ? 'selected' : ''; ?>>Land</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Status</label>
                <select name="status" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="Available" <?php echo $filter_status == 'Available' ? 'selected' : ''; ?>>Available</option>
                    <option value="Reserved" <?php echo $filter_status == 'Reserved' ? 'selected' : ''; ?>>Reserved</option>
                    <option value="Sold" <?php echo $filter_status == 'Sold' ? 'selected' : ''; ?>>Sold</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark w-100 shadow-sm">
                    <i class="fas fa-filter me-2"></i>Apply
                </button>
                <a href="properties.php" class="btn btn-outline-secondary shadow-sm">
                    <i class="fas fa-sync"></i>
                </a>
            </div>
        </form>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Properties Table -->
    <div class="table-container mb-4">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold"><i class="fas fa-home me-2 text-danger"></i>Properties List (<?php echo count($properties); ?>)</h5>
        </div>
        <div class="table-responsive">
            <table class="table custom-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Property</th>
                        <th>Specs</th>
                        <th>Price Range</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($properties) > 0): ?>
                        <?php foreach ($properties as $property): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <?php if (!empty($property['image_url']) && file_exists($property['image_url'])): ?>
                                            <img src="<?php echo $property['image_url']; ?>" class="prop-img me-3">
                                        <?php else: ?>
                                            <div class="prop-img bg-light text-muted d-flex align-items-center justify-content-center me-3">
                                                <i class="fas fa-image fa-lg"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-bold text-dark">
                                                <?php echo htmlspecialchars($property['title']); ?>
                                                <?php if ($property['apartment_number']): ?>
                                                    <span class="badge bg-soft-info text-info border-info ms-1" style="font-size: 0.7rem;">#<?php echo htmlspecialchars($property['apartment_number']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted"><i class="fas fa-project-diagram me-1"></i><?php echo htmlspecialchars($property['project_name'] ?: 'N/A'); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="small">
                                        <span class="badge bg-light text-dark border me-1"><i class="fas fa-bed me-1"></i><?php echo $property['bedrooms']; ?></span>
                                        <span class="badge bg-light text-dark border"><i class="fas fa-bath me-1"></i><?php echo $property['bathrooms']; ?></span>
                                    </div>
                                    <small class="text-muted mt-1 d-block"><?php echo $property['type']; ?> • <?php echo number_format($property['area_sqft']); ?> sqft</small>
                                </td>
                                <td>
                                    <div class="price-text">$<?php echo number_format($property['price_min']); ?></div>
                                    <small class="text-muted">to $<?php echo number_format($property['price_max']); ?></small>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-dark"><?php echo htmlspecialchars($property['location'] ?: 'N/A'); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($property['developer'] ?: 'Private Developer'); ?></small>
                                </td>
                                <td>
                                    <?php
                                    $status_badge_class = '';
                                    switch($property['status']) {
                                        case 'Available': $status_badge_class = 'bg-soft-success text-success border-success'; break;
                                        case 'Reserved': $status_badge_class = 'bg-soft-warning text-warning border-warning'; break;
                                        case 'Sold': $status_badge_class = 'bg-soft-danger text-danger border-danger'; break;
                                        default: $status_badge_class = 'bg-soft-secondary text-secondary'; break;
                                    }
                                    ?>
                                    <span class="badge px-3 py-2 <?php echo $status_badge_class; ?> border" style="font-size: 0.75rem;">
                                        <?php echo $property['status']; ?>
                                    </span>
                                    <?php if ($property['status'] === 'Sold' && $property['closing_amount']): ?>
                                        <div class="mt-1 small fw-bold text-success">$<?php echo number_format($property['closing_amount']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-dark" onclick="openEditPropertyModal(<?php echo $property['id']; ?>, '<?php echo htmlspecialchars($property['title']); ?>', '<?php echo htmlspecialchars($property['description']); ?>', '<?php echo htmlspecialchars($property['developer']); ?>', '<?php echo htmlspecialchars($property['project_name']); ?>', '<?php echo $property['price_min']; ?>', '<?php echo $property['price_max']; ?>', '<?php echo $property['type']; ?>', '<?php echo $property['status']; ?>', '<?php echo htmlspecialchars($property['location']); ?>', '<?php echo $property['bedrooms']; ?>', '<?php echo $property['bathrooms']; ?>', '<?php echo $property['area_sqft']; ?>', '<?php echo $property['image_url']; ?>', '<?php echo htmlspecialchars($property['apartment_number'] ?? ''); ?>')">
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
                            <td colspan="6" class="text-center py-5">
                                <div class="py-4">
                                    <i class="fas fa-home fa-3x text-light mb-3"></i>
                                    <p class="text-muted h6">No properties found.</p>
                                    <small class="text-muted">Try adjusting your search or filters.</small>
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
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #7E061B; color: white;">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Property</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Title</label>
                            <input type="text" name="title" class="form-control" placeholder="Property Title" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Developer</label>
                            <input type="text" name="developer" class="form-control" placeholder="E.g., Emaar, Damac">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Project Name</label>
                            <input type="text" name="project_name" class="form-control" placeholder="E.g., Dubai Hills Estate">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Location</label>
                            <input type="text" name="location" class="form-control" placeholder="E.g., Downtown Dubai">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Detailed description of the property"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Min Price</label>
                            <input type="number" name="price_min" class="form-control" step="1000" placeholder="Min Price">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Max Price</label>
                            <input type="number" name="price_max" class="form-control" step="1000" placeholder="Max Price">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Type</label>
                            <select name="type" id="add_property_type" class="form-select" onchange="toggleApartmentFields('add')" required>
                                <option value="">-- Select Type --</option>
                                <option value="Villa">Villa</option>
                                <option value="Apartment">Apartment</option>
                                <option value="Townhouse">Townhouse</option>
                                <option value="Penthouse">Penthouse</option>
                                <option value="Land">Land</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="Available">Available</option>
                                <option value="Reserved">Reserved</option>
                                <option value="Sold">Sold</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Bedrooms</label>
                            <input type="number" name="bedrooms" class="form-control" min="0" placeholder="E.g., 3">
                        </div>
                    </div>
                    
                    <!-- Apartment Numbers Section (Dynamic) -->
                    <div id="apartment_fields_add" style="display: none;" class="border rounded p-3 mb-3 bg-light">
                        <label class="form-label fw-bold text-primary"><i class="fas fa-building me-2"></i>Apartment / Unit Numbers</label>
                        <div id="apartment_numbers_container">
                            <div class="input-group mb-2">
                                <input type="text" name="apartment_numbers[]" class="form-control" placeholder="Apartment No (e.g. 101)">
                                <button type="button" class="btn btn-outline-danger disabled"><i class="fas fa-times"></i></button>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-primary mt-2" onclick="addApartmentField()">
                            <i class="fas fa-plus me-1"></i> Add More Units
                        </button>
                        <div class="form-text mt-2 text-muted small">
                            <i class="fas fa-info-circle me-1"></i> Entering multiple numbers will create a separate record for each unit.
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Bathrooms</label>
                            <input type="number" name="bathrooms" class="form-control" min="0" placeholder="E.g., 4">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Area (sqft)</label>
                            <input type="number" name="area_sqft" class="form-control" min="0" placeholder="E.g., 2500">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Property Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_property" class="btn text-white" style="background-color: #7E061B;">
                        <i class="fas fa-plus-circle me-2"></i>Add Property
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Property Modal -->
<div class="modal fade" id="editPropertyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #7E061B; color: white;">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Property</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="property_id" id="edit_property_id">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Title</label>
                            <input type="text" name="title" id="edit_property_title" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Developer</label>
                            <input type="text" name="developer" id="edit_property_developer" class="form-control">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Project Name</label>
                            <input type="text" name="project_name" id="edit_property_project_name" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Location</label>
                            <input type="text" name="location" id="edit_property_location" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" id="edit_property_description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Min Price</label>
                            <input type="number" name="price_min" id="edit_property_price_min" class="form-control" step="1000">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Max Price</label>
                            <input type="number" name="price_max" id="edit_property_price_max" class="form-control" step="1000">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Type</label>
                            <select name="type" id="edit_property_type" class="form-select" onchange="toggleApartmentFields('edit')" required>
                                <option value="">-- Select Type --</option>
                                <option value="Villa">Villa</option>
                                <option value="Apartment">Apartment</option>
                                <option value="Townhouse">Townhouse</option>
                                <option value="Penthouse">Penthouse</option>
                                <option value="Land">Land</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" id="edit_property_status" class="form-select" required>
                                <option value="Available">Available</option>
                                <option value="Reserved">Reserved</option>
                                <option value="Sold">Sold</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Bedrooms</label>
                            <input type="number" name="bedrooms" id="edit_property_bedrooms" class="form-control" min="0">
                        </div>
                    </div>

                    <div id="apartment_fields_edit" style="display: none;" class="mb-3">
                        <label class="form-label fw-semibold text-primary">Apartment / Unit Number</label>
                        <input type="text" name="apartment_number" id="edit_property_apartment_number" class="form-control" placeholder="E.g. 101">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Bathrooms</label>
                            <input type="number" name="bathrooms" id="edit_property_bathrooms" class="form-control" min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Area (sqft)</label>
                            <input type="number" name="area_sqft" id="edit_property_area_sqft" class="form-control" min="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Property Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small class="text-muted">Leave blank to keep current image.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_property" class="btn text-white" style="background-color: #7E061B;">
                        <i class="fas fa-save me-2"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAddPropertyModal() {
    var modal = new bootstrap.Modal(document.getElementById('addPropertyModal'));
    modal.show();
}

function openEditPropertyModal(id, title, description, developer, project_name, price_min, price_max, type, status, location, bedrooms, bathrooms, area_sqft, image_url, apartment_number) {
    document.getElementById('edit_property_id').value = id;
    document.getElementById('edit_property_title').value = title;
    document.getElementById('edit_property_description').value = description;
    document.getElementById('edit_property_developer').value = developer;
    document.getElementById('edit_property_project_name').value = project_name;
    document.getElementById('edit_property_price_min').value = price_min;
    document.getElementById('edit_property_price_max').value = price_max;
    document.getElementById('edit_property_type').value = type;
    document.getElementById('edit_property_status').value = status;
    document.getElementById('edit_property_location').value = location;
    document.getElementById('edit_property_bedrooms').value = bedrooms;
    document.getElementById('edit_property_bathrooms').value = bathrooms;
    document.getElementById('edit_property_area_sqft').value = area_sqft;
    document.getElementById('edit_property_apartment_number').value = apartment_number;
    
    toggleApartmentFields('edit');
    
    var modal = new bootstrap.Modal(document.getElementById('editPropertyModal'));
    modal.show();
}

function toggleApartmentFields(mode) {
    const typeSelect = document.getElementById(mode === 'add' ? 'add_property_type' : 'edit_property_type');
    const apartmentDiv = document.getElementById(mode === 'add' ? 'apartment_fields_add' : 'apartment_fields_edit');
    
    if (typeSelect.value === 'Apartment') {
        apartmentDiv.style.display = 'block';
    } else {
        apartmentDiv.style.display = 'none';
    }
}

function addApartmentField() {
    const container = document.getElementById('apartment_numbers_container');
    const newField = document.createElement('div');
    newField.className = 'input-group mb-2';
    newField.innerHTML = `
        <input type="text" name="apartment_numbers[]" class="form-control" placeholder="Apartment No">
        <button type="button" class="btn btn-outline-danger" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
    `;
    container.appendChild(newField);
}

// Initialize Select2
$(document).ready(function() {
    $('.select2, .select2-property-search').each(function() {
        $(this).select2({
            width: '100%',
            placeholder: $(this).hasClass('select2-property-search') ? 'Search Property...' : 'Select...',
            allowClear: true
        });
    });

    // Ensure the search box is focused as soon as it opens
    $(document).on('select2:open', function(e) {
        const searchField = document.querySelector('.select2-search__field');
        if (searchField) {
            searchField.focus();
        }
    });

    // Double check focus after a short delay to handle any transitions
    $(document).on('select2:open', function(e) {
        setTimeout(() => {
            const searchField = document.querySelector('.select2-container--open .select2-search__field');
            if (searchField) {
                searchField.focus();
            }
        }, 50);
    });
});
</script>

<?php include '../views/partials/footer.php'; ?>