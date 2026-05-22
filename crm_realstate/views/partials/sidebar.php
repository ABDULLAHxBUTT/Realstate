<!-- Sidebar -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-header d-flex align-items-center">
        <div class="logo-icon me-3">
            <?php 
            $sidebar_logo = $sidebar_logo ?? '';
            $base_path = $base_path ?? '';
            if (!empty($sidebar_logo) && file_exists(dirname(__DIR__, 2) . '/' . $sidebar_logo)): ?>
                <img src="<?php echo $base_path . $sidebar_logo; ?>" alt="Logo" style="max-height: 40px;">
            <?php else: ?>
                <i class="fas fa-building fa-lg text-white"></i>
            <?php endif; ?>
        </div>
        <div class="brand-name fw-bold text-white"><?php echo htmlspecialchars($sidebar_brand ?? 'CRM Realstate'); ?></div>
    </div>

    <ul class="nav flex-column mt-3">
        <?php $current_page = $current_page ?? ''; $role = $role ?? ''; ?>

        <?php if ($role === 'investor'): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'expenses.php') ? 'active' : ''; ?>" href="expenses.php">
                    <i class="fas fa-file-invoice-dollar me-2"></i> Expenses
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'bookings.php') ? 'active' : ''; ?>" href="bookings.php">
                    <i class="fas fa-file-contract me-2"></i> Bookings
                </a>
            </li>
        <?php else: ?>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>" href="dashboard.php">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'settings.php') ? 'active' : ''; ?>" href="settings.php">
                <i class="fas fa-cog me-2"></i> Settings
            </a>
        </li>

        <?php if ($role == 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'properties.php') ? 'active' : ''; ?>" href="properties.php">
                    <i class="fas fa-home me-2"></i> Properties
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'all_flats.php') ? 'active' : ''; ?>" href="all_flats.php">
                    <i class="fas fa-door-open me-2"></i> All Flats
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'vendors.php') ? 'active' : ''; ?>" href="vendors.php">
                    <i class="fas fa-truck me-2"></i> Vendors
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'investors.php') ? 'active' : ''; ?>" href="investors.php">
                    <i class="fas fa-user-tie me-2"></i> Investors
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'customers.php') ? 'active' : ''; ?>" href="customers.php">
                    <i class="fas fa-users me-2"></i> Customers
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'booking.php') ? 'active' : ''; ?>" href="booking.php">
                    <i class="fas fa-file-contract me-2"></i> Bookings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'new_booking.php') ? 'active' : ''; ?>" href="new_booking.php">
                    <i class="fas fa-plus-circle me-2"></i> New Booking
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'expenses.php') ? 'active' : ''; ?>" href="expenses.php">
                    <i class="fas fa-file-invoice-dollar me-2"></i> Expenses
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'user_management.php') ? 'active' : ''; ?>" href="user_management.php">
                    <i class="fas fa-users me-2"></i> Manage Users
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo htmlspecialchars(app_acc_index_url()); ?>">
                    <i class="fas fa-calculator me-2"></i> Accounting
                </a>
            </li>
        <?php endif; ?>
        <?php endif; ?>

        <li class="nav-item mt-4">
            <a class="nav-link" href="logout.php">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
            </a>
        </li>
    </ul>
</nav>