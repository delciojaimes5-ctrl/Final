<?php
/*
 * setup.php — Executar UMA VEZ numa instalação nova.
 * Cria a base de dados, todas as tabelas e o utilizador admin.
 * APAGAR este ficheiro depois de usar.
 */

$host   = 'localhost';
$dbname = 'makanda';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;charset=utf8mb4",
        $dbuser, $dbpass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`
                CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");

    // ── Utilizadores ──────────────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id               INT AUTO_INCREMENT PRIMARY KEY,
        user             VARCHAR(100) UNIQUE NOT NULL,
        email            VARCHAR(255)        NULL,
        nome_completo    VARCHAR(255)        NULL,
        avatar           LONGTEXT            NULL,
        cor_principal    VARCHAR(7)          NULL,
        tema             VARCHAR(10)         DEFAULT 'light',
        config_fatura    TEXT                NULL,
        pass_hash        VARCHAR(255)        NOT NULL,
        pergunta_secreta TEXT                NULL,
        resposta_secreta TEXT                NULL,
        criado_em        DATETIME            DEFAULT NOW()
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // ── Empresas ──────────────────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS empresas (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT          NOT NULL,
        nome       VARCHAR(255) NULL,
        email      VARCHAR(255) NULL,
        telefone   VARCHAR(50)  NULL,
        nif        VARCHAR(100) NULL,
        endereco   TEXT         NULL,
        logotipo   LONGTEXT     NULL,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // ── Tentativas de login ───────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS tentativas_login (
        user          VARCHAR(100) PRIMARY KEY,
        tentativas    INT      DEFAULT 0,
        bloqueado_ate DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // ── Produtos ──────────────────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS produtos (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        usuario       VARCHAR(100)   NOT NULL,
        nome          VARCHAR(255)   NOT NULL,
        tipo          VARCHAR(50)    DEFAULT 'produto',
        codigo        VARCHAR(100)   NULL,
        categoria     VARCHAR(100)   NULL,
        preco         DECIMAL(10,2)  DEFAULT 0,
        stock         INT            DEFAULT 0,
        stock_minimo  INT            DEFAULT 5,
        criado_em     DATETIME       DEFAULT NOW(),
        atualizado_em DATETIME       DEFAULT NOW() ON UPDATE NOW()
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // ── Vendas ────────────────────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS vendas (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        numero_fatura VARCHAR(50)   NULL,
        cliente       VARCHAR(255)  NULL,
        pagamento     VARCHAR(50)   NULL,
        subtotal      DECIMAL(14,2) NULL,
        iva           DECIMAL(14,2) NULL,
        total         DECIMAL(14,2) NULL,
        usuario       VARCHAR(100)  NULL,
        data          DATETIME      DEFAULT NOW()
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // ── Itens de venda ────────────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS venda_itens (
        id             INT AUTO_INCREMENT PRIMARY KEY,
        venda_id       INT           NOT NULL,
        nome_produto   VARCHAR(255)  NULL,
        codigo_produto VARCHAR(100)  NULL,
        preco_unitario DECIMAL(14,2) NULL,
        quantidade     INT           NULL,
        total_linha    DECIMAL(14,2) NULL,
        FOREIGN KEY (venda_id) REFERENCES vendas(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // ── Contador de faturas ───────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS contador_fatura (
        id     INT DEFAULT 1 PRIMARY KEY,
        ultimo INT DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("INSERT IGNORE INTO contador_fatura (id, ultimo) VALUES (1, 0)");

    // ── Utilizador admin ──────────────────────────────────────
    $adminUser = 'admin';
    $adminPass = hash('sha256', 'Admin@2026');

    $chk = $pdo->prepare("SELECT id FROM usuarios WHERE user = ?");
    $chk->execute([$adminUser]);

    if ($chk->fetch()) {
        $pdo->prepare("UPDATE usuarios SET pass_hash = ? WHERE user = ?")
            ->execute([$adminPass, $adminUser]);
        echo "Utilizador admin atualizado.<br>";
    } else {
        $pdo->prepare("INSERT INTO usuarios (user, pass_hash) VALUES (?, ?)")
            ->execute([$adminUser, $adminPass]);
        echo "Utilizador admin criado.<br>";
    }

    echo "<b>Login:</b> admin &nbsp;|&nbsp; <b>Senha:</b> Admin@2026<br><br>";
    echo "<span style='color:red'><b>APAGA ESTE FICHEIRO IMEDIATAMENTE!</b></span>";

} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage();
}
