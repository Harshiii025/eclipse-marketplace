<?php
require_once __DIR__ . '/../app/Helpers/Csrf.php';
require_once __DIR__ . '/../config/database.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: index.php#newsletter');exit;}
if(!Csrf::verify($_POST['_csrf'] ?? null)){http_response_code(419);exit('Session expired. Refresh and try again.');}
$email=strtolower(trim($_POST['email'] ?? ''));
if(!filter_var($email,FILTER_VALIDATE_EMAIL)){header('Location: index.php?newsletter=invalid#newsletter');exit;}
try{
 $db=(new Database())->connect();
 $stmt=$db->prepare("INSERT INTO newsletter_subscribers (email) VALUES (:email)");
 $stmt->execute(['email'=>$email]);
 header('Location: index.php?newsletter=subscribed#newsletter');exit;
}catch(PDOException $e){
 if($e->getCode()==='23000'){header('Location: index.php?newsletter=exists#newsletter');exit;}
 http_response_code(500);exit('Unable to save your subscription right now.');
}
