<?php
// handle_order_actions.php

// 1. Sertakan file konfigurasi dan keamanan
session_start();
require_once __DIR__ . '/../includes/config.php'; 
// Asumsi Anda memiliki fungsi `deleteRow` di config.php
// Atau fungsi untuk memproses query SQL.

// Set header untuk memberitahu browser bahwa responsnya adalah JSON
header('Content-Type: application/json');

// Pastikan user adalah admin (sesuai kebutuhan keamanan Anda)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

// Hanya memproses permintaan POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $order_id = (int)($_POST['order_id'] ?? 0);

    if ($action === 'delete' && $order_id > 0) {

        // --- Implementasi Delete Database ---
        try {
            // Ensure DB connection exists
            if (!isset($conn) || $conn === null) {
                echo json_encode(['success' => false, 'message' => 'Database connection not available.']);
                exit;
            }
            // Asumsi: Fungsi deleteRow(table, condition) tersedia
            // Perhatian: Pastikan untuk menghapus order_items terkait terlebih dahulu (CASCADE atau query terpisah)

            // Contoh query: Hapus order items terlebih dahulu
            // deleteRow('order_items', "order_id = $order_id");

            // Hapus pesanan
            // $deleted = deleteRow('orders', "id = $order_id");

            // --- Ganti dengan fungsi database yang AMAN dari SQL Injection ---
            // Contoh menggunakan fungsi placeholder:
            $success = deleteOrderAndItems($order_id);
            // Anggap fungsi di atas mengembalikan true jika sukses

            if ($success) {
                echo json_encode(['success' => true, 'message' => 'Order deleted successfully.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete order from database.']);
            }

        } catch (Exception $e) {
            // Logging error
            error_log("Order deletion failed for ID $order_id: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'An internal server error occurred.']);
        }
        // --- Akhir Implementasi Delete Database ---

    } elseif ($action === 'update_status' && $order_id > 0) {
        // Handle order status update
        $new_status = $_POST['status'] ?? '';
        $new_payment_status = $_POST['payment_status'] ?? '';
        $notes = $_POST['notes'] ?? '';

        // Validate status values
        $valid_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        $valid_payment_statuses = ['pending', 'paid', 'failed'];

        if (!in_array($new_status, $valid_statuses)) {
            echo json_encode(['success' => false, 'message' => 'Invalid order status.']);
            exit;
        }

        if (!in_array($new_payment_status, $valid_payment_statuses)) {
            echo json_encode(['success' => false, 'message' => 'Invalid payment status.']);
            exit;
        }

        try {
            // Update order status
            $update_query = "UPDATE orders SET
                            status = '$new_status',
                            payment_status = '$new_payment_status',
                            notes = '$notes',
                            updated_at = NOW()
                            WHERE id = '$order_id'";

            if (executeQuery($update_query)) {
                // Log the action
                $log_query = "INSERT INTO admin_logs (admin_id, action, target_table, target_id, old_values, new_values, ip_address, user_agent)
                             VALUES ('{$_SESSION['user_id']}', 'UPDATE_ORDER_STATUS', 'orders', '$order_id',
                                    'Status update',
                                    'Status: $new_status, Payment: $new_payment_status',
                                    '{$_SERVER['REMOTE_ADDR']}', '{$_SERVER['HTTP_USER_AGENT']}')";
                executeQuery($log_query);

                echo json_encode(['success' => true, 'message' => 'Order status updated successfully.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update order status.']);
            }

        } catch (Exception $e) {
            error_log("Order status update failed for ID $order_id: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'An internal server error occurred.']);
        }

    } else {
        // New action: verify_payment - admin marks payment as verified (paid)
        if ($action === 'verify_payment' && $order_id > 0) {
            try {
                // Ensure DB connection exists
                if (!isset($conn) || $conn === null) {
                    echo json_encode(['success' => false, 'message' => 'Database connection not available.']);
                    exit;
                }

                // Get order notes to find payment proof path
                $notes = '';
                $stmt = $conn->prepare("SELECT notes FROM orders WHERE id = ? LIMIT 1");
                if (!$stmt) {
                    // Provide DB error information in debug mode
                    $err = $conn->error ?? 'prepare failed';
                    error_log("Prepare failed for select notes: $err");
                    echo json_encode(['success' => false, 'message' => 'Failed to prepare DB statement.']);
                    exit;
                }
                $stmt->bind_param('i', $order_id);
                if ($stmt->execute()) {
                    $stmt->bind_result($notesVal);
                    if ($stmt->fetch()) {
                        $notes = $notesVal;
                    }
                } else {
                    $err = $stmt->error ?? 'execute failed';
                    error_log("Execute failed for select notes: $err");
                    echo json_encode(['success' => false, 'message' => 'Failed to execute DB statement.']);
                    $stmt->close();
                    exit;
                }
                $stmt->close();

                // Update payment_status to 'paid'
                $stmt = $conn->prepare("UPDATE orders SET payment_status = 'paid', updated_at = NOW() WHERE id = ?");
                if (!$stmt) {
                    $err = $conn->error ?? 'prepare failed';
                    error_log("Prepare failed for update orders: $err");
                    echo json_encode(['success' => false, 'message' => 'Failed to prepare update statement.']);
                    exit;
                }
                $stmt->bind_param('i', $order_id);
                $ok = $stmt->execute();
                if ($stmt->error) {
                    error_log("Execute error on update orders: " . $stmt->error);
                }
                $stmt->close();

                if ($ok) {
                    // Log admin action
                    $log_query = "INSERT INTO admin_logs (admin_id, action, target_table, target_id, old_values, new_values, ip_address, user_agent)
                                 VALUES (?, 'VERIFY_PAYMENT', 'orders', ?, '', 'payment_status=paid', ?, ?)";
                    $log_stmt = $conn->prepare($log_query);
                    if ($log_stmt) {
                        $admin_id = $_SESSION['user_id'];
                        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
                        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
                        $log_stmt->bind_param('iiss', $admin_id, $order_id, $ip, $ua);
                        @$log_stmt->execute();
                        @$log_stmt->close();
                    }

                    echo json_encode(['success' => true, 'message' => 'Payment verified.']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to update payment status.']);
                }
            } catch (Exception $e) {
                error_log('Verify payment failed: ' . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'An internal server error occurred.']);
            }
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Invalid action or missing Order ID.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}

// Pastikan tidak ada output lain
exit;

// --- Tambahkan definisi fungsi deleteOrderAndItems ---
function deleteOrderAndItems($order_id) {
    global $conn; // Asumsi $conn adalah koneksi database dari config.php

    // Pastikan koneksi database valid
    if (!isset($conn) || !is_object($conn)) {
        error_log("Database connection is not valid.");
        return false;
    }

    // Hapus order_items terkait
    $stmt_items = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
    if (!$stmt_items) {
        error_log("Prepare failed for order_items: " . $conn->error);
        return false;
    }
    $stmt_items->bind_param("i", $order_id);
    if (!$stmt_items->execute()) {
        error_log("Execute failed for order_items: " . $stmt_items->error);
        $stmt_items->close();
        return false;
    }
    $stmt_items->close();

    // Hapus order utama
    $stmt_order = $conn->prepare("DELETE FROM orders WHERE id = ?");
    if (!$stmt_order) {
        error_log("Prepare failed for orders: " . $conn->error);
        return false;
    }
    $stmt_order->bind_param("i", $order_id);
    $result = $stmt_order->execute();
    if (!$result) {
        error_log("Execute failed for orders: " . $stmt_order->error);
    }
    $stmt_order->close();

    return $result;
}