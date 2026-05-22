<?php 
$page_heading = 'Manager Dashboard';
include '../views/partials/header.php'; 

// Role Check: Only Manager and Admin can access this folder
if ($role != 'manager' && $role != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Fetch real counts for dashboard
$total_leads = 0;
$total_properties = 0;
$new_leads = 0;
$total_revenue = 0;

if ($pdo !== null) {
    try {
        $total_leads = $pdo->query("SELECT COUNT(*) FROM leads")->fetchColumn();
        $new_leads = $pdo->query("SELECT COUNT(*) FROM leads WHERE status = 'New'")->fetchColumn();
        $total_revenue = $pdo->query("SELECT SUM(closing_amount) FROM leads WHERE status = 'Closed'")->fetchColumn() ?: 0;
        $total_properties = $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn();
    } catch (PDOException $e) {
        // Fallback to 0 if tables don't exist yet
    }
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

    
    .recent-table {
        border-radius: 30px;
        overflow: hidden;
        box-shadow: 0 15px 40px rgba(0,0,0,0.04);
        background: #fff;
        border: none;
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

<div class="container-fluid pt-2 pb-4">
    <!-- Stats Row -->
    <div class="row g-4 mb-5">
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card border-0 h-100">
                <div class="card-body p-3">
                    <i class="fas fa-users card-icon-bg text-primary"></i>
                    <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%); color: white; box-shadow: 0 10px 20px rgba(37, 117, 252, 0.2);">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-label">Total Leads</div>
                    <div class="stat-value"><?php echo $total_leads; ?></div>
                    <div class="stat-trend text-primary">
                        <i class="fas fa-chart-line me-1"></i> Team Overview
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card border-0 h-100">
                <div class="card-body p-3">
                    <i class="fas fa-user-plus card-icon-bg text-info"></i>
                    <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #21d4fd 0%, #b721ff 100%); color: white; box-shadow: 0 10px 20px rgba(33, 212, 253, 0.2);">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="stat-label">New Leads</div>
                    <div class="stat-value"><?php echo $new_leads; ?></div>
                    <div class="stat-trend text-info">
                        <i class="fas fa-clock me-1"></i> Recent Inflow
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card border-0 h-100">
                <div class="card-body p-3">
                    <i class="fas fa-building card-icon-bg text-success"></i>
                    <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; box-shadow: 0 10px 20px rgba(67, 233, 123, 0.2);">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="stat-label">Total Properties</div>
                    <div class="stat-value"><?php echo $total_properties; ?></div>
                    <div class="stat-trend text-success">
                        <i class="fas fa-city me-1"></i> Portfolio Size
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card border-0 h-100">
                <div class="card-body p-3">
                    <i class="fas fa-coins card-icon-bg text-warning"></i>
                    <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #fccb90 0%, #d57eeb 100%); color: white; box-shadow: 0 10px 20px rgba(213, 126, 235, 0.2);">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stat-label">Revenue</div>
                    <div class="stat-value">AED <?php echo number_format($total_revenue); ?></div>
                    <div class="stat-trend text-warning">
                        <i class="fas fa-money-bill-wave me-1"></i> Total Sales
                    </div>
                </div>
            </div>
        </div>

    </div>


    <div class="row">
        <div class="col-lg-8">
            <div class="card recent-table border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">Latest Lead Activity</h5>
                    <a href="leads.php" class="btn btn-sm btn-dark px-3 rounded-pill">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Date</th>
                                    <th>Client</th>
                                    <th>Property</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($pdo !== null) {
                                    try {
                                        $query = "SELECT l.*, p.title as property_title 
                                                  FROM leads l 
                                                  LEFT JOIN property_leads pl ON l.id = pl.lead_id 
                                                  LEFT JOIN properties p ON pl.property_id = p.id
                                                  ORDER BY l.created_at DESC LIMIT 6";
                                        $stmt = $pdo->query($query);
                                        while ($row = $stmt->fetch()) {
                                            $badge_class = 'bg-light text-dark';
                                            switch($row['status']) {
                                                case 'New': $badge_class = 'bg-primary bg-opacity-10 text-primary'; break;
                                                case 'Interested': $badge_class = 'bg-success bg-opacity-10 text-success'; break;
                                                case 'Closed': $badge_class = 'bg-dark text-white'; break;
                                                case 'Lost': $badge_class = 'bg-danger bg-opacity-10 text-danger'; break;
                                                case 'Follow-up': $badge_class = 'bg-warning bg-opacity-10 text-warning'; break;
                                            }
                                            
                                            echo "<tr>";
                                            echo "<td class='ps-4'><small class='text-muted'>" . date('d M, Y', strtotime($row['created_at'])) . "</small></td>";
                                            echo "<td><div class='fw-bold'>" . htmlspecialchars($row['name']) . "</div><small class='text-muted'>" . $row['phone'] . "</small></td>";
                                            echo "<td><span class='text-truncate d-inline-block' style='max-width: 150px;'>" . htmlspecialchars($row['property_title'] ?: 'General Inquiry') . "</span></td>";
                                            echo "<td><span class='status-badge {$badge_class}'>" . $row['status'] . "</span></td>";
                                            echo "</tr>";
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
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4" style="background: #7E061B; color: white;">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">Quick Actions</h5>
                    <div class="d-grid gap-3">
                        <a href="properties.php" class="btn btn-light text-start py-3 px-3 rounded-3 shadow-sm border-0 d-flex align-items-center">
                            <div class="bg-success bg-opacity-10 p-2 rounded-2 me-3">
                                <i class="fas fa-building text-success"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark small">Add Property</div>
                                <div class="text-muted" style="font-size: 0.7rem;">List a new property unit</div>
                            </div>
                        </a>
                        <a href="reports.php" class="btn btn-light text-start py-3 px-3 rounded-3 shadow-sm border-0 d-flex align-items-center">
                            <div class="bg-warning bg-opacity-10 p-2 rounded-2 me-3">
                                <i class="fas fa-chart-pie text-warning"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark small">View Reports</div>
                                <div class="text-muted" style="font-size: 0.7rem;">Analyze sales performance</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php
    $unassigned_count = $pdo->query("SELECT COUNT(*) FROM leads WHERE assigned_to IS NULL")->fetchColumn();
    if ($unassigned_count > 0):
    ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex align-items-center p-4">
                <div class="bg-warning bg-opacity-10 p-3 rounded-circle me-4">
                    <i class="fas fa-exclamation-triangle text-warning fa-2x"></i>
                </div>
                <div class="flex-grow-1">
                    <h5 class="fw-bold mb-1">Unassigned Leads Alert</h5>
                    <p class="mb-0 text-muted">There are <strong><?php echo $unassigned_count; ?></strong> leads waiting for assignment. Please distribute them to agents.</p>
                </div>
                <a href="leads.php?assigned_to=unassigned" class="btn btn-warning px-4 rounded-pill fw-bold">Distribute Now</a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Agent Performance Monitor -->
    <div class="row mt-4" id="performance">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark">Agent Performance Monitor</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th>Agent</th>
                                    <th>Total Leads</th>
                                    <th>Closed Deals</th>
                                    <th>Conversion Rate</th>
                                    <th>Total Revenue</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $agents_query = "SELECT u.id, u.username, 
                                                COUNT(l.id) as total_leads,
                                                SUM(CASE WHEN l.status = 'Closed' THEN 1 ELSE 0 END) as closed_leads,
                                                SUM(CASE WHEN l.status = 'Closed' THEN l.closing_amount ELSE 0 END) as total_revenue
                                                FROM users u
                                                LEFT JOIN leads l ON u.id = l.assigned_to
                                                WHERE u.role = 'sales_agent'
                                                GROUP BY u.id";
                                $stmt = $pdo->query($agents_query);
                                while ($agent = $stmt->fetch()) {
                                    $conversion = $agent['total_leads'] > 0 ? round(($agent['closed_leads'] / $agent['total_leads']) * 100, 1) : 0;
                                    echo "<tr>";
                                    echo "<td><div class='fw-bold'>" . htmlspecialchars($agent['username']) . "</div></td>";
                                    echo "<td>" . $agent['total_leads'] . "</td>";
                                    echo "<td>" . $agent['closed_leads'] . "</td>";
                                    echo "<td>
                                            <div class='progress' style='height: 10px; width: 100px;'>
                                                <div class='progress-bar bg-success' role='progressbar' style='width: {$conversion}%'></div>
                                            </div>
                                            <small class='text-muted'>{$conversion}%</small>
                                          </td>";
                                    echo "<td>AED " . number_format($agent['total_revenue']) . "</td>";
                                    echo "<td><a href='leads.php?assigned_to={$agent['id']}' class='btn btn-sm btn-outline-primary rounded-pill px-3'>View Leads</a></td>";
                                    echo "</tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../views/partials/footer.php'; ?>