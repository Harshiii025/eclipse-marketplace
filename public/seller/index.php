<?php
require_once __DIR__ . '/../../app/Middleware/SellerMiddleware.php';
require_once __DIR__ . '/../../app/Models/Product.php';
require_once __DIR__ . '/../../app/Models/Seller.php';
$seller = SellerMiddleware::handle();
$products = (new Product())->getAllForSeller((int)$seller['id']);
$active = count(array_filter($products, static fn($product) => $product['status'] === 'active'));
$pending = count($products) - $active;
$orders = (new Seller())->orders((int)$seller['id']);
?>
<!doctype html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Seller Studio | ECLIPSE</title><link rel="stylesheet" href="/assets/css/admin.css"></head>
<body>
<main class="workspace">
<header class="workspace-top"><span class="workspace-brand">ECLIPSE / SELLER STUDIO</span><p><a href="/">View marketplace</a> · <a href="/logout.php">Sign out</a></p></header>
<nav class="workspace-nav" aria-label="Seller navigation"><a href="/seller/" aria-current="page">Overview</a><a href="/seller/products.php">Products</a><a href="/seller/orders.php">Orders</a><a href="/seller/profile.php">Store profile</a><a href="/store.php?slug=<?= urlencode($seller['slug']); ?>">Public storefront ↗</a></nav>
<section class="workspace-heading"><div><p class="workspace-eyebrow">YOUR STORE / OVERVIEW</p><h1><?= htmlspecialchars($seller['store_name']); ?></h1><p>Manage your catalogue, track orders and keep your storefront up to date.</p></div><div class="workspace-actions"><a class="primary" href="/seller/product-create.php">+ Add product</a></div></section>
<section class="workspace-metrics"><article class="workspace-metric"><span>Total products</span><strong><?= count($products); ?></strong></article><article class="workspace-metric"><span>Active listings</span><strong><?= $active; ?></strong></article><article class="workspace-metric"><span>Awaiting approval / inactive</span><strong><?= $pending; ?></strong></article></section>
<section class="workspace-panel"><div class="workspace-heading"><div><p class="workspace-eyebrow">CATALOGUE</p><h1 style="font-size:24px">Your products</h1><p>Recently updated listings from your store.</p></div><div class="workspace-actions"><a href="/seller/products.php">Manage products ↗</a></div></div>
<?php if ($products): ?><table><thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Status</th></tr></thead><tbody><?php foreach (array_slice($products, 0, 8) as $product): ?><tr><td><?= htmlspecialchars($product['name']); ?></td><td>₹<?= number_format((float)$product['price'], 2); ?></td><td><?= (int)$product['stock']; ?></td><td><span class="status-pill"><?= htmlspecialchars($product['status']); ?></span></td></tr><?php endforeach; ?></tbody></table><?php else: ?><div class="workspace-empty">Your catalogue is waiting for its first product. Add a listing to get started.</div><?php endif; ?>
</section>
<section class="workspace-panel" style="margin-top:18px"><div class="workspace-heading"><div><p class="workspace-eyebrow">FULFILMENT</p><h1 style="font-size:24px">Recent orders</h1><p>Orders that include products from your store.</p></div><div class="workspace-actions"><a href="/seller/orders.php">View all orders ↗</a></div></div>
<?php if ($orders): ?><table><thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Your item total</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach (array_slice($orders, 0, 6) as $order): ?><tr><td><?= htmlspecialchars($order['order_number']); ?></td><td><?= htmlspecialchars($order['customer_name'] ?? 'Customer'); ?></td><td><?= (int)$order['item_count']; ?></td><td>₹<?= number_format((float)$order['seller_total'], 2); ?></td><td><span class="status-pill"><?= htmlspecialchars($order['status']); ?></span></td><td><?= date('d M Y', strtotime($order['created_at'])); ?></td></tr><?php endforeach; ?></tbody></table><?php else: ?><div class="workspace-empty">No orders for your products yet.</div><?php endif; ?>
</section>
</main>
</body></html>