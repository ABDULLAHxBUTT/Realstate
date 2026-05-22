<?php 
$page_heading = 'Administration Panel';
include '../views/partials/header.php'; 

// Fetch real counts for dashboard
$total_properties = 0;
$total_flats = 0;
$total_expenses = 0;
$total_sales = 0;
$bookings = [];

if ($pdo !== null) {
    try {
        $total_properties = $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn();
        $total_flats = $pdo->query("SELECT COUNT(*) FROM property_units")->fetchColumn();
        $total_expenses = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses")->fetchColumn();
        $total_sales = $pdo->query("SELECT COALESCE(SUM(total_selling_price), 0) FROM bookings WHERE status != 'Cancelled'")->fetchColumn();
        
        $bookings_stmt = $pdo->query("SELECT b.*, c.name AS customer_name, p.title AS property_name, pu.unit_number, pu.unit_type
            FROM bookings b
            LEFT JOIN customers c ON b.customer_id = c.id
            LEFT JOIN properties p ON b.property_id = p.id
            LEFT JOIN property_units pu ON b.flat_id = pu.id
            ORDER BY b.booking_date DESC LIMIT 6");
        $bookings = $bookings_stmt->fetchAll();
    } catch (PDOException $e) {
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

    @media (max-width: 767.98px) {
        .summary-cards-row {
            flex-wrap: nowrap;
            overflow-x: hidden;
            gap: 6px;
            margin-bottom: 1.5rem !important;
            padding-bottom: 0;
        }
        .summary-cards-row > [class*="col-"] {
            flex: 0 0 calc(25% - 5px);
            max-width: calc(25% - 5px);
            min-width: 0;
            padding-right: 0;
            padding-left: 0;
        }
        .summary-cards-row .card-body {
            padding: 8px !important;
        }
        .summary-cards-row .stat-value {
            font-size: 0.9rem;
            margin-bottom: 6px;
        }
        .summary-cards-row .stat-label {
            font-size: 0.58rem;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }
        .summary-cards-row .stat-trend {
            font-size: 0.54rem;
            padding: 2px 5px;
        }
        .summary-cards-row .stat-trend {
            display: none !important;
        }
        .summary-cards-row .stat-icon-wrapper {
            width: 24px;
            height: 24px;
            font-size: 10px;
            margin-bottom: 6px;
            border-radius: 8px;
        }
        .summary-cards-row .card-icon-bg {
            font-size: 2.2rem;
        }
    }
</style>

<div class="container-fluid pt-2">
    <div class="row g-4 mb-5 summary-cards-row">
        <div class="col-md-3">
            <div class="card stat-card border-0 h-100">
                <div class="card-body p-3">
                    <i class="fas fa-city card-icon-bg text-primary"></i>
                    <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%); color: white; box-shadow: 0 10px 20px rgba(37, 117, 252, 0.2);">
                        <i class="fas fa-city"></i>
                    </div>
                    <div class="stat-label">Properties</div>
                    <div class="stat-value"><?php echo number_format($total_properties); ?></div>
                    <div class="stat-trend text-primary">
                        <i class="fas fa-building me-1"></i> Projects
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card border-0 h-100">
                <div class="card-body p-3">
                    <i class="fas fa-door-open card-icon-bg text-success"></i>
                    <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; box-shadow: 0 10px 20px rgba(67, 233, 123, 0.2);">
                        <i class="fas fa-door-open"></i>
                    </div>
                    <div class="stat-label">Total Flats</div>
                    <div class="stat-value"><?php echo number_format($total_flats); ?></div>
                    <div class="stat-trend text-success">
                        <i class="fas fa-home me-1"></i> Units
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card border-0 h-100">
                <div class="card-body p-3">
                    <i class="fas fa-coins card-icon-bg text-danger"></i>
                    <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); color: white; box-shadow: 0 10px 20px rgba(238, 90, 36, 0.2);">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stat-label">Expenses</div>
                    <div class="stat-value">Rs <?php echo number_format($total_expenses); ?></div>
                    <div class="stat-trend text-danger">
                        <i class="fas fa-money-bill-wave me-1"></i> Spent
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card border-0 h-100">
                <div class="card-body p-3">
                    <i class="fas fa-chart-bar card-icon-bg text-success"></i>
                    <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #00b09b 0%, #96c93d 100%); color: white; box-shadow: 0 10px 20px rgba(150, 201, 61, 0.2);">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <div class="stat-label">Sales</div>
                    <div class="stat-value">Rs <?php echo number_format($total_sales); ?></div>
                    <div class="stat-trend text-success">
                        <i class="fas fa-chart-line me-1"></i> Revenue
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-lg-8">
            <div class="card recent-table border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">Latest Bookings</h5>
                    <a href="booking.php" class="btn btn-sm btn-dark px-3 rounded-pill">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Date</th>
                                    <th>Customer</th>
                                    <th>Property</th>
                                    <th>Flat</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookings as $row): ?>
                                <?php
                                    $badge_class = 'bg-light text-dark';
                                    switch($row['status']) {
                                        case 'Booked': $badge_class = 'bg-success bg-opacity-10 text-success'; break;
                                        case 'Completed': $badge_class = 'bg-primary bg-opacity-10 text-primary'; break;
                                        case 'Cancelled': $badge_class = 'bg-danger bg-opacity-10 text-danger'; break;
                                    }
                                ?>
                                <tr>
                                    <td class="ps-4"><small class="text-muted"><?php echo date('d M, Y', strtotime($row['booking_date'])); ?></small></td>
                                    <td><div class="fw-bold"><?php echo htmlspecialchars($row['customer_name'] ?? 'N/A'); ?></div></td>
                                    <td><span class="text-truncate d-inline-block" style="max-width: 150px;"><?php echo htmlspecialchars($row['property_name'] ?? 'N/A'); ?></span></td>
                                    <td><span class="badge bg-primary"><?php echo htmlspecialchars($row['unit_number'] ?? 'N/A'); ?></span></td>
                                    <td><span class="fw-bold">Rs <?php echo number_format($row['total_selling_price']); ?></span></td>
                                    <td><span class="status-badge <?php echo $badge_class; ?>"><?php echo $row['status']; ?></span></td>
                                </tr>
                                <?php endforeach; ?>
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
                            <div class="bg-primary bg-opacity-10 p-2 rounded-2 me-3">
                                <i class="fas fa-building text-primary"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark small">Properties</div>
                                <div class="text-muted" style="font-size: 0.7rem;">Manage all properties</div>
                            </div>
                        </a>
                        <a href="all_flats.php" class="btn btn-light text-start py-3 px-3 rounded-3 shadow-sm border-0 d-flex align-items-center">
                            <div class="bg-success bg-opacity-10 p-2 rounded-2 me-3">
                                <i class="fas fa-door-open text-success"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark small">All Flats</div>
                                <div class="text-muted" style="font-size: 0.7rem;">View all units</div>
                            </div>
                        </a>
                        <a href="new_booking.php" class="btn btn-light text-start py-3 px-3 rounded-3 shadow-sm border-0 d-flex align-items-center">
                            <div class="bg-warning bg-opacity-10 p-2 rounded-2 me-3">
                                <i class="fas fa-file-contract text-warning"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark small">New Booking</div>
                                <div class="text-muted" style="font-size: 0.7rem;">Create new booking</div>
                            </div>
                        </a>
                        <a href="expenses.php" class="btn btn-light text-start py-3 px-3 rounded-3 shadow-sm border-0 d-flex align-items-center">
                            <div class="bg-danger bg-opacity-10 p-2 rounded-2 me-3">
                                <i class="fas fa-coins text-danger"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark small">Expenses</div>
                                <div class="text-muted" style="font-size: 0.7rem;">Add expense</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../views/partials/footer.php'; ?>
