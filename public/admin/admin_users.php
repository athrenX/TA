<?php
// admin_users.php

// Pastikan sesi sudah dimulai dan user terautentikasi
session_start();
// Asumsi 'config.php' menyediakan koneksi DB dan fungsi CRUD yang aman
require_once __DIR__ . '/../includes/config.php'; 

// --- FUNGSI PHP HELPER ---

if (!function_exists('displayData')) {
    function displayData($data) {
        return $data ?? 'N/A'; // Tidak ada filter, rentan XSS
    }
}

function getRoleBadgeColor($role) {
    return strtolower($role) === 'admin' ? 'danger' : 'primary';
}

// --- AMBIL DATA PENGGUNA DARI DATABASE (Koreksi Query) ---
// Menggunakan LEFT JOIN dan subquery untuk menghitung total_orders dan total_spent
$users = getMultipleRows("
    SELECT u.*, 
        COALESCE(COUNT(DISTINCT o.id), 0) as total_orders,
        COALESCE(SUM(o.total_amount), 0) as total_spent
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id AND o.payment_status = 'paid' /* Hanya hitung jika sudah dibayar */
    GROUP BY u.id
    ORDER BY u.created_at DESC
") ?? [];

// Definisikan API URL untuk AJAX
define('USER_API_URL', 'handle_user_actions.php');

// Variabel default jika $users kosong (untuk menghindari error pada PHP array filter)
$users = $users ?? [];
$_SESSION['username'] = $_SESSION['username'] ?? 'SuperAdmin';
$_SESSION['admin_id'] = $_SESSION['admin_id'] ?? 1; // Contoh ID admin yang sedang login
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Users Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        /* --- SIDEBAR STYLES --- */
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; z-index: 100; padding-top: 4rem; box-shadow: 2px 0 5px rgba(0,0,0,0.1); }
        .sidebar .nav-link { transition: background-color 0.3s, color 0.3s; padding: 10px 15px; border-radius: 6px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color: #495057; color: white !important; }
        main { padding-top: 1rem !important; }
        @media (min-width: 768px) { main { margin-left: 16.666667%; } }

        /* --- USER MANAGEMENT CUSTOM STYLES --- */
        .user-avatar { width: 40px; height: 40px; border-radius: 50%; overflow: hidden; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .user-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .avatar-placeholder { width: 40px; height: 40px; background: #007bff; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 14px; }
        .user-info { display: flex; flex-direction: column; justify-content: center; }
        .user-info small { color: #6c757d; font-size: 12px; }
        .filters-row { display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; }
        .action-buttons { display: flex; gap: 5px; }

        /* Status Select Styling */
        .status-select { padding: 0.375rem 0.5rem; border-radius: 0.375rem; font-size: 13px; font-weight: 600; text-align: center; border: 1px solid transparent; transition: all 0.2s; -webkit-appearance: none; -moz-appearance: none; appearance: none; cursor: pointer; }
        .status-select.status-active { background-color: #d1e7dd; color: #0f5132; border-color: #badbcc; }
        .status-select.status-inactive { background-color: #fff3cd; color: #664d03; border-color: #ffecb5; }
        .status-select.status-banned { background-color: #f8d7da; color: #842029; border-color: #f5c2c7; }

        /* Modal Custom Styling */
        .modal { display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background-color: #fff; margin: auto; border-radius: 0.3rem; box-shadow: 0 0.5rem 1rem rgba(0,0,0,.5); }
        .close-modal { color: #aaa; font-size: 28px; font-weight: bold; cursor: pointer; border: none; background: transparent; padding: 0; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }

        /* Statistik Footer */
        .stats-footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; text-align: center; }
        .stat-item strong { font-size: 1.5rem; color: #0d6efd; display: block; }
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
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_orders.php"><i class="fas fa-shopping-cart me-2"></i>Orders</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white active bg-secondary" href="admin_users.php"><i class="fas fa-users me-2"></i>Users</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="admin_logs.php"><i class="fas fa-file-alt me-2"></i>Logs</a></li>
                <li class="nav-item border-top mt-4 pt-3"><a class="nav-link text-white" href="../index.php"><i class="fas fa-home me-2"></i>Back to Site</a></li>
                <li class="nav-item mt-2"><a class="nav-link text-danger" href="logout.php?redirect=../index.php" onclick="return confirm('Are you sure you want to logout?')"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
            </ul>
        </nav>

        <main class="col-md-10 ms-sm-auto px-4 py-4">
            <h1 class="mb-4 pb-2 border-bottom fw-bolder"><i class="fas fa-users me-2"></i> Users Management</h1>

            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <h3 class="mb-0 card-title fw-bold"><i class="fas fa-users me-2"></i> User List</h3>
                    <button class="btn btn-success" onclick="showModal('addUserModal')">
                        <i class="fas fa-plus me-1"></i> Add New User
                    </button>
                </div>
                <div class="card-body">
                    <div id="alertContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 1050;"></div>
                    
                    <div class="filters-row">
                        <input type="text" id="searchUsers" class="form-control" placeholder="Search by name, email, or username..." onkeyup="filterUsers()">
                        <select id="roleFilter" class="form-select" onchange="filterUsers()" style="max-width: 150px;">
                            <option value="">All Roles</option>
                            <option value="admin">Admin</option>
                            <option value="user">Customer</option> </select>
                        <select id="statusFilter" class="form-select" onchange="filterUsers()" style="max-width: 150px;">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="banned">Banned</option>
                        </select>
                    </div>

                    <?php if (!empty($users)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle" id="usersTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 50px;"></th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Username</th>
                                        <th>Role</th>
                                        <th style="width: 120px;">Status</th>
                                        <th>Orders</th>
                                        <th>Total Spent</th>
                                        <th>Joined</th>
                                        <th class="text-center" style="width: 150px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $total_all_spent = array_sum(array_column($users, 'total_spent'));
                                    $total_admin_count = 0;
                                    $total_active_count = 0;
                                    
                                    foreach ($users as $user): 
                                        $user_id = $user['id'];
                                        $user_role = $user['role'] ?? 'user';
                                        $user_status = $user['status'] ?? 'active';
                                        $is_admin = ($user_role === 'admin');
                                        
                                        if ($is_admin) $total_admin_count++;
                                        if ($user_status === 'active') $total_active_count++;
                                        
                                        $total_spent_val = $user['total_spent'] !== null ? (float)$user['total_spent'] : 0;
                                    ?>
                                        <tr id="user-row-<?php echo $user_id; ?>"
                                            data-user-id="<?php echo $user_id; ?>"
                                            data-role="<?php echo $user_role; ?>" 
                                            data-status="<?php echo $user_status; ?>">
                                            <td>
                                                <div class="user-avatar">
                                                    <?php if (!empty($user['avatar'])): ?>
                                                        <img src="../uploads/avatars/<?php echo displayData($user['avatar']); ?>" alt="Avatar">
                                                    <?php else: ?>
                                                        <div class="avatar-placeholder bg-<?php echo getRoleBadgeColor($user_role); ?>">
                                                            <?php echo strtoupper(substr(displayData($user['full_name'] ?? $user['username']), 0, 2)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="user-info">
                                                    <strong class="text-truncate" style="max-width: 150px;"><?php echo displayData($user['full_name'] ?? $user['username']); ?></strong>
                                                    <?php if (!empty($user['phone'])): ?>
                                                        <small><i class="fas fa-phone-alt"></i> <?php echo displayData($user['phone']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td><?php echo displayData($user['email']); ?></td>
                                            <td><?php echo displayData($user['username']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo getRoleBadgeColor($user_role); ?> rounded-pill">
                                                    <?php echo ucfirst($user_role); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <select onchange="updateUserStatus(this, this.value)" 
                                                        data-original-value="<?php echo $user_status; ?>"
                                                        class="status-select status-<?php echo $user_status; ?>">
                                                    <option value="active" <?php echo $user_status == 'active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="inactive" <?php echo $user_status == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                    <option value="banned" <?php echo $user_status == 'banned' ? 'selected' : ''; ?>>Banned</option>
                                                </select>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo number_format($user['total_orders']); ?></span>
                                            </td>
                                            <td>
                                                <strong class="text-success">$
                                                    <?php echo number_format($total_spent_val, 2); ?>
                                                </strong>
                                            </td>
                                            <td>
                                                <small class="text-muted"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group action-buttons" role="group">
                                                    <button onclick="viewUser(<?php echo $user_id; ?>)" 
                                                            class="btn btn-info btn-sm text-white" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button onclick="editUser(<?php echo $user_id; ?>)" 
                                                            class="btn btn-primary btn-sm" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <?php 
                                                    if ($user_id != ($_SESSION['admin_id'] ?? 0)): ?>
                                                    <button onclick="deleteUser(<?php echo $user_id; ?>, '<?php echo displayData($user['username']); ?>')" 
                                                            class="btn btn-danger btn-sm" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="stats-footer">
                            <h5 class="mb-3 text-muted">User Overview</h5>
                            <div class="stats-grid">
                                <div class="stat-item">
                                    <strong><?php echo number_format(count($users)); ?></strong>
                                    <span>Total Users</span>
                                </div>
                                <div class="stat-item">
                                    <strong><?php echo number_format($total_admin_count); ?></strong>
                                    <span>Administrators</span>
                                </div>
                                <div class="stat-item">
                                    <strong>$<?php echo number_format($total_all_spent, 2); ?></strong>
                                    <span>Total Lifetime Spent</span>
                                </div>
                                <div class="stat-item">
                                    <strong><?php echo number_format($total_active_count); ?></strong>
                                    <span>Active Accounts</span>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-users-slash" style="font-size: 48px; color: #adb5bd; margin-bottom: 15px;"></i>
                            <p class="lead text-muted">No users found in the database.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            </main>
    </div>
</div>
<div id="addUserModal" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title"><i class="fas fa-plus me-2"></i> Add New User</h3>
                <button type="button" class="btn-close" onclick="closeModal('addUserModal')" aria-label="Close"></button>
            </div>
            <form id="addUserForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_user">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group"><label class="form-label">Full Name*</label><input type="text" name="full_name" class="form-control" required></div>
                        <div class="form-group"><label class="form-label">Username*</label><input type="text" name="username" class="form-control" required></div>
                        <div class="form-group"><label class="form-label">Email*</label><input type="email" name="email" class="form-control" required></div>
                        <div class="form-group"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Password*</label><input type="password" name="password" class="form-control" required minlength="6"></div>
                        <div class="form-group"><label class="form-label">Role*</label><select name="role" class="form-select" required><option value="user">Customer</option><option value="admin">Administrator</option></select></div>
                        <div class="form-group" style="grid-column: span 2;"><label class="form-label">Address</label><textarea name="address" rows="3" class="form-control"></textarea></div>
                        <div class="form-group"><label class="form-label">Avatar</label><input type="file" name="avatar" class="form-control" accept="image/*"></div>
                        <div class="form-group"><label class="form-label">Status</label><select name="status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option><option value="banned">Banned</option></select></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addUserModal')">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save me-1"></i> Add User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="editUserModal" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title"><i class="fas fa-edit me-2"></i> Edit User</h3>
                <button type="button" class="btn-close" onclick="closeModal('editUserModal')" aria-label="Close"></button>
            </div>
            <form id="editUserForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" id="editUserId">
                <div class="modal-body" id="editUserContent">
                    <div class="text-center py-5"><i class="fas fa-spinner fa-spin me-2"></i> Loading user data...</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editUserModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-sync-alt me-1"></i> Update User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="viewUserModal" class="modal">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title"><i class="fas fa-eye me-2"></i> User Details</h3>
                <button type="button" class="btn-close" onclick="closeModal('viewUserModal')" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="viewUserContent">
                <div class="text-center py-5"><i class="fas fa-spinner fa-spin me-2"></i> Loading user details...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('viewUserModal')">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Nama file PHP yang menangani semua aksi AJAX
const USER_API_URL = '<?php echo USER_API_URL; ?>'; 

/**
 * UTILITY FUNCTIONS
 */
function showModal(modalId) {
    const modalElement = document.getElementById(modalId);
    modalElement.style.display = 'flex';
    modalElement.classList.add('show');
}

function closeModal(modalId) {
    const modalElement = document.getElementById(modalId);
    modalElement.classList.remove('show');
    setTimeout(() => {
        modalElement.style.display = 'none';
    }, 150);
}

// Menampilkan notifikasi Toast/Alert Bootstrap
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
 * CRUD ACTIONS (Menggunakan Fetch API)
 */

function viewUser(userId) {
    document.getElementById('viewUserContent').innerHTML = '<div class="text-center py-5"><i class="fas fa-spinner fa-spin me-2"></i> Loading user details...</div>';
    showModal('viewUserModal');

    fetch(`${USER_API_URL}?action=view_user&id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('viewUserContent').innerHTML = data.html;
            } else {
                document.getElementById('viewUserContent').innerHTML = `<div class="alert alert-danger">${data.message || 'Error loading user details.'}</div>`;
                showToast(data.message || 'Error loading user details.', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('viewUserContent').innerHTML = `<div class="alert alert-danger">Network error.</div>`;
            showToast('Network error during detail load.', 'danger');
        });
}

function editUser(userId) {
    document.getElementById('editUserId').value = userId;
    document.getElementById('editUserContent').innerHTML = '<div class="text-center py-5"><i class="fas fa-spinner fa-spin me-2"></i> Loading user data...</div>';
    showModal('editUserModal');
    
    fetch(`${USER_API_URL}?action=get_user&id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('editUserContent').innerHTML = data.html;
            } else {
                document.getElementById('editUserContent').innerHTML = `<div class="alert alert-danger">${data.message || 'Failed to load user data.'}</div>`;
                showToast(data.message || 'Error loading user data.', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('editUserContent').innerHTML = `<div class="alert alert-danger">Network error.</div>`;
            showToast('Network error during data load.', 'danger');
        });
}

// AJAX DELETION
function deleteUser(userId, username) {
    if (confirm(`Are you sure you want to delete user "${username}" (ID: ${userId})? This action cannot be undone and will delete associated orders.`)) {
        
        fetch(USER_API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=delete_user&user_id=${userId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const row = document.getElementById(`user-row-${userId}`);
                if (row) {
                    row.remove();
                    showToast(`User "${username}" successfully deleted.`, 'success');
                }
            } else {
                showToast(`Failed to delete user "${username}": ${data.message || 'Unknown error.'}`, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('A network error occurred while deleting the user.', 'danger');
        });
    }
}

// AJAX STATUS UPDATE
function updateUserStatus(selectElement, newStatus) {
    const userId = selectElement.closest('tr').getAttribute('data-user-id');
    const originalStatus = selectElement.getAttribute('data-original-value');

    if (confirm(`Are you sure you want to change the user status to "${newStatus}"?`)) {
        
        fetch(USER_API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=update_user_status&user_id=${userId}&status=${newStatus}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                selectElement.className = `status-select status-${newStatus}`;
                selectElement.closest('tr').setAttribute('data-status', newStatus);
                selectElement.setAttribute('data-original-value', newStatus);
                showToast('User status updated successfully.', 'success');
                filterUsers(); 
            } else {
                selectElement.value = originalStatus;
                showToast(data.message || 'Error updating user status.', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            selectElement.value = originalStatus;
            showToast('Network error during status update.', 'danger');
        });
    } else {
        selectElement.value = originalStatus;
    }
}


/**
 * FILTERING
 */
function filterUsers() {
    const searchTerm = document.getElementById('searchUsers').value.toLowerCase().trim();
    const roleFilter = document.getElementById('roleFilter').value;
    const statusFilter = document.getElementById('statusFilter').value;
    const rows = document.querySelectorAll('#usersTable tbody tr[data-user-id]');
    
    rows.forEach(row => {
        const name = row.cells[1].textContent.toLowerCase();
        const email = row.cells[2].textContent.toLowerCase();
        const username = row.cells[3].textContent.toLowerCase();
        const role = row.getAttribute('data-role');
        const status = row.getAttribute('data-status');
        
        const matchesSearch = name.includes(searchTerm) || email.includes(searchTerm) || username.includes(searchTerm);
        const matchesRole = !roleFilter || role === roleFilter;
        const matchesStatus = !statusFilter || status === statusFilter;
        
        row.style.display = (matchesSearch && matchesRole && matchesStatus) ? '' : 'none';
    });
}
</script>
</body>
</html>