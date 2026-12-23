<?php
require_once __DIR__ . '/../../app/Middleware/SellerMiddleware.php';
require_once __DIR__ . '/../../app/Models/Product.php';
$seller=SellerMiddleware::handle();
$products=(new Product())->getAllForSeller((int)$seller['id']);
$active=count(array_filter($products,static fn($p)=>$p['status']==='active'));
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Seller Studio | ECLIPSE</title><link rel="stylesheet" href="/assets/css/admin.css"></head><body>
<h1>Seller Studio</h1><p>Welcome to <?=htmlspecialchars($seller['store_name']);?> · <a href="/">View marketplace</a> · <a href="/logout.php">Sign out</a></p><hr>
<h2>Store overview</h2><ul><li><a href="products.php">Products · <?=count($products);?></a></li><li><a href="orders.php">Orders</a></li><li><a href="product-create.php">Add a product</a></li><li><a href="profile.php">Store profile</a></li><li><a href="/store.php?slug=<?=urlencode($seller['slug']);?>">Public storefront</a></li></ul>
<p><?= $active; ?> active products · <?= count($products)-$active; ?> inactive or awaiting approval</p>
<table><thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Status</th></tr></thead><tbody>
<?php foreach(array_slice($products,0,8) as $p):?><tr><td><?=htmlspecialchars($p['name']);?></td><td>₹<?=number_format((float)$p['price'],2);?></td><td><?= (int)$p['stock'];?></td><td><?=htmlspecialchars($p['status']);?></td></tr><?php endforeach;?>
</tbody></table></body></html>
