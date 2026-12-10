<?php
require_once __DIR__ . '/JWT.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

/**
 * Access Control: gắn xác thực + phân quyền theo role vào toàn bộ API.
 * Gọi AccessControl::enforce() trước Router::dispatch().
 *
 * Quy tắc:
 * - Route nằm trong whitelist public -> cho phép anonymous.
 * - Route khớp rule có roles -> yêu cầu JWT có role tương ứng.
 * - Không khớp rule nào -> yêu cầu đăng nhập (bất kỳ role nào).
 */
class AccessControl
{
    const ALL_ROLES = ['admin', 'phu_huynh', 'gia_su'];

    // Whitelist public: [methods, regex path]
    private static $public = [
        [['GET'], '#^/monhoc#'],
        [['GET'], '#^/lophoc(/\d+)?$#'],
        [['GET'], '#^/giasu(/\d+)?$#'],
        [['GET'], '#^/giasu/media/#'],
        [['GET'], '#^/danhgia#'],
        [['POST'], '#^/auth/(login|register|refresh|logout|forgot-password|reset-password)$#'],
        [['POST'], '#^/otp/(send|verify)$#'],
        [['POST'], '#^/admin/login$#'],
        [['POST'], '#^/yeucau/create-guest$#'],
    ];

    // Rule phân quyền: [methods|'*', regex path, roles]
    private static $rules = [
        // Admin-only modules
        [['*'], '#^/admin#', ['admin']],
        [['*'], '#^/hocphi#', ['admin']],
        [['*'], '#^/doanhthu#', ['admin']],
        [['GET'], '#^/hocsinh/phuhuynh/\d+(/|$)#', ['admin', 'phu_huynh']],
        [['GET'], '#^/hocsinh#', ['admin', 'gia_su']],
        [['*'], '#^/hocsinh#', ['admin']],
        // Phụ huynh chỉ được rút đơn (PUT status) của chính mình - ownership check trong controller
        [['PUT'], '#^/dangkylop/status/\d+(/|$)#', ['admin', 'phu_huynh']],
        [['GET', 'POST', 'PUT', 'DELETE'], '#^/dangkylop/(status|all)(/|$)#', ['admin']],
        [['POST'], '#^/dangkylop/create$#', ['admin', 'phu_huynh']],
        [['POST'], '#^/giasu/create$#', ['admin']],
        [['PUT'], '#^/giasu/approve/#', ['admin']],
        [['DELETE'], '#^/giasu/delete/#', ['admin']],
        [['PUT'], '#^/giasu/update/#', ['admin', 'gia_su']], // gia sư tự sửa hồ sơ (IDOR: chưa check ownership)
        [['POST'], '#^/giasumonhoc/create$#', ['admin', 'gia_su']],
        [['PUT', 'DELETE'], '#^/giasumonhoc#', ['admin', 'gia_su']],
        [['POST', 'PUT', 'DELETE'], '#^/monhoc#', ['admin']],
        [['POST', 'PUT', 'DELETE'], '#^/lophoc#', ['admin']],
        // Gia sư được cập nhật trạng thái buổi học của lớp mình (ownership check trong controller)
        [['PUT'], '#^/lichhoc/status/\d+(/|$)#', ['admin', 'gia_su']],
        [['POST', 'PUT', 'DELETE'], '#^/lichhoc#', ['admin']],
        [['POST'], '#^/diemdanh#', ['admin', 'gia_su']],
        // Gia sư được nhận/từ chối lời mời mở lớp gửi tới mình (ownership check trong controller)
        [['PUT'], '#^/yeucau/status/#', ['admin', 'gia_su']],
        // Sửa/xóa yêu cầu: mọi role đăng nhập, ownership check trong controller
        [['PUT', 'DELETE'], '#^/yeucau/(update|delete)#', self::ALL_ROLES],
        // Finance read: admin + gia sư xem lương của mình
        [['GET'], '#^/luonggiasu#', ['admin', 'gia_su']],
        [['POST', 'PUT', 'DELETE'], '#^/luonggiasu#', ['admin']],
        // Phụ huynh: self-service endpoints -> mọi role đăng nhập;
        // CRUD phụ huynh -> admin
        [['GET', 'PUT'], '#^/phuhuynh/\d+/(dashboard|children|tutors|payments|profile)(/|$)#', self::ALL_ROLES],
        [['*'], '#^/phuhuynh#', ['admin']],
    ];

    public static function enforce(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $path = self::normalizePath();

        // Public whitelist
        foreach (self::$public as $rule) {
            [$methods, $pattern] = $rule;
            if (in_array($method, $methods, true) && preg_match($pattern, $path)) {
                return;
            }
        }

        // Role rules
        foreach (self::$rules as $rule) {
            [$methods, $pattern, $roles] = $rule;
            $methodMatch = $methods === ['*'] || in_array($method, $methods, true);
            if ($methodMatch && preg_match($pattern, $path)) {
                AuthMiddleware::authorize($roles);
                return;
            }
        }

        // Default: yêu cầu đăng nhập bất kỳ role nào
        AuthMiddleware::authorize(self::ALL_ROLES);
    }

    private static function normalizePath(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        if (strpos($uri, '?') !== false) {
            $uri = strstr($uri, '?', true);
        }
        $basePaths = [
            '/QuanLyTrungTamGiaSu/backend/public/index.php',
            '/QuanLyTrungTamGiaSu/backend/public',
        ];
        foreach ($basePaths as $basePath) {
            if (strpos($uri, $basePath) === 0) {
                $uri = substr($uri, strlen($basePath));
                break;
            }
        }
        // Bỏ prefix /api nếu có (direct call không qua proxy)
        if (strpos($uri, '/api/') === 0) {
            $uri = substr($uri, 4);
        }
        $uri = '/' . trim($uri, '/');
        return $uri === '/' ? '/' : $uri;
    }
}
