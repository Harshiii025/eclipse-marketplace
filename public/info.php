<?php
$pages=[
 'shipping'=>['Shipping information','Shipping is ₹99 for orders below ₹1,999. Orders with a subtotal of ₹1,999 or more currently qualify for free shipping. Delivery estimates are not yet integrated into ECLIPSE checkout.'],
 'returns'=>['Returns and exchanges','A self-service returns workflow is not currently available. Please use the Contact page before returning an item so the marketplace team can review the request with the relevant seller.'],
 'privacy'=>['Privacy overview','ECLIPSE stores account details, delivery information, order records, contact messages and newsletter subscriptions in its marketplace database. Passwords are stored as password hashes. Do not submit payment card details through ECLIPSE forms.'],
 'terms'=>['Marketplace terms','ECLIPSE connects customers with independent sellers. Product availability and descriptions are provided by the marketplace catalogue. Checkout currently supports Cash on Delivery only. Sellers must have an approved account before their listings can be published.']
];
$key=$_GET['page'] ?? 'shipping';$page=$pages[$key] ?? null;
if(!$page){http_response_code(404);exit('Page not found.');}
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=htmlspecialchars($page[0]);?> | ECLIPSE</title><link rel="stylesheet" href="assets/css/variables.css"><link rel="stylesheet" href="assets/css/reset.css"><link rel="stylesheet" href="assets/css/components.css"><link rel="stylesheet" href="assets/css/style.css"></head><body><?php include __DIR__.'/partials/navbar.php';?><main class="container info-page"><p class="eyebrow">ECLIPSE / INFORMATION</p><h1><?=htmlspecialchars($page[0]);?></h1><p><?=htmlspecialchars($page[1]);?></p><p class="info-note">These are current marketplace information notes. Review and update policy wording before commercial launch.</p><a class="btn btn-secondary" href="contact.php">Contact ECLIPSE</a></main><?php include __DIR__.'/partials/footer.php';?></body></html>
