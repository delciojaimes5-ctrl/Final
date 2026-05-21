<?php
require 'config.php';
exigirSessao();

$dados  = json_decode(file_get_contents('php://input'), true);
$backup = $dados['backup'] ?? null;

if (!$backup || ($backup['versao'] ?? '') !== '2.0') {
    echo json_encode(['ok' => false, 'erro' => 'Ficheiro de backup inválido ou versão incompatível']);
    exit;
}

try {
    $pdo->beginTransaction();
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    // Limpar tabelas de dados (NÃO toca em usuarios nem tentativas_login)
    $pdo->exec("DELETE FROM venda_itens");
    $pdo->exec("DELETE FROM vendas");
    $pdo->exec("DELETE FROM produtos");
    $pdo->exec("DELETE FROM empresas");
    $pdo->exec("DELETE FROM contador_fatura");

    // Restaurar produtos
    $stmtP = $pdo->prepare("INSERT INTO produtos
        (id, usuario, nome, tipo, codigo, categoria, preco, stock, stock_minimo, criado_em, atualizado_em)
        VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    foreach ($backup['produtos'] ?? [] as $r) {
        $stmtP->execute([
            $r['id'], $r['usuario'], $r['nome'], $r['tipo'] ?? 'produto',
            $r['codigo'], $r['categoria'], $r['preco'], $r['stock'],
            $r['stock_minimo'] ?? 5, $r['criado_em'], $r['atualizado_em']
        ]);
    }

    // Restaurar vendas
    $stmtV = $pdo->prepare("INSERT INTO vendas
        (id, numero_fatura, cliente, pagamento, subtotal, iva, total, usuario, data)
        VALUES (?,?,?,?,?,?,?,?,?)");
    foreach ($backup['vendas'] ?? [] as $r) {
        $stmtV->execute([
            $r['id'], $r['numero_fatura'], $r['cliente'], $r['pagamento'],
            $r['subtotal'], $r['iva'], $r['total'], $r['usuario'], $r['data']
        ]);
    }

    // Restaurar itens de venda
    $stmtI = $pdo->prepare("INSERT INTO venda_itens
        (id, venda_id, nome_produto, codigo_produto, preco_unitario, quantidade, total_linha)
        VALUES (?,?,?,?,?,?,?)");
    foreach ($backup['venda_itens'] ?? [] as $r) {
        $stmtI->execute([
            $r['id'], $r['venda_id'], $r['nome_produto'], $r['codigo_produto'],
            $r['preco_unitario'], $r['quantidade'], $r['total_linha']
        ]);
    }

    // Restaurar empresas
    $stmtE = $pdo->prepare("INSERT INTO empresas
        (id, usuario_id, nome, email, telefone, nif, endereco, logotipo)
        VALUES (?,?,?,?,?,?,?,?)");
    foreach ($backup['empresas'] ?? [] as $r) {
        $stmtE->execute([
            $r['id'], $r['usuario_id'], $r['nome'], $r['email'],
            $r['telefone'], $r['nif'], $r['endereco'], $r['logotipo']
        ]);
    }

    // Restaurar contador de faturas
    $stmtC = $pdo->prepare("INSERT INTO contador_fatura (id, ultimo) VALUES (?,?)");
    foreach ($backup['contador_fatura'] ?? [] as $r) {
        $stmtC->execute([$r['id'], $r['ultimo']]);
    }
    if (empty($backup['contador_fatura'])) {
        $pdo->exec("INSERT INTO contador_fatura (id, ultimo) VALUES (1, 0)");
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    $pdo->commit();

    echo json_encode(['ok' => true]);

} catch (PDOException $e) {
    $pdo->rollBack();
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo json_encode(['ok' => false, 'erro' => 'Erro ao restaurar: ' . $e->getMessage()]);
}
