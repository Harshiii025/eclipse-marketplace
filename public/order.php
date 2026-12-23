<?php
require_once __DIR__ . '/../app/Helpers/Auth.php';
require_once __DIR__ . '/../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../app/Models/Order.php';
require_once __DIR__ . '/../app/Helpers/Csrf.php';
AuthMiddleware::requireLogin();
$user=Auth::user();
$id=(int)($_GET['id'] ?? 0);
$model=new Order();
$order=$model->findByUserId($id,(int)$user['id']);
if(!$order){http_response_code(404);exit('Order not found.');}
$items=$model->getItems($id);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= htmlspecialchars($order['order_number']); ?> | ECLIPSE</title><link rel="stylesheet" href="assets/css/variables.css"><link rel="stylesheet" href="assets/css/reset.css"><link rel="stylesheet" href="assets/css/components.css"><link rel="stylesheet" href="assets/css/style.css"></head><body><?php include __DIR__ . '/partials/navbar.php'; ?>
<main class="order-page container"><a href="account.php" class="checkout-back">← My account</a><?php if (in_array($order['status'], ['pending','confirmed'], true)): ?><form method="POST" action="cancel-order.php" onsubmit="return confirm('Cancel this order?')"><?=Csrf::field();?><input type="hidden" name="order_id" value="<?=$id;?>"><button class="btn btn-secondary" type="submit">Cancel order</button></form><?php endif; ?>
<?php if (!empty($_SESSION['order_notice'])): ?><div class="auth-message"><?=htmlspecialchars($_SESSION['order_notice']);unset($_SESSION['order_notice']);?></div><?php endif; ?>
<header class="account-heading"><p class="eyebrow">ORDER DETAILS</p><h1><?= htmlspecialchars($order['order_number']); ?></h1><p>Placed <?= date('d M Y',strtotime($order['created_at'])); ?> · <?= htmlspecialchars(ucfirst($order['status'])); ?></p></header>
<section class="order-detail-layout"><div class="order-detail-items"><h2>Items</h2><?php foreach($items as $item): ?><article class="order-detail-item"><?php if($item['product_image']): ?><img src="<?= htmlspecialchars($item['product_image']); ?>" alt=""><?php endif; ?><div><strong><?= htmlspecialchars($item['product_name']); ?></strong><p>Size <?= htmlspecialchars($item['size']); ?> · Qty <?= (int)$item['quantity']; ?></p><small>₹<?= number_format((float)$item['product_price'],2); ?> each</small></div><strong>₹<?= number_format((float)$item['subtotal'],2); ?></strong></article><?php endforeach; ?></div>
<aside class="checkout-summary"><h2>Payment summary</h2><div class="checkout-line"><span>Subtotal</span><strong>₹<?= number_format((float)$order['subtotal'],2); ?></strong></div><div class="checkout-line"><span>Shipping</span><strong>₹<?= number_format((float)$order['shipping_fee'],2); ?></strong></div><div class="checkout-total"><span>Total</span><strong>₹<?= number_format((float)$order['total'],2); ?></strong></div><p>Payment: Cash on Delivery</p><p>Payment status: <?= htmlspecialchars(ucfirst($order['payment_status'])); ?></p><h3>Deliver to</h3><p><?= nl2br(htmlspecialchars($order['shipping_name']."\n".$order['shipping_address']."\n".$order['shipping_city'].", ".$order['shipping_state']." ".$order['shipping_pincode']."\n".$order['shipping_phone'])); ?></p></aside></section></main><?php include __DIR__ . '/partials/footer.php'; ?></body></html>
