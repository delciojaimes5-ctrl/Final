<?php
require 'config.php';
exigirSessao();

$dados    = json_decode(file_get_contents('php://input'), true);
$pergunta = trim($dados['pergunta'] ?? '');
$resposta = strtolower(trim($dados['resposta'] ?? ''));

if (!$pergunta || !$resposta) {
    echo json_encode(['erro' => 'Pergunta e resposta são obrigatórias']);
    exit;
}

$stmt = $pdo->prepare("UPDATE usuarios SET pergunta_secreta = ?, resposta_secreta = ? WHERE user = ?");
$stmt->execute([$pergunta, $resposta, $_SESSION['user']]);

echo json_encode(['ok' => true]);
