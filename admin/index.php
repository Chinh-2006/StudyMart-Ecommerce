<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/db.php';

function money($n) { return number_format((float)$n, 0, ',', '.') . 'đ'; }
function one($conn, $sql) { return $conn->query($sql)->fetch_assoc(); }

$pending  = one($conn, "SELECT COUNT(*) AS n FROM orders WHERE order_status='pending'")['n'];
$today    = one($conn, "SELECT COALESCE(SUM(total),0) AS n FROM orders WHERE order_status='completed' AND DATE(created_at)=CURDATE()")['n'];
$products = one($conn, "SELECT COUNT(*) AS n FROM products")['n'];
$lowStock = $conn->query("SELECT name, stock FROM products WHERE stock <= 5 ORDER BY stock, name LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trang quản trị StudyMart</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 30px auto; }
        .cards { display: flex; gap: 15px; margin: 20px 0; }
        .card { flex: 1; background: #fafafa; border: 1px solid #ddd; padding: 14px; }
        .card b { display: block; font-size: 22px; margin-top: 6px; }
        .menu a { display: inline-block; margin: 0 10px 10px 0; padding: 10px 18px; background: #1976d2; color: #fff; text-decoration: none; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Trang quản trị StudyMart</h1>

    <div class="cards">
        <div class="card">Đơn chờ xác nhận<b><?= (int)$pending ?></b></div>
        <div class="card">Doanh thu hôm nay<b><?= money($today) ?></b></div>
        <div class="card">Tổng sản phẩm<b><?= (int)$products ?></b></div>
    </div>

    <div class="menu">
        <a href="orders.php">Đơn hàng</a>
        <a href="products.php">Sản phẩm</a>
        <a href="categories.php">Danh mục</a>
        <a href="coupons.php">Mã giảm giá</a>
        <a href="reports.php">Báo cáo doanh thu</a>
    </div>

    <h3>Sản phẩm sắp hết hàng (tồn kho từ 5 trở xuống)</h3>
    <?php if (!$lowStock): ?>
        <p><em>Không có sản phẩm nào sắp hết hàng.</em></p>
    <?php else: ?>
        <ul>
        <?php foreach ($lowStock as $p): ?>
            <li><?= htmlspecialchars($p['name']) ?>: còn <strong><?= (int)$p['stock'] ?></strong></li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</body>
</html>
