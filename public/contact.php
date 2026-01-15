<?php
/**
 * Contact Page - Professional contact form
 */
$page_title = "Contact Us";
// Load core configuration and helpers first so redirects and POST handling work before output
require_once 'includes/config.php';

if ($_POST) {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    
    if ($name && $email && $subject && $message) {
        $_SESSION['message'] = "Thank you for your message! We'll get back to you within 24 hours.";
        $_SESSION['message_type'] = 'success';
        redirect('contact.php');
    } else {
        $error = "Please fill in all required fields.";
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
        <!-- Contact Form -->
        <div class="form-container">
            <h1>Contact Us</h1>
            <p>We'd love to hear from you. Send us a message and we'll respond as soon as possible.</p>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" id="name" name="name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="subject">Subject *</label>
                    <input type="text" id="subject" name="subject" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="message">Message *</label>
                    <textarea id="message" name="message" class="form-control" rows="6" required></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Send Message</button>
            </form>
        </div>
        
        <!-- Contact Information -->
        <div class="form-container">
            <h2>Get in Touch</h2>
            
            <div class="mt-3">
                <h3>📍 Our Address</h3>
                <p>
                    Click & Smile Headquarters<br>
                    123 Commerce Street<br>
                    Business District<br>
                    Jakarta 12345, Indonesia
                </p>
            </div>
            
            <div class="mt-3">
                <h3>📞 Phone</h3>
                <p>+62 21 1234-5678</p>
            </div>
            
            <div class="mt-3">
                <h3>✉️ Email</h3>
                <p>
                    General: info@clickandsmile.com<br>
                    Support: support@clickandsmile.com<br>
                    Sales: sales@clickandsmile.com
                </p>
            </div>
            
            <div class="mt-3">
                <h3>🕒 Business Hours</h3>
                <p>
                    Monday - Friday: 9:00 AM - 6:00 PM<br>
                    Saturday: 9:00 AM - 2:00 PM<br>
                    Sunday: Closed
                </p>
            </div>
            
            <div class="mt-3">
                <h3>🌐 Follow Us</h3>
                <p>
                    <a href="#" class="btn btn-secondary">Facebook</a>
                    <a href="#" class="btn btn-secondary">Twitter</a>
                    <a href="#" class="btn btn-secondary">Instagram</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
