<?php
require 'config.php';
exigirSessao();

$method = $_SERVER['REQUEST_METHOD'];

/* ── GET: listar vendas com itens ── */
if ($method === 'GET') {
    $stmt = $pdo->query("
        SELECT
            v.id, v.numero_fatura, v.cliente, v.pagamento,
            v.subtotal, v.iva, v.total, v.usuario,
            DATE_FORMAT(v.data, '%d/%m/%Y %H:%i') AS data,
            vi.nome_produto, vi.codigo_produto,
            vi.preco_unitario, vi.quantidade, vi.total_linha
        FROM vendas v
        JOIN venda_itens vi ON vi.venda_id = v.id
        ORDER BY v.data DESC
    ");
    echo json_encode($stmt->fetchAll());
    exit;
}

/* ── POST: registar nova venda ── */
if ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true);

    if (empty($d['cliente']) || empty($d['pagamento']) || empty($d['itens'])) {
        http_response_code(400);
        echo json_encode(['erro' => 'Dados incompletos']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        $pdo->exec("UPDATE contador_fatura SET ultimo = ultimo + 1 WHERE id = 1");
        $numero = (int)$pdo->query("SELECT ultimo FROM contador_fatura WHERE id = 1")->fetchColumn();

        $stmt = $pdo->prepare("
            INSERT INTO vendas (numero_fatura, cliente, pagamento, subtotal, iva, total, usuario)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $numero, $d['cliente'], $d['pagamento'],
            $d['subtotal'], $d['iva'], $d['total'],
            $_SESSION['user']
        ]);
        $vendaId = (int)$pdo->lastInsertId();

        $stmtItem  = $pdo->prepare("
            INSERT INTO venda_itens (venda_id, nome_produto, codigo_produto, preco_unitario, quantidade, total_linha)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmtStock = $pdo->prepare("UPDATE produtos SET stock = stock - ? WHERE id = ?");

        foreach ($d['itens'] as $item) {
            $stmtItem->execute([
                $vendaId,
                $item['nome'],
                $item['codigo'] ?? '',
                $item['preco'],
                $item['qtd'],
                round($item['preco'] * $item['qtd'], 2)
            ]);
            $stmtStock->execute([$item['qtd'], $item['id']]);
        }

        $pdo->commit();
        echo json_encode(['ok' => true, 'numero_fatura' => $numero, 'venda_id' => $vendaId]);

    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['erro' => 'Erro ao registar venda']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['erro' => 'Método não permitido']);
