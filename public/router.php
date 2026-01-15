<?php
// Router for PHP built-in server
// Handle requests to root and redirect properly

$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$requestUri = urldecode($requestUri);

// Remove query parameters and fragments
$requestUri = strtok($requestUri, '?');

// If requesting root, serve index.php
if ($requestUri === '/') {
    require_once 'index.php';
    return true;
}

// If file exists, serve it
if (file_exists(__DIR__ . $requestUri)) {
    return false; // Let PHP serve the file
}

// For other requests, check if PHP file exists
$phpFile = __DIR__ . $requestUri . '.php';
if (file_exists($phpFile)) {
    require_once $phpFile;
    return true;
}

// If nothing matches, serve index.php (SPA-like behavior)
require_once 'index.php';
return true;
?>