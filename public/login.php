<?php
/**
 * Login Page - VULNERABLE
 * Halaman login dengan berbagai kerentanan keamanan
 */
$page_title = "Login";
// Load core configuration and helpers first so redirects and POST handling work before output
require_once 'includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('index.php');
}

// VULNERABLE: No CSRF protection, no rate limiting
if ($_POST) {
    // VULNERABLE: No input sanitization
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $errors = [];
    
    if (empty($username)) {
        $errors[] = "Username is required";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    }
    
    if (!$errors) {
        // VULNERABLE: SQL Injection, plaintext password comparison
        $query = "SELECT * FROM users WHERE (username = '$username' OR email = '$username') AND password = '$password' AND status = 'active'";
        $user = getSingleRow($query);
        
        if ($user) {
            // VULNERABLE: Session fixation, no session regeneration
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();
            
            // VULNERABLE: Log login attempt with sensitive data
            $log_query = "INSERT INTO admin_logs (admin_id, action, target_table, ip_address, user_agent) 
                         VALUES ('{$user['id']}', 'LOGIN_SUCCESS', 'users', '{$_SERVER['REMOTE_ADDR']}', '{$_SERVER['HTTP_USER_AGENT']}')";
            executeQuery($log_query);
            
            $_SESSION['message'] = "Welcome back, " . $user['full_name'] . "!";
            $_SESSION['message_type'] = "success";
            
            // Redirect to intended page or home
            $redirect_url = $_GET['redirect'] ?? 'index.php'; // VULNERABLE: Open redirect
            redirect($redirect_url);
        } else {
            $errors[] = "Invalid username or password";
            
            // VULNERABLE: Log failed attempt with username
            $log_query = "INSERT INTO admin_logs (action, target_table, old_values, ip_address, user_agent) 
                         VALUES ('LOGIN_FAILED', 'users', 'Username: $username', '{$_SERVER['REMOTE_ADDR']}', '{$_SERVER['HTTP_USER_AGENT']}')";
            executeQuery($log_query);
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="min-h-screen bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <!-- Header Section -->
        <div class="text-center">
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-6 shadow-lg">
                <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                </svg>
            </div>
            <h2 class="text-4xl font-bold text-gray-900 mb-2">
                Welcome Back
            </h2>
            <p class="text-lg text-gray-600">
                Sign in to your account to continue shopping
            </p>
        </div>

        <!-- Login Form Card -->
        <div class="bg-white rounded-3xl shadow-2xl p-8 border border-gray-100">
            <?php if (isset($errors) && !empty($errors)): ?>
                <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-red-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                        </svg>
                        <div>
                            <?php foreach ($errors as $error): ?>
                                <p class="text-red-800 text-sm"><?php echo displayData($error); ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Success Messages -->
            <?php if (isset($_SESSION['message'])): ?>
                <div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-6">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-green-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <p class="text-green-800"><?php echo htmlspecialchars($_SESSION['message']); ?></p>
                    </div>
                </div>
                <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" action="" class="space-y-6">
                <div>
                    <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">
                        Username or Email
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                        <input type="text" id="username" name="username"
                               value="<?php echo displayData($_POST['username'] ?? ''); ?>"
                               class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white"
                               placeholder="Enter your username or email" required>
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">
                        Password
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                        </div>
                        <input type="password" id="password" name="password"
                               class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white"
                               placeholder="Enter your password" required>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input type="checkbox" id="remember" name="remember" value="1"
                               class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <label for="remember" class="ml-2 block text-sm text-gray-700">
                            Remember me for 30 days
                        </label>
                    </div>
                    <div class="text-sm">
                        <a href="forgot_password.php" class="font-medium text-blue-600 hover:text-blue-500 transition-colors duration-200">
                            Forgot password?
                        </a>
                    </div>
                </div>

                <!-- Login Button -->
                <div>
                    <button type="submit"
                            class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-xl text-white bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transform hover:scale-105 transition-all duration-200 shadow-lg hover:shadow-xl">
                        <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                            <svg class="h-5 w-5 text-blue-500 group-hover:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                            </svg>
                        </span>
                        Sign In
                    </button>
                </div>
            </form>

            <!-- Register Link -->
            <div class="mt-6 text-center">
                <p class="text-sm text-gray-600">
                    Don't have an account?
                    <a href="register.php" class="font-medium text-blue-600 hover:text-blue-500 transition-colors duration-200">
                        Create one here
                    </a>
                </p>
            </div>

            <!-- Quick Login for Testing (Development Only) -->
            <?php if (isset($_GET['debug'])): ?>
                <div class="mt-8 pt-6 border-t border-gray-200">
                    <p class="text-xs text-gray-500 text-center mb-4">Quick Login (Development Only)</p>
                    <div class="grid grid-cols-2 gap-3">
                        <a href="?quick_login=user"
                           class="inline-flex justify-center py-2 px-4 border border-gray-300 rounded-lg shadow-sm bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors duration-200">
                            Login as User
                        </a>
                        <a href="?quick_login=admin"
                           class="inline-flex justify-center py-2 px-4 border border-gray-300 rounded-lg shadow-sm bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors duration-200">
                            Login as Admin
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Debug Information -->
        <?php if (isset($_GET['debug'])): ?>
            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Debug Information</h3>
                <div class="space-y-4">
                    <div>
                        <h4 class="font-medium text-gray-700">POST Data:</h4>
                        <pre class="bg-gray-50 p-3 rounded text-xs overflow-x-auto"><?php print_r($_POST); ?></pre>
                    </div>
                    <div>
                        <h4 class="font-medium text-gray-700">Session Data:</h4>
                        <pre class="bg-gray-50 p-3 rounded text-xs overflow-x-auto"><?php print_r($_SESSION); ?></pre>
                    </div>
                    <div>
                        <h4 class="font-medium text-gray-700">Server Info:</h4>
                        <pre class="bg-gray-50 p-3 rounded text-xs overflow-x-auto"><?php print_r($_SERVER); ?></pre>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
// VULNERABLE: Quick login feature for testing
if (isset($_GET['quick_login'])) {
    $quick_user = null;
    
    if ($_GET['quick_login'] === 'admin') {
        $quick_user = getSingleRow("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
    } elseif ($_GET['quick_login'] === 'user') {
        $quick_user = getSingleRow("SELECT * FROM users WHERE role = 'user' LIMIT 1");
    }
    
    if ($quick_user) {
        $_SESSION['user_id'] = $quick_user['id'];
        $_SESSION['username'] = $quick_user['username'];
        $_SESSION['role'] = $quick_user['role'];
        $_SESSION['login_time'] = time();
        $_SESSION['message'] = "Quick login successful!";
        $_SESSION['message_type'] = "success";
        redirect('index.php');
    }
}
?>

<?php include 'includes/footer.php'; ?>
