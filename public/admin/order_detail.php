<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
	redirect('../login.php?message=Please+login+as+admin');
	exit;
}

$order_id = (int)($_GET['id'] ?? 0);
if ($order_id <= 0) {
	redirect('admin_orders.php?message=Order+not+found');
	exit;
}

// Fetch order
$order = getSingleRow('SELECT o.*, u.full_name, u.email, u.phone FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ?', [$order_id]);
if (!$order) {
	redirect('admin_orders.php?message=Order+not+found');
	exit;
}

$items = getMultipleRows('SELECT oi.*, p.image FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?', [$order_id]);

// Try to extract payment proof path from notes
$payment_proof = null;
if (!empty($order['notes']) && preg_match('/Payment proof:\s*(\S+)/', $order['notes'], $m)) {
	$payment_proof = $m[1];
}

?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Order #<?php echo htmlspecialchars($order['id']); ?> - Admin</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
	<div class="container py-4">
		<div class="mb-3">
			<a href="admin_orders.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back to Orders</a>
		</div>

		<div class="row g-4">
			<div class="col-lg-8">
				<div class="card shadow-sm mb-3">
					<div class="card-body">
						<h2 class="card-title">Order #<?php echo htmlspecialchars($order['id']); ?></h2>
						<p class="mb-1"><strong>Customer:</strong> <?php echo htmlspecialchars($order['full_name'] ?? ''); ?> — <?php echo htmlspecialchars($order['email'] ?? ''); ?></p>
						<p class="mb-0"><strong>Total:</strong> <?php echo htmlspecialchars($order['total_amount']); ?> &nbsp; <strong>Payment status:</strong> <?php echo htmlspecialchars($order['payment_status']); ?></p>
						<hr>
						<h5>Items</h5>
						<ul class="list-group mb-3">
							<?php foreach ($items as $it): ?>
								<li class="list-group-item d-flex justify-content-between align-items-center">
									<div>
										<div class="fw-bold"><?php echo htmlspecialchars($it['product_name']); ?></div>
										<small class="text-muted">Qty: <?php echo (int)$it['quantity']; ?> × <?php echo htmlspecialchars($it['product_price'] ?? ''); ?></small>
									</div>
									<div class="fw-semibold"><?php echo htmlspecialchars($it['subtotal']); ?></div>
								</li>
							<?php endforeach; ?>
						</ul>

						<h5>Notes</h5>
						<div class="p-3 mb-3" style="background:#f8f9fa;border-radius:6px;">
							<pre class="mb-0" style="white-space:pre-wrap;word-break:break-word;background:transparent;border:0;padding:0;margin:0"><?php echo htmlspecialchars($order['notes'] ?? ''); ?></pre>
						</div>

						<?php if ($payment_proof && file_exists(__DIR__ . '/../' . $payment_proof)): ?>
							<h5>Bukti Transfer</h5>
							<div class="text-center mb-3">
								<a href="../<?php echo htmlspecialchars($payment_proof); ?>" target="_blank">
									<img src="../<?php echo htmlspecialchars($payment_proof); ?>" alt="Bukti Transfer" class="img-fluid rounded" style="max-width:720px; border:1px solid #e9ecef;">
								</a>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div class="col-lg-4">
				<div class="card shadow-sm">
					<div class="card-body">
						<h5 class="card-title">Actions</h5>
						<p class="text-muted">Verify payment to mark this order as paid. This will update the order status and return you to the orders list.</p>
						<div class="d-grid">
							<button id="verifyBtn" class="btn btn-success btn-lg">Verifikasi Pembayaran (Tandai Lunas)</button>
						</div>
						<div id="actionResult" class="mt-3"></div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<script>
	const orderId = <?php echo (int)$order_id; ?>;

	document.getElementById('verifyBtn').addEventListener('click', function(){
		if (!confirm('Tandai pembayaran sebagai LUNAS untuk order ini?')) return;
		const btn = this;
		btn.disabled = true;
		const original = btn.innerHTML;
		btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Processing...';

		fetch('handle_order_actions.php', {
			method: 'POST',
			headers: {'Content-Type': 'application/x-www-form-urlencoded'},
			body: `action=verify_payment&order_id=${orderId}`
		}).then(r=>r.json()).then(data=>{
			const resultDiv = document.getElementById('actionResult');
			if (data.success) {
				resultDiv.innerHTML = '<div class="alert alert-success">' + (data.message || 'Payment verified.') + '</div>';
				// Redirect back to orders list after short delay
				setTimeout(()=>{ window.location.href = 'admin_orders.php'; }, 900);
			} else {
				resultDiv.innerHTML = '<div class="alert alert-danger">' + (data.message || 'Failed to verify.') + '</div>';
				btn.disabled = false;
				btn.innerHTML = original;
			}
		}).catch(e=>{
			document.getElementById('actionResult').innerHTML = '<div class="alert alert-danger">Network error</div>';
			btn.disabled = false;
			btn.innerHTML = original;
		});
	});
	</script>
</body>
</html>

