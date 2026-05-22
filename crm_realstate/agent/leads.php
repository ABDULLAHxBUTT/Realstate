<?php
ob_start(); // Start output buffering
$page_heading = 'My Leads';
include '../views/partials/header.php';
require_once '../mail_helper.php';

$success = '';
$error = '';
$agent_id = $_SESSION['admin_id'];

// Handle Interaction Logging
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['log_interaction'])) {
    $lead_id = !empty($_POST['lead_id']) ? $_POST['lead_id'] : null;
    $action = $_POST['action'];
    $notes = trim($_POST['notes']);
    $new_status = $_POST['status'];
    $closing_amount = isset($_POST['closing_amount']) && !empty($_POST['closing_amount']) ? $_POST['closing_amount'] : null;

    if ($pdo !== null && $lead_id !== null) {
        try {
            $pdo->beginTransaction();
            
            // Verify lead exists before inserting history
            $checkLead = $pdo->prepare("SELECT id FROM leads WHERE id = ?");
            $checkLead->execute([$lead_id]);
            if (!$checkLead->fetch()) {
                throw new Exception("Lead ID $lead_id not found in database.");
            }

            if ($new_status === 'Closed') {
                $checkProperty = $pdo->prepare("SELECT p.status 
                                               FROM properties p
                                               JOIN property_leads pl ON p.id = pl.property_id
                                               WHERE pl.lead_id = ?
                                               LIMIT 1");
                $checkProperty->execute([$lead_id]);
                $property = $checkProperty->fetch();

                if ($property && $property['status'] === 'Sold') {
                    throw new Exception("This property is already sold. Please ask admin to change property for this lead.");
                }
            }

            $stmt = $pdo->prepare("INSERT INTO lead_history (lead_id, user_id, action, notes) VALUES (?, ?, ?, ?)");
            $stmt->execute([$lead_id, $agent_id, $action, $notes]);
            
            // Update lead status and closing amount
            $stmt = $pdo->prepare("UPDATE leads SET status = ?, closing_amount = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$new_status, $closing_amount, $lead_id]);

            // If deal is CLOSED, update the associated property to 'Sold'
            if ($new_status === 'Closed') {
                $stmt = $pdo->prepare("UPDATE properties p 
                                       JOIN property_leads pl ON p.id = pl.property_id 
                                       SET p.status = 'Sold' 
                                       WHERE pl.lead_id = ?");
                $stmt->execute([$lead_id]);

                // Send Congratulatory Email to Customer
                $stmt_customer = $pdo->prepare("SELECT l.name, l.email, p.title 
                                               FROM leads l 
                                               LEFT JOIN property_leads pl ON l.id = pl.lead_id 
                                               LEFT JOIN properties p ON pl.property_id = p.id 
                                               WHERE l.id = ?");
                $stmt_customer->execute([$lead_id]);
                $cust = $stmt_customer->fetch();

                if ($cust && !empty($cust['email'])) {
                    sendSaleClosureEmail($cust['email'], $cust['name'], $closing_amount, $cust['title'] ?: 'Property');
                }
                $_SESSION['success'] = "Deal Closed Successfully! Property marked as Sold.";
            } else {
                $_SESSION['success'] = "Interaction saved successfully!";
            }
            
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    }
    header("Location: leads.php");
    exit();
}

// Get messages from session
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success'], $_SESSION['error']);

// Fetch Leads
$leads = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->prepare("SELECT l.*, p.title as property_title, p.apartment_number, p.price_min, p.price_max, p.id as property_id, p.status as property_status
                               FROM leads l 
                               LEFT JOIN property_leads pl ON l.id = pl.lead_id 
                               LEFT JOIN properties p ON pl.property_id = p.id 
                               WHERE l.assigned_to = ? AND l.status != 'Closed'
                               ORDER BY l.created_at DESC");
        $stmt->execute([$agent_id]);
        $leads = $stmt->fetchAll();
    } catch (PDOException $e) {}
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">My Leads</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="input-group">
            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
            <input type="text" id="leadSearch" class="form-control border-start-0 ps-0" placeholder="Search leads...">
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex gap-2 overflow-auto pb-2 filter-container">
            <button class="btn btn-sm btn-outline-secondary px-3 active filter-btn" data-status="all">All Leads</button>
            <button class="btn btn-sm btn-outline-info px-3 filter-btn" data-status="New">New</button>
            <button class="btn btn-sm btn-outline-primary px-3 filter-btn" data-status="Assigned">Assigned</button>
            <button class="btn btn-sm btn-outline-secondary px-3 filter-btn" data-status="Contacted">Contacted</button>
            <button class="btn btn-sm btn-outline-warning px-3 filter-btn" data-status="Follow-up">Follow-up</button>
            <button class="btn btn-sm btn-outline-success px-3 filter-btn" data-status="Interested">Interested</button>
            <button class="btn btn-sm btn-outline-danger px-3 filter-btn" data-status="Lost">Lost</button>
        </div>
    </div>
</div>

<style>
    .lead-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        border-radius: 12px;
    }
    .lead-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
    }
    .filter-container::-webkit-scrollbar {
        height: 5px;
    }
    .filter-container::-webkit-scrollbar-thumb {
        background: #dee2e6;
        border-radius: 10px;
    }
</style>

<div class="row" id="leadsGrid">
    <?php if (count($leads) > 0): ?>
        <?php foreach ($leads as $lead): ?>
            <?php $is_property_sold = isset($lead['property_status']) && $lead['property_status'] === 'Sold'; ?>
            <div class="col-md-6 col-lg-4 mb-4 lead-item" data-name="<?php echo strtolower(htmlspecialchars($lead['name'])); ?>" data-status="<?php echo $lead['status']; ?>">
                <div class="card h-100 shadow-sm border-0 lead-card" style="border-left: 5px solid #7E061B !important;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="card-title fw-bold mb-1"><?php echo htmlspecialchars($lead['name']); ?></h5>
                                <small class="text-muted"><i class="far fa-clock me-1"></i><?php echo date('d M, h:i A', strtotime($lead['created_at'])); ?></small>
                            </div>
                            <div class="text-end">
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
                                <span class="badge <?php echo $status_badge_class; ?> status-pill"><?php echo $lead['status']; ?></span>
                            </div>
                        </div>
                        
                        <?php if ($lead['property_title']): ?>
                            <div class="property-info p-2 rounded mb-3" style="background-color: #f8f9fa; border: 1px dashed #dee2e6;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-uppercase fw-bold text-muted" style="font-size: 0.65rem;">Property Interest</small>
                                    <button type="button" class="btn btn-sm p-0 text-primary" onclick="viewPropertyDetails(<?php echo $lead['property_id']; ?>)" title="View Details">
                                        <i class="fas fa-external-link-alt" style="font-size: 0.75rem;"></i>
                                    </button>
                                </div>
                                <div class="fw-bold text-dark small">
                                    <?php echo htmlspecialchars($lead['property_title']); ?>
                                    <?php if ($lead['apartment_number']): ?>
                                        <span class="badge bg-white text-primary border ms-1">#<?php echo htmlspecialchars($lead['apartment_number']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($is_property_sold): ?>
                                    <div class="mt-2">
                                        <span class="badge bg-danger" style="font-size: 0.85rem; letter-spacing: 1px;">SOLD</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="contact-info mb-3">
                            <div class="d-flex align-items-center mb-2">
                                <div class="icon-box me-2 bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                    <i class="fas fa-phone-alt text-muted" style="font-size: 0.8rem;"></i>
                                </div>
                                <span class="small"><?php echo htmlspecialchars($lead['phone'] ?: 'No Phone'); ?></span>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="icon-box me-2 bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                    <i class="far fa-envelope text-muted" style="font-size: 0.8rem;"></i>
                                </div>
                                <span class="small text-truncate"><?php echo htmlspecialchars($lead['email'] ?: 'No Email'); ?></span>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-auto pt-3 border-top">
                            <?php if (!$is_property_sold): ?>
                                <a href="tel:<?php echo $lead['phone']; ?>" class="btn btn-sm btn-primary flex-grow-1 contact-link" data-lead-id="<?php echo $lead['id']; ?>" data-lead-name="<?php echo htmlspecialchars($lead['name']); ?>" data-action="Call">
                                    <i class="fas fa-phone-alt me-1"></i> Call
                                </a>
                                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $lead['phone']); ?>" target="_blank" class="btn btn-sm btn-success flex-grow-1 contact-link" data-lead-id="<?php echo $lead['id']; ?>" data-lead-name="<?php echo htmlspecialchars($lead['name']); ?>" data-action="WhatsApp">
                                    <i class="fab fa-whatsapp me-1"></i> WA
                                </a>
                            <?php else: ?>
                                <button class="btn btn-sm btn-outline-secondary flex-grow-1" disabled>
                                    <i class="fas fa-lock me-1"></i> Call Locked
                                </button>
                                <button class="btn btn-sm btn-outline-secondary flex-grow-1" disabled>
                                    <i class="fas fa-lock me-1"></i> WA Locked
                                </button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-outline-secondary" onclick="viewHistory(<?php echo $lead['id']; ?>)" title="History">
                                <i class="fas fa-history"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12 text-center py-5">
            <div class="mb-3 opacity-25">
                <i class="fas fa-filter fa-4x"></i>
            </div>
            <h4 class="text-muted">No leads found</h4>
            <p class="text-muted small">Try adjusting your filters or search terms.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Interaction Popup -->
<div class="modal fade" id="autoLogModal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header text-white" style="background-color: #7E061B;">
                <h5 class="modal-title">Interaction with <span id="modal_lead_name"></span></h5>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="lead_id" id="modal_lead_id">
                    <input type="hidden" name="action" id="modal_action">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Update Status</label>
                        <select name="status" id="modal_status" class="form-select" onchange="toggleAmountField()">
                            <option value="Contacted">Contacted</option>
                            <option value="Follow-up">Follow-up</option>
                            <option value="Interested">Interested</option>
                            <option value="Closed">Closed</option>
                            <option value="Lost">Lost</option>
                        </select>
                    </div>
                    <div id="amount_field" class="mb-3" style="display: none;">
                        <label class="form-label fw-bold text-success">Closing Amount (AED/PKR)</label>
                        <input type="number" name="closing_amount" class="form-control" placeholder="Enter final deal amount">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">What was discussed?</label>
                        <textarea name="notes" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" onclick="cancelLogging()">Skip</button>
                    <button type="submit" name="log_interaction" class="btn text-white" style="background-color: #7E061B;">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Property Details Modal -->
<div class="modal fade" id="propertyDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" id="propertyDetailsContent">
            <!-- Content loaded via AJAX -->
            <div class="p-5 text-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="historyContainer"></div>

<script>
document.querySelectorAll('.contact-link').forEach(link => {
    link.addEventListener('click', function() {
        sessionStorage.setItem('pending_log_id', this.getAttribute('data-lead-id'));
        sessionStorage.setItem('pending_log_name', this.getAttribute('data-lead-name'));
        sessionStorage.setItem('pending_log_action', this.getAttribute('data-action'));
    });
});

window.addEventListener('focus', function() {
    const id = sessionStorage.getItem('pending_log_id');
    const name = sessionStorage.getItem('pending_log_name');
    const action = sessionStorage.getItem('pending_log_action');
    
    if (id && name && action) {
        document.getElementById('modal_lead_id').value = id;
        document.getElementById('modal_lead_name').innerText = name;
        document.getElementById('modal_action').value = action;
        
        // Show modal
        var myModal = new bootstrap.Modal(document.getElementById('autoLogModal'));
        myModal.show();
        
        // Clear session storage immediately after showing modal
        sessionStorage.removeItem('pending_log_id');
        sessionStorage.removeItem('pending_log_name');
        sessionStorage.removeItem('pending_log_action');
    }
});

// Search and Filter Logic
document.getElementById('leadSearch').addEventListener('input', filterLeads);
document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        filterLeads();
    });
});

function filterLeads() {
    const searchTerm = document.getElementById('leadSearch').value.toLowerCase();
    const activeFilter = document.querySelector('.filter-btn.active').getAttribute('data-status');
    const leads = document.querySelectorAll('.lead-item');

    leads.forEach(lead => {
        const name = lead.getAttribute('data-name');
        const status = lead.getAttribute('data-status');
        
        const matchesSearch = name.includes(searchTerm);
        const matchesFilter = activeFilter === 'all' || status === activeFilter;

        if (matchesSearch && matchesFilter) {
            lead.style.display = '';
        } else {
            lead.style.display = 'none';
        }
    });
}

function cancelLogging() {
    sessionStorage.removeItem('pending_log_id');
    bootstrap.Modal.getInstance(document.getElementById('autoLogModal')).hide();
}

function toggleAmountField() {
    const status = document.getElementById('modal_status').value;
    const amountField = document.getElementById('amount_field');
    const amountInput = amountField.querySelector('input');
    if (status === 'Closed') {
        amountField.style.display = 'block';
        amountInput.setAttribute('required', 'required');
        amountInput.focus();
    } else {
        amountField.style.display = 'none';
        amountInput.removeAttribute('required');
        amountInput.value = ''; // Clear value if not closed
    }
}

function viewHistory(id) {
    fetch(`../admin/get_lead_history.php?id=${id}`)
        .then(r => r.text())
        .then(html => {
            document.getElementById('historyContainer').innerHTML = html;
            new bootstrap.Modal(document.getElementById('historyModal')).show();
        });
}

function viewPropertyDetails(id) {
    if (!id) return;
    
    const modalElement = document.getElementById('propertyDetailsModal');
    const modalContent = document.getElementById('propertyDetailsContent');
    
    // Show loading state
    modalContent.innerHTML = '<div class="p-5 text-center"><div class="spinner-border text-primary" role="status"></div><p class="mt-2">Loading details...</p></div>';
    
    // Initialize and show modal
    const modal = new bootstrap.Modal(modalElement);
    modal.show();

    // Fetch data
    fetch('get_property_details.php?id=' + id)
        .then(response => {
            if (!response.ok) throw new Error('Server returned ' + response.status);
            return response.text();
        })
        .then(html => {
            modalContent.innerHTML = html;
        })
        .catch(err => {
            console.error("Error:", err);
            modalContent.innerHTML = '<div class="modal-body text-center text-danger"><i class="fas fa-exclamation-triangle fa-3x mb-3"></i><p>Error loading property details. Please try again later.</p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div>';
        });
}

// Alert on success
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
</script>

<?php include '../views/partials/footer.php'; ?>