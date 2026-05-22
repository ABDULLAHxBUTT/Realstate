<?php

function ensureInvestorPortalSchema($pdo) {
    if ($pdo === null) {
        return;
    }
    try {
        $pdo->exec("ALTER TABLE users MODIFY role ENUM('admin','manager','sales_agent','investor') DEFAULT 'sales_agent'");
    } catch (Exception $e) {
    }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN investor_id INT NULL AFTER role");
    } catch (Exception $e) {
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS property_investors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        property_id INT NOT NULL,
        investor_id INT NOT NULL,
        investment_amount DECIMAL(15,2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_property_investor (property_id, investor_id),
        INDEX (investor_id),
        INDEX (property_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function getInvestorIdFromSession() {
    if (!empty($_SESSION['investor_id'])) {
        return (int)$_SESSION['investor_id'];
    }
    return 0;
}

function requireInvestorSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $role = isset($_SESSION['admin_role']) ? strtolower(trim($_SESSION['admin_role'])) : '';
    if (!isset($_SESSION['admin_id']) || $role !== 'investor' || getInvestorIdFromSession() <= 0) {
        header('Location: ../login.php');
        exit;
    }
}

function getInvestorPropertyIds($pdo, $investor_id) {
    if ($pdo === null || $investor_id <= 0) {
        return [];
    }
    $stmt = $pdo->prepare("SELECT property_id FROM property_investors WHERE investor_id = ?");
    $stmt->execute([$investor_id]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function getInvestorProperties($pdo, $investor_id) {
    if ($pdo === null || $investor_id <= 0) {
        return [];
    }
    $stmt = $pdo->prepare("SELECT p.id, p.title, p.location, pi.investment_amount
        FROM property_investors pi
        INNER JOIN properties p ON p.id = pi.property_id
        WHERE pi.investor_id = ?
        ORDER BY p.title ASC");
    $stmt->execute([$investor_id]);
    return $stmt->fetchAll();
}

function buildPropertyIdPlaceholders(array $property_ids) {
    if (empty($property_ids)) {
        return ['0', []];
    }
    $placeholders = implode(',', array_fill(0, count($property_ids), '?'));
    return [$placeholders, $property_ids];
}

function getInvestorPortalUser($pdo, $investor_id) {
    ensureInvestorPortalSchema($pdo);
    $stmt = $pdo->prepare("SELECT id, username, email, role, investor_id FROM users WHERE investor_id = ? AND role = 'investor' LIMIT 1");
    $stmt->execute([$investor_id]);
    $user = $stmt->fetch();
    if (!$user || !isDedicatedInvestorPortalUser($user, $investor_id)) {
        return null;
    }
    return $user;
}

function isStaffUserRole($role) {
    $role = strtolower(trim((string)$role));
    return in_array($role, ['admin', 'manager', 'sales_agent'], true);
}

function isDedicatedInvestorPortalUser(array $user, $investor_id) {
    return strtolower(trim($user['role'] ?? '')) === 'investor'
        && (int)($user['investor_id'] ?? 0) === (int)$investor_id;
}

function emailBelongsToStaffUser($pdo, $email) {
    if ($pdo === null || trim($email) === '') {
        return false;
    }
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND role IN ('admin','manager','sales_agent') LIMIT 1");
    $stmt->execute([trim($email)]);
    return (bool)$stmt->fetch();
}

function suggestInvestorPortalEmail($investor) {
    $email = trim($investor['email'] ?? '');
    if ($email !== '') {
        return $email;
    }
    $slug = preg_replace('/[^a-z0-9]+/i', '', strtolower($investor['name'] ?? 'investor'));
    if ($slug === '') {
        $slug = 'investor';
    }
    return $slug . (int)($investor['id'] ?? 0) . '@investor.portal';
}
