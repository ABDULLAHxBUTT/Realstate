<?php
session_start();
require_once 'config.php';
require_once 'mail_helper.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);

    if (!empty($email)) {
        if ($pdo === null) {
            $error = "Database connection failed!";
        } else {
            try {
                $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user) {
                    // Generate 6-digit OTP
                    $otp = sprintf("%06d", mt_rand(1, 999999));

                    // Save OTP to DB using MySQL's clock for consistent expiry
                    $update = $pdo->prepare("UPDATE users SET reset_otp = ?, otp_expiry = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = ?");
                    $update->execute([$otp, $user['id']]);

                    // Send Email using helper
                    if (sendResetOTP($email, $user['username'], $otp)) {
                        $_SESSION['reset_email'] = $email;
                        $_SESSION['debug_otp'] = $otp; // Local testing ke liye yahan dikhayenge
                        header("Location: verify_otp.php");
                        exit();
                    } else {
                        $error = "Email bhejte waqt masla hua. Meherbani karke mail_config.php check karein aur ensure karein ke App Password sahi hai.";
                    }
                } else {
                    $error = "No account found with that email address.";
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    } else {
        $error = "Please enter your email address.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - CRM Realstate</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            width: 100%;
            max-width: 400px;
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            background: white;
        }
        .brand-logo {
            font-size: 2.2rem;
            font-weight: 800;
            color: #7E061B;
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .form-control-lg {
            border-radius: 12px;
            font-size: 1rem;
            padding: 0.8rem 1rem;
        }
        .btn-reset {
            padding: 0.8rem;
            font-weight: 700;
            border-radius: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .back-to-login {
            text-decoration: none;
            color: #6c757d;
            font-size: 0.9rem;
            display: block;
            text-align: center;
            margin-top: 1.5rem;
        }
        .back-to-login:hover {
            color: #7E061B;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="brand-logo">
        <i class="fas fa-building me-2"></i>CRM Realstate
    </div>
    <h4 class="text-center mb-4 fw-bold">Forgot Password</h4>
    <p class="text-muted text-center mb-4">Enter your email and we'll send you an OTP to reset your password.</p>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="mb-4">
            <label for="email" class="form-label fw-semibold">Email Address</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="fas fa-envelope text-muted"></i></span>
                <input type="email" name="email" class="form-control form-control-lg border-start-0 bg-light" id="email" placeholder="name@example.com" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-reset w-100 shadow-sm" style="background-color: #7E061B; border-color: #7E061B;">
            Send OTP <i class="fas fa-paper-plane ms-2"></i>
        </button>
    </form>

    <a href="login.php" class="back-to-login">
        <i class="fas fa-long-arrow-alt-left me-1"></i> Back to Login
    </a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>