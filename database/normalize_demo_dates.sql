-- ============================================================
-- Chuẩn hóa dữ liệu demo: dồn ngày tháng về quanh thời điểm hiện tại
-- Chạy: mariadb -u root -p<pass> <database> < normalize_demo_dates.sql
-- Idempotent: chạy lại vẫn đúng.
-- ============================================================

USE quanlytrungtamgiasu;

-- ---------- Lịch học: nửa quá khứ (da_hoc), nửa tương lai (chua_hoc) ----------
UPDATE lich_hoc lh
JOIN (
    SELECT lich_hoc_id,
           ROW_NUMBER() OVER (ORDER BY lich_hoc_id) AS rn,
           COUNT(*)     OVER ()                    AS total
    FROM lich_hoc
) n ON n.lich_hoc_id = lh.lich_hoc_id
SET lh.ngay_hoc = IF(
        n.rn <= FLOOR(n.total / 2),
        DATE_SUB(CURDATE(), INTERVAL (FLOOR(n.total / 2) - n.rn + 1) DAY),
        DATE_ADD(CURDATE(), INTERVAL (n.rn - FLOOR(n.total / 2) - 1) DAY)
    ),
    lh.trang_thai = IF(n.rn <= FLOOR(n.total / 2), 'da_hoc', 'chua_hoc');

-- ---------- Điểm danh: lấy đúng ngày của buổi học (quá khứ) ----------
UPDATE diem_danh dd
JOIN lich_hoc lh ON dd.lich_hoc_id = lh.lich_hoc_id
SET dd.ngay_diem_danh = lh.ngay_hoc
WHERE lh.ngay_hoc < CURDATE();

-- ---------- Học phí: tháng hiện tại, 3 nhóm trạng thái ----------
UPDATE hoc_phi SET thang = MONTH(CURDATE()), nam = YEAR(CURDATE());

UPDATE hoc_phi SET
    trang_thai_thanh_toan = 'da_thanh_toan',
    ngay_thanh_toan      = DATE_SUB(NOW(), INTERVAL hoc_phi_id DAY),
    ngay_den_han         = DATE_SUB(DATE_SUB(NOW(), INTERVAL hoc_phi_id DAY), INTERVAL 5 DAY),
    so_lan_nhac          = 0
WHERE hoc_phi_id <= 4;

UPDATE hoc_phi SET
    trang_thai_thanh_toan = 'qua_han',
    ngay_thanh_toan      = NULL,
    ngay_den_han         = DATE_SUB(CURDATE(), INTERVAL (8 - hoc_phi_id) DAY),
    so_lan_nhac          = 1
WHERE hoc_phi_id BETWEEN 5 AND 7;

UPDATE hoc_phi SET
    trang_thai_thanh_toan = 'chua_thanh_toan',
    ngay_thanh_toan      = NULL,
    ngay_den_han         = DATE_ADD(CURDATE(), INTERVAL (hoc_phi_id - 7) * 5 DAY),
    so_lan_nhac          = 0
WHERE hoc_phi_id >= 8;

-- ---------- Doanh thu tháng: các tháng gần nhất, không trùng (thang, nam) ----------
-- Bước 1: dời hết về giá trị tạm (thang = id để mỗi dòng một giá trị, tránh đụng UNIQUE KEY)
UPDATE doanh_thu_thang SET thang = doanh_thu_id, nam = 2000;
UPDATE doanh_thu_thang dt
JOIN (
    SELECT doanh_thu_id,
           ROW_NUMBER() OVER (ORDER BY doanh_thu_id) AS rn
    FROM doanh_thu_thang
) n ON n.doanh_thu_id = dt.doanh_thu_id
SET dt.nam = YEAR(DATE_SUB(CURDATE(), INTERVAL (n.rn - 1) MONTH)),
    dt.thang = MONTH(DATE_SUB(CURDATE(), INTERVAL (n.rn - 1) MONTH)),
    dt.ngay_cap_nhat = DATE_SUB(NOW(), INTERVAL (n.rn % 5) DAY);

-- Chi tiết theo tháng của lớp = tháng của bản ghi doanh thu tương ứng
UPDATE chi_tiet_doanh_thu_lop c
JOIN doanh_thu_thang d ON c.doanh_thu_id = d.doanh_thu_id
SET c.thang = d.thang,
    c.nam = d.nam,
    c.ngay_tao = DATE_SUB(NOW(), INTERVAL (c.chi_tiet_id % 5 + 1) DAY);

-- Bước 1: dời hết về giá trị tạm để tránh đụng UNIQUE KEY (gia_su, lop, thang, nam)
UPDATE luong_gia_su SET thang = 1, nam = 2000;
-- Hạn trả lương = ngày 5 tháng sau kỳ lương
UPDATE luong_gia_su l
JOIN (
    SELECT luong_id,
           ROW_NUMBER() OVER (ORDER BY luong_id) AS rn
    FROM luong_gia_su
) n ON n.luong_id = l.luong_id
SET l.nam = YEAR(DATE_SUB(CURDATE(), INTERVAL (n.rn - 1) MONTH)),
    l.thang = MONTH(DATE_SUB(CURDATE(), INTERVAL (n.rn - 1) MONTH)),
    l.ngay_tao = DATE_SUB(NOW(), INTERVAL (n.rn % 5 + 1) DAY),
    l.ngay_den_han = CASE
        WHEN l.trang_thai_thanh_toan = 'da_thanh_toan'
            THEN DATE_ADD(DATE_ADD(MAKEDATE(l.nam, 1), INTERVAL l.thang MONTH), INTERVAL 4 DAY)
        ELSE DATE_ADD(CURDATE(), INTERVAL 10 DAY)
    END;

-- ---------- Đánh giá: rải trong 30 ngày gần đây ----------
UPDATE danh_gia dg
JOIN (
    SELECT danh_gia_id,
           ROW_NUMBER() OVER (ORDER BY danh_gia_id) AS rn
    FROM danh_gia
) n ON n.danh_gia_id = dg.danh_gia_id
SET dg.ngay_danh_gia = DATE_SUB(NOW(), INTERVAL (n.rn * 3) DAY);

-- ---------- Thông báo: 30 ngày gần đây ----------
UPDATE thong_bao tb
JOIN (
    SELECT thong_bao_id,
           ROW_NUMBER() OVER (ORDER BY thong_bao_id) AS rn
    FROM thong_bao
) n ON n.thong_bao_id = tb.thong_bao_id
SET tb.ngay_tao = DATE_SUB(NOW(), INTERVAL (n.rn % 30 + 1) DAY);

-- ---------- Yêu cầu: 14 ngày gần đây, ngày xử lý sau ngày tạo ----------
UPDATE yeu_cau y
JOIN (
    SELECT yeu_cau_id,
           ROW_NUMBER() OVER (ORDER BY yeu_cau_id) AS rn
    FROM yeu_cau
) n ON n.yeu_cau_id = y.yeu_cau_id
SET y.ngay_tao = DATE_SUB(NOW(), INTERVAL (n.rn % 14 + 1) DAY);

UPDATE yeu_cau
SET ngay_xu_ly = DATE_ADD(ngay_tao, INTERVAL 1 DAY)
WHERE trang_thai IN ('da_duyet', 'tu_choi', 'da_hoan_thanh')
  AND (ngay_xu_ly IS NULL OR ngay_xu_ly < ngay_tao);

-- ---------- Đăng ký lớp: 30 ngày gần đây ----------
UPDATE dang_ky_lop dk
JOIN (
    SELECT dang_ky_id,
           ROW_NUMBER() OVER (ORDER BY dang_ky_id) AS rn
    FROM dang_ky_lop
) n ON n.dang_ky_id = dk.dang_ky_id
SET dk.ngay_dang_ky = DATE_SUB(NOW(), INTERVAL (n.rn % 30 + 1) DAY);

UPDATE dang_ky_lop
SET ngay_duyet = DATE_ADD(ngay_dang_ky, INTERVAL 2 DAY)
WHERE trang_thai IN ('da_duyet', 'tu_choi', 'da_huy')
  AND (ngay_duyet IS NULL OR ngay_duyet < ngay_dang_ky);

-- ---------- Lớp học & lịch định kỳ: đang hoạt động quanh hiện tại ----------
UPDATE lop_hoc
SET ngay_bat_dau = DATE_SUB(CURDATE(), INTERVAL 45 DAY),
    ngay_ket_thuc = DATE_ADD(CURDATE(), INTERVAL 45 DAY)
WHERE trang_thai = 'dang_hoc';

UPDATE lich_dinh_ky
SET ngay_bat_dau = DATE_SUB(CURDATE(), INTERVAL 30 DAY),
    ngay_ket_thuc = DATE_ADD(CURDATE(), INTERVAL 60 DAY),
    trang_thai     = 'hoat_dong';

-- ---------- Ngày tạo tài khoản: rải trong ~1 năm qua ----------
UPDATE admin SET ngay_tao = DATE_SUB(NOW(), INTERVAL 200 DAY);

UPDATE phu_huynh p
JOIN (SELECT phu_huynh_id, ROW_NUMBER() OVER (ORDER BY phu_huynh_id) rn FROM phu_huynh) n
  ON n.phu_huynh_id = p.phu_huynh_id
SET p.ngay_dang_ky = DATE_SUB(NOW(), INTERVAL (30 + n.rn * 25) DAY);

UPDATE gia_su g
JOIN (SELECT gia_su_id, ROW_NUMBER() OVER (ORDER BY gia_su_id) rn FROM gia_su) n
  ON n.gia_su_id = g.gia_su_id
SET g.ngay_dang_ky = DATE_SUB(NOW(), INTERVAL (20 + n.rn * 20) DAY);

UPDATE hoc_sinh h
JOIN (SELECT hoc_sinh_id, ROW_NUMBER() OVER (ORDER BY hoc_sinh_id) rn FROM hoc_sinh) n
  ON n.hoc_sinh_id = h.hoc_sinh_id
SET h.ngay_tao = DATE_SUB(NOW(), INTERVAL (15 + n.rn * 15) DAY);

UPDATE mon_hoc SET ngay_tao = DATE_SUB(NOW(), INTERVAL 300 DAY);
