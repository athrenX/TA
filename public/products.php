<?php
/**
 * Products Catalog Page - VULNERABLE
 * Halaman daftar produk dengan fitur pencarian dan filter
 */
$page_title = "Products";
// Load core configuration and helpers first so POST handling and redirects work before output
require_once 'includes/config.php';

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

// VULNERABLE: No input validation for search and filters
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'name';
$order = $_GET['order'] ?? 'ASC';
$page = (int) ($_GET['page'] ?? 1);
$limit = 12;
$offset = ($page - 1) * $limit;

// Build query - VULNERABLE: Direct SQL injection
$where_conditions = ["p.status = 'active'"];

if (!empty($search)) {
    // VULNERABLE: Direct search input into SQL
    $where_conditions[] = "(p.name LIKE '%$search%' OR p.description LIKE '%$search%')";
}

if (!empty($category)) {
    // VULNERABLE: Direct category input into SQL
    $where_conditions[] = "p.category_id = '$category'";
}

$where_clause = implode(' AND ', $where_conditions);

// VULNERABLE: Unvalidated sort and order parameters
$query = "SELECT p.*, c.name as category_name
          FROM products p
          LEFT JOIN categories c ON p.category_id = c.id
          WHERE $where_clause
          ORDER BY p.$sort $order
          LIMIT $limit OFFSET $offset";

$products = getMultipleRows($query);

// Count total products for pagination
$count_query = "SELECT COUNT(*) as total FROM products p WHERE $where_clause";
$count_result = getSingleRow($count_query);
$total_products = $count_result['total'];
$total_pages = ceil($total_products / $limit);

// Get categories for filter
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories = getMultipleRows($categories_query);

?>

<?php include 'includes/header.php'; ?>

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

        <!-- Page Header -->
        <div class="text-center mb-12">
            <h1 class="text-5xl font-bold text-gray-900 mb-4">
                <span class="bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                    Our Products
                </span>
            </h1>
            <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                Discover amazing products at great prices. Find exactly what you're looking for with our advanced search and filter options.
            </p>
        </div>

        <!-- Advanced Search and Filter Section -->
        <div class="bg-white rounded-2xl shadow-xl p-8 mb-8 border border-gray-100">
            <div class="flex items-center mb-6">
                <svg class="w-8 h-8 text-blue-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                <h2 class="text-2xl font-bold text-gray-900">Search & Filter Products</h2>
            </div>

            <form method="GET" action="" class="space-y-6">
                <!-- Search Input -->
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <input type="text" id="search" name="search"
                           class="w-full pl-12 pr-4 py-4 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent text-lg placeholder-gray-400"
                           value="<?php echo htmlspecialchars($search); ?>"
                           placeholder="Search by product name, description, or keywords...">
                </div>

                <!-- Filter Controls -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Category Filter -->
                    <div class="space-y-2">
                        <label for="category" class="block text-sm font-semibold text-gray-700 flex items-center">
                            <svg class="w-4 h-4 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                            </svg>
                            Category
                        </label>
                        <select id="category" name="category"
                                class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"
                                        <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Sort By -->
                    <div class="space-y-2">
                        <label for="sort" class="block text-sm font-semibold text-gray-700 flex items-center">
                            <svg class="w-4 h-4 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"></path>
                            </svg>
                            Sort By
                        </label>
                        <select id="sort" name="sort"
                                class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white">
                            <option value="name" <?php echo $sort == 'name' ? 'selected' : ''; ?>>Name</option>
                            <option value="price" <?php echo $sort == 'price' ? 'selected' : ''; ?>>Price</option>
                            <option value="created_at" <?php echo $sort == 'created_at' ? 'selected' : ''; ?>>Date Added</option>
                            <option value="stock" <?php echo $sort == 'stock' ? 'selected' : ''; ?>>Stock</option>
                        </select>
                    </div>

                    <!-- Order -->
                    <div class="space-y-2">
                        <label for="order" class="block text-sm font-semibold text-gray-700 flex items-center">
                            <svg class="w-4 h-4 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16l-4-4m0 0l4-4m4 4H3m6 4l4-4m0 0l-4-4m-6 4h14"></path>
                            </svg>
                            Order
                        </label>
                        <select id="order" name="order"
                                class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white">
                            <option value="ASC" <?php echo $order == 'ASC' ? 'selected' : ''; ?>>Ascending (A-Z, Low-High)</option>
                            <option value="DESC" <?php echo $order == 'DESC' ? 'selected' : ''; ?>>Descending (Z-A, High-Low)</option>
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div class="space-y-2">
                        <label class="block text-sm font-semibold text-gray-700 opacity-0">Actions</label>
                        <div class="flex space-x-3">
                            <button type="submit"
                                    class="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 text-white font-bold py-3 px-6 rounded-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300 flex items-center justify-center">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                                Search
                            </button>
                            <a href="products.php"
                               class="bg-gradient-to-r from-gray-500 to-gray-600 text-white font-bold py-3 px-6 rounded-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300 flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Results Summary -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8 border border-gray-100">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center space-x-4 mb-4 sm:mb-0">
                    <div class="bg-blue-100 rounded-full p-3">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">
                            <?php echo $total_products; ?> Products Found
                        </h3>
                        <p class="text-sm text-gray-600">
                            Showing <?php echo count($products); ?> products
                            <?php if (!empty($search)): ?>
                                for "<span class="font-semibold text-blue-600"><?php echo htmlspecialchars($search); ?></span>"
                            <?php endif; ?>
                            <?php if (!empty($category)): ?>
                                in category "<?php echo htmlspecialchars($categories[array_search($category, array_column($categories, 'id'))]['name'] ?? 'Unknown'); ?>"
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div class="flex items-center space-x-2 text-sm text-gray-500">
                    <span>Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                </div>
            </div>
        </div>
    
        <!-- Products Grid -->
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

                            <!-- Quick Actions Overlay -->
                            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-20 transition-all duration-300 flex items-center justify-center">
                                <div class="opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex space-x-3">
                                    <a href="product_detail.php?id=<?php echo $product['id']; ?>"
                                       class="bg-white text-gray-900 p-3 rounded-full hover:bg-blue-500 hover:text-white transition-colors duration-200 shadow-lg">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                </div>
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

            <!-- Modern Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="bg-white rounded-2xl shadow-xl p-6 border border-gray-100">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                        <div class="mb-4 sm:mb-0">
                            <p class="text-sm text-gray-600">
                                Showing page <span class="font-semibold"><?php echo $page; ?></span> of <span class="font-semibold"><?php echo $total_pages; ?></span>
                            </p>
                        </div>

                        <div class="flex items-center space-x-2">
                            <!-- Previous Button -->
                            <?php if ($page > 1): ?>
                                <?php
                                $prev_url = "products.php?page=" . ($page - 1);
                                if (!empty($search)) $prev_url .= "&search=" . urlencode($search);
                                if (!empty($category)) $prev_url .= "&category=" . urlencode($category);
                                if (!empty($sort)) $prev_url .= "&sort=" . urlencode($sort);
                                if (!empty($order)) $prev_url .= "&order=" . urlencode($order);
                                ?>
                                <a href="<?php echo $prev_url; ?>"
                                   class="flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition-colors duration-200">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                                    </svg>
                                    Previous
                                </a>
                            <?php endif; ?>

                            <!-- Page Numbers -->
                            <div class="flex items-center space-x-1">
                                <?php
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);

                                for ($i = $start_page; $i <= $end_page; $i++):
                                    $page_url = "products.php?page=$i";
                                    if (!empty($search)) $page_url .= "&search=" . urlencode($search);
                                    if (!empty($category)) $page_url .= "&category=" . urlencode($category);
                                    if (!empty($sort)) $page_url .= "&sort=" . urlencode($sort);
                                    if (!empty($order)) $page_url .= "&order=" . urlencode($order);
                                ?>
                                    <a href="<?php echo $page_url; ?>"
                                       class="px-4 py-2 rounded-lg font-semibold transition-all duration-200 <?php echo $i == $page ? 'bg-blue-500 text-white shadow-lg' : 'bg-gray-100 hover:bg-gray-200 text-gray-700'; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                            </div>

                            <!-- Next Button -->
                            <?php if ($page < $total_pages): ?>
                                <?php
                                $next_url = "products.php?page=" . ($page + 1);
                                if (!empty($search)) $next_url .= "&search=" . urlencode($search);
                                if (!empty($category)) $next_url .= "&category=" . urlencode($category);
                                if (!empty($sort)) $next_url .= "&sort=" . urlencode($sort);
                                if (!empty($order)) $next_url .= "&order=" . urlencode($order);
                                ?>
                                <a href="<?php echo $next_url; ?>"
                                   class="flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition-colors duration-200">
                                    Next
                                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- No Products Found -->
            <div class="bg-white rounded-2xl shadow-xl p-12 text-center border border-gray-100">
                <div class="max-w-md mx-auto">
                    <div class="bg-gray-100 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-6">
                        <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-4">No Products Found</h3>
                    <p class="text-gray-600 mb-8">
                        We couldn't find any products matching your search criteria. Try adjusting your filters or browse all our products.
                    </p>
                    <div class="space-y-4">
                        <a href="products.php"
                           class="inline-block bg-gradient-to-r from-blue-500 to-blue-600 text-white font-bold py-3 px-8 rounded-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300">
                            View All Products
                        </a>
                        <div>
                            <a href="categories.php"
                               class="inline-block text-blue-600 hover:text-blue-800 font-semibold">
                                Browse Categories →
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- VULNERABLE: Display raw SQL query for debugging -->
        <?php if (isset($_GET['show_query'])): ?>
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mt-8">
                <h3 class="text-lg font-semibold text-yellow-800 mb-2">Debug Information - SQL Query</h3>
                <details class="text-sm">
                    <summary class="cursor-pointer text-yellow-700">Click to view raw SQL query</summary>
                    <pre class="mt-2 text-xs bg-yellow-100 p-2 rounded"><?php echo htmlspecialchars($query); ?></pre>
                    <p class="mt-2 text-yellow-700">
                        <strong>Warning:</strong> This debug information exposes potential SQL injection vulnerabilities.
                        Never display raw queries in production environments.
                    </p>
                </details>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
