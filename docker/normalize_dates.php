<?php
/**
 * Chạy file SQL nhiều câu lệnh (dùng để chuẩn hóa dữ liệu demo sau khi import).
 * Dùng PHP thay vì mysql client vì file chứa comment UTF-8 gây lỗi client trên một số môi trường.
 *
 * Cách dùng: php normalize_dates.php <file.sql>
 * Biến môi trường: DB_NAME (mặc định quanlytrungtamgiasu), DB_HOST, DB_USER, DB_PASS
 */

$file = $argv[1] ?? null;
$dbname = getenv('DB_NAME') ?: 'quanlytrungtamgiasu';
$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';

if (!$file || !is_file($file)) {
    fwrite(STDERR, "usage: php normalize_dates.php <file.sql>\n");
    exit(1);
}

$mysqli = new mysqli($host, $user, $pass, $dbname);
if ($mysqli->connect_errno) {
    fwrite(STDERR, 'Connect failed: ' . $mysqli->connect_error . "\n");
    exit(1);
}
$mysqli->set_charset('utf8mb4');

$sql = file_get_contents($file);
// Bỏ các câu USE ...; (đã chọn DB khi connect)
$sql = preg_replace('/^\s*USE\s+[^;]+;/mi', '', $sql);

$stmts = preg_split('/;\s*[\r\n]+/', $sql);
$ok = 0;
$fail = 0;

foreach ($stmts as $stmt) {
    // Bỏ các dòng comment -- (kể cả comment thụt vào trong câu lệnh)
    $lines = array_values(array_filter(
        explode("\n", $stmt),
        fn($l) => !preg_match('/^\s*--/', $l)
    ));
    $stmt = trim(implode("\n", $lines));
    if ($stmt === '') {
        continue;
    }
    try {
        $mysqli->query($stmt);
        $ok++;
    } catch (Throwable $e) {
        $fail++;
        fwrite(STDERR, "FAIL: {$e->getMessage()}\n>> " . substr($stmt, 0, 120) . "...\n");
    }
}

echo "normalize_dates: {$ok} OK, {$fail} FAILED\n";
exit($fail > 0 ? 1 : 0);
