(function () {
  document.documentElement.style.visibility = 'hidden';

  fetch('api/session.php')
    .then(function (r) { return r.json(); })
    .then(function (data) {
      if (!data.ok) {
        window.location.replace('Login.htm');
        return;
      }

      document.documentElement.style.visibility = '';

      // Guardar dados do utilizador no localStorage
      var nomeDisplay = data.nome || data.user;
      localStorage.setItem('user_data', JSON.stringify({ user: data.user, nome: nomeDisplay, email: data.email || '' }));

      window.authGuard = {
        logout: function () {
          fetch('api/logout.php', { method: 'POST' })
            .finally(function () {
              localStorage.removeItem('user_data');
              window.location.href = 'Login.htm';
            });
        },
        utilizadorAtual: function () { return data.user; }
      };

      // Aplica dados do utilizador + avatar no sidebar
      function aplicarUtilizador() {
        var elNome   = document.getElementById('displayUserName');
        var elAvatar = document.getElementById('userAvatar');
        if (elNome) elNome.innerText = nomeDisplay;
        if (elAvatar) {
          // Só mostrar iniciais se não houver foto guardada
          var avatarSalvo = localStorage.getItem('userAvatar');
          if (avatarSalvo) {
            elAvatar.style.backgroundImage    = 'url(' + avatarSalvo + ')';
            elAvatar.style.backgroundSize     = 'cover';
            elAvatar.style.backgroundPosition = 'center';
            elAvatar.innerText = '';
          } else {
            elAvatar.innerText = nomeDisplay.substring(0, 2).toUpperCase();
          }
        }

        // Colocar o nome no sidebar enquanto a empresa não carrega
        var h3 = document.querySelector('.menu-header h3');
        if (h3) h3.innerText = nomeDisplay;

        if (typeof window.onAuthReady === 'function') {
          window.onAuthReady(data.user);
        }
      }

      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', aplicarUtilizador);
      } else {
        aplicarUtilizador();
      }

      // Carregar dados da empresa e actualizar sidebar + rodapé
      fetch('api/empresa.php')
        .then(function (r) { return r.json(); })
        .then(function (e) {
          function aplicarEmpresa() {
            var h3     = document.querySelector('.menu-header h3');
            var footer = document.querySelector('.system-footer');

            // Sidebar: nome da empresa
            if (h3) {
              h3.innerText = (e.ok && e.nome) ? e.nome : data.user;
            }

            // Sidebar: logo da empresa
            var menuLogo = document.getElementById('menuLogo');
            if (menuLogo && e.ok && e.logotipo) {
              menuLogo.innerHTML = '<img src="' + e.logotipo
                + '" alt="Logo" style="width:100%;height:100%;object-fit:cover;border-radius:inherit;">';
            }

            // Rodapé
            if (footer && e.ok) {
              var spans = footer.querySelectorAll('span');
              var ano   = new Date().getFullYear();

              if (spans[0]) {
                var nome = e.nome || data.user;
                spans[0].innerText = '© ' + ano + ' ' + nome + ' - Sistema de Gestão';
              }
              if (spans[1]) {
                var partes = [];
                if (e.telefone) partes.push(e.telefone);
                if (e.email)    partes.push(e.email);
                if (partes.length > 0) spans[1].innerText = partes.join(' | ');
              }
            }
          }

          if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', aplicarEmpresa);
          } else {
            aplicarEmpresa();
          }
        })
        .catch(function () {
          // Se a fetch falhar, o sidebar já tem o username do passo anterior
        });

    })
    .catch(function () {
      window.location.replace('Login.htm');
    });
})();
