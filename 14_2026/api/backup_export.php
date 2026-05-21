<?php
require 'config.php';
exigirSessao();

$backup = [
    'versao'          => '2.0',
    'gerado_em'       => date('Y-m-d H:i:s'),
    'produtos'        => $pdo->query("SELECT * FROM produtos")->fetchAll(),
    'vendas'          => $pdo->query("SELECT * FROM vendas")->fetchAll(),
    'venda_itens'     => $pdo->query("SELECT * FROM venda_itens")->fetchAll(),
    'empresas'        => $pdo->query("SELECT * FROM empresas")->fetchAll(),
    'contador_fatura' => $pdo->query("SELECT * FROM contador_fatura")->fetchAll(),
];

echo json_encode(['ok' => true, 'backup' => $backup]);
