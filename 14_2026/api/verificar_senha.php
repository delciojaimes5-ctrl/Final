<?php
require 'config.php';
exigirSessao();

$dados = json_decode(file_get_contents('php://input'), true);
$senha = trim($dados['senha'] ?? '');

if (!$senha) {
    echo json_encode(['ok' => false, 'erro' => 'Senha não fornecida']);
    exit;
}

$hash = hash('sha256', $senha);
$stmt = $pdo->prepare("SELECT id FROM usuarios WHERE user = ? AND pass_hash = ?");
$stmt->execute([$_SESSION['user'], $hash]);

echo json_encode(['ok' => (bool)$stmt->fetch()]);
