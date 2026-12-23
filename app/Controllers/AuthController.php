<?php

require_once __DIR__ . '/../Services/AuthService.php';
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Helpers/Csrf.php';

class AuthController
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function register(): void
    {
        Auth::startSession();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        if (!Csrf::verify($_POST['_csrf'] ?? null)) { http_response_code(419); exit('Session expired. Please refresh and try again.'); }
        try {
            $userId = $this->auth->register(
                $_POST['name'] ?? '',
                $_POST['email'] ?? '',
                $_POST['password'] ?? ''
            );

            header('Location: /login.php?registered=1');
            exit;

        } catch (Exception $e) {
            $_SESSION['auth_error'] = $e->getMessage();

            header('Location: /register.php');
            exit;
        }
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        if (!Csrf::verify($_POST['_csrf'] ?? null)) { http_response_code(419); exit('Session expired. Please refresh and try again.'); }
        $user = $this->auth->login(
            $_POST['email'] ?? '',
            $_POST['password'] ?? ''
        );

        if (!$user) {
            Auth::startSession();
            $_SESSION['auth_error'] = 'Invalid email or password. Please try again.';
            header('Location: /login.php');
            exit;
        }

        Auth::startSession();

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        if ($user['role'] === 'admin') {
            header('Location: /admin/');
            exit;
        }

        if ($user['role'] === 'seller') {
            header('Location: /seller/');
            exit;
        }

        header('Location: /');
        exit;
    }

    public function logout(): void
    {
        Auth::logout();

        header('Location: /');
        exit;
    }
}