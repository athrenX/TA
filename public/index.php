<?php
/**
 * Homepage - VULNERABLE E-commerce Website
 * Main page with featured products
 */
session_start();
$page_title = "Welcome";
require_once __DIR__ . '/includes/config.php'; // Memanggil config.php untuk fungsi DB dan helpers

// Query produk unggulan - VULNERABLE: Direct SQL injection
$products_query = "SELECT p.*, c.name as category_name FROM products p
                   LEFT JOIN categories c ON p.category_id = c.id
                   WHERE p.status = 'active'
                   ORDER BY p.created_at DESC
                   LIMIT 8";
$products = getMultipleRows($products_query) ?? [];

// Query kategori - VULNERABLE: Direct SQL injection
$categories_query = "SELECT * FROM categories WHERE 1 ORDER BY name";
$categories = getMultipleRows($categories_query) ?? [];

// Handle Order Now functionality - VULNERABLE: No input validation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buy_now'])) {
    if (!isLoggedIn()) {
        header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }

    $product_id = $_POST['product_id'] ?? '';
    $quantity = (int) ($_POST['quantity'] ?? 1);

    // VULNERABLE: No validation of product_id or quantity
    if (empty($product_id)) {
        $error_message = "Invalid product selected.";
    } elseif ($quantity <= 0) {
        $error_message = "Invalid quantity.";
    } else {
        // Get product details - VULNERABLE: Direct SQL injection
        $product_query = "SELECT * FROM products WHERE id = '$product_id' AND status = 'active'";
        $product = getSingleRow($product_query);

        if (!$product) {
            $error_message = "Product not found.";
        } elseif ($product['stock'] < $quantity) {
            $error_message = "Insufficient stock. Only " . $product['stock'] . " items available.";
        } else {
            // Calculate total
            $total = $product['price'] * $quantity;

            // VULNERABLE: Instead of direct ordering, add to cart and redirect to checkout
            // Check if item already in cart - VULNERABLE: Direct SQL injection
            $cart_query = "SELECT * FROM cart WHERE user_id = '" . $_SESSION['user_id'] . "' AND product_id = '$product_id'";
            $cart_item = getSingleRow($cart_query);

            if ($cart_item) {
                // Update quantity - VULNERABLE: Direct SQL injection
                $new_quantity = $cart_item['quantity'] + $quantity;
                $update_query = "UPDATE cart SET quantity = '$new_quantity' WHERE id = '" . $cart_item['id'] . "'";
                executeQuery($update_query);
            } else {
                // Add new item to cart - VULNERABLE: Direct SQL injection
                $insert_query = "INSERT INTO cart (user_id, product_id, quantity, added_at)
                                VALUES ('" . $_SESSION['user_id'] . "', '$product_id', '$quantity', NOW())";
                executeQuery($insert_query);
            }

            // Redirect to checkout page instead of direct ordering
            header("Location: order.php");
            exit;
        }
    }
}

// Handle Add to Cart functionality - VULNERABLE: No input validation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isLoggedIn()) {
        header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }

    $product_id = $_POST['product_id'] ?? '';
    $quantity = (int) ($_POST['quantity'] ?? 1);

    // VULNERABLE: No validation of product_id or quantity
    if (empty($product_id)) {
        $error_message = "Invalid product selected.";
    } elseif ($quantity <= 0) {
        $error_message = "Invalid quantity.";
    } else {
        // Get product details - VULNERABLE: Direct SQL injection
        $product_query = "SELECT * FROM products WHERE id = '$product_id' AND status = 'active'";
        $product = getSingleRow($product_query);

        if (!$product) {
            $error_message = "Product not found.";
        } elseif ($product['stock'] < $quantity) {
            $error_message = "Insufficient stock. Only " . $product['stock'] . " items available.";
        } else {
            // Check if item already in cart - VULNERABLE: Direct SQL injection
            $cart_query = "SELECT * FROM cart WHERE user_id = '" . $_SESSION['user_id'] . "' AND product_id = '$product_id'";
            $cart_item = getSingleRow($cart_query);

            if ($cart_item) {
                // Update quantity - VULNERABLE: Direct SQL injection
                $new_quantity = $cart_item['quantity'] + $quantity;
                $update_query = "UPDATE cart SET quantity = '$new_quantity' WHERE id = '" . $cart_item['id'] . "'";
                executeQuery($update_query);
            } else {
                // Add new item to cart - VULNERABLE: Direct SQL injection
                $insert_query = "INSERT INTO cart (user_id, product_id, quantity, added_at)
                                VALUES ('" . $_SESSION['user_id'] . "', '$product_id', '$quantity', NOW())";
                executeQuery($insert_query);
            }

            $success_message = "Product added to cart successfully!";
        }
    }
}

?>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">
    <div class="container mx-auto px-4 py-8">
        <!-- Success/Error Messages -->
        <?php if (isset($success_message)): ?>
            <div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-6 flex items-center">
                <svg class="w-6 h-6 text-green-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-green-800 font-medium"><?php echo htmlspecialchars($success_message); ?></p>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6 flex items-center">
                <svg class="w-6 h-6 text-red-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-red-800 font-medium"><?php echo htmlspecialchars($error_message); ?></p>
            </div>
        <?php endif; ?>

        <!-- Hero Section -->
        <div class="bg-gradient-to-r from-blue-600 via-purple-600 to-blue-800 rounded-3xl shadow-2xl p-12 mb-12 text-center relative overflow-hidden">
            <div class="absolute inset-0 bg-black bg-opacity-20"></div>
            <div class="relative z-10">
                <h1 class="text-6xl font-bold text-white mb-6 leading-tight">
                    Welcome to <span class="bg-gradient-to-r from-yellow-400 to-orange-500 bg-clip-text text-transparent">Click & Smile</span>
                </h1>
                <p class="text-xl text-blue-100 mb-8 max-w-2xl mx-auto leading-relaxed">
                    Your trusted online shopping destination for quality products at great prices!
                </p>
                <a href="products.php"
                   class="inline-block bg-gradient-to-r from-yellow-400 to-orange-500 text-gray-900 font-bold py-4 px-8 rounded-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300 text-lg">
                    <svg class="w-6 h-6 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                    </svg>
                    Shop Now
                </a>
            </div>

            <!-- Decorative Elements -->
            <div class="absolute top-10 left-10 w-20 h-20 bg-white bg-opacity-10 rounded-full"></div>
            <div class="absolute bottom-10 right-10 w-16 h-16 bg-white bg-opacity-10 rounded-full"></div>
            <div class="absolute top-1/2 left-1/4 w-12 h-12 bg-white bg-opacity-10 rounded-full"></div>
        </div>

        <!-- Featured Products Section -->
        <div class="mb-12">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-gray-900 mb-4">
                    <span class="bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                        Featured Products
                    </span>
                </h2>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                    Discover our latest and most popular products, carefully selected for quality and value.
                </p>
            </div>

            <?php if (!empty($products)): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8 mb-12">
                    <?php foreach ($products as $product): ?>
                        <div class="group bg-white rounded-2xl shadow-lg hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 border border-gray-100 overflow-hidden">
                            <!-- Product Image -->
                            <div class="aspect-square overflow-hidden relative">
                                <?php if ($product['image'] && file_exists('uploads/' . $product['image'])): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>"
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                                <?php else: ?>
                                    <div class="w-full h-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                                        <svg class="w-20 h-20 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                                    <?php echo htmlspecialchars(substr($product['description'], 0, 100)); ?>...
                                </p>

                                <div class="flex items-center justify-between mb-4">
                                    <span class="text-2xl font-bold text-blue-600">
                                        <?php echo formatCurrency($product['price']); ?>
                                    </span>
                                    <span class="text-sm text-gray-500">
                                        <?php echo $product['stock']; ?> in stock
                                    </span>
                                </div>

                                <!-- Action Buttons -->
                                <div class="space-y-3">
                                    <a href="product_detail.php?id=<?php echo $product['id']; ?>"
                                       class="w-full bg-gradient-to-r from-blue-500 to-blue-600 text-white font-semibold py-3 px-4 rounded-lg hover:shadow-lg transform hover:scale-105 transition-all duration-200 flex items-center justify-center">
                                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                        View Details
                                    </a>

                                    <div class="grid grid-cols-2 gap-3">
                                        <?php if (isLoggedIn() && $product['stock'] > 0): ?>
                                            <!-- Add to Cart Form -->
                                            <form method="POST" action="" class="inline">
                                                <input type="hidden" name="add_to_cart" value="1">
                                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit"
                                                        class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white font-semibold py-2 px-3 rounded-lg hover:shadow-lg transform hover:scale-105 transition-all duration-200 flex items-center justify-center text-sm">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-1.1 5H19M7 13l-1.1 5M7 13l1.1-5"></path>
                                                    </svg>
                                                    Cart
                                                </button>
                                            </form>

                                            <!-- Order Now Form -->
                                            <form method="POST" action="" class="inline">
                                                <input type="hidden" name="buy_now" value="1">
                                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit"
                                                        class="w-full bg-gradient-to-r from-purple-500 to-purple-600 text-white font-semibold py-2 px-3 rounded-lg hover:shadow-lg transform hover:scale-105 transition-all duration-200 flex items-center justify-center text-sm">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                                                    </svg>
                                                    Order Now
                                                </button>
                                            </form>
                                        <?php elseif ($product['stock'] <= 0): ?>
                                            <div class="col-span-2">
                                                <span class="w-full bg-gradient-to-r from-gray-400 to-gray-500 text-white font-semibold py-2 px-3 rounded-lg flex items-center justify-center text-sm cursor-not-allowed opacity-60">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                    </svg>
                                                    Out of Stock
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <div class="col-span-2">
                                                <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>"
                                                   class="w-full bg-gradient-to-r from-blue-500 to-blue-600 text-white font-semibold py-2 px-3 rounded-lg hover:shadow-lg transform hover:scale-105 transition-all duration-200 flex items-center justify-center text-sm">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                                                    </svg>
                                                    Login to Buy
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- View All Products Button -->
                <div class="text-center">
                    <a href="products.php"
                       class="inline-block bg-gradient-to-r from-blue-500 to-blue-600 text-white font-bold py-4 px-8 rounded-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300">
                        <svg class="w-6 h-6 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
                        </svg>
                        View All Products
                    </a>
                </div>

            <?php else: ?>
                <!-- No Products Found -->
                <div class="bg-white rounded-2xl shadow-xl p-12 text-center border border-gray-100">
                    <div class="max-w-md mx-auto">
                        <div class="bg-gray-100 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-6">
                            <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                            </svg>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-4">No Products Available</h3>
                        <p class="text-gray-600 mb-8">
                            We're currently updating our product catalog. Please check back soon!
                        </p>
                        <?php if (isAdmin()): ?>
                            <a href="admin/admin_products.php"
                               class="inline-block bg-gradient-to-r from-blue-500 to-blue-600 text-white font-bold py-3 px-8 rounded-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300">
                                Add Products
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Call to Action Section -->
        <?php if (!isLoggedIn()): ?>
            <div class="bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500 rounded-3xl shadow-2xl p-12 text-center text-white relative overflow-hidden">
                <div class="absolute inset-0 bg-black bg-opacity-20"></div>
                <div class="relative z-10">
                    <h2 class="text-4xl font-bold mb-6">Join Our Community!</h2>
                    <p class="text-xl mb-8 max-w-2xl mx-auto opacity-90">
                        Create an account to start shopping and enjoy exclusive features, special discounts, and personalized recommendations.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4 justify-center">
                        <a href="register.php"
                           class="inline-block bg-white text-purple-600 font-bold py-4 px-8 rounded-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300 text-lg">
                            <svg class="w-6 h-6 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                            </svg>
                            Sign Up Now
                        </a>
                        <a href="login.php"
                           class="inline-block bg-transparent border-2 border-white text-white font-bold py-4 px-8 rounded-xl hover:bg-white hover:text-purple-600 transition-all duration-300 text-lg">
                            <svg class="w-6 h-6 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                            </svg>
                            Already have an account?
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Debug Information (only for debugging) -->
        <?php if (isset($_GET['info']) && $_GET['info'] == '1'): ?>
            <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100 mt-12">
                <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center">
                    <svg class="w-6 h-6 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Server Information (Debug)
                </h2>
                <div class="bg-gray-50 rounded-xl p-6 border border-gray-200">
                    <pre class="text-sm text-gray-800 overflow-x-auto"><?php
                        $version_query = "SELECT VERSION() as version";
                        $version_result = getSingleRow($version_query);
                        echo "PHP Version: " . phpversion() . "\n";
                        echo "MySQL Version: " . ($version_result['version'] ?? 'N/A') . "\n";
                        echo "Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "\n";
                    ?></pre>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>