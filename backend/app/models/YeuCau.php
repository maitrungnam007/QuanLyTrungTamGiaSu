<?php
require_once __DIR__ . '/../core/Database.php';

class YeuCau {

    public static function create($data) {
        $sql = "INSERT INTO yeu_cau 
                (nguoi_tao_id, loai_nguoi_tao, phan_loai, tieu_de, noi_dung, lop_hoc_id, dang_ky_id, gia_su_id, trang_thai, ngay_tao) 
                VALUES 
                (:nguoi_tao_id, :loai_nguoi_tao, :phan_loai, :tieu_de, :noi_dung, :lop_hoc_id, :dang_ky_id, :gia_su_id, 'cho_duyet', NOW())";
        
        $params = [
            ':nguoi_tao_id'   => $data['nguoi_tao_id'],
            ':loai_nguoi_tao' => $data['loai_nguoi_tao'],
            ':phan_loai'      => $data['phan_loai'],
            ':tieu_de'        => $data['tieu_de'],
            ':noi_dung'       => $data['noi_dung'],
            ':lop_hoc_id'     => $data['lop_hoc_id'] ?? null,
            ':dang_ky_id'     => $data['dang_ky_id'] ?? null,
            ':gia_su_id'      => $data['gia_su_id'] ?? null
        ];
        
        return Database::execute($sql, $params);
    }

    private const SELECT_WITH_LIEN_QUAN = "SELECT yc.*, lh.ten_lop, gs.ho_ten AS ten_gia_su, hs.ho_ten AS ten_hoc_sinh
                FROM yeu_cau yc
                LEFT JOIN lop_hoc lh ON yc.lop_hoc_id = lh.lop_hoc_id
                LEFT JOIN gia_su gs ON yc.gia_su_id = gs.gia_su_id
                LEFT JOIN dang_ky_lop dkl ON yc.dang_ky_id = dkl.dang_ky_id
                LEFT JOIN hoc_sinh hs ON dkl.hoc_sinh_id = hs.hoc_sinh_id";

    public static function getAll() {
        $sql = self::SELECT_WITH_LIEN_QUAN . " ORDER BY yc.ngay_tao DESC";
        return Database::query($sql);
    }

    public static function getByNguoiTao($nguoi_tao_id, $loai_nguoi_tao) {
        $sql = self::SELECT_WITH_LIEN_QUAN . " WHERE yc.nguoi_tao_id = :nguoi_tao_id AND yc.loai_nguoi_tao = :loai_nguoi_tao ORDER BY yc.ngay_tao DESC";
        return Database::query($sql, [
            ':nguoi_tao_id' => $nguoi_tao_id,
            ':loai_nguoi_tao' => $loai_nguoi_tao
        ]);
    }

    public static function updateStatus($id, $data) {
        $sql = "UPDATE yeu_cau 
                SET trang_thai = :trang_thai, 
                    nguoi_xu_ly_id = :nguoi_xu_ly_id, 
                    ghi_chu_xu_ly = :ghi_chu_xu_ly, 
                    ngay_xu_ly = NOW() 
                WHERE yeu_cau_id = :id";
        
        $params = [
            ':id'             => $id,
            ':trang_thai'     => $data['trang_thai'],
            ':nguoi_xu_ly_id' => $data['nguoi_xu_ly_id'],
            ':ghi_chu_xu_ly'  => $data['ghi_chu_xu_ly'] ?? null
        ];
        
        return Database::execute($sql, $params);
    }

    public static function update($id, $data) {
        $sql = "UPDATE yeu_cau 
                SET phan_loai = :phan_loai, 
                    tieu_de = :tieu_de, 
                    noi_dung = :noi_dung,
                    lop_hoc_id = :lop_hoc_id,
                    dang_ky_id = :dang_ky_id,
                    gia_su_id = :gia_su_id
                WHERE yeu_cau_id = :id AND trang_thai = 'cho_duyet'";
        
        $params = [
            ':id'         => $id,
            ':phan_loai'  => $data['phan_loai'],
            ':tieu_de'    => $data['tieu_de'],
            ':noi_dung'   => $data['noi_dung'],
            ':lop_hoc_id' => $data['lop_hoc_id'] ?? null,
            ':dang_ky_id' => $data['dang_ky_id'] ?? null,
            ':gia_su_id'  => $data['gia_su_id'] ?? null
        ];
        
        return Database::execute($sql, $params);
    }

    public static function delete($id) {
        $sql = "DELETE FROM yeu_cau WHERE yeu_cau_id = :id";
        return Database::execute($sql, [':id' => $id]);
    }

    public static function getById($id) {
        $sql = "SELECT * FROM yeu_cau WHERE yeu_cau_id = :id";
        $result = Database::query($sql, [':id' => $id]);
        return $result ? $result[0] : null;
    }

    public static function getYeuCauMoiGiaSu($giaSuId) {
        $sql = "SELECT yc.*, lh.ten_lop, lh.so_buoi_hoc, lh.gia_toan_khoa, lh.gia_moi_buoi, 
                       lh.loai_chi_tra, lh.khoi_lop, lh.ngay_ket_thuc, lh.so_luong_toi_da, mh.ten_mon_hoc,
                       (SELECT GROUP_CONCAT(CONCAT(
                            CASE ldk.thu_trong_tuan
                                WHEN 2 THEN 'T2' WHEN 3 THEN 'T3' WHEN 4 THEN 'T4' 
                                WHEN 5 THEN 'T5' WHEN 6 THEN 'T6' WHEN 7 THEN 'T7' WHEN 8 THEN 'CN'
                            END,
                            ' (', TIME_FORMAT(ldk.gio_bat_dau, '%H:%i'), '-', TIME_FORMAT(ldk.gio_ket_thuc, '%H:%i'), ')'
                       ) ORDER BY ldk.thu_trong_tuan ASC SEPARATOR ', ') 
                       FROM lich_dinh_ky ldk WHERE ldk.lop_hoc_id = lh.lop_hoc_id AND ldk.trang_thai = 'hoat_dong') AS lich_hoc_du_kien,
                       (SELECT MIN(ngay_bat_dau) FROM lich_dinh_ky ldk WHERE ldk.lop_hoc_id = lh.lop_hoc_id AND ldk.trang_thai = 'hoat_dong') AS ngay_bat_dau
                FROM yeu_cau yc 
                JOIN lop_hoc lh ON yc.lop_hoc_id = lh.lop_hoc_id 
                LEFT JOIN mon_hoc mh ON lh.mon_hoc_id = mh.mon_hoc_id 
                WHERE yc.gia_su_id = :gia_su_id 
                  AND yc.phan_loai = 'mo_lop'
                  AND yc.trang_thai IN ('cho_duyet', 'dang_xu_ly')
                ORDER BY yc.ngay_tao DESC";
        return Database::query($sql, [':gia_su_id' => $giaSuId]);
    }
}