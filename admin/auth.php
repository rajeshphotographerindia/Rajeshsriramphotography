<?php
// Set this to a long, unique password before uploading the panel.
const STUDIO_ADMIN_PASSWORD = '';

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => '/admin/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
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
