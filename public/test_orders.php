<?php
require_once 'includes/config.php';
$orders = getMultipleRows('SELECT id, order_number, status, payment_status FROM orders LIMIT 5');
echo 'Available orders for testing:' . PHP_EOL;
foreach ($orders as $order) {
    echo 'ID: ' . $order['id'] . ', Order: ' . $order['order_number'] . ', Status: ' . $order['status'] . ', Payment: ' . $order['payment_status'] . PHP_EOL;
}
?>
