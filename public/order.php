<?php
/**
 * Checkout Page - FINAL FIX (Menggunakan CSS Grid)
 */
session_start();
require_once 'includes/config.php';

// --- HELPER FUNCTIONS (Dipertahankan) ---
if (!function_exists('displayData')) {
    function displayData($data) {
        return $data ?? 'N/A'; // Tidak ada filter, rentan XSS
    }
}
if (!function_exists('formatCurrency')) {
    function formatCurrency($amount) {
        return '$' . number_format((float)$amount, 2);
    }
}
// --- END HELPER ---


// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php?message=Please login to checkout');
    exit;
}

$user_id = $_SESSION['user_id'];
$user = getCurrentUser(); 

$cart_query = trim("SELECT c.id AS cart_id, c.product_id, c.quantity, p.name, p.price, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$cart_items = getMultipleRows($cart_query, [$user_id]); 

if (empty($cart_items)) {
    redirect('cart.php?message=Your cart is empty');
    exit;
}

// Calculate totals
$total_items = 0;
$subtotal = 0;
foreach ($cart_items as $item) {
    $total_items += $item['quantity'];
    $subtotal += $item['price'] * $item['quantity'];
}

$tax_rate = 0.10;
$tax_amount = $subtotal * $tax_rate;
$shipping_cost = $subtotal > 100.00 ? 0 : 9.99;
$total = $subtotal + $tax_amount + $shipping_cost;

$errors = [];

// Process checkout (Logika Pemrosesan Transaksi Disini)
if ($_POST && isset($_POST['place_order'])) {
    
    // --- Logika validasi dan transaksi yang sudah diperbaiki sebelumnya ---
    
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $billing_address = trim($_POST['billing_address'] ?? $shipping_address);
    // Only BRI transfer allowed
    $payment_method = 'BRI_transfer';
    $notes = trim($_POST['notes'] ?? '');

    if (empty($shipping_address)) { $errors[] = "Shipping address is required"; }

    // Validate uploaded payment proof
    $payment_proof_relative = '';
    if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = "Bukti transfer wajib diunggah.";
    } else {
        $file = $_FILES['payment_proof'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Terjadi kesalahan saat mengunggah berkas bukti transfer.";
        } else {
            $maxSize = 5 * 1024 * 1024;
            if ($file['size'] > $maxSize) {
                $errors[] = "Bukti transfer terlalu besar (maks 5MB).";
            } else {
                $imgInfo = @getimagesize($file['tmp_name']);
                if ($imgInfo === false) {
                    $errors[] = "Bukti transfer harus berupa gambar (JPG/PNG).";
                } else {
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg','jpeg','png'])) {
                        $errors[] = "Format gambar tidak didukung. Gunakan JPG atau PNG.";
                    } else {
                        $uploadDir = __DIR__ . '/uploads/payments';
                        if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0755, true); }
                        $unique = time() . '_' . bin2hex(random_bytes(6));
                        $newFilename = 'payment_' . $unique . '.' . $ext;
                        $destination = $uploadDir . '/' . $newFilename;
                        if (!@move_uploaded_file($file['tmp_name'], $destination)) {
                            $errors[] = "Gagal menyimpan bukti transfer. Coba lagi.";
                        } else {
                            $payment_proof_relative = 'uploads/payments/' . $newFilename;
                        }
                    }
                }
            }
        }
    }
    
    // Check stock availability
    foreach ($cart_items as $item) {
        if ($item['stock'] < $item['quantity']) { $errors[] = "Not enough stock for " . displayData($item['name']) . ". Available: " . $item['stock']; }
    }
    
    if (empty($errors)) {
        
        // --- DATABASE TRANSACTION LOGIC ---
        global $conn; 
        $success = false;

        if (!$conn || !is_object($conn)) { $errors[] = "Database connection error."; } else { $conn->begin_transaction(); }

        if (empty($errors)) {
            try {
                $order_number = generateOrderNumber();
                
                // 1. Insert order 
                $order_query = "INSERT INTO orders (user_id, order_number, total_amount, shipping_address, billing_address, payment_method) VALUES (?, ?, ?, ?, ?, ?)";
                $order_params = [$user_id, $order_number, $total, $shipping_address, $billing_address, $payment_method];
                
                $stmt = executeQuery($order_query, $order_params);
                $order_id = (is_object($conn) && property_exists($conn, 'insert_id')) ? $conn->insert_id : 0;
                
                if (!$stmt || $order_id === 0) { throw new Exception("Failed to insert order data."); }
                
                // 2. Insert order items and update stock
                foreach ($cart_items as $item) {
                    $product_subtotal = $item['price'] * $item['quantity'];
                    
                    if (!executeQuery(trim("INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)"), 
                            [$order_id, $item['product_id'], $item['name'], $item['price'], $item['quantity'], $product_subtotal])) { throw new Exception("Failed to insert order item."); }
                    
                    if (!executeQuery(trim("UPDATE products SET stock = stock - ? WHERE id = ?"), [$item['quantity'], $item['product_id']])) { throw new Exception("Failed to update stock."); }
                }
                
                // 3. Final steps - save payment info to notes (admin will verify)
                $notesContent = $notes . "\nPayment method: BRI transfer\nBRI Account: 707601020749503\n";
                if (!empty($payment_proof_relative)) { $notesContent .= "Payment proof: " . $payment_proof_relative . "\n"; }

                if (!executeQuery(trim("UPDATE orders SET notes = ? WHERE id = ?"), [$notesContent, $order_id])) {
                    throw new Exception("Failed to save payment notes.");
                }

                executeQuery(trim("DELETE FROM cart WHERE user_id = ?"), [$user_id]);
                
                if ($conn && is_object($conn)) {
                    $conn->commit();
                }
                $success = true;

            } catch (Exception $e) {
                if ($conn && is_object($conn)) { $conn->rollback(); } 
                $errors[] = "Failed to place order due to a system error. (Detail: " . $e->getMessage() . ")"; 
            }
        }
        
        if ($success) {
            $_SESSION['message'] = "Order placed successfully! Order #$order_number";
            $_SESSION['message_type'] = 'success';
            redirect("order_confirmation.php?order_id=$order_id");
            exit;
        }
    }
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
                        Checkout
                    </span>
                </h1>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                    Complete your order by filling in your shipping and payment details.
                </p>
            </div>
        </div>

        <!-- Error Messages -->
        <?php if (isset($errors) && !empty($errors)): ?>
            <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6">
                <div class="flex items-center mb-2">
                    <svg class="w-6 h-6 text-red-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <h3 class="text-red-800 font-semibold">Please fix the following errors:</h3>
                </div>
                <ul class="text-red-700 ml-9">
                    <?php foreach ($errors as $error): ?>
                        <li>• <?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Checkout Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Main Form Section -->
            <div class="lg:col-span-2 space-y-6">
                <form method="POST" action="" id="checkoutForm" class="space-y-6" enctype="multipart/form-data">
                    <input type="hidden" name="place_order" value="1">

                    <!-- Shipping Information -->
                    <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                        <div class="flex items-center mb-6">
                            <div class="bg-blue-100 rounded-full p-3 mr-4">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                </svg>
                            </div>
                            <h2 class="text-2xl font-bold text-gray-900">Shipping Information</h2>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label for="shipping_address" class="block text-sm font-semibold text-gray-700 mb-2">
                                    Shipping Address *
                                </label>
                                <textarea id="shipping_address" name="shipping_address"
                                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-vertical min-h-[100px]"
                                          rows="4" required
                                          placeholder="Enter your complete shipping address"><?php
                                    echo htmlspecialchars($_POST['shipping_address'] ?? ($user['address'] ?? ''));
                                ?></textarea>
                            </div>

                            <div class="flex items-center">
                                <input type="checkbox" name="same_as_shipping" id="sameAsShipping"
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                       checked>
                                <label for="sameAsShipping" class="ml-2 block text-sm text-gray-700">
                                    Billing address is the same as shipping address
                                </label>
                            </div>

                            <div id="billing_address_section" class="hidden">
                                <label for="billing_address" class="block text-sm font-semibold text-gray-700 mb-2">
                                    Billing Address
                                </label>
                                <textarea id="billing_address" name="billing_address"
                                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-vertical min-h-[100px]"
                                          rows="4"
                                          placeholder="Enter your billing address"><?php
                                    echo htmlspecialchars($_POST['billing_address'] ?? '');
                                ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                        <div class="flex items-center mb-6">
                            <div class="bg-green-100 rounded-full p-3 mr-4">
                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                </svg>
                            </div>
                            <h2 class="text-2xl font-bold text-gray-900">Payment Method</h2>
                        </div>

                        <div class="space-y-3">
                            <input type="hidden" name="payment_method" value="BRI_transfer">
                            <div class="p-4 border border-gray-200 rounded-lg">
                                <strong>Bank:</strong> BRI<br>
                                <strong>Nomor Rekening:</strong> 707601020749503<br>
                                <p class="text-sm text-gray-600 mt-2">Silakan transfer dan unggah bukti transfer di bawah ini. Pesanan akan diproses setelah admin memverifikasi bukti.</p>
                                <div class="mt-3">
                                    <label for="payment_proof" class="block text-sm font-medium text-gray-700">Unggah Bukti Transfer *</label>
                                    <input type="file" id="payment_proof" name="payment_proof" accept="image/*" required class="mt-2">
                                    <small class="text-gray-500 block mt-1">Maks 5MB. Format: JPG, PNG.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Notes -->
                    <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                        <div class="flex items-center mb-4">
                            <div class="bg-purple-100 rounded-full p-3 mr-4">
                                <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </div>
                            <h2 class="text-2xl font-bold text-gray-900">Additional Notes</h2>
                        </div>

                        <div>
                            <label for="notes" class="block text-sm font-semibold text-gray-700 mb-2">
                                Order Notes (Optional)
                            </label>
                            <textarea id="notes" name="notes"
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent resize-vertical"
                                      rows="3"
                                      placeholder="Special delivery instructions, etc."><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-col sm:flex-row gap-4">
                        <button type="button" id="placeOrderButton"
                                class="flex-1 bg-gradient-to-r from-green-500 to-green-600 text-white font-bold py-4 px-6 rounded-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300 flex items-center justify-center text-lg">
                            <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                            </svg>
                            Place Order
                        </button>
                        <a href="cart.php"
                           class="flex-1 bg-gradient-to-r from-gray-500 to-gray-600 text-white font-bold py-4 px-6 rounded-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300 flex items-center justify-center text-lg text-center">
                            <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                            </svg>
                            Back to Cart
                        </a>
                    </div>
                </form>
            </div>

            <!-- Order Summary Sidebar -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 sticky top-6">
                    <div class="flex items-center mb-6">
                        <div class="bg-orange-100 rounded-full p-3 mr-4">
                            <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                        </div>
                        <h2 class="text-2xl font-bold text-gray-900">Order Summary</h2>
                    </div>

                    <!-- Order Items -->
                    <div class="space-y-4 mb-6 max-h-64 overflow-y-auto">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="flex items-center justify-between py-3 border-b border-gray-100 last:border-b-0">
                                <div class="flex-1 min-w-0">
                                    <h4 class="text-sm font-semibold text-gray-900 truncate">
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </h4>
                                    <p class="text-sm text-gray-500">
                                        Qty: <?php echo $item['quantity']; ?> × <?php echo formatCurrency($item['price']); ?>
                                    </p>
                                </div>
                                <div class="text-right ml-4">
                                    <span class="text-sm font-bold text-gray-900">
                                        <?php echo formatCurrency($item['price'] * $item['quantity']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Order Totals -->
                    <div class="border-t border-gray-200 pt-4 space-y-3">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Subtotal (<?php echo $total_items; ?> items)</span>
                            <span class="font-medium"><?php echo formatCurrency($subtotal); ?></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Tax (10%)</span>
                            <span class="font-medium"><?php echo formatCurrency($tax_amount); ?></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Shipping</span>
                            <span class="font-medium <?php echo $shipping_cost > 0 ? '' : 'text-green-600'; ?>">
                                <?php echo $shipping_cost > 0 ? formatCurrency($shipping_cost) : 'FREE'; ?>
                            </span>
                        </div>
                        <div class="border-t border-gray-300 pt-3">
                            <div class="flex justify-between text-lg font-bold">
                                <span class="text-gray-900">Total</span>
                                <span class="text-blue-600"><?php echo formatCurrency($total); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleBillingAddress() {
    const checkbox = document.getElementById('sameAsShipping');
    const billingSection = document.getElementById('billing_address_section');

    if (checkbox && billingSection) {
        if (checkbox.checked) {
            billingSection.classList.add('hidden');
        } else {
            billingSection.classList.remove('hidden');
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    toggleBillingAddress();

    const checkbox = document.getElementById('sameAsShipping');
    if (checkbox) {
        checkbox.addEventListener('change', toggleBillingAddress);
    }

    const form = document.getElementById('checkoutForm');
    const placeOrderButton = document.getElementById('placeOrderButton');

    if (placeOrderButton && form) {
        placeOrderButton.addEventListener('click', function(e) {
            e.preventDefault();

            if (form.checkValidity()) {
                if (confirm('Are you sure you want to place this order?')) {
                    form.submit();
                }
            } else {
                // Trigger browser validation
                const tempSubmit = document.createElement('button');
                tempSubmit.type = 'submit';
                tempSubmit.style.display = 'none';
                form.appendChild(tempSubmit);
                tempSubmit.click();
                form.removeChild(tempSubmit);
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>