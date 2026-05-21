<?php
require 'config.php';

$dados = json_decode(file_get_contents('php://input'), true);

$user     = trim($dados['user'] ?? '');
$email    = trim($dados['email'] ?? '');
$pass     = trim($dados['pass'] ?? '');
$pergunta = trim($dados['pergunta_secreta'] ?? '');
$resposta = strtolower(trim($dados['resposta_secreta'] ?? ''));
$empresa  = $dados['empresa'] ?? [];
$logotipo = $dados['logotipo'] ?? null;

// Validações
if (!$user || !$pass || !$pergunta || !$resposta) {
    echo json_encode(['erro' => 'Todos os campos obrigatórios devem ser preenchidos']);
    exit;
}
if (strlen($user) < 3) {
    echo json_encode(['erro' => 'Nome de utilizador deve ter no mínimo 3 caracteres']);
    exit;
}
if (strlen($pass) < 6) {
    echo json_encode(['erro' => 'Senha deve ter no mínimo 6 caracteres']);
    exit;
}

try {
    // Verificar se utilizador já existe
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE user = ?");
    $stmt->execute([$user]);
    if ($stmt->fetch()) {
        echo json_encode(['erro' => 'Nome de utilizador já está em uso']);
        exit;
    }

    // Verificar email duplicado (só se email foi fornecido)
    if ($email) {
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            echo json_encode(['erro' => 'Email já está registado']);
            exit;
        }
    }

    // Criar utilizador
    $hash = hash('sha256', $pass);
    $stmt = $pdo->prepare("
        INSERT INTO usuarios (user, email, pass_hash, pergunta_secreta, resposta_secreta, criado_em)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$user, $email ?: null, $hash, $pergunta, $resposta]);
    $userId = $pdo->lastInsertId();

    // Inserir dados da empresa
    $stmt = $pdo->prepare("
        INSERT INTO empresas (usuario_id, nome, email, telefone, nif, endereco, logotipo)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $userId,
        $empresa['nome']      ?? '',
        $empresa['email']     ?? '',
        $empresa['telefone']  ?? '',
        $empresa['nif']       ?? '',
        $empresa['endereco']  ?? '',
        $logotipo
    ]);

    echo json_encode(['ok' => true]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro ao criar conta: ' . $e->getMessage()]);
}
