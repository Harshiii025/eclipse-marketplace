<?php
require_once __DIR__ . '/../app/Helpers/Auth.php';
require_once __DIR__ . '/../app/Helpers/Csrf.php';
require_once __DIR__ . '/../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../app/Models/Order.php';
AuthMiddleware::requireLogin();
if($_SERVER['REQUEST_METHOD']!=='POST'||!Csrf::verify($_POST['_csrf'] ?? null)){http_response_code(419);exit('Invalid request.');}
$user=Auth::user();$id=(int)($_POST['order_id'] ?? 0);
$cancelled=(new Order())->cancelByUser($id,(int)$user['id']);
$_SESSION['order_notice']=$cancelled?'Your order has been cancelled.':'This order can no longer be cancelled.';
header('Location: order.php?id='.$id);exit;
