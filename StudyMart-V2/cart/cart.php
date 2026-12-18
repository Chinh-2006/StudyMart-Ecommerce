<?php
require_once __DIR__ . '/../config/db.php';

// Get cart from session
$cart = $_SESSION['cart'] ?? [];

if (!is_array($cart)) {
    $cart = [];
    $_SESSION['cart'] = [];
}

$products = [];
$total = 0;

// Retrieve product information from database
if (!empty($cart)) {

    $productIds = array_map('intval', array_keys($cart));

    $placeholders = implode(',', array_fill(0, count($productIds), '?'));

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id IN ($placeholders)"
    );

    $stmt->execute($productIds);
    $products = $stmt->fetchAll();

    // Remove products that no longer exist
    $foundIds = [];

    foreach ($products as $product) {
        $foundIds[] = (int) $product['id'];
    }

    foreach ($cart as $id => $quantity) {
        if (!in_array((int) $id, $foundIds, true)) {
            unset($_SESSION['cart'][$id]);
        }
    }

    $cart = $_SESSION['cart'];
}

// Include shared navigation
require_once __DIR__ . '/../includes/header.php';
?>

<h2 class="mb-4">Giỏ hàng</h2>

<!-- Feedback messages -->

<?php if (isset($_GET['added'])): ?>
    <div class="alert alert-success">
        Đã thêm sản phẩm vào giỏ hàng.
    </div>
<?php endif; ?>

<?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success">
        Đã cập nhật giỏ hàng.
    </div>
<?php endif; ?>

<?php if (isset($_GET['removed'])): ?>
    <div class="alert alert-info">
        Đã xóa sản phẩm khỏi giỏ hàng.
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger">
        <?php
        $errorMessages = [
            'stock' => 'Not enough stock available.',
            'invalid' => 'Invalid request.',
            'database' => 'A database error occurred. Please try again.'
        ];

        $error = $_GET['error'];

        echo htmlspecialchars(
            is_string($error)
                ? ($errorMessages[$error] ?? 'Something went wrong.')
                : 'Invalid request.'
        );
        ?>
    </div>
<?php endif; ?>

<!-- Empty cart -->

<?php if (empty($cart) || empty($products)): ?>

    <div class="alert alert-info">
        Giỏ hàng của bạn đang trống.
    </div>

    <a href="<?= sm_url('index.php') ?>" class="btn btn-primary">
        Tiếp tục mua sắm
    </a>

<?php else: ?>

    <form action="<?= sm_url('cart/update.php') ?>" method="POST"><?= csrf_field() ?>

        <div class="table-responsive">

            <table class="table table-bordered bg-white align-middle">

                <thead class="table-light">
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Đơn giá</th>
                        <th>Số lượng</th>
                        <th>Tạm tính</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($products as $product): ?>

                    <?php
                    $id = (int) $product['id'];
                    $quantity = (int) ($cart[$id] ?? 0);

                    if ($quantity <= 0) {
                        continue;
                    }

                    // Get normal or member price
                    $price = (float) getEffectivePrice($product);

                    $subtotal = $price * $quantity;
                    $total += $subtotal;
                    ?>

                    <tr>

                        <td>
                            <strong>
                                <?= htmlspecialchars($product['name']) ?>
                            </strong>
                        </td>

                        <td>
                            <?= number_format($price, 0, ',', '.') ?> VND
                        </td>

                        <td>
                            <input
                                type="number"
                                name="quantities[<?= $id ?>]"
                                value="<?= $quantity ?>"
                                min="1"
                                max="<?= max(1, (int) $product['stock']) ?>"
                                class="form-control"
                                style="width: 85px;"
                            >
                        </td>

                        <td>
                            <?= number_format($subtotal, 0, ',', '.') ?> VND
                        </td>

                        <td>
                            <button
                                type="submit"
                                formaction="<?= sm_url('cart/remove.php') ?>"
                                formmethod="POST"
                                formnovalidate
                                name="product_id"
                                value="<?= $id ?>"
                                class="btn btn-danger btn-sm"
                            >
                                Xóa
                            </button>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <button type="submit" class="btn btn-secondary">
            Cập nhật giỏ hàng
        </button>

    </form>

    <!-- Cart total and checkout -->

    <div class="text-end mt-4">

        <h4>
            Total:
            <?= number_format($total, 0, ',', '.') ?> VND
        </h4>

        <a href="<?= sm_url('index.php') ?>" class="btn btn-outline-primary">
            Tiếp tục mua sắm
        </a>

        <a href="<?= sm_url('cart/checkout.php') ?>" class="btn btn-success">
            Tiến hành thanh toán
        </a>

    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
