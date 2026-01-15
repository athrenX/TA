<?php
/**
 * XSS Vulnerability Test Script
 */
$page_title = "XSS Test";
require_once 'includes/config.php';

echo "<h2>🔍 XSS (Cross-Site Scripting) Vulnerability Test</h2>";

// Test 1: Reflected XSS in GET parameter
echo "<h3>Test 1: Reflected XSS</h3>";
$search_query = $_GET['search'] ?? '';

echo "<div style='background: #f8f9fa; padding: 10px; border: 1px solid #ddd; margin: 10px 0;'>";
echo "<strong>Search Query:</strong> " . $search_query . "<br>"; // VULNERABLE: No escaping!
echo "<strong>URL:</strong> <code>" . htmlspecialchars($_SERVER['REQUEST_URI']) . "</code><br>";

if ($search_query) {
    if (strpos($search_query, '<script>') !== false) {
        echo "<br><strong style='color: red;'>🚨 XSS VULNERABILITY DETECTED!</strong><br>";
        echo "Script tags found in input and not filtered!<br>";
    }
}
echo "</div>";

// Test form for XSS testing
echo "<h3>XSS Test Form</h3>";
echo "<form method='GET'>";
echo "<input type='text' name='search' placeholder='Enter XSS payload here...' style='width: 400px; padding: 5px;'>";
echo "<input type='submit' value='Test XSS'>";
echo "</form>";

echo "<h4>Sample XSS Payloads to Test:</h4>";
echo "<div style='background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
echo "<code>&lt;script&gt;alert('XSS Test')&lt;/script&gt;</code><br>";
echo "<code>&lt;img src=x onerror=alert('XSS')&gt;</code><br>";
echo "<code>&lt;svg onload=alert('XSS')&gt;</code><br>";
echo "<code>javascript:alert('XSS')</code><br>";
echo "</div>";

// Test 2: Stored XSS simulation
echo "<h3>Test 2: Stored XSS Simulation</h3>";
if ($_POST && isset($_POST['comment'])) {
    $comment = $_POST['comment']; // VULNERABLE: No sanitization
    
    echo "<div style='background: #f0f8ff; padding: 10px; border: 1px solid #add8e6; margin: 10px 0;'>";
    echo "<strong>Your comment:</strong><br>";
    echo $comment; // VULNERABLE: Direct output without escaping!
    echo "</div>";
    
    if (strpos($comment, '<script>') !== false || strpos($comment, 'onerror=') !== false) {
        echo "<strong style='color: red;'>🚨 STORED XSS VULNERABILITY CONFIRMED!</strong><br>";
    }
}

echo "<form method='POST'>";
echo "<textarea name='comment' placeholder='Enter comment (test stored XSS here)...' style='width: 400px; height: 100px;'></textarea><br>";
echo "<input type='submit' value='Post Comment'>";
echo "</form>";

// Test 3: DOM XSS
echo "<h3>Test 3: DOM-based XSS</h3>";
echo "<div style='background: #f8f9fa; padding: 10px; border: 1px solid #ddd; margin: 10px 0;'>";
echo "<input type='text' id='domTest' placeholder='Enter text...' onkeyup='updateDiv()'>";
echo "<div id='output' style='margin-top: 10px; padding: 5px; background: #e9ecef;'></div>";
echo "</div>";

echo "<script>";
echo "function updateDiv() {";
echo "  var input = document.getElementById('domTest').value;";
echo "  document.getElementById('output').innerHTML = 'You typed: ' + input;"; // VULNERABLE: No escaping
echo "}";
echo "</script>";

// Display current debug info if debug mode
if (isset($_GET['debug'])) {
    echo "<h3>🚨 Debug Information Disclosure</h3>";
    echo "<div style='background: #ffe6e6; padding: 10px; border: 1px solid #ff0000; margin: 10px 0;'>";
    echo "<strong>SENSITIVE DEBUG INFO EXPOSED:</strong><br>";
    echo "GET params: ";
    print_r($_GET);
    echo "<br>POST params: ";
    print_r($_POST);
    echo "<br>SERVER info: ";
    print_r($_SERVER);
    echo "</div>";
}

echo "<h3>📊 XSS Vulnerability Summary</h3>";
echo "<ul>";
echo "<li>✅ <strong>Reflected XSS:</strong> GET parameter 'search' tidak di-escape</li>";
echo "<li>✅ <strong>Stored XSS:</strong> Comment form tidak memfilter input</li>";
echo "<li>✅ <strong>DOM XSS:</strong> JavaScript innerHTML vulnerable</li>";
echo "<li>✅ <strong>Debug Mode:</strong> Information disclosure via ?debug=1</li>";
echo "</ul>";

echo "<p><strong style='color: red; font-size: 18px;'>KESIMPULAN: WEBSITE RENTAN TERHADAP XSS ATTACKS! ✅</strong></p>";

echo "<br><h4>Quick Tests:</h4>";
echo "<a href='?search=<script>alert(\"Reflected XSS\")</script>'>🔗 Test Reflected XSS</a><br>";
echo "<a href='?debug=1'>🔗 Test Information Disclosure</a><br>";
echo "<a href='sql-injection-test.php'>🔗 Back to SQL Injection Test</a><br>";
echo "<a href='vulnerability-report.html'>📋 Full Vulnerability Report</a>";
?>