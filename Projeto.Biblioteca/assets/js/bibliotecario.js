(function () {
    'use strict';

    const toast = document.getElementById('toast');
    if (toast) {
        setTimeout(function () {
            toast.classList.remove('show');
        }, 4500);
    }

    // Foco automático no primeiro campo relevante de cada tela.
    const prioridade = [
        '#codigo_barras_dev',
        '#codigo_barras_emp',
        '#matricula',
        '#titulo'
    ];

    for (const seletor of prioridade) {
        const el = document.querySelector(seletor);
        if (el && !el.value) {
            el.focus();
            break;
        }
    }
})();
