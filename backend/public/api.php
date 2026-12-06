<?php
/**
 * API Entry Point
 */

// CORS headers: ưu tiên FRONTEND_URL cho production, vẫn cho phép local/dev.
$allowedOrigins = array_filter([
    getenv('FRONTEND_URL') ?: '',
    'http://localhost:3000',
    'http://localhost:5173',
]);

$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($requestOrigin && in_array($requestOrigin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: {$requestOrigin}");
    header('Vary: Origin');
} else {
    header("Access-Control-Allow-Origin: *");
}

header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Xử lý preflight request (OPTIONS) của trình duyệt
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../app/core/Router.php';
require_once __DIR__ . '/../app/core/AccessControl.php';

// Autoload controllers
foreach (glob(__DIR__ . '/../app/controllers/*.php') as $controllerFile) {
    require_once $controllerFile;
}

// Lấy route từ query string
$route = isset($_GET['route']) ? $_GET['route'] : '/api/admin';

// Tạo fake REQUEST_URI
$_SERVER['REQUEST_URI'] = $route;

// Tạo instance Router
$router = new Router();

// Load routes
// Tự động load tất cả các file định tuyến trong thư mục routes
foreach (glob(__DIR__ . '/../app/routes/*.php') as $routeFile) {
    require_once $routeFile;
}

// Gắn xác thực + phân quyền trước khi dispatch
AccessControl::enforce();

// Dispatch route
$router->dispatch();
