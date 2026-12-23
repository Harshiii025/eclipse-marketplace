<?php
require_once __DIR__ . '/../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../app/Helpers/Csrf.php';
require_once __DIR__ . '/../../config/database.php';
AdminMiddleware::handle();$db=(new Database())->connect();
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!Csrf::verify($_POST['_csrf'] ?? null)){http_response_code(419);exit('Session expired.');}$id=(int)($_POST['id'] ?? 0);$status=$_POST['status'] ?? '';if($id>0&&in_array($status,['new','read','closed'],true)){$q=$db->prepare("UPDATE contact_messages SET status=:status WHERE id=:id");$q->execute(['status'=>$status,'id'=>$id]);}header('Location: messages.php');exit;}
$messages=$db->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Contact messages | ECLIPSE Admin</title><link rel="stylesheet" href="/assets/css/admin.css"></head><body><h1>Contact messages</h1><p><a href="../index.php">← Admin dashboard</a></p><?php foreach($messages as $m):?><article class="message-card"><p><strong><?=htmlspecialchars($m['subject']);?></strong> · <?=htmlspecialchars($m['status']);?></p><p><?=nl2br(htmlspecialchars($m['message']));?></p><small><?=htmlspecialchars($m['name']);?> · <?=htmlspecialchars($m['email']);?> · <?=htmlspecialchars($m['created_at']);?></small><form method="POST"><?=Csrf::field();?><input type="hidden" name="id" value="<?=(int)$m['id'];?>"><select name="status"><option value="new" <?=$m['status']==='new'?'selected':'';?>>New</option><option value="read" <?=$m['status']==='read'?'selected':'';?>>Read</option><option value="closed" <?=$m['status']==='closed'?'selected':'';?>>Closed</option></select><button>Update</button></form></article><?php endforeach;?><?php if(!$messages):?><p>No messages yet.</p><?php endif;?></body></html>
