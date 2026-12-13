<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/checkout_config.php';

// Check whether cart exists
$cart = $_SESSION['cart'] ?? [];

if (empty($cart) || !is_array($cart)) {
    header('Location: /cart/cart.php');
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
    header('Location: /cart/cart.php');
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

<h2 class="mb-4">Checkout</h2>

<div class="row">

    <!-- Delivery information -->
    <div class="col-md-7">

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h5 class="card-title mb-3">
                    Delivery Information
                </h5>

                <form action="/cart/process_order.php" method="POST">
                    <input type="hidden" name="coupon_code" value="<?= htmlspecialchars($coupon && !$couponError ? $couponCode : '') ?>">

                    <div class="mb-3">
                        <label class="form-label">
                            Full Name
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
                            Phone Number
                        </label>

                        <input
                            type="tel"
                            name="phone"
                            class="form-control"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Delivery Address
                        </label>

                        <textarea
                            name="address"
                            class="form-control"
                            rows="3"
                            required
                        ></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Payment Method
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
                        Place Order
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
                    Order Summary
                </h5>

                <form method="GET" action="/cart/checkout.php" class="mb-3">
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
                    <span>Subtotal</span>

                    <span>
                        <?= number_format($subtotal, 0, ',', '.') ?> VND
                    </span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span>Shipping Fee</span>

                    <span>
                        <?= $shipping == 0
                            ? 'FREE'
                            : number_format($shipping, 0, ',', '.') . ' VND'
                        ?>
                    </span>
                </div>

                <?php if ($discount > 0): ?>
                <div class="d-flex justify-content-between mb-2 text-success">
                    <span>Discount</span>
                    <span>-<?= number_format($discount, 0, ',', '.') ?> VND</span>
                </div>
                <?php endif; ?>

                <hr>

                <div class="d-flex justify-content-between">
                    <strong>Total</strong>

                    <strong class="text-primary">
                        <?= number_format($total, 0, ',', '.') ?> VND
                    </strong>
                </div>

            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
