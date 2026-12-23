<?php
require_once __DIR__ . '/../../app/Middleware/SellerMiddleware.php';
require_once __DIR__ . '/../../app/Models/Seller.php';
require_once __DIR__ . '/../../app/Helpers/Csrf.php';
$seller=SellerMiddleware::handle();$user=Auth::user();$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!Csrf::verify($_POST['_csrf'] ?? null)){http_response_code(419);exit('Session expired.');}
 try{(new Seller())->updateProfile((int)$seller['id'],(int)$user['id'],$_POST);header('Location: profile.php?saved=1');exit;}
 catch(Throwable $e){$error=$e->getMessage();}
}
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Store profile | ECLIPSE</title><link rel="stylesheet" href="/assets/css/admin.css"></head><body><h1>Store profile</h1><p><a href="index.php">← Seller Studio</a> · <a href="/store.php?slug=<?=urlencode($seller['slug']);?>">View public store</a></p><?php if(isset($_GET['saved'])):?><p>Profile updated.</p><?php endif;?><?php if($error):?><p><?=htmlspecialchars($error);?></p><?php endif;?>
<form method="POST"><?=Csrf::field();?>
<p><label>Store name</label><input name="store_name" required value="<?=htmlspecialchars($seller['store_name']);?>"></p>
<p><label>Store URL slug</label><input name="slug" required value="<?=htmlspecialchars($seller['slug']);?>"></p>
<p><label>Description</label><textarea name="description" rows="4"><?=htmlspecialchars($seller['description'] ?? '');?></textarea></p>
<p><label>Phone</label><input name="phone" value="<?=htmlspecialchars($seller['phone'] ?? '');?>"></p>
<p><label>Address</label><textarea name="address" rows="2"><?=htmlspecialchars($seller['address'] ?? '');?></textarea></p>
<p><label>City</label><input name="city" value="<?=htmlspecialchars($seller['city'] ?? '');?>"></p>
<p><label>State</label><input name="state" value="<?=htmlspecialchars($seller['state'] ?? '');?>"></p><button>Save profile</button></form></body></html>