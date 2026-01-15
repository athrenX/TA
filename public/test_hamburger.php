<?php
// Test page for hamburger menu
require_once 'includes/config.php';
$page_title = 'Test Hamburger Menu';
include 'includes/header.php';
?>

<div class="container">
    <h1>Test Hamburger Menu</h1>
    <p>Coba perkecil layar browser atau buka di mobile device untuk melihat hamburger menu.</p>

    <div class="alert alert-info">
        <strong>Petunjuk:</strong> Klik ikon hamburger (☰) di kanan atas untuk membuka menu navigasi.
    </div>

    <div class="mt-4">
        <h2>Fitur Hamburger Menu:</h2>
        <ul>
            <li>✅ Muncul hanya di layar mobile (< 768px)</li>
            <li>✅ Animasi smooth saat membuka/menutup</li>
            <li>✅ Menu tertutup otomatis saat klik link</li>
            <li>✅ Menu tertutup saat klik di luar area menu</li>
            <li>✅ Transisi yang halus dengan CSS</li>
        </ul>
    </div>

    <div class="mt-4 p-4 bg-light rounded">
        <h3>Breakpoint Responsive:</h3>
        <p><strong>Mobile:</strong> < 768px - Hamburger menu aktif</p>
        <p><strong>Desktop:</strong> ≥ 768px - Menu horizontal normal</p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
