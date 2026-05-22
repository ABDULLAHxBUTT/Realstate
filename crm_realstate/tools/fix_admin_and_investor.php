<?php
/**
 * One-time fix: restore admin account and create separate investor portal user.
 * Run: php tools/fix_admin_and_investor.php
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/investor_helpers.php';

if (!$pdo) {
    fwrite(STDERR, "Database connection failed.\n");
    exit(1);
}

ensureInvestorPortalSchema($pdo);

$adminEmail = 'abdullah@gmail.com';
$investorId = 2;
$investorLoginEmail = 'abdul.sulanza@gmail.com';
$defaultAdminPassword = 'admin123';
$defaultInvestorPassword = 'investor123';

$pdo->beginTransaction();
try {
    // Restore admin account (user id 1)
    $adminHash = password_hash($defaultAdminPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET role = 'admin', investor_id = NULL, password = ? WHERE email = ?");
    $stmt->execute([$adminHash, $adminEmail]);
    echo "Admin restored: {$adminEmail} / {$defaultAdminPassword}\n";

    // Remove any wrongly linked investor portal on staff accounts
    $pdo->exec("UPDATE users SET investor_id = NULL WHERE role IN ('admin','manager','sales_agent') AND investor_id IS NOT NULL");

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Admin restore error: ' . $e->getMessage() . "\n");
    exit(1);
}

try {
    $portal = getInvestorPortalUser($pdo, $investorId);
    $inv = $pdo->prepare('SELECT name, email FROM investors WHERE id = ?');
    $inv->execute([$investorId]);
    $investor = $inv->fetch();

    if (!$investor) {
        throw new RuntimeException('Investor id ' . $investorId . ' not found.');
    }

    $loginEmail = $investor['email'] ?: $investorLoginEmail;
    $staffCheck = $pdo->prepare("SELECT id FROM users WHERE email = ? AND role IN ('admin','manager','sales_agent') LIMIT 1");
    $staffCheck->execute([$loginEmail]);
    if ($staffCheck->fetch()) {
        $loginEmail = 'investor' . $investorId . '@portal.local';
        echo "Investor email matched staff account; using: {$loginEmail}\n";
    }

    $investorHash = password_hash($defaultInvestorPassword, PASSWORD_DEFAULT);
    if ($portal && strtolower($portal['role']) === 'investor') {
        $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ?, role = 'investor', investor_id = ? WHERE id = ?")
            ->execute([$investor['name'], $loginEmail, $investorHash, $investorId, $portal['id']]);
        echo "Investor portal updated for investor #{$investorId}: {$loginEmail} / {$defaultInvestorPassword}\n";
    } else {
        $pdo->prepare("INSERT INTO users (username, email, password, role, investor_id, created_at) VALUES (?, ?, ?, 'investor', ?, NOW())")
            ->execute([$investor['name'], $loginEmail, $investorHash, $investorId]);
        echo "Investor portal created for investor #{$investorId}: {$loginEmail} / {$defaultInvestorPassword}\n";
    }

    echo "Done.\n";
} catch (Exception $e) {
    fwrite(STDERR, 'Investor portal error: ' . $e->getMessage() . "\n");
    exit(1);
}
