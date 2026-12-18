<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/db.php';

$statusLabels = [
    'pending'   => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'shipping'  => 'Đang giao',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];
// Trạng thái được phép chuyển tới từ trạng thái hiện tại
$transitions = [
    'pending'   => ['confirmed', 'cancelled'],
    'confirmed' => ['shipping', 'cancelled'],
    'shipping'  => ['completed', 'cancelled'],
    'completed' => [],
    'cancelled' => [],
];
$paymentLabels = ['unpaid' => 'Chưa thanh toán', 'paid' => 'Đã thanh toán'];

$messages = [
    'status'  => 'Đã cập nhật trạng thái đơn.',
    'payment' => 'Đã cập nhật trạng thái thanh toán.',
    'invalid' => 'Không thể chuyển trạng thái hoặc thanh toán. Kiểm tra quy trình và trạng thái hiện tại.',
];
$message = $messages[$_GET['m'] ?? ''] ?? '';

function money($n) { return number_format((float)$n, 0, ',', '.') . 'đ'; }

// ---- Xử lý POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id'] ?? 0);

    if (isset($_POST['change_status'])) {
        $new = $_POST['new_status'] ?? '';
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("SELECT order_status,payment_method,payment_status FROM orders WHERE id=? FOR UPDATE");
            $stmt->bind_param("i", $orderId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $old = $row['order_status'] ?? '';

            if (!$row || !in_array($new, $transitions[$old] ?? [], true) || ($row['payment_method']==='bank' && $row['payment_status']!=='paid' && in_array($new,['shipping','completed'],true)) || ($new==='cancelled' && $row['payment_method']==='bank' && $row['payment_status']==='paid')) {
                $conn->rollback();
                header("Location: orders.php?id=$orderId&m=invalid");
                exit;
            }

            $stmt = $conn->prepare("UPDATE orders SET order_status=? WHERE id=?");
            $stmt->bind_param("si", $new, $orderId);
            $stmt->execute();

            // Hủy đơn thì trả hàng về kho
            if ($new === 'cancelled') {
                $items = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id=?");
                $items->bind_param("i", $orderId);
                $items->execute();
                $res = $items->get_result();
                $restore = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id=?");
                while ($it = $res->fetch_assoc()) {
                    $restore->bind_param("ii", $it['quantity'], $it['product_id']);
                    $restore->execute();
                }
            }
            // Giao thành công với đơn COD thì coi như đã thanh toán
            if ($new === 'completed') {
                // Chỉ tự đánh dấu đã thanh toán khi đơn COD được giao thành công.
                $paid = $conn->prepare("UPDATE orders SET payment_status='paid' WHERE id=? AND payment_method='cod'");
                $paid->bind_param("i", $orderId);
                $paid->execute();
            }
            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            header("Location: orders.php?id=$orderId&m=invalid");
            exit;
        }
        header("Location: orders.php?id=$orderId&m=status");
        exit;
    }

    if (isset($_POST['change_payment'])) {
        $new = $_POST['new_payment'] ?? '';
        if (isset($paymentLabels[$new])) {
            // Mark simulated bank payments only before shipping (or settle a legacy completed unpaid bank order).
            $stmt = $conn->prepare("UPDATE orders SET payment_status=? WHERE id=? AND payment_method='bank' AND (order_status IN ('pending','confirmed') OR (order_status='completed' AND payment_status='unpaid' AND ?='paid'))");
            $stmt->bind_param("sis", $new, $orderId, $new);
            $stmt->execute();
            if($stmt->affected_rows!==1){header("Location: orders.php?id=$orderId&m=invalid");exit;}
        }
        header("Location: orders.php?id=$orderId&m=payment");
        exit;
    }
}

// ---- Trang chi tiết ----
$detailId = (int)($_GET['id'] ?? 0);
$order = null;
if ($detailId > 0) {
    $stmt = $conn->prepare("SELECT * FROM orders WHERE id=?");
    $stmt->bind_param("i", $detailId);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
}

// ---- Danh sách ----
if (!$order) {
    $filter = $_GET['status'] ?? '';
    $perPage = 20;
    $page = max(1, (int)($_GET['page'] ?? 1));
    $offset = ($page - 1) * $perPage;

    if (isset($statusLabels[$filter])) {
        $cnt = $conn->prepare("SELECT COUNT(*) AS n FROM orders WHERE order_status=?");
        $cnt->bind_param("s", $filter);
        $cnt->execute();
        $total = (int)$cnt->get_result()->fetch_assoc()['n'];
        $stmt = $conn->prepare("SELECT * FROM orders WHERE order_status=? ORDER BY id DESC LIMIT ? OFFSET ?");
        $stmt->bind_param("sii", $filter, $perPage, $offset);
    } else {
        $filter = '';
        $total = (int)$conn->query("SELECT COUNT(*) AS n FROM orders")->fetch_assoc()['n'];
        $stmt = $conn->prepare("SELECT * FROM orders ORDER BY id DESC LIMIT ? OFFSET ?");
        $stmt->bind_param("ii", $perPage, $offset);
    }
    $stmt->execute();
    $orders = $stmt->get_result();
    $pages = max(1, (int)ceil($total / $perPage));
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">
    <title>Quản lý đơn hàng</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 30px auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; vertical-align: middle; }
        th { background: #f0f0f0; }
        .msg { background: #e8f5e9; padding: 10px; margin-bottom: 15px; }
        .filters a { margin-right: 10px; }
        .filters a.active { font-weight: bold; text-decoration: none; color: #000; }
        .badge { padding: 2px 8px; border-radius: 10px; background: #eee; font-size: 13px; }
        .box { background: #fafafa; border: 1px solid #ddd; padding: 12px 16px; margin-top: 15px; }
        .right { text-align: right; }
        .pager a { margin-right: 6px; }
    </style>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="<?= sm_url('assets/admin.css') ?>?v=2">
</head>
<body>
<?php require __DIR__ . '/includes/layout.php'; ?>
    <p><a href="categories.php">Danh mục</a> | <a href="products.php">Sản phẩm</a> | <a href="coupons.php">Mã giảm giá</a> | <strong>Đơn hàng</strong></p>
    <h1>Quản lý đơn hàng</h1>

    <?php if ($message): ?>
        <div class="msg"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

<?php if ($order): ?>
    <?php
    $items = $conn->prepare("SELECT oi.*, p.name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id=?");
    $items->bind_param("i", $order['id']);
    $items->execute();
    $itemRows = $items->get_result();
    $cur = $order['order_status'];
    $next = $transitions[$cur] ?? [];
 if($order['payment_method']==='bank'){
  if($order['payment_status']!=='paid')$next=array_values(array_diff($next,['shipping','completed']));
  else $next=array_values(array_diff($next,['cancelled']));
 }
    ?>
    <p><a href="orders.php">← Danh sách đơn</a></p>
    <h2>Đơn hàng #<?= (int)$order['id'] ?></h2>

    <div class="box">
        <p><strong>Khách:</strong> <?= htmlspecialchars($order['customer_name']) ?>
            <?= $order['user_id'] ? '(thành viên)' : '(khách vãng lai)' ?></p>
        <p><strong>Điện thoại:</strong> <?= htmlspecialchars($order['phone']) ?></p>
        <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($order['address']) ?></p>
        <p><strong>Ngày đặt:</strong> <?= htmlspecialchars($order['created_at']) ?></p>
        <p><strong>Thanh toán:</strong> <?= htmlspecialchars($order['payment_method']) ?> -
            <span class="badge"><?= htmlspecialchars($paymentLabels[$order['payment_status']] ?? $order['payment_status']) ?></span></p>
        <p><strong>Trạng thái đơn:</strong>
            <span class="badge"><?= htmlspecialchars($statusLabels[$cur] ?? $cur) ?></span></p>
    </div>

    <div class="admin-table"><table>
        <tr><th>Sản phẩm</th><th class="right">Đơn giá</th><th class="right">SL</th><th class="right">Thành tiền</th></tr>
        <?php while ($it = $itemRows->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($it['name'] ?? ('Sản phẩm #' . $it['product_id'])) ?></td>
            <td class="right"><?= money($it['price']) ?></td>
            <td class="right"><?= (int)$it['quantity'] ?></td>
            <td class="right"><?= money($it['subtotal']) ?></td>
        </tr>
        <?php endwhile; ?>
        <tr><td colspan="3" class="right">Tạm tính</td><td class="right"><?= money($order['subtotal']) ?></td></tr>
        <tr><td colspan="3" class="right">Phí vận chuyển</td><td class="right"><?= money($order['shipping_fee']) ?></td></tr>
        <?php if (($order['discount'] ?? 0) > 0): ?>
        <tr><td colspan="3" class="right">Giảm giá <?= !empty($order['coupon_code']) ? '(' . htmlspecialchars($order['coupon_code']) . ')' : '' ?></td>
            <td class="right">-<?= money($order['discount']) ?></td></tr>
        <?php endif; ?>
        <tr><td colspan="3" class="right"><strong>Tổng cộng</strong></td><td class="right"><strong><?= money($order['total']) ?></strong></td></tr>
    </table></div>

    <div class="box">
        <?php if ($next): ?>
            <form method="post" style="display:inline" onsubmit="return confirm('Đổi trạng thái đơn?')"><?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <label>Chuyển trạng thái:</label>
                <select name="new_status">
                    <?php foreach ($next as $s): ?>
                        <option value="<?= $s ?>"><?= $statusLabels[$s] ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" name="change_status">Cập nhật</button>
            </form>
        <?php else: ?>
            <em>Đơn đã kết thúc, không đổi trạng thái được nữa.</em>
        <?php endif; ?>

        <?php if ($order['payment_method']==='bank' && (in_array($cur,['pending','confirmed'],true)||($cur==='completed'&&$order['payment_status']==='unpaid'))): ?>
            <form method="post" style="display:inline; margin-left:20px"><?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <input type="hidden" name="new_payment" value="<?= $order['payment_status'] === 'paid' ? 'unpaid' : 'paid' ?>">
                <button type="submit" name="change_payment">
                    <?= $order['payment_status'] === 'paid' ? 'Đánh dấu chưa thanh toán' : 'Đánh dấu đã thanh toán' ?>
                </button>
            </form>
        <?php endif; ?>
    </div>

<?php else: ?>
    <div class="filters">
        <a href="orders.php" class="<?= $filter === '' ? 'active' : '' ?>">Tất cả</a>
        <?php foreach ($statusLabels as $k => $label): ?>
            <a href="?status=<?= $k ?>" class="<?= $filter === $k ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>

    <div class="admin-table"><table>
        <tr><th>Mã đơn</th><th>Khách</th><th>SĐT</th><th class="right">Tổng tiền</th><th>Trạng thái</th><th>Thanh toán</th><th>Ngày đặt</th><th></th></tr>
        <?php if ($total === 0): ?>
            <tr><td colspan="8"><em>Chưa có đơn hàng nào.</em></td></tr>
        <?php endif; ?>
        <?php while ($o = $orders->fetch_assoc()): ?>
        <tr>
            <td>#<?= (int)$o['id'] ?></td>
            <td><?= htmlspecialchars($o['customer_name']) ?></td>
            <td><?= htmlspecialchars($o['phone']) ?></td>
            <td class="right"><?= money($o['total']) ?></td>
            <td><span class="badge"><?= htmlspecialchars($statusLabels[$o['order_status']] ?? $o['order_status']) ?></span></td>
            <td><?= htmlspecialchars($paymentLabels[$o['payment_status']] ?? $o['payment_status']) ?></td>
            <td><?= htmlspecialchars($o['created_at']) ?></td>
            <td><a href="?id=<?= (int)$o['id'] ?>">Xem</a></td>
        </tr>
        <?php endwhile; ?>
    </table></div>

    <?php if ($pages > 1): ?>
    <p class="pager">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="?page=<?= $i ?><?= $filter ? '&status=' . $filter : '' ?>"><?= $i == $page ? "<strong>$i</strong>" : $i ?></a>
        <?php endfor; ?>
    </p>
    <?php endif; ?>
<?php endif; ?>
</main>
</body>
</html>
