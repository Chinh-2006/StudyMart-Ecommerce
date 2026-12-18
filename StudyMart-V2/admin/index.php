<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/db.php';

function money($n) { return number_format((float)$n, 0, ',', '.') . 'đ'; }
function one($conn, $sql) { return $conn->query($sql)->fetch_assoc(); }

$pending  = one($conn, "SELECT COUNT(*) AS n FROM orders WHERE order_status='pending'")['n'];
$today    = one($conn, "SELECT COALESCE(SUM(total),0) AS n FROM orders WHERE order_status='completed' AND payment_status='paid' AND DATE(created_at)=CURDATE()")['n'];
$products = one($conn, "SELECT COUNT(*) AS n FROM products")['n'];
$customers=one($conn,"SELECT COUNT(*) n FROM users WHERE role='member'")['n'];
$raw=$conn->query("SELECT DATE(created_at) d,SUM(total) rev FROM orders WHERE order_status='completed' AND payment_status='paid' AND DATE(created_at)>=CURDATE()-INTERVAL 6 DAY GROUP BY DATE(created_at)")->fetch_all(MYSQLI_ASSOC);
$daily=[];foreach($raw as $r)$daily[$r['d']]=(float)$r['rev'];$week=[];for($i=6;$i>=0;$i--){$d=date('Y-m-d',strtotime("-$i days"));$week[$d]=$daily[$d]??0;}$peak=max(1,max($week));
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
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="<?= sm_url('assets/admin.css') ?>?v=2">
</head>
<body>
<?php require __DIR__ . '/includes/layout.php'; ?>
    <h1>Trang quản trị StudyMart</h1>

    <div class="cards">
        <div class="card">Đơn chờ xác nhận<b><?= (int)$pending ?></b></div>
        <div class="card">Doanh thu hôm nay<b><?= money($today) ?></b></div>
        <div class="card">Tổng sản phẩm<b><?= (int)$products ?></b></div><div class="card">Khách hàng<b><?= (int)$customers ?></b></div>
    </div>

    <div class="menu">
        <a href="orders.php">Đơn hàng</a>
        <a href="products.php">Sản phẩm</a>
        <a href="categories.php">Danh mục</a>
        <a href="coupons.php">Mã giảm giá</a>
        <a href="reports.php">Báo cáo doanh thu</a>
    </div>

    <div class="box"><h2>Doanh thu 7 ngày gần nhất</h2><p>Đơn hoàn thành và đã thanh toán.</p><div class="week-chart"><?php foreach($week as $d=>$v):?><div class="week-column"><span><?= money($v) ?></span><div class="week-track"><div style="height:<?= round($v/$peak*100,1) ?>%"></div></div><small><?= e(date("d/m",strtotime($d))) ?></small></div><?php endforeach;?></div></div><h3>Sản phẩm sắp hết hàng (tồn kho từ 5 trở xuống)</h3>
    <?php if (!$lowStock): ?>
        <p><em>Không có sản phẩm nào sắp hết hàng.</em></p>
    <?php else: ?>
        <ul>
        <?php foreach ($lowStock as $p): ?>
            <li><?= htmlspecialchars($p['name']) ?>: còn <strong><?= (int)$p['stock'] ?></strong></li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>
</body>
</html>
