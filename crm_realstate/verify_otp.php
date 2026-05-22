<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

$error = "";
$email = $_SESSION['reset_email'];
$debug_otp = isset($_SESSION['debug_otp']) ? $_SESSION['debug_otp'] : "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $otp = trim($_POST['otp']);

    if (!empty($otp)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND reset_otp = ? AND otp_expiry > NOW()");
            $stmt->execute([$email, $otp]);
            $user = $stmt->fetch();

            if ($user) {
                $_SESSION['otp_verified'] = true;
                header("Location: reset_password.php");
                exit();
            } else {
                $error = "Invalid or expired OTP code.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = "Please enter the OTP code.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - CRM Realstate</title>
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
            font-size: 1.5rem;
            padding: 0.8rem 1rem;
            text-align: center;
            letter-spacing: 5px;
        }
        .btn-verify {
            padding: 0.8rem;
            font-weight: 700;
            border-radius: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .back-to-forgot {
            text-decoration: none;
            color: #6c757d;
            font-size: 0.9rem;
            display: block;
            text-align: center;
            margin-top: 1.5rem;
        }
        .back-to-forgot:hover {
            color: #7E061B;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="brand-logo">
        <i class="fas fa-building me-2"></i>CRM Realstate
    </div>
    <h4 class="text-center mb-4 fw-bold">Verify OTP</h4>
    <p class="text-muted text-center mb-4">We've sent a 6-digit code to <strong><?php echo htmlspecialchars($email); ?></strong>.</p>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="mb-4">
            <label for="otp" class="form-label fw-semibold">Enter OTP Code</label>
            <input type="text" name="otp" class="form-control form-control-lg bg-light" id="otp" placeholder="000000" maxlength="6" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary btn-verify w-100 shadow-sm" style="background-color: #7E061B; border-color: #7E061B;">
            Verify OTP <i class="fas fa-check-circle ms-2"></i>
        </button>
    </form>

    <a href="forgot_password.php" class="back-to-forgot">
        <i class="fas fa-long-arrow-alt-left me-1"></i> Resend OTP
    </a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>