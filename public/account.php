<?php
require_once __DIR__ . '/../app/Helpers/Auth.php';
require_once __DIR__ . '/../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../app/Models/Order.php';
AuthMiddleware::requireLogin();
$user = Auth::user();
$orders = (new Order())->getByUserId((int)$user['id']);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>My Account | ECLIPSE</title><link rel="stylesheet" href="assets/css/variables.css"><link rel="stylesheet" href="assets/css/reset.css"><link rel="stylesheet" href="assets/css/components.css"><link rel="stylesheet" href="assets/css/style.css"></head><body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
<main class="account-page container"><header class="account-heading"><p class="eyebrow">YOUR ECLIPSE</p><h1>Hello, <?= htmlspecialchars($user['name']); ?>.</h1><p><?= htmlspecialchars($user['email']); ?></p></header>
<section class="account-orders"><div class="account-section-heading"><h2>Your orders</h2><span><?= count($orders); ?> orders</span></div>
<?php if (!$orders): ?><div class="account-empty"><h3>Your story with ECLIPSE starts here.</h3><p>You haven't placed an order yet.</p><a class="btn btn-primary" href="shop.php">Explore the shop</a></div>
<?php else: ?><div class="account-order-list"><?php foreach ($orders as $order): ?><article class="account-order"><div><small>ORDER</small><strong><?= htmlspecialchars($order['order_number']); ?></strong></div><div><small>PLACED</small><strong><?= date('d M Y',strtotime($order['created_at'])); ?></strong></div><div><small>TOTAL</small><strong>₹<?= number_format((float)$order['total'],2); ?></strong></div><div><small>STATUS</small><span class="status-pill"><?= htmlspecialchars(ucfirst($order['status'])); ?></span></div><a class="btn btn-secondary" href="order.php?id=<?= (int)$order['id']; ?>">View order</a></article><?php endforeach; ?></div><?php endif; ?>
</section></main><?php include __DIR__ . '/partials/footer.php'; ?></body></html>
