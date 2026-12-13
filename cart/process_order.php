<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/checkout_config.php';
require_once __DIR__ . '/order_config.php';

// ==========================================
// HELPER: SAFELY FORMAT DATABASE IDENTIFIERS
// ==========================================

function dbIdentifier($name)
{
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
        throw new Exception('Invalid database column or table name.');
    }

    return "`{$name}`";
}

// ==========================================
// 1. VALIDATE REQUEST
// ==========================================

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /cart/checkout.php');
    exit;
}

// Check whether cart exists
$cart = $_SESSION['cart'] ?? [];

if (empty($cart) || !is_array($cart)) {
    header('Location: /cart/cart.php');
    exit;
}

// Get customer information
$customerName = trim($_POST['full_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$paymentMethod = $_POST['payment_method'] ?? '';

// Validate customer information
if (
    $customerName === '' ||
    $phone === '' ||
    $address === '' ||
    !isset($paymentMethods[$paymentMethod])
) {
    header('Location: /cart/checkout.php?error=invalid');
    exit;
}

// Validate cart quantities and product IDs
$cleanCart = [];

foreach ($cart as $productId => $quantity) {

    $productId = filter_var($productId, FILTER_VALIDATE_INT);
    $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

    if (
        $productId === false ||
        $productId <= 0 ||
        $quantity === false ||
        $quantity <= 0
    ) {
        header('Location: /cart/cart.php?error=invalid');
        exit;
    }

    $cleanCart[$productId] = $quantity;
}

// ==========================================
// 2. PREPARE DATABASE CONFIGURATION
// ==========================================

try {

    $ordersTable = dbIdentifier($orderDb['orders_table']);
    $itemsTable = dbIdentifier($orderDb['order_items_table']);
    $productsTable = dbIdentifier($orderDb['products_table']);

    $productIdColumn = dbIdentifier(
        $orderDb['product_id_column']
    );

    $stockColumn = dbIdentifier(
        $orderDb['product_stock_column']
    );

    // ======================================
    // 3. START DATABASE TRANSACTION
    // ======================================

    $pdo->beginTransaction();

    // Lock product rows while processing this order
    $productIds = array_keys($cleanCart);

    $placeholders = implode(
        ',',
        array_fill(0, count($productIds), '?')
    );

    $stmt = $pdo->prepare(
        "SELECT * FROM {$productsTable}
         WHERE {$productIdColumn} IN ($placeholders)
         FOR UPDATE"
    );

    $stmt->execute($productIds);
    $products = $stmt->fetchAll();

    // ======================================
    // 4. VALIDATE PRODUCTS AND STOCK
    // ======================================

    $subtotal = 0;
    $orderItems = [];

    foreach ($products as $product) {

        $id = (int) $product[$orderDb['product_id_column']];
        $quantity = $cleanCart[$id] ?? 0;
        $stock = (int) $product[$orderDb['product_stock_column']];

        // Check available stock
        if ($quantity > $stock) {
            throw new Exception('Not enough stock.');
        }

        // Calculate actual product price
        $price = (float) getEffectivePrice($product);

        $itemSubtotal = $price * $quantity;

        $subtotal += $itemSubtotal;

        $orderItems[] = [
            'product_id' => $id,
            'quantity' => $quantity,
            'price' => $price,
            'subtotal' => $itemSubtotal
        ];
    }

    // Check whether every cart product was found
    if (count($orderItems) !== count($cleanCart)) {
        throw new Exception('A product no longer exists.');
    }

    // ======================================
    // 5. CALCULATE FINAL ORDER TOTAL
    // ======================================

    $shipping = calculateShippingFee(
        $subtotal,
        $shippingFee,
        $freeShippingThreshold
    );

    $total = $subtotal + $shipping;

    // ======================================
    // 6. INSERT MAIN ORDER
    // ======================================

    $columns = $orderDb['orders_columns'];

    $orderData = [
        $columns['customer_name'] => $customerName,
        $columns['phone'] => $phone,
        $columns['address'] => $address,
        $columns['subtotal'] => $subtotal,
        $columns['shipping_fee'] => $shipping,
        $columns['total'] => $total,
        $columns['payment_method'] => $paymentMethod,
        $columns['order_status'] => $orderDb['default_order_status'],
        $columns['payment_status'] => $orderDb['default_payment_status']
    ];

    // Add user ID only if the database supports it
    if ($orderDb['include_user_id']) {

        $userId = $_SESSION['user']['id'] ?? null;

        if ($userId === null) {
            throw new Exception('User ID is missing.');
        }

        $orderData[$orderDb['user_id_column']] = $userId;
    }

    // Add creation timestamp
    $orderData[$columns['created_at']] = date('Y-m-d H:i:s');

    $insertColumns = [];
    $insertValues = [];
    $insertPlaceholders = [];

    foreach ($orderData as $column => $value) {

        $insertColumns[] = dbIdentifier($column);
        $insertPlaceholders[] = '?';
        $insertValues[] = $value;
    }

    $sql = "INSERT INTO {$ordersTable} (" .
        implode(', ', $insertColumns) .
        ") VALUES (" .
        implode(', ', $insertPlaceholders) .
        ")";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($insertValues);

    // Get newly created order ID
    $orderId = $pdo->lastInsertId();

    // ======================================
    // 7. INSERT INDIVIDUAL ORDER ITEMS
    // ======================================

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

        $itemStmt->execute([
            $orderId,
            $item['product_id'],
            $item['quantity'],
            $item['price'],
            $item['subtotal']
        ]);
    }

    // ======================================
    // 8. REDUCE PRODUCT STOCK
    // ======================================

    $stockSql = "UPDATE {$productsTable}
        SET {$stockColumn} = {$stockColumn} - ?
        WHERE {$productIdColumn} = ?
        AND {$stockColumn} >= ?";

    $stockStmt = $pdo->prepare($stockSql);

    foreach ($orderItems as $item) {

        $stockStmt->execute([
            $item['quantity'],
            $item['product_id'],
            $item['quantity']
        ]);

        // Make sure stock was successfully reduced
        if ($stockStmt->rowCount() !== 1) {
            throw new Exception('Stock update failed.');
        }
    }

    // ======================================
    // 9. COMPLETE TRANSACTION
    // ======================================

    $pdo->commit();

    // Clear shopping cart after successful order
    $_SESSION['cart'] = [];

    // Redirect to confirmation page
    header(
        'Location: /cart/order_success.php?order_id=' .
        urlencode($orderId)
    );
    exit;

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    header('Location: /cart/checkout.php?error=database');
    exit;

} catch (Exception $e) {

    // Undo database changes if transaction is active
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Keep detailed error in server log
    error_log('Order processing error: ' . $e->getMessage());

    // Return customer to checkout
    $error = $e->getMessage() === 'Not enough stock.'
        ? 'stock'
        : 'processing';

    header('Location: /cart/checkout.php?error=' . $error);
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Database error: ' . $e->getMessage());

    header('Location: /cart/checkout.php?error=database');
    exit;
}
