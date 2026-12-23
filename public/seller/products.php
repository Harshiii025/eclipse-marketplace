<?php
require_once __DIR__ . '/../../app/Middleware/SellerMiddleware.php';
require_once __DIR__ . '/../../app/Models/Product.php';
require_once __DIR__ . '/../../app/Helpers/Csrf.php';
$seller=SellerMiddleware::handle();
$products=(new Product())->getAllForSeller((int)$seller['id']);
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>My Products | ECLIPSE</title><link rel="stylesheet" href="/assets/css/admin.css"></head><body><h1>My Products</h1><p><a href="index.php">← Seller Studio</a> · <a href="product-create.php">+ Add product</a></p>
<table><thead><tr><th>Image</th><th>Name</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach($products as $p):?><tr><td><?php if($p['image']):?><img src="/<?=htmlspecialchars($p['image']);?>" alt=""><?php endif;?></td><td><?=htmlspecialchars($p['name']);?></td><td>₹<?=number_format((float)$p['price'],2);?></td><td><?=(int)$p['stock'];?></td><td><?=htmlspecialchars($p['status']);?></td><td><a href="product-edit.php?id=<?=(int)$p['id'];?>">Edit</a> <form method="POST" action="product-action.php" style="display:inline"><input type="hidden" name="_csrf" value="<?=htmlspecialchars(Csrf::token());?>"><input type="hidden" name="id" value="<?=(int)$p['id'];?>"><button name="action" value="delete" onclick="return confirm('Delete this product?')">Delete</button></form></td></tr><?php endforeach;?>
</tbody></table><?php if(!$products):?><p>No products yet. Add your first product.</p><?php endif;?></body></html>
