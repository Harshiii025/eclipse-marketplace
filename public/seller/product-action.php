<?php
require_once __DIR__ . '/../../app/Middleware/SellerMiddleware.php';
require_once __DIR__ . '/../../app/Models/Product.php';
require_once __DIR__ . '/../../app/Helpers/Csrf.php';
$seller=SellerMiddleware::handle();
if($_SERVER['REQUEST_METHOD']!=='POST'||!Csrf::verify($_POST['_csrf'] ?? null)){http_response_code(419);exit('Invalid request. Refresh and try again.');}
$id=(int)($_POST['id'] ?? 0);$action=$_POST['action'] ?? '';
if($id<=0||$action!=='delete'){http_response_code(400);exit('Invalid action.');}
(new Product())->deleteForSeller((int)$seller['id'],$id);
header('Location: products.php');exit;
