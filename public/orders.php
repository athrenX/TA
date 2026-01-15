<?php
/**
 * User Orders Page - VULNERABLE
 * Halaman daftar pesanan user
 */
$page_title = "My Orders";
// Load core configuration and helpers first so POST handling and redirects work before output
require_once 'includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php?message=Please login to view your orders');
}

$user_id = $_SESSION['user_id'];

// Handle order cancellation - VULNERABLE: No proper validation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $order_id = $_POST['order_id'] ?? '';

    if (!empty($order_id)) {
        // VULNERABLE: Direct SQL injection - no validation that user owns this order
        $cancel_query = "UPDATE orders SET status = 'cancelled' WHERE id = '$order_id' AND user_id = '$user_id'";
        executeQuery($cancel_query);

        // VULNERABLE: No success/failure checking
        $_SESSION['message'] = "Order has been cancelled successfully.";
        $_SESSION['message_type'] = 'success';
        $redirect_url = 'orders.php' . (isset($_GET['tab']) ? '?tab=' . urlencode($_GET['tab']) : '');
        redirect($redirect_url);
        exit;
    }
}

// Handle order deletion - VULNERABLE: No proper validation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    $order_id = $_POST['order_id'] ?? '';

    if (!empty($order_id)) {
        // VULNERABLE: Direct SQL deletion - no validation that user owns this order
        $delete_query = "DELETE FROM orders WHERE id = '$order_id' AND user_id = '$user_id'";
        executeQuery($delete_query);

        // VULNERABLE: No success/failure checking
        $_SESSION['message'] = "Order has been permanently deleted from history.";
        $_SESSION['message_type'] = 'success';
        $redirect_url = 'orders.php' . (isset($_GET['tab']) ? '?tab=' . urlencode($_GET['tab']) : '');
        redirect($redirect_url);
        exit;
    }
}

// Get current tab from URL parameter
$current_tab = $_GET['tab'] ?? 'pending';

// Fetch all orders for the current user - VULNERABLE: Direct SQL injection
$query = "SELECT o.*, 
                 GROUP_CONCAT(CONCAT(oi.quantity, 'x ', p.name) SEPARATOR ', ') as items_summary
          FROM orders o 
          LEFT JOIN order_items oi ON o.id = oi.order_id 
          LEFT JOIN products p ON oi.product_id = p.id 
          WHERE o.user_id = '$user_id' 
          GROUP BY o.id 
          ORDER BY o.created_at DESC";

$orders = getMultipleRows($query);

// Separate orders by status
$pending_orders = array_filter($orders, fn($order) => $order['status'] === 'pending');
$processing_orders = array_filter($orders, fn($order) => $order['status'] === 'processing');
$shipped_orders = array_filter($orders, fn($order) => $order['status'] === 'shipped');
$delivered_orders = array_filter($orders, fn($order) => $order['status'] === 'delivered');
$cancelled_orders = array_filter($orders, fn($order) => $order['status'] === 'cancelled');

// Filter orders based on current tab
if ($current_tab === 'pending') {
    $display_orders = $pending_orders;
} elseif ($current_tab === 'processing') {
    $display_orders = $processing_orders;
} elseif ($current_tab === 'shipped') {
    $display_orders = $shipped_orders;
} elseif ($current_tab === 'delivered') {
    $display_orders = $delivered_orders;
} elseif ($current_tab === 'cancelled') {
    $display_orders = $cancelled_orders;
} else {
    $display_orders = $pending_orders; // default
}
?>

<?php include 'includes/header.php'; ?>

<div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">
    <div class="container mx-auto px-4 py-8">
        <!-- Page Header -->
        <div class="mb-8">
            <div class="text-center mb-8">
                <h1 class="text-4xl font-bold text-gray-900 mb-4">
                    <span class="bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                        My Orders
                    </span>
                </h1>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                    Track and manage all your orders in one place.
                </p>
            </div>
        </div>

        <?php if (!empty($orders)): ?>
            <!-- Orders Summary -->
            <div class="mb-8 bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                <div class="text-center">
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">Orders Summary</h3>
                    <p class="text-gray-600 mb-4">You have placed <?php echo count($orders); ?> order(s) with us</p>
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-yellow-600 mb-1"><?php echo count($pending_orders); ?></div>
                            <div class="text-xs text-gray-600">Pending</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-blue-600 mb-1"><?php echo count($processing_orders); ?></div>
                            <div class="text-xs text-gray-600">Processing</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-purple-600 mb-1"><?php echo count($shipped_orders); ?></div>
                            <div class="text-xs text-gray-600">Shipped</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-green-600 mb-1"><?php echo count($delivered_orders); ?></div>
                            <div class="text-xs text-gray-600">Delivered</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-red-600 mb-1"><?php echo count($cancelled_orders); ?></div>
                            <div class="text-xs text-gray-600">Cancelled</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-indigo-600 mb-1"><?php echo formatCurrency(array_sum(array_column($orders, 'total_amount'))); ?></div>
                            <div class="text-xs text-gray-600">Total Spent</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Status Tabs -->
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                <!-- Tab Navigation -->
                <div class="border-b border-gray-200">
                    <nav class="flex overflow-x-auto px-6 scrollbar-hide" aria-label="Order Status Tabs">
                        <div class="flex space-x-8 min-w-max">
                            <button onclick="switchTab('pending')" id="tab-pending" class="tab-button whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm <?php echo $current_tab === 'pending' ? 'border-yellow-500 text-yellow-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> transition-colors duration-200">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span class="hidden sm:inline">Pending</span>
                                    <span class="sm:hidden">Wait</span>
                                    <?php if (count($pending_orders) > 0): ?>
                                        <span class="ml-2 bg-yellow-100 text-yellow-800 text-xs font-bold px-2 py-1 rounded-full">
                                            <?php echo count($pending_orders); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </button>
                            <button onclick="switchTab('processing')" id="tab-processing" class="tab-button whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm <?php echo $current_tab === 'processing' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> transition-colors duration-200">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    <span class="hidden sm:inline">Processing</span>
                                    <span class="sm:hidden">Proc</span>
                                    <?php if (count($processing_orders) > 0): ?>
                                        <span class="ml-2 bg-blue-100 text-blue-800 text-xs font-bold px-2 py-1 rounded-full">
                                            <?php echo count($processing_orders); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </button>
                            <button onclick="switchTab('shipped')" id="tab-shipped" class="tab-button whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm <?php echo $current_tab === 'shipped' ? 'border-purple-500 text-purple-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> transition-colors duration-200">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                    </svg>
                                    <span class="hidden sm:inline">Shipped</span>
                                    <span class="sm:hidden">Ship</span>
                                    <?php if (count($shipped_orders) > 0): ?>
                                        <span class="ml-2 bg-purple-100 text-purple-800 text-xs font-bold px-2 py-1 rounded-full">
                                            <?php echo count($shipped_orders); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </button>
                            <button onclick="switchTab('delivered')" id="tab-delivered" class="tab-button whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm <?php echo $current_tab === 'delivered' ? 'border-green-500 text-green-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> transition-colors duration-200">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span class="hidden sm:inline">Delivered</span>
                                    <span class="sm:hidden">Done</span>
                                    <?php if (count($delivered_orders) > 0): ?>
                                        <span class="ml-2 bg-green-100 text-green-800 text-xs font-bold px-2 py-1 rounded-full">
                                            <?php echo count($delivered_orders); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </button>
                            <button onclick="switchTab('cancelled')" id="tab-cancelled" class="tab-button whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm <?php echo $current_tab === 'cancelled' ? 'border-red-500 text-red-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> transition-colors duration-200">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                    <span class="hidden sm:inline">Cancelled</span>
                                    <span class="sm:hidden">Cancel</span>
                                    <?php if (count($cancelled_orders) > 0): ?>
                                        <span class="ml-2 bg-red-100 text-red-800 text-xs font-bold px-2 py-1 rounded-full">
                                            <?php echo count($cancelled_orders); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </button>
                        </div>
                    </nav>
                </div>                <!-- Tab Content -->
                <div class="p-6">
                    <!-- Pending Orders Tab Content -->
                    <div id="content-pending" class="tab-content <?php echo $current_tab === 'pending' ? '' : 'hidden'; ?>">
                        <?php if (!empty($pending_orders)): ?>
                            <div class="space-y-4">
                                <?php foreach ($pending_orders as $order): ?>
                                    <?php include 'includes/order_card.php'; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-12">
                                <div class="bg-yellow-50 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-8 h-8 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">No Pending Orders</h3>
                                <p class="text-gray-600">You don't have any orders waiting for confirmation.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Processing Orders Tab Content -->
                    <div id="content-processing" class="tab-content <?php echo $current_tab === 'processing' ? '' : 'hidden'; ?>">
                        <?php if (!empty($processing_orders)): ?>
                            <div class="space-y-4">
                                <?php foreach ($processing_orders as $order): ?>
                                    <?php include 'includes/order_card.php'; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-12">
                                <div class="bg-blue-50 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-8 h-8 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">No Processing Orders</h3>
                                <p class="text-gray-600">You don't have any orders currently being processed.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Shipped Orders Tab Content -->
                    <div id="content-shipped" class="tab-content <?php echo $current_tab === 'shipped' ? '' : 'hidden'; ?>">
                        <?php if (!empty($shipped_orders)): ?>
                            <div class="space-y-4">
                                <?php foreach ($shipped_orders as $order): ?>
                                    <?php include 'includes/order_card.php'; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-12">
                                <div class="bg-purple-50 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-8 h-8 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                    </svg>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">No Shipped Orders</h3>
                                <p class="text-gray-600">You don't have any orders that have been shipped.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Delivered Orders Tab Content -->
                    <div id="content-delivered" class="tab-content <?php echo $current_tab === 'delivered' ? '' : 'hidden'; ?>">
                        <?php if (!empty($delivered_orders)): ?>
                            <div class="space-y-4">
                                <?php foreach ($delivered_orders as $order): ?>
                                    <?php include 'includes/order_card.php'; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-12">
                                <div class="bg-green-50 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-8 h-8 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">No Delivered Orders</h3>
                                <p class="text-gray-600">You don't have any orders that have been delivered.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Cancelled Orders Tab Content -->
                    <div id="content-cancelled" class="tab-content <?php echo $current_tab === 'cancelled' ? '' : 'hidden'; ?>">
                        <?php if (!empty($cancelled_orders)): ?>
                            <div class="space-y-4">
                                <?php foreach ($cancelled_orders as $order): ?>
                                    <?php include 'includes/order_card.php'; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-12">
                                <div class="bg-red-50 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-8 h-8 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">No Cancelled Orders</h3>
                                <p class="text-gray-600">You don't have any cancelled orders.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- No Orders Message -->
            <div class="bg-white rounded-2xl shadow-xl p-12 text-center border border-gray-100">
                <div class="max-w-md mx-auto">
                    <div class="bg-gray-100 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-6">
                        <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-4">No Orders Yet</h3>
                    <p class="text-gray-600 mb-8">
                        You haven't placed any orders yet. Start shopping to see your orders organized by status here!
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
    </div>
</div>

<style>
/* Hide scrollbar for tab navigation on mobile */
.scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
.scrollbar-hide::-webkit-scrollbar {
    display: none;
}

/* Tab content transitions */
.tab-content {
    transition: opacity 0.3s ease-in-out;
}
.tab-content.hidden {
    opacity: 0;
    pointer-events: none;
}
</style>
<script>
// Tab switching functionality
function switchTab(tabName) {
    // Hide all tab contents
    const tabContents = document.querySelectorAll('.tab-content');
    tabContents.forEach(content => {
        content.classList.add('hidden');
    });

    // Remove active state from all tabs
    const tabButtons = document.querySelectorAll('.tab-button');
    tabButtons.forEach(button => {
        button.classList.remove('border-yellow-500', 'border-blue-500', 'border-purple-500', 'border-green-500', 'border-red-500');
        button.classList.remove('text-yellow-600', 'text-blue-600', 'text-purple-600', 'text-green-600', 'text-red-600');
        button.classList.add('border-transparent', 'text-gray-500');
    });

    // Show selected tab content
    const selectedContent = document.getElementById('content-' + tabName);
    if (selectedContent) {
        selectedContent.classList.remove('hidden');
    }

    // Set active state for selected tab
    const selectedTab = document.getElementById('tab-' + tabName);
    if (selectedTab) {
        selectedTab.classList.remove('border-transparent', 'text-gray-500');
        selectedTab.classList.add('text-' + getTabColor(tabName) + '-600', 'border-' + getTabColor(tabName) + '-500');
    }

    // Update URL without page reload
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.history.pushState({}, '', url);
}

function getTabColor(tabName) {
    const colors = {
        'pending': 'yellow',
        'processing': 'blue',
        'shipped': 'purple',
        'delivered': 'green',
        'cancelled': 'red'
    };
    return colors[tabName] || 'gray';
}

// Handle browser back/forward buttons
window.addEventListener('popstate', function(event) {
    const urlParams = new URLSearchParams(window.location.search);
    const tab = urlParams.get('tab') || 'pending';
    switchTab(tab);
});

// Auto-refresh functionality for real-time status updates
document.addEventListener('DOMContentLoaded', function() {
    // Optional: Add auto-refresh every 30 seconds to show status updates
    setInterval(function() {
        // You can add AJAX calls here to check for status updates if needed
        console.log('Checking for order status updates...');
    }, 30000);
});
</script>

<?php include 'includes/footer.php'; ?>


