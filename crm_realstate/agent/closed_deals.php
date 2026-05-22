<?php
ob_start();
$page_heading = 'Closed Deals';
include '../views/partials/header.php';

$agent_id = $_SESSION['admin_id'];
$closed_deals = [];

if ($pdo !== null) {
    try {
        $stmt = $pdo->prepare("SELECT l.*, p.title as property_title, p.apartment_number, p.price_min, p.price_max, p.id as property_id 
                               FROM leads l 
                               LEFT JOIN property_leads pl ON l.id = pl.lead_id 
                               LEFT JOIN properties p ON pl.property_id = p.id 
                               WHERE l.assigned_to = ? AND l.status = 'Closed'
                               ORDER BY l.updated_at DESC");
        $stmt->execute([$agent_id]);
        $closed_deals = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching closed deals: " . $e->getMessage());
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Closed Deals</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="input-group">
            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
            <input type="text" id="dealSearch" class="form-control border-start-0 ps-0" placeholder="Search closed deals...">
        </div>
    </div>
</div>

<style>
    .deal-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        border-radius: 12px;
    }
    .deal-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
    }
    .closing-amount-box {
        background: linear-gradient(135deg, #e6fffa 0%, #d1fae5 100%);
        border: 1px solid #10b981;
    }
</style>

<div class="row" id="dealsGrid">
    <?php if (count($closed_deals) > 0): ?>
        <?php foreach ($closed_deals as $deal): ?>
            <div class="col-md-6 col-lg-4 mb-4 deal-item" data-name="<?php echo strtolower(htmlspecialchars($deal['name'])); ?>">
                <div class="card h-100 shadow-sm border-0 deal-card" style="border-left: 5px solid #198754 !important;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="card-title fw-bold mb-1"><?php echo htmlspecialchars($deal['name']); ?></h5>
                                <small class="text-muted"><i class="far fa-clock me-1"></i>Closed on <?php echo date('d M Y', strtotime($deal['updated_at'])); ?></small>
                            </div>
                            <span class="badge bg-success status-pill px-3">CLOSED</span>
                        </div>
                        
                        <?php if ($deal['property_title']): ?>
                            <div class="property-info p-2 rounded mb-3" style="background-color: #f8f9fa; border: 1px dashed #dee2e6;">
                                <small class="text-uppercase fw-bold text-muted d-block mb-1" style="font-size: 0.65rem;">Property Sold</small>
                                <div class="fw-bold text-dark small">
                                    <?php echo htmlspecialchars($deal['property_title']); ?>
                                    <?php if ($deal['apartment_number']): ?>
                                        <span class="badge bg-white text-success border ms-1">#<?php echo htmlspecialchars($deal['apartment_number']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="closing-amount-box p-3 rounded mb-3">
                            <small class="text-success fw-bold text-uppercase" style="font-size: 0.65rem;">Final Closing Amount</small>
                            <h4 class="text-success fw-bold mb-0">AED <?php echo number_format($deal['closing_amount'], 2); ?></h4>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Closing Time:</span>
                                <span class="fw-semibold">
                                    <?php 
                                    $created = new DateTime($deal['created_at']);
                                    $updated = new DateTime($deal['updated_at']);
                                    $interval = $created->diff($updated);
                                    
                                    if ($interval->days > 0) echo $interval->days . ' days';
                                    elseif ($interval->h > 0) echo $interval->h . ' hours';
                                    else echo 'Instant';
                                    ?>
                                </span>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button class="btn btn-sm btn-primary" onclick="viewDealDetails(<?php echo htmlspecialchars(json_encode([
                                'name' => $deal['name'],
                                'email' => $deal['email'],
                                'phone' => $deal['phone'],
                                'source' => $deal['source'],
                                'closing_amount' => number_format($deal['closing_amount'], 2),
                                'property_title' => $deal['property_title'],
                                'property_id' => $deal['property_id'],
                                'closed_at' => date('d M Y', strtotime($deal['updated_at']))
                            ])); ?>)">
                                <i class="fas fa-info-circle me-1"></i> View Details
                            </button>
                            <button class="btn btn-sm btn-light border" onclick="viewHistory(<?php echo $deal['id']; ?>)">
                                <i class="fas fa-history me-1 text-muted"></i> View Deal History
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12 text-center py-5">
            <div class="mb-3 opacity-25">
                <i class="fas fa-handshake fa-4x"></i>
            </div>
            <p class="text-muted fs-5">No closed deals yet. Your successes will appear here!</p>
        </div>
    <?php endif; ?>
</div>

<div id="historyContainer"></div>

<!-- Deal Details Modal -->
<div class="modal fade" id="dealDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" style="background-color: #7E061B;">
                <h5 class="modal-title"><i class="fas fa-file-invoice-dollar me-2"></i>Deal Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row">
                    <!-- Customer Info Section -->
                    <div class="col-md-6 border-end">
                        <h6 class="text-uppercase fw-bold text-primary mb-3 border-bottom pb-2">
                            <i class="fas fa-user-tie me-2"></i>Customer Info
                        </h6>
                        <div class="mb-3">
                            <label class="text-muted small d-block">Full Name</label>
                            <span id="det_name" class="fw-bold fs-5"></span>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted small d-block">Email Address</label>
                            <span id="det_email" class="text-dark"></span>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted small d-block">Phone Number</label>
                            <span id="det_phone" class="text-dark"></span>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted small d-block">Lead Source</label>
                            <span id="det_source" class="badge bg-light text-dark border"></span>
                        </div>
                    </div>

                    <!-- Deal Info Section -->
                    <div class="col-md-6">
                        <h6 class="text-uppercase fw-bold text-success mb-3 border-bottom pb-2">
                            <i class="fas fa-home me-2"></i>Property & Deal Info
                        </h6>
                        <div class="mb-3">
                            <label class="text-muted small d-block">Property Sold</label>
                            <span id="det_property" class="fw-bold text-success fs-5"></span>
                            <button type="button" id="btn_view_prop" class="btn btn-sm btn-outline-primary mt-2 py-0">
                                <i class="fas fa-external-link-alt me-1"></i> Full Property Details
                            </button>
                        </div>
                        <div class="mb-3 p-3 rounded bg-light border-start border-4 border-success">
                            <label class="text-muted small d-block">Final Closing Amount</label>
                            <span class="fw-bold text-success fs-4">AED <span id="det_amount"></span></span>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted small d-block">Closure Date</label>
                            <span id="det_date" class="text-dark"></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Property Details Modal Container -->
<div class="modal fade" id="propertyDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow" id="propertyDetailsContent">
            <!-- Content loaded via AJAX -->
        </div>
    </div>
</div>

<script>
// Search Logic
document.getElementById('dealSearch').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const deals = document.querySelectorAll('.deal-item');

    deals.forEach(deal => {
        const name = deal.getAttribute('data-name');
        if (name.includes(searchTerm)) {
            deal.style.display = '';
        } else {
            deal.style.display = 'none';
        }
    });
});

function viewHistory(id) {
    fetch(`../admin/get_lead_history.php?id=${id}`)
        .then(r => r.text())
        .then(html => {
            document.getElementById('historyContainer').innerHTML = html;
            new bootstrap.Modal(document.getElementById('historyModal')).show();
        });
}

function viewDealDetails(data) {
    document.getElementById('det_name').innerText = data.name;
    document.getElementById('det_email').innerText = data.email || 'N/A';
    document.getElementById('det_phone').innerText = data.phone || 'N/A';
    document.getElementById('det_source').innerText = data.source || 'Direct';
    document.getElementById('det_property').innerText = data.property_title || 'N/A';
    document.getElementById('det_amount').innerText = data.closing_amount;
    document.getElementById('det_date').innerText = data.closed_at;

    const btnViewProp = document.getElementById('btn_view_prop');
    if (data.property_id) {
        btnViewProp.style.display = 'inline-block';
        btnViewProp.onclick = function() {
            viewPropertyDetails(data.property_id);
        };
    } else {
        btnViewProp.style.display = 'none';
    }

    new bootstrap.Modal(document.getElementById('dealDetailsModal')).show();
}

function viewPropertyDetails(id) {
    const modalContent = document.getElementById('propertyDetailsContent');
    modalContent.innerHTML = '<div class="p-5 text-center"><div class="spinner-border text-primary" role="status"></div><p class="mt-2">Loading details...</p></div>';
    
    new bootstrap.Modal(document.getElementById('propertyDetailsModal')).show();

    fetch('get_property_details.php?id=' + id)
        .then(response => response.text())
        .then(html => {
            modalContent.innerHTML = html;
        })
        .catch(err => {
            modalContent.innerHTML = '<div class="p-4 text-center text-danger">Error loading details.</div>';
        });
}
</script>

<?php include '../views/partials/footer.php'; ?>