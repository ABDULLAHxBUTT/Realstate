<?php
session_start();
require_once 'crm_realstate/config.php';

// Check if user is logged in and is admin
$is_admin = false;
if (isset($_SESSION['admin_id']) && isset($_SESSION['admin_role'])) {
    $role = strtolower(trim($_SESSION['admin_role']));
    if ($role === 'admin') {
        $is_admin = true;
    }
}

// If not admin, redirect to CRM login
if (!$is_admin) {
    header('Location: crm_realstate/login.php');
    exit;
}

// Redirect to the actual accounting page
header('Location: Acc/index.php');
exit;
?>