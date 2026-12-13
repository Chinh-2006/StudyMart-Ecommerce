<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$dbname = 'studymart_db'; // Đổi theo tên DB nhóm thống nhất
$username = 'root';
$password = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    error_log('DB Connection failed: ' . $e->getMessage());
    die('Không thể kết nối cơ sở dữ liệu.');
}

// Hàm tạm lấy giá áp dụng nếu chưa có file price helper chung từ nhóm
if (!function_exists('getEffectivePrice')) {
    function getEffectivePrice(array $product): float {
        $isMember = (($_SESSION['user']['role'] ?? '') === 'member');
        if ($isMember && isset($product['member_price']) && $product['member_price'] !== null) {
            return (float) $product['member_price'];
        }
        return (float) ($product['price'] ?? $product['guest_price'] ?? 0);
    }
}
// Shared session helpers for customer authentication.
if (!function_exists('isLoggedIn')) {
    function isLoggedIn(): bool { return !empty($_SESSION['user']['id']); }
}
if (!function_exists('isAdmin')) {
    function isAdmin(): bool { return isLoggedIn() && (($_SESSION['user']['role'] ?? '') === 'admin'); }
}
