(function () {
  'use strict';

  const toast = document.getElementById('toast');
  if (toast) {
    setTimeout(function () { toast.classList.remove('show'); }, 4200);
  }

  // menu mobile (sidebar)
  const menuBtn = document.getElementById('mobileMenu');
  const sidebar = document.querySelector('.sidebar');
  if (menuBtn && sidebar) {
    menuBtn.addEventListener('click', function () {
      const open = sidebar.classList.toggle('open');
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      menuBtn.setAttribute('aria-label', open ? 'Fechar menu' : 'Abrir menu');
    });
    document.addEventListener('click', function (ev) {
      if (!sidebar.classList.contains('open')) return;
      if (sidebar.contains(ev.target) || menuBtn.contains(ev.target)) return;
      sidebar.classList.remove('open');
      menuBtn.setAttribute('aria-expanded', 'false');
      menuBtn.setAttribute('aria-label', 'Abrir menu');
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key !== 'Escape' || !sidebar.classList.contains('open')) return;
      sidebar.classList.remove('open');
      menuBtn.setAttribute('aria-expanded', 'false');
      menuBtn.setAttribute('aria-label', 'Abrir menu');
      menuBtn.focus();
    });
  }

  // acessibilidade: tamanho do texto e alto contraste (persistentes)
  (function initAcessibilidade() {
    const niveis = [87.5, 100, 112.5, 125, 137.5, 150];
    function salvar(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* armazenamento indisponível */ } }
    function nivelAtual() {
      const atual = parseFloat(document.documentElement.style.fontSize) || 100;
      let melhor = 0;
      niveis.forEach(function (n, i) { if (Math.abs(n - atual) < Math.abs(niveis[melhor] - atual)) melhor = i; });
      return melhor;
    }
    function atualizar() {
      const i = nivelAtual();
      document.querySelectorAll('[data-font-step]').forEach(function (b) {
        const passo = parseInt(b.getAttribute('data-font-step'), 10);
        b.disabled = (passo < 0 && i <= 0) || (passo > 0 && i >= niveis.length - 1);
      });
      const contraste = document.documentElement.classList.contains('alto-contraste');
      document.querySelectorAll('[data-contrast-toggle]').forEach(function (b) {
        b.setAttribute('aria-pressed', contraste ? 'true' : 'false');
        b.setAttribute('aria-label', contraste ? 'Desativar alto contraste' : 'Ativar alto contraste');
      });
    }
    document.querySelectorAll('[data-font-step]').forEach(function (b) {
      b.addEventListener('click', function () {
        const passo = parseInt(b.getAttribute('data-font-step'), 10);
        const i = Math.min(niveis.length - 1, Math.max(0, nivelAtual() + passo));
        document.documentElement.style.fontSize = niveis[i] + '%';
        salvar('bibFontScale', String(niveis[i]));
        atualizar();
      });
    });
    document.querySelectorAll('[data-font-reset]').forEach(function (b) {
      b.addEventListener('click', function () {
        document.documentElement.style.fontSize = '100%';
        salvar('bibFontScale', '100');
        atualizar();
      });
    });
    document.querySelectorAll('[data-contrast-toggle]').forEach(function (b) {
      b.addEventListener('click', function () {
        const ativo = document.documentElement.classList.toggle('alto-contraste');
        salvar('bibContraste', ativo ? '1' : '0');
        atualizar();
      });
    });
    atualizar();
  })();

  // busca ao vivo (somente no catálogo)
  const form = document.getElementById('formBusca');
  const campo = document.getElementById('campo');
  const q = document.getElementById('q');
  const tbody = document.getElementById('resultados');
  if (!form || !campo || !q || !tbody) return;

  let timer = null;
  let ultimo = '';
  let seq = 0;

  function buscarAgora() {
    const params = new URLSearchParams();
    params.set('route', 'catalogo');
    params.set('ajax', '1');
    params.set('campo', campo.value);
    params.set('q', q.value);
    const url = 'index.php?' + params.toString();
    if (url === ultimo) return;
    ultimo = url;
    const minhaSeq = ++seq;

    fetch(url, { headers: { 'X-Requested-With': 'fetch' }, cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
      .then(function (data) {
        if (seq !== minhaSeq) return; // resposta de busca antiga: ignora
        if (typeof data.html === 'string') { tbody.innerHTML = data.html; }
      })
      .catch(function () {
        if (seq !== minhaSeq) return;
        ultimo = '';
        form.submit(); // fallback: a busca normal recarrega a página
      });
  }

  q.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(buscarAgora, 280);
  });
  campo.addEventListener('change', function () { clearTimeout(timer); buscarAgora(); });
  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    clearTimeout(timer);
    buscarAgora();
  });
})();
