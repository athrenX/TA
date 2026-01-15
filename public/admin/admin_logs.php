<?php
// admin_logs.php (Activity Logs Page)

session_start();
// --- PERBAIKAN TIME ZONE ---
// Atur zona waktu PHP agar sesuai dengan waktu server Anda (atau waktu yang Anda inginkan)
date_default_timezone_set('Asia/Jakarta'); 
// --- AKHIR PERBAIKAN TIME ZONE ---

// Asumsi 'config.php' menyediakan koneksi DB, fungsi CRUD, dan displayData()
require_once __DIR__ . '/../includes/config.php'; 

// --- FUNGSI PHP HELPER ---

if (!function_exists('displayData')) {
    function displayData($data) {
        return htmlspecialchars($data ?? 'N/A');
    }
}

if (!function_exists('getActionBadgeClass')) {
    function getActionBadgeClass($action) {
        $action = strtolower(str_replace('_', '-', $action));
        switch ($action) {
            case 'create': return 'bg-success';
            case 'update': return 'bg-primary';
            case 'delete': return 'bg-danger';
            case 'login-success': return 'bg-info text-dark';
            case 'logout': return 'bg-secondary';
            case 'login-failed': return 'bg-warning text-dark';
            default: return 'bg-light text-dark';
        }
    }
}

// --- LOGIKA PENGAMBILAN DATA LOG ---
$page = isset($_GET['log_page']) ? (int)$_GET['log_page'] : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

$logs = getMultipleRows("
    SELECT 
        al.id, al.admin_id, al.action, 
        al.target_table, al.target_id, al.ip_address, al.user_agent, al.created_at, 
        al.old_values, al.new_values, 
        u.username, u.full_name 
    FROM admin_logs al
    LEFT JOIN users u ON al.admin_id = u.id
    ORDER BY al.created_at DESC
    LIMIT $per_page OFFSET $offset
") ?? [];

// Ambil total logs untuk pagination
$total_logs = getSingleValue("SELECT COUNT(*) FROM admin_logs") ?? 0;
$total_pages = ceil($total_logs / $per_page);

// Hitung statistik ringkasan (Memastikan tanggal hari ini sudah benar)
$today_start = date('Y-m-d 00:00:00');
$today_logs_count = getSingleValue("SELECT COUNT(*) FROM admin_logs WHERE created_at >= '$today_start'") ?? 0;
$active_admin_count_db = getSingleValue("SELECT COUNT(DISTINCT admin_id) FROM admin_logs WHERE admin_id IS NOT NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)") ?? 0;

$_SESSION['username'] = $_SESSION['username'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Activity Logs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        /* Sidebar Styling */
        .sidebar { min-height: 100vh; background: #212529; color: #fff; position: fixed; z-index: 1000; }
        .sidebar .nav-link { color: #adb5bd; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { color: #fff; background: #495057; }
        .main-content { margin-left: 16.666667%; } 
        @media (max-width: 768px) { .main-content { margin-left: 0; } }

        /* Logs Specific Styling */
        .filters-row { display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; }
        .filters-row input, .filters-row select { padding: 8px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; }
        .filters-row input[type="text"] { flex: 1; min-width: 250px; }
        .logs-summary { background: #f8f9fa; border-radius: 8px; padding: 20px; margin-bottom: 20px; border: 1px solid #eee; }
        .summary-stats { display: flex; justify-content: space-around; }
        .summary-value { display: block; font-size: 24px; font-weight: bold; color: #0d6efd; }
        .summary-label { color: #6c757d; font-size: 12px; }
        .action-badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; }
        .table-badge { background: #e9ecef; padding: 2px 6px; border-radius: 3px; font-size: 11px; color: #495057; }
        .pagination-wrapper { display: flex; justify-content: space-between; align-items: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #dee2e6; }
        .page-link.active { background: #0d6efd; color: white; border-color: #0d6efd; }
        .empty-state { text-align: center; padding: 40px; color: #6c757d; }
        .admin-info small { font-size: 11px; }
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
                <li class="nav-item mb-2"><a class="nav-link" href="admin_products.php"><i class="fas fa-box me-2"></i>Products</a></li>
                <li class="nav-item mb-2"><a class="nav-link" href="admin_categories.php"><i class="fas fa-tags me-2"></i>Categories</a></li>
                <li class="nav-item mb-2"><a class="nav-link" href="admin_orders.php"><i class="fas fa-shopping-cart me-2"></i>Orders</a></li>
                <li class="nav-item mb-2"><a class="nav-link" href="admin_users.php"><i class="fas fa-users me-2"></i>Users</a></li>
                <li class="nav-item mb-2"><a class="nav-link active" href="admin_logs.php"><i class="fas fa-file-alt me-2"></i>Logs</a></li>
                <li class="nav-item mb-2 border-top mt-3 pt-3"><a class="nav-link" href="../index.php"><i class="fas fa-home me-2"></i>Back to Site</a></li>
                <li class="nav-item mt-4"><a class="nav-link text-danger" href="logout.php?redirect=../index.php" onclick="return confirm('Are you sure you want to logout?')"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
            </ul>
        </nav>
        
        <main class="col-md-10 ms-sm-auto px-4 py-4 main-content">
            <h1 class="mb-4 fw-bolder pb-2 border-bottom"><i class="fas fa-file-alt me-2"></i> Activity Logs</h1>
            
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <h3><i class="fas fa-history"></i> Log Entries</h3>
                    <div class="card-actions">
                        <button class="btn btn-warning btn-sm" onclick="clearLogs()">
                            <i class="fas fa-trash me-1"></i> Clear Old Logs
                        </button>
                        <button class="btn btn-primary btn-sm" onclick="exportLogs()">
                            <i class="fas fa-download me-1"></i> Export Logs
                        </button>
                    </div>
                </div>
                
                <div class="card-body">
                    <div class="logs-summary row g-3">
                        <div class="col-md-4">
                            <div class="summary-card shadow-sm text-primary">
                                <span class="summary-value"><?php echo number_format($total_logs); ?></span>
                                <span class="summary-label">TOTAL LOGS</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="summary-card shadow-sm text-success">
                                <span class="summary-value"><?php echo number_format($active_admin_count_db); ?></span>
                                <span class="summary-label">ACTIVE ADMINS (Last 30D)</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="summary-card shadow-sm text-info">
                                <span class="summary-value"><?php echo number_format($today_logs_count); ?></span>
                                <span class="summary-label">TODAY'S ACTIONS</span>
                            </div>
                        </div>
                    </div>

                    <div class="filters-row mb-4 row g-2">
                        <div class="col-lg-4"><input type="text" id="searchLogs" class="form-control" placeholder="Search admin, IP, or record ID..." onkeyup="filterLogs()"></div>
                        <div class="col-lg-2"><select id="actionFilter" class="form-select" onchange="filterLogs()"><option value="">All Actions</option><option value="CREATE">Create</option><option value="UPDATE">Update</option><option value="DELETE">Delete</option><option value="LOGIN_SUCCESS">Login Success</option><option value="LOGOUT">Logout</option></select></div>
                        <div class="col-lg-2"><select id="tableFilter" class="form-select" onchange="filterLogs()"><option value="">All Tables</option><option value="products">Products</option><option value="orders">Orders</option><option value="users">Users</option></select></div>
                        <div class="col-lg-2"><input type="date" id="dateFilter" class="form-control" onchange="filterLogs()"></div>
                        <div class="col-lg-2"><button class="btn btn-outline-secondary w-100" onclick="resetFilters()"><i class="fas fa-redo"></i> Reset</button></div>
                    </div>
                    
                    <?php if (!empty($logs)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0" id="logsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 150px;">Timestamp</th>
                                        <th>Admin</th>
                                        <th>Action</th>
                                        <th>Table</th>
                                        <th>Record ID</th>
                                        <th>IP Address</th>
                                        <th>Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($logs as $log): 
                                        $action_class = strtolower(str_replace('_', '-', $log['action']));
                                        $has_details = !empty($log['old_values']) || !empty($log['new_values']);
                                        
                                        // Menentukan Konten Kolom 'Details'
                                        $detail_content = '—';
                                        if (strpos($log['action'], 'LOGIN') !== false || $log['action'] === 'LOGOUT') {
                                            $detail_content = displayData(substr($log['user_agent'], 0, 30)) . '...';
                                            if ($log['old_values'] && $log['old_values'] !== 'null') {
                                                $detail_content = displayData(substr($log['old_values'], 0, 15)) . "...";
                                            }
                                        } else if ($log['action'] === 'CREATE') {
                                            $detail_content = 'Record created';
                                        }
                                    ?>
                                        <tr data-action="<?php echo strtolower($log['action']); ?>" 
                                            data-table="<?php echo $log['target_table']; ?>"
                                            data-date="<?php echo date('Y-m-d', strtotime($log['created_at'])); ?>">
                                            <td>
                                                <div class="timestamp">
                                                    <strong><?php echo date('M j, Y', strtotime($log['created_at'])); ?></strong>
                                                    <small><?php echo date('H:i:s', strtotime($log['created_at'])); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="admin-info">
                                                    <strong><?php echo displayData($log['full_name'] ?? $log['username'] ?? 'System Administrator'); ?></strong>
                                                    <small>ID: <?php echo $log['admin_id'] ?? 'N/A'; ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="action-badge <?php echo getActionBadgeClass($log['action']); ?>">
                                                    <?php echo str_replace('_', ' ', $log['action']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="table-badge">
                                                    <?php echo ucfirst($log['target_table'] ?? 'System'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <code class="text-danger"><?php echo $log['target_id'] ?? 'N/A'; ?></code>
                                            </td>
                                            <td>
                                                <code><?php echo displayData($log['ip_address']); ?></code>
                                            </td>
                                            <td>
                                                <?php if ($has_details): ?>
                                                    <button onclick="viewLogDetails(<?php echo $log['id']; ?>)" 
                                                            class="btn btn-sm btn-outline-dark" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted small"><?php echo $detail_content; ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($total_pages > 1): ?>
                            <div class="pagination-wrapper">
                                <nav>
                                    <ul class="pagination pagination-sm mb-0">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item"><a class="page-link" href="?log_page=<?php echo $page - 1; ?>">Previous</a></li>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                <a class="page-link" href="?log_page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $total_pages): ?>
                                            <li class="page-item"><a class="page-link" href="?log_page=<?php echo $page + 1; ?>">Next</a></li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                                <div class="pagination-info small text-muted">
                                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $per_page, $total_logs); ?> of <?php echo $total_logs; ?> logs
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-history" style="font-size: 48px; color: #6c757d; margin-bottom: 15px;"></i>
                            <p>No activity logs found.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <footer class="text-center py-3 mt-4 border-top">
                <small class="text-muted">&copy; 2025 ShopEasy - Your Trusted Shopping Partner</small>
            </footer>
        </main>
    </div>
</div>

<div class="modal fade" id="logDetailsModal" tabindex="-1" aria-labelledby="logDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="logDetailsModalLabel"><i class="fas fa-info-circle me-2"></i> Log Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="logDetailsContent">
                    <div class="text-center py-5"><i class="fas fa-spinner fa-spin me-2"></i> Loading details...</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// API URL (Asumsi handle_log_actions.php ada di folder admin/)
const LOG_API_URL = 'handle_log_actions.php'; 

document.addEventListener('DOMContentLoaded', function() {
    // Setup Export listener
    document.querySelector('.card-actions .btn-primary').addEventListener('click', exportLogs);
    
    // Setup Clear Logs listener
    document.querySelector('.card-actions .btn-warning').addEventListener('click', clearLogs);

    window.viewLogDetails = function(logId) {
        const logModalInstance = new bootstrap.Modal(document.getElementById('logDetailsModal'));
        document.getElementById('logDetailsContent').innerHTML = '<div class="text-center py-5"><i class="fas fa-spinner fa-spin me-2"></i> Loading details...</div>';
        logModalInstance.show();

        fetch(`${LOG_API_URL}?action=get_log_details&id=${logId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('logDetailsContent').innerHTML = formatLogDetails(data.log);
                } else {
                    document.getElementById('logDetailsContent').innerHTML = `<div class="alert alert-danger">${data.message || 'Error loading log details.'}</div>`;
                }
            })
            .catch(error => {
                console.error('Error fetching log details:', error);
                document.getElementById('logDetailsContent').innerHTML = `<div class="alert alert-danger">Network error fetching details.</div>`;
            });
    }
    
    function formatLogDetails(log) {
        // Logika untuk menampilkan old_values dan new_values (JSON)
        let changesHtml = '';
        const hasChanges = (log.old_values && log.old_values !== 'null') || (log.new_values && log.new_values !== 'null');

        if (hasChanges) {
            changesHtml += `<h6 class="mt-4">Perubahan Data</h6><div class="row">`;
            
            if (log.old_values && log.old_values !== 'null') {
                try {
                    changesHtml += `<div class="col-md-6"><strong>Data Lama:</strong><pre class="bg-light p-2 small">${JSON.stringify(JSON.parse(log.old_values), null, 2)}</pre></div>`;
                } catch {
                    changesHtml += `<div class="col-md-6"><strong>Data Lama:</strong><pre class="bg-light p-2 small">${log.old_values}</pre></div>`;
                }
            } else {
                 changesHtml += `<div class="col-md-6"><strong>Data Lama:</strong><pre class="bg-light p-2 small">N/A (Initial creation)</pre></div>`;
            }

            if (log.new_values && log.new_values !== 'null') {
                 try {
                    changesHtml += `<div class="col-md-6"><strong>Data Baru:</strong><pre class="bg-light p-2 small">${JSON.stringify(JSON.parse(log.new_values), null, 2)}</pre></div>`;
                 } catch {
                    changesHtml += `<div class="col-md-6"><strong>Data Baru:</strong><pre class="bg-light p-2 small">${log.new_values}</pre></div>`;
                 }
            } else {
                 changesHtml += `<div class="col-md-6"><strong>Data Baru:</strong><pre class="bg-light p-2 small">N/A (Deletion)</pre></div>`;
            }
            changesHtml += `</div>`;
        }

        return `
            <div class="row">
                <div class="col-md-6">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><strong>Admin/User:</strong> ${log.full_name || log.username || 'System'} (ID: ${log.admin_id || 'N/A'})</li>
                        <li class="list-group-item"><strong>Aksi:</strong> <span class="badge ${getActionBadgeClass(log.action)}">${log.action}</span></li>
                        <li class="list-group-item"><strong>Tabel:</strong> ${log.target_table} (ID: ${log.target_id || 'N/A'})</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><strong>Waktu:</strong> ${new Date(log.created_at).toLocaleString()}</li>
                        <li class="list-group-item"><strong>IP Address:</strong> ${log.ip_address}</li>
                        <li class="list-group-item"><strong>User Agent:</strong> ${log.user_agent.substring(0, 50)}...</li>
                    </ul>
                </div>
            </div>
            ${changesHtml}
        `;
    }
    
    // Setup filter reset
    window.resetFilters = function() {
        document.getElementById('searchLogs').value = '';
        document.getElementById('actionFilter').value = '';
        document.getElementById('tableFilter').value = '';
        document.getElementById('dateFilter').value = '';
        filterLogs();
    }
});

// Log management functions
function filterLogs() {
    const searchTerm = document.getElementById('searchLogs').value.toLowerCase();
    const actionFilter = document.getElementById('actionFilter').value.toLowerCase();
    const tableFilter = document.getElementById('tableFilter').value;
    const dateFilter = document.getElementById('dateFilter').value;
    const rows = document.querySelectorAll('#logsTable tbody tr');
    
    rows.forEach(row => {
        // Ambil teks dari Admin, IP, dan kolom Record ID
        const adminText = row.cells[1].textContent.toLowerCase();
        const ipText = row.cells[5].textContent.toLowerCase();
        const recordId = row.cells[4].textContent.toLowerCase();

        const action = row.getAttribute('data-action');
        const table = row.getAttribute('data-table');
        const date = row.getAttribute('data-date');
        
        const textMatch = adminText.includes(searchTerm) || ipText.includes(searchTerm) || recordId.includes(searchTerm);
        
        const matchesSearch = !searchTerm || textMatch;
        const matchesAction = !actionFilter || action === actionFilter;
        const matchesTable = !tableFilter || table === tableFilter;
        const matchesDate = !dateFilter || date === dateFilter;
        
        row.style.display = (matchesSearch && matchesAction && matchesTable && matchesDate) ? '' : 'none';
    });
}

function clearLogs() {
    if (confirm('Apakah Anda yakin ingin menghapus log yang lebih lama dari 30 hari? Aksi ini tidak dapat dibatalkan.')) {
        fetch(LOG_API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=clear_old_logs'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(`${data.deleted_count || 0} log lama telah dihapus.`);
                location.reload();
            } else {
                alert(data.message || 'Gagal menghapus log');
            }
        })
        .catch(error => {
            console.error('Error clearing logs:', error);
            alert('Gagal menghapus log (Kesalahan Jaringan).');
        });
    }
}

function exportLogs() {
    const filters = {
        search: document.getElementById('searchLogs').value,
        action: document.getElementById('actionFilter').value,
        table: document.getElementById('tableFilter').value,
        date: document.getElementById('dateFilter').value
    };
    
    const params = new URLSearchParams({
        action: 'export_logs',
        ...Object.fromEntries(Object.entries(filters).filter(([_, value]) => value))
    });
    
    window.open(`${LOG_API_URL}?${params.toString()}`, '_blank');
}
</script>
</body>
</html>