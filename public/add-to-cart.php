<?php
require_once __DIR__ . '/../app/Controllers/ProductController.php';
require_once __DIR__ . '/../app/Helpers/Csrf.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$isAjax = ($_POST['ajax'] ?? '') === '1' || strtolower($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: shop.php'); exit; }
if (!Csrf::verify($_POST['_csrf'] ?? null)) {
    if ($isAjax) { header('Content-Type: application/json'); http_response_code(419); echo json_encode(['success'=>false,'message'=>'Session expired. Refresh the page and try again.']); exit; }
    http_response_code(419); exit('Session expired. Refresh the page and try again.');
}
$productId=(int)($_POST['product_id'] ?? 0);
$quantity=max(1,min(20,(int)($_POST['quantity'] ?? 1)));
$size=strtoupper(trim((string)($_POST['size'] ?? 'M')));
if (!in_array($size,['XS','S','M','L','XL','XXL'],true)) $size='M';
$product=(new ProductController())->show($productId);
if (!$product) {
    if ($isAjax) { header('Content-Type: application/json'); http_response_code(404); echo json_encode(['success'=>false,'message'=>'Product not found.']); exit; }
    header('Location: shop.php'); exit;
}
if ((int)$product['stock'] < 1 || (int)$product['stock'] < $quantity) {
    if ($isAjax) { header('Content-Type: application/json'); http_response_code(409); echo json_encode(['success'=>false,'message'=>'Not enough stock available.']); exit; }
    $_SESSION['cart_error']='Not enough stock available.';
    header('Location: shop.php'); exit;
}
if (!isset($_SESSION['cart'])) $_SESSION['cart']=[];
$found=false;
foreach ($_SESSION['cart'] as &$item) {
    if ((int)($item['id'] ?? 0)===$productId && ($item['size'] ?? 'M')===$size) {
        $newQuantity=(int)($item['quantity'] ?? 1)+$quantity;
        if ($newQuantity > (int)$product['stock']) {
            unset($item);
            if ($isAjax) { header('Content-Type: application/json'); http_response_code(409); echo json_encode(['success'=>false,'message'=>'Cart quantity exceeds available stock.']); exit; }
            header('Location: cart.php'); exit;
        }
        $item['quantity']=$newQuantity;
        $found=true;
        break;
    }
}
unset($item);
if (!$found) $_SESSION['cart'][]=['id'=>$productId,'name'=>$product['name'],'category'=>$product['category'] ?? '','price'=>(float)$product['price'],'image'=>$product['image'] ?? '','quantity'=>$quantity,'size'=>$size];
$totalItems=array_sum(array_map(static fn($i)=>(int)($i['quantity'] ?? 1),$_SESSION['cart']));
if ($isAjax) { header('Content-Type: application/json'); echo json_encode(['success'=>true,'totalItems'=>$totalItems,'message'=>'Added to your bag.']); exit; }
header('Location: cart.php'); exit;
