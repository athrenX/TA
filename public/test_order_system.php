<?php
require_once 'includes/config.php';

echo "=== Database Connection Test ===\n";
echo "Database available: " . ($database_available ? 'Yes' : 'No') . "\n";

if ($database_available && $conn) {
    // Test orders table
    $result = $conn->query('SELECT COUNT(*) as count FROM orders');
    if ($result) {
        $row = $result->fetch_assoc();
        echo "Total orders: " . $row['count'] . "\n";
    } else {
        echo "Orders query failed: " . $conn->error . "\n";
    }

    // Test order_items table
    $result = $conn->query('SELECT COUNT(*) as count FROM order_items');
    if ($result) {
        $row = $result->fetch_assoc();
        echo "Total order items: " . $row['count'] . "\n";
    } else {
        echo "Order items query failed: " . $conn->error . "\n";
    }

    // Check if order_id=54 exists
    $result = $conn->query('SELECT id, user_id, status FROM orders WHERE id = 54');
    if ($result && $result->num_rows > 0) {
        $order = $result->fetch_assoc();
        echo "Order 54 exists: User ID: " . $order['user_id'] . ", Status: " . $order['status'] . "\n";
    } else {
        echo "Order 54 does not exist or query failed\n";
    }
} else {
    echo "Database connection not available\n";
}

echo "\n=== Session Test ===\n";
session_start();
echo "Session started: " . (session_status() == PHP_SESSION_ACTIVE ? 'Yes' : 'No') . "\n";
echo "User logged in: " . (isset($_SESSION['user_id']) ? 'Yes (ID: ' . $_SESSION['user_id'] . ')' : 'No') . "\n";
?>
