<?php
$page_heading = 'System Settings';
include '../views/partials/header.php';
require_once '../config.php';

$success = '';

// Robust update function
function updateOrInsertSetting($pdo, $key, $value) {
    $check = $pdo->prepare("SELECT 1 FROM system_settings WHERE setting_key = ?");
    $check->execute([$key]);
    if ($check->fetch()) {
        $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
        $stmt->execute([$value, $key]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
        $stmt->execute([$key, $value]);
    }
}

// Fetch settings from DB
function getSetting($pdo, $key, $default = '') {
    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_settings'])) {
        $brand_name = $_POST['brand_name'];
        updateOrInsertSetting($pdo, 'brand_name', $brand_name);

        // Handle Logo Upload
        if (isset($_FILES['logo']['name']) && $_FILES['logo']['error'] == 0) {
            $upload_dir = '../assets/brand/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            
            $logo_name = 'logo_' . time() . '.' . pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            $logo_path_new = 'assets/brand/' . $logo_name; // Relative path for DB
            
            if (move_uploaded_file($_FILES['logo']['tmp_name'], '../' . $logo_path_new)) {
                updateOrInsertSetting($pdo, 'logo_path', $logo_path_new);
            }
        }

        // Handle Favicon Upload
        if (isset($_FILES['favicon']['name']) && $_FILES['favicon']['error'] == 0) {
            $upload_dir = '../assets/brand/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            
            $fav_name = 'favicon_' . time() . '.' . pathinfo($_FILES['favicon']['name'], PATHINFO_EXTENSION);
            $fav_path_new = 'assets/brand/' . $fav_name;
            
            if (move_uploaded_file($_FILES['favicon']['tmp_name'], '../' . $fav_path_new)) {
                updateOrInsertSetting($pdo, 'favicon_path', $fav_path_new);
            }
        }
        $success = 'Brand settings updated successfully!';
    }

    if (isset($_POST['update_contact'])) {
        $contact_settings = [
            'site_address' => $_POST['site_address'],
            'site_email' => $_POST['site_email'],
            'site_phone' => $_POST['site_phone'],
            'site_copyright' => $_POST['site_copyright']
        ];

        foreach ($contact_settings as $key => $value) {
            updateOrInsertSetting($pdo, $key, $value);
        }
        $success = 'Contact settings updated successfully!';
    }

    if (isset($_POST['update_smtp'])) {
        $smtp_settings = [
            'smtp_host' => $_POST['smtp_host'],
            'smtp_port' => $_POST['smtp_port'],
            'smtp_user' => $_POST['smtp_user'],
            'smtp_pass' => $_POST['smtp_pass'],
            'smtp_from_name' => $_POST['smtp_from_name']
        ];

        foreach ($smtp_settings as $key => $value) {
            updateOrInsertSetting($pdo, $key, $value);
        }
        $success = 'SMTP settings updated successfully!';
    }

    if (isset($_POST['update_urls'])) {
        $landing_url = trim($_POST['landing_url'] ?? '');
        updateOrInsertSetting($pdo, 'landing_url', $landing_url);
        $success = 'URL settings saved. Logout and public links will use this landing page.';
    }
}

$current_brand = getSetting($pdo, 'brand_name', 'CRM Realstate');
$logo_path = getSetting($pdo, 'logo_path', '');
$favicon_path = getSetting($pdo, 'favicon_path', '');

// Get Contact settings
$site_address = getSetting($pdo, 'site_address', '123 Business Avenue, DXB');
$site_email = getSetting($pdo, 'site_email', 'info@crmrealstate.com');
$site_phone = getSetting($pdo, 'site_phone', '+971 50 000 0000');
$site_copyright = getSetting($pdo, 'site_copyright', '© ' . date('Y') . ' CRM Realstate. All rights reserved.');

// Get current SMTP settings
$smtp_host = getSetting($pdo, 'smtp_host', 'smtp.gmail.com');
$smtp_port = getSetting($pdo, 'smtp_port', '587');
$smtp_user = getSetting($pdo, 'smtp_user', '');
$smtp_pass = getSetting($pdo, 'smtp_pass', '');
$smtp_from_name = getSetting($pdo, 'smtp_from_name', 'CRM Realstate');
$landing_url = getSetting($pdo, 'landing_url', '');
$auto_landing_url = app_url('index.php');
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Settings</h1>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <!-- Brand Settings Card -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="fas fa-building me-2" style="color: #7E061B;"></i>Brand Settings</h5>
            </div>
            <div class="card-body">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Brand Name</label>
                        <input type="text" name="brand_name" class="form-control" value="<?php echo htmlspecialchars($current_brand); ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Logo</label>
                        <div class="border rounded-3 p-3 text-center bg-light">
                            <?php if (!empty($logo_path) && file_exists('../' . $logo_path)): ?>
                                <img src="../<?php echo $logo_path; ?>" alt="Logo" class="mb-3" style="max-height: 80px;">
                            <?php else: ?>
                                <i class="fas fa-image fa-3x text-muted mb-2 d-block"></i>
                                <p class="text-muted mb-0">No logo uploaded</p>
                            <?php endif; ?>
                            <input type="file" name="logo" class="form-control mt-3" accept="image/*">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Favicon</label>
                        <div class="border rounded-3 p-3 text-center bg-light">
                            <?php if (!empty($favicon_path) && file_exists('../' . $favicon_path)): ?>
                                <img src="../<?php echo $favicon_path; ?>" alt="Favicon" class="mb-3" style="max-height: 32px;">
                            <?php else: ?>
                                <i class="fas fa-icons fa-3x text-muted mb-2 d-block"></i>
                                <p class="text-muted mb-0">No favicon uploaded</p>
                            <?php endif; ?>
                            <input type="file" name="favicon" class="form-control mt-3" accept="image/*">
                        </div>
                    </div>
                    <button type="submit" name="update_settings" class="btn text-white w-100" style="background-color: #7E061B;">
                        <i class="fas fa-save me-2"></i>Update Brand
                    </button>
                </form>
            </div>
        </div>

        <!-- Contact Information Card -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="fas fa-address-book me-2" style="color: #7E061B;"></i>Contact Information</h5>
            </div>
            <div class="card-body">
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Office Address</label>
                        <textarea name="site_address" class="form-control" rows="2" required><?php echo htmlspecialchars($site_address); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" name="site_email" class="form-control" value="<?php echo htmlspecialchars($site_email); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone Number</label>
                        <input type="text" name="site_phone" class="form-control" value="<?php echo htmlspecialchars($site_phone); ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Footer Copyright Text</label>
                        <input type="text" name="site_copyright" class="form-control" value="<?php echo htmlspecialchars($site_copyright); ?>" required>
                    </div>
                    <button type="submit" name="update_contact" class="btn text-white w-100" style="background-color: #7E061B;">
                        <i class="fas fa-save me-2"></i>Update Contact Info
                    </button>
                </form>
            </div>
        </div>

        <!-- SMTP Settings Card -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="fas fa-envelope me-2" style="color: #7E061B;"></i>SMTP Email Settings</h5>
            </div>
            <div class="card-body">
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">SMTP Host</label>
                        <input type="text" name="smtp_host" class="form-control" value="<?php echo htmlspecialchars($smtp_host); ?>" placeholder="smtp.gmail.com" required>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">SMTP User (Email)</label>
                            <input type="email" name="smtp_user" class="form-control" value="<?php echo htmlspecialchars($smtp_user); ?>" placeholder="your-email@gmail.com" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Port</label>
                            <input type="text" name="smtp_port" class="form-control" value="<?php echo htmlspecialchars($smtp_port); ?>" placeholder="587" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">App Password</label>
                        <div class="input-group">
                            <input type="password" name="smtp_pass" id="smtp_pass" class="form-control" value="<?php echo htmlspecialchars($smtp_pass); ?>" placeholder="16-digit app password" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                <i class="fas fa-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                        <small class="text-muted">Use the 16-digit App Password for Gmail.</small>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Sender Name</label>
                        <input type="text" name="smtp_from_name" class="form-control" value="<?php echo htmlspecialchars($smtp_from_name); ?>" required>
                    </div>
                    <button type="submit" name="update_smtp" class="btn text-white w-100" style="background-color: #7E061B;">
                        <i class="fas fa-paper-plane me-2"></i>Update SMTP Settings
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="fas fa-eye me-2" style="color: #7E061B;"></i>Preview</h5>
            </div>
            <div class="card-body text-center">
                <div class="p-4 rounded-3" style="background-color: #7E061B; color: white;">
                    <?php if (!empty($logo_path) && file_exists('../' . $logo_path)): ?>
                        <img src="../<?php echo $logo_path; ?>" alt="Logo" class="mb-3" style="max-height: 60px;">
                    <?php else: ?>
                        <i class="fas fa-building fa-4x mb-3"></i>
                    <?php endif; ?>
                    <h3 class="fw-bold"><?php echo htmlspecialchars($current_brand); ?></h3>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="fas fa-link me-2" style="color: #7E061B;"></i>Site URLs</h5>
            </div>
            <div class="card-body">
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Landing page URL</label>
                        <input type="url" name="landing_url" class="form-control" value="<?php echo htmlspecialchars($landing_url); ?>" placeholder="<?php echo htmlspecialchars($auto_landing_url); ?>">
                        <small class="text-muted d-block mt-2">
                            Logout and <code>appHome()</code> in JS use this URL. Leave empty to auto-detect:
                            <strong><?php echo htmlspecialchars($auto_landing_url); ?></strong>
                        </small>
                    </div>
                    <p class="small text-muted mb-3">
                        Works on any domain or folder — no need to keep <code>realstate</code> or <code>crm_realstate</code> in the path.
                        In JavaScript: <code>window.APP_CONFIG.home</code> or <code>appHome()</code>.
                    </p>
                    <button type="submit" name="update_urls" class="btn text-white w-100" style="background-color: #7E061B;">
                        <i class="fas fa-save me-2"></i>Save URL Settings
                    </button>
                </form>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="fas fa-info-circle me-2" style="color: #7E061B;"></i>Help Guide</h5>
            </div>
            <div class="card-body">
                <h6 class="fw-bold text-muted mb-2">How to get App Password?</h6>
                <ol class="small text-muted ps-3">
                    <li>Go to your Google Account -> Security.</li>
                    <li>Enable 2-Step Verification.</li>
                    <li>Search for "App Passwords" in the search box.</li>
                    <li>Enter "CRM" as the app name and click Create.</li>
                    <li>Copy the 16-digit code and paste it here.</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const passInput = document.getElementById('smtp_pass');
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
 
 <?php include '../views/partials/footer.php'; ?>