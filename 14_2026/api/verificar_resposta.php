<?php
require 'config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$dados = json_decode(file_get_contents('php://input'), true);
$userId = $dados['userId'] ?? '';
$resposta = strtolower(trim($dados['resposta'] ?? ''));

if (!$userId || !$resposta) {
    http_response_code(400);
    echo json_encode(['erro' => 'Dados incompletos']);
    exit;
}

// Buscar resposta secreta
$stmt = $pdo->prepare("SELECT resposta_secreta FROM usuarios WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode(['erro' => 'Usuário não encontrado']);
    exit;
}

// Verificar resposta (case-insensitive)
if (strtolower($user['resposta_secreta']) !== $resposta) {
    http_response_code(401);
    echo json_encode(['erro' => 'Resposta incorreta']);
    exit;
}

echo json_encode(['ok' => true]);
?>