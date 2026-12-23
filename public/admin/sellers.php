<?php
require_once __DIR__ . '/../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../app/Models/Seller.php';
require_once __DIR__ . '/../../app/Helpers/Csrf.php';
AdminMiddleware::handle();
$sellers=(new Seller())->all();
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sellers | ECLIPSE Admin</title><link rel="stylesheet" href="/assets/css/admin.css"></head><body><h1>Seller applications</h1><p><a href="../index.php">← Admin dashboard</a></p><table><thead><tr><th>Store</th><th>Owner</th><th>Contact</th><th>Location</th><th>Status</th><th>Review</th></tr></thead><tbody>
<?php foreach($sellers as $s):?><tr><td><?=htmlspecialchars($s['store_name']);?><br><small>/<?=htmlspecialchars($s['slug']);?></small></td><td><?=htmlspecialchars($s['owner_name']);?><br><small><?=htmlspecialchars($s['owner_email']);?></small></td><td><?=htmlspecialchars($s['phone'] ?? '—');?></td><td><?=htmlspecialchars(trim(($s['city'] ?? '').', '.($s['state'] ?? ''),', '));?></td><td><?=htmlspecialchars($s['status']);?></td><td><form method="POST" action="sellers-action.php"><?=Csrf::field();?> <input type="hidden" name="id" value="<?=(int)$s['id'];?>"><button name="status" value="approved">Approve</button> <button name="status" value="rejected">Reject</button> <button name="status" value="suspended">Suspend</button></form></td></tr><?php endforeach;?>
</tbody></table></body></html>
