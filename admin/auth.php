<?php
// The password lives in config.php on the server. That file is excluded from Git.
$studioConfigPath = __DIR__ . '/config.php';
if (is_file($studioConfigPath)) {
    require_once $studioConfigPath;
}
if (!defined('STUDIO_ADMIN_PASSWORD')) {
    define('STUDIO_ADMIN_PASSWORD', '');
}

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$studioSessionStarted = session_status() === PHP_SESSION_ACTIVE;
if (!$studioSessionStarted) {
    $studioSessionPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.studio-sessions';
    if (!is_dir($studioSessionPath)) {
        @mkdir($studioSessionPath, 0700, true);
    }
    if (!is_dir($studioSessionPath) || !is_writable($studioSessionPath)) {
        $studioHost = preg_replace('/[^a-z0-9.-]/i', '-', (string)($_SERVER['HTTP_HOST'] ?? 'site'));
        $studioSessionPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'rajesh-studio-' . substr(hash('sha256', $studioHost), 0, 16);
        if (!is_dir($studioSessionPath)) {
            @mkdir($studioSessionPath, 0700, true);
        }
    }
    session_name('RAJESH_STUDIO_SESSION');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    if (is_dir($studioSessionPath) && is_writable($studioSessionPath)) {
        session_save_path($studioSessionPath);
    }
    $studioSessionStarted = @session_start();
}

function studio_admin_logged_in() {
    return !empty($_SESSION['studio_admin']);
}

function studio_require_admin() {
    if (!studio_admin_logged_in()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Please sign in to the studio panel.']);
        exit;
    }
    $sent = $_SERVER['HTTP_X_STUDIO_CSRF'] ?? '';
    if (!isset($_SESSION['studio_csrf']) || !hash_equals($_SESSION['studio_csrf'], $sent)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'This request could not be verified. Refresh the panel and try again.']);
        exit;
    }
}
