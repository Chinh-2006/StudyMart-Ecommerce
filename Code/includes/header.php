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
    <title>StudyMart - Văn phòng phẩm & Dụng cụ học tập</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .product-card img {
            height: 190px;
            object-fit: cover;
        }
    </style>
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/index.php">StudyMart</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="/index.php">Trang chủ</a></li>
                <li class="nav-item"><a class="nav-link" href="/products.php">Sản phẩm</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <a href="/cart/cart.php" class="btn btn-outline-light btn-sm">
                    Giỏ hàng (<span id="cart-badge"><?= $cartCount ?></span>)
                </a>
                <?php if (!empty($_SESSION['user'])): ?>
                    <span class="text-light small">Xin chào, <?= htmlspecialchars($_SESSION['user']['full_name'] ?? 'Member') ?></span>
                <?php else: ?>
                    <span class="badge bg-secondary">Guest</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="container flex-grow-1">