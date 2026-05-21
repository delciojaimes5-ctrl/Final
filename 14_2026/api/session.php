<?php
require 'config.php';

header('Content-Type: application/json');

if (isset($_SESSION['user']) && time() < ($_SESSION['expira'] ?? 0)) {
    $stmt = $pdo->prepare("SELECT email, nome_completo FROM usuarios WHERE user = ?");
    $stmt->execute([$_SESSION['user']]);
    $u = $stmt->fetch();

    echo json_encode([
        'ok'    => true,
        'user'  => $_SESSION['user'],
        'nome'  => $u['nome_completo'] ?: $_SESSION['user'],
        'email' => $u['email'] ?? ''
    ]);
} else {
    echo json_encode([
        'ok'   => false,
        'erro' => 'Sessão expirada'
    ]);
}
