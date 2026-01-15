<?php
/**
 * Registration Page - VULNERABLE
 * Halaman registrasi dengan berbagai kerentanan keamanan
 */
$page_title = "Register";
// Load core configuration and helpers first so we can handle POST redirects
require_once 'includes/config.php';

// VULNERABLE: No CSRF protection
if ($_POST) {
    // VULNERABLE: No input validation/sanitization
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $city = $_POST['city'];
    
    $errors = [];
    
    // Basic validation (still vulnerable)
    if (empty($username)) {
        $errors[] = "Username is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // VULNERABLE: Check if username/email already exists (susceptible to SQL injection)
    if (!$errors) {
        $check_query = "SELECT * FROM users WHERE username = '$username' OR email = '$email'";
        $existing_user = getSingleRow($check_query);
        
        if ($existing_user) {
            if ($existing_user['username'] === $username) {
                $errors[] = "Username already exists";
            }
            if ($existing_user['email'] === $email) {
                $errors[] = "Email already exists";
            }
        }
    }
    
    if (!$errors) {
        // VULNERABLE: Store password in plaintext
        $insert_query = "INSERT INTO users (username, email, password, full_name, phone, address, city) 
                        VALUES ('$username', '$email', '$password', '$full_name', '$phone', '$address', '$city')";
        
        $result = executeQuery($insert_query);
        
        if ($result) {
            $_SESSION['message'] = "Registration successful! You can now login.";
            $_SESSION['message_type'] = "success";
            redirect('login.php');
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="form-container">
        <h1>Create Your Account</h1>
        <p>Join thousands of satisfied customers and start shopping today!</p>
        
        <?php if (isset($errors) && !empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo displayData($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- VULNERABLE: No CSRF token -->
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username *</label>
                <input type="text" id="username" name="username" class="form-control" 
                       value="<?php echo displayData($_POST['username'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" class="form-control" 
                       value="<?php echo displayData($_POST['email'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" class="form-control" 
                       value="<?php echo displayData($_POST['full_name'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" class="form-control" 
                       value="<?php echo displayData($_POST['phone'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" class="form-control" rows="3"><?php echo displayData($_POST['address'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="city">City</label>
                <input type="text" id="city" name="city" class="form-control" 
                       value="<?php echo displayData($_POST['city'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary w-100">Create Account</button>
            </div>
        </form>
        
        <div class="text-center mt-3">
            <p>Already have an account? <a href="login.php">Login here</a></p>
        </div>
        
        <!-- VULNERABLE: Debug information -->
        <?php if (isset($_GET['debug'])): ?>
            <div class="mt-4" style="background: #f8f9fa; padding: 1rem; border-radius: 5px;">
                <h3>Debug Information</h3>
                <pre><?php print_r($_POST); ?></pre>
                <pre><?php print_r($_SESSION); ?></pre>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
