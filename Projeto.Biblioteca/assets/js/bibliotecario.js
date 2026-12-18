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

  // foco automático
  const foco = document.querySelector('[data-autofocus]') || document.getElementById('codigo_barras_dev') || document.getElementById('matricula') || document.getElementById('titulo');
  if (foco && foco instanceof HTMLElement && foco.tagName !== 'BODY') {
    foco.focus({ preventScroll: true });
  }
})();
