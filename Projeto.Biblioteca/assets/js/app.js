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
    });
    document.addEventListener('click', function (ev) {
      if (!sidebar.classList.contains('open')) return;
      if (sidebar.contains(ev.target) || menuBtn.contains(ev.target)) return;
      sidebar.classList.remove('open');
      menuBtn.setAttribute('aria-expanded', 'false');
    });
  }

  // busca ao vivo (somente no catálogo)
  const form = document.getElementById('formBusca');
  const campo = document.getElementById('campo');
  const q = document.getElementById('q');
  const tbody = document.getElementById('resultados');
  if (!form || !campo || !q || !tbody) return;

  let timer = null;
  let ultimo = '';

  function buscarAgora() {
    const params = new URLSearchParams();
    params.set('route', 'catalogo');
    params.set('ajax', '1');
    params.set('campo', campo.value);
    params.set('q', q.value);
    const url = 'index.php?' + params.toString();
    if (url === ultimo) return;
    ultimo = url;

    fetch(url, { headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
      .then(function (data) {
        if (typeof data.html === 'string') { tbody.innerHTML = data.html; }
      })
      .catch(function () { /* silencioso: a busca normal por submit continua funcionando */ });
  }

  q.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(buscarAgora, 280);
  });
  campo.addEventListener('change', function () { buscarAgora(); });
  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    clearTimeout(timer);
    buscarAgora();
  });
})();
