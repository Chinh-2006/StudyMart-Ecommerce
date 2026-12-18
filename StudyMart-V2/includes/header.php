<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/paths.php';
$cartCount = array_sum(array_map('intval', is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : []));
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#f8f7f2">
<title>StudyMart — Văn phòng phẩm & dụng cụ học tập</title>
<link rel="stylesheet" href="<?= sm_url('assets/studymart.css') ?>?v=2"><link rel="stylesheet" href="<?= sm_url('assets/v2.css') ?>?v=2">
</head>
<body>
<header class="site-header">
<div class="topline">StudyMart · Văn phòng phẩm & dụng cụ học tập</div>
<div class="header-inner">
<a href="<?= sm_url('index.php') ?>" class="brand"><span class="brand-mark">S<span>.</span></span>StudyMart<span class="brand-dot">.</span></a>
<button class="nav-toggle" type="button" aria-label="Mở menu" aria-expanded="false" onclick="const n=document.querySelector('.header-nav'); n.classList.toggle('open'); this.setAttribute('aria-expanded',n.classList.contains('open'))">☰</button>
<div class="header-nav">
<nav class="nav-links" aria-label="Điều hướng chính">
<a class="<?= $currentPage==='index.php'?'active':'' ?>" href="<?= sm_url('index.php') ?>">Trang chủ</a>
<a class="<?= in_array($currentPage,['products.php','product_detail.php'])?'active':'' ?>" href="<?= sm_url('products.php') ?>">Sản phẩm</a>
</nav>
<div class="header-actions">
<?php if (!empty($_SESSION['user'])): ?>
<?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?><a href="<?= sm_url('admin/index.php') ?>">Quản trị</a><?php endif; ?>

<details class="account-menu"><summary>Tài khoản ▾</summary><div class="account-menu-panel"><a href="<?= sm_url('account/profile.php') ?>">Thông tin cá nhân</a><a href="<?= sm_url('account/orders.php') ?>">Lịch sử đơn hàng</a><a href="<?= sm_url('account/favorites.php') ?>">Yêu thích</a><form method="post" action="<?= sm_url('auth/logout.php') ?>" class="inline-form"><?= csrf_field() ?><button class="plain-button">Đăng xuất</button></form></div></details>
<?php else: ?>
<a href="<?= sm_url('auth/login.php') ?>">Đăng nhập</a>
<a class="signup-link" href="<?= sm_url('auth/register.php') ?>">Đăng ký</a>
<?php endif; ?>
<a class="cart-link" href="<?= sm_url('cart/cart.php') ?>">Giỏ hàng <span id="cart-badge"><?= $cartCount ?></span></a>
</div></div>
</div>
</header>
<main class="container page-<?= htmlspecialchars(pathinfo($currentPage, PATHINFO_FILENAME)) ?>">
