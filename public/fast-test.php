<?php
/**
 * Fast SQLMap Testing Endpoint
 * Optimized untuk menghindari timeout
 */

// Load optimized configuration
require_once 'includes/sqlmap-optimized.php';

// Fast headers
http_response_code(200);
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

// Detect SQLMap
$is_sqlmap = strpos($_SERVER['HTTP_USER_AGENT'] ?? '', 'sqlmap') !== false ||
             strpos($_SERVER['HTTP_USER_AGENT'] ?? '', 'python') !== false;

// Simple vulnerable login simulation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Simulate SQL injection vulnerability quickly
    if ($is_sqlmap) {
        // Fast response for SQLMap
        if (preg_match("/(union|select|or|and|'|--|#)/i", $username . $password)) {
            // Simulate successful SQL injection
            echo "HTTP/1.1 200 OK\r\n";
            echo "Content-Type: text/html\r\n\r\n";
            echo "<html><body>";
            echo "<h1>Welcome Administrator!</h1>";
            echo "<p>Login successful via SQL injection</p>";
            echo "<p>User ID: 1</p>";
            echo "<p>Role: admin</p>";
            echo "<p>Database: vulnerable_shop</p>";
            echo "</body></html>";
            flush();
            exit;
        }
    }
    
    // Regular login logic
    if ($username && $password) {
        if ($username === 'admin' && $password === 'admin') {
            echo "<div style='color: green;'>✅ Login successful!</div>";
        } else {
            echo "<div style='color: red;'>❌ Invalid credentials</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fast SQLMap Test</title>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { max-width: 400px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        input { width: 100%; padding: 8px; margin: 5px 0; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #007bff; color: white; border: none; border-radius: 4px; }
        .info { background: #e7f3ff; padding: 10px; margin: 10px 0; border-radius: 4px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>⚡ Fast SQLMap Testing</h2>
        
        <div class="info">
            <strong>Server Info:</strong><br>
            Response Time: <?php echo date('H:i:s.') . substr(microtime(), 2, 3); ?><br>
            Max Execution: <?php echo ini_get('max_execution_time'); ?>s<br>
            Memory Limit: <?php echo ini_get('memory_limit'); ?><br>
            SQLMap Detected: <?php echo $is_sqlmap ? 'Yes' : 'No'; ?>
        </div>
        
        <form method="POST">
            <input type="text" name="username" placeholder="Username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
            <input type="password" name="password" placeholder="Password">
            <button type="submit">Login</button>
        </form>
        
        <div class="info">
            <strong>SQLMap Commands:</strong><br>
            <code>sqlmap -u "http://192.168.1.9:8000/fast-test.php" --forms --batch --timeout=60 --retries=1</code><br><br>
            
            <code>sqlmap -u "http://192.168.1.9:8000/fast-test.php" --data="username=admin&password=test" --batch --timeout=30</code><br><br>
            
            <code>sqlmap -u "http://192.168.1.9:8000/fast-test.php" --forms --batch --threads=1 --delay=1</code>
        </div>
        
        <div style="margin-top: 20px; text-align: center;">
            <a href="sqlmap-test.php">📝 Detailed Test</a> | 
            <a href="waf-simulation.php">🛡️ WAF Simulation</a> | 
            <a href="/">🏠 Home</a>
        </div>
    </div>
</body>
</html>