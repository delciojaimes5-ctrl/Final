<?php
require 'config.php';
exigirSessao();

$dados = json_decode(file_get_contents('php://input'), true);
$usuario = $_SESSION['user'];

$nome = trim($dados['nome'] ?? '');
$email = trim($dados['email'] ?? '');
$telefone = trim($dados['telefone'] ?? '');
$nif = trim($dados['nif'] ?? '');
$endereco = trim($dados['endereco'] ?? '');
$logotipo = $dados['logotipo'] ?? null;

// Buscar o ID do usuário
$stmt = $pdo->prepare("SELECT id FROM usuarios WHERE user = ?");
$stmt->execute([$usuario]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['erro' => 'Usuário não encontrado']);
    exit;
}

$userId = $user['id'];

// Verificar se já existe empresa cadastrada
$stmt = $pdo->prepare("SELECT id FROM empresas WHERE usuario_id = ?");
$stmt->execute([$userId]);
$existente = $stmt->fetch();

if ($existente) {
    // Atualizar empresa existente
    $stmt = $pdo->prepare("
        UPDATE empresas 
        SET nome = ?, email = ?, telefone = ?, nif = ?, endereco = ?, logotipo = ?
        WHERE usuario_id = ?
    ");
    $stmt->execute([$nome, $email, $telefone, $nif, $endereco, $logotipo, $userId]);
} else {
    // Inserir nova empresa
    $stmt = $pdo->prepare("
        INSERT INTO empresas (usuario_id, nome, email, telefone, nif, endereco, logotipo)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $nome, $email, $telefone, $nif, $endereco, $logotipo]);
}

echo json_encode(['ok' => true]);
?>