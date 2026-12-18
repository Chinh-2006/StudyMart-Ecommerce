<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/db.php';

function money($n) { return number_format((float)$n, 0, ',', '.') . 'đ'; }
function validDate($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false; }

// Khoảng ngày: mặc định 30 ngày gần nhất
$to   = validDate($_GET['to'] ?? '')   ? $_GET['to']   : date('Y-m-d');
$from = validDate($_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-d', strtotime('-29 days'));
if ($from > $to) { [$from, $to] = [$to, $from]; }

// Tổng quan (chỉ tính đơn hoàn thành)
$stmt = $conn->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(total),0) AS rev FROM orders WHERE order_status='completed' AND payment_status='paid' AND DATE(created_at) BETWEEN ? AND ?");
$stmt->bind_param("ss", $from, $to);
$stmt->execute();
$sum = $stmt->get_result()->fetch_assoc();
$avg = $sum['n'] > 0 ? $sum['rev'] / $sum['n'] : 0;

// Số đơn theo trạng thái
$labels = ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy'];
$byStatus = array_fill_keys(array_keys($labels), 0);
$stmt = $conn->prepare("SELECT order_status, COUNT(*) AS n FROM orders WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY order_status");
$stmt->bind_param("ss", $from, $to);
$stmt->execute();
$r = $stmt->get_result();
while ($row = $r->fetch_assoc()) { $byStatus[$row['order_status']] = (int)$row['n']; }

// Doanh thu theo ngày
$stmt = $conn->prepare("SELECT DATE(created_at) AS d, COUNT(*) AS n, SUM(total) AS rev FROM orders WHERE order_status='completed' AND payment_status='paid' AND DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY d");
$stmt->bind_param("ss", $from, $to);
$stmt->execute();
$days = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$maxRev = 0;
foreach ($days as $d) { $maxRev = max($maxRev, (float)$d['rev']); }

// Top sản phẩm bán chạy
$stmt = $conn->prepare("SELECT p.name, SUM(oi.quantity) AS qty, SUM(oi.subtotal) AS rev
    FROM order_items oi JOIN orders o ON o.id = oi.order_id LEFT JOIN products p ON p.id = oi.product_id
    WHERE o.order_status='completed' AND o.payment_status='paid' AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY oi.product_id, p.name ORDER BY qty DESC LIMIT 5");
$stmt->bind_param("ss", $from, $to);
$stmt->execute();
$top = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">
    <title>Báo cáo doanh thu</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 30px auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background: #f0f0f0; }
        .cards { display: flex; gap: 15px; margin: 20px 0; }
        .card { flex: 1; background: #fafafa; border: 1px solid #ddd; padding: 14px; }
        .card b { display: block; font-size: 22px; margin-top: 6px; }
        .bar { background: #4caf50; height: 14px; }
        .right { text-align: right; }
    </style>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="<?= sm_url('assets/admin.css') ?>?v=2">
</head>
<body>
<?php require __DIR__ . '/includes/layout.php'; ?>
    <p><a href="index.php">Trang chủ admin</a> | <a href="orders.php">Đơn hàng</a></p>
    <h1>Báo cáo doanh thu</h1>
    <p><small>Doanh thu chỉ tính đơn hoàn thành và đã thanh toán.</small></p>

    <form method="get">
        Từ ngày <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
        đến <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
        <button type="submit">Xem</button>
    </form>

    <div class="cards">
        <div class="card">Tổng doanh thu<b><?= money($sum['rev']) ?></b></div>
        <div class="card">Đơn hoàn thành<b><?= (int)$sum['n'] ?></b></div>
        <div class="card">Giá trị đơn trung bình<b><?= money($avg) ?></b></div>
    </div>

    <h3>Số đơn theo trạng thái</h3>
    <div class="admin-table"><table>
        <tr><?php foreach ($labels as $l): ?><th><?= $l ?></th><?php endforeach; ?></tr>
        <tr><?php foreach ($byStatus as $n): ?><td><?= $n ?></td><?php endforeach; ?></tr>
    </table></div>

    <h3>Doanh thu theo ngày</h3>
    <div class="admin-table"><table>
        <tr><th>Ngày</th><th class="right">Số đơn</th><th class="right">Doanh thu</th><th style="width:40%"></th></tr>
        <?php if (!$days): ?><tr><td colspan="4"><em>Chưa có đơn hoàn thành trong khoảng này.</em></td></tr><?php endif; ?>
        <?php foreach ($days as $d): ?>
        <tr>
            <td><?= htmlspecialchars($d['d']) ?></td>
            <td class="right"><?= (int)$d['n'] ?></td>
            <td class="right"><?= money($d['rev']) ?></td>
            <td><div class="bar" style="width: <?= $maxRev > 0 ? round($d['rev'] / $maxRev * 100) : 0 ?>%"></div></td>
        </tr>
        <?php endforeach; ?>
    </table></div>

    <h3>Top 5 sản phẩm bán chạy</h3>
    <div class="admin-table"><table>
        <tr><th>Sản phẩm</th><th class="right">Số lượng bán</th><th class="right">Doanh thu</th></tr>
        <?php if (!$top): ?><tr><td colspan="3"><em>Chưa có dữ liệu.</em></td></tr><?php endif; ?>
        <?php foreach ($top as $t): ?>
        <tr>
            <td><?= htmlspecialchars($t['name'] ?? 'Sản phẩm đã xóa') ?></td>
            <td class="right"><?= (int)$t['qty'] ?></td>
            <td class="right"><?= money($t['rev']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
</main>
</body>
</html>
