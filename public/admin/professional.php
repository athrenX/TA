<?php
// professional.php (Admin Dashboard - Standalone Page)

// Hide PHP errors/warnings from UI globally
error_reporting(0);
ini_set('display_errors', 0);

session_start();
// Memanggil config.php untuk koneksi DB dan helper functions
require_once __DIR__ . '/../includes/config.php'; 

// --- FUNGSI PHP HELPER ---

if (!function_exists('displayData')) {
    function displayData($data) {
        return htmlspecialchars($data ?? 'N/A');
    }
}

if (!function_exists('getOrderBadgeClass')) {
    function getOrderBadgeClass($status) {
        $status = strtolower($status);
        switch ($status) {
            case 'delivered':
            case 'completed': return 'bg-success';
            case 'pending': return 'bg-warning text-dark';
            case 'shipped':
            case 'processing': return 'bg-info text-dark';
            case 'cancelled': return 'bg-danger';
            default: return 'bg-secondary';
        }
    }
}

// --- FUNGSI BUSINESS LOGIC (Pengambilan Data Statistik & Logs) ---

function getDashboardStats() {
    $stats = [];
    $stats['total_products'] = getSingleRow("SELECT COUNT(id) as count FROM products")['count'] ?? 0;
    $stats['total_users'] = getSingleRow("SELECT COUNT(id) as count FROM users")['count'] ?? 0;
    $stats['total_orders'] = getSingleRow("SELECT COUNT(id) as count FROM orders")['count'] ?? 0;
    $stats['total_revenue'] = getSingleRow("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE payment_status = 'paid'")['total'] ?? 0.00;
    $stats['pending_orders'] = getSingleRow("SELECT COUNT(id) as count FROM orders WHERE status IN ('pending', 'processing')")['count'] ?? 0;
    $stats['low_stock_products'] = getSingleRow("SELECT COUNT(id) as count FROM products WHERE stock <= 5")['count'] ?? 0;
    return $stats;
}

// Ambil data Recent Orders (Tidak diubah)
$recent_orders = getMultipleRows("
    SELECT o.id, o.order_number, o.total_amount, o.status, o.created_at, u.username as customer_username
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 5
") ?? [];

// Ambil data Top Products (Tidak diubah)
$top_products = getMultipleRows("
    SELECT p.name, p.image, p.price, SUM(oi.quantity) as total_sold
    FROM products p
    LEFT JOIN order_items oi ON p.id = oi.product_id
    LEFT JOIN orders o ON oi.order_id = o.id
    WHERE o.payment_status = 'paid' OR o.payment_status IS NULL
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 5
") ?? [];

// Ambil data Recent Logs (Pastikan ID log diambil untuk tautan detail)
$recent_logs = getMultipleRows("
    SELECT al.id, al.action, al.target_table, al.target_id, al.created_at, u.username, u.full_name 
    FROM admin_logs al
    LEFT JOIN users u ON al.admin_id = u.id
    ORDER BY al.created_at DESC
    LIMIT 10
") ?? [];

$stats = getDashboardStats();
$_SESSION['username'] = $_SESSION['username'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { background: #f8f9fa; }
        .sidebar { min-height: 100vh; background: #212529; color: #fff; position: fixed; z-index: 1000; }
        .sidebar .nav-link { color: #adb5bd; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { color: #fff; background: #495057; }
        .main-content { margin-left: 16.666667%; } 
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
        /* Dashboard Card Custom Styling */
        .stat-card { padding: 20px; border-radius: 8px; color: white; position: relative; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .stat-card.primary { background-color: #0d6efd; }
        .stat-card.success { background-color: #198754; }
        .stat-card.warning { background-color: #ffc107; color: #212529; }
        .stat-card.danger { background-color: #dc3545; }
        .stat-number { font-size: 2.5rem; font-weight: 700; line-height: 1.2; }
        .stat-label { font-size: 0.8rem; opacity: 0.8; margin-top: -5px; }
        .stat-icon { position: absolute; right: 15px; bottom: 10px; font-size: 3.5rem; opacity: 0.2; }
        .alert-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .product-image { width: 50px; height: 50px; object-fit: cover; border-radius: 4px; }
        .card table { width: 100%; border-collapse: collapse; }
        .card table th, .card table td { padding: 10px; border-bottom: 1px solid #eee; }
        .badge { font-weight: 600; }
    </style>
</head>
<body class="bg-light">
    <div class="d-flex">
        <nav class="col-md-2 d-none d-md-block sidebar py-4">
            <div class="text-center mb-4 border-bottom border-secondary pb-3">
                <span class="fs-4 fw-bold"><i class="fas fa-user-shield"></i> Admin Panel</span>
                <span class="small d-block text-muted">Welcome, <?php echo displayData($_SESSION['username'] ?? 'Admin'); ?>!</span>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item mb-2"><a class="nav-link active" href="professional.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                <li class="nav-item mb-2"><a class="nav-link" href="admin_products.php"><i class="fas fa-box me-2"></i>Products</a></li>
                <li class="nav-item mb-2"><a class="nav-link" href="admin_categories.php"><i class="fas fa-tags me-2"></i>Categories</a></li>
                <li class="nav-item mb-2"><a class="nav-link" href="admin_orders.php"><i class="fas fa-shopping-cart me-2"></i>Orders</a></li>
                <li class="nav-item mb-2"><a class="nav-link" href="admin_users.php"><i class="fas fa-users me-2"></i>Users</a></li>
                <li class="nav-item mb-2"><a class="nav-link" href="admin_logs.php"><i class="fas fa-file-alt me-2"></i>Logs</a></li>
                <li class="nav-item mb-2"><a class="nav-link" href="../index.php"><i class="fas fa-home me-2"></i>Back to Site</a></li>
                <li class="nav-item mt-4"><a class="nav-link text-danger" href="logout.php?redirect=../index.php" onclick="return confirm('Are you sure you want to logout?')"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
            </ul>
        </nav>
        
        <main class="col-md-10 ms-sm-auto px-4 py-4 main-content">
            <h2 class="mb-4 fw-bold pb-2 border-bottom"><i class="fas fa-tachometer-alt me-2"></i> Admin Dashboard</h2>
            
            <div class="stats-grid row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-card primary h-100">
                        <div class="stat-number"><?php echo number_format($stats['total_products']); ?></div>
                        <div class="stat-label">Total Products</div>
                        <i class="fas fa-box stat-icon"></i>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card success h-100">
                        <div class="stat-number"><?php echo number_format($stats['total_users']); ?></div>
                        <div class="stat-label">Customers</div>
                        <i class="fas fa-users stat-icon"></i>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card warning h-100">
                        <div class="stat-number"><?php echo number_format($stats['total_orders']); ?></div>
                        <div class="stat-label">Total Orders</div>
                        <i class="fas fa-shopping-cart stat-icon"></i>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card danger h-100">
                        <div class="stat-number">$<?php echo number_format($stats['total_revenue'], 2); ?></div>
                        <div class="stat-label">Total Revenue</div>
                        <i class="fas fa-dollar-sign stat-icon"></i>
                    </div>
                </div>
            </div>

            <div class="card mb-4 shadow-sm border-0">
                <div class="card-header bg-white fw-bold border-0">
                    <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i> Quick Alerts</h5>
                </div>
                <div class="card-body">
                    <div class="alert-grid">
                        <div class="stat-card warning">
                            <div class="stat-number"><?php echo number_format($stats['pending_orders']); ?></div>
                            <div class="stat-label">Pending Orders</div>
                            <a href="admin_orders.php?status=pending" class="btn btn-dark btn-sm" style="margin-top: 10px;">View Orders</a>
                        </div>
                        <div class="stat-card danger">
                            <div class="stat-number"><?php echo number_format($stats['low_stock_products']); ?></div>
                            <div class="stat-label">Low Stock Products</div>
                            <a href="admin_products.php?filter=low_stock" class="btn btn-dark btn-sm" style="margin-top: 10px;">Check Stock</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4 shadow-sm border-0">
                <div class="card-header bg-white fw-bold border-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i> Recent Activity</h5>
                    <a href="admin_logs.php" class="btn btn-primary btn-sm">View All Logs</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Admin</th>
                                    <th>Action</th>
                                    <th>Table</th>
                                    <th>Time</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recent_logs)): ?>
                                    <?php foreach ($recent_logs as $log): ?>
                                        <tr>
                                            <td><?php echo displayData($log['full_name'] ?? $log['username']); ?></td>
                                            <td>
                                                <span class="badge rounded-pill <?php echo getOrderBadgeClass($log['action']); ?>"><?php echo displayData($log['action']); ?></span>
                                            </td>
                                            <td><?php echo displayData($log['target_table'] ?? 'N/A'); ?></td>
                                            <td><?php echo date('M j, Y H:i', strtotime($log['created_at'])); ?></td>
                                            <td>
                                                <?php 
                                                // Pencegahan error: Pastikan kolom ID log ada sebelum membuat tautan
                                                if (isset($log['id'])): 
                                                ?>
                                                    <a href="admin_logs.php?action=view_detail&id=<?php echo $log['id']; ?>" class="btn btn-sm btn-info" title="View Log Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-muted py-3">No recent activity found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card mb-4 shadow-sm border-0">
                <div class="card-header bg-white fw-bold border-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-shopping-bag me-2"></i> Recent Orders</h5>
                    <a href="admin_orders.php" class="btn btn-primary btn-sm">View All Orders</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recent_orders)): ?>
                                    <?php foreach ($recent_orders as $order): ?>
                                        <tr>
                                            <td><strong><?php echo displayData($order['order_number']); ?></strong></td>
                                            <td><?php echo displayData($order['customer_username']); ?></td>
                                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                            <td>
                                                <span class="badge rounded-pill <?php echo getOrderBadgeClass($order['status']); ?>"><?php echo ucfirst($order['status']); ?></span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                            <td>
                                                <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-eye"></i></a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center text-muted py-3">No recent orders found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card mb-4 shadow-sm border-0">
                <div class="card-header bg-white fw-bold border-0">
                    <h5 class="mb-0"><i class="fas fa-star me-2"></i> Top Selling Products</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Price</th>
                                    <th>Units Sold</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($top_products)): ?>
                                    <?php foreach ($top_products as $product): ?>
                                        <tr>
                                            <td>
                                                <?php if (!empty($product['image'])): ?>
                                                    <img src="../uploads/<?php echo displayData($product['image']); ?>" alt="Product" class="product-image">
                                                <?php else: ?>
                                                    <div style="width: 50px; height: 50px; background: #f8f9fa; border-radius: 6px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-image" style="color: #6c757d;"></i></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo displayData($product['name']); ?></td>
                                            <td>$<?php echo number_format($product['price'], 2); ?></td>
                                            <td><strong><?php echo number_format($product['total_sold'] ?? 0); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">No sales data available.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <footer class="text-center py-3 mt-4 border-top">
                <small class="text-muted">&copy; 2025 ShopEasy - Your Trusted Shopping Partner</small>
            </footer>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>