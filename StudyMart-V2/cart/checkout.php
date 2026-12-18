<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/checkout_config.php';

// Check whether cart exists
$cart = $_SESSION['cart'] ?? [];

if (empty($cart) || !is_array($cart)) {
    header('Location: ' . sm_url('cart/cart.php'));
    exit;
}

// Retrieve products from database
$productIds = array_map('intval', array_keys($cart));

$placeholders = implode(',', array_fill(0, count($productIds), '?'));

$stmt = $pdo->prepare(
    "SELECT * FROM products WHERE id IN ($placeholders)"
);

$stmt->execute($productIds);
$products = $stmt->fetchAll();

// Calculate order subtotal
$subtotal = 0;
$validProducts = [];

foreach ($products as $product) {

    $id = (int) $product['id'];
    $quantity = (int) ($cart[$id] ?? 0);

    if ($quantity <= 0) {
        continue;
    }

    // Calculate current product price
    $price = (float) getEffectivePrice($product);

    $itemSubtotal = $price * $quantity;

    $subtotal += $itemSubtotal;

    $product['cart_quantity'] = $quantity;
    $product['effective_price'] = $price;
    $product['item_subtotal'] = $itemSubtotal;

    $validProducts[] = $product;
}

// Redirect if no valid products remain
if (empty($validProducts)) {
    $_SESSION['cart'] = [];
    header('Location: ' . sm_url('cart/cart.php'));
    exit;
}

// Calculate shipping and final total
$shipping = calculateShippingFee(
    $subtotal,
    $shippingFee,
    $freeShippingThreshold
);

$couponCode = strtoupper(trim($_GET['coupon_code'] ?? ''));
$coupon = null;
$couponError = '';
$discount = 0.0;
if ($couponCode !== '') {
    if (!preg_match('/^[A-Z0-9_-]{1,40}$/', $couponCode)) {
        $couponError = 'Mã giảm giá không hợp lệ.';
    } else {
        $couponStmt = $pdo->prepare(
            "SELECT * FROM coupons WHERE code = ? AND is_active = 1
             AND (expires_at IS NULL OR expires_at >= CURDATE()) LIMIT 1"
        );
        $couponStmt->execute([$couponCode]);
        $coupon = $couponStmt->fetch();
        if (!$coupon) {
            $couponError = 'Mã giảm giá không tồn tại, đã tắt hoặc hết hạn.';
        } elseif ($subtotal < (float) $coupon['min_order']) {
            $couponError = 'Đơn hàng chưa đạt giá trị tối thiểu để sử dụng mã.';
            $coupon = null;
        } else {
            $discount = $coupon['discount_type'] === 'percent'
                ? $subtotal * ((float) $coupon['discount_value'] / 100)
                : (float) $coupon['discount_value'];
            $discount = min($subtotal, max(0, $discount));
        }
    }
}
$total = max(0, $subtotal + $shipping - $discount);

// Include shared navigation
require_once __DIR__ . '/../includes/header.php';
?>

<h2 class="mb-4">Thanh toán</h2>
<?php if(isset($_GET['error'])): ?><div class="alert alert-danger">Không thể đặt hàng. Kiểm tra thông tin giao hàng, mã giảm giá hoặc tồn kho rồi thử lại.</div><?php endif; ?>

<div class="row">

    <!-- Delivery information -->
    <div class="col-md-7">

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h5 class="card-title mb-3">
                    Thông tin giao hàng
                </h5>

                <form action="<?= sm_url('cart/process_order.php') ?>" method="POST"><?= csrf_field() ?>
                    <input type="hidden" name="coupon_code" value="<?= htmlspecialchars($coupon && !$couponError ? $couponCode : '') ?>">

                    <div class="mb-3">
                        <label class="form-label">
                            Họ và tên
                        </label>

                        <input
                            type="text"
                            name="full_name"
                            class="form-control"
                            value="<?= htmlspecialchars($_SESSION['user']['full_name'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Số điện thoại
                        </label>

                        <input
                            type="tel"
                            name="phone" maxlength="20" value="<?= e($_SESSION['user']['phone']??'') ?>"
                            class="form-control"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Địa chỉ giao hàng
                        </label>

                        <textarea
                            name="address" maxlength="255"
                            class="form-control"
                            rows="3"
                            required
                        ><?= e($_SESSION['user']['address']??'') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Phương thức thanh toán
                        </label>

                        <select
                            name="payment_method"
                            class="form-select"
                            required
                        >
                            <?php foreach ($paymentMethods as $key => $method): ?>

                                <option value="<?= htmlspecialchars($key) ?>">
                                    <?= htmlspecialchars($method) ?>
                                </option>

                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-success w-100"
                    >
                        Đặt hàng
                    </button>

                </form>

            </div>
        </div>

    </div>

    <!-- Order summary -->
    <div class="col-md-5">

        <div class="card shadow-sm">

            <div class="card-body">

                <h5 class="card-title mb-3">
                    Tóm tắt đơn hàng
                </h5>

                <form method="GET" action="<?= sm_url('cart/checkout.php') ?>" class="mb-3">
                    <label for="coupon_code" class="form-label">Mã giảm giá</label>
                    <div class="input-group">
                        <input id="coupon_code" type="text" name="coupon_code" class="form-control" value="<?= htmlspecialchars($couponCode) ?>" placeholder="Nhập mã giảm giá">
                        <button class="btn btn-outline-primary" type="submit">Áp dụng</button>
                    </div>
                    <?php if (!empty($couponError)): ?>
                        <div class="text-danger small mt-1"><?= htmlspecialchars($couponError) ?></div>
                    <?php elseif (!empty($coupon)): ?>
                        <div class="text-success small mt-1">Đã áp dụng mã <?= htmlspecialchars($couponCode) ?>.</div>
                    <?php endif; ?>
                </form>

                <?php foreach ($validProducts as $product): ?>

                    <div class="d-flex justify-content-between mb-2">

                        <div>
                            <strong>
                                <?= htmlspecialchars($product['name']) ?>
                            </strong>

                            <div class="text-muted small">
                                Quantity: <?= $product['cart_quantity'] ?>
                            </div>
                        </div>

                        <span>
                            <?= number_format(
                                $product['item_subtotal'],
                                0,
                                ',',
                                '.'
                            ) ?> VND
                        </span>

                    </div>

                <?php endforeach; ?>

                <hr>

                <div class="d-flex justify-content-between mb-2">
                    <span>Tạm tính</span>

                    <span>
                        <?= number_format($subtotal, 0, ',', '.') ?> VND
                    </span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span>Phí vận chuyển</span>

                    <span>
                        <?= $shipping == 0
                            ? 'FREE'
                            : number_format($shipping, 0, ',', '.') . ' VND'
                        ?>
                    </span>
                </div>

                <?php if ($discount > 0): ?>
                <div class="d-flex justify-content-between mb-2 text-success">
                    <span>Giảm giá</span>
                    <span>-<?= number_format($discount, 0, ',', '.') ?> VND</span>
                </div>
                <?php endif; ?>

                <hr>

                <div class="d-flex justify-content-between">
                    <strong>Tổng cộng</strong>

                    <strong class="text-primary">
                        <?= number_format($total, 0, ',', '.') ?> VND
                    </strong>
                </div>

            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
