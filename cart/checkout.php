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

$total = $subtotal + $shipping;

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
