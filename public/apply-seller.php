<?php
require_once __DIR__ . '/../app/Helpers/Auth.php';
require_once __DIR__ . '/../app/Helpers/Csrf.php';
require_once __DIR__ . '/../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../app/Models/Seller.php';
AuthMiddleware::requireLogin();
$user=Auth::user();
if(($user['role'] ?? '')==='admin'){header('Location: /admin/');exit;}
$model=new Seller();
$existing=$model->findByUserId((int)$user['id']);
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!Csrf::verify($_POST['_csrf'] ?? null)){http_response_code(419);exit('Session expired. Refresh and try again.');}
    if($existing){$error='You have already submitted a seller application.';}
    else{
        try{$model->apply((int)$user['id'],$_POST);$_SESSION['user']['role']='seller';header('Location: /seller/');exit;}
        catch(Throwable $e){$error=$e->getMessage();}
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sell on ECLIPSE</title><link rel="stylesheet" href="assets/css/variables.css"><link rel="stylesheet" href="assets/css/reset.css"><link rel="stylesheet" href="assets/css/components.css"><link rel="stylesheet" href="assets/css/style.css"></head><body><?php include __DIR__.'/partials/navbar.php'; ?>
<main class="auth-page"><section class="auth-container"><div class="auth-header"><p class="eyebrow">INDEPENDENT STORES, ONE MARKETPLACE</p><h1>Bring your store to ECLIPSE.</h1><p>Apply to become a seller. Your store will be reviewed before products can go live.</p></div>
<?php if($error):?><div class="auth-message error"><?=htmlspecialchars($error);?></div><?php endif;?>
<?php if($existing):?><p>Your application is currently <strong><?=htmlspecialchars($existing['status']);?></strong>.</p><?php else:?>
<form class="auth-form" method="POST"><?=Csrf::field();?>
<div class="form-group"><label>Store name</label><input name="store_name" required maxlength="150"></div>
<div class="form-group"><label>Store URL name</label><input name="slug" required placeholder="your-store-name" pattern="[A-Za-z0-9-]+"></div>
<div class="form-group"><label>About your store</label><textarea name="description" rows="3"></textarea></div>
<div class="form-group"><label>Phone</label><input name="phone" type="tel"></div>
<div class="form-group"><label>Store address</label><textarea name="address" rows="2"></textarea></div>
<div class="form-group"><label>City</label><input name="city"></div>
<div class="form-group"><label>State</label><input name="state"></div>
<button class="btn btn-primary" type="submit">Submit seller application</button>
</form><?php endif;?></section></main><?php include __DIR__.'/partials/footer.php';?></body></html>
