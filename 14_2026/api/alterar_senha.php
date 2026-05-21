<?php
require 'config.php';
exigirSessao();

$dados   = json_decode(file_get_contents('php://input'), true);
$novaSenha = trim($dados['novaSenha'] ?? '');
$usuario   = $_SESSION['user'];

if (!$novaSenha || strlen($novaSenha) < 6) {
    echo json_encode(['erro' => 'A senha deve ter no mínimo 6 caracteres']);
    exit;
}

$hash = hash('sha256', $novaSenha);
$stmt = $pdo->prepare("UPDATE usuarios SET pass_hash = ? WHERE user = ?");
$stmt->execute([$hash, $usuario]);

echo json_encode(['ok' => true]);
