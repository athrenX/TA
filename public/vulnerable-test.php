<?php
/**
 * VULNERABLE ENDPOINT FOR SQLMAP TESTING
 * WARNING: This is intentionally vulnerable for educational purposes only!
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection without prepared statements (vulnerable)
$host = "localhost";
$port = "3307";
$dbname = "vulnerable_shop";
$username = "root";
$password = ""; 

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Get user input directly without sanitization (VULNERABLE)
$id = $_GET['id'] ?? '1';

// Vulnerable SQL query - direct concatenation
$sql = "SELECT u.id, u.username, u.email, u.password, u.full_name, u.role 
        FROM users u 
        WHERE u.id = $id";

echo "<!DOCTYPE html>
<html>
<head>
    <title>Vulnerable Test - User Details</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .error { color: red; background: #ffeeee; padding: 10px; margin: 10px 0; }
        .result { background: #eeffee; padding: 10px; margin: 10px 0; }
        .sql { background: #f0f0f0; padding: 10px; font-family: monospace; }
    </style>
</head>
<body>
    <h1>🔓 Vulnerable User Lookup</h1>
    <p><strong>Current SQL Query:</strong></p>
    <div class='sql'>$sql</div>
";

try {
    $stmt = $pdo->query($sql);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "<div class='result'>
                <h2>✅ User Found:</h2>
                <p><strong>ID:</strong> {$user['id']}</p>
                <p><strong>Username:</strong> {$user['username']}</p>
                <p><strong>Email:</strong> {$user['email']}</p>
                <p><strong>Password Hash:</strong> {$user['password']}</p>
                <p><strong>Full Name:</strong> {$user['full_name']}</p>
                <p><strong>Role:</strong> {$user['role']}</p>
              </div>";
    } else {
        echo "<div class='error'>❌ No user found with ID: $id</div>";
    }
    
} catch(PDOException $e) {
    // Display database errors (helpful for SQL injection)
    echo "<div class='error'>
            <h2>🚨 Database Error:</h2>
            <p><strong>Message:</strong> " . $e->getMessage() . "</p>
            <p><strong>Query:</strong> $sql</p>
          </div>";
}

echo "
    <hr>
    <h3>🧪 Test SQL Injection:</h3>
    <ul>
        <li><a href='?id=1'>Normal request (id=1)</a></li>
        <li><a href='?id=1 OR 1=1'>Basic injection (id=1 OR 1=1)</a></li>
        <li><a href='?id=1 UNION SELECT 1,username,email,password,full_name,role FROM users'>UNION attack</a></li>
        <li><a href='?id=999 OR 1=1 ORDER BY 1'>Order by test</a></li>
    </ul>
    
    <h3>📊 Database Schema Information:</h3>
    <p>This endpoint connects to: <code>$dbname</code> database</p>
    <p>Table: <code>users</code> with columns: id, username, email, password, full_name, role</p>
</body>
</html>";
?>