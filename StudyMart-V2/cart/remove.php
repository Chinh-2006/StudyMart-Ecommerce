<?php
require_once __DIR__ . '/../config/db.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . sm_url('cart/cart.php'));
    exit;
}

// Get product ID from submitted form
$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

// Validate product ID
if (!$productId || $productId <= 0) {
    header('Location: ' . sm_url('cart/cart.php?error=invalid'));
    exit;
}

// Check whether cart exists
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Remove product from cart
unset($_SESSION['cart'][$productId]);

// Redirect back to shopping cart
header('Location: ' . sm_url('cart/cart.php?removed=1'));
exit;