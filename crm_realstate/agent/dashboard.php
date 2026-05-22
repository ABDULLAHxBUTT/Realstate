<?php 
$page_heading = 'Agent Portal';
include '../views/partials/header.php'; 

$agent_id = $_SESSION['admin_id'];
$total_leads = 0;
$new_leads = 0;
$interested_leads = 0;
$closed_deals = 0;

if ($pdo !== null) {
    try {
        // Total Leads
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE assigned_to = ?");
        $stmt->execute([$agent_id]);
        $total_leads = $stmt->fetchColumn();

        // New Leads
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE assigned_to = ? AND status = 'New'");
        $stmt->execute([$agent_id]);
        $new_leads = $stmt->fetchColumn();

        // Interested Leads
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE assigned_to = ? AND status = 'Interested'");
        $stmt->execute([$agent_id]);
        $interested_leads = $stmt->fetchColumn();

        // Closed Deals
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE assigned_to = ? AND status = 'Closed'");
        $stmt->execute([$agent_id]);
        $closed_deals = $stmt->fetchColumn();
    } catch (PDOException $e) {}
}
?>

<style>
    .stat-card {
        border: 1px solid rgba(255, 255, 255, 0.3);
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(10px);
        transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
    }
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
    }
    .card-icon-bg {
        position: absolute;
        right: -10px;
        bottom: -10px;
        font-size: 5rem;
        opacity: 0.03;
        transform: rotate(-10deg);
        transition: all 0.5s ease;
    }
    .stat-card:hover .card-icon-bg {
        transform: rotate(0deg) scale(1.1);
        opacity: 0.06;
    }
    .stat-icon-wrapper {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        margin-bottom: 15px;
        transition: all 0.4s ease;
        position: relative;
        z-index: 2;
    }
    .stat-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: #888;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 4px;
    }
    .stat-value {
        font-size: 1.75rem;
        font-weight: 800;
        color: #1a1a1a;
        line-height: 1;
        margin-bottom: 10px;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .stat-trend {
        font-size: 0.7rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 100px;
        display: inline-flex;
        align-items: center;
        background: rgba(0,0,0,0.03);
    }

    
    .recent-leads-card {
        border-radius: 30px;
        border: none;
        box-shadow: 0 15px 40px rgba(0,0,0,0.04);
        background: #fff;
    }

    .table thead th {
        background-color: #fcfcfd;
        border-bottom: 1px solid #f1f2f6;
        text-transform: uppercase;
        font-size: 0.7rem;
        letter-spacing: 1.5px;
        font-weight: 800;
        color: #bfbfbf;
        padding: 25px 20px;
    }
    .table tbody td {
        padding: 22px 20px;
        border-bottom: 1px solid #f8f9fa;
    }
    .status-badge {
        padding: 8px 18px;
        border-radius: 14px;
        font-size: 0.65rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
</style>

<div class="container-fluid pt-2">
    <!-- Stats Cards -->
    <div class="row mb-5">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card h-100 border-0">
            <div class="card-body p-3">
                <i class="fas fa-users card-icon-bg text-primary"></i>
                <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%); color: white; box-shadow: 0 10px 20px rgba(37, 117, 252, 0.2);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-label">Total Leads</div>
                <div class="stat-value"><?php echo $total_leads; ?></div>
                <div class="stat-trend text-primary">
                    <i class="fas fa-chart-line me-1"></i> Lifetime Activity
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card h-100 border-0">
            <div class="card-body p-3">
                <i class="fas fa-user-plus card-icon-bg text-info"></i>
                <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #21d4fd 0%, #b721ff 100%); color: white; box-shadow: 0 10px 20px rgba(33, 212, 253, 0.2);">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="stat-label">New Leads</div>
                <div class="stat-value"><?php echo $new_leads; ?></div>
                <div class="stat-trend text-info">
                    <i class="fas fa-clock me-1"></i> Awaiting Action
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card h-100 border-0">
            <div class="card-body p-3">
                <i class="fas fa-star card-icon-bg text-warning"></i>
                <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #fccb90 0%, #d57eeb 100%); color: white; box-shadow: 0 10px 20px rgba(213, 126, 235, 0.2);">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-label">Interested</div>
                <div class="stat-value"><?php echo $interested_leads; ?></div>
                <div class="stat-trend text-warning">
                    <i class="fas fa-fire me-1"></i> High Potential
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card h-100 border-0">
            <div class="card-body p-3">
                <i class="fas fa-check-double card-icon-bg text-success"></i>
                <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; box-shadow: 0 10px 20px rgba(67, 233, 123, 0.2);">
                    <i class="fas fa-check-double"></i>
                </div>
                <div class="stat-label">Closed Deals</div>
                <div class="stat-value"><?php echo $closed_deals; ?></div>
                <div class="stat-trend text-success">
                    <i class="fas fa-trophy me-1"></i> Successfully Done
                </div>
            </div>
        </div>
    </div>


</div>

<div class="row">
    <!-- Recent Leads Table -->
    <div class="col-lg-8 mb-4">
        <div class="card recent-leads-card shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="card-title fw-bold mb-0">Recent Activity</h5>
                <a href="leads.php" class="btn btn-sm btn-outline-danger">View All Leads</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Client Name</th>
                                <th>Date Added</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($pdo !== null) {
                                try {
                                    $stmt = $pdo->prepare("SELECT * FROM leads WHERE assigned_to = ? ORDER BY created_at DESC LIMIT 5");
                                    $stmt->execute([$agent_id]);
                                    $recent_leads = $stmt->fetchAll();
                                    
                                    if (count($recent_leads) > 0) {
                                        foreach ($recent_leads as $row) {
                                            $status_class = '';
                                            switch($row['status']) {
                                                case 'New': $status_class = 'bg-info text-white'; break;
                                                case 'Interested': $status_class = 'bg-success text-white'; break;
                                                case 'Follow-up': $status_class = 'bg-warning text-dark'; break;
                                                case 'Closed': $status_class = 'bg-dark text-white'; break;
                                                default: $status_class = 'bg-secondary text-white'; break;
                                            }
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar-sm me-3 bg-light text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px; border: 1px solid #dee2e6;">
                                                            <?php echo strtoupper(substr($row['name'], 0, 1)); ?>
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['name']); ?></div>
                                                            <div class="small text-muted"><?php echo htmlspecialchars($row['phone'] ?: 'No phone'); ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="small fw-semibold"><?php echo date('d M Y', strtotime($row['created_at'])); ?></div>
                                                    <div class="small text-muted"><?php echo date('h:i A', strtotime($row['created_at'])); ?></div>
                                                </td>
                                                <td><span class="status-badge <?php echo $status_class; ?> shadow-sm"><?php echo $row['status']; ?></span></td>
                                                <td class="text-end">
                                                    <a href="leads.php" class="btn btn-sm btn-light border shadow-sm" title="View Lead"><i class="fas fa-arrow-right text-primary"></i></a>
                                                </td>
                                            </tr>
                                            <?php
                                        }
                                    } else {
                                        echo "<tr><td colspan='4' class='text-center py-4 text-muted'>No recent leads found.</td></tr>";
                                    }
                                } catch (PDOException $e) {}
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions & Help -->
    <div class="col-lg-4 mb-4">
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
            <div class="card-body">
                <h5 class="fw-bold mb-3">Quick Actions</h5>
                <div class="d-grid gap-2">
                    <a href="leads.php" class="btn btn-primary text-start py-3 px-4 border-0 mb-2" style="background-color: #f0f4ff; color: #4e73df; border-radius: 12px;">
                        <i class="fas fa-plus-circle me-2"></i> Manage Active Leads
                    </a>
                    <a href="closed_deals.php" class="btn btn-success text-start py-3 px-4 border-0 mb-2" style="background-color: #e6fffa; color: #13855c; border-radius: 12px;">
                        <i class="fas fa-check-circle me-2"></i> My Closed Deals
                    </a>
                    <a href="../logout.php" class="btn btn-danger text-start py-3 px-4 border-0" style="background-color: #fff5f5; color: #e74a3b; border-radius: 12px;">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout Session
                    </a>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm bg-light" style="border-radius: 15px;">
            <div class="card-body p-4 text-center">
                <div class="mb-3 text-primary">
                    <i class="fas fa-headset fa-3x"></i>
                </div>
                <h5 class="fw-bold">Need Help?</h5>
                <p class="small text-muted mb-3">If you have any issues with lead management, contact your manager.</p>
                <a href="mailto:admin@crm.com" class="btn btn-sm btn-dark px-4">Contact Admin</a>
            </div>
        </div>
    </div>
</div>
</div>

<?php include '../views/partials/footer.php'; ?>