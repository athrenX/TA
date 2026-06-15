<?php
// admin/edit_order.php
session_start();
require_once __DIR__ . '/../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Get order ID from URL
$order_id = $_GET['id'] ?? 0;
if (!$order_id) {
    header('Location: admin_orders.php?message=Invalid order ID');
    exit;
}

// Fetch order details
$order_query = "SELECT o.*, u.username, u.email, u.full_name
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                WHERE o.id = '$order_id'";
$order = getSingleRow($order_query);

if (!$order) {
    header('Location: admin_orders.php?message=Order not found');
    exit;
}

// Fetch order items
$items_query = "SELECT oi.*, p.name, p.image
                FROM order_items oi
                LEFT JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = '$order_id'";
$order_items = getMultipleRows($items_query) ?? [];

// Helper functions for badge classes (PHP 5.6+ compatible)
function getOrderStatusBadgeClass($status) {
    $map = [
        'pending' => 'warning',
        'processing' => 'info',
        'shipped' => 'primary',
        'delivered' => 'success',
        'cancelled' => 'danger'
    ];
    $s = strtolower((string)$status);
    return isset($map[$s]) ? $map[$s] : 'secondary';
}

function getPaymentStatusBadgeClass($status) {
    $map = [
        'pending' => 'warning',
        'paid' => 'success',
        'failed' => 'danger'
    ];
    $s = strtolower((string)$status);
    return isset($map[$s]) ? $map[$s] : 'secondary';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = $_POST['status'] ?? '';
    $new_payment_status = $_POST['payment_status'] ?? '';
    $notes = $_POST['notes'] ?? '';

    // Validate status values
    $valid_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    $valid_payment_statuses = ['pending', 'paid', 'failed'];

    if (!in_array($new_status, $valid_statuses) || !in_array($new_payment_status, $valid_payment_statuses)) {
        $error = "Invalid status values provided.";
    } else {
        // Update order status
        $update_query = "UPDATE orders SET
                        status = '$new_status',
                        payment_status = '$new_payment_status',
                        notes = '$notes',
                        updated_at = NOW()
                        WHERE id = '$order_id'";

        if (executeQuery($update_query)) {
            // Log the action
            $log_query = "INSERT INTO admin_logs (admin_id, action, target_table, target_id, old_values, new_values, ip_address, user_agent)
                         VALUES ('{$_SESSION['user_id']}', 'UPDATE_ORDER_STATUS', 'orders', '$order_id',
                                'Status: {$order['status']}, Payment: {$order['payment_status']}',
                                'Status: $new_status, Payment: $new_payment_status',
                                '{$_SERVER['REMOTE_ADDR']}', '{$_SERVER['HTTP_USER_AGENT']}')";
            executeQuery($log_query);

            header('Location: admin_orders.php?message=Order status updated successfully');
            exit;
        } else {
            $error = "Failed to update order status.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Edit Order #<?php echo htmlspecialchars($order['order_number']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; z-index: 100; padding-top: 4rem; box-shadow: 2px 0 5px rgba(0,0,0,0.1); }
        .sidebar .nav-link { transition: background-color 0.3s, color 0.3s; padding: 10px 15px; border-radius: 6px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color: #495057; color: white !important; }
        main { padding-top: 1rem !important; }
        @media (min-width: 768px) { main { margin-left: 16.666667%; } }
        .status-badge { font-size: 0.875rem; padding: 0.25rem 0.5rem; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-2 d-none d-md-block bg-dark sidebar py-4" style="min-height: 100vh;">
            <div class="sidebar-header mb-4 text-center text-white border-bottom border-secondary pb-3">
                <span class="fs-4 fw-bold"><i class="fas fa-user-shield me-1"></i> Admin Panel</span><br>
                <span class="small text-muted">Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>!</span>
            </div>
            <ul class="nav flex-column px-3">
                <li class="nav-item mb-2"><a class="nav-link text-white" href="professional.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_products.php"><i class="fas fa-box me-2"></i>Products</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_categories.php"><i class="fas fa-tags me-2"></i>Categories</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white active bg-secondary" href="admin_orders.php"><i class="fas fa-shopping-cart me-2"></i>Orders</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_users.php"><i class="fas fa-users me-2"></i>Users</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_logs.php"><i class="fas fa-file-alt me-2"></i>Logs</a></li>
                <li class="nav-item border-top mt-4 pt-3"><a class="nav-link text-white" href="../index.php"><i class="fas fa-home me-2"></i>Back to Site</a></li>
                <li class="nav-item mt-2"><a class="nav-link text-danger" href="logout.php?redirect=../index.php" onclick="return confirm('Are you sure you want to logout?')"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
            </ul>
        </nav>

        <main class="col-md-10 ms-sm-auto px-4 py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="mb-0"><i class="fas fa-edit me-2"></i> Edit Order #<?php echo htmlspecialchars($order['order_number']); ?></h1>
                <a href="admin_orders.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i> Back to Orders</a>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- Order Details -->
                <div class="col-lg-8">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Order Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Order Number:</strong><br>
                                    <?php echo htmlspecialchars($order['order_number']); ?>
                                </div>
                                <div class="col-md-6">
                                    <strong>Order Date:</strong><br>
                                    <?php echo date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Customer:</strong><br>
                                    <?php echo htmlspecialchars($order['full_name'] ?? $order['username']); ?>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($order['email']); ?></small>
                                </div>
                                <div class="col-md-6">
                                    <strong>Total Amount:</strong><br>
                                    <span class="h5 text-success">$<?php echo number_format($order['total_amount'], 2); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Order Items -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-shopping-bag me-2"></i>Order Items</h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($order_items)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th class="text-center">Qty</th>
                                                <th class="text-end">Price</th>
                                                <th class="text-end">Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($order_items as $item): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <?php if ($item['image'] && file_exists('../uploads/' . $item['image'])): ?>
                                                                <img src="../uploads/<?php echo htmlspecialchars($item['image']); ?>"
                                                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                                     class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                                            <?php endif; ?>
                                                            <div>
                                                                <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="text-center"><?php echo $item['quantity']; ?></td>
                                                    <td class="text-end">$<?php echo number_format($item['product_price'], 2); ?></td>
                                                    <td class="text-end">$<?php echo number_format($item['subtotal'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No items found for this order.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Edit Form -->
                <div class="col-lg-4">
                    <div class="card shadow-sm">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Update Status</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <!-- Current Status Display -->
                                <div class="mb-4">
                                    <h6>Current Status:</h6>
                                    <div class="d-flex gap-2 mb-3">
                                        <span class="badge bg-<?php echo getOrderStatusBadgeClass($order['status']); ?> status-badge">
                                            Order: <?php echo ucfirst($order['status']); ?>
                                        </span>
                                        <span class="badge bg-<?php echo getPaymentStatusBadgeClass($order['payment_status']); ?> status-badge">
                                            Payment: <?php echo ucfirst($order['payment_status']); ?>
                                        </span>
                                    </div>
                                </div>

                                <!-- Order Status -->
                                <div class="mb-3">
                                    <label for="status" class="form-label fw-bold">Order Status</label>
                                    <select name="status" id="status" class="form-select" required>
                                        <option value="pending" <?php echo ($order['status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                                        <option value="processing" <?php echo ($order['status'] === 'processing') ? 'selected' : ''; ?>>Processing</option>
                                        <option value="shipped" <?php echo ($order['status'] === 'shipped') ? 'selected' : ''; ?>>Shipped</option>
                                        <option value="delivered" <?php echo ($order['status'] === 'delivered') ? 'selected' : ''; ?>>Delivered</option>
                                        <option value="cancelled" <?php echo ($order['status'] === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>

                                <!-- Payment Status -->
                                <div class="mb-3">
                                    <label for="payment_status" class="form-label fw-bold">Payment Status</label>
                                    <select name="payment_status" id="payment_status" class="form-select" required>
                                        <option value="pending" <?php echo ($order['payment_status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                                        <option value="paid" <?php echo ($order['payment_status'] === 'paid') ? 'selected' : ''; ?>>Paid</option>
                                        <option value="failed" <?php echo ($order['payment_status'] === 'failed') ? 'selected' : ''; ?>>Failed</option>
                                    </select>
                                </div>

                                <!-- Notes -->
                                <div class="mb-3">
                                    <label for="notes" class="form-label fw-bold">Notes (Optional)</label>
                                    <textarea name="notes" id="notes" class="form-control" rows="3"
                                              placeholder="Add any notes about this order..."><?php echo htmlspecialchars($order['notes'] ?? ''); ?></textarea>
                                </div>

                                <!-- Submit Button -->
                                <div class="d-grid">
                                    <button type="submit" id="updateBtn" class="btn btn-success btn-lg">
                                        <i class="fas fa-save me-2"></i>Update Order Status
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Order Actions -->
                    <div class="card shadow-sm mt-3">
                        <div class="card-header bg-secondary text-white">
                            <h6 class="mb-0"><i class="fas fa-cogs me-2"></i>Quick Actions</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="order_detail.php?id=<?php echo htmlentities($order_id, ENT_QUOTES); ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-eye me-2"></i>View Full Details
                                </a>
                                <button onclick="printOrder()" class="btn btn-outline-info">
                                    <i class="fas fa-print me-2"></i>Print Order
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function printOrder() {
    window.print();
}

// Handle form submission with AJAX
document.querySelector('form').addEventListener('submit', function(e) {
    e.preventDefault();

    const currentStatus = '<?php echo $order['status']; ?>';
    const currentPaymentStatus = '<?php echo $order['payment_status']; ?>';
    const newStatus = document.getElementById('status').value;
    const newPaymentStatus = document.getElementById('payment_status').value;

    if (currentStatus === newStatus && currentPaymentStatus === newPaymentStatus) {
        alert('No changes detected. Please modify at least one status before updating.');
        return;
    }

    if (!confirm('Are you sure you want to update the order status?')) {
        return;
    }

    const formData = new FormData(this);
    formData.append('action', 'update_status');
    formData.append('order_id', '<?php echo htmlentities($order_id, ENT_QUOTES); ?>');

    const updateBtn = document.getElementById('updateBtn');
    const originalText = updateBtn.innerHTML;
    updateBtn.disabled = true;
    updateBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Updating...';

    fetch('handle_order_actions.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            const alertHtml = `
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>${data.message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            const alertContainer = document.querySelector('.card-body');
            alertContainer.insertAdjacentHTML('afterbegin', alertHtml);

            // Refresh the page after a short delay to show updated status
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            // Show error message
            const alertHtml = `
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>${data.message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            const alertContainer = document.querySelector('.card-body');
            alertContainer.insertAdjacentHTML('afterbegin', alertHtml);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        const alertHtml = `
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>An error occurred while updating the order status.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        const alertContainer = document.querySelector('.card-body');
        alertContainer.insertAdjacentHTML('afterbegin', alertHtml);
    })
    .finally(() => {
        updateBtn.disabled = false;
        updateBtn.innerHTML = originalText;
    });
});
</script>
</body>
</html>
