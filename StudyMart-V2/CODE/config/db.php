<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$dbname = 'studymart_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Lỗi kết nối cơ sở dữ liệu: ' . htmlspecialchars($e->getMessage()));
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user']);
}

function isMember(): bool
{
    return isLoggedIn() && ($_SESSION['user']['role'] ?? '') === 'member';
}

function isAdmin(): bool
{
    return isLoggedIn() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function getEffectivePrice(array $product)
{
    if (isMember() && isset($product['member_price'])) {
        return $product['member_price'];
    }
    return $product['price'];
}
