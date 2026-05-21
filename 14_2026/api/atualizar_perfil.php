<?php
require 'config.php';
exigirSessao();

$dados        = json_decode(file_get_contents('php://input'), true);
$email        = trim($dados['email'] ?? '');
$novoUser     = trim($dados['nome']  ?? '');
$usuarioAtual = $_SESSION['user'];

if (!$novoUser) {
    echo json_encode(['ok' => false, 'erro' => 'O nome de utilizador não pode estar vazio']);
    exit;
}

if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'erro' => 'Email inválido']);
    exit;
}

// Verificar se o novo username já existe noutro registo
if ($novoUser !== $usuarioAtual) {
    $chk = $pdo->prepare("SELECT id FROM usuarios WHERE user = ?");
    $chk->execute([$novoUser]);
    if ($chk->fetch()) {
        echo json_encode(['ok' => false, 'erro' => 'Nome de utilizador já está em uso']);
        exit;
    }
}

$stmt = $pdo->prepare("UPDATE usuarios SET user = ?, email = ? WHERE user = ?");
$stmt->execute([$novoUser, $email ?: null, $usuarioAtual]);

// Actualizar sessão com o novo username
$_SESSION['user'] = $novoUser;

echo json_encode(['ok' => true]);
