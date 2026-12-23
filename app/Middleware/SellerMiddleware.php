<?php
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Models/Seller.php';

class SellerMiddleware
{
    public static function handle(): array
    {
        Auth::startSession();
        $user=Auth::user();
        if(!$user){ header('Location: /login.php'); exit; }
        if(($user['role'] ?? '')!=='seller'){ http_response_code(403); exit('Seller access only.'); }
        $seller=(new Seller())->findByUserId((int)$user['id']);
        if(!$seller){ http_response_code(403); exit('Seller profile not found.'); }
        if($seller['status']!=='approved'){
            http_response_code(200);
            echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Seller application | ECLIPSE</title><link rel="stylesheet" href="/assets/css/admin.css"><body><h1>Thanks for applying to ECLIPSE.</h1><p>Your store application is <strong>'.htmlspecialchars($seller['status']).'</strong>. Seller tools will unlock after admin approval.</p><p><a href="/">Back to marketplace</a> · <a href="/logout.php">Sign out</a></p></body></html>';
            exit;
        }
        return $seller;
    }
}
