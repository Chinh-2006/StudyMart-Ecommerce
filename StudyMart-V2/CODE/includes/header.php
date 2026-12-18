<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += (int) $qty;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudyMart - Văn Phòng Phẩm & Đồ Dùng Học Tập</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/index.php">StudyMart</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="/index.php">Trang chủ</a>
                </li>
                <?php if (!empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link text-warning fw-semibold" href="/admin/index.php">Quản trị</a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="/cart/cart.php" class="btn btn-outline-light btn-sm">
                    Giỏ hàng <span class="badge bg-danger ms-1"><?= $cartCount ?></span>
                </a>

                <?php if (!empty($_SESSION['user'])): ?>
                    <span class="text-white small ms-1">
                        Xin chào, <strong><?= htmlspecialchars($_SESSION['user']['full_name']) ?></strong>
                        <?php if (($_SESSION['user']['role'] ?? '') === 'member'): ?>
                            <span class="badge bg-warning text-dark ms-1">Giá thành viên</span>
                        <?php elseif (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                            <span class="badge bg-dark ms-1">Admin</span>
                        <?php endif; ?>
                    </span>
                    <a href="/auth/logout.php" class="btn btn-light btn-sm">Đăng xuất</a>
                <?php else: ?>
                    <a href="/auth/login.php" class="btn btn-light btn-sm">Đăng nhập</a>
                    <a href="/auth/register.php" class="btn btn-warning btn-sm">Đăng ký</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="container flex-grow-1">
