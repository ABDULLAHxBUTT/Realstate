<?php
ob_start(); // Start output buffering
$page_heading = 'Lead Management';
include '../views/partials/header.php';
require_once '../mail_helper.php';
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
    line-height: 31px !important;
    padding-left: 10px !important;
    color: #6c757d !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 31px !important;
}

.select2-dropdown {
    border: 1px solid #dee2e6 !important;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
    border-radius: 8px !important;
    overflow: hidden;
}

.select2-search__field {
    border-radius: 4px !important;
    padding: 6px 10px !important;
}

.select2-results__option--highlighted[aria-selected] {
    background-color: #7E061B !important;
}
</style>

<?php
$success = '';
$error = '';

// Fetch agents for assignment
$agents = [];
$properties_list = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->query("SELECT id, username, role FROM users ORDER BY username ASC");
        $agents = $stmt->fetchAll();

        $stmt = $pdo->query("SELECT id, title, project_name, apartment_number, status FROM properties WHERE status IN ('Available', 'Reserved') ORDER BY title ASC");
        $properties_list = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = "Error fetching data: " . $e->getMessage();
    }
} else {
    $error = "Database connection not available!";
}

// Handle Add/Edit Lead
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_lead']) || isset($_POST['edit_lead'])) {
        $name = isset($_POST['name']) && !is_array($_POST['name']) ? trim($_POST['name']) : '';
        $email = isset($_POST['email']) && !is_array($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) && !is_array($_POST['phone']) ? trim($_POST['phone']) : '';
        $source = isset($_POST['source']) && !is_array($_POST['source']) ? trim($_POST['source']) : '';
        $requirements = trim($_POST['requirements']);
        $status = $_POST['status'];
        $original_status = isset($_POST['original_status']) ? $_POST['original_status'] : '';
        $assigned_to = !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : null;
        $property_id = !empty($_POST['property_id']) ? $_POST['property_id'] : null;

        $has_add_names = isset($_POST['add_lead']) && isset($_POST['name']) && is_array($_POST['name']) &&
            count(array_filter(array_map('trim', $_POST['name']))) > 0;

        if ((isset($_POST['add_lead']) && (!$has_add_names || empty($status))) || (isset($_POST['edit_lead']) && (empty($name) || empty($status)))) {
            $_SESSION['error'] = "Please fill in all required fields (Name, Status)!";
        } else {
            if ($pdo !== null) {
                try {
                    $pdo->beginTransaction();

                    if (isset($_POST['add_lead'])) {
                        $names = isset($_POST['name']) && is_array($_POST['name']) ? $_POST['name'] : [$_POST['name'] ?? ''];
                        $emails = isset($_POST['email']) && is_array($_POST['email']) ? $_POST['email'] : [$_POST['email'] ?? ''];
                        $phones = isset($_POST['phone']) && is_array($_POST['phone']) ? $_POST['phone'] : [$_POST['phone'] ?? ''];

                        $insert_stmt = $pdo->prepare("INSERT INTO leads (name, email, phone, source, requirements, status, assigned_to) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $property_stmt = $pdo->prepare("INSERT INTO property_leads (property_id, lead_id) VALUES (?, ?)");
                        $created_count = 0;

                        foreach ($names as $idx => $raw_name) {
                            $lead_name = trim($raw_name);
                            $lead_email = isset($emails[$idx]) ? trim($emails[$idx]) : '';
                            $lead_phone = isset($phones[$idx]) ? trim($phones[$idx]) : '';
                            $lead_source = isset($_POST['source'][$idx]) ? trim($_POST['source'][$idx]) : '';

                            if ($lead_name === '') {
                                continue;
                            }

                            $insert_stmt->execute([$lead_name, $lead_email, $lead_phone, $lead_source, $requirements, $status, $assigned_to]);
                            $lead_id = $pdo->lastInsertId();

                            if ($property_id) {
                                $property_stmt->execute([$property_id, $lead_id]);
                            }

                            if (!empty($lead_email)) {
                                sendLeadWelcomeEmail($lead_email, $lead_name);
                            }
                            $created_count++;
                        }

                        if ($created_count === 0) {
                            throw new Exception("Please add at least one customer name.");
                        }

                        if ($status === 'Closed') {
                            $_SESSION['success'] = $created_count . " deal(s) closed and moved to Closed Deals.";
                        } else {
                            $_SESSION['success'] = $created_count . " lead(s) added successfully!";
                        }
                    } elseif (isset($_POST['edit_lead'])) {
                        $lead_id = $_POST['lead_id'];
                        
                        // Check current status and assigned_to to see if we need to auto-update status
                        $stmt_check = $pdo->prepare("SELECT assigned_to, status FROM leads WHERE id = ?");
                        $stmt_check->execute([$lead_id]);
                        $current_data = $stmt_check->fetch();

                        // Reassignment Logic: 
                        // 1. If agent is changed, force status to 'Assigned'
                        // 2. If agent is NOT changed, only update status if it was changed in the form
                        //    (prevents overwriting agent's update with stale table data)
                        $final_status = $current_data['status']; // Default to what's currently in DB
                        
                        if ($assigned_to != $current_data['assigned_to'] && $assigned_to != null) {
                            $final_status = 'Assigned';
                        } elseif ($status != $original_status) {
                            // Admin explicitly changed the status in the dropdown
                            $final_status = $status;
                        }

                        if ($final_status === 'Closed' && $current_data['status'] !== 'Closed') {
                            $property_check = $pdo->prepare("SELECT p.id, p.status
                                                             FROM properties p
                                                             JOIN property_leads pl ON p.id = pl.property_id
                                                             WHERE pl.lead_id = ?
                                                             LIMIT 1");
                            $property_check->execute([$lead_id]);
                            $property = $property_check->fetch();

                            if ($property && $property['status'] === 'Sold') {
                                throw new Exception("This property is already sold. Please assign another property before closing this lead.");
                            }
                        }

                        // Check permission if Sales Agent
                        if ($_SESSION['admin_role'] == 'sales_agent') {
                            $check = $pdo->prepare("SELECT id FROM leads WHERE id = ? AND assigned_to = ?");
                            $check->execute([$lead_id, $_SESSION['admin_id']]);
                            if (!$check->fetch()) {
                                die("Unauthorized access.");
                            }
                        }

                        $stmt = $pdo->prepare("UPDATE leads SET name = ?, email = ?, phone = ?, source = ?, requirements = ?, status = ?, assigned_to = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                        $stmt->execute([$name, $email, $phone, $source, $requirements, $final_status, $assigned_to, $lead_id]);

                        // Update property link
                        $stmt = $pdo->prepare("DELETE FROM property_leads WHERE lead_id = ?");
                        $stmt->execute([$lead_id]);
                        if ($property_id) {
                            $stmt = $pdo->prepare("INSERT INTO property_leads (property_id, lead_id) VALUES (?, ?)");
                            $stmt->execute([$property_id, $lead_id]);
                        }

                        if ($final_status === 'Closed' && $property_id) {
                            $stmt = $pdo->prepare("UPDATE properties SET status = 'Sold' WHERE id = ?");
                            $stmt->execute([$property_id]);
                        }

                        if ($final_status === 'Closed') {
                            $_SESSION['success'] = "Deal Closed Successfully! Lead moved to Closed Deals.";
                        } else {
                            $_SESSION['success'] = "Lead updated successfully!";
                        }
                    }
                    $pdo->commit();
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $_SESSION['error'] = "Database error: " . $e->getMessage();
                }
            } else {
                $_SESSION['error'] = "Database connection not available!";
            }
        }
        header("Location: leads.php");
        exit();
    }

// Handle Delete Lead
    if (isset($_POST['delete_lead'])) {
        $lead_id = $_POST['lead_id'];
        if ($pdo !== null) {
            try {
                $stmt = $pdo->prepare("DELETE FROM leads WHERE id = ?");
                $stmt->execute([$lead_id]);
                $_SESSION['success'] = "Lead deleted successfully!";
            } catch (PDOException $e) {
                $_SESSION['error'] = friendlyDeleteError($e, 'lead');
            }
        } else {
            $_SESSION['error'] = "Database connection not available!";
        }
        header("Location: leads.php");
        exit();
    }

    // Handle Bulk Assignment
    if (isset($_POST['bulk_assign'])) {
        // Permission Check: Only Admin and Manager can bulk assign
        if ($_SESSION['admin_role'] != 'admin' && $_SESSION['admin_role'] != 'manager') {
            $_SESSION['error'] = "Unauthorized access!";
            header("Location: leads.php");
            exit();
        }

        $lead_ids = $_POST['lead_ids'] ?? [];
        $assign_to = $_POST['bulk_assigned_to'] ?? null;

        if (!empty($lead_ids) && $assign_to) {
            if ($pdo !== null) {
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare("UPDATE leads SET assigned_to = ?, status = 'Assigned', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    foreach ($lead_ids as $id) {
                        $stmt->execute([$assign_to, $id]);
                        
                        // Log history for each lead
                        $hist_stmt = $pdo->prepare("INSERT INTO lead_history (lead_id, user_id, action, notes) VALUES (?, ?, ?, ?)");
                        $hist_stmt->execute([$id, $_SESSION['admin_id'], 'Assigned', 'Bulk assigned to agent']);
                    }
                    $pdo->commit();
                    $_SESSION['success'] = count($lead_ids) . " leads assigned successfully!";
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    $_SESSION['error'] = "Error in bulk assignment: " . $e->getMessage();
                }
            }
        } else {
            $_SESSION['error'] = "Please select leads and an agent for assignment!";
        }
        header("Location: leads.php");
        exit();
    }

    // Handle Add Note/History
    if (isset($_POST['add_note'])) {
        $lead_id = $_POST['lead_id'];
        $notes = trim($_POST['notes']);
        $action = trim($_POST['action']);
        $user_id = $_SESSION['admin_id'];

        if (!empty($notes) && !empty($action)) {
            if ($pdo !== null) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO lead_history (lead_id, user_id, action, notes) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$lead_id, $user_id, $action, $notes]);
                    $_SESSION['success'] = "Interaction logged successfully!";
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error logging interaction: " . $e->getMessage();
                }
            }
        } else {
            $_SESSION['error'] = "Please fill in all fields for the note!";
        }
        header("Location: leads.php");
        exit();
    }
}

// Get messages from session
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success'], $_SESSION['error']);

// 1. FILTERS LOGIC
$filter_status = isset($_GET['status']) && $_GET['status'] !== '' ? $_GET['status'] : null;
$filter_source = isset($_GET['source']) && $_GET['source'] !== '' ? $_GET['source'] : null;
$filter_agent = isset($_GET['assigned_to']) && $_GET['assigned_to'] !== '' ? $_GET['assigned_to'] : null;
$filter_date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$filter_date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$filter_search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch Leads
$leads = [];
if ($pdo !== null) {
    try {
        $query = "SELECT l.*, u.username as assigned_agent, p.title as property_title, p.id as property_id, p.status as property_status
                  FROM leads l 
                  LEFT JOIN users u ON l.assigned_to = u.id 
                  LEFT JOIN property_leads pl ON l.id = pl.lead_id 
                  LEFT JOIN properties p ON pl.property_id = p.id
                  WHERE l.status != 'Closed'";
        $params = [];
        
        // Role based access
        if ($_SESSION['admin_role'] == 'sales_agent') {
            $query .= " AND l.assigned_to = :assigned_id";
            $params[':assigned_id'] = $_SESSION['admin_id'];
        }

        // Apply dynamic filters
        if ($filter_status) {
            $query .= " AND l.status = :status";
            $params[':status'] = $filter_status;
        }

        if ($filter_source) {
            $query .= " AND l.source = :source";
            $params[':source'] = $filter_source;
        }

        if ($filter_agent) {
            if ($filter_agent === 'unassigned') {
                $query .= " AND l.assigned_to IS NULL";
            } else {
                $query .= " AND l.assigned_to = :agent_id";
                $params[':agent_id'] = $filter_agent;
            }
        }

        if ($filter_date_from) {
            $query .= " AND DATE(l.created_at) >= :date_from";
            $params[':date_from'] = $filter_date_from;
        }

        if ($filter_date_to) {
            $query .= " AND DATE(l.created_at) <= :date_to";
            $params[':date_to'] = $filter_date_to;
        }

        if ($filter_search) {
            $query .= " AND (l.name LIKE :search OR l.email LIKE :search OR l.phone LIKE :search OR p.title LIKE :search)";
            $params[':search'] = "%$filter_search%";
        }
        
        $query .= " ORDER BY l.created_at DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $leads = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = "Error fetching leads: " . $e->getMessage();
    }
} else {
    $error = "Database connection not available!";
}
?>

<div class="d-flex justify-content-end flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-sm text-white" style="background-color: #7E061B;" onclick="openAddLeadModal()">
            <i class="fas fa-plus-circle me-2"></i>Add New Lead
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
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted">Search Leads</label>
                <select name="search" class="form-select border-0 bg-light select2-lead-search" onchange="this.form.submit()">
                    <option value="">Search Leads...</option>
                    <?php 
                    // Fetch only active leads for the searchable dropdown
                    $all_leads_stmt = $pdo->query("SELECT name, email, phone FROM leads WHERE status != 'Closed' ORDER BY name ASC");
                    $all_leads_list = $all_leads_stmt->fetchAll();
                    foreach($all_leads_list as $l): 
                        $l_val = $l['name'];
                    ?>
                        <option value="<?php echo htmlspecialchars($l_val); ?>" <?php echo $filter_search == $l_val ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($l['name']); ?> (<?php echo htmlspecialchars($l['phone']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-bold text-muted">Status</label>
                <select name="status" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                    <option value="">All</option>
                    <option value="New" <?php echo $filter_status == 'New' ? 'selected' : ''; ?>>New</option>
                    <option value="Assigned" <?php echo $filter_status == 'Assigned' ? 'selected' : ''; ?>>Assigned</option>
                    <option value="Contacted" <?php echo $filter_status == 'Contacted' ? 'selected' : ''; ?>>Contacted</option>
                    <option value="Follow-up" <?php echo $filter_status == 'Follow-up' ? 'selected' : ''; ?>>Follow-up</option>
                    <option value="Interested" <?php echo $filter_status == 'Interested' ? 'selected' : ''; ?>>Interested</option>
                    <option value="Closed" <?php echo $filter_status == 'Closed' ? 'selected' : ''; ?>>Closed</option>
                    <option value="Lost" <?php echo $filter_status == 'Lost' ? 'selected' : ''; ?>>Lost</option>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-bold text-muted">Source</label>
                <select name="source" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                    <option value="">All</option>
                    <option value="Website" <?php echo $filter_source == 'Website' ? 'selected' : ''; ?>>Website</option>
                    <option value="Facebook" <?php echo $filter_source == 'Facebook' ? 'selected' : ''; ?>>Facebook</option>
                    <option value="Referral" <?php echo $filter_source == 'Referral' ? 'selected' : ''; ?>>Referral</option>
                    <option value="Walk-in" <?php echo $filter_source == 'Walk-in' ? 'selected' : ''; ?>>Walk-in</option>
                    <option value="Other" <?php echo $filter_source == 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <?php if ($_SESSION['admin_role'] != 'sales_agent'): ?>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted">Assigned To</label>
                <select name="assigned_to" class="form-select border-0 bg-light select2" onchange="this.form.submit()">
                    <option value="">All Agents</option>
                    <option value="unassigned" <?php echo $filter_agent == 'unassigned' ? 'selected' : ''; ?>>Unassigned</option>
                    <?php foreach ($agents as $agent): ?>
                        <option value="<?php echo $agent['id']; ?>" <?php echo $filter_agent == $agent['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($agent['username']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted">From Date</label>
                <input type="date" name="date_from" value="<?php echo $filter_date_from; ?>" class="form-control form-control-sm border-0 bg-light" onchange="this.form.submit()">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted">To Date</label>
                <input type="date" name="date_to" value="<?php echo $filter_date_to; ?>" class="form-control form-control-sm border-0 bg-light" onchange="this.form.submit()">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-dark w-100 shadow-sm">
                    <i class="fas fa-filter"></i>
                </button>
                <a href="leads.php" class="btn btn-sm btn-outline-secondary shadow-sm">
                    <i class="fas fa-sync"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<form id="bulkActionForm" method="POST" action="">
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0"><i class="fas fa-funnel-dollar me-2" style="color: #7E061B;"></i>All Leads (<?php echo count($leads); ?>)</h5>
        
        <!-- Bulk Action Bar (Hidden by default) -->
        <?php if ($_SESSION['admin_role'] == 'admin' || $_SESSION['admin_role'] == 'manager'): ?>
        <div id="bulkActionBar" class="d-none animate__animated animate__fadeIn">
            <div class="d-flex align-items-center gap-2 bg-light p-2 rounded-3 border">
                <span class="small fw-bold text-dark ms-2"><span id="selectedCount">0</span> Selected</span>
                <select name="bulk_assigned_to" class="form-select form-select-sm border-0" style="width: 150px;">
                    <option value="">Assign to...</option>
                    <?php foreach ($agents as $agent): ?>
                        <option value="<?php echo $agent['id']; ?>"><?php echo htmlspecialchars($agent['username']); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" name="bulk_assign" class="btn btn-sm btn-primary">
                    <i class="fas fa-user-check me-1"></i>Assign
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <?php if ($_SESSION['admin_role'] == 'admin' || $_SESSION['admin_role'] == 'manager'): ?>
                        <th><input type="checkbox" id="selectAllLeads" class="form-check-input"></th>
                        <?php endif; ?>
                        <th>ID</th>
                        <th>Lead Info</th>
                        <th>Property & Req.</th>
                        <th>Source & Status</th>
                        <th>Live Timer</th>
                        <th>Assigned To</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($leads) > 0): ?>
                        <?php foreach ($leads as $lead): ?>
                            <?php $is_property_sold = isset($lead['property_status']) && $lead['property_status'] === 'Sold'; ?>
                            <tr>
                                <?php if ($_SESSION['admin_role'] == 'admin' || $_SESSION['admin_role'] == 'manager'): ?>
                                <td><input type="checkbox" name="lead_ids[]" value="<?php echo $lead['id']; ?>" class="form-check-input lead-checkbox"></td>
                                <?php endif; ?>
                                <td><?php echo $lead['id']; ?></td>
                                <td>
                                    <strong class="text-primary"><?php echo htmlspecialchars($lead['name']); ?></strong><br>
                                    <small class="text-muted">
                                        <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($lead['email']); ?><br>
                                        <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($lead['phone']); ?>
                                    </small>
                                </td>
                                <td>
                                    <?php if ($lead['property_title']): ?>
                                        <span class="badge bg-light text-dark border mb-1">
                                            <i class="fas fa-building me-1 text-primary"></i><?php echo htmlspecialchars($lead['property_title']); ?>
                                        </span><br>
                                        <?php if ($is_property_sold): ?>
                                            <span class="badge bg-danger mb-1" style="font-size: 0.8rem; letter-spacing: 1px;">SOLD</span><br>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <small class="text-muted d-block" style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo htmlspecialchars($lead['requirements']); ?>">
                                        <?php echo htmlspecialchars($lead['requirements'] ?: 'No specific requirements'); ?>
                                    </small>
                                </td>
                                <td>
                                    <small class="d-block mb-1">Source: <strong><?php echo htmlspecialchars($lead['source']); ?></strong></small>
                                    <?php
                                    $status_badge_class = '';
                                    switch($lead['status']) {
                                        case 'New': $status_badge_class = 'bg-info'; break;
                                        case 'Assigned': $status_badge_class = 'bg-primary'; break;
                                        case 'Contacted': $status_badge_class = 'bg-secondary'; break;
                                        case 'Follow-up': $status_badge_class = 'bg-warning text-dark'; break;
                                        case 'Interested': $status_badge_class = 'bg-success'; break;
                                        case 'Closed': $status_badge_class = 'bg-dark'; break;
                                        case 'Lost': $status_badge_class = 'bg-danger'; break;
                                        default: $status_badge_class = 'bg-light text-dark'; break;
                                    }
                                    ?>
                                    <span class="badge <?php echo $status_badge_class; ?>"><?php echo $lead['status']; ?></span>
                                </td>
                                <td>
                                    <div class="lead-timer fw-bold" 
                                         data-created-at="<?php echo $lead['created_at']; ?>" 
                                         data-updated-at="<?php echo $lead['updated_at']; ?>" 
                                         data-status="<?php echo $lead['status']; ?>">
                                        0m 0s
                                    </div>
                                    <small class="text-muted"><?php echo date('d M, h:i A', strtotime($lead['created_at'])); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($lead['assigned_agent'] ?: 'N/A'); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <?php if (!empty($lead['phone']) && !$is_property_sold): ?>
                                            <a href="tel:<?php echo htmlspecialchars($lead['phone']); ?>" class="btn btn-sm btn-outline-primary" title="Call">
                                                <i class="fas fa-phone-alt"></i>
                                            </a>
                                            <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $lead['phone']); ?>" target="_blank" class="btn btn-sm btn-outline-success" title="WhatsApp">
                                                <i class="fab fa-whatsapp"></i>
                                            </a>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Call Locked">
                                                <i class="fas fa-lock"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="WhatsApp Locked">
                                                <i class="fas fa-lock"></i>
                                            </button>
                                        <?php endif; ?>
                                        
                                        <!-- History -->
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="viewHistory(<?php echo $lead['id']; ?>)" title="View History">
                                            <i class="fas fa-history"></i>
                                        </button>

                                        <!-- Edit -->
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="openEditLeadModal(<?php echo $lead['id']; ?>, '<?php echo htmlspecialchars($lead['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($lead['email'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($lead['phone'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($lead['source'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($lead['requirements'], ENT_QUOTES); ?>', '<?php echo $lead['status']; ?>', '<?php echo $lead['assigned_to']; ?>', '<?php echo $lead['property_id']; ?>')" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>

                                        <!-- Delete (Admin & Manager) -->
                                        <?php if ($_SESSION['admin_role'] == 'admin' || $_SESSION['admin_role'] == 'manager'): ?>
                                        <form action="" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this lead?');">
                                            <input type="hidden" name="lead_id" value="<?php echo $lead['id']; ?>">
                                            <button type="submit" name="delete_lead" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="fas fa-funnel-dollar fa-2x mb-2"></i>
                                <p class="mb-0">No leads found. Add your first lead!</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</form>

<!-- Add Lead Modal -->
<div class="modal fade" id="addLeadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #7E061B; color: white;">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Lead</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-semibold mb-0">Customer Details</label>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="addMoreCustomerBtn">
                            <i class="fas fa-user-plus me-1"></i>Add More
                        </button>
                    </div>
                    <div id="multiCustomerWrapper">
                        <div class="customer-row border rounded p-3 mb-3">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Name</label>
                                <input type="text" name="name[]" class="form-control customer-name" placeholder="Lead Name" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Email</label>
                                <input type="email" name="email[]" class="form-control" placeholder="lead@example.com">
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-semibold">Phone</label>
                                <input type="text" name="phone[]" class="form-control add-lead-phone" placeholder="+971 50 123 4567" value="+971 ">
                            </div>
                            <div class="mt-3">
                                <label class="form-label fw-semibold">Source</label>
                                <select name="source[]" class="form-select">
                                    <option value="">-- Select Source --</option>
                                    <option value="Website">Website</option>
                                    <option value="Facebook">Facebook</option>
                                    <option value="Referral">Referral</option>
                                    <option value="Walk-in">Walk-in</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Interested In Property</label>
                        <select name="property_id" class="form-select">
                            <option value="">-- Select Property --</option>
                            <?php foreach ($properties_list as $prop): ?>
                                <option value="<?php echo $prop['id']; ?>">
                                    <?php echo htmlspecialchars($prop['title']); ?> 
                                    <?php if ($prop['apartment_number']): ?>
                                        #<?php echo htmlspecialchars($prop['apartment_number']); ?>
                                    <?php endif; ?>
                                    (<?php echo htmlspecialchars($prop['project_name']); ?> - <?php echo htmlspecialchars($prop['status']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Aik property par multiple customer leads ban sakti hain jab tak property sold na ho.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Requirements / Notes</label>
                        <textarea name="requirements" class="form-control" rows="3" placeholder="What is the customer looking for?"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="New">New</option>
                            <option value="Assigned">Assigned</option>
                            <option value="Contacted">Contacted</option>
                            <option value="Follow-up">Follow-up</option>
                            <option value="Interested">Interested</option>
                            <option value="Closed">Closed</option>
                            <option value="Lost">Lost</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Assign To</label>
                        <select name="assigned_to" class="form-select">
                            <option value="">-- Select Agent --</option>
                            <?php foreach ($agents as $agent): ?>
                                <option value="<?php echo $agent['id']; ?>">
                                    <?php echo htmlspecialchars($agent['username']); ?> 
                                    (<?php echo ucfirst(str_replace('_', ' ', $agent['role'])); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_lead" class="btn text-white" style="background-color: #7E061B;">
                        <i class="fas fa-plus-circle me-2"></i>Add Lead
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Lead Modal -->
<div class="modal fade" id="editLeadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #7E061B; color: white;">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Lead</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="lead_id" id="edit_lead_id">
                    <input type="hidden" name="original_status" id="edit_lead_original_status">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Name</label>
                        <input type="text" name="name" id="edit_lead_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" id="edit_lead_email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone</label>
                        <input type="text" name="phone" id="edit_lead_phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Source</label>
                        <select name="source" id="edit_lead_source" class="form-select">
                            <option value="">-- Select Source --</option>
                            <option value="Website">Website</option>
                            <option value="Facebook">Facebook</option>
                            <option value="Referral">Referral</option>
                            <option value="Walk-in">Walk-in</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Interested In Property</label>
                        <select name="property_id" id="edit_lead_property_id" class="form-select">
                            <option value="">-- Select Property --</option>
                            <?php foreach ($properties_list as $prop): ?>
                                <option value="<?php echo $prop['id']; ?>">
                                    <?php echo htmlspecialchars($prop['title']); ?> 
                                    <?php if ($prop['apartment_number']): ?>
                                        #<?php echo htmlspecialchars($prop['apartment_number']); ?>
                                    <?php endif; ?>
                                    (<?php echo htmlspecialchars($prop['project_name']); ?> - <?php echo htmlspecialchars($prop['status']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Requirements / Notes</label>
                        <textarea name="requirements" id="edit_lead_requirements" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="status" id="edit_lead_status" class="form-select" required>
                            <option value="New">New</option>
                            <option value="Assigned">Assigned</option>
                            <option value="Contacted">Contacted</option>
                            <option value="Follow-up">Follow-up</option>
                            <option value="Interested">Interested</option>
                            <option value="Closed">Closed</option>
                            <option value="Lost">Lost</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Assign To</label>
                        <select name="assigned_to" id="edit_lead_assigned_to" class="form-select">
                            <option value="">-- Select Agent --</option>
                            <?php foreach ($agents as $agent): ?>
                                <option value="<?php echo $agent['id']; ?>">
                                    <?php echo htmlspecialchars($agent['username']); ?> 
                                    (<?php echo ucfirst(str_replace('_', ' ', $agent['role'])); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_lead" class="btn text-white" style="background-color: #7E061B;">
                        <i class="fas fa-save me-2"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Log Interaction Modal -->
<div class="modal fade" id="logNoteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #7E061B; color: white;">
                <h5 class="modal-title"><i class="fas fa-sticky-note me-2"></i>Log Interaction: <span id="log_lead_name"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="lead_id" id="log_lead_id">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Action Type</label>
                        <select name="action" class="form-select" required>
                            <option value="Call Made">Call Made</option>
                            <option value="WhatsApp Sent">WhatsApp Sent</option>
                            <option value="Email Sent">Email Sent</option>
                            <option value="Meeting Held">Meeting Held</option>
                            <option value="Follow-up Done">Follow-up Done</option>
                            <option value="Note Added">Note Added</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Interaction Notes</label>
                        <textarea name="notes" class="form-control" rows="4" placeholder="Describe the interaction..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_note" class="btn text-white" style="background-color: #7E061B;">
                        <i class="fas fa-save me-2"></i>Save Interaction
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- History Modal Container -->
<div id="historyContainer"></div>

<script>
function viewHistory(leadId) {
    fetch(`get_lead_history.php?id=${leadId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('historyContainer').innerHTML = html;
            const historyModal = new bootstrap.Modal(document.getElementById('historyModal'));
            historyModal.show();
        });
}

function openLogNoteModal(id, name) {
    document.getElementById('log_lead_id').value = id;
    document.getElementById('log_lead_name').innerText = name;
    var modal = new bootstrap.Modal(document.getElementById('logNoteModal'));
    modal.show();
}

function openAddLeadModal() {
    var modal = new bootstrap.Modal(document.getElementById('addLeadModal'));
    modal.show();
}

function openEditLeadModal(id, name, email, phone, source, requirements, status, assigned_to, property_id) {
    document.getElementById('edit_lead_id').value = id;
    document.getElementById('edit_lead_name').value = name;
    document.getElementById('edit_lead_email').value = email;
    document.getElementById('edit_lead_phone').value = phone;
    document.getElementById('edit_lead_source').value = source;
    document.getElementById('edit_lead_requirements').value = requirements;
    document.getElementById('edit_lead_status').value = status;
    document.getElementById('edit_lead_original_status').value = status;
    document.getElementById('edit_lead_assigned_to').value = assigned_to;
    document.getElementById('edit_lead_property_id').value = property_id;
    var modal = new bootstrap.Modal(document.getElementById('editLeadModal'));
    modal.show();
}

// Initialize Select2
$(document).ready(function() {
    $('.select2, .select2-lead-search').each(function() {
        $(this).select2({
            width: '100%',
            placeholder: $(this).hasClass('select2-lead-search') ? 'Search Leads...' : 'Select...',
            allowClear: true
        });
    });

    // Auto-open Select2 on focus
    $(document).on('focus', '.select2-selection.select2-selection--single', function (e) {
        $(this).closest(".select2-container").prev("select").select2("open");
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

    // Autofocus and open the main search on page load
    setTimeout(() => {
        $('.select2-lead-search').select2('open');
    }, 500);

    // Bulk Selection Logic
    const selectAll = document.getElementById('selectAllLeads');
    const checkboxes = document.querySelectorAll('.lead-checkbox');
    const bulkBar = document.getElementById('bulkActionBar');
    const selectedCount = document.getElementById('selectedCount');

    // Open Add Lead Modal if action=add is in URL
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('action') === 'add') {
        openAddLeadModal();
    }

    // Phone restriction logic for +971
    function restrictPhone(inputField) {
        inputField.addEventListener('input', function(e) {
            if (!this.value.startsWith('+971 ')) {
                this.value = '+971 ';
            }
            // Allow only numbers after +971 
            let prefix = '+971 ';
            let rest = this.value.substring(prefix.length);
            this.value = prefix + rest.replace(/[^0-9]/g, '');
        });

        inputField.addEventListener('keydown', function(e) {
            // Prevent deleting the prefix
            if (e.key === 'Backspace' && this.value.length <= 5) {
                e.preventDefault();
            }
        });
    }

    const addPhone = document.querySelector('.add-lead-phone');
    const editPhone = document.getElementById('edit_lead_phone');
    if (addPhone) restrictPhone(addPhone);
    if (editPhone) restrictPhone(editPhone);

    // Dynamic multi-customer rows for Add Lead
    const customerWrapper = document.getElementById('multiCustomerWrapper');
    const addCustomerBtn = document.getElementById('addMoreCustomerBtn');
    if (customerWrapper && addCustomerBtn) {
        addCustomerBtn.addEventListener('click', function () {
            const row = document.createElement('div');
            row.className = 'customer-row border rounded p-3 mb-3';
            row.innerHTML = `
                <div class="d-flex justify-content-end mb-2">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-customer-row">
                        <i class="fas fa-times me-1"></i>Remove
                    </button>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Name</label>
                    <input type="text" name="name[]" class="form-control customer-name" placeholder="Lead Name" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email</label>
                    <input type="email" name="email[]" class="form-control" placeholder="lead@example.com">
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Phone</label>
                    <input type="text" name="phone[]" class="form-control add-lead-phone" placeholder="+971 50 123 4567" value="+971 ">
                </div>
                <div class="mt-3">
                    <label class="form-label fw-semibold">Source</label>
                    <select name="source[]" class="form-select">
                        <option value="">-- Select Source --</option>
                        <option value="Website">Website</option>
                        <option value="Facebook">Facebook</option>
                        <option value="Referral">Referral</option>
                        <option value="Walk-in">Walk-in</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            `;
            customerWrapper.appendChild(row);
            const phoneInput = row.querySelector('.add-lead-phone');
            if (phoneInput) {
                restrictPhone(phoneInput);
            }
        });

        customerWrapper.addEventListener('click', function (e) {
            const removeBtn = e.target.closest('.remove-customer-row');
            if (!removeBtn) return;

            const allRows = customerWrapper.querySelectorAll('.customer-row');
            if (allRows.length <= 1) {
                Swal.fire({
                    icon: 'warning',
                    title: 'At least one customer required',
                    text: 'Please keep at least one customer row.',
                    confirmButtonColor: '#7E061B'
                });
                return;
            }
            removeBtn.closest('.customer-row').remove();
        });
    }

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = selectAll.checked);
            updateBulkBar();
        });

        checkboxes.forEach(cb => {
            cb.addEventListener('change', updateBulkBar);
        });
    }

    function updateBulkBar() {
        const checkedCount = document.querySelectorAll('.lead-checkbox:checked').length;
        if (checkedCount > 0) {
            bulkBar.classList.remove('d-none');
            selectedCount.innerText = checkedCount;
        } else {
            bulkBar.classList.add('d-none');
        }
    }

    // Alert on success after lead creation
    <?php if ($success): ?>
        Swal.fire({
            title: '<?php echo strpos($success, "Deal Closed") !== false ? "🎉 Congratulations!" : "Success!"; ?>',
            text: '<?php echo $success; ?>',
            icon: 'success',
            confirmButtonColor: '#7E061B',
            timer: 3000,
            timerProgressBar: true
        });
    <?php endif; ?>
});
</script>

<?php include '../views/partials/footer.php'; ?>