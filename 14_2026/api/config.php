<?php
session_start();

$host   = 'localhost';
$dbname = 'makanda';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $dbuser,
        $dbpass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['erro' => 'Erro de base de dados: ' . $e->getMessage()]);
    exit;
}

header('Content-Type: application/json');

function exigirSessao() {
    if (empty($_SESSION['user']) || time() >= ($_SESSION['expira'] ?? 0)) {
        session_destroy();
        http_response_code(401);
        echo json_encode(['erro' => 'Sessão inválida ou expirada']);
        exit;
    }
}
