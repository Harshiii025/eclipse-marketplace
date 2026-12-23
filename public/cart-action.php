<?php

session_start();
require_once __DIR__ . '/../app/Helpers/Csrf.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (!Csrf::verify($_POST['_csrf'] ?? null)) { http_response_code(419); exit('Session expired. Refresh and try again.'); }

$cart = &$_SESSION['cart'];

$action = $_POST['action'] ?? '';
$index = isset($_POST['index'])
    ? (int) $_POST['index']
    : -1;


/*
|--------------------------------------------------------------------------
| Validate Cart Item
|--------------------------------------------------------------------------
*/

if (!isset($cart[$index])) {
    header("Location: cart.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| Make Sure Quantity Exists
|--------------------------------------------------------------------------
*/

if (!isset($cart[$index]['quantity'])) {
    $cart[$index]['quantity'] = 1;
}


/*
|--------------------------------------------------------------------------
| Cart Actions
|--------------------------------------------------------------------------
*/

switch ($action) {


    /*
    |--------------------------------------------------------------------------
    | Increase Quantity
    |--------------------------------------------------------------------------
    */

    case 'increase':

        $currentQuantity=(int)$cart[$index]['quantity'];
        $productId=(int)($cart[$index]['id'] ?? 0);
        require_once __DIR__ . '/../app/Controllers/ProductController.php';
        $currentProduct=(new ProductController())->show($productId);
        if (!$currentProduct || $currentQuantity >= (int)$currentProduct['stock'] || $currentQuantity >= 20) {
            $_SESSION['cart_error']='Maximum available quantity reached for this product.';
            break;
        }
        $cart[$index]['quantity']++;

        break;


    /*
    |--------------------------------------------------------------------------
    | Decrease Quantity
    |--------------------------------------------------------------------------
    */

    case 'decrease':

        $cart[$index]['quantity']--;

        /*
        | If quantity reaches 0,
        | remove the product completely.
        */

        if ($cart[$index]['quantity'] <= 0) {
            unset($cart[$index]);

            $cart = array_values($cart);
        }

        break;


    /*
    |--------------------------------------------------------------------------
    | Remove Product
    |--------------------------------------------------------------------------
    */

    case 'remove':

        unset($cart[$index]);

        /*
        | Re-index array after removing item.
        */

        $cart = array_values($cart);

        break;
}


/*
|--------------------------------------------------------------------------
| Return To Cart
|--------------------------------------------------------------------------
*/

header("Location: cart.php");
exit;