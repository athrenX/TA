<?php
// product_detail.php

session_start();
require_once __DIR__ . '/../includes/config.php';

// --- FUNGSI PHP HELPER ---
if (!function_exists('displayData')) {
    function displayData($data) {
        return htmlspecialchars($data ?? 'N/A');
    }
}

function getStatusBadgeColor($status) {
    return strtolower($status) === 'active' ? 'success' : 'secondary';
}

function getStockBadgeColor($qty) {
    return (int)$qty <= 10 ? 'warning text-dark' : 'success'; 
}

// --- LOGIKA PENGAMBILAN DATA PRODUK ---
$product = null;
$product_id = (int)($_GET['id'] ?? 0);

if ($product_id > 0) {
    // PERBAIKAN: QUERY DITULIS SANGAT KETAT DAN DI-TRIM UNTUK MENGHINDARI BUG PARSING DI includes/config.php
    $sql = trim("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
    $product = getSingleRow($sql, [$product_id]);
}

// Jika produk tidak ditemukan, alihkan atau tampilkan pesan error
if (!$product) {
    header('Location: admin_products.php?error=product_not_found');
    exit;
}

$_SESSION['username'] = $_SESSION['username'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Produk: <?php echo displayData($product['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        /* Styling Sidebar (Sama seperti file admin lainnya) */
        .sidebar { min-height: 100vh; background: #212529; color: #fff; position: fixed; z-index: 1000; }
        .sidebar .nav-link { color: #adb5bd; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { color: #fff; background: #495057; }
        .main-content { margin-left: 16.666667%; } 
        @media (max-width: 768px) { .main-content { margin-left: 0; } }

        /* Detail Card Styling */
        .product-image { max-width: 100%; height: auto; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .detail-row { border-bottom: 1px dashed #eee; padding: 8px 0; }
        .detail-row strong { color: #495057; }
    </style>
</head>
<body class="bg-light">
    <div class="d-flex">
        <nav class="col-md-2 d-none d-md-block sidebar py-4">
            <div class="text-center mb-4 border-bottom border-secondary pb-3">
                <span class="fs-4 fw-bold"><i class="fas fa-user-shield"></i> Admin Panel</span>
                <span class="small d-block text-muted">Welcome, <?php echo displayData($_SESSION['username'] ?? 'Admin'); ?>!</span>
            </div>
            <ul class="nav flex-column px-3">
                <li class="nav-item mb-2"><a class="nav-link" href="professional.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                <li class="nav-item mb-2"><a class="nav-link active" href="admin_products.php"><i class="fas fa-box me-2"></i>Products</a></li>
                <li class="nav-item mb-2"><a class="nav-link" href="admin_orders.php"><i class="fas fa-shopping-cart me-2"></i>Orders</a></li>
                </ul>
        </nav>

        <main class="col-md-10 ms-sm-auto px-4 py-4 main-content">
            <h1 class="mb-4 fw-bolder pb-2 border-bottom">
                <i class="fas fa-box me-2"></i> Detail Produk
            </h1>
            <a href="admin_products.php" class="btn btn-secondary mb-4"><i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar Produk</a>

            <div class="card shadow-lg">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0 fw-bold"><?php echo displayData($product['name']); ?></h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 text-center">
                            <?php if (!empty($product['image'])): ?>
                                <img src="../uploads/<?php echo displayData($product['image']); ?>" 
                                     alt="<?php echo displayData($product['name']); ?>" 
                                     class="product-image">
                            <?php else: ?>
                                <div class="bg-light p-5 border rounded">
                                    <i class="fas fa-image fa-5x text-muted"></i>
                                    <p class="mt-2 text-muted">No Image</p>
                                </div>
                            <?php endif; ?>
                            <div class="mt-3">
                                <button onclick="window.location.href='edit_product.php?id=<?php echo $product_id; ?>'" class="btn btn-warning me-2"><i class="fas fa-edit me-1"></i> Edit Produk</button>
                                <button onclick="deleteProduct(<?php echo $product_id; ?>, '<?php echo displayData($product['name']); ?>')" class="btn btn-danger"><i class="fas fa-trash me-1"></i> Hapus</button>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <h5 class="mb-3">Informasi Umum</h5>
                            <div class="list-group list-group-flush">
                                <div class="list-group-item detail-row"><strong>Category:</strong> <?php echo displayData($product['category_name']); ?></div>
                                <div class="list-group-item detail-row"><strong>Price:</strong> <span class="fs-5 text-success fw-bold">$<?php echo number_format($product['price'], 2, '.', ','); ?></span></div>
                                <div class="list-group-item detail-row">
                                    <strong>Status:</strong> 
                                    <span class="badge rounded-pill bg-<?php echo getStatusBadgeColor($product['status']); ?> fs-6"><?php echo ucfirst($product['status']); ?></span>
                                </div>
                                <div class="list-group-item detail-row">
                                    <strong>Stock:</strong> 
                                    <span class="badge rounded-pill bg-<?php echo getStockBadgeColor($product['stock']); ?> fs-6"><?php echo number_format($product['stock']); ?> units</span>
                                </div>
                                <div class="list-group-item detail-row"><strong>Created At:</strong> <?php echo date('d M Y H:i', strtotime($product['created_at'])); ?></div>
                                <div class="list-group-item detail-row"><strong>Created By:</strong> System/Unknown</div>
                            </div>

                            <h5 class="mt-4 mb-3">Deskripsi Produk</h5>
                            <p class="text-muted border p-3 rounded bg-light"><?php echo nl2br(displayData($product['description'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fungsi deleteProduct (menggunakan AJAX)
        function deleteProduct(productId, productName) {
            if (confirm(`Apakah Anda yakin ingin menghapus produk "${productName}"? Aksi ini tidak dapat dibatalkan.`)) {
                // Implementasi AJAX Delete
                const API_URL = 'handle_product_actions.php'; 
                fetch(API_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=delete_product&product_id=${productId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Produk "${productName}" berhasil dihapus.`);
                        window.location.href = 'admin_products.php'; // Redirect ke daftar
                    } else {
                        alert(`Gagal menghapus: ${data.message || 'Kesalahan server.'}`);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan jaringan saat menghapus produk.');
                });
            }
        }
    </script>
</body>
</html>