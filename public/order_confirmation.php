<?php
/**
 * Order Confirmation Page - VULNERABLE
 * Halaman konfirmasi pesanan dengan desain seperti homepage
 */
$page_title = "Order Confirmation";
// Load core configuration and helpers first so redirects and permission checks run before output
require_once 'includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php?message=Please login to view order confirmation');
}

// Get order ID from URL parameter
$order_id = $_GET['order_id'] ?? '';

if (empty($order_id)) {
    redirect('orders.php?message=Order not found');
}

// Fetch order details - VULNERABLE: Direct SQL injection
$order_query = "SELECT o.*, u.full_name, u.email
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                WHERE o.id = '$order_id' AND o.user_id = '{$_SESSION['user_id']}'";

$order = getSingleRow($order_query);

if (!$order) {
    redirect('orders.php?message=Order not found');
}

// Fetch order items - VULNERABLE: Direct SQL injection
$items_query = "SELECT oi.*, p.name, p.image
                FROM order_items oi
                LEFT JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = '$order_id'";

$order_items = getMultipleRows($items_query);

// Calculate totals
$subtotal = 0;
foreach ($order_items as $item) {
    $subtotal += $item['subtotal'];
}
$tax_rate = 0.10;
$tax_amount = $subtotal * $tax_rate;
$shipping_cost = $subtotal > 100.00 ? 0 : 9.99;
$total = $subtotal + $tax_amount + $shipping_cost;

// Query featured products for the bottom section - VULNERABLE: Direct SQL injection
$products_query = "SELECT p.*, c.name as category_name FROM products p
                   LEFT JOIN categories c ON p.category_id = c.id
                   WHERE p.status = 'active' AND p.id != '{$order_items[0]['product_id']}'
                   ORDER BY p.created_at DESC
                   LIMIT 4";
$featured_products = getMultipleRows($products_query) ?? [];

?>

<?php include 'includes/header.php'; ?>

<div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">
    <div class="container mx-auto px-4 py-8">
        <!-- Success Messages -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-6 flex items-center">
                <svg class="w-6 h-6 text-green-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-green-800 font-medium"><?php echo htmlspecialchars($_SESSION['message']); ?></p>
            </div>
            <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
        <?php endif; ?>

        <!-- Order Confirmation Hero Section -->
        <div class="bg-gradient-to-r from-green-600 via-emerald-600 to-green-800 rounded-3xl shadow-2xl p-12 mb-12 text-center relative overflow-hidden">
            <div class="absolute inset-0 bg-black bg-opacity-20"></div>
            <div class="relative z-10">
                <div class="bg-white bg-opacity-20 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-6">
                    <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h1 class="text-6xl font-bold text-white mb-6 leading-tight">
                    Order <span class="bg-gradient-to-r from-yellow-400 to-orange-500 bg-clip-text text-transparent">Confirmed!</span>
                </h1>
                <p class="text-xl text-green-100 mb-8 max-w-2xl mx-auto leading-relaxed">
                    Thank you for your purchase! Your order has been successfully placed and is being processed.
                </p>
                <div class="bg-white bg-opacity-10 rounded-xl p-6 inline-block">
                    <p class="text-green-100 text-lg">Order #<?php echo htmlspecialchars($order['id']); ?></p>
                    <p class="text-white font-bold text-2xl"><?php echo formatCurrency($order['total_amount']); ?></p>
                </div>
            </div>

            <!-- Decorative Elements -->
            <div class="absolute top-10 left-10 w-20 h-20 bg-white bg-opacity-10 rounded-full"></div>
            <div class="absolute bottom-10 right-10 w-16 h-16 bg-white bg-opacity-10 rounded-full"></div>
            <div class="absolute top-1/2 left-1/4 w-12 h-12 bg-white bg-opacity-10 rounded-full"></div>
        </div>

        <!-- Order Details Section -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
            <!-- Order Summary -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100">
                    <h2 class="text-3xl font-bold text-gray-900 mb-6 flex items-center">
                        <svg class="w-8 h-8 mr-3 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                        Order Details
                    </h2>

                    <!-- Order Items -->
                    <div class="space-y-6">
                        <?php foreach ($order_items as $item): ?>
                            <div class="flex items-center space-x-6 p-4 bg-gray-50 rounded-xl border border-gray-200">
                                <div class="flex-shrink-0">
                                    <?php if ($item['image'] && file_exists('uploads/' . $item['image'])): ?>
                                        <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>"
                                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                                             class="w-20 h-20 object-cover rounded-lg">
                                    <?php else: ?>
                                        <div class="w-20 h-20 bg-gradient-to-br from-gray-100 to-gray-200 rounded-lg flex items-center justify-center">
                                            <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                        </svg>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow">
                                    <h3 class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($item['name']); ?></h3>
                                    <p class="text-gray-600">Quantity: <?php echo $item['quantity']; ?> × <?php echo formatCurrency($item['product_price']); ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xl font-bold text-gray-900"><?php echo formatCurrency($item['subtotal']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Order Info -->
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <h4 class="font-semibold text-gray-900 mb-2">Order Information</h4>
                                <p class="text-gray-600"><strong>Order Number:</strong> #<?php echo htmlspecialchars($order['id']); ?></p>
                                <p class="text-gray-600"><strong>Order Date:</strong> <?php echo date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?></p>
                                <p class="text-gray-600"><strong>Status:</strong>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold
                                        <?php echo $order['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' :
                                                 ($order['status'] === 'completed' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'); ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </p>
                                <?php
                                    // Extract payment proof path from notes if present
                                    $payment_proof_path = null;
                                    if (!empty($order['notes']) && preg_match('/Payment proof:\s*(\S+)/', $order['notes'], $m)) {
                                        $payment_proof_path = $m[1];
                                    }
                                ?>
                                <p class="text-gray-600"><strong>Payment Method:</strong> <?php echo htmlspecialchars($order['payment_method'] ?? 'BRI transfer'); ?></p>
                                <p class="text-gray-600"><strong>Bank:</strong> BRI (Rek: 707601020749503)</p>
                                <?php if ($payment_proof_path && file_exists($payment_proof_path)): ?>
                                    <div class="mt-3">
                                        <strong>Bukti Transfer:</strong>
                                        <div class="mt-2">
                                            <img src="<?php echo htmlspecialchars($payment_proof_path); ?>" alt="Bukti Transfer" style="max-width:100%; height:auto; border:1px solid #eee; border-radius:8px;">
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-900 mb-2">Customer Information</h4>
                                <p class="text-gray-600"><strong>Name:</strong> <?php echo htmlspecialchars($order['full_name']); ?></p>
                                <p class="text-gray-600"><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Summary Sidebar -->
            <div class="space-y-6">
                <div class="bg-white rounded-2xl shadow-xl p-6 border border-gray-100">
                    <h3 class="text-xl font-bold text-gray-900 mb-6">Order Summary</h3>
                    <div class="space-y-4">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Subtotal</span>
                            <span class="font-semibold"><?php echo formatCurrency($subtotal); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Tax (10%)</span>
                            <span class="font-semibold"><?php echo formatCurrency($tax_amount); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Shipping</span>
                            <span class="font-semibold"><?php echo $shipping_cost > 0 ? formatCurrency($shipping_cost) : 'Free'; ?></span>
                        </div>
                        <hr class="border-gray-200">
                        <div class="flex justify-between text-xl font-bold">
                            <span>Total</span>
                            <span class="text-green-600"><?php echo formatCurrency($total); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="bg-white rounded-2xl shadow-xl p-6 border border-gray-100">
                    <h3 class="text-xl font-bold text-gray-900 mb-6">What's Next?</h3>
                    <div class="space-y-4">
                        <a href="orders.php"
                           class="w-full bg-gradient-to-r from-blue-500 to-blue-600 text-white font-semibold py-3 px-4 rounded-lg hover:shadow-lg transform hover:scale-105 transition-all duration-200 flex items-center justify-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                            View All Orders
                        </a>
                        <a href="products.php"
                           class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white font-semibold py-3 px-4 rounded-lg hover:shadow-lg transform hover:scale-105 transition-all duration-200 flex items-center justify-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                            </svg>
                            Continue Shopping
                        </a>
                    </div>
                </div>

                <!-- Order Status Info -->
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-2xl p-6 border border-blue-200">
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                        <svg class="w-6 h-6 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Order Status
                    </h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex items-center space-x-3">
                            <div class="w-3 h-3 bg-yellow-400 rounded-full"></div>
                            <span class="text-gray-700">Order Received</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <div class="w-3 h-3 bg-gray-300 rounded-full"></div>
                            <span class="text-gray-500">Processing</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <div class="w-3 h-3 bg-gray-300 rounded-full"></div>
                            <span class="text-gray-500">Shipped</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <div class="w-3 h-3 bg-gray-300 rounded-full"></div>
                            <span class="text-gray-500">Delivered</span>
                        </div>
                    </div>
                    <p class="text-gray-600 text-sm mt-4">
                        You'll receive an email update when your order status changes.
                    </p>
                </div>
            </div>
        </div>

        <!-- Featured Products Section -->
        <?php if (!empty($featured_products)): ?>
            <div class="mb-12">
                <div class="text-center mb-12">
                    <h2 class="text-4xl font-bold text-gray-900 mb-4">
                        <span class="bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                            You Might Also Like
                        </span>
                    </h2>
                    <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                        Discover more amazing products that complement your recent purchase.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                    <?php foreach ($featured_products as $product): ?>
                        <div class="group bg-white rounded-2xl shadow-lg hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 border border-gray-100 overflow-hidden">
                            <!-- Product Image -->
                            <div class="aspect-square overflow-hidden relative">
                                <?php if ($product['image'] && file_exists('uploads/' . $product['image'])): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>"
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                                <?php else: ?>
                                    <div class="w-full h-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                                        <svg class="w-16 h-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                        </svg>
                                    </div>
                                <?php endif; ?>

                                <!-- Stock Badge -->
                                <div class="absolute top-4 left-4">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold
                                        <?php echo $product['stock'] > 10 ? 'bg-green-100 text-green-800' : ($product['stock'] > 0 ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'); ?>">
                                        <?php if ($product['stock'] > 10): ?>
                                            In Stock
                                        <?php elseif ($product['stock'] > 0): ?>
                                            Low Stock
                                        <?php else: ?>
                                            Out of Stock
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Product Info -->
                            <div class="p-6">
                                <div class="mb-3">
                                    <span class="inline-block px-3 py-1 bg-blue-100 text-blue-800 text-xs font-semibold rounded-full mb-2">
                                        <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                                    </span>
                                </div>

                                <h3 class="text-lg font-bold text-gray-900 mb-2 line-clamp-2 leading-tight">
                                    <a href="product_detail.php?id=<?php echo $product['id']; ?>"
                                       class="hover:text-blue-600 transition-colors duration-200">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </a>
                                </h3>

                                <p class="text-gray-600 text-sm mb-4 line-clamp-2">
                                    <?php echo htmlspecialchars(substr($product['description'], 0, 80)); ?>...
                                </p>

                                <div class="flex items-center justify-between mb-4">
                                    <span class="text-2xl font-bold text-blue-600">
                                        <?php echo formatCurrency($product['price']); ?>
                                    </span>
                                </div>

                                <!-- Action Buttons -->
                                <a href="product_detail.php?id=<?php echo $product['id']; ?>"
                                   class="w-full bg-gradient-to-r from-blue-500 to-blue-600 text-white font-semibold py-3 px-4 rounded-lg hover:shadow-lg transform hover:scale-105 transition-all duration-200 flex items-center justify-center">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    View Details
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Call to Action Section -->
        <div class="bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500 rounded-3xl shadow-2xl p-12 text-center text-white relative overflow-hidden">
            <div class="absolute inset-0 bg-black bg-opacity-20"></div>
            <div class="relative z-10">
                <h2 class="text-4xl font-bold mb-6">Happy Shopping!</h2>
                <p class="text-xl mb-8 max-w-2xl mx-auto opacity-90">
                    Thank you for choosing Click & Smile. We hope to serve you again soon with more amazing products and great deals.
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="products.php"
                       class="inline-block bg-white text-purple-600 font-bold py-4 px-8 rounded-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300 text-lg">
                        <svg class="w-6 h-6 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                        Shop More
                    </a>
                    <a href="contact.php"
                       class="inline-block bg-transparent border-2 border-white text-white font-bold py-4 px-8 rounded-xl hover:bg-white hover:text-purple-600 transition-all duration-300 text-lg">
                        <svg class="w-6 h-6 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                        </svg>
                        Contact Support
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
