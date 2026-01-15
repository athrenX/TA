<?php
// handle_product_add.php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    $price = $_POST['price'] ?? 0;
    $stock = $_POST['stock'] ?? 0;
    $image = '';

    // Upload gambar jika ada
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $targetDir = __DIR__ . '/../uploads/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        $filename = uniqid() . '_' . basename($_FILES['image']['name']);
        $targetFile = $targetDir . $filename;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
            $image = $filename;
        }
    }

    // Query tambah produk
    $query = "INSERT INTO products (name, description, category_id, price, stock, image) VALUES (
        '$name',
        '$description',
        '$category_id',
        '$price',
        '$stock',
        '$image'
    )";
    $result = executeQuery($query);
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Produk berhasil ditambah!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menambah produk.']);
    }
    exit;
}
// Jika bukan POST
echo json_encode(['success' => false, 'message' => 'Metode tidak valid.']);
exit;
