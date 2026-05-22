<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__, 2) . '/config.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    redirect_to_login();
}

$role = isset($_SESSION['admin_role']) ? strtolower(trim($_SESSION['admin_role'])) : '';
$current_page = basename($_SERVER['PHP_SELF']);
$script_path = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');
$in_investor_area = strpos($script_path, '/investor/') !== false;

require_once dirname(__DIR__, 2) . '/includes/investor_helpers.php';
ensureInvestorPortalSchema($pdo);

if ($role === 'investor' && !$in_investor_area) {
    header('Location: ' . app_role_dashboard_url('investor'));
    exit;
}
if ($role !== 'investor' && $in_investor_area) {
    header('Location: ' . app_role_dashboard_url($role));
    exit;
}

// Fetch settings from DB
function getHeaderSetting($pdo, $key, $default = '') {
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return ($row && !empty($row['setting_value'])) ? $row['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

$sidebar_brand = getHeaderSetting($pdo, 'brand_name', 'CRM Realstate');
$sidebar_logo = getHeaderSetting($pdo, 'logo_path', '');
$favicon_path = getHeaderSetting($pdo, 'favicon_path', '');

// Relative path from current script to CRM app root (assets, etc.)
$base_path = app_rel_to_app_root();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo $sidebar_brand; ?></title>
    <?php if (!empty($favicon_path)): ?>
        <link rel="icon" type="image/x-icon" href="<?php echo $base_path . $favicon_path; ?>">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    
    <!-- JS Scripts (Moved to header for early availability) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary-color: #7E061B;
            --primary-dark: #5c0414;
            --primary-light: rgba(126, 6, 27, 0.1);
        }
        body { background-color: #f4f7f6; }
        .sidebar {
            height: 100vh;
            background: linear-gradient(180deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            position: fixed;
            width: 260px;
            z-index: 1000;
            overflow-y: auto;
            transition: all 0.3s;
        }
        .sidebar-header {
            background: rgba(0,0,0,0.1);
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 12px 15px;
            margin: 3px 10px;
            border-radius: 8px;
            transition: all 0.3s;
            font-size: 0.9rem;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
        }
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .sidebar-category {
            padding: 15px 15px 5px 25px;
            font-size: 0.7rem;
            font-weight: 600;
            color: rgba(255,255,255,0.4);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .main-content { margin-left: 260px; min-height: 100vh; transition: all 0.3s; }
        .top-navbar {
            position: sticky;
            top: 0;
            z-index: 999;
            background-color: var(--primary-color);
            padding: 10px 20px;
        }
        .content-wrapper { padding: 10px 20px; }
        .user-avatar {
            width: 35px; height: 35px;
            background: white; color: var(--primary-color);
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-weight: 700;
        }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .navbar-brand { margin-left: 55px !important; }
        }
        @media (min-width: 769px) {
            .navbar-brand { margin-left: 0 !important; }
        }
    </style>
    <?php include dirname(__DIR__, 2) . '/includes/app_config_script.php'; ?>
</head>
<body>

<!-- Mobile Toggle -->
<button class="btn btn-dark d-md-none position-fixed" style="z-index: 1001; top: 10px; left: 10px;" onclick="document.getElementById('sidebar').classList.toggle('active')">
    <i class="fas fa-bars"></i>
</button>

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="main-content">
    <!-- Top Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm top-navbar">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold">
                <?php 
                if (isset($page_heading)) {
                    echo htmlspecialchars($page_heading);
                } else {
                    echo ($role == 'admin') ? 'Admin Panel' : 'Agent Portal';
                }
                ?>
            </span>
            <div class="ms-auto d-flex align-items-center text-white">
                <span class="me-3 d-none d-md-inline fw-bold"><?php echo isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'User'; ?> (<?php echo ucfirst($role); ?>)</span>
                <div class="user-avatar">
                    <?php echo strtoupper(substr(isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'U', 0, 1)); ?>
                </div>
            </div>
        </div>
    </nav>
    <div class="content-wrapper">