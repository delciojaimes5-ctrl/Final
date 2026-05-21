/**
 * shared-settings.js
 * Aplica cor, tema escuro, logo, avatar e nome do utilizador
 * em todas as páginas a partir do localStorage.
 * Incluir imediatamente após auth-guard.js em todas as páginas.
 */
(function () {
  /* ── 1. Cor principal ──────────────────────────────────────────────── */
  var cor = localStorage.getItem('corPrincipal');
  if (cor && /^#[0-9A-Fa-f]{6}$/.test(cor)) {
    document.documentElement.style.setProperty('--primary-color', cor);
    document.documentElement.style.setProperty('--primary-hover', cor);

    var rgb   = cor.replace('#', '').match(/../g).map(function (h) { return parseInt(h, 16); });
    var light = 'rgba(' + rgb.join(',') + ',0.12)';

    var st = document.createElement('style');
    st.id = 'ss-theme';
    st.textContent = [
      /* Sidebar */
      '.nav-links a.active { background:' + cor + ' !important; color:#fff !important; }',
      '.nav-links a:hover   { color:' + cor + ' !important; background:' + light + ' !important; }',
      /* Identidade visual */
      '.avatar              { background-color:' + cor + ' !important; }',
      '.logo-image          { background:' + cor + ' !important; }',
      '.logo-text h3, .menu-header h3 { color:' + cor + ' !important; }',
      /* Valores / métricas */
      '.stat-value, .card-value { color:' + cor + ' !important; }',
      /* Botões primários (todas as variantes de nome usadas nas páginas) */
      '.btn-primary, .btn-add, .btn-filtrar, .acao-btn, .btn-aplicar, .btn-warning, .btn-export, .btn-import-bk, .btn-reset-sys { background:' + cor + ' !important; border-color:' + cor + ' !important; color:#fff !important; }',
      '.btn-primary:hover, .btn-add:hover, .btn-filtrar:hover, .acao-btn:hover, .btn-aplicar:hover, .btn-warning:hover, .btn-export:hover, .btn-import-bk:hover, .btn-reset-sys:hover { filter:brightness(.9) !important; }',
      /* Inputs */
      'input:focus, select:focus, textarea:focus { border-color:' + cor + ' !important; box-shadow:0 0 0 3px ' + light + ' !important; }',
      /* Tabs */
      '.tab-btn.active { color:' + cor + ' !important; }',
      '.tab-btn.active::after { background:' + cor + ' !important; }',
      /* Botões de período (Relatório) */
      '.periodo-btn.active { background:' + cor + ' !important; border-color:' + cor + ' !important; color:#fff !important; }',
      '.periodo-btn:hover   { border-color:' + cor + ' !important; color:' + cor + ' !important; }',
      /* Paginação */
      '.pagination button:hover, .pagination button.active { background:' + cor + ' !important; border-color:' + cor + ' !important; color:#fff !important; }',
      /* Seletor de cor nas Definições */
      '.color-option.selected { border-color:' + cor + ' !important; box-shadow:0 0 0 1px #fff,0 0 0 3px ' + cor + ' !important; }',
      /* Cabeçalho do resumo de venda (POS) */
      '.summary-header { background:' + cor + ' !important; color:#fff !important; border-bottom-color:transparent !important; }',
      /* Botão Finalizar Venda (POS) */
      '.btn-success { background:' + cor + ' !important; border-color:' + cor + ' !important; color:#fff !important; }',
      '.btn-success:hover { filter:brightness(.9) !important; }',
    ].join('\n');
    document.head.appendChild(st);
  }

  /* Expor a cor para que os gráficos Chart.js possam usá-la */
  window.corPrincipal = (cor && /^#[0-9A-Fa-f]{6}$/.test(cor)) ? cor : '#0d6efd';

  /* ── 2. Tema escuro ────────────────────────────────────────────────── */
  if (localStorage.getItem('temaSistema') === 'dark') {
    document.documentElement.classList.add('dark-mode');
    function applyDark() { document.body.classList.add('dark-mode'); }
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', applyDark);
    } else {
      applyDark();
    }
  }

  /* ── 3. Logo, avatar e nome (aguarda DOM) ──────────────────────────── */
  function aplicarDados() {
    var logoUrl   = localStorage.getItem('empresaLogo');
    var avatarUrl = localStorage.getItem('userAvatar');
    var userData  = {};
    try { userData = JSON.parse(localStorage.getItem('user_data') || '{}'); } catch (e) {}
    var nome = userData.nome || userData.user || userData.username || 'Utilizador';

    var menuLogo = document.getElementById('menuLogo');
    if (menuLogo) {
      if (logoUrl) {
        menuLogo.innerHTML = '<img src="' + logoUrl
          + '" alt="Logo" style="width:100%;height:100%;object-fit:cover;border-radius:inherit;">';
      } else {
        var empData = {};
        try { empData = JSON.parse(localStorage.getItem('empresaDados') || '{}'); } catch(e){}
        var empNome = empData.nome || 'MAKANDA';
        menuLogo.innerHTML = '<span>' + empNome.charAt(0).toUpperCase() + '</span>';
      }
    }

    var logoTextH3 = document.querySelector('.logo-text h3');
    if (logoTextH3) {
      var empData2 = {};
      try { empData2 = JSON.parse(localStorage.getItem('empresaDados') || '{}'); } catch(e){}
      if (empData2.nome) logoTextH3.textContent = empData2.nome.toUpperCase();
    }

    var avatarEl = document.getElementById('userAvatar');
    if (avatarEl) {
      if (avatarUrl) {
        avatarEl.style.backgroundImage    = 'url(' + avatarUrl + ')';
        avatarEl.style.backgroundSize     = 'cover';
        avatarEl.style.backgroundPosition = 'center';
        avatarEl.innerText = '';
      } else if (!avatarEl.innerText.trim()) {
        avatarEl.innerText = nome.substring(0, 2).toUpperCase();
      }
    }

    var nomeEl = document.getElementById('displayUserName');
    if (nomeEl) nomeEl.innerText = nome;
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', aplicarDados);
  } else {
    aplicarDados();
  }
})();
