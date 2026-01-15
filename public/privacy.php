<?php
/**
 * Privacy Policy Page
 */
$page_title = "Privacy Policy";
include 'includes/header.php';
?>

<div class="container">
    <div class="form-container">
        <h1>Privacy Policy</h1>
        <p><em>Last updated: <?php echo date('F j, Y'); ?></em></p>
        
        <h2>Information We Collect</h2>
        <p>We collect information you provide directly to us, such as when you create an account, make a purchase, or contact us for support.</p>
        
        <h2>How We Use Your Information</h2>
        <ul>
            <li>Process transactions and fulfill orders</li>
            <li>Communicate with you about your account or orders</li>
            <li>Improve our services and customer experience</li>
            <li>Send promotional offers (with your consent)</li>
        </ul>
        
        <h2>Information Security</h2>
        <p>We implement appropriate technical and organizational measures to protect your personal information against unauthorized access, alteration, disclosure, or destruction.</p>
        
        <h2>Cookies</h2>
        <p>We use cookies and similar technologies to enhance your browsing experience, analyze site traffic, and personalize content.</p>
        
        <h2>Third-Party Services</h2>
        <p>We may use third-party services for payment processing, analytics, and customer support. These services have their own privacy policies.</p>
        
        <h2>Your Rights</h2>
        <p>You have the right to access, update, or delete your personal information. Contact us if you wish to exercise these rights.</p>
        
        <h2>Contact Information</h2>
        <p>If you have any questions about this Privacy Policy, please contact us at privacy@clickandsmile.com</p>
        
        <div class="mt-3 text-center">
            <a href="contact.php" class="btn btn-primary">Contact Us</a>
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
