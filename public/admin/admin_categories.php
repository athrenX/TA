<?php
// admin_categories.php - Modern Admin Categories Page
require_once '../includes/config.php';
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}
$categories = getMultipleRows("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active' GROUP BY c.id ORDER BY c.name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Categories - ShopEasy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 250px;
            background-color: #212529;
            color: white;
            z-index: 1000;
            transform: translateX(-100%);
            transition: transform 0.3s ease;
        }
        .sidebar.show {
            transform: translateX(0);
        }
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 999;
            display: none;
        }
        .sidebar-overlay.show {
            display: block;
        }
        .main-content {
            margin-left: 0;
            transition: margin-left 0.3s ease;
        }
        @media (min-width: 768px) {
            .sidebar {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 250px;
            }
        }
        .table-responsive {
            border-radius: 0.375rem;
            overflow: hidden;
        }
    </style>
</head>
<body class="bg-light">
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="p-3">
            <div class="sidebar-header mb-4">
                <button class="btn btn-link text-white p-0 mb-3 d-md-none" onclick="toggleSidebar()">
                    <i class="fas fa-times fa-lg"></i>
                </button>
                <h2 class="mb-0"><i class="fas fa-user-shield"></i> Admin Panel</h2>
                <span class="small">Welcome, <?php echo $_SESSION['username'] ?? 'Admin'; ?>!</span>
            </div>
            <ul class="nav flex-column sidebar-menu">
                <li class="nav-item mb-2"><a class="nav-link text-white" href="professional.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_products.php"><i class="fas fa-box me-2"></i> Products</a></li>
                <li class="nav-item mb-2"><a class="nav-link active text-white" href="admin_categories.php"><i class="fas fa-list me-2"></i> Categories</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_orders.php"><i class="fas fa-shopping-cart me-2"></i> Orders</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_users.php"><i class="fas fa-users me-2"></i> Users</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_logs.php"><i class="fas fa-file-alt me-2"></i> Logs</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="../index.php"><i class="fas fa-home me-2"></i> Back to Site</a></li>
                <li class="nav-item mt-3"><a class="nav-link text-danger" href="logout.php?redirect=../index.php" onclick="return confirm('Are you sure you want to logout?')"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Navbar for Mobile -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom d-md-none">
            <div class="container-fluid">
                <button class="btn btn-outline-secondary" type="button" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <span class="navbar-brand mb-0 h1 ms-2">Admin Categories</span>
            </div>
        </nav>

        <div class="container-fluid py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="mb-0 fw-bold"><i class="fas fa-list"></i> Categories</h1>
                <div class="d-none d-md-block">
                    <small class="text-muted">Manage product categories</small>
                </div>
            </div>

            <div class="card mb-4 shadow-sm border-0">
                <div class="card-header bg-primary text-white fw-bold d-flex align-items-center">
                    <i class="fas fa-list me-2"></i>
                    <span>Category List</span>
                    <span class="badge bg-light text-primary ms-auto"><?php echo count($categories); ?> categories</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4"><i class="fas fa-tag me-2"></i>Name</th>
                                    <th><i class="fas fa-align-left me-2"></i>Description</th>
                                    <th class="text-center"><i class="fas fa-boxes me-2"></i>Products</th>
                                    <th class="text-center"><i class="fas fa-cogs me-2"></i>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($categories)): ?>
                                    <?php foreach ($categories as $category): ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold"><?php echo displayData($category['name']); ?></td>
                                        <td><?php echo displayData($category['description']); ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-info"><?php echo $category['product_count']; ?> products</span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <a href="admin_products.php?category=<?php echo $category['id']; ?>" class="btn btn-info btn-sm" title="View Products">
                                                    <i class="fas fa-eye"></i>
                                                    <span class="d-none d-sm-inline ms-1">View</span>
                                                </a>
                                                <a href="edit_category.php?id=<?php echo $category['id']; ?>" class="btn btn-warning btn-sm" title="Edit Category">
                                                    <i class="fas fa-edit"></i>
                                                    <span class="d-none d-sm-inline ms-1">Edit</span>
                                                </a>
                                                <a href="delete_category.php?id=<?php echo $category['id']; ?>" class="btn btn-danger btn-sm" title="Delete Category" onclick="return confirm('Delete this category?')">
                                                    <i class="fas fa-trash"></i>
                                                    <span class="d-none d-sm-inline ms-1">Delete</span>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5">
                                            <div class="text-muted">
                                                <i class="fas fa-inbox fa-3x mb-3"></i>
                                                <h5>No Categories Found</h5>
                                                <p>Start by adding your first product category.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');

            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const toggleBtn = event.target.closest('button[onclick="toggleSidebar()"]');

            if (!sidebar.contains(event.target) && !toggleBtn && window.innerWidth < 768) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            }
        });

        // Handle window resize
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');

            if (window.innerWidth >= 768) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            }
        });
    </script>
</body>
</html>
