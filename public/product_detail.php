<?php
/**
 * Product Detail (VULNERABLE for SQLMap testing)
 * Note: The id parameter is intentionally used directly in the SQL WHERE clause below.
 */

// Get product ID (intentionally NOT sanitized for SQLi testing)
$product_id = $_GET['id'] ?? '0';

$page_title = "Product Details";
include 'includes/header.php';

if (empty($product_id)) {
    redirect('products.php?message=Product not found');
}

// Vulnerable query for SQLMap testing: numeric injection point (no quotes around $product_id)
$query = "SELECT p.*, c.name as category_name
          FROM products p
          LEFT JOIN categories c ON p.category_id = c.id
          WHERE p.id = $product_id AND p.status = 'active'";

$product = getSingleRow($query);

// Do NOT redirect on not found: keep rendering so SQLMap can read UNION output
if (!$product) {
    $product = [
        'id' => null,
        'name' => 'Unknown Product',
        'description' => 'No product matched the given ID.',
        'price' => 0,
        'stock' => 0,
        'image' => null,
        'category_id' => 0,
        'category_name' => 'Unknown',
    ];
}

// Handle add to cart
if ($_POST && isset($_POST['add_to_cart'])) {
    if (!isLoggedIn()) {
        redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }

    // VULNERABLE: No CSRF protection
    $quantity = (int) ($_POST['quantity'] ?? 1);
    $user_id = $_SESSION['user_id'];

// Check if product already in cart
$check_cart = "SELECT * FROM cart WHERE user_id = '$user_id' AND product_id = '$product_id'";
$existing_cart = getSingleRow($check_cart);

    if ($existing_cart) {
        // Update quantity
        $new_quantity = $existing_cart['quantity'] + $quantity;
        $update_query = "UPDATE cart SET quantity = '$new_quantity' WHERE id = '{$existing_cart['id']}'";
        executeQuery($update_query);
        $message = "Product quantity updated in cart!";
    } else {
        // Add new item
        $insert_query = "INSERT INTO cart (user_id, product_id, quantity) VALUES ('$user_id', '$product_id', '$quantity')";
        executeQuery($insert_query);
        $message = "Product added to cart!";
    }

    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = 'success';
    redirect('cart.php');
}

// Handle direct order (Buy Now) - Now redirects to checkout first
if ($_POST && isset($_POST['buy_now'])) {
    if (!isLoggedIn()) {
        redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }

    $quantity = (int) ($_POST['quantity'] ?? 1);

    // Validate stock
    if ($product['stock'] < $quantity) {
        $_SESSION['message'] = "Not enough stock available. Only {$product['stock']} items left.";
        $_SESSION['message_type'] = 'error';
        redirect($_SERVER['REQUEST_URI']);
    }

    // Add to cart first, then redirect to checkout
    $user_id = $_SESSION['user_id'];

    // Check if product already in cart
    $check_cart = "SELECT * FROM cart WHERE user_id = '$user_id' AND product_id = '$product_id'";
    $existing_cart = getSingleRow($check_cart);

    if ($existing_cart) {
        // Update quantity
        $new_quantity = $existing_cart['quantity'] + $quantity;
        $update_query = "UPDATE cart SET quantity = '$new_quantity' WHERE id = '{$existing_cart['id']}'";
        executeQuery($update_query);
    } else {
        // Add new item to cart
        $insert_query = "INSERT INTO cart (user_id, product_id, quantity, added_at) VALUES ('$user_id', '$product_id', '$quantity', NOW())";
        executeQuery($insert_query);
    }

    // Redirect to checkout page (order.php)
    $_SESSION['message'] = "Product added to cart. Please review your order.";
    $_SESSION['message_type'] = 'success';
    redirect('order.php');
}

// Get related products - VULNERABLE: Direct SQL
$related_query = "SELECT * FROM products
                  WHERE category_id = '{$product['category_id']}'
                  AND id != '$product_id'
                  AND status = 'active'
                  LIMIT 4";
$related_products = getMultipleRows($related_query);
// Hidden markers to help SQLMap consistently capture UNION output/content
echo "<!-- SQLMAP_Q: " . htmlspecialchars($query, ENT_QUOTES) . " -->\n";
if (isset($product['name'])) {
    echo "<!-- SQLMAP_NAME: " . htmlspecialchars($product['name'], ENT_QUOTES) . " -->\n";
}
if (isset($product['category_name'])) {
    echo "<!-- SQLMAP_CATEGORY: " . htmlspecialchars($product['category_name'], ENT_QUOTES) . " -->\n";
}
// Dump all first-row values so UNION output is always reflected in response
if (is_array($product)) {
    $vals = [];
    foreach ($product as $k => $v) {
        // Keep it raw enough for SQLMap to detect, but limit length to avoid bloat
        $vals[] = $k . '=' . substr((string)$v, 0, 500);
    }
    echo "<!-- SQLMAP_ROW_VALUES: " . implode('|', $vals) . " -->\n";
}
?>

<div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">
    <div class="container mx-auto px-4 py-8">
        <!-- Breadcrumb -->
        <nav class="mb-8 bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <div class="flex items-center space-x-2 text-sm">
                <a href="index.php" class="text-blue-600 hover:text-blue-800 font-medium transition-colors duration-200 flex items-center">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Home
                </a>
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
                <a href="products.php" class="text-blue-600 hover:text-blue-800 font-medium transition-colors duration-200">Products</a>
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
                <a href="products.php?category=<?php echo $product['category_id']; ?>" class="text-blue-600 hover:text-blue-800 font-medium transition-colors duration-200">
                    <?php echo htmlspecialchars($product['category_name']); ?>
                </a>
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
                <span class="text-gray-800 font-semibold"><?php echo htmlspecialchars($product['name']); ?></span>
            </div>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 mb-12">
            <!-- Product Image -->
            <div class="space-y-6">
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100">
                    <?php if ($product['image'] && file_exists('uploads/' . $product['image'])): ?>
                        <div class="relative group">
                            <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>"
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 class="w-full h-96 lg:h-[500px] object-cover transition-transform duration-500 group-hover:scale-105">
                        </div>
                    <?php else: ?>
                        <div class="w-full h-96 lg:h-[500px] bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center relative overflow-hidden">
                            <div class="absolute inset-0 bg-gradient-to-br from-blue-50 to-indigo-100 opacity-50"></div>
                            <div class="relative text-center z-10">
                                <svg class="w-32 h-32 text-gray-400 mx-auto mb-6 drop-shadow-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                </svg>
                                <p class="text-gray-600 text-lg font-medium">No image available</p>
                                <p class="text-gray-500 text-sm mt-2">Product image coming soon</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Product Gallery Thumbnails (if needed) -->
                <div class="grid grid-cols-4 gap-3">
                    <!-- Additional images could go here -->
                    <div class="aspect-square bg-gray-100 rounded-lg border-2 border-gray-200 hover:border-blue-400 transition-colors duration-200 cursor-pointer flex items-center justify-center">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Product Details -->
            <div class="space-y-8">
                <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100">
                    <div class="mb-6">
                        <h1 class="text-4xl font-bold text-gray-900 mb-4 leading-tight">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </h1>

                        <div class="flex flex-wrap items-center gap-4 mb-6">
                            <span class="text-4xl font-bold text-blue-600 bg-blue-50 px-4 py-2 rounded-lg">
                                <?php echo formatCurrency($product['price']); ?>
                            </span>
                            <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-semibold
                                <?php echo $product['stock'] > 10 ? 'bg-green-100 text-green-800 border border-green-200' : ($product['stock'] > 0 ? 'bg-yellow-100 text-yellow-800 border border-yellow-200' : 'bg-red-100 text-red-800 border border-red-200'); ?>">
                                <?php if ($product['stock'] > 10): ?>
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    In Stock (<?php echo $product['stock']; ?>)
                                <?php elseif ($product['stock'] > 0): ?>
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                                    </svg>
                                    Low Stock (<?php echo $product['stock']; ?>)
                                <?php else: ?>
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                    Out of Stock
                                <?php endif; ?>
                            </span>
                        </div>

                        <div class="flex items-center space-x-4 text-sm text-gray-600 mb-6">
                            <span class="flex items-center">
                                <svg class="w-4 h-4 mr-1 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                </svg>
                                <strong>Category:</strong>
                                <a href="products.php?category=<?php echo $product['category_id']; ?>"
                                   class="text-blue-600 hover:text-blue-800 ml-2 font-medium transition-colors duration-200">
                                    <?php echo htmlspecialchars($product['category_name']); ?>
                                </a>
                            </span>
                        </div>
                    </div>

                    <div class="mb-8">
                        <h3 class="text-2xl font-bold text-gray-900 mb-4 flex items-center">
                            <svg class="w-6 h-6 mr-2 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            Description
                        </h3>
                        <div class="bg-gray-50 rounded-xl p-6 border border-gray-200">
                            <p class="text-gray-700 leading-relaxed text-lg">
                                <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                            </p>
                        </div>
                    </div>

                    <?php if ($product['stock'] > 0): ?>
                        <!-- Purchase Forms -->
                        <div class="space-y-6">
                            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-6 border border-blue-200">
                                <h3 class="text-xl font-bold text-gray-900 mb-4 flex items-center">
                                    <svg class="w-6 h-6 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                                    </svg>
                                    Purchase Options
                                </h3>

                                <form method="POST" action="" id="purchaseForm" class="space-y-6">
                                    <div class="flex items-center space-x-4">
                                        <label for="quantity" class="font-semibold text-gray-700 text-lg">Quantity:</label>
                                        <div class="flex items-center space-x-3">
                                            <button type="button" onclick="changeQuantity(-1)"
                                                    class="w-10 h-10 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center transition-colors duration-200">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                                                </svg>
                                            </button>
                                            <input type="number" id="quantity" name="quantity"
                                                   class="w-20 px-4 py-2 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-center font-semibold text-lg"
                                                   value="1" min="1" max="<?php echo $product['stock']; ?>" readonly>
                                            <button type="button" onclick="changeQuantity(1)"
                                                    class="w-10 h-10 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center transition-colors duration-200">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                                </svg>
                                            </button>
                                        </div>
                                        <span class="text-sm text-gray-500">(Max: <?php echo $product['stock']; ?>)</span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <?php if (isLoggedIn()): ?>
                                            <!-- Order Now Button -->
                                            <button type="submit" name="buy_now"
                                                    class="flex-1 bg-gradient-to-r from-green-500 to-green-600 text-white font-bold py-4 px-6 rounded-xl hover:shadow-xl transform hover:scale-105 transition-all duration-300 flex items-center justify-center text-lg">
                                                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                                                </svg>
                                                Order Now
                                            </button>

                                            <!-- Add to Cart Button -->
                                            <button type="submit" name="add_to_cart"
                                                    class="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 text-white font-bold py-4 px-6 rounded-xl hover:shadow-xl transform hover:scale-105 transition-all duration-300 flex items-center justify-center text-lg">
                                                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-1.1 5H19M7 13l-1.1 5M7 13l1.1-5"></path>
                                                </svg>
                                                Add to Cart
                                            </button>
                                        <?php else: ?>
                                            <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>"
                                               class="col-span-2 bg-gradient-to-r from-blue-500 to-blue-600 text-white font-bold py-4 px-6 rounded-xl hover:shadow-xl transform hover:scale-105 transition-all duration-300 text-center flex items-center justify-center text-lg">
                                                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                                                </svg>
                                                Login to Purchase
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="bg-gradient-to-r from-red-50 to-pink-50 border-2 border-red-200 rounded-xl p-6">
                            <div class="flex items-center mb-4">
                                <svg class="w-8 h-8 text-red-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                                </svg>
                                <span class="text-red-800 font-bold text-xl">Out of Stock</span>
                            </div>
                            <p class="text-red-700 text-lg leading-relaxed">This product is currently unavailable. Please check back later or browse our other products.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Product Features -->
                <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100">
                    <h3 class="text-2xl font-bold text-gray-900 mb-6 flex items-center">
                        <svg class="w-6 h-6 mr-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Why Choose This Product?
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div class="flex items-start space-x-4 p-4 bg-green-50 rounded-xl border border-green-200">
                            <div class="flex-shrink-0">
                                <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-900 mb-1">Quality Guaranteed</h4>
                                <p class="text-gray-600 text-sm">Premium materials and expert craftsmanship ensure lasting quality.</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-4 p-4 bg-blue-50 rounded-xl border border-blue-200">
                            <div class="flex-shrink-0">
                                <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-900 mb-1">Fast Shipping</h4>
                                <p class="text-gray-600 text-sm">Quick delivery to get your order to you as soon as possible.</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-4 p-4 bg-purple-50 rounded-xl border border-purple-200">
                            <div class="flex-shrink-0">
                                <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-900 mb-1">30-Day Returns</h4>
                                <p class="text-gray-600 text-sm">Not satisfied? Return within 30 days for a full refund.</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-4 p-4 bg-orange-50 rounded-xl border border-orange-200">
                            <div class="flex-shrink-0">
                                <svg class="w-8 h-8 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192L5.636 18.364M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-900 mb-1">24/7 Support</h4>
                                <p class="text-gray-600 text-sm">Our customer service team is always here to help you.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        <?php if (!empty($related_products)): ?>
            <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100">
                <div class="flex items-center justify-between mb-8">
                    <h2 class="text-3xl font-bold text-gray-900 flex items-center">
                        <svg class="w-8 h-8 mr-3 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                        Related Products
                    </h2>
                    <a href="products.php?category=<?php echo $product['category_id']; ?>"
                       class="text-blue-600 hover:text-blue-800 font-semibold flex items-center transition-colors duration-200">
                        View All
                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                    <?php foreach ($related_products as $related): ?>
                        <div class="group bg-white rounded-2xl overflow-hidden hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 border border-gray-100">
                            <div class="aspect-square overflow-hidden relative">
                                <?php if ($related['image'] && file_exists('uploads/' . $related['image'])): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($related['image']); ?>"
                                         alt="<?php echo htmlspecialchars($related['name']); ?>"
                                         class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                                <?php else: ?>
                                    <div class="w-full h-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                                        <svg class="w-16 h-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                <div class="absolute inset-0 bg-gradient-to-t from-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                            </div>
                            <div class="p-6">
                                <h3 class="font-bold text-gray-900 mb-3 line-clamp-2 text-lg leading-tight">
                                    <a href="product_detail.php?id=<?php echo $related['id']; ?>"
                                       class="hover:text-blue-600 transition-colors duration-200">
                                        <?php echo htmlspecialchars($related['name']); ?>
                                    </a>
                                </h3>
                                <div class="flex items-center justify-between">
                                    <span class="text-2xl font-bold text-blue-600">
                                        <?php echo formatCurrency($related['price']); ?>
                                    </span>
                                    <a href="product_detail.php?id=<?php echo $related['id']; ?>"
                                       class="bg-gradient-to-r from-blue-500 to-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:shadow-lg transform hover:scale-105 transition-all duration-200 font-semibold">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Debug Information (only for debugging) -->
        <?php if (isset($_GET['debug'])): ?>
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mt-8">
                <h3 class="text-lg font-semibold text-yellow-800 mb-2">Debug Information</h3>
                <details class="text-sm">
                    <summary class="cursor-pointer text-yellow-700">Click to view debug data</summary>
                    <pre class="mt-2 text-xs bg-yellow-100 p-2 rounded"><?php print_r($product); ?></pre>
                    <p class="mt-2"><strong>SQL Query:</strong> <?php echo htmlspecialchars($query); ?></p>
                </details>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Quantity control functions
function changeQuantity(delta) {
    const quantityInput = document.getElementById('quantity');
    const currentValue = parseInt(quantityInput.value);
    const maxValue = parseInt(quantityInput.max);
    const newValue = Math.max(1, Math.min(maxValue, currentValue + delta));
    quantityInput.value = newValue;
}

// Add smooth scrolling and animations
document.addEventListener('DOMContentLoaded', function() {
    // Add loading animation to buttons
    const buttons = document.querySelectorAll('button[type="submit"]');
    buttons.forEach(button => {
        button.addEventListener('click', function() {
            if (this.form.checkValidity()) {
                this.innerHTML = '<svg class="animate-spin w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Processing...';
                this.disabled = true;
            }
        });
    });

    // Add intersection observer for animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-fade-in');
            }
        });
    }, observerOptions);

    // Observe elements for animation
    document.querySelectorAll('.bg-white.rounded-2xl').forEach(el => {
        observer.observe(el);
    });
});
</script>

<?php include 'includes/footer.php'; ?>
