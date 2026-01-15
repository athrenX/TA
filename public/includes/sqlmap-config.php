<?php
/**
 * SQLMap Testing Configuration
 * Set extended timeout for vulnerability testing
 * FOR EDUCATIONAL/TESTING PURPOSES ONLY
 */

// Set maximum execution time to 5 minutes (300 seconds) for SQLMap testing
ini_set('max_execution_time', 300);

// Set socket timeout to 5 minutes
ini_set('default_socket_timeout', 300);

// Set memory limit to handle complex queries
ini_set('memory_limit', '512M');

// Set input time limit
ini_set('max_input_time', 300);

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('error_reporting', E_ALL);

// Disable output buffering for real-time response
ini_set('output_buffering', 0);

// Log for SQLMap testing
error_log("SQLMap Testing Configuration Loaded - Timeout set to 300 seconds");

// Display configuration info
echo "<!-- SQLMap Testing Mode Active -->\n";
echo "<!-- Max Execution Time: " . ini_get('max_execution_time') . " seconds -->\n";
echo "<!-- Socket Timeout: " . ini_get('default_socket_timeout') . " seconds -->\n";
echo "<!-- Memory Limit: " . ini_get('memory_limit') . " -->\n";
?>