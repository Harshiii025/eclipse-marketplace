<?php
require_once __DIR__ . '/../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../app/Controllers/OrderController.php';
require_once __DIR__ . '/../../app/Models/Product.php';
require_once __DIR__ . '/../../app/Models/Seller.php';
require_once __DIR__ . '/../../config/database.php';
AdminMiddleware::handle();
$user = $_SESSION['user'];
$orders = new OrderController();
$db = (new Database())->connect();
$stats = [
    'orders' => $orders->totalOrders(),
    'revenue' => $orders->totalRevenue(),
    'pending' => $orders->pendingOrders(),
    'products' => (int)$db->query("SELECT COUNT(*) FROM products")->fetchColumn(),
    'customers' => (int)$db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
    'sellers' => (int)$db->query("SELECT COUNT(*) FROM seller_profiles WHERE status='pending'")->fetchColumn()
];
$recent = $orders->recentOrders(8);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard | ECLIPSE</title><link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
<main class="workspace">
<header class="workspace-top">
    <span class="workspace-brand">ECLIPSE / CONTROL ROOM</span>
    <p>Signed in as <?= htmlspecialchars($user['name']); ?> · <a href="/">View storefront</a> · <a href="/logout.php">Sign out</a></p>
</header>
<nav class="workspace-nav" aria-label="Admin navigation">
    <a href="/admin/" aria-current="page">Overview</a><a href="/admin/products/">Products</a><a href="/admin/categories/">Categories</a><a href="/admin/orders/">Orders</a><a href="/admin/sellers.php">Sellers</a><a href="/admin/customers.php">Customers</a><a href="/admin/messages.php">Messages</a>
</nav>
<section class="workspace-heading">
    <div><p class="workspace-eyebrow">MARKETPLACE MANAGEMENT</p><h1>Good to see you, <?= htmlspecialchars($user['name']); ?>.</h1><p>Your marketplace at a glance. Review activity and keep operations moving.</p></div>
    <div class="workspace-actions"><a class="primary" href="/admin/products/create.php">+ Add product</a></div>
</section>
<section class="workspace-metrics" aria-label="Marketplace metrics">
    <article class="workspace-metric"><span>Total orders</span><strong><?= $stats['orders']; ?></strong></article>
    <article class="workspace-metric"><span>Paid revenue</span><strong>₹<?= number_format($stats['revenue'], 0); ?></strong></article>
    <article class="workspace-metric"><span>Awaiting fulfilment</span><strong><?= $stats['pending']; ?></strong></article>
    <article class="workspace-metric"><span>Products</span><strong><?= $stats['products']; ?></strong></article>
    <article class="workspace-metric"><span>Customers</span><strong><?= $stats['customers']; ?></strong></article>
    <article class="workspace-metric"><span>Seller applications</span><strong><?= $stats['sellers']; ?></strong></article>
</section>
<section class="workspace-panel">
    <div class="workspace-heading"><div><p class="workspace-eyebrow">LATEST ACTIVITY</p><h1 style="font-size:24px">Recent orders</h1><p>Latest customer purchases across ECLIPSE.</p></div><div class="workspace-actions"><a href="/admin/orders/">All orders ↗</a></div></div>
    <?php if ($recent): ?>
    <table><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody>
    <?php foreach ($recent as $order): ?><tr><td><strong><?= htmlspecialchars($order['order_number']); ?></strong></td><td><?= htmlspecialchars($order['customer_name'] ?? 'Customer'); ?></td><td>₹<?= number_format((float)$order['total'], 2); ?></td><td><span class="status-pill"><?= htmlspecialchars($order['status']); ?></span></td><td><?= date('d M Y', strtotime($order['created_at'])); ?></td><td><a href="/admin/orders/view.php?id=<?= (int)$order['id']; ?>">Open order ↗</a></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php else: ?><div class="workspace-empty">No orders yet. New customer orders will appear here.</div><?php endif; ?>
</section>
</main>
</body></html>