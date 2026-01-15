<?php
/**
 * ULTRA-FAST SQLMap Configuration
 * Maximum performance - Zero timeout tolerance
 */

// REMOVE ALL TIMEOUTS COMPLETELY
ini_set('max_execution_time', 0);        // UNLIMITED execution time
ini_set('max_input_time', 0);            // UNLIMITED input time  
ini_set('default_socket_timeout', 0);    // UNLIMITED socket time
ini_set('memory_limit', '2G');           // 2GB memory for heavy operations
set_time_limit(0);                       // PHP function to remove limits

// Disable output buffering untuk response cepat
ini_set('output_buffering', 0);
ini_set('implicit_flush', 1);

// EXTREME database connection optimization
ini_set('mysqli.default_socket_timeout', 0);     // No MySQL timeout
ini_set('mysqli.reconnect', 1);                  // Auto reconnect
ini_set('mysqli.connect_timeout', 1);            // Fast initial connection
ini_set('pdo_mysql.connect_timeout', 1);         // PDO fast connect

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Prevent session issues
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Fast response headers
header('Connection: keep-alive');
header('Keep-Alive: timeout=600, max=1000');

// Log configuration
error_log("SQLMap Optimized Config Loaded - Max execution: " . ini_get('max_execution_time') . "s");

echo "<!-- SQLMap Optimized Mode Active -->\n";
echo "<!-- Execution Time: " . ini_get('max_execution_time') . "s -->\n";
echo "<!-- Memory Limit: " . ini_get('memory_limit') . " -->\n";
echo "<!-- Socket Timeout: " . ini_get('default_socket_timeout') . "s -->\n";
?>