<?php
require_once __DIR__ . '/../../config/paths.php';
$current = strtolower(basename($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
$links=['index.php'=>'Tổng quan','orders.php'=>'Đơn hàng','products.php'=>'Sản phẩm','categories.php'=>'Danh mục','coupons.php'=>'Mã giảm giá','reports.php'=>'Báo cáo doanh thu','customers.php'=>'Khách hàng','import.php'=>'Nhập CSV'];
?>
<aside class="admin-sidebar">
<a class="admin-brand" href="index.php">StudyMart<span>.</span></a>
<p class="admin-label">QUẢN TRỊ CỬA HÀNG</p>
<nav><?php foreach($links as $file=>$label): ?><a class="<?= $current===$file?'active':'' ?>" href="<?= $file ?>"><?= htmlspecialchars($label) ?></a><?php endforeach; ?></nav>
<div class="admin-bottom"><a href="<?= sm_url('index.php') ?>">← Về cửa hàng</a><form method="post" action="<?= sm_url('auth/logout.php') ?>"><?= csrf_field() ?><button class="admin-logout">Đăng xuất</button></form></div>
</aside>
<main class="admin-main">
<div class="admin-top"><button type="button" onclick="document.querySelector('.admin-sidebar').classList.toggle('expanded')">☰ Menu</button><span>Trang quản trị</span><span class="admin-user"><?= htmlspecialchars($_SESSION['user']['full_name'] ?? 'Admin') ?></span></div>
