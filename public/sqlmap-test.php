<?php
/**
 * SQLMap Testing Endpoint
 * Optimized for SQLMap vulnerability testing
 */

// Enable extended timeout for SQLMap
ini_set('max_execution_time', 300);
ini_set('default_socket_timeout', 300);
ini_set('memory_limit', '512M');

// Include config
require_once 'includes/config.php';

// Set headers for SQLMap compatibility
header('Content-Type: text/html; charset=UTF-8');
header('X-Powered-By: PHP/' . phpversion());

$page_title = "SQLMap Testing Login";
?>
<!DOCTYPE html>
<html>
<head>
    <title>Vulnerable Login - SQLMap Test</title>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .login-container { max-width: 400px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="password"] { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #007bff; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .error { color: #dc3545; background: #f8d7da; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
        .success { color: #155724; background: #d4edda; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
        .debug { background: #f8f9fa; padding: 15px; margin-top: 20px; border: 1px solid #dee2e6; border-radius: 4px; font-family: monospace; font-size: 12px; }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>🔓 Vulnerable Login System</h2>
        <p><small>SQLMap Testing Endpoint - Intentionally Vulnerable</small></p>
        
        <?php
        $message = '';
        $error = '';
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get form data (VULNERABLE - no sanitization)
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            $remember = $_POST['remember'] ?? '';
            
            if (empty($username) || empty($password)) {
                $error = "Username and password are required";
            } else {
                // VULNERABLE SQL QUERY - Perfect for SQLMap testing
                $query = "SELECT * FROM users WHERE (username = '$username' OR email = '$username') AND password = '$password' AND status = 'active'";
                
                // Log query for debugging
                if (isset($_GET['debug']) || isset($_POST['debug'])) {
                    echo "<div class='debug'><strong>DEBUG - Generated SQL Query:</strong><br>";
                    echo htmlspecialchars($query);
                    echo "</div>";
                }
                
                try {
                    $result = executeQuery($query);
                    
                    if ($result && (is_object($result) && $result->num_rows > 0)) {
                        $user = $result->fetch_assoc();
                        $message = "Login successful! Welcome " . htmlspecialchars($user['username']);
                        
                        // Set session (vulnerable session management)
                        session_start();
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['role'] = $user['role'];
                        
                    } else {
                        $error = "Invalid username or password";
                    }
                    
                } catch (Exception $e) {
                    if (isset($_GET['debug'])) {
                        $error = "Database error: " . $e->getMessage();
                    } else {
                        $error = "Login failed. Please try again.";
                    }
                }
            }
        }
        
        // Display messages
        if ($error) {
            echo "<div class='error'>❌ " . htmlspecialchars($error) . "</div>";
        }
        if ($message) {
            echo "<div class='success'>✅ " . htmlspecialchars($message) . "</div>";
        }
        ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username or Email:</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" name="remember" value="1"> Remember me
                </label>
            </div>
            
            <button type="submit">Login</button>
        </form>
        
        <div style="margin-top: 20px; text-align: center;">
            <small>
                <a href="?debug=1">Enable Debug Mode</a> | 
                <a href="sql-injection-test.php">SQL Injection Tests</a> | 
                <a href="/">Back to Home</a>
            </small>
        </div>
        
        <?php if (isset($_GET['debug'])): ?>
        <div class="debug">
            <strong>DEBUG INFORMATION:</strong><br>
            Server Time: <?php echo date('Y-m-d H:i:s'); ?><br>
            PHP Version: <?php echo phpversion(); ?><br>
            Database Available: <?php echo $database_available ? 'Yes' : 'No'; ?><br>
            Max Execution Time: <?php echo ini_get('max_execution_time'); ?> seconds<br>
            Memory Limit: <?php echo ini_get('memory_limit'); ?><br>
            User Agent: <?php echo htmlspecialchars($_SERVER['HTTP_USER_AGENT'] ?? 'Not set'); ?><br>
            
            <?php if (!empty($_POST)): ?>
            <br><strong>POST Data:</strong><br>
            <?php foreach ($_POST as $key => $value): ?>
                <?php echo htmlspecialchars($key) . ': ' . htmlspecialchars($value); ?><br>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px;">
            <h4>🎯 SQLMap Testing Instructions:</h4>
            <code style="display: block; background: #f8f9fa; padding: 10px; margin: 10px 0; border-radius: 4px;">
                sqlmap -u "http://192.168.1.9:8000/sqlmap-test.php" --forms --batch --level=3 --risk=3
            </code>
            <code style="display: block; background: #f8f9fa; padding: 10px; margin: 10px 0; border-radius: 4px;">
                sqlmap -u "http://192.168.1.9:8000/sqlmap-test.php?debug=1" --forms --batch --threads=1
            </code>
        </div>
    </div>
</body>
</html>