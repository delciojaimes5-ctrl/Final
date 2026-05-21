<?php
require 'config.php';
exigirSessao();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {

    case 'GET':
        // Buscar produtos do usuário logado
        $stmt = $pdo->prepare("SELECT * FROM produtos WHERE usuario = ? ORDER BY nome");
        $stmt->execute([$_SESSION['user']]);
        $produtos = $stmt->fetchAll();
        
        foreach ($produtos as &$p) {
            $p['id']           = (int)$p['id'];
            $p['stock']        = (int)$p['stock'];
            $p['stock_minimo'] = isset($p['stock_minimo']) && $p['stock_minimo'] !== null ? (int)$p['stock_minimo'] : 5;
            $p['preco']        = (float)$p['preco'];
        }
        
        echo json_encode($produtos);
        break;

    case 'POST':
        $d = json_decode(file_get_contents('php://input'), true);
        
        // Validar campos obrigatórios
        if (empty($d['nome'])) {
            http_response_code(400);
            echo json_encode(['erro' => 'Nome do produto é obrigatório']);
            exit;
        }
        
        // Preparar dados com valores padrão
        $nome = trim($d['nome']);
        $tipo = isset($d['tipo']) ? trim($d['tipo']) : 'produto';
        $codigo = isset($d['codigo']) ? trim($d['codigo']) : '';
        $categoria = isset($d['categoria']) ? trim($d['categoria']) : '';
        $preco = isset($d['preco']) ? floatval($d['preco']) : 0;
        $stock = isset($d['stock']) ? intval($d['stock']) : 0;
        $stock_minimo = isset($d['stock_minimo']) ? intval($d['stock_minimo']) : 5;
        $usuario = $_SESSION['user'];
        
        // Se não tem código, gerar automaticamente
        if (empty($codigo)) {
            $codigo = 'PRD' . date('Ymd') . rand(100, 999);
        }
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO produtos (nome, tipo, codigo, categoria, preco, stock, stock_minimo, usuario)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $nome,
                $tipo,
                $codigo,
                $categoria,
                $preco,
                $stock,
                $stock_minimo,
                $usuario
            ]);
            
            echo json_encode([
                'ok' => true, 
                'id' => (int)$pdo->lastInsertId(),
                'mensagem' => 'Produto registrado com sucesso'
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['erro' => 'Erro ao registrar: ' . $e->getMessage()]);
        }
        break;

    case 'PUT':
        $d = json_decode(file_get_contents('php://input'), true);
        
        if (empty($d['id'])) {
            http_response_code(400);
            echo json_encode(['erro' => 'ID do produto é obrigatório']);
            exit;
        }
        
        $nome = trim($d['nome'] ?? '');
        $tipo = trim($d['tipo'] ?? 'produto');
        $codigo = trim($d['codigo'] ?? '');
        $categoria = trim($d['categoria'] ?? '');
        $preco = floatval($d['preco'] ?? 0);
        $stock = intval($d['stock'] ?? 0);
        $stock_minimo = intval($d['stock_minimo'] ?? 5);
        $id = intval($d['id']);
        $usuario = $_SESSION['user'];
        
        try {
            $stmt = $pdo->prepare("
                UPDATE produtos 
                SET nome = ?, tipo = ?, codigo = ?, categoria = ?, preco = ?, stock = ?, stock_minimo = ?
                WHERE id = ? AND usuario = ?
            ");
            
            $stmt->execute([
                $nome,
                $tipo,
                $codigo,
                $categoria,
                $preco,
                $stock,
                $stock_minimo,
                $id,
                $usuario
            ]);
            
            echo json_encode(['ok' => true, 'mensagem' => 'Produto atualizado com sucesso']);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['erro' => 'Erro ao atualizar: ' . $e->getMessage()]);
        }
        break;

    case 'DELETE':
        $id = (int)($_GET['id'] ?? 0);
        
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['erro' => 'ID inválido']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("DELETE FROM produtos WHERE id = ? AND usuario = ?");
            $stmt->execute([$id, $_SESSION['user']]);
            
            echo json_encode(['ok' => true, 'mensagem' => 'Produto excluído com sucesso']);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['erro' => 'Erro ao excluir: ' . $e->getMessage()]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['erro' => 'Método não permitido']);
}
?>