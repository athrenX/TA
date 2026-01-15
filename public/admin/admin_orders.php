<?php
// admin_orders.php
session_start();
require_once __DIR__ . '/../includes/config.php';

// Definisikan API URL untuk AJAX
define('ORDER_API_URL', 'handle_order_actions.php');

// --- FUNGSI PHP HELPER (DIPASTIKAN ADA atau di-include dari config.php) ---
// Asumsikan fungsi displayData sudah tersedia.
// Saya masukkan kembali helper badge agar kode mandiri, namun Anda harus memastikan 
// ini tidak menyebabkan redeclare error (misalnya, dengan menggunakan if (!function_exists)).

if (!function_exists('displayData')) {
    function displayData($data) {
        return $data ?? 'N/A'; // Tidak ada filter, rentan XSS
    }
}

function getStatusBadgeColor($status) {
    $status = strtolower($status);
    switch ($status) {
        case 'pending':
            return 'warning text-dark';
        case 'processing':
        case 'shipped':
            return 'info text-dark';
        case 'delivered':
            return 'success';
        case 'cancelled':
            return 'danger';
        default:
            return 'secondary';
    }
}

function getPaymentBadgeColor($status) {
    $status = strtolower($status);
    switch ($status) {
        case 'paid':
            return 'success';
        case 'unpaid':
        case 'failed':
            return 'danger';
        case 'pending':
            return 'info text-dark';
        default:
            return 'secondary';
    }
}
// --- AKHIR HELPER FUNCTIONS ---


// Ambil data orders dari database (QUERY TELAH DIKOREKSI)
$orders = getMultipleRows("
    SELECT 
        o.id as order_id, 
        o.order_number, 
        u.username as customer, 
        o.total_amount, /* KOREKSI: Gunakan total_amount */
        o.status, 
        o.payment_status, /* KOREKSI: Gunakan payment_status */
        o.created_at,     /* KOREKSI: Gunakan created_at untuk date */
        (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as items
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
") ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Orders</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        /* Sidebar Styling */
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; z-index: 100; padding-top: 4rem; box-shadow: 2px 0 5px rgba(0,0,0,0.1); }
        .sidebar .nav-link { transition: background-color 0.3s, color 0.3s; padding: 10px 15px; border-radius: 6px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color: #495057; color: white !important; }
        main { padding-top: 1rem !important; }
        @media (min-width: 768px) { main { margin-left: 16.666667%; } }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-2 d-none d-md-block bg-dark sidebar py-4" style="min-height: 100vh;">
            <div class="sidebar-header mb-4 text-center text-white border-bottom border-secondary pb-3">
                <span class="fs-4 fw-bold"><i class="fas fa-user-shield me-1"></i> Admin Panel</span><br>
                <span class="small text-muted">Welcome, **<?php echo displayData($_SESSION['username'] ?? 'Admin'); ?>**!</span>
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
            <h1 class="mb-4 pb-2 border-bottom fw-bolder"><i class="fas fa-shopping-cart me-2"></i> Orders Management</h1>
            
            <div id="alertContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 1050;"></div>

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white fw-bold">
                    <i class="fas fa-clipboard-list me-1"></i> Order List
                </div>
                <div class="card-body">
                    <div class="row mb-4 g-3 align-items-end">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" id="searchOrders" class="form-control" placeholder="Search by order number or customer..." onkeyup="filterOrders()">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select id="orderStatusFilter" class="form-select" onchange="filterOrders()">
                                <option value="">All Status</option>
                                <option value="pending">Pending</option>
                                <option value="processing">Processing</option>
                                <option value="shipped">Shipped</option>
                                <option value="delivered">Delivered</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select id="paymentStatusFilter" class="form-select" onchange="filterOrders()">
                                <option value="">All Payment Status</option>
                                <option value="paid">Paid</option>
                                <option value="unpaid">Unpaid</option>
                                <option value="pending">Pending</option>
                                <option value="failed">Failed</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex justify-content-end">
                             <button class="btn btn-outline-secondary" id="resetFilters" title="Reset Filters"><i class="fas fa-redo"></i> Reset</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle" id="ordersTable">
                            <thead class="table-dark">
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th class="text-center">Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Date</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($orders)): ?>
                                <tr id="noOrdersRow">
                                    <td colspan="8" class="text-center py-4 text-muted">No orders found.</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($orders as $order) { 
                                    $order_id = $order['order_id'] ?? 0;
                                    $order_number = $order['order_number'] ?? 'N/A';
                                    $customer = $order['customer'] ?? 'Guest';
                                    $items = $order['items'] ?? 0;
                                    $total_amount = $order['total_amount'] ?? 0.00;
                                    $status = $order['status'] ?? 'pending';
                                    $payment_status = $order['payment_status'] ?? 'unpaid';
                                    $created_at = $order['created_at'] ?? 'N/A';
                                ?>
                                    <tr id="order-row-<?php echo $order_id; ?>" 
                                        data-status="<?php echo strtolower($status); ?>" 
                                        data-payment="<?php echo strtolower($payment_status); ?>">
                                        <td><a href="#" class="text-decoration-none fw-bold" onclick="viewOrder('<?php echo $order_id; ?>')"><?php echo displayData($order_number); ?></a></td>
                                        <td><?php echo displayData($customer); ?></td>
                                        <td class="text-center"><?php echo $items; ?></td>
                                        <td class="fw-bold">$<?php echo number_format($total_amount, 2, '.', ','); ?></td>
                                        <td>
                                            <span class="badge rounded-pill bg-<?php echo getStatusBadgeColor($status); ?>"><?php echo ucfirst($status); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill bg-<?php echo getPaymentBadgeColor($payment_status); ?>"><?php echo ucfirst($payment_status); ?></span>
                                        </td>
                                        <td><?php echo date('d M Y H:i', strtotime($created_at)); ?></td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <button class="btn btn-info btn-sm text-white" title="View Details" onclick="viewOrder('<?php echo $order_id; ?>')"><i class="fas fa-eye"></i> View</button>
                                                <button class="btn btn-warning btn-sm" title="Edit Order" onclick="editOrder('<?php echo $order_id; ?>')"><i class="fas fa-edit"></i> Edit</button>
                                                <button class="btn btn-danger btn-sm" title="Delete Order" onclick="deleteOrder(<?php echo $order_id; ?>, '<?php echo displayData($order_number); ?>')"><i class="fas fa-trash"></i> Delete</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php } ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    </div>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
/**
 * Global Constants and Utility Functions
 */
const ORDER_API_URL = '<?php echo ORDER_API_URL; ?>'; 

function showToast(message, type = 'success') {
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `;
    const alertContainer = document.getElementById('alertContainer');
    alertContainer.insertAdjacentHTML('beforeend', alertHtml);

    setTimeout(() => {
        const alert = alertContainer.querySelector('.alert');
        if (alert) { new bootstrap.Alert(alert).close(); }
    }, 5000);
}

/**
 * Order Action Handlers
 */
function viewOrder(orderId) {
    window.location.href = 'order_detail.php?id=' + orderId;
}

function editOrder(orderId) {
    window.location.href = 'edit_order.php?id=' + orderId;
}

function deleteOrder(orderId, orderNumber) {
    if (confirm(`Are you sure you want to delete order #${orderNumber}? This action cannot be undone.`)) {
        
        fetch(ORDER_API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=delete&order_id=${orderId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const row = document.getElementById(`order-row-${orderId}`);
                if (row) { row.remove(); }
                showToast(`Order #${orderNumber} successfully deleted.`, 'success');
            } else {
                showToast(`Failed to delete order #${orderNumber}: ${data.message || 'Unknown error.'}`, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('A network error occurred while deleting the order.', 'danger');
        });
    }
}

/**
 * Filtering and Searching (Client-Side)
 */
function filterOrders() {
    const searchInput = document.getElementById('searchOrders');
    const statusFilter = document.getElementById('orderStatusFilter').value.toLowerCase();
    const paymentFilter = document.getElementById('paymentStatusFilter').value.toLowerCase();
    const searchText = searchInput.value.toLowerCase().trim();

    const tableBody = document.querySelector('#ordersTable tbody');
    const rows = tableBody.querySelectorAll('tr[data-status]');

    let visibleRowCount = 0;

    rows.forEach(row => {
        const orderNumber = row.cells[0].textContent.toLowerCase();
        const customerName = row.cells[1].textContent.toLowerCase();
        const rowStatus = row.getAttribute('data-status');
        const rowPayment = row.getAttribute('data-payment');

        const matchesSearch = (searchText === '' || orderNumber.includes(searchText) || customerName.includes(searchText));
        const matchesStatus = (statusFilter === '' || rowStatus === statusFilter);
        const matchesPayment = (paymentFilter === '' || rowPayment === paymentFilter);

        if (matchesSearch && matchesStatus && matchesPayment) {
            row.style.display = '';
            visibleRowCount++;
        } else {
            row.style.display = 'none';
        }
    });

    const noOrdersRow = document.getElementById('noOrdersRow');
    if (noOrdersRow) {
        noOrdersRow.style.display = (visibleRowCount === 0) ? '' : 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Attach listeners
    document.getElementById('searchOrders').addEventListener('input', filterOrders);
    document.getElementById('orderStatusFilter').addEventListener('change', filterOrders);
    document.getElementById('paymentStatusFilter').addEventListener('change', filterOrders);
    
    document.getElementById('resetFilters').addEventListener('click', function() {
        document.getElementById('searchOrders').value = '';
        document.getElementById('orderStatusFilter').value = '';
        document.getElementById('paymentStatusFilter').value = '';
        filterOrders();
    });

    filterOrders();
});
</script>
</body>
</html>