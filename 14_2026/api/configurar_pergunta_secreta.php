<?php
require 'config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Verificar se usuário está logado
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['erro' => 'Não autorizado']);
    exit;
}

$dados = json_decode(file_get_contents('php://input'), true);
$pergunta = trim($dados['pergunta'] ?? '');
$resposta = strtolower(trim($dados['resposta'] ?? ''));

if (!$pergunta || !$resposta) {
    http_response_code(400);
    echo json_encode(['erro' => 'Pergunta e resposta são obrigatórias']);
    exit;
}

// Atualizar pergunta secreta do usuário logado
$stmt = $pdo->prepare("UPDATE usuarios SET pergunta_secreta = ?, resposta_secreta = ? WHERE user = ?");
$result = $stmt->execute([$pergunta, $resposta, $_SESSION['user']]);

if ($result) {
    echo json_encode(['ok' => true, 'mensagem' => 'Pergunta secreta configurada com sucesso!']);
} else {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro ao configurar pergunta secreta']);
}
?>