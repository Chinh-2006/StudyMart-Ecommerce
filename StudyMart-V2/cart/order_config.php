<?php

// ==========================================
// ORDER DATABASE CONFIGURATION
// Adjust these settings to match the SQL
// database during group integration.
// ==========================================

$orderDb = [

    // Main orders table
    'orders_table' => 'orders',

    // Individual products belonging to an order
    'order_items_table' => 'order_items',

    // Orders table columns
    'orders_columns' => [
        'customer_name' => 'customer_name',
        'phone' => 'phone',
        'address' => 'address',
        'subtotal' => 'subtotal',
        'shipping_fee' => 'shipping_fee',
        'discount' => 'discount',
        'coupon_code' => 'coupon_code',
        'total' => 'total',
        'payment_method' => 'payment_method',
        'order_status' => 'order_status',
        'payment_status' => 'payment_status',
        'created_at' => 'created_at',
    ],

    // Set to true only if the orders table has a user_id column
    'include_user_id' => true,
    'user_id_column' => 'user_id',

    // Order items table columns
    'items_columns' => [
        'order_id' => 'order_id',
        'product_id' => 'product_id',
        'quantity' => 'quantity',
        'price' => 'price',
        'subtotal' => 'subtotal',
    ],

    // Products table configuration
    'products_table' => 'products',
    'product_id_column' => 'id',
    'product_stock_column' => 'stock',

    // Order defaults
    'default_order_status' => 'pending',
    'default_payment_status' => 'unpaid',
];
