<?php
/*
 * migrar_pagamento.php — Executar UMA VEZ.
 * Adiciona a coluna pagamento à tabela vendas se ainda não existir.
 * APAGAR este ficheiro depois de usar.
 */
require 'config.php';

// Verificar se a coluna existe
$cols = $pdo->query("
    SELECT COLUMN_NAME
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = 'makanda'
      AND TABLE_NAME   = 'vendas'
")->fetchAll(PDO::FETCH_COLUMN);

echo json_encode([
    'colunas_vendas'      => $cols,
    'pagamento_existe'    => in_array('pagamento', $cols),
]);

if (!in_array('pagamento', $cols)) {
    $pdo->exec("ALTER TABLE vendas ADD COLUMN pagamento VARCHAR(50) NULL DEFAULT '' AFTER cliente");
    echo "\n" . json_encode(['ok' => true, 'mensagem' => 'Coluna pagamento adicionada com sucesso']);
} else {
    echo "\n" . json_encode(['ok' => true, 'mensagem' => 'Coluna pagamento ja existe — nenhuma alteracao necessaria']);
}
