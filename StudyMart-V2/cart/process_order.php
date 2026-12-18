<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/checkout_config.php';
require_once __DIR__ . '/order_config.php';

function dbIdentifier($name)
{
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
        throw new Exception('Invalid database identifier.');
    }
    return "`{$name}`";
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . sm_url('cart/checkout.php'));
    exit;
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart) || !is_array($cart)) {
    header('Location: ' . sm_url('cart/cart.php'));
    exit;
}

$customerName = strval_input($_POST['full_name'] ?? '');
$phone = strval_input($_POST['phone'] ?? '');
$address = strval_input($_POST['address'] ?? '');
$paymentMethod = strval_input($_POST['payment_method'] ?? '');
$couponCode = strtoupper(strval_input($_POST['coupon_code'] ?? ''));

if ($customerName === '' || text_length($customerName)>100 || !preg_match('/^[0-9+ ()-]{7,20}$/',$phone) || $address === '' || text_length($address)>255 || !isset($paymentMethods[$paymentMethod])) {
    header('Location: ' . sm_url('cart/checkout.php?error=invalid'));
    exit;
}
if ($couponCode !== '' && !preg_match('/^[A-Z0-9_-]{1,40}$/', $couponCode)) {
    header('Location: ' . sm_url('cart/checkout.php?error=coupon'));
    exit;
}

$cleanCart = [];
foreach ($cart as $productId => $quantity) {
    $productId = filter_var($productId, FILTER_VALIDATE_INT);
    $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
    if ($productId === false || $productId <= 0 || $quantity === false || $quantity <= 0) {
        header('Location: ' . sm_url('cart/cart.php?error=invalid'));
        exit;
    }
    $cleanCart[$productId] = $quantity;
}

try {
    $ordersTable = dbIdentifier($orderDb['orders_table']);
    $itemsTable = dbIdentifier($orderDb['order_items_table']);
    $productsTable = dbIdentifier($orderDb['products_table']);
    $productIdColumn = dbIdentifier($orderDb['product_id_column']);
    $stockColumn = dbIdentifier($orderDb['product_stock_column']);

    $pdo->beginTransaction();
    $productIds = array_keys($cleanCart);
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM {$productsTable} WHERE {$productIdColumn} IN ($placeholders) FOR UPDATE");
    $stmt->execute($productIds);
    $products = $stmt->fetchAll();

    $subtotal = 0.0;
    $orderItems = [];
    foreach ($products as $product) {
        $id = (int) $product[$orderDb['product_id_column']];
        $quantity = $cleanCart[$id] ?? 0;
        $stock = (int) $product[$orderDb['product_stock_column']];
        if ($quantity > $stock) throw new Exception('Not enough stock.');
        $price = (float) getEffectivePrice($product);
        $itemSubtotal = $price * $quantity;
        $subtotal += $itemSubtotal;
        $orderItems[] = ['product_id'=>$id, 'quantity'=>$quantity, 'price'=>$price, 'subtotal'=>$itemSubtotal];
    }
    if (count($orderItems) !== count($cleanCart)) throw new Exception('A product no longer exists.');

    $discount = 0.0;
    $savedCouponCode = null;
    if ($couponCode !== '') {
        $couponStmt = $pdo->prepare(
            "SELECT * FROM coupons WHERE code = ? AND is_active = 1
             AND (expires_at IS NULL OR expires_at >= CURDATE()) LIMIT 1 FOR UPDATE"
        );
        $couponStmt->execute([$couponCode]);
        $coupon = $couponStmt->fetch();
        if (!$coupon) throw new Exception('Invalid coupon.');
        if ($subtotal < (float) $coupon['min_order']) throw new Exception('Coupon minimum not reached.');
        $discount = $coupon['discount_type'] === 'percent'
            ? $subtotal * ((float) $coupon['discount_value'] / 100)
            : (float) $coupon['discount_value'];
        $discount = min($subtotal, max(0, $discount));
        $savedCouponCode = $couponCode;
    }

    $shipping = calculateShippingFee($subtotal, $shippingFee, $freeShippingThreshold);
    $total = max(0, $subtotal + $shipping - $discount);

    $columns = $orderDb['orders_columns'];
    $orderData = [
        $columns['customer_name'] => $customerName,
        $columns['phone'] => $phone,
        $columns['address'] => $address,
        $columns['subtotal'] => $subtotal,
        $columns['shipping_fee'] => $shipping,
        $columns['discount'] => $discount,
        $columns['coupon_code'] => $savedCouponCode,
        $columns['total'] => $total,
        $columns['payment_method'] => $paymentMethod,
        $columns['order_status'] => $orderDb['default_order_status'],
        $columns['payment_status'] => $orderDb['default_payment_status']
    ];
    if ($orderDb['include_user_id'] && !empty($_SESSION['user']['id'])) {
        $orderData[$orderDb['user_id_column']] = (int) $_SESSION['user']['id'];
    }
    $orderData[$columns['created_at']] = date('Y-m-d H:i:s');

    $insertColumns = [];
    $insertValues = [];
    foreach ($orderData as $column => $value) {
        $insertColumns[] = dbIdentifier($column);
        $insertValues[] = $value;
    }
    $sql = "INSERT INTO {$ordersTable} (" . implode(', ', $insertColumns) . ")
            VALUES (" . implode(', ', array_fill(0, count($insertValues), '?')) . ")";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($insertValues);
    $orderId = $pdo->lastInsertId();

    $itemColumns = $orderDb['items_columns'];
    $itemSql = "INSERT INTO {$itemsTable} (
        " . dbIdentifier($itemColumns['order_id']) . ",
        " . dbIdentifier($itemColumns['product_id']) . ",
        " . dbIdentifier($itemColumns['quantity']) . ",
        " . dbIdentifier($itemColumns['price']) . ",
        " . dbIdentifier($itemColumns['subtotal']) . "
    ) VALUES (?, ?, ?, ?, ?)";
    $itemStmt = $pdo->prepare($itemSql);
    foreach ($orderItems as $item) {
        $itemStmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price'], $item['subtotal']]);
    }

    $stockSql = "UPDATE {$productsTable} SET {$stockColumn} = {$stockColumn} - ?
                 WHERE {$productIdColumn} = ? AND {$stockColumn} >= ?";
    $stockStmt = $pdo->prepare($stockSql);
    foreach ($orderItems as $item) {
        $stockStmt->execute([$item['quantity'], $item['product_id'], $item['quantity']]);
        if ($stockStmt->rowCount() !== 1) throw new Exception('Stock update failed.');
    }

    $pdo->commit();
    $_SESSION['last_order_id'] = (int) $orderId;
    $_SESSION['cart'] = [];
    header('Location: ' . sm_url('cart/order_success.php?order_id=') . urlencode($orderId));
    exit;

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('StudyMart database error: ' . $e->getMessage());
    header('Location: ' . sm_url('cart/checkout.php?error=database'));
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('StudyMart order error: ' . $e->getMessage());
    $error = in_array($e->getMessage(), ['Not enough stock.','A product no longer exists.']) ? 'stock' : 'processing';
    header('Location: ' . sm_url('cart/checkout.php?error=') . $error);
    exit;
}
