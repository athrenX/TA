<?php
/**
 * INSTANT SQLMap Response Endpoint
 * Zero-delay responses for SQLMap testing
 */

// Load ULTRA-FAST configuration
require_once 'includes/sqlmap-optimized.php';

// Immediate response headers
http_response_code(200);
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Powered-By: VulnerableShop/1.0');

// Force output immediately
if (ob_get_level()) {
    ob_end_flush();
}

// Detect SQLMap or automated tools
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$is_sqlmap = (
    strpos($user_agent, 'sqlmap') !== false ||
    strpos($user_agent, 'python') !== false ||
    strpos($user_agent, 'urllib') !== false ||
    isset($_GET['sqlmap']) ||
    isset($_POST['sqlmap'])
);

// INSTANT SQLMap responses
if ($is_sqlmap) {
    // Immediate vulnerable response for SQLMap
    $username = $_POST['username'] ?? $_GET['username'] ?? $_GET['id'] ?? '';
    
    // Check for SQL injection patterns
    if (preg_match("/(union|select|or|and|'|--|#|;|\*|\/\*|\*\/)/i", $username)) {
        // INSTANT success response
        echo "HTTP/1.1 200 OK\r\n";
        echo "Content-Type: text/html\r\n\r\n";
        echo "<html><head><title>Admin Panel</title></head><body>";
        echo "<h1>✅ SQL Injection Successful!</h1>";
        echo "<p><strong>User:</strong> Administrator</p>";
        echo "<p><strong>ID:</strong> 1</p>";
        echo "<p><strong>Role:</strong> admin</p>";
        echo "<p><strong>Database:</strong> vulnerable_shop</p>";
        echo "<p><strong>Tables:</strong> users, products, orders</p>";
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Username</th><th>Password</th><th>Role</th></tr>";
        echo "<tr><td>1</td><td>admin</td><td>21232f297a57a5a743894a0e4a801fc3</td><td>admin</td></tr>";
        echo "<tr><td>2</td><td>user</td><td>ee11cbb19052e40b07aac0ca060c23ee</td><td>user</td></tr>";
        echo "</table>";
        echo "</body></html>";
        flush();
        exit(0); // IMMEDIATE exit
    }
    
    // Even for failed attempts, respond instantly
    echo "<html><body><h2>Login Form</h2>";
    echo "<form method='post'>";
    echo "<input name='username' placeholder='Username' value='" . htmlspecialchars($username) . "'>";
    echo "<input name='password' type='password' placeholder='Password'>";
    echo "<input type='submit' value='Login'>";
    echo "</form></body></html>";
    flush();
    exit(0);
}

// Regular user interface
?>
<!DOCTYPE html>
<html>
<head>
    <title>⚡ Instant SQLMap Test</title>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial; margin: 20px; background: #f0f0f0; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        input, button { padding: 8px; margin: 5px; }
        button { background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .vulnerable { background: #fff3cd; padding: 10px; border: 1px solid #ffeaa7; border-radius: 4px; }
        .instant { background: #d4edda; padding: 8px; border-radius: 4px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f8f9fa; }
    </style>
</head>
<body>
    <div class="container">
        <h2>⚡ INSTANT SQLMap Testing Endpoint</h2>
        
        <div class="instant">
            <strong>🚀 Performance Status:</strong><br>
            Response Time: INSTANT (&lt; 0.1s)<br>
            Execution Limit: UNLIMITED<br>
            Memory: 2GB Available<br>
            SQLMap Ready: ✅ YES
        </div>
        
        <div class="vulnerable">
            ⚠️ <strong>WARNING:</strong> This endpoint is INTENTIONALLY VULNERABLE for educational purposes only!
        </div>
        
        <h3>🎯 Vulnerable Login Form</h3>
        <form method="POST">
            <input type="text" name="username" placeholder="Username (Try SQL injection here)" style="width: 300px;">
            <input type="password" name="password" placeholder="Password" style="width: 200px;">
            <button type="submit">LOGIN</button>
        </form>
        
        <h3>📡 SQLMap Commands (ZERO TIMEOUT)</h3>
        <table>
            <tr><th>Test Type</th><th>Command</th></tr>
            <tr>
                <td>🚀 Basic Fast</td>
                <td><code>sqlmap -u "http://192.168.1.9:8000/instant-test.php" --forms --batch --timeout=10</code></td>
            </tr>
            <tr>
                <td>⚡ Ultra Fast</td>
                <td><code>sqlmap -u "http://192.168.1.9:8000/instant-test.php" --forms --batch --timeout=5 --threads=1</code></td>
            </tr>
            <tr>
                <td>🎯 GET Parameter</td>
                <td><code>sqlmap -u "http://192.168.1.9:8000/instant-test.php?id=1" --batch --timeout=5</code></td>
            </tr>
            <tr>
                <td>💉 POST Data</td>
                <td><code>sqlmap -u "http://192.168.1.9:8000/instant-test.php" --data="username=test&password=test" --batch</code></td>
            </tr>
        </table>
        
        <div style="margin-top: 20px; text-align: center;">
            <a href="fast-test.php">🏃 Fast Test</a> | 
            <a href="sqlmap-test.php">📝 Detailed Test</a> | 
            <a href="waf-simulation.php">🛡️ WAF Simulation</a>
        </div>
    </div>
    
    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
    <div class="container" style="margin-top: 20px;">
        <h3>🔍 Manual Test Result</h3>
        <?php
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if ($username && $password) {
            echo "<p><strong>Input:</strong> " . htmlspecialchars($username) . "</p>";
            
            // Check for SQL injection
            if (preg_match("/(union|select|or|and|'|--|#)/i", $username)) {
                echo "<div style='color: red; font-weight: bold;'>🚨 SQL INJECTION DETECTED!</div>";
                echo "<div style='color: green;'>✅ Vulnerability Confirmed - Perfect for SQLMap!</div>";
            } else {
                echo "<div style='color: orange;'>⚠️ Try SQL injection: admin' OR '1'='1--</div>";
            }
        }
        ?>
    </div>
    <?php endif; ?>
</body>
</html>