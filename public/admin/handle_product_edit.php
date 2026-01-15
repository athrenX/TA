<?php
// handle_product_edit.php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['product_id'] ?? '';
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

    // Query edit produk
    $query = "UPDATE products SET 
        name='$name',
        description='$description',
        category_id='$category_id',
        price='$price',
        stock='$stock'";
    if ($image) {
        $query .= ", image='$image'";
    }
    $query .= " WHERE id='$id'";
    $result = executeQuery($query);
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Produk berhasil diupdate!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal mengupdate produk.']);
    }
    exit;
}
// Jika bukan POST
echo json_encode(['success' => false, 'message' => 'Metode tidak valid.']);
exit;
