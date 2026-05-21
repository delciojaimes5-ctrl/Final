<?php
require 'config.php';
exigirSessao();

$usuario = $_SESSION['user'];

// Apagar itens de vendas do utilizador
$pdo->prepare("
    DELETE vi FROM venda_itens vi
    INNER JOIN vendas v ON vi.venda_id = v.id
    WHERE v.usuario = ?
")->execute([$usuario]);

// Apagar vendas do utilizador
$pdo->prepare("DELETE FROM vendas WHERE usuario = ?")->execute([$usuario]);

// Apagar produtos do utilizador
$pdo->prepare("DELETE FROM produtos WHERE usuario = ?")->execute([$usuario]);

// Terminar sessão
session_destroy();

echo json_encode(['ok' => true]);
