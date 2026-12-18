<?php

// ======================================
// CHECKOUT CONFIGURATION
// Change these values to adjust checkout
// ======================================

// Default shipping fee (VND)
$shippingFee = 30000;

// Minimum order amount for free shipping
// Set to 0 to disable free shipping
$freeShippingThreshold = 500000;

// Available payment methods
$paymentMethods = [
    'cod' => 'COD – Thanh toán khi nhận hàng',
    'bank' => 'QR chuyển khoản (mô phỏng, không dùng tiền thật)'
];

// Default order status
$defaultOrderStatus = 'pending';

// Default payment status
$defaultPaymentStatus = 'unpaid';


// ======================================
// SHIPPING FEE CALCULATION
// ======================================

function calculateShippingFee($subtotal, $shippingFee, $freeShippingThreshold)
{
    if ($freeShippingThreshold > 0 && $subtotal >= $freeShippingThreshold) {
        return 0;
    }

    return $shippingFee;
}
