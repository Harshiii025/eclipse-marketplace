<?php
require_once __DIR__ . '/../app/Helpers/Csrf.php';
require_once __DIR__ . '/../config/database.php';
$success=isset($_GET['sent']);$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!Csrf::verify($_POST['_csrf'] ?? null)){http_response_code(419);exit('Session expired.');}
 $name=trim($_POST['name'] ?? '');$email=trim($_POST['email'] ?? '');
 $subject=trim($_POST['subject'] ?? '');$message=trim($_POST['message'] ?? '');
 if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||$subject===''||$message==='')$error='Please complete every field with a valid email.';
 else{
  $db=(new Database())->connect();$stmt=$db->prepare("INSERT INTO contact_messages (name,email,subject,message) VALUES (:name,:email,:subject,:message)");
  $stmt->execute(['name'=>$name,'email'=>$email,'subject'=>$subject,'message'=>$message]);
  header('Location: contact.php?sent=1');exit;
 }
}
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Contact | ECLIPSE</title><link rel="stylesheet" href="assets/css/variables.css"><link rel="stylesheet" href="assets/css/reset.css"><link rel="stylesheet" href="assets/css/components.css"><link rel="stylesheet" href="assets/css/style.css"></head><body><?php include __DIR__.'/partials/navbar.php';?>
<main class="auth-page"><section class="auth-container"><div class="auth-header"><p class="eyebrow">WE'RE HERE TO HELP</p><h1>Get in touch.</h1><p>Send a message to the ECLIPSE marketplace team.</p></div>
<?php if($success):?><div class="auth-message success">Your message has been received.</div><?php endif;?><?php if($error):?><div class="auth-message error"><?=htmlspecialchars($error);?></div><?php endif;?>
<form class="auth-form" method="POST"><?=Csrf::field();?>
<div class="form-group"><label>Your name</label><input name="name" required maxlength="120"></div>
<div class="form-group"><label>Email</label><input type="email" name="email" required maxlength="190"></div>
<div class="form-group"><label>Subject</label><input name="subject" required maxlength="180"></div>
<div class="form-group"><label>Message</label><textarea name="message" rows="5" required maxlength="5000"></textarea></div>
<button class="btn btn-primary">Send message</button></form></section></main><?php include __DIR__.'/partials/footer.php';?></body></html>
