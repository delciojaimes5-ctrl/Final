<?php
require 'config.php';
exigirSessao();

try {
    $stmt = $pdo->prepare("
        SELECT
            v.id,
            CONCAT('FA', LPAD(v.numero_fatura, 4, '0'))  AS numero_fatura,
            v.cliente,
            v.pagamento,
            v.usuario                                     AS vendedor,
            DATE_FORMAT(v.data, '%d/%m/%Y')               AS data,
            DATE_FORMAT(v.data, '%Y-%m-%dT%H:%i:%s')      AS data_raw,
            vi.nome_produto                               AS produto,
            vi.codigo_produto                             AS codigo,
            vi.preco_unitario,
            vi.quantidade,
            vi.total_linha                                AS subtotal
        FROM vendas v
        JOIN venda_itens vi ON vi.venda_id = v.id
        WHERE v.usuario = ?
        ORDER BY v.data DESC
    ");
    $stmt->execute([$_SESSION['user']]);
    echo json_encode($stmt->fetchAll());
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro ao consultar vendas: ' . $e->getMessage()]);
}
