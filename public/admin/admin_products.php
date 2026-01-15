<?php
// admin_products.php

session_start();
require_once __DIR__ . '/../includes/config.php'; 
// Asumsi fungsi getMultipleRows() dan getSingleRow() tersedia dan aman.

// Definisikan API URL untuk AJAX
define('PRODUCT_API_URL', 'handle_product_actions.php');

// --- FUNGSI PHP HELPER (Dipindahkan ke file config.php atau diletakkan dalam if(!function_exists) untuk mencegah Fatal Error) ---

if (!function_exists('displayData')) {
    function displayData($data) {
        return $data ?? 'N/A'; // Tidak ada filter, rentan XSS
    }
}

function getStatusBadgeColor($status) {
    return strtolower($status) === 'active' ? 'success' : 'secondary';
}

function getStockBadge($qty) {
    $qty = (int)$qty;
    $class = $qty <= 10 ? 'warning text-dark' : 'success'; // Batas stok rendah 10
    $text = $qty <= 10 ? 'Low Stock' : 'In Stock';
    return "<span class='badge bg-{$class}'>{$text} ({$qty})</span>";
}

// Ambil semua kategori untuk filter dan modal
$categories = getMultipleRows("SELECT id, name FROM categories ORDER BY name ASC") ?? [];

// Ambil semua produk (Menggunakan kolom 'stock' dan 'image' yang BENAR sesuai DB)
$products = getMultipleRows("
    SELECT 
        p.id AS product_id, 
        p.name, 
        p.description, 
        p.price, 
        p.stock,             
        p.status,
        p.image,             
        c.name AS category_name,
        c.id AS category_id
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.name ASC
") ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Products</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        /* Sidebar Styling */
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; z-index: 100; padding-top: 4rem; box-shadow: 2px 0 5px rgba(0,0,0,0.1); }
        .sidebar .nav-link { transition: background-color 0.3s, color 0.3s; padding: 10px 15px; border-radius: 6px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color: #495057; color: white !important; }
        main { padding-top: 1rem !important; }
        @media (min-width: 768px) { main { margin-left: 16.666667%; } }
        
        /* Product Specific Styles */
        .product-img-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 4px; }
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
                <li class="nav-item mb-2"><a class="nav-link text-white active bg-secondary" href="admin_products.php"><i class="fas fa-box me-2"></i>Products</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_categories.php"><i class="fas fa-tags me-2"></i>Categories</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_orders.php"><i class="fas fa-shopping-cart me-2"></i>Orders</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_users.php"><i class="fas fa-users me-2"></i>Users</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_logs.php"><i class="fas fa-file-alt me-2"></i>Logs</a></li>
                <li class="nav-item border-top mt-4 pt-3"><a class="nav-link text-white" href="../index.php"><i class="fas fa-home me-2"></i>Back to Site</a></li>
                <li class="nav-item mt-2"><a class="nav-link text-danger" href="logout.php?redirect=../index.php" onclick="return confirm('Are you sure you want to logout?')"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
            </ul>
        </nav>
        
        <main class="col-md-10 ms-sm-auto px-4 py-4">
            <h1 class="mb-4 pb-2 border-bottom fw-bolder"><i class="fas fa-box me-2"></i> Products Management</h1>

            <div id="alertContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 1050;"></div>

            <div class="card shadow-sm mb-5">
                <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center">
                    <i class="fas fa-clipboard-list me-2"></i> Product List
                </div>
                <div class="card-body">
                    <div class="row mb-4 g-3 align-items-end">
                        <div class="col-md-4">
                            <input type="text" id="searchProducts" class="form-control" placeholder="Search by name..." onkeyup="filterProducts()">
                        </div>
                        <div class="col-md-3">
                            <select id="categoryFilter" class="form-select" onchange="filterProducts()">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat) {
                                    echo '<option value="'.$cat['id'].'">'.displayData($cat['name']).'</option>';
                                } ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select id="statusFilter" class="form-select" onchange="filterProducts()">
                                <option value="">All Status</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-2 text-end">
                            <button class="btn btn-success w-100" onclick="openAddModal()">
                                <i class="fas fa-plus me-1"></i> Add New
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle" id="productsTable">
                            <thead class="table-dark">
                                <tr>
                                    <th scope="col" style="width: 50px;">#</th>
                                    <th scope="col" style="width: 80px;">Image</th>
                                    <th scope="col">Name</th>
                                    <th scope="col">Description</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Price</th>
                                    <th scope="col" class="text-center">Stock</th>
                                    <th scope="col" class="text-center">Status</th>
                                    <th scope="col" class="text-center" style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($products)): ?>
                                <tr id="noProductsRow">
                                    <td colspan="9" class="text-center py-4 text-muted">Tidak ada produk ditemukan.</td>
                                </tr>
                                <?php else: ?>
                                <?php $no = 1; foreach ($products as $product) { ?>
                                    <tr id="product-row-<?php echo $product['product_id']; ?>" 
                                        data-product-id="<?php echo $product['product_id']; ?>" 
                                        data-category-id="<?php echo $product['category_id']; ?>"
                                        data-status="<?php echo strtolower($product['status']); ?>">
                                        
                                        <td><?php echo $no++; ?></td>
                                        <td>
                                            <?php if (!empty($product['image'])): ?>
                                                <img src="../uploads/<?php echo displayData($product['image']); ?>" alt="Product" class="product-img-thumb">
                                            <?php else: ?>
                                                <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:50px;height:50px;"><i class="fas fa-image text-muted"></i></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo displayData($product['name']); ?></td>
                                        <td><?php echo substr(displayData($product['description']), 0, 50) . '...'; ?></td>
                                        <td><?php echo displayData($product['category_name']); ?></td>
                                        <td>$<?php echo number_format($product['price'], 2, '.', ','); ?></td>
                                        <td class="text-center"><?php echo getStockBadge($product['stock']); ?></td>
                                        <td class="text-center">
                                            <span class="badge rounded-pill bg-<?php echo getStatusBadgeColor($product['status']); ?>"><?php echo ucfirst($product['status']); ?></span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group" aria-label="Product Actions">
                                            <a href="product_detail.php?id=<?php echo $product['product_id']; ?>" 
                                            class="btn btn-info btn-sm text-white" title="Lihat Detail">
                                                <i class="fas fa-eye"></i> View
                                            </a>                                                <button type="button" class="btn btn-warning btn-sm" title="Edit Produk" onclick="editProduct(<?php echo $product['product_id']; ?>)"><i class="fas fa-edit"></i></button>
                                                <button type="button" class="btn btn-danger btn-sm" title="Hapus Produk" onclick="deleteProduct(<?php echo $product['product_id']; ?>, '<?php echo displayData($product['name']); ?>')"><i class="fas fa-trash"></i></button>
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
<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addProductModalLabel">Tambah Produk Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addProductForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" id="modalAction" value="add">
                    <input type="hidden" name="product_id" id="editProductId">

                    <div class="mb-3">
                        <label for="productName" class="form-label">Nama Produk</label>
                        <input type="text" class="form-control" id="productName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="productDescription" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="productDescription" name="description" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="productCategory" class="form-label">Kategori</label>
                        <select class="form-select" id="productCategory" name="category_id" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo displayData($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="productPrice" class="form-label">Price ($)</label>
                        <input type="number" class="form-control" id="productPrice" name="price" step="0.01" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label for="productStock" class="form-label">Stok</label>
                        <input type="number" class="form-control" id="productStock" name="stock" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label for="productImage" class="form-label">Gambar Produk</label>
                        <input type="file" class="form-control" id="productImage" name="image" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="modalSubmitBtn">Tambah Produk</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
/**
 * Global Constants and Utility Functions
 */
const PRODUCT_API_URL = '<?php echo PRODUCT_API_URL; ?>'; 
let modalInstance;

document.addEventListener('DOMContentLoaded', function() {
    // Inisialisasi modal instance
    const modalElement = document.getElementById('addProductModal');
    modalInstance = new bootstrap.Modal(modalElement);
    
    // Setup event listeners
    document.getElementById('searchProducts').addEventListener('input', filterProducts);
    document.getElementById('categoryFilter').addEventListener('change', filterProducts);
    document.getElementById('statusFilter').addEventListener('change', filterProducts);
    
    // Event listener untuk submit form
    document.getElementById('addProductForm').addEventListener('submit', handleFormSubmit);

    // Reset modal saat ditutup (Bootstrap event)
    modalElement.addEventListener('hidden.bs.modal', resetAddEditModal);

    filterProducts(); // Apply initial filter
});

function showToast(message, type = 'success') {
    const alertHtml = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">${message}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>`;
    const alertContainer = document.getElementById('alertContainer');
    alertContainer.insertAdjacentHTML('beforeend', alertHtml);

    setTimeout(() => {
        const alert = alertContainer.querySelector('.alert');
        if (alert) { new bootstrap.Alert(alert).close(); }
    }, 5000);
}

function openAddModal() {
    // Mengatur modal untuk mode "Tambah"
    document.getElementById('addProductModalLabel').textContent = 'Tambah Produk Baru';
    document.getElementById('modalAction').value = 'add';
    document.getElementById('modalSubmitBtn').textContent = 'Tambah Produk';
    document.getElementById('addProductForm').reset();
    document.getElementById('editProductId').value = '';
    
    modalInstance.show();
}

function resetAddEditModal() {
    // Reset form dan atribut saat modal ditutup
    document.getElementById('addProductForm').reset();
    document.getElementById('editProductId').value = '';
    document.getElementById('addProductModalLabel').textContent = 'Tambah Produk Baru';
    document.getElementById('modalSubmitBtn').textContent = 'Tambah Produk';
    document.getElementById('modalAction').value = 'add';
}

function handleFormSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const action = document.getElementById('modalAction').value;
    const formData = new FormData(form);

    const submitUrl = (action === 'edit') ? 'handle_product_edit.php' : 'handle_product_add.php';

    fetch(submitUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            modalInstance.hide();
            setTimeout(function(){ location.reload(); }, 1000); // Reload untuk refresh data tabel
        } else {
            showToast(data.message, 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Terjadi kesalahan jaringan.', 'danger');
    });
}

/**
 * CRUD ACTIONS
 */

function viewProduct(productId) {
    // Implementasi detail view (biasanya modal atau redirect)
    window.location.href = 'product_detail.php?id=' + productId; 
}

window.editProduct = function(productId) {
    // Mengatur modal untuk mode "Edit"
    const row = document.getElementById('product-row-' + productId);
    if (!row) return;

    // Kolom: 0=#, 1=Image, 2=Name, 3=Desc, 4=Category, 5=Price, 6=Stock, 7=Status, 8=Actions
    const name = row.cells[2].textContent.trim();
    const description = row.cells[3].textContent.replace('...', '').trim();
    const category_id = row.getAttribute('data-category-id');
    const priceText = row.cells[5].textContent;
    // Clean US dollar format to decimal number ($1,234.56 -> 1234.56)
    const price = priceText.replace('$', '').replace(/,/g, '').trim();
    const stock = row.cells[6].textContent.replace(/[^\d]/g, '');

    document.getElementById('productName').value = name;
    document.getElementById('productDescription').value = description;
    document.getElementById('productCategory').value = category_id;
    document.getElementById('productPrice').value = price;
    document.getElementById('productStock').value = stock;
    document.getElementById('productImage').value = ''; // Clear file input
    
    document.getElementById('editProductId').value = productId;
    document.getElementById('addProductModalLabel').textContent = 'Edit Produk: ' + name;
    document.getElementById('modalAction').value = 'edit';
    document.getElementById('modalSubmitBtn').textContent = 'Simpan Perubahan';
    
    modalInstance.show();
};
function deleteProduct(productId, productName) {
    if (confirm(`Yakin ingin menghapus produk "${productName}"?`)) {
        fetch('handle_product_delete.php?id=' + productId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const row = document.getElementById(`product-row-${productId}`);
                if (row) { row.remove(); }
                showToast(`Produk "${productName}" berhasil dihapus.`, 'success');
            } else {
                showToast(`Gagal menghapus produk "${productName}": ${data.message || 'Kesalahan tidak diketahui.'}`, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Terjadi kesalahan jaringan saat menghapus produk.', 'danger');
        });
    }
}
/**
 * Filtering and Searching
 */
function filterProducts() {
    const searchTerm = document.getElementById('searchProducts').value.toLowerCase().trim();
    const categoryFilter = document.getElementById('categoryFilter').value;
    const statusFilter = document.getElementById('statusFilter').value;
    const rows = document.querySelectorAll('#productsTable tbody tr[data-product-id]');
    
    let visibleRowCount = 0;

    rows.forEach(row => {
        // Kolom Name ada di indeks 2
        const productName = row.cells[2].textContent.toLowerCase();
        const rowCategoryId = row.getAttribute('data-category-id');
        const rowStatus = row.getAttribute('data-status');
        
        const matchesSearch = productName.includes(searchTerm);
        const matchesCategory = !categoryFilter || rowCategoryId === categoryFilter;
        const matchesStatus = !statusFilter || rowStatus === statusFilter;
        
        if (matchesSearch && matchesCategory && matchesStatus) {
            row.style.display = '';
            visibleRowCount++;
        } else {
            row.style.display = 'none';
        }
    });

    // Kelola pesan "No products found."
    const noProductsRow = document.getElementById('noProductsRow');
    if (noProductsRow) {
         noProductsRow.style.display = (visibleRowCount === 0) ? '' : 'none';
    }
}
</script>
</body>
</html>