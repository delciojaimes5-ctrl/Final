<?php
session_start();
header('Content-Type: application/json');

// Limpar dados da sessão
$_SESSION = [];

// Apagar o cookie de sessão no browser
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

session_destroy();
echo json_encode(['ok' => true]);
