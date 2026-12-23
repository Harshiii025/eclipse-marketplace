<?php
require_once __DIR__ . '/../app/Models/Seller.php';
require_once __DIR__ . '/../app/Models/Product.php';
$slug=trim($_GET['slug'] ?? '');
$seller=(new Seller())->findBySlug($slug);
if(!$seller){http_response_code(404);exit('Store not found.');}
$products=(new Product())->getBySellerId((int)$seller['id']);
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=htmlspecialchars($seller['store_name']);?> | ECLIPSE</title><link rel="stylesheet" href="assets/css/variables.css"><link rel="stylesheet" href="assets/css/reset.css"><link rel="stylesheet" href="assets/css/components.css"><link rel="stylesheet" href="assets/css/style.css"></head><body><?php include __DIR__.'/partials/navbar.php';?>
<main class="shop-page"><section class="shop-hero"><p class="eyebrow">INDEPENDENT STORE / ECLIPSE</p><h1><?=htmlspecialchars($seller['store_name']);?></h1><p><?=nl2br(htmlspecialchars($seller['description'] ?? 'Discover this independent store on ECLIPSE.'));?></p><p><?=htmlspecialchars(trim(($seller['city'] ?? '').', '.($seller['state'] ?? ''),', '));?></p></section>
<section class="shop-content"><div class="shop-products"><div class="shop-products-header"><p><?=count($products);?> Products</p></div><div class="product-grid"><?php foreach($products as $product):?><article class="product-card"><a class="product-image-link" href="product.php?id=<?=(int)$product['id'];?>"><div class="product-image"><?php if($product['image']):?><img src="<?=htmlspecialchars($product['image']);?>" alt="<?=htmlspecialchars($product['name']);?>"><?php else:?><div class="product-image-placeholder">ECLIPSE</div><?php endif;?></div></a><div class="product-info"><h3><a href="product.php?id=<?=(int)$product['id'];?>"><?=htmlspecialchars($product['name']);?></a></h3><p><?=htmlspecialchars($product['category_name'] ?? '');?></p><strong>₹<?=number_format((float)$product['price'],2);?></strong></div></article><?php endforeach;?></div><?php if(!$products):?><p>This store is preparing its first collection.</p><?php endif;?></div></section></main><?php include __DIR__.'/partials/footer.php';?></body></html>
