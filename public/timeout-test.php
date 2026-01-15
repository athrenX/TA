<?php
// Test timeout configuration
require_once 'includes/config.php';

echo "<h2>🚀 PHP Timeout Configuration Test</h2>";
echo "<p><strong>Current Settings:</strong></p>";
echo "<ul>";
echo "<li>Max Execution Time: " . ini_get('max_execution_time') . " seconds</li>";
echo "<li>Default Socket Timeout: " . ini_get('default_socket_timeout') . " seconds</li>";  
echo "<li>Memory Limit: " . ini_get('memory_limit') . "</li>";
echo "<li>Max Input Time: " . ini_get('max_input_time') . " seconds</li>";
echo "</ul>";

echo "<p><strong>User Agent:</strong> " . ($_SERVER['HTTP_USER_AGENT'] ?? 'Not set') . "</p>";

if (isset($_GET['test_delay'])) {
    $delay = (int)$_GET['test_delay'];
    echo "<p>🔄 Testing delay of {$delay} seconds...</p>";
    echo "<p>Start time: " . date('Y-m-d H:i:s') . "</p>";
    sleep($delay);
    echo "<p>End time: " . date('Y-m-d H:i:s') . "</p>";
    echo "<p>✅ Delay test completed successfully!</p>";
}

echo '<br><a href="?test_delay=60">Test 60 second delay</a> | ';
echo '<a href="?test_delay=120">Test 120 second delay</a> | ';
echo '<a href="?sqlmap_mode=1&test_delay=180">Test 180 second delay (SQLMap mode)</a>';
?>