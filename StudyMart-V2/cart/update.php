<?php
require_once __DIR__ . '/../config/db.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . sm_url('cart/cart.php'));
    exit;
}

// Get submitted quantities
$quantities = $_POST['quantities'] ?? [];

// Make sure quantities are submitted as an array
if (!is_array($quantities)) {
    header('Location: ' . sm_url('cart/cart.php?error=invalid'));
    exit;
}

// Initialize cart if necessary
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

try {
    foreach ($quantities as $productId => $quantity) {

        $productId = filter_var($productId, FILTER_VALIDATE_INT);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

        // Skip invalid product IDs or quantities
        if (!$productId || $productId <= 0 || $quantity === false) {
            continue;
        }

        // Find product and check stock
        $stmt = $pdo->prepare(
            "SELECT stock FROM products WHERE id = ?"
        );

        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        // Remove product if it no longer exists
        if (!$product) {
            unset($_SESSION['cart'][$productId]);
            continue;
        }

        // Remove product if quantity is zero or negative
        if ($quantity <= 0) {
            unset($_SESSION['cart'][$productId]);
            continue;
        }

        // Prevent quantity from exceeding available stock
        if ($quantity > (int) $product['stock']) {
            $quantity = (int) $product['stock'];
        }

        // Update cart quantity
        if ($quantity > 0) {
            $_SESSION['cart'][$productId] = $quantity;
        } else {
            unset($_SESSION['cart'][$productId]);
        }
    }

    header('Location: ' . sm_url('cart/cart.php?updated=1'));
    exit;

} catch (PDOException $e) {
    error_log($e->getMessage());
    header('Location: ' . sm_url('cart/cart.php?error=database'));
    exit;
}