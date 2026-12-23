<?php
require_once __DIR__ . '/../app/Helpers/Auth.php';
require_once __DIR__ . '/../app/Helpers/Csrf.php';
require_once __DIR__ . '/../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../app/Models/Order.php';
require_once __DIR__ . '/../app/Controllers/ProductController.php';

Auth::startSession();
AuthMiddleware::requireLogin();

$user = Auth::user();
$productController = new ProductController();
foreach (($_SESSION['cart'] ?? []) as &$cartItem) {
    $freshProduct = $productController->show((int)($cartItem['id'] ?? 0));
    if ($freshProduct) {
        $cartItem['name'] = $freshProduct['name'];
        $cartItem['price'] = (float)$freshProduct['price'];
        $cartItem['image'] = $freshProduct['image'] ?? '';
        $cartItem['category'] = $freshProduct['category'] ?? '';
    }
}
unset($cartItem);
$cart = $_SESSION['cart'] ?? [];
$error = $_SESSION['checkout_error'] ?? '';
unset($_SESSION['checkout_error']);
$success = isset($_GET['success']);
$orderNumber = $_SESSION['last_order_number'] ?? '';
unset($_SESSION['last_order_number']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf'] ?? null)) {
        http_response_code(419);
        exit('Your session expired. Please refresh and try again.');
    }
    try {
        $order = new Order();
        $number = $order->placeOrder((int)$user['id'], $cart, $_POST);
        $_SESSION['cart'] = [];
        $_SESSION['last_order_number'] = $number;
        header('Location: checkout.php?success=1');
        exit;
    } catch (Throwable $e) {
        $_SESSION['checkout_error'] = $e->getMessage();
        header('Location: checkout.php');
        exit;
    }
}

$subtotal = 0.0;
foreach ($cart as $item) $subtotal += (float)($item['price'] ?? 0) * max(1,(int)($item['quantity'] ?? 1));
$shipping = $subtotal >= 1999 ? 0 : 99;
$total = $subtotal + $shipping;
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Checkout | ECLIPSE</title>
<link rel="stylesheet" href="assets/css/variables.css"><link rel="stylesheet" href="assets/css/reset.css"><link rel="stylesheet" href="assets/css/components.css"><link rel="stylesheet" href="assets/css/style.css">
</head><body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
<main class="checkout-page container">
<?php if ($success): ?>
<section class="checkout-success">
<p class="eyebrow">ORDER CONFIRMED</p><h1>Thank you for shopping ECLIPSE.</h1>
<p>Your order <strong><?= htmlspecialchars($orderNumber); ?></strong> has been placed with Cash on Delivery.</p>
<a class="btn btn-primary" href="account.php">View your orders</a>
<a class="btn btn-secondary" href="shop.php">Continue shopping</a>
</section>
<?php elseif (!$cart): ?>
<section class="cart-empty"><h1>Your bag is empty.</h1><p>Add something before checking out.</p><a class="btn btn-primary" href="shop.php">Explore the collection</a></section>
<?php else: ?>
<header class="checkout-heading"><p class="eyebrow">ALMOST YOURS</p><h1>Checkout</h1><p>Complete your delivery details to place your order.</p></header>
<?php if ($error): ?><div class="auth-message error"><?= htmlspecialchars($error); ?></div><?php endif; ?>
<div class="checkout-layout">
<form class="checkout-form" method="POST" action="checkout.php">
<?= Csrf::field(); ?>
<h2>Delivery information</h2>
<div class="checkout-fields">
<div class="form-group"><label for="name">Full name</label><input id="name" name="name" value="<?= htmlspecialchars($user['name'] ?? ''); ?>" required maxlength="120"></div>
<div class="form-group"><label for="phone">Phone number</label><input id="phone" name="phone" type="tel" required maxlength="16" placeholder="10-digit mobile number"></div>
<div class="form-group full"><label for="address">House no. and street</label><textarea id="address" name="address" rows="3" required maxlength="1000"></textarea></div>
<div class="form-group"><label for="city">City</label><input id="city" name="city" required maxlength="100"></div>
<div class="form-group"><label for="state">State</label><input id="state" name="state" required maxlength="100"></div>
<div class="form-group"><label for="pincode">PIN code</label><input id="pincode" name="pincode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></div>
<div class="form-group full"><label for="notes">Delivery note (optional)</label><textarea id="notes" name="notes" rows="2" maxlength="500"></textarea></div>
</div>
<h2>Payment method</h2>
<label class="payment-choice"><input type="radio" name="payment_method" value="cod" checked> Cash on Delivery <span>Pay when your order arrives.</span></label>
<p class="checkout-disclaimer">Online payments are not enabled yet. This checkout currently supports Cash on Delivery only.</p>
<button class="btn btn-primary checkout-submit" type="submit">Place order · ₹<?= number_format($total,2); ?></button>
</form>
<aside class="checkout-summary"><p class="eyebrow">YOUR ORDER</p><h2>Order summary</h2>
<?php foreach ($cart as $item): ?><div class="checkout-line"><span><?= htmlspecialchars($item['name'] ?? 'Product'); ?> × <?= (int)($item['quantity'] ?? 1); ?></span><strong>₹<?= number_format((float)($item['price'] ?? 0) * (int)($item['quantity'] ?? 1),2); ?></strong></div><?php endforeach; ?>
<div class="checkout-line"><span>Subtotal</span><strong>₹<?= number_format($subtotal,2); ?></strong></div>
<div class="checkout-line"><span>Shipping</span><strong><?= $shipping ? '₹'.number_format($shipping,2) : 'Free'; ?></strong></div>
<div class="checkout-total"><span>Total</span><strong>₹<?= number_format($total,2); ?></strong></div>
<a href="cart.php" class="checkout-back">← Return to bag</a>
</aside>
</div>
<?php endif; ?>
</main>
<?php include __DIR__ . '/partials/footer.php'; ?>
</body></html>
