<?php
require 'config.php';

$dados = json_decode(file_get_contents('php://input'), true);
$user  = trim($dados['user'] ?? '');
$pass  = trim($dados['pass'] ?? '');

if (!$user || !$pass) {
    http_response_code(400);
    echo json_encode(['erro' => 'Preencha todos os campos']);
    exit;
}

// Verificar bloqueio
$stmt = $pdo->prepare("SELECT tentativas, bloqueado_ate FROM tentativas_login WHERE user = ?");
$stmt->execute([$user]);
$bl = $stmt->fetch();

if ($bl && $bl['bloqueado_ate'] && strtotime($bl['bloqueado_ate']) > time()) {
    $restam = ceil((strtotime($bl['bloqueado_ate']) - time()) / 60);
    http_response_code(429);
    echo json_encode(['erro' => "Conta bloqueada. Tente novamente em {$restam} minuto(s)."]);
    exit;
}

// Verificar utilizador
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE user = ?");
$stmt->execute([$user]);
$u = $stmt->fetch();

$hash = hash('sha256', $pass);

if ($u && $u['pass_hash'] === $hash) {
    $pdo->prepare("DELETE FROM tentativas_login WHERE user = ?")->execute([$user]);

    // Destruir sessão anterior e criar nova — evita reutilizar dados de outro utilizador
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['user']   = $u['user'];
    $_SESSION['expira'] = time() + (8 * 60 * 60);

    echo json_encode(['ok' => true, 'user' => $u['user']]);
} else {
    $MAX        = 5;
    $tentativas = ($bl['tentativas'] ?? 0) + 1;
    $bloq_ate   = $tentativas >= $MAX ? date('Y-m-d H:i:s', time() + 15 * 60) : null;

    $pdo->prepare("
        INSERT INTO tentativas_login (user, tentativas, bloqueado_ate)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE tentativas = ?, bloqueado_ate = ?
    ")->execute([$user, $tentativas, $bloq_ate, $tentativas, $bloq_ate]);

    $restam = $MAX - $tentativas;
    if ($restam <= 0) {
        http_response_code(429);
        echo json_encode(['erro' => "Conta bloqueada por 15 minutos após {$MAX} tentativas falhadas."]);
    } else {
        http_response_code(401);
        echo json_encode(['erro' => "Utilizador ou senha incorretos. Tentativas restantes: {$restam}."]);
    }
}
