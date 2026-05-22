<?php

/** Filesystem root of CRM app (crm_realstate folder). */
define('APP_ROOT', str_replace('\\', '/', dirname(__DIR__)));

function app_detect_base_path() {
    $docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/'));
    $appRoot = APP_ROOT;
    if ($docRoot !== '' && str_starts_with($appRoot, $docRoot)) {
        $path = substr($appRoot, strlen($docRoot));
        return $path === '' ? '' : '/' . trim($path, '/');
    }

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    foreach (['/admin/', '/agent/', '/manager/', '/investor/'] as $portal) {
        $pos = stripos($script, $portal);
        if ($pos !== false) {
            return substr($script, 0, $pos);
        }
    }
    $dir = dirname($script);
    if ($dir === '/' || $dir === '.') {
        return '';
    }
    return rtrim($dir, '/');
}

function app_origin() {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host;
}

function app_base_path() {
    static $base = null;
    if ($base === null) {
        $base = app_detect_base_path();
    }
    return $base;
}

function app_get_setting(PDO $pdo, $key, $default = '') {
    if ($pdo === null) {
        return $default;
    }
    try {
        $stmt = $pdo->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return ($row && $row['setting_value'] !== null && $row['setting_value'] !== '') ? $row['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

function app_url($path = '') {
    global $pdo;
    $path = ltrim(str_replace('\\', '/', (string)$path), '/');
    $base = app_base_path();
    $url = app_origin() . ($base === '' ? '' : $base);
    if ($path !== '') {
        $url .= '/' . $path;
    }
    return $url;
}

/** Landing / home page URL (index.php). Optional DB override: landing_url */
function app_home_url() {
    global $pdo;
    $custom = '';
    if ($pdo !== null) {
        $custom = trim(app_get_setting($pdo, 'landing_url', ''));
    }
    if ($custom !== '') {
        return rtrim($custom, '/');
    }
    return app_url('index.php');
}

function app_login_url() {
    return app_url('login.php');
}

function app_rel_to_app_root() {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $base = app_base_path();
    $relative = $script;
    if ($base !== '' && str_starts_with($script, $base . '/')) {
        $relative = substr($script, strlen($base) + 1);
    } elseif ($base !== '' && $script === $base) {
        $relative = 'index.php';
    }
    $dir = dirname($relative);
    if ($dir === '.' || $dir === '/') {
        return '';
    }
    $depth = count(array_filter(explode('/', trim($dir, '/'))));
    return $depth > 0 ? str_repeat('../', $depth) : '';
}

function app_role_dashboard_url($role = null) {
    if ($role === null) {
        $role = isset($_SESSION['admin_role']) ? strtolower(trim($_SESSION['admin_role'])) : '';
    } else {
        $role = strtolower(trim($role));
    }
    switch ($role) {
        case 'admin':
            return app_url('admin/dashboard.php');
        case 'manager':
            return app_url('manager/dashboard.php');
        case 'investor':
            return app_url('investor/dashboard.php');
        case 'sales_agent':
        default:
            return app_url('agent/dashboard.php');
    }
}

/** Accounting app (sibling Acc folder under parent of CRM). */
function app_acc_index_url() {
    $base = app_base_path();
    $parent = dirname($base);
    if ($parent === '/' || $parent === '\\' || $parent === '.') {
        return app_origin() . '/Acc/index.php';
    }
    return app_origin() . rtrim($parent, '/') . '/Acc/index.php';
}

function redirect_to_home() {
    header('Location: ' . app_home_url());
    exit;
}

function redirect_to_login() {
    header('Location: ' . app_login_url());
    exit;
}

function app_js_config_array() {
    global $pdo;
    return [
        'basePath' => app_base_path(),
        'origin' => app_origin(),
        'home' => app_home_url(),
        'index' => app_url('index.php'),
        'login' => app_login_url(),
        'acc' => app_acc_index_url(),
        'rel' => app_rel_to_app_root(),
    ];
}
