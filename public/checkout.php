<?php
/**
 * Checkout Page - FINAL FIX (Mengatasi Fatal Error INSERT INTO order_items)
 */
session_start();
require_once 'includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php?message=Please login to checkout');
    exit;
}

$user_id = $_SESSION['user_id'];
$user = getCurrentUser(); 

// Get cart items - QUERY sudah diringkas dan diperbaiki
$cart_query = "SELECT c.id AS cart_id, c.product_id, c.quantity, p.name, p.price, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?";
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

// Process checkout
if ($_POST && isset($_POST['place_order'])) {
    
    // --- VALIDASI INPUT ---
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $billing_address = trim($_POST['billing_address'] ?? $shipping_address);
    // For this demo we only accept BRI transfer
    $payment_method = 'BRI_transfer';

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
            // Validate size (5MB max)
            $maxSize = 5 * 1024 * 1024;
            if ($file['size'] > $maxSize) {
                $errors[] = "Bukti transfer terlalu besar (maks 5MB).";
            } else {
                // Validate image
                $imgInfo = @getimagesize($file['tmp_name']);
                if ($imgInfo === false) {
                    $errors[] = "Bukti transfer harus berupa gambar (JPG/PNG).";
                } else {
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg','jpeg','png'])) {
                        $errors[] = "Format gambar tidak didukung. Gunakan JPG atau PNG.";
                    } else {
                        // Prepare upload directory
                        $uploadDir = __DIR__ . '/uploads/payments';
                        if (!is_dir($uploadDir)) {
                            @mkdir($uploadDir, 0755, true);
                        }
                        $unique = time() . '_' . bin2hex(random_bytes(6));
                        $newFilename = 'payment_' . $unique . '.' . $ext;
                        $destination = $uploadDir . '/' . $newFilename;
                        if (!@move_uploaded_file($file['tmp_name'], $destination)) {
                            $errors[] = "Gagal menyimpan bukti transfer. Coba lagi.";
                        } else {
                            // store relative path for DB/preview
                            $payment_proof_relative = 'uploads/payments/' . $newFilename;
                        }
                    }
                }
            }
        }
    }
    
    foreach ($cart_items as $item) {
        if ($item['stock'] < $item['quantity']) { $errors[] = "Not enough stock for " . displayData($item['name']) . ". Available: " . $item['stock']; }
    }
    
    if (empty($errors)) {
        
        // --- DATABASE TRANSACTION ---
        global $conn;
        $success = false;

        if (!$conn || !is_object($conn)) {
            $errors[] = "Database connection error.";
        } else {
            $conn->begin_transaction();

            try {
                $order_number = generateOrderNumber();

                // 1. Insert order
                $order_query = "INSERT INTO orders (user_id, order_number, total_amount, shipping_address, billing_address, payment_method) VALUES (?, ?, ?, ?, ?, ?)";
                $order_params = [$user_id, $order_number, $total, $shipping_address, $billing_address, $payment_method];

                $stmt = $conn->prepare($order_query);
                if (!$stmt) {
                    throw new Exception("Failed to prepare order query: " . $conn->error);
                }

                $stmt->bind_param('isdsss', $user_id, $order_number, $total, $shipping_address, $billing_address, $payment_method);
                if (!$stmt->execute()) {
                    throw new Exception("Failed to insert order: " . $stmt->error);
                }

                $order_id = $stmt->insert_id;
                $stmt->close();

                if (!$order_id) {
                    throw new Exception("Failed to get order ID.");
                }

                // 2. Insert order items and update stock
                foreach ($cart_items as $item) {
                    $product_subtotal = $item['price'] * $item['quantity'];

                    // Insert order item
                    $item_query = "INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)";
                    $item_params = [$order_id, $item['product_id'], $item['name'], $item['price'], $item['quantity'], $product_subtotal];

                    $stmt = $conn->prepare($item_query);
                    if (!$stmt) {
                        throw new Exception("Failed to prepare item query: " . $conn->error);
                    }

                    $stmt->bind_param('iisdid', $order_id, $item['product_id'], $item['name'], $item['price'], $item['quantity'], $product_subtotal);
                    if (!$stmt->execute()) {
                        throw new Exception("Failed to insert order item for " . $item['name'] . ": " . $stmt->error);
                    }
                    $stmt->close();

                    // Update product stock
                    $stock_query = "UPDATE products SET stock = stock - ? WHERE id = ?";
                    $stmt = $conn->prepare($stock_query);
                    if (!$stmt) {
                        throw new Exception("Failed to prepare stock query: " . $conn->error);
                    }

                    $stmt->bind_param('ii', $item['quantity'], $item['product_id']);
                    if (!$stmt->execute()) {
                        throw new Exception("Failed to update stock for " . $item['name'] . ": " . $stmt->error);
                    }
                    $stmt->close();
                }

                // 3. Save payment info into order notes (payment will be verified by admin)
                $notesContent = trim($_POST['notes'] ?? '');
                $notesContent .= "\nPayment method: BRI transfer\nBRI Account: 707601020749503\n";
                if (!empty($payment_proof_relative)) {
                    $notesContent .= "Payment proof: " . $payment_proof_relative . "\n";
                }

                $notes_query = "UPDATE orders SET notes = ? WHERE id = ?";
                $stmt = $conn->prepare($notes_query);
                if (!$stmt) {
                    throw new Exception("Failed to prepare notes update: " . $conn->error);
                }
                $stmt->bind_param('si', $notesContent, $order_id);
                if (!$stmt->execute()) {
                    throw new Exception("Failed to save payment info: " . $stmt->error);
                }
                $stmt->close();

                // 4. Clear cart
                $cart_query = "DELETE FROM cart WHERE user_id = ?";
                $stmt = $conn->prepare($cart_query);
                if (!$stmt) {
                    throw new Exception("Failed to prepare cart query: " . $conn->error);
                }

                $stmt->bind_param('i', $user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Failed to clear cart: " . $stmt->error);
                }
                $stmt->close();

                $conn->commit();
                $success = true;

            } catch (Exception $e) {
                if ($conn && is_object($conn)) {
                    $conn->rollback();
                }
                $errors[] = "Failed to place order: " . $e->getMessage();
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

<div class="container">
    <h1>Checkout</h1>
    
    <?php if (isset($errors) && !empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p><?php echo displayData($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
        <div>
            <form method="POST" action="" id="checkoutForm" enctype="multipart/form-data">
                <input type="hidden" name="place_order" value="1">
                
                <div class="form-container">
                    <h2>Informasi Pengiriman</h2>
                    
                    <div class="form-group">
                        <label for="shipping_address">Alamat Pengiriman *</label>
                        <textarea id="shipping_address" name="shipping_address" class="form-control" rows="4" required><?php 
                            echo displayData($_POST['shipping_address'] ?? ($user['address'] ?? ''));
                        ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="same_as_shipping" id="sameAsShipping" checked> 
                            Alamat penagihan sama dengan pengiriman
                        </label>
                    </div>
                    
                    <div id="billing_address_section" style="display: none;">
                        <div class="form-group">
                            <label for="billing_address">Alamat Penagihan</label>
                            <textarea id="billing_address" name="billing_address" class="form-control" rows="4"><?php 
                                echo displayData($_POST['billing_address'] ?? '');
                            ?></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="form-container mt-3">
                    <h2>Metode Pembayaran (Hanya Transfer BRI)</h2>
                    <p>Silakan lakukan transfer ke rekening berikut dan unggah bukti transfer (foto/scan). Pesanan akan diproses setelah bukti diverifikasi oleh admin.</p>
                    <div class="form-group">
                        <input type="hidden" name="payment_method" value="BRI_transfer">
                        <strong>Bank:</strong> BRI<br>
                        <strong>Nomor Rekening:</strong> 707601020749503<br>
                        <strong>Atas Nama:</strong> Click & Smile (contoh)
                    </div>
                    <div class="form-group">
                        <label for="payment_proof">Unggah Bukti Transfer (foto/scan) * </label><br>
                        <input type="file" id="payment_proof" name="payment_proof" accept="image/*" required>
                        <small class="form-text text-muted">Maks 5MB. Format: JPG, PNG.</small>
                    </div>
                </div>
                
                <div class="form-container mt-3">
                    <h2>Catatan Tambahan</h2>
                    
                    <div class="form-group">
                        <label for="notes">Catatan Pesanan (Opsional)</label>
                        <textarea id="notes" name="notes" class="form-control" rows="3" 
                                 placeholder="Instruksi pengiriman khusus, dll."><?php echo displayData($_POST['notes'] ?? ''); ?></textarea>
                    </div>
                </div>
                
                <div class="mt-3">
                    <button type="button" id="placeOrderButton" class="btn btn-success">
                        🛒 Pesan Sekarang
                    </button>
                    <a href="cart.php" class="btn btn-secondary">Kembali ke Keranjang</a>
                </div>
            </form>
        </div>
        
        <div>
            <div class="form-container">
                <h2>Ringkasan Pesanan</h2>
                
                <div style="margin-block-end: 1rem;">
                    <?php foreach ($cart_items as $item): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0; border-block-end: 1px solid #eee;">
                            <div style="flex: 1;">
                                <strong><?php echo displayData($item['name']); ?></strong><br>
                                <small>Jumlah: <?php echo $item['quantity']; ?> × <?php echo formatCurrency($item['price']); ?></small>
                            </div>
                            <div>
                                <strong><?php echo formatCurrency($item['price'] * $item['quantity']); ?></strong>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="border-block-end: 1px solid #ddd; padding-block-end: 1rem; margin-block-end: 1rem;">
                    <div style="display: flex; justify-content: space-between; margin-block-end: 0.5rem;">
                        <span>Subtotal (<?php echo $total_items; ?> barang):</span>
                        <span><?php echo formatCurrency($subtotal); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-block-end: 0.5rem;">
                        <span>Pajak (10%):</span>
                        <span><?php echo formatCurrency($tax_amount); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-block-end: 0.5rem;">
                        <span>Ongkir:</span>
                        <span><?php echo $shipping_cost > 0 ? formatCurrency($shipping_cost) : '<span style="color:green">GRATIS</span>'; ?></span>
                    </div>
                </div>
                
                <div style="display: flex; justify-content: space-between; font-size: 1.2rem; font-weight: bold;">
                    <span>Total:</span>
                    <span><?php echo formatCurrency($total); ?></span>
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
            billingSection.style.display = 'none';
        } else {
            billingSection.style.display = 'block';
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

            // 1. Memicu validasi HTML5 bawaan browser
            if (form.checkValidity()) {
                // 2. Tampilkan konfirmasi
                if (confirm('Apakah Anda yakin ingin menyelesaikan pesanan ini?')) {
                    form.submit(); // 3. Jika OK, submit form
                }
            } else {
                // Jika validasi gagal, coba submit dummy untuk memunculkan pesan error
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