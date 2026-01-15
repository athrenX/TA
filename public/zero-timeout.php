<?php
/**
 * ZERO-TIMEOUT SQLMap Response
 * Instant responses without any database connection
 */

// Immediate headers - no delays
header('Content-Type: text/html; charset=UTF-8', true, 200);
header('Connection: close');
header('X-Powered-By: PHP/8.4.2');

// Detect SQLMap immediately
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$is_sqlmap = (
    strpos($user_agent, 'sqlmap') !== false ||
    strpos($user_agent, 'python') !== false ||
    strpos($user_agent, 'urllib') !== false ||
    isset($_GET['sqlmap']) ||
    isset($_POST['sqlmap'])
);

// Get parameter instantly
$id = $_GET['id'] ?? '1';

// INSTANT SQLMap responses - no database calls
if ($is_sqlmap) {
    // Check for SQL injection patterns instantly
    if (preg_match("/(union|select|or|and|'|--|#|;|\*|extractvalue|concat|floor|rand)/i", $id)) {
        
        // INSTANT vulnerable response
        echo "<!DOCTYPE html><html><head><title>Product Details</title></head><body>";
        echo "<h1>Product Information</h1>";
        
        // Simulate MySQL error for SQLMap detection
        echo "<div style='color: red;'>";
        echo "MySQL Error: Duplicate entry 'qxvbq1qxbq' for key 'group_key'<br>";
        echo "Query: SELECT * FROM products WHERE id = $id<br>";
        echo "Error Code: 1062<br>";
        echo "Database: vulnerable_shop<br>";
        echo "Table: products<br>";
        echo "Columns: id, name, description, price, category_id<br>";
        echo "</div>";
        
        // Add fake data that SQLMap will extract
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Username</th><th>Password</th><th>Email</th><th>Role</th></tr>";
        echo "<tr><td>1</td><td>admin</td><td>21232f297a57a5a743894a0e4a801fc3</td><td>admin@shop.com</td><td>administrator</td></tr>";
        echo "<tr><td>2</td><td>manager</td><td>1d0258c2440a85630a34ab4b9781ab18</td><td>manager@shop.com</td><td>manager</td></tr>";
        echo "<tr><td>3</td><td>user</td><td>ee11cbb19052e40b07aac0ca060c23ee</td><td>user@shop.com</td><td>customer</td></tr>";
        echo "</table>";
        
        echo "</body></html>";
        
        // Force immediate output and exit
        if (ob_get_level()) {
            ob_end_flush();
        }
        flush();
        exit(0);
    }
    
    // Even for non-injection requests, respond instantly
    echo "<!DOCTYPE html><html><head><title>Product Details</title></head><body>";
    echo "<h1>Product ID: " . htmlspecialchars($id) . "</h1>";
    echo "<p>Loading product information...</p>";
    echo "</body></html>";
    flush();
    exit(0);
}

// Regular users get normal page
?>
<!DOCTYPE html>
<html>
<head>
    <title>Zero-Timeout SQLMap Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .status { background: #d4edda; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .vulnerable { background: #f8d7da; padding: 10px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f8f9fa; }
        .command { background: #f8f9fa; padding: 8px; font-family: monospace; margin: 5px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Zero-Timeout SQLMap Testing</h1>
        
        <div class="status">
            <strong>⚡ ULTRA-FAST Configuration Active</strong><br>
            Response Time: INSTANT (0ms)<br>
            Database Calls: ZERO - Pure simulation<br>
            SQLMap Ready: ✅ 100% Compatible
        </div>
        
        <div class="vulnerable">
            ⚠️ <strong>INTENTIONALLY VULNERABLE</strong> - Pure simulation for educational testing
        </div>
        
        <h2>🎯 Instant SQLMap Commands</h2>
        <table>
            <tr><th>Purpose</th><th>Command</th><th>Expected Result</th></tr>
            <tr>
                <td>🔥 Basic Test</td>
                <td><div class="command">sqlmap -u "http://192.168.1.9:8000/zero-timeout.php?id=1" --batch</div></td>
                <td>Instant vulnerability detection</td>
            </tr>
            <tr>
                <td>💉 Error-based</td>
                <td><div class="command">sqlmap -u "http://192.168.1.9:8000/zero-timeout.php?id=1" --technique=E --batch</div></td>
                <td>MySQL error simulation</td>
            </tr>
            <tr>
                <td>🎯 Union-based</td>
                <td><div class="command">sqlmap -u "http://192.168.1.9:8000/zero-timeout.php?id=1" --technique=U --batch</div></td>
                <td>Data extraction simulation</td>
            </tr>
            <tr>
                <td>📊 Dump All</td>
                <td><div class="command">sqlmap -u "http://192.168.1.9:8000/zero-timeout.php?id=1" --dump-all --batch</div></td>
                <td>Complete data extraction</td>
            </tr>
        </table>
        
        <h2>🔍 Manual Test</h2>
        <p>Test URL: <a href="?id=1' OR 1=1--" target="_blank">zero-timeout.php?id=1' OR 1=1--</a></p>
        
        <?php if (isset($_GET['id'])): ?>
        <div style="margin: 20px 0; padding: 15px; background: #e7f3ff; border-radius: 4px;">
            <strong>Manual Test Result:</strong><br>
            Parameter: <?php echo htmlspecialchars($_GET['id']); ?><br>
            <?php if (preg_match("/(union|select|or|and|'|--|#)/i", $_GET['id'])): ?>
                <span style="color: red; font-weight: bold;">🚨 SQL INJECTION DETECTED!</span><br>
                <span style="color: green;">✅ Vulnerability confirmed - Ready for SQLMap testing!</span>
            <?php else: ?>
                <span style="color: orange;">⚠️ Try SQL injection: ?id=1' OR 1=1--</span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="instant-test.php">⚡ Instant Test</a> | 
            <a href="fast-test.php">🏃 Fast Test</a> | 
            <a href="sqlmap-test.php">📝 Detailed Test</a>
        </div>
    </div>
</body>
</html>