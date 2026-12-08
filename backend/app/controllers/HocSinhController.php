<?php
require_once __DIR__ . '/../models/HocSinh.php';
require_once __DIR__ . '/../core/JWT.php';

class HocSinhController
{
    private static function currentUser(): ?array
    {
        $token = JWT::getTokenFromHeader();
        return $token ? JWT::decode($token) : null;
    }

    public static function index(): void
    {
        $giaSuId = $_GET['gia_su_id'] ?? null;

        // Gia sư chỉ được xem học sinh thuộc lớp mình phụ trách
        $user = self::currentUser();
        if (($user['role'] ?? '') === 'gia_su') {
            $giaSuId = $user['user_id'] ?? null;
        }

        if ($giaSuId) {
            $data = HocSinh::getByGiaSuId($giaSuId);
            echo json_encode([
                'status' => 'success',
                'data' => $data
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 10);
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? '';

        $result = HocSinh::getAll($search, $limit, $offset);

        echo json_encode([
            'status' => 'success',
            'data' => $result['data'],
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $result['total'],
                'total_pages' => ceil($result['total'] / $limit)
            ]
        ], JSON_UNESCAPED_UNICODE);
    }

    public static function show(string $id): void
    {
        $user = self::currentUser();
        if (($user['role'] ?? '') === 'gia_su') {
            $ownStudents = HocSinh::getByGiaSuId($user['user_id'] ?? 0);
            $ownIds = array_map(fn($s) => (string)($s['hoc_sinh_id'] ?? $s['id'] ?? ''), $ownStudents);
            if (!in_array((string)$id, $ownIds, true)) {
                http_response_code(403);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Bạn không có quyền xem học sinh này'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }
        }

        $hocSinh = HocSinh::findById($id);

        if (!$hocSinh) {
            http_response_code(404);
            echo json_encode([
                'status' => 'error',
                'message' => 'Không tìm thấy học sinh'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $hocSinh['lop_hoc'] = HocSinh::getLopHoc($id);

        echo json_encode([
            'status' => 'success',
            'data' => $hocSinh
        ], JSON_UNESCAPED_UNICODE);
    }

    public static function store(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);

        if (empty($input['ho_ten'])) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Vui lòng điền tên học sinh'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $id = HocSinh::create($input);

            http_response_code(201);
            echo json_encode([
                'status' => 'success',
                'message' => 'Tạo học sinh thành công',
                'data' => ['hoc_sinh_id' => $id]
            ], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Lỗi: ' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    public static function update(string $id): void
    {
        $input = json_decode(file_get_contents('php://input'), true);

        try {
            $updated = HocSinh::update($id, $input);

            if (!$updated) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Không có dữ liệu để cập nhật'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Cập nhật thành công'
            ], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Lỗi: ' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    public static function destroy(string $id): void
    {
        try {
            $affected = HocSinh::delete($id);
            
            if ($affected === 0) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Không tìm thấy học sinh'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Xóa học sinh thành công'
            ], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Lỗi: ' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    public static function getByPhuHuynh(string $id): void
    {
        $hocSinh = HocSinh::getByPhuHuynhId($id);

        echo json_encode([
            'status' => 'success',
            'data' => $hocSinh
        ], JSON_UNESCAPED_UNICODE);
    }
}