<?php
session_start();
require_once '../includes/config.php';
// Ensure $conn is a valid mysqli connection
if (!isset($conn) || !$conn instanceof mysqli) {
    $conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit;
    }
}

// Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';
$response = ['success' => false, 'message' => 'Invalid action'];

// Functions already available from config.php

switch ($action) {
    case 'get_product':
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $product = getSingleRow("SELECT * FROM products WHERE id = $id");
            if ($product) {
                $categories = getMultipleRows("SELECT * FROM categories ORDER BY name");
                
                $html = '
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Product Name*</label>
                            <input type="text" name="name" value="'.displayData($product['name']).'" required>
                        </div>
                        <div class="form-group">
                            <label>SKU*</label>
                            <input type="text" name="sku" value="'.displayData($product['sku']).'" required>
                        </div>
                        <div class="form-group">
                            <label>Category*</label>
                            <select name="category_id" required>
                                <option value="">Select Category</option>';
                
                foreach ($categories as $cat) {
                    $selected = $cat['id'] == $product['category_id'] ? 'selected' : '';
                    $html .= '<option value="'.$cat['id'].'" '.$selected.'>'.displayData($cat['name']).'</option>';
                }
                
                $html .= '
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Price*</label>
                            <input type="number" name="price" step="0.01" value="'.$product['price'].'" required>
                        </div>
                        <div class="form-group">
                            <label>Stock Quantity*</label>
                            <input type="number" name="stock_quantity" value="'.$product['stock_quantity'].'" required>
                        </div>
                        <div class="form-group">
                            <label>Stock Alert Level</label>
                            <input type="number" name="stock_alert" value="'.$product['stock_alert'].'" min="0">
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Description</label>
                            <textarea name="description" rows="4">'.displayData($product['description']).'</textarea>
                        </div>
                        <div class="form-group">
                            <label>Product Image</label>
                            <input type="file" name="image" accept="image/*">
                            '.(isset($product['image']) && $product['image'] ? '<p>Current: '.$product['image'].'</p>' : '').'
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="active" '.($product['status'] == 'active' ? 'selected' : '').'>Active</option>
                                <option value="inactive" '.($product['status'] == 'inactive' ? 'selected' : '').'>Inactive</option>
                            </select>
                        </div>
                    </div>';
                
                $response = ['success' => true, 'html' => $html];
            }
        }
        break;

    case 'view_product':
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $product = getSingleRow("
                SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.id = $id
            ");
            
            if ($product) {
                $html = '
                    <div class="product-details">
                        <div class="detail-row">
                            <div class="detail-label">Name:</div>
                            <div class="detail-value">'.displayData($product['name']).'</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">SKU:</div>
                            <div class="detail-value">'.displayData($product['sku']).'</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Category:</div>
                            <div class="detail-value">'.displayData($product['category_name']).'</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Price:</div>
                            <div class="detail-value">$'.number_format($product['price'], 2).'</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Stock:</div>
                            <div class="detail-value">'.$product['stock_quantity'].' units</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Status:</div>
                            <div class="detail-value"><span class="badge badge-'.($product['status'] == 'active' ? 'success' : 'secondary').'">'.ucfirst($product['status']).'</span></div>
                        </div>';
                
                if ($product['description']) {
                    $html .= '
                        <div class="detail-row">
                            <div class="detail-label">Description:</div>
                            <div class="detail-value">'.displayData($product['description']).'</div>
                        </div>';
                }
                
                if (isset($product['image']) && $product['image']) {
                    $html .= '
                        <div class="detail-row">
                            <div class="detail-label">Image:</div>
                            <div class="detail-value">
                                <img src="../uploads/'.$product['image'].'" alt="Product" style="max-width: 200px; border-radius: 6px;">
                            </div>
                        </div>';
                }
                
                $html .= '</div>
                    <style>
                        .product-details { padding: 0; }
                        .detail-row { display: flex; margin-bottom: 15px; }
                        .detail-label { font-weight: bold; width: 120px; color: #333; }
                        .detail-value { flex: 1; }
                    </style>';
                
                $response = ['success' => true, 'html' => $html];
            }
        }
        break;

    case 'add_product':
        if ($_POST) {
            $name = $_POST['name'] ?? '';
            $sku = $_POST['sku'] ?? '';
            $category_id = (int)($_POST['category_id'] ?? 0);
            $price = (float)($_POST['price'] ?? 0);
            $stock_quantity = (int)($_POST['stock_quantity'] ?? 0);
            $stock_alert = (int)($_POST['stock_alert'] ?? 10);
            $description = $_POST['description'] ?? '';
            $status = $_POST['status'] ?? 'active';
            
            // Handle image upload
            $image = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $upload_dir = '../uploads/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = uniqid('product_') . '.' . $file_extension;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
                    $image = $filename;
                }
            }
            
            $stmt = mysqli_prepare($conn, "
                INSERT INTO products (name, category_id, price, stock, description, image, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'sidisss', 
                    $name, $category_id, $price, $stock_quantity, $description, $image, $status
                );
                
                if (mysqli_stmt_execute($stmt)) {
                    $product_id = mysqli_insert_id($conn);
                    logAdminActivity('CREATE', 'products', $product_id, "Added new product: $name");
                    $response = ['success' => true, 'message' => 'Product added successfully'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to add product'];
                }
                mysqli_stmt_close($stmt);
            }
        }
        break;

    case 'update_product':
        if ($_POST) {
            $product_id = (int)($_POST['product_id'] ?? 0);
            $name = $_POST['name'] ?? '';
            $sku = $_POST['sku'] ?? '';
            $category_id = (int)($_POST['category_id'] ?? 0);
            $price = (float)($_POST['price'] ?? 0);
            $stock_quantity = (int)($_POST['stock_quantity'] ?? 0);
            $stock_alert = (int)($_POST['stock_alert'] ?? 10);
            $description = $_POST['description'] ?? '';
            $status = $_POST['status'] ?? 'active';
            
            if ($product_id > 0) {
                $old_product = getSingleRow("SELECT * FROM products WHERE id = $product_id");
                
                // Handle image upload
                $image = $old_product['image'] ?? '';
                if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $upload_dir = '../uploads/';
                    $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $filename = uniqid('product_') . '.' . $file_extension;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
                        // Delete old image
                        if ($image && file_exists($upload_dir . $image)) {
                            unlink($upload_dir . $image);
                        }
                        $image = $filename;
                    }
                }
                
                $stmt = mysqli_prepare($conn, "
                    UPDATE products 
                    SET name=?, category_id=?, price=?, stock=?, description=?, image=?, status=?
                    WHERE id=?
                ");
                
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'sidisssi', 
                        $name, $category_id, $price, $stock_quantity, $description, $image, $status, $product_id
                    );
                    
                    if (mysqli_stmt_execute($stmt)) {
                        logAdminActivity('UPDATE', 'products', $product_id, "Updated product: $name", $old_product, $_POST);
                        $response = ['success' => true, 'message' => 'Product updated successfully'];
                    } else {
                        $response = ['success' => false, 'message' => 'Failed to update product'];
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
        break;

    case 'delete_product':
        if ($_POST) {
            $product_id = (int)($_POST['product_id'] ?? 0);
            if ($product_id > 0) {
                $product = getSingleRow("SELECT * FROM products WHERE id = $product_id");
                
                if ($product) {
                    $stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'i', $product_id);
                        if (mysqli_stmt_execute($stmt)) {
                            // Delete image file
                            if (isset($product['image']) && $product['image'] && file_exists('../uploads/' . $product['image'])) {
                                unlink('../uploads/' . $product['image']);
                            }
                            
                            logAdminActivity('DELETE', 'products', $product_id, "Deleted product: " . $product['name'], $product);
                            $response = ['success' => true, 'message' => 'Product deleted successfully'];
                        } else {
                            $response = ['success' => false, 'message' => 'Failed to delete product'];
                        }
                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
        break;

    case 'get_order_details':
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $order = getSingleRow("
                SELECT o.*, u.full_name, u.username, u.email, u.phone, u.address
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                WHERE o.id = $id
            ");
            
            if ($order) {
                $order_items = getMultipleRows("
                    SELECT oi.*, p.name as product_name, p.image
                    FROM order_items oi
                    LEFT JOIN products p ON oi.product_id = p.id
                    WHERE oi.order_id = $id
                ");
                
                $html = '
                    <div class="order-details">
                        <div class="order-info">
                            <h4>Order Information</h4>
                            <div class="info-grid">
                                <div><strong>Order Number:</strong> '.displayData($order['order_number']).'</div>
                                <div><strong>Status:</strong> <span class="badge badge-primary">'.ucfirst($order['status']).'</span></div>
                                <div><strong>Payment Status:</strong> <span class="badge badge-success">'.ucfirst($order['payment_status']).'</span></div>
                                <div><strong>Total Amount:</strong> $'.number_format($order['total_amount'], 2).'</div>
                                <div><strong>Order Date:</strong> '.date('M j, Y H:i', strtotime($order['created_at'])).'</div>
                            </div>
                        </div>
                        
                        <div class="customer-info">
                            <h4>Customer Information</h4>
                            <div class="info-grid">
                                <div><strong>Name:</strong> '.displayData($order['full_name'] ?? $order['username']).'</div>
                                <div><strong>Email:</strong> '.displayData($order['email']).'</div>
                                <div><strong>Phone:</strong> '.displayData($order['phone'] ?? 'Not provided').'</div>
                                <div><strong>Address:</strong> '.displayData($order['address'] ?? 'Not provided').'</div>
                            </div>
                        </div>
                        
                        <div class="order-items">
                            <h4>Order Items</h4>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Quantity</th>
                                        <th>Unit Price</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>';
                
                foreach ($order_items as $item) {
                    $html .= '
                        <tr>
                            <td>'.displayData($item['product_name']).'</td>
                            <td>'.$item['quantity'].'</td>
                            <td>$'.number_format($item['price'], 2).'</td>
                            <td>$'.number_format($item['quantity'] * $item['price'], 2).'</td>
                        </tr>';
                }
                
                $html .= '
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <style>
                        .order-details > div { margin-bottom: 30px; }
                        .order-details h4 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
                        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px; }
                        .order-items table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                        .order-items th, .order-items td { padding: 12px; border: 1px solid #ddd; text-align: left; }
                        .order-items th { background: #f8f9fa; }
                    </style>';
                
                $response = ['success' => true, 'html' => $html];
            }
        }
        break;

    default:
        $response = ['success' => false, 'message' => 'Invalid action: ' . $action];
        break;
}

echo json_encode($response);
?>
