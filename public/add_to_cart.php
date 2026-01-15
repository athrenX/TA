<?php
/**
 * Add to Cart Script - VULNERABLE
 * Script untuk menambah produk ke keranjang
 */
require_once 'includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php?message=Please login to add items to cart');
}

// VULNERABLE: No CSRF protection, direct parameter usage
$product_id = $_GET['product_id'] ?? '';
$quantity = (int) ($_GET['quantity'] ?? 1);

if (empty($product_id)) {
    redirect('products.php?message=Invalid product');
}

// Check if product exists and is active - VULNERABLE: SQL injection
$product_query = "SELECT * FROM products WHERE id = '$product_id' AND status = 'active'";
$product = getSingleRow($product_query);

if (!$product) {
    redirect('products.php?message=Product not found');
}

// Check if product has enough stock
if ($product['stock'] < $quantity) {
    redirect("product_detail.php?id=$product_id&message=Not enough stock available");
}

$user_id = $_SESSION['user_id'];

// Check if product already in cart - VULNERABLE: SQL injection
$check_cart_query = "SELECT * FROM cart WHERE user_id = '$user_id' AND product_id = '$product_id'";
$existing_cart = getSingleRow($check_cart_query);

if ($existing_cart) {
    // Update quantity
    $new_quantity = $existing_cart['quantity'] + $quantity;
    
    // Check total stock again
    if ($product['stock'] < $new_quantity) {
        redirect("product_detail.php?id=$product_id&message=Cannot add more items, not enough stock");
    }
    
    // VULNERABLE: Direct SQL update
    $update_query = "UPDATE cart SET quantity = '$new_quantity', added_at = NOW() WHERE id = '{$existing_cart['id']}'";
    executeQuery($update_query);
    
    $_SESSION['message'] = "Product quantity updated in cart!";
} else {
    // Add new item to cart - VULNERABLE: Direct SQL insert
    $insert_query = "INSERT INTO cart (user_id, product_id, quantity, added_at) 
                     VALUES ('$user_id', '$product_id', '$quantity', NOW())";
    executeQuery($insert_query);
    
    $_SESSION['message'] = "Product added to cart!";
}

$_SESSION['message_type'] = 'success';

// Redirect back to product detail or cart
$redirect_url = $_GET['redirect'] ?? 'cart.php'; // VULNERABLE: Open redirect
redirect($redirect_url);
?>
