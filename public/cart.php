<?php
/**
 * Shopping Cart Page - VULNERABLE
 * Halaman keranjang belanja
 */
$page_title = "Shopping Cart";
// Load core configuration and helpers first so redirects and POST handling work before output
require_once 'includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php?message=Please login to view your cart');
}

$user_id = $_SESSION['user_id'];

// Handle cart updates
if ($_POST) {
    if (isset($_POST['update_cart'])) {
        // VULNERABLE: No CSRF protection, direct parameter usage
        foreach ($_POST['quantities'] as $cart_id => $quantity) {
            $quantity = (int) $quantity;
            $cart_id = (int) $cart_id;
            
            if ($quantity <= 0) {
                // Remove item
                $delete_query = "DELETE FROM cart WHERE id = '$cart_id' AND user_id = '$user_id'";
                executeQuery($delete_query);
            } else {
                // Update quantity - VULNERABLE: Direct SQL update
                $update_query = "UPDATE cart SET quantity = '$quantity' WHERE id = '$cart_id' AND user_id = '$user_id'";
                executeQuery($update_query);
            }
        }
        
        $_SESSION['message'] = "Cart updated successfully!";
        $_SESSION['message_type'] = 'success';
        redirect('cart.php');
    }
    
    if (isset($_POST['remove_item'])) {
        $cart_id = (int) $_POST['cart_id'];
        // VULNERABLE: Direct SQL delete
        $delete_query = "DELETE FROM cart WHERE id = '$cart_id' AND user_id = '$user_id'";
        executeQuery($delete_query);
        
        $_SESSION['message'] = "Item removed from cart!";
        $_SESSION['message_type'] = 'success';
        redirect('cart.php');
    }
}

// Get cart items - VULNERABLE: Direct SQL with joins
$cart_query = "SELECT c.*, p.name, p.price, p.image, p.stock 
               FROM cart c 
               JOIN products p ON c.product_id = p.id 
               WHERE c.user_id = '$user_id' 
               ORDER BY c.added_at DESC";
$cart_items = getMultipleRows($cart_query);

// Calculate totals
$total_items = 0;
$subtotal = 0;
foreach ($cart_items as $item) {
    $total_items += $item['quantity'];
    $subtotal += $item['price'] * $item['quantity'];
}

$tax_rate = 0.10; // 10% tax
$tax_amount = $subtotal * $tax_rate;
$shipping_cost = $subtotal > 100 ? 0 : 9.99; // Free shipping over $100
$total = $subtotal + $tax_amount + $shipping_cost;
?>

<?php include 'includes/header.php'; ?>

<div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">
    <div class="container mx-auto px-4 py-8">
        <!-- Page Header -->
        <div class="text-center mb-12">
            <h1 class="text-5xl font-bold text-gray-900 mb-4">
                <span class="bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                    Shopping Cart
                </span>
            </h1>
            <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                Review your items and proceed to checkout when you're ready.
            </p>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="bg-<?php echo $_SESSION['message_type'] === 'success' ? 'green' : 'red'; ?>-50 border border-<?php echo $_SESSION['message_type'] === 'success' ? 'green' : 'red'; ?>-200 rounded-xl p-4 mb-6 flex items-center">
                <svg class="w-6 h-6 text-<?php echo $_SESSION['message_type'] === 'success' ? 'green' : 'red'; ?>-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-<?php echo $_SESSION['message_type'] === 'success' ? 'green' : 'red'; ?>-800 font-medium"><?php echo htmlspecialchars($_SESSION['message']); ?></p>
            </div>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>

        <?php if (!empty($cart_items)): ?>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Cart Items -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                        <div class="bg-gradient-to-r from-blue-50 to-purple-50 px-6 py-4 border-b border-gray-100">
                            <h2 class="text-xl font-bold text-gray-900 flex items-center">
                                <svg class="w-6 h-6 mr-3 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-1.1 5H19M7 13l-1.1 5M7 13l1.1-5"></path>
                                </svg>
                                Cart Items (<?php echo $total_items; ?>)
                            </h2>
                        </div>

                        <form method="POST" action="">
                            <div class="divide-y divide-gray-100">
                                <?php foreach ($cart_items as $item): ?>
                                    <div class="p-6 hover:bg-gray-50 transition-colors duration-200">
                                        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                                            <!-- Product Image -->
                                            <div class="flex-shrink-0">
                                                <?php if ($item['image'] && file_exists('uploads/' . $item['image'])): ?>
                                                    <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>"
                                                         alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                         class="w-20 h-20 object-cover rounded-lg border border-gray-200">
                                                <?php else: ?>
                                                    <div class="w-20 h-20 bg-gradient-to-br from-gray-100 to-gray-200 rounded-lg flex items-center justify-center">
                                                        <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                                        </svg>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Product Details -->
                                            <div class="flex-1 min-w-0">
                                                <h3 class="text-lg font-semibold text-gray-900 mb-1">
                                                    <a href="product_detail.php?id=<?php echo $item['product_id']; ?>"
                                                       class="hover:text-blue-600 transition-colors duration-200">
                                                        <?php echo htmlspecialchars($item['name']); ?>
                                                    </a>
                                                </h3>
                                                <p class="text-sm text-gray-600 mb-2">
                                                    Stock: <?php echo $item['stock']; ?> available
                                                </p>
                                                <div class="flex items-center justify-between">
                                                    <span class="text-lg font-bold text-blue-600">
                                                        <?php echo formatCurrency($item['price']); ?> each
                                                    </span>
                                                </div>
                                            </div>

                                            <!-- Quantity and Actions -->
                                            <div class="flex flex-col sm:flex-row items-center gap-3">
                                                <div class="flex items-center">
                                                    <label class="text-sm font-medium text-gray-700 mr-2">Qty:</label>
                                                    <input type="number"
                                                           name="quantities[<?php echo $item['id']; ?>]"
                                                           value="<?php echo $item['quantity']; ?>"
                                                           min="0"
                                                           max="<?php echo $item['stock']; ?>"
                                                           class="w-20 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-center">
                                                </div>

                                                <div class="text-right">
                                                    <div class="text-lg font-bold text-gray-900 mb-2">
                                                        <?php echo formatCurrency($item['price'] * $item['quantity']); ?>
                                                    </div>
                                                    <button type="submit"
                                                            name="remove_item"
                                                            value="1"
                                                            class="inline-flex items-center px-3 py-1 bg-red-100 hover:bg-red-200 text-red-700 text-sm font-medium rounded-lg transition-colors duration-200"
                                                            onclick="return confirm('Remove this item from cart?')">
                                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                        </svg>
                                                        Remove
                                                    </button>
                                                    <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Cart Actions -->
                            <div class="bg-gray-50 px-6 py-4 border-t border-gray-100">
                                <div class="flex flex-col sm:flex-row gap-3 justify-between items-center">
                                    <a href="products.php"
                                       class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-gray-500 to-gray-600 text-white font-semibold rounded-lg hover:shadow-lg transform hover:scale-105 transition-all duration-200">
                                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                        </svg>
                                        Continue Shopping
                                    </a>

                                    <button type="submit"
                                            name="update_cart"
                                            class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-500 to-blue-600 text-white font-semibold rounded-lg hover:shadow-lg transform hover:scale-105 transition-all duration-200">
                                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                        </svg>
                                        Update Cart
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 sticky top-8">
                        <div class="bg-gradient-to-r from-green-50 to-blue-50 px-6 py-4 border-b border-gray-100">
                            <h2 class="text-xl font-bold text-gray-900 flex items-center">
                                <svg class="w-6 h-6 mr-3 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                </svg>
                                Order Summary
                            </h2>
                        </div>

                        <div class="p-6">
                            <div class="space-y-4 mb-6">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600">Items (<?php echo $total_items; ?>):</span>
                                    <span class="font-semibold"><?php echo formatCurrency($subtotal); ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600">Tax (10%):</span>
                                    <span class="font-semibold"><?php echo formatCurrency($tax_amount); ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600">Shipping:</span>
                                    <span class="font-semibold">
                                        <?php if ($shipping_cost > 0): ?>
                                            <?php echo formatCurrency($shipping_cost); ?>
                                        <?php else: ?>
                                            <span class="text-green-600 font-bold">FREE</span>
                                        <?php endif; ?>
                                    </span>
                                </div>

                                <?php if ($shipping_cost > 0): ?>
                                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                                        <p class="text-sm text-blue-800">
                                            Add <span class="font-bold"><?php echo formatCurrency(100 - $subtotal); ?></span> more for free shipping!
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="border-t border-gray-200 pt-4 mb-6">
                                <div class="flex justify-between items-center text-xl font-bold">
                                    <span>Total:</span>
                                    <span class="text-blue-600"><?php echo formatCurrency($total); ?></span>
                                </div>
                            </div>

                            <a href="checkout.php"
                               class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white font-bold py-4 px-6 rounded-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300 flex items-center justify-center text-center">
                                <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                                </svg>
                                Proceed to Checkout
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- Empty Cart -->
            <div class="bg-white rounded-2xl shadow-xl p-12 text-center border border-gray-100">
                <div class="max-w-md mx-auto">
                    <div class="bg-gray-100 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-6">
                        <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-1.1 5H19M7 13l-1.1 5M7 13l1.1-5"></path>
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-4">Your Cart is Empty</h3>
                    <p class="text-gray-600 mb-8">
                        Looks like you haven't added any items to your cart yet. Start shopping to fill it up!
                    </p>
                    <a href="products.php"
                       class="inline-block bg-gradient-to-r from-blue-500 to-blue-600 text-white font-bold py-4 px-8 rounded-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300">
                        <svg class="w-6 h-6 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                        Start Shopping
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <!-- VULNERABLE: Display cart data for debugging -->
        <?php if (isset($_GET['debug'])): ?>
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mt-8">
                <h3 class="text-lg font-semibold text-yellow-800 mb-2 flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                    </svg>
                    Debug Information
                </h3>
                <details class="text-sm">
                    <summary class="cursor-pointer text-yellow-700">Click to view cart data</summary>
                    <pre class="mt-2 text-xs bg-yellow-100 p-2 rounded"><?php print_r($cart_items); ?></pre>
                    <p class="mt-2 text-yellow-700">
                        <strong>Warning:</strong> This debug information exposes potential security vulnerabilities.
                        Never display raw data in production environments.
                    </p>
                </details>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
