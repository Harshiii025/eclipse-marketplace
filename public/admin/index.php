<?php
require_once __DIR__ . '/../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../app/Controllers/OrderController.php';
require_once __DIR__ . '/../../app/Models/Product.php';
require_once __DIR__ . '/../../app/Models/Seller.php';
require_once __DIR__ . '/../../config/database.php';
AdminMiddleware::handle();
$user=$_SESSION['user'];
$orders=new OrderController();
$db=(new Database())->connect();
$stats=[
 'orders'=>$orders->totalOrders(),
 'revenue'=>$orders->totalRevenue(),
 'pending'=>$orders->pendingOrders(),
 'products'=>(int)$db->query("SELECT COUNT(*) FROM products")->fetchColumn(),
 'customers'=>(int)$db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
 'sellers'=>(int)$db->query("SELECT COUNT(*) FROM seller_profiles WHERE status='pending'")->fetchColumn()
];
$recent=$orders->recentOrders(8);
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Dashboard | ECLIPSE</title><link rel="stylesheet" href="/assets/css/admin.css"></head><body>
<h1>ECLIPSE Control Room</h1><p>Welcome back, <?=htmlspecialchars($user['name']);?> · <a href="/">View storefront</a> · <a href="/logout.php">Sign out</a></p>
<div class="admin-stats">
<div><small>Total orders</small><strong><?=$stats['orders'];?></strong></div>
<div><small>Paid revenue</small><strong>₹<?=number_format($stats['revenue'],2);?></strong></div>
<div><small>Awaiting fulfilment</small><strong><?=$stats['pending'];?></strong></div>
<div><small>Products</small><strong><?=$stats['products'];?></strong></div>
<div><small>Customers</small><strong><?=$stats['customers'];?></strong></div>
<div><small>Seller applications</small><strong><?=$stats['sellers'];?></strong></div>
</div>
<h2>Marketplace management</h2><ul>
<li><a href="products/">Products & inventory</a></li><li><a href="categories/">Categories</a></li><li><a href="orders/">Orders</a></li><li><a href="sellers.php">Seller approvals</a></li><li><a href="customers.php">Customers</a></li><li><a href="messages.php">Contact messages</a></li><li><a href="products/create.php">Add product</a></li>
</ul>
<h2>Recent orders</h2><table><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody>
<?php foreach($recent as $o):?><tr><td><?=htmlspecialchars($o['order_number']);?></td><td><?=htmlspecialchars($o['customer_name'] ?? 'Customer');?></td><td>₹<?=number_format((float)$o['total'],2);?></td><td><?=htmlspecialchars(ucfirst($o['status']));?></td><td><?=date('d M Y',strtotime($o['created_at']));?></td><td><a href="orders/view.php?id=<?=(int)$o['id'];?>">Open</a></td></tr><?php endforeach;?>
</tbody></table><?php if(!$recent):?><p>No orders have been placed yet.</p><?php endif;?></body></html>