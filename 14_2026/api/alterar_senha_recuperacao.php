<?php
require 'config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$dados = json_decode(file_get_contents('php://input'), true);
$userId = $dados['userId'] ?? '';
$novaSenha = trim($dados['novaSenha'] ?? '');

if (!$userId || !$novaSenha) {
    http_response_code(400);
    echo json_encode(['erro' => 'Dados incompletos']);
    exit;
}

if (strlen($novaSenha) < 6) {
    http_response_code(400);
    echo json_encode(['erro' => 'A senha deve ter no mínimo 6 caracteres']);
    exit;
}

// Gerar hash SHA256 (mesmo padrão do seu login)
$hash = hash('sha256', $novaSenha);

// Atualizar senha
$stmt = $pdo->prepare("UPDATE usuarios SET pass_hash = ? WHERE id = ?");
$result = $stmt->execute([$hash, $userId]);

if ($result && $stmt->rowCount() > 0) {
    // Limpar tentativas de login deste usuário
    $stmt = $pdo->prepare("DELETE FROM tentativas_login WHERE user = (SELECT user FROM usuarios WHERE id = ?)");
    $stmt->execute([$userId]);
    
    echo json_encode(['ok' => true]);
} else {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro ao alterar senha']);
}
?>