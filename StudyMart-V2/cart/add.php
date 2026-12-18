<?php
require_once __DIR__ . '/../config/db.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . sm_url('index.php'));
    exit;
}

// Get product ID
$productId = filter_input(
    INPUT_POST,
    'product_id',
    FILTER_VALIDATE_INT
);

// Validate product ID
if (!$productId || $productId <= 0) {
    header('Location: ' . sm_url('index.php'));
    exit;
}

try {

    // Retrieve product from database
    $stmt = $pdo->prepare(
        "SELECT id, stock FROM products WHERE id = ?"
    );

    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    // Check whether product exists
    if (!$product) {
        header('Location: ' . sm_url('index.php'));
        exit;
    }

    // Initialize shopping cart
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Get current quantity
    $currentQuantity = (int) ($_SESSION['cart'][$productId] ?? 0);

    // Check available stock
    if ($currentQuantity >= (int) $product['stock']) {
        header('Location: ' . sm_url('cart/cart.php?error=stock'));
        exit;
    }

    // Add product to cart
    $_SESSION['cart'][$productId] = $currentQuantity + 1;

    header('Location: ' . sm_url('cart/cart.php?added=1'));
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    header('Location: ' . sm_url('cart/cart.php?error=database'));
    exit;
}
