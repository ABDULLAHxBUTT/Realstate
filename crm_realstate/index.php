<?php
session_start();
require_once 'config.php';

// Fetch settings from DB
function getSiteSetting($pdo, $key, $default = '') {
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return ($row && !empty($row['setting_value'])) ? $row['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

$brand_name = getSiteSetting($pdo, 'brand_name', 'CRM Realstate');
$logo_path = getSiteSetting($pdo, 'logo_path', '');
$favicon_path = getSiteSetting($pdo, 'favicon_path', '');
$site_address = getSiteSetting($pdo, 'site_address', '123 Business Avenue, DXB');
$site_email = getSiteSetting($pdo, 'site_email', 'info@crmrealstate.com');
$site_phone = getSiteSetting($pdo, 'site_phone', '+971 50 000 0000');
$site_copyright = getSiteSetting($pdo, 'site_copyright', '© ' . date('Y') . ' ' . $brand_name . '. All rights reserved.');

$is_logged_in = isset($_SESSION['admin_id']);
$user_role = isset($_SESSION['admin_role']) ? $_SESSION['admin_role'] : '';
$dashboard_link = $is_logged_in ? app_role_dashboard_url($user_role) : app_login_url();
$login_link = app_login_url();
$home_link = app_home_url();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $brand_name; ?> - Modern Real Estate Management</title>
    <?php if (!empty($favicon_path)): ?>
        <link rel="icon" type="image/x-icon" href="<?php echo $favicon_path; ?>">
    <?php endif; ?>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #7E061B;
            --primary-dark: #5c0414;
            --accent-color: #ffd700;
            --dark-bg: #1a1a1a;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #2d3436;
            overflow-x: hidden;
        }
        /* Navbar Styling */
        .navbar {
            padding: 1rem 0;
            transition: all 0.3s;
            background-color: var(--dark-bg) !important;
        }
        .navbar-brand {
            font-weight: 800;
            font-size: 1.6rem;
            color: white !important;
        }
        .nav-link {
            color: rgba(255,255,255,0.8) !important;
            font-weight: 600;
            margin: 0 10px;
            transition: color 0.3s;
        }
        .nav-link:hover {
            color: var(--accent-color) !important;
        }
        /* Hero Section */
        .hero-section {
            position: relative;
            padding: 160px 0;
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1560518883-ce09059eeffa?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 90vh;
            display: flex;
            align-items: center;
            color: white;
        }
        .hero-title {
            font-size: 4rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.3);
        }
        .hero-subtitle {
            font-size: 1.25rem;
            opacity: 0.9;
            margin-bottom: 2.5rem;
            max-width: 600px;
        }
        /* Buttons */
        .btn-primary-custom {
            padding: 1rem 2.5rem;
            font-weight: 700;
            border-radius: 50px;
            background-color: var(--primary-color);
            border: none;
            color: white;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s;
            box-shadow: 0 10px 20px rgba(126, 6, 27, 0.3);
        }
        .btn-primary-custom:hover {
            transform: translateY(-5px);
            background-color: var(--primary-dark);
            color: white;
            box-shadow: 0 15px 30px rgba(126, 6, 27, 0.4);
        }
        .btn-outline-white {
            padding: 1rem 2.5rem;
            font-weight: 700;
            border-radius: 50px;
            border: 2px solid white;
            color: white;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s;
            margin-left: 15px;
        }
        .btn-outline-white:hover {
            background: white;
            color: var(--dark-bg);
        }
        /* Features */
        .section-tag {
            color: var(--primary-color);
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2px;
            display: block;
            margin-bottom: 1rem;
        }
        .feature-card {
            padding: 3rem 2rem;
            border-radius: 30px;
            border: none;
            background: white;
            box-shadow: 0 20px 60px rgba(0,0,0,0.05);
            transition: all 0.4s;
            height: 100%;
            position: relative; overflow: hidden;
        }
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 5px;
            background: var(--primary-color);
            transform: scaleX(0);
            transition: transform 0.4s;
        }
        .feature-card:hover {
            transform: translateY(-15px);
            box-shadow: 0 30px 70px rgba(0,0,0,0.1);
        }
        .feature-card:hover::before {
            transform: scaleX(1);
        }
        .feature-icon {
            width: 80px;
            height: 80px;
            background: var(--primary-light);
            color: var(--primary-color);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 2rem;
            transition: all 0.3s;
        }
        .feature-card:hover .feature-icon {
            background: var(--primary-color);
            color: white;
            transform: rotateY(360deg);
        }
        /* Footer */
        footer {
            background-color: var(--dark-bg);
            color: white;
            padding: 80px 0 30px;
        }
        .footer-link {
            color: rgba(255,255,255,0.6);
            text-decoration: none;
            transition: color 0.3s;
            display: block;
            margin-bottom: 10px;
        }
        .footer-link:hover {
            color: var(--accent-color);
        }
        .social-icon {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            transition: all 0.3s;
            color: white;
            text-decoration: none;
        }
        .social-icon:hover {
            background: var(--primary-color);
            transform: translateY(-5px);
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <?php if (!empty($logo_path) && file_exists($logo_path)): ?>
                <img src="<?php echo $logo_path; ?>" alt="Logo" class="me-2" style="max-height: 45px;">
            <?php else: ?>
                <i class="fas fa-building me-2 text-white"></i>
            <?php endif; ?>
            <span class="ms-1"><?php echo $brand_name; ?></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
                <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
                <?php if ($is_logged_in): ?>
                    <li class="nav-item ms-lg-3">
                        <a class="btn btn-primary-custom px-4" href="<?php echo $dashboard_link; ?>">
                            <i class="fas fa-th-large me-2"></i>Dashboard
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item ms-lg-3">
                        <a class="btn btn-primary-custom px-4" href="<?php echo htmlspecialchars($login_link); ?>">
                            <i class="fas fa-sign-in-alt me-2"></i>Partner Login
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <span class="badge rounded-pill px-3 py-2 mb-3" style="background: var(--primary-color);">PREMIUM REAL ESTATE SOLUTIONS</span>
                <h1 class="hero-title">Elevate Your Real Estate Business</h1>
                <p class="hero-subtitle">The all-in-one CRM platform designed specifically for real estate professionals to manage leads, properties, and sales with ease.</p>
                <div class="d-flex flex-wrap">
                    <a href="#features" class="btn btn-primary-custom mb-3">Explore Features</a>
                    <a href="<?php echo htmlspecialchars($login_link); ?>" class="btn btn-outline-white mb-3">Get Started</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section id="features" class="py-5" style="background-color: #fcfcfc;">
    <div class="container py-5">
        <div class="text-center mb-5">
            <span class="section-tag">Why Choose Us</span>
            <h2 class="display-5 fw-bold">Powerful Features for Growth</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-users-cog"></i></div>
                    <h4 class="fw-bold mb-3">Lead Management</h4>
                    <p class="text-muted">Track and nurture your leads from first contact to closing. Never miss an opportunity with our smart notification system.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-house-user"></i></div>
                    <h4 class="fw-bold mb-3">Property Portfolio</h4>
                    <p class="text-muted">Manage all your listings in one place. High-quality image support and detailed property tracking for your entire inventory.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-chart-pie"></i></div>
                    <h4 class="fw-bold mb-3">Advanced Analytics</h4>
                    <p class="text-muted">Get deep insights into your business performance. Real-time reports on sales, agent productivity, and lead conversion.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="about" class="py-5">
    <div class="container py-5">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <img src="https://images.unsplash.com/photo-1582408921715-18e7806365c1?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Modern Building" class="img-fluid rounded-4 shadow-lg">
            </div>
            <div class="col-lg-6 ps-lg-5">
                <span class="section-tag">About Platform</span>
                <h2 class="display-5 fw-bold mb-4">The Future of Property Management</h2>
                <p class="lead text-muted mb-4">Our CRM is built with one goal: to simplify the complex world of real estate. We empower agents and managers with tools that actually work.</p>
                <ul class="list-unstyled">
                    <li class="mb-3 d-flex align-items-center">
                        <i class="fas fa-check-circle text-success me-3 fa-lg"></i>
                        <span class="fw-semibold">Role-based Access Control for Teams</span>
                    </li>
                    <li class="mb-3 d-flex align-items-center">
                        <i class="fas fa-check-circle text-success me-3 fa-lg"></i>
                        <span class="fw-semibold">Automated Salary & Commission Tracking</span>
                    </li>
                    <li class="mb-3 d-flex align-items-center">
                        <i class="fas fa-check-circle text-success me-3 fa-lg"></i>
                        <span class="fw-semibold">Secure Cloud-based Lead Database</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-lg-4">
                <a class="navbar-brand d-flex align-items-center mb-4" href="#">
                    <?php if (!empty($logo_path) && file_exists($logo_path)): ?>
                        <img src="<?php echo $logo_path; ?>" alt="Logo" class="me-2" style="max-height: 40px;">
                    <?php else: ?>
                        <i class="fas fa-building me-2 text-white"></i>
                    <?php endif; ?>
                    <span class="text-white"><?php echo $brand_name; ?></span>
                </a>
                <p style="color: rgba(255,255,255,0.6);">Leading real estate management solution helping businesses grow and scale with modern technology.</p>
                <div class="mt-4">
                    <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 ms-lg-auto">
                <h5 class="fw-bold mb-4">Quick Links</h5>
                <a href="<?php echo htmlspecialchars($home_link); ?>" class="footer-link">Home</a>
                <a href="#features" class="footer-link">Features</a>
                <a href="#about" class="footer-link">About Us</a>
                <a href="<?php echo htmlspecialchars($login_link); ?>" class="footer-link">Login</a>
            </div>
            <div class="col-lg-2 col-md-4">
                <h5 class="fw-bold mb-4">Support</h5>
                <a href="#" class="footer-link">Documentation</a>
                <a href="#" class="footer-link">Help Center</a>
                <a href="#" class="footer-link">Contact Support</a>
                <a href="#" class="footer-link">Privacy Policy</a>
            </div>
            <div class="col-lg-3 col-md-4">
                <h5 class="fw-bold mb-4">Contact Info</h5>
                <p class="mb-2" style="color: rgba(255,255,255,0.7);"><i class="fas fa-map-marker-alt me-2 text-primary"></i> <?php echo htmlspecialchars($site_address); ?></p>
                <p class="mb-2" style="color: rgba(255,255,255,0.7);"><i class="fas fa-envelope me-2 text-primary"></i> <?php echo htmlspecialchars($site_email); ?></p>
                <p class="mb-2" style="color: rgba(255,255,255,0.7);"><i class="fas fa-phone me-2 text-primary"></i> <?php echo htmlspecialchars($site_phone); ?></p>
            </div>
        </div>
        <hr style="background: rgba(255,255,255,0.1);">
        <div class="row mt-4">
            <div class="col-md-6 text-center text-md-start">
                <p class="small mb-0" style="color: rgba(255,255,255,0.5);"><?php echo htmlspecialchars($site_copyright); ?></p>
            </div>
        </div>
    </div>
</footer>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include __DIR__ . '/includes/app_config_script.php'; ?>
</body>
</html>
