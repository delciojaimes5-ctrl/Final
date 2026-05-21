<?php
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

session_start();

$user         = $_SESSION['user']   ?? null;
$expira       = $_SESSION['expira'] ?? 0;
$sessionValida = !empty($user) && time() < $expira;

$nomeEmpresa  = '';
$telefone     = '';
$emailEmpresa = '';
$userEmail    = '';

if ($sessionValida) {
    try {
        $pdo = new PDO(
            "mysql:host=localhost;dbname=makanda;charset=utf8mb4",
            'root', '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        $stmt = $pdo->prepare("
            SELECT u.email AS user_email,
                   e.nome,
                   e.telefone,
                   e.email AS empresa_email
            FROM usuarios u
            LEFT JOIN empresas e ON e.usuario_id = u.id
            WHERE u.user = ?
            LIMIT 1
        ");
        $stmt->execute([$user]);
        $row = $stmt->fetch();
        if ($row) {
            $userEmail    = $row['user_email']    ?? '';
            $nomeEmpresa  = $row['nome']          ?? '';
            $telefone     = $row['telefone']      ?? '';
            $emailEmpresa = $row['empresa_email'] ?? '';
        }
    } catch (Exception $e) { /* ignora erros de BD */ }
}

function jsStr($s) {
    return addslashes(str_replace(["\n", "\r", "\t"], ['', '', ''], $s ?? ''));
}
?>
(function () {
  var _ok    = <?= $sessionValida ? 'true' : 'false' ?>;
  var _user  = '<?= jsStr($user) ?>';
  var _email = '<?= jsStr($userEmail) ?>';
  var _emp   = {
    nome:     '<?= jsStr($nomeEmpresa) ?>',
    telefone: '<?= jsStr($telefone) ?>',
    email:    '<?= jsStr($emailEmpresa) ?>'
  };

  if (!_ok) {
    document.documentElement.style.visibility = 'hidden';
    window.location.replace('Login.htm');
    return;
  }

  localStorage.setItem('user_data',    JSON.stringify({ user: _user, email: _email }));
  localStorage.setItem('empresa_data', JSON.stringify({ nome: _emp.nome, telefone: _emp.telefone, email: _emp.email }));

  window.authGuard = {
    logout: function () {
      fetch('api/logout.php', { method: 'POST' }).finally(function () {
        localStorage.removeItem('user_data');
        window.location.href = 'Login.htm';
      });
    },
    utilizadorAtual: function () { return _user; }
  };

  function aplicar() {
    /* ── Top bar ── */
    var elNome   = document.getElementById('displayUserName');
    var elAvatar = document.getElementById('userAvatar');
    if (elNome)   elNome.innerText  = _user;
    if (elAvatar) elAvatar.innerText = _user.substring(0, 2).toUpperCase();

    /* ── Sidebar ── */
    var h3 = document.querySelector('.menu-header h3');
    var p  = document.querySelector('.menu-header p');

    if (h3) h3.innerText = _emp.nome || _user;

    if (p) {
      var sub = [];
      if (_emp.telefone) sub.push(_emp.telefone);
      if (_emp.email)    sub.push(_emp.email);
      p.innerText = sub.length > 0 ? sub.join(' | ') : 'Sistema de Gestão';
    }

    /* ── Rodapé ── */
    var footer = document.querySelector('.system-footer');
    if (footer) {
      var spans = footer.querySelectorAll('span');
      var ano   = new Date().getFullYear();
      var nome  = _emp.nome || _user;

      if (spans[0]) spans[0].innerText = '© ' + ano + ' ' + nome + ' - Sistema de Gestão';

      if (spans[1]) {
        var rc = [];
        if (_emp.telefone) rc.push(_emp.telefone);
        if (_emp.email)    rc.push(_emp.email);
        if (rc.length > 0) spans[1].innerText = rc.join(' | ');
      }
    }

    if (typeof window.onAuthReady === 'function') window.onAuthReady(_user);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', aplicar);
  } else {
    aplicar();
  }
})();
