<?php
if (!function_exists('app_js_config_array')) {
    require_once __DIR__ . '/app_paths.php';
}
$appJsConfig = app_js_config_array();
?>
<script>
window.APP_CONFIG = <?php echo json_encode($appJsConfig, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
/** Build full URL from app root: appUrl('admin/booking.php') */
window.appUrl = function (path) {
    path = (path || '').replace(/^\//, '');
    var base = (window.APP_CONFIG.basePath || '').replace(/\/$/, '');
    var origin = window.APP_CONFIG.origin || '';
    return origin + base + (path ? '/' + path : '');
};
window.appHome = function () {
    return window.APP_CONFIG.home || window.appUrl('index.php');
};
</script>
