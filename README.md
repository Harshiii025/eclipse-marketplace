# ECLIPSE Marketplace

A PHP + MySQL multi-vendor fashion marketplace for independent clothing brands and local stores.

## Stack
- PHP 8.1+ (PDO)
- MySQL 8+ / MariaDB
- HTML5, CSS3 and Vanilla JavaScript
- MVC-style controllers, models, middleware and helpers

## Local setup (XAMPP)
1. Copy/clone this repository into `C:\xampp\htdocs\eclipse-marketplace`.
2. Start Apache and MySQL from XAMPP.
3. Open phpMyAdmin and import `database/schema.sql`. This creates the `eclipse_marketplace` database and starter categories.
4. Check `config/database.php`. Defaults: host `localhost`, database `eclipse_marketplace`, user `root`, blank password. Update if your MySQL credentials differ.
5. Open `http://localhost/eclipse-marketplace/public/`.

Alternative PHP development server from the repository root:
```bash
php -S localhost:8000 -t public
```
Then open `http://localhost:8000`.

## First administrator account
1. Register a normal account through the website.
2. In phpMyAdmin, select `eclipse_marketplace` and run:
```sql
UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';
```
3. Sign out and sign back in. Open `/admin/`.
Do not use a public default administrator password.

## Main workflows
- Customers: register, browse/search/filter products, add items to the session cart, checkout with Cash on Delivery, view order history, cancel eligible unshipped orders subscribe to the newsletter and send contact messages.
- Sellers: create a customer account, apply at `/apply-seller.php`, wait for admin approval, then manage products, store profile, storefront and order visibility in `/seller/`. Seller-submitted products are inactive until an administrator approves them in Products.
- Administrators: manage products, categories and orders; review seller applications; view customers, contact messages and dashboard metrics.

## Checkout and payments
Checkout currently supports Cash on Delivery. Online gateway integration (Razorpay/Stripe), webhooks, refunds and live payment reconciliation are not configured. Do not mark an online payment as paid manually unless payment has actually been received.
Shipping is free for cart subtotals of ₹1,999 or more; otherwise ₹99. Stock is checked and decremented inside a database transaction when an order is placed.

## Product images
Seller uploads accept JPG, PNG and WebP up to 3 MB and are stored in `public/assets/images/products/`. Ensure PHP `file_uploads` is enabled and the directory is writable by the web server.

## Notes before deployment
- Change database credentials and use HTTPS.
- Configure secure session cookies and production error logging.
- Add a real payment gateway and webhook verification before accepting online payments.
- Configure email delivery for order notifications and password reset.
- Review shipping, tax, privacy, terms, returns and seller policies.
- Run the app against a fresh database and test customer, seller and admin flows before production.