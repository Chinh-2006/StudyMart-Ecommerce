<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/order_config.php';

// Get order ID from URL
$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

// Validate order ID
if (!$orderId || $orderId <= 0) {
    header('Location: ' . sm_url('index.php'));
    exit;
}

try {

    // Prepare table and column names
    $ordersTable = '`' . $orderDb['orders_table'] . '`';
    $orderIdColumn = '`id`';

    $columns = $orderDb['orders_columns'];

    $customerColumn = '`' . $columns['customer_name'] . '`';
    $totalColumn = '`' . $columns['total'] . '`';
    $statusColumn = '`' . $columns['order_status'] . '`';
    $paymentColumn = '`' . $columns['payment_method'] . '`';

    // Retrieve order information
    $stmt = $pdo->prepare(
        "SELECT
            {$orderIdColumn} AS order_id,
            {$customerColumn} AS customer_name,
            {$totalColumn} AS total,
            {$statusColumn} AS order_status,
            {$paymentColumn} AS payment_method,
            `payment_status` AS payment_status,
            `user_id` AS user_id
         FROM {$ordersTable}
         WHERE {$orderIdColumn} = ?"
    );

    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    // Check whether order exists
    if (!$order) {
        header('Location: ' . sm_url('index.php'));
        exit;
    }

    // Restrict access to the customer's own order
    if (!empty($order['user_id'])) {
        $currentUserId = $_SESSION['user']['id'] ?? null;
        if ($currentUserId === null || (int) $currentUserId !== (int) $order['user_id']) {
            header('Location: ' . sm_url('index.php'));
            exit;
        }
    } elseif ((int) ($_SESSION['last_order_id'] ?? 0) !== (int) $orderId) {
        // Guest orders are visible only in the browser session that placed them.
        header('Location: ' . sm_url('index.php'));
        exit;
    }

} catch (PDOException $e) {

    error_log('Order confirmation error: ' . $e->getMessage());

    header('Location: ' . sm_url('index.php'));
    exit;
}

// Include shared navigation
require_once __DIR__ . '/../includes/header.php';
?>

<div class="text-center py-5">

    <div class="mb-3">
        <span class="text-success" style="font-size: 60px;">
            ✓
        </span>
    </div>

    <h2 class="text-success mb-3">
        Đặt hàng thành công!
    </h2>

    <p class="lead">
        Cảm ơn bạn đã mua hàng tại StudyMart,
        <?= htmlspecialchars($order['customer_name']) ?>.
    </p>

    <div class="card shadow-sm mx-auto mt-4" style="max-width: 500px;">

        <div class="card-body">

            <h5 class="mb-3">Thông tin đơn hàng</h5>

            <p>
                <strong>Mã đơn:</strong>
                #<?= (int) $order['order_id'] ?>
            </p>

            <p>
                <strong>Tổng tiền:</strong>
                <?= number_format((float) $order['total'], 0, ',', '.') ?> VND
            </p>

            <p>
                <strong>Phương thức:</strong>
                <?= e($order['payment_method']==='bank'?'QR mô phỏng':'COD') ?>
            </p>

            <p>
                <strong>Trạng thái:</strong>
                <?= e(status_text($order['order_status'])) ?>
            </p>

        </div>

    </div>

    <?php if($order['payment_method']==='bank'): ?>
    <div class="card card-body mx-auto mt-4" style="max-width:500px">
      <h3>QR thanh toán mô phỏng</h3><p class="alert alert-warning">Đây là QR demo, không phải thông tin ngân hàng. Không chuyển tiền thật.</p>
      <canvas class="demo-qr" data-demo-qr="<?= e('SMDEMO:'.(int)$order['order_id']) ?>" aria-label="Mã QR mô phỏng đơn hàng"></canvas>
      <p>Nội dung demo: <strong>SMDEMO:<?= (int)$order['order_id'] ?></strong></p><p>Số tiền: <strong><?= format_money($order['total']) ?></strong></p><p>Thanh toán: <?= e(status_text($order['payment_status'])) ?></p><p class="small text-muted">Admin xác nhận thanh toán trong Quản lý đơn hàng để mô phỏng quy trình.</p>
    </div><script src="<?= sm_url('assets/demo-qr.js') ?>?v=2" defer></script><?php endif;?>
    <div class="mt-4">
        <?php if(isLoggedIn()):?><a class="btn btn-outline-primary" href="<?= sm_url('account/orders.php?id='.(int)$order['order_id']) ?>">Theo dõi đơn hàng</a><?php endif;?>

        <a href="<?= sm_url('index.php') ?>" class="btn btn-primary">
            Tiếp tục mua sắm
        </a>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
