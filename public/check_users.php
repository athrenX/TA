<?php
include 'includes/config.php';

if ($conn) {
    $result = $conn->query('SELECT id, username, email FROM users LIMIT 5');
    echo "Users in database:\n";
    while ($row = $result->fetch_assoc()) {
        echo $row['id'] . ': ' . $row['username'] . ' (' . $row['email'] . ")\n";
    }
    $conn->close();
}
?>
