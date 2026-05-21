<?php
require 'config.php';
exigirSessao();

$usuario = $_SESSION['user'];

// Buscar dados da empresa e pergunta secreta do utilizador logado
$stmt = $pdo->prepare("
    SELECT e.*, u.pergunta_secreta FROM empresas e
    INNER JOIN usuarios u ON u.id = e.usuario_id
    WHERE u.user = ?
");
$stmt->execute([$usuario]);
$empresa = $stmt->fetch();

if ($empresa) {
    echo json_encode([
        'ok' => true,
        'nome' => $empresa['nome'],
        'email' => $empresa['email'],
        'telefone' => $empresa['telefone'],
        'nif' => $empresa['nif'],
        'endereco' => $empresa['endereco'],
        'logotipo' => $empresa['logotipo'],
        'pergunta_secreta' => $empresa['pergunta_secreta']
    ]);
} else {
    // Retornar dados vazios se não houver empresa cadastrada
    echo json_encode([
        'ok' => true,
        'nome' => '',
        'email' => '',
        'telefone' => '',
        'nif' => '',
        'endereco' => '',
        'logotipo' => null
    ]);
}
?>