<?php
// Chỉ cho tài khoản có role = 'admin' vào trang admin.
// Session do phần đăng nhập của Chinh lưu: $_SESSION['user']['role']
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Đổi lại cho đúng đường dẫn trang đăng nhập của Chinh
$loginUrl = '/StudyMart-Ecommerce/login.php';

if (($_SESSION['user']['role'] ?? '') !== 'admin') {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head><meta charset="UTF-8"><title>Không có quyền truy cập</title></head>
    <body style="font-family: Arial, sans-serif; max-width: 500px; margin: 80px auto; text-align: center;">
        <h2>Bạn không có quyền truy cập trang này</h2>
        <p>Chỉ quản trị viên mới vào được khu vực admin.</p>
        <p><a href="<?= htmlspecialchars($loginUrl) ?>">Đăng nhập</a></p>
    </body>
    </html>
    <?php
    exit;
}