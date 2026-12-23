<?php
require_once __DIR__ . '/../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../app/Models/Seller.php';
require_once __DIR__ . '/../../app/Helpers/Csrf.php';
AdminMiddleware::handle();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed.');}
$id=(int)($_POST['id'] ?? 0);$status=$_POST['status'] ?? '';
if($id<=0||!in_array($status,['approved','rejected','suspended'],true)){http_response_code(400);exit('Invalid seller action.');}
(new Seller())->updateStatus($id,$status);
header('Location: sellers.php');exit;
