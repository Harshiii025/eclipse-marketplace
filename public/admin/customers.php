<?php
require_once __DIR__ . '/../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../config/database.php';
AdminMiddleware::handle();
$db=(new Database())->connect();
$customers=$db->query("SELECT u.id,u.name,u.email,u.created_at,COUNT(o.id) AS order_count,COALESCE(SUM(CASE WHEN o.payment_status='paid' THEN o.total ELSE 0 END),0) AS paid_total FROM users u LEFT JOIN orders o ON o.user_id=u.id WHERE u.role='customer' GROUP BY u.id ORDER BY u.created_at DESC")->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Customers | ECLIPSE Admin</title><link rel="stylesheet" href="/assets/css/admin.css"></head><body><h1>Customers</h1><p><a href="../index.php">← Admin dashboard</a></p><table><thead><tr><th>Customer</th><th>Email</th><th>Joined</th><th>Orders</th><th>Paid total</th></tr></thead><tbody><?php foreach($customers as $c):?><tr><td><?=htmlspecialchars($c['name']);?></td><td><?=htmlspecialchars($c['email']);?></td><td><?=date('d M Y',strtotime($c['created_at']));?></td><td><?=(int)$c['order_count'];?></td><td>₹<?=number_format((float)$c['paid_total'],2);?></td></tr><?php endforeach;?></tbody></table><?php if(!$customers):?><p>No customers registered yet.</p><?php endif;?></body></html>