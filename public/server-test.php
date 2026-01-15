<?php
echo "<h1>PHP Server Test</h1>";
echo "<p>Server working correctly!</p>";
echo "<p>Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
echo "<p>Script Name: " . $_SERVER['SCRIPT_NAME'] . "</p>";
echo "<p>Request URI: " . $_SERVER['REQUEST_URI'] . "</p>";
echo "<hr>";
?>
<a href="index.php">Go to Index</a> | <a href="test.php">Test Page</a>