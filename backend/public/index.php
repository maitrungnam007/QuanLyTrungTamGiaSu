<?php
header('Content-Type: application/json; charset=utf-8');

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
    header('Access-Control-Allow-Origin: *');
}

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Start output buffering to catch any unexpected output
ob_start();

try {
    require_once __DIR__ . '/../app/core/Database.php';
    require_once __DIR__ . '/../app/core/JWT.php';
    require_once __DIR__ . '/../app/core/Router.php';
    require_once __DIR__ . '/../app/core/AccessControl.php';

    require_once __DIR__ . '/../app/controllers/AuthController.php';
    require_once __DIR__ . '/../app/controllers/OTPController.php';

    require_once __DIR__ . '/../app/middleware/AuthMiddleware.php';

    // ===== AUTHENTICATION & OTP =====
    require_once __DIR__ . '/../app/routes/auth.php';

    // ===== SYSTEM MANAGEMENT =====
    require_once __DIR__ . '/../app/routes/lophoc.php';
    require_once __DIR__ . '/../app/routes/monhoc.php';
    require_once __DIR__ . '/../app/routes/giasumonhoc.php';
    require_once __DIR__ . '/../app/routes/dangkylop.php';
    require_once __DIR__ . '/../app/routes/lichhoc.php';
    require_once __DIR__ . '/../app/routes/diemdanh.php';
    require_once __DIR__ . '/../app/routes/yeucau.php';
    require_once __DIR__ . '/../app/routes/danhgia.php';

    // ===== USER MANAGEMENT =====
    require_once __DIR__ . '/../app/routes/giasu.php';
    require_once __DIR__ . '/../app/routes/hocsinhroutes.php';
    require_once __DIR__ . '/../app/routes/phuhuynhroutes.php';

    // ===== ADMIN MANAGEMENT =====
    require_once __DIR__ . '/../app/routes/admin.php';

    // ===== COMMUNICATION =====
    require_once __DIR__ . '/../app/routes/thongbao.php';

    // ===== FINANCE =====
    require_once __DIR__ . '/../app/routes/hocphi.php';
    require_once __DIR__ . '/../app/routes/luonggiasu.php';
    require_once __DIR__ . '/../app/routes/doanhthu.php';

    // Clear any buffered output before dispatch
    ob_end_clean();

    // Gắn xác thực + phân quyền trước khi dispatch
    AccessControl::enforce();

    // Dispatch the route
    Router::dispatch();

} catch (Exception $e) {
    // Clear any buffered output
    ob_end_clean();
    
    // Return error as JSON
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi server: ' . $e->getMessage(),
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit();
}
