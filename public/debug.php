<?php
echo "Testing config.php include...<br>";
try {
    require_once 'includes/config.php';
    echo "Config loaded successfully!<br>";
    echo "Database available: " . ($database_available ? "Yes" : "No") . "<br>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>