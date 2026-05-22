<?php
/**
 * Parent folder entry — redirects to CRM landing (index.php).
 * CRM folder name is detected automatically (no hardcoded path).
 */
$parentWeb = dirname($_SERVER['SCRIPT_NAME'] ?? '');
if ($parentWeb === '/' || $parentWeb === '\\' || $parentWeb === '.') {
    $parentWeb = '';
} else {
    $parentWeb = rtrim(str_replace('\\', '/', $parentWeb), '/');
}

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
$origin = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

foreach (scandir(__DIR__) as $entry) {
    if ($entry === '.' || $entry === '..') {
        continue;
    }
    $dir = __DIR__ . DIRECTORY_SEPARATOR . $entry;
    if (!is_dir($dir)) {
        continue;
    }
    if (is_file($dir . DIRECTORY_SEPARATOR . 'config.php')
        && is_file($dir . DIRECTORY_SEPARATOR . 'index.php')) {
        $target = $origin . ($parentWeb === '' ? '' : $parentWeb) . '/' . $entry . '/index.php';
        header('Location: ' . $target);
        exit;
    }
}

http_response_code(404);
echo 'CRM application not found. Place the CRM folder here with config.php and index.php.';
