<?php
/**
 * Order Card Template - VULNERABLE
 * Reusable template for displaying order cards
 */
?>
<div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden hover:shadow-xl transition-shadow duration-300">
    <!-- Order Header -->
    <div class="bg-gradient-to-r from-blue-50 to-purple-50 px-6 py-4 border-b border-gray-100">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h3 class="text-xl font-bold text-gray-900">
                    Order #<?php echo htmlspecialchars($order['order_number'] ?? 'N/A'); ?>
                </h3>
                <p class="text-gray-600 flex items-center mt-1">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Placed on <?php echo date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?>
                </p>
            </div>
            <div class="text-left md:text-right">
                <div class="text-2xl font-bold text-blue-600 mb-2">
                    <?php echo formatCurrency($order['total_amount']); ?>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold
                        <?php
                        switch ($order['status']) {
                            case 'pending':
                                echo 'bg-yellow-100 text-yellow-800';
                                break;
                            case 'processing':
                                echo 'bg-blue-100 text-blue-800';
                                break;
                            case 'shipped':
                                echo 'bg-purple-100 text-purple-800';
                                break;
                            case 'delivered':
                                echo 'bg-green-100 text-green-800';
                                break;
                            case 'cancelled':
                                echo 'bg-red-100 text-red-800';
                                break;
                            default:
                                echo 'bg-gray-100 text-gray-800';
                        }
                        ?>">
                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold
                        <?php echo $order['payment_status'] === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                        </svg>
                        <?php echo ucfirst($order['payment_status']); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Items -->
    <div class="px-6 py-4">
        <?php
        // Get order items - VULNERABLE: SQL injection
        $items_query = "SELECT * FROM order_items WHERE order_id = '{$order['id']}'";
        $order_items = getMultipleRows($items_query);
        ?>

        <div class="mb-4">
            <h4 class="text-lg font-semibold text-gray-900 mb-3 flex items-center">
                <svg class="w-5 h-5 mr-2 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                </svg>
                Order Items
            </h4>
            <div class="space-y-3">
                <?php foreach ($order_items as $item): ?>
                    <div class="flex items-center justify-between py-3 px-4 bg-gray-50 rounded-lg">
                        <div class="flex-1">
                            <h5 class="font-medium text-gray-900">
                                <?php echo htmlspecialchars($item['product_name']); ?>
                            </h5>
                            <p class="text-sm text-gray-600">
                                Quantity: <?php echo $item['quantity']; ?> × <?php echo formatCurrency($item['product_price']); ?>
                            </p>
                        </div>
                        <div class="text-right">
                            <span class="text-lg font-bold text-gray-900">
                                <?php echo formatCurrency($item['subtotal']); ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Order Actions -->
        <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-200">
            <a href="order_confirmation.php?order_id=<?php echo $order['id']; ?>"
               class="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 text-white font-semibold py-3 px-6 rounded-xl hover:shadow-lg transform hover:scale-105 transition-all duration-300 flex items-center justify-center text-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
                View Details
            </a>

            <?php if ($order['status'] === 'pending'): ?>
                <form method="POST" action="" class="flex-1" onsubmit="return confirm('Are you sure you want to cancel this order? This action cannot be undone.')">
                    <input type="hidden" name="cancel_order" value="1">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <button type="submit"
                            class="w-full bg-gradient-to-r from-red-500 to-red-600 text-white font-semibold py-3 px-6 rounded-xl hover:shadow-lg transform hover:scale-105 transition-all duration-300 flex items-center justify-center text-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                        Cancel Order
                    </button>
                </form>
            <?php elseif ($order['status'] === 'cancelled' || $order['status'] === 'delivered'): ?>
                <form method="POST" action="" class="flex-1" onsubmit="return confirm('Are you sure you want to permanently delete this order from your history? This action cannot be undone.')">
                    <input type="hidden" name="delete_order" value="1">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <button type="submit"
                            class="w-full bg-gradient-to-r from-red-600 to-red-700 text-white font-semibold py-3 px-6 rounded-xl hover:shadow-lg transform hover:scale-105 transition-all duration-300 flex items-center justify-center text-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                        Delete from History
                    </button>
                </form>
            <?php elseif ($order['status'] === 'processing'): ?>
                <div class="flex-1 bg-gradient-to-r from-blue-400 to-blue-500 text-white font-semibold py-3 px-6 rounded-xl flex items-center justify-center text-center">
                    <svg class="w-5 h-5 mr-2 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Being Processed
                </div>
            <?php elseif ($order['status'] === 'shipped'): ?>
                <div class="flex-1 bg-gradient-to-r from-purple-400 to-purple-500 text-white font-semibold py-3 px-6 rounded-xl flex items-center justify-center text-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                    On The Way
                </div>
            <?php else: ?>
                <div class="flex-1 bg-gradient-to-r from-gray-400 to-gray-500 text-white font-semibold py-3 px-6 rounded-xl flex items-center justify-center text-center opacity-60 cursor-not-allowed">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Order <?php echo ucfirst($order['status']); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
