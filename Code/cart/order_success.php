<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/order_config.php';

// Get order ID from URL
$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

// Validate order ID
if (!$orderId || $orderId <= 0) {
    header('Location: /index.php');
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
            {$paymentColumn} AS payment_method
         FROM {$ordersTable}
         WHERE {$orderIdColumn} = ?"
    );

    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    // Check whether order exists
    if (!$order) {
        header('Location: /index.php');
        exit;
    }

    // Restrict access to the customer's own order
    if ($orderDb['include_user_id']) {

        $userId = $_SESSION['user']['id'] ?? null;

        $userColumn = '`' . $orderDb['user_id_column'] . '`';

        $stmt = $pdo->prepare(
            "SELECT {$userColumn}
             FROM {$ordersTable}
             WHERE {$orderIdColumn} = ?"
        );

        $stmt->execute([$orderId]);
        $orderOwner = $stmt->fetchColumn();

        if ($userId === null || (string) $orderOwner !== (string) $userId) {
            header('Location: /index.php');
            exit;
        }
    }

} catch (PDOException $e) {

    error_log('Order confirmation error: ' . $e->getMessage());

    header('Location: /index.php');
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
        Order Placed Successfully!
    </h2>

    <p class="lead">
        Thank you for shopping with StudyMart,
        <?= htmlspecialchars($order['customer_name']) ?>.
    </p>

    <div class="card shadow-sm mx-auto mt-4" style="max-width: 500px;">

        <div class="card-body">

            <h5 class="mb-3">Order Information</h5>

            <p>
                <strong>Order Number:</strong>
                #<?= (int) $order['order_id'] ?>
            </p>

            <p>
                <strong>Total:</strong>
                <?= number_format((float) $order['total'], 0, ',', '.') ?> VND
            </p>

            <p>
                <strong>Payment Method:</strong>
                <?= htmlspecialchars($order['payment_method']) ?>
            </p>

            <p>
                <strong>Order Status:</strong>
                <?= htmlspecialchars($order['order_status']) ?>
            </p>

        </div>

    </div>

    <div class="mt-4">

        <a href="/index.php" class="btn btn-primary">
            Continue Shopping
        </a>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
