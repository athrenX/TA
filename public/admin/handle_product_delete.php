<?php
// handle_product_delete.php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $id = $_GET['id'];
    $query = "DELETE FROM products WHERE id='$id'";
    $result = executeQuery($query);
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Produk berhasil dihapus!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus produk.']);
    }
    exit;
}
// Jika bukan GET
echo json_encode(['success' => false, 'message' => 'Metode tidak valid.']);
exit;
