<?php
/**
 * Header Template
 * Vulnerable E-commerce Website
 */
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Click & Smile - Online Shopping Made Simple</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛒</text></svg>">
    <style>
        /* Custom animations and utilities */
        .animate-fade-in {
            animation: fadeIn 0.6s ease-out forwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* Enhanced button hover effects */
        .btn-hover-lift:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body>
    <!-- Navigation Header -->
    <header class="bg-gradient-to-r from-blue-600 via-purple-600 to-blue-800 shadow-2xl sticky top-0 z-50">
        <nav class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <!-- Logo -->
                <a href="index.php" class="flex items-center space-x-3 text-white hover:text-yellow-300 transition-colors duration-300">
                    <span class="text-4xl">🛒</span>
                    <span class="text-2xl font-bold">Click & Smile</span>
                </a>

                <!-- Desktop Navigation -->
                <div class="hidden md:flex items-center space-x-8">
                    <a href="index.php" class="text-white hover:text-yellow-300 font-semibold transition-colors duration-300 px-3 py-2 rounded-lg hover:bg-white hover:bg-opacity-10">
                        Home
                    </a>
                    <a href="products.php" class="text-white hover:text-yellow-300 font-semibold transition-colors duration-300 px-3 py-2 rounded-lg hover:bg-white hover:bg-opacity-10">
                        Products
                    </a>
                    <a href="categories.php" class="text-white hover:text-yellow-300 font-semibold transition-colors duration-300 px-3 py-2 rounded-lg hover:bg-white hover:bg-opacity-10">
                        Categories
                    </a>
                    <a href="cart.php" class="text-white hover:text-yellow-300 font-semibold transition-colors duration-300 px-3 py-2 rounded-lg hover:bg-white hover:bg-opacity-10 relative">
                        <svg class="w-6 h-6 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-1.1 5H19M7 13l-1.1 5M7 13l1.1-5"></path>
                        </svg>
                        Cart
                        <?php $cartCount = getCartItemCount(); if ($cartCount > 0): ?>
                            <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full h-6 w-6 flex items-center justify-center font-bold">
                                <?php echo $cartCount; ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <?php if (isLoggedIn()): ?>
                        <a href="orders.php" class="text-white hover:text-yellow-300 font-semibold transition-colors duration-300 px-3 py-2 rounded-lg hover:bg-white hover:bg-opacity-10">
                            My Orders
                        </a>
                        
                        <!-- User Profile Dropdown -->
                        <div class="relative group">
                            <button class="flex items-center space-x-2 text-white hover:text-yellow-300 font-semibold transition-colors duration-300 px-3 py-2 rounded-lg hover:bg-white hover:bg-opacity-10">
                                <div class="w-8 h-8 bg-white bg-opacity-20 rounded-full flex items-center justify-center">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                </div>
                                <?php $user = getCurrentUser(); ?>
                                <span><?php echo htmlspecialchars($user['username'] ?? 'User'); ?></span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            
                            <!-- Dropdown Menu -->
                            <div class="absolute right-0 top-full mt-2 w-48 bg-white rounded-xl shadow-2xl border border-gray-100 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform group-hover:translate-y-0 translate-y-2">
                                <div class="p-2">
                                    <div class="px-4 py-2 border-b border-gray-100">
                                        <p class="text-sm font-semibold text-gray-800">Hello, <?php echo htmlspecialchars($user['username'] ?? 'User'); ?>!</p>
                                        <p class="text-xs text-gray-500"><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
                                    </div>
                                    <?php if (isAdmin()): ?>
                                        <a href="admin/professional.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded-lg transition-colors duration-200">
                                            <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                            </svg>
                                            Admin Panel
                                        </a>
                                    <?php endif; ?>
                                    <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50 rounded-lg transition-colors duration-200">
                                        <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                        </svg>
                                        Logout
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="bg-yellow-400 text-gray-900 font-bold py-2 px-6 rounded-lg hover:bg-yellow-300 transform hover:scale-105 transition-all duration-300">
                            Login
                        </a>
                        <a href="register.php" class="bg-white bg-opacity-20 text-white font-bold py-2 px-6 rounded-lg hover:bg-opacity-30 transform hover:scale-105 transition-all duration-300">
                            Register
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Mobile Menu Button -->
                <div class="md:hidden">
                    <button id="mobile-menu-button" class="text-white p-2 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors duration-300">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Navigation Menu -->
            <div id="mobile-menu" class="md:hidden hidden mt-4 pb-4">
                <div class="flex flex-col space-y-2">
                    <a href="index.php" class="text-white hover:text-yellow-300 font-semibold py-2 px-4 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors duration-300">
                        Home
                    </a>
                    <a href="products.php" class="text-white hover:text-yellow-300 font-semibold py-2 px-4 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors duration-300">
                        Products
                    </a>
                    <a href="categories.php" class="text-white hover:text-yellow-300 font-semibold py-2 px-4 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors duration-300">
                        Categories
                    </a>
                    <a href="cart.php" class="text-white hover:text-yellow-300 font-semibold py-2 px-4 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors duration-300">
                        Cart (<?php echo getCartItemCount(); ?>)
                    </a>
                    <?php if (isLoggedIn()): ?>
                        <a href="orders.php" class="text-white hover:text-yellow-300 font-semibold py-2 px-4 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors duration-300">
                            My Orders
                        </a>
                        <?php if (isAdmin()): ?>
                            <a href="admin/professional.php" class="text-white hover:text-yellow-300 font-semibold py-2 px-4 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors duration-300">
                                Admin Panel
                            </a>
                        <?php endif; ?>
                        <a href="logout.php" class="text-red-300 hover:text-red-100 font-semibold py-2 px-4 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors duration-300">
                            Logout
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="bg-yellow-400 text-gray-900 font-bold py-2 px-4 rounded-lg hover:bg-yellow-300 transition-colors duration-300 text-center">
                            Login
                        </a>
                        <a href="register.php" class="bg-white bg-opacity-20 text-white font-bold py-2 px-4 rounded-lg hover:bg-opacity-30 transition-colors duration-300 text-center">
                            Register
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <!-- Mobile Menu JavaScript -->
    <script>
        document.getElementById('mobile-menu-button')?.addEventListener('click', function() {
            const mobileMenu = document.getElementById('mobile-menu');
            mobileMenu.classList.toggle('hidden');
        });
    </script>

    <main>

            <!-- Display any error/success messages -->
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['message_type'] ?? 'info'; ?>">
                    <?php
                    echo displayData($_SESSION['message']);
                    unset($_SESSION['message'], $_SESSION['message_type']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['message'])): ?>
                <div class="alert alert-info">
                    <?php echo displayData($_GET['message']); ?>
                </div>
            <?php endif; ?>

<?php
function getCartItemCount() {
    if (!isLoggedIn()) {
        return 0;
    }
    $user_id = $_SESSION['user_id'];
    $query = "SELECT SUM(quantity) as total FROM cart WHERE user_id = '$user_id'";
    $result = getSingleRow($query);
    return $result['total'] ?? 0;
}
?>
