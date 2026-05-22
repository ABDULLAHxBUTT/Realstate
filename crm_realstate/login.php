<?php
session_start();
require_once 'config.php';

// Fetch settings from DB
function getLoginSetting($pdo, $key, $default = '') {
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return ($row && !empty($row['setting_value'])) ? $row['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

$brand_name = getLoginSetting($pdo, 'brand_name', 'CRM Realstate');
$logo_path = getLoginSetting($pdo, 'logo_path', '');
$favicon_path = getLoginSetting($pdo, 'favicon_path', '');
$home_link = app_home_url();

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    $role = isset($_SESSION['admin_role']) ? $_SESSION['admin_role'] : '';
    header('Location: ' . app_role_dashboard_url($role));
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    if (!empty($email) && !empty($password)) {
        if ($pdo === null) {
            $error = "Database connection failed! Please check your database settings.";
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    $detected_role = strtolower(trim($user['role']));
                    if ($detected_role === 'investor' && (int)($user['investor_id'] ?? 0) <= 0) {
                        $error = "Investor portal is not configured. Contact administrator.";
                    } else {
                    $_SESSION['admin_id'] = $user['id'];
                    $_SESSION['admin_username'] = $user['username'];
                    $_SESSION['admin_email'] = $user['email'];
                    $detected_role = strtolower(trim($user['role']));
                    $_SESSION['admin_role'] = $detected_role;
                    if ($detected_role === 'investor') {
                        $_SESSION['investor_id'] = (int)($user['investor_id'] ?? 0);
                    } else {
                        unset($_SESSION['investor_id']);
                    }
                    
                    header('Location: ' . app_role_dashboard_url($detected_role));
                    exit();
                    }
                } else {
                    $error = "Invalid email or password!";
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    } else {
        $error = "Please fill in all fields!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo $brand_name; ?></title>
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
            --primary-light: rgba(126, 6, 27, 0.1);
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f4f7f6;
            height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .login-wrapper {
            display: flex;
            width: 1000px;
            height: 650px;
            background: white;
            border-radius: 30px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            overflow: hidden;
        }
        /* Left Side: Image/Info */
        .login-side-info {
            flex: 1;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            padding: 60px;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }
        .login-side-info::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: url('https://images.unsplash.com/photo-1560518883-ce09059eeffa?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80');
            background-size: cover;
            background-position: center;
            opacity: 0.2;
        }
        .info-content {
            position: relative;
            z-index: 1;
        }
        .info-title {
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 20px;
        }
        .info-text {
            font-size: 1.1rem;
            opacity: 0.9;
            line-height: 1.6;
        }

        /* Right Side: Form */
        .login-side-form {
            flex: 1;
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .brand-section {
            text-align: center;
            margin-bottom: 40px;
        }
        .brand-logo-img {
            max-height: 60px;
            margin-bottom: 15px;
        }
        .brand-name-text {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--primary-color);
            margin: 0;
        }
        .form-label {
            font-weight: 700;
            color: #444;
            font-size: 0.9rem;
        }
        .input-group-text {
            background: transparent;
            border-right: none;
            color: #999;
        }
        .form-control {
            border-left: none;
            padding: 12px;
            font-size: 0.95rem;
            border-radius: 0 10px 10px 0;
        }
        .form-control:focus {
            box-shadow: none;
            border-color: #dee2e6;
        }
        .input-group:focus-within .input-group-text {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }
        .input-group:focus-within .form-control {
            border-color: var(--primary-color);
        }
        .btn-login {
            background: var(--primary-color);
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 700;
            color: white;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s;
            margin-top: 10px;
        }
        .btn-login:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(126, 6, 27, 0.2);
        }
        .forgot-link {
            color: #666;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            transition: color 0.3s;
        }
        .forgot-link:hover {
            color: var(--primary-color);
        }
        .error-alert {
            background: #fff5f5;
            border-left: 4px solid #f56565;
            color: #c53030;
            padding: 12px 15px;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
        }

        @media (max-width: 1050px) {
            .login-wrapper { width: 95%; height: auto; flex-direction: column; }
            .login-side-info { padding: 40px; }
            .login-side-form { padding: 40px; }
            .info-title { font-size: 1.8rem; }
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <!-- Left Info Side -->
    <div class="login-side-info d-none d-lg-flex">
        <div class="info-content">
            <h2 class="info-title">Welcome Back to <br><?php echo $brand_name; ?></h2>
            <p class="info-text">Empowering real estate professionals with smart tools for modern property management and lead tracking.</p>
            <div class="mt-5">
                <div class="d-flex align-items-center mb-3">
                    <i class="fas fa-check-circle me-3"></i>
                    <span>Manage Leads Seamlessly</span>
                </div>
                <div class="d-flex align-items-center mb-3">
                    <i class="fas fa-check-circle me-3"></i>
                    <span>Track Sales & Analytics</span>
                </div>
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle me-3"></i>
                    <span>Agent & Manager Portals</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Form Side -->
    <div class="login-side-form">
        <div class="brand-section">
            <?php if (!empty($logo_path) && file_exists($logo_path)): ?>
                <img src="<?php echo $logo_path; ?>" alt="Logo" class="brand-logo-img">
            <?php else: ?>
                <i class="fas fa-building fa-3x mb-2" style="color: var(--primary-color);"></i>
            <?php endif; ?>
            <h1 class="brand-name-text"><?php echo $brand_name; ?></h1>
            <p class="text-muted small fw-semibold mt-1">Please sign in to your account</p>
        </div>

        <?php if ($error): ?>
            <div class="error-alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="mb-4">
                <label class="form-label">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="admin@example.com" required>
                </div>
            </div>

            <div class="mb-4">
                <div class="d-flex justify-content-between">
                    <label class="form-label">Password</label>
                    <a href="forgot_password.php" class="forgot-link">Forgot?</a>
                </div>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
                    <button class="btn border-start-0 border" style="border-radius: 0 10px 10px 0; border-color: #dee2e6; color: #999;" type="button" onclick="togglePass()">
                        <i class="fas fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-login w-100">
                Sign In <i class="fas fa-arrow-right ms-2"></i>
            </button>
        </form>

        <div class="text-center mt-4">
            <p class="text-muted small">Don't have access? Contact your administrator.</p>
            <a href="<?php echo htmlspecialchars($home_link); ?>" class="small text-decoration-none" style="color: var(--primary-color);">
                <i class="fas fa-arrow-left me-1"></i> Back to home
            </a>
        </div>
    </div>
</div>

<script>
function togglePass() {
    const passInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');
    if (passInput.type === 'password') {
        passInput.type = 'text';
        eyeIcon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        passInput.type = 'password';
        eyeIcon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>

<?php include __DIR__ . '/includes/app_config_script.php'; ?>

</body>
</html>
