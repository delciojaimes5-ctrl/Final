<?php
require 'config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$dados = json_decode(file_get_contents('php://input'), true);
$username = trim($dados['username'] ?? '');

if (!$username) {
    http_response_code(400);
    echo json_encode(['erro' => 'Digite seu nome de usuário']);
    exit;
}

// Buscar usuário e sua pergunta secreta
$stmt = $pdo->prepare("SELECT id, user, pergunta_secreta FROM usuarios WHERE user = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode(['erro' => 'Usuário não encontrado']);
    exit;
}

// Verificar se tem pergunta secreta cadastrada
if (empty($user['pergunta_secreta'])) {
    // Se não tiver, criar uma pergunta padrão
    $perguntaPadrao = 'Qual é o seu nome de usuário?';
    $stmt = $pdo->prepare("UPDATE usuarios SET pergunta_secreta = ?, resposta_secreta = ? WHERE id = ?");
    $stmt->execute([$perguntaPadrao, strtolower($username), $user['id']]);
    $user['pergunta_secreta'] = $perguntaPadrao;
}

echo json_encode([
    'ok' => true,
    'userId' => $user['id'],
    'pergunta' => $user['pergunta_secreta']
]);
?>