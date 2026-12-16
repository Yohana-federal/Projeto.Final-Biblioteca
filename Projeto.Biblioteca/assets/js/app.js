(function () {
    'use strict';

    const form = document.getElementById('formBusca');
    const campo = document.getElementById('campo');
    const q = document.getElementById('q');
    const tbody = document.getElementById('resultados');
    const toast = document.getElementById('toast');
    let timer = null;

    function mostrarToast(mensagem) {
        let alvo = toast;

        if (!alvo) {
            alvo = document.createElement('div');
            alvo.id = 'toast';
            alvo.className = 'toast';
            alvo.setAttribute('role', 'alert');
            document.body.appendChild(alvo);
        }

        alvo.textContent = mensagem;
        alvo.classList.add('show');

        setTimeout(function () {
            alvo.classList.remove('show');
        }, 4000);
    }

    if (toast) {
        setTimeout(function () {
            toast.classList.remove('show');
        }, 4500);
    }

    if (!form || !campo || !q || !tbody) {
        return;
    }

    function atualizar() {
        const params = new URLSearchParams({
            route: 'catalogo',
            ajax: '1',
            campo: campo.value,
            q: q.value
        });

        fetch('index.php?' + params.toString(), {
            headers: { 'X-Requested-With': 'fetch' }
        })
            .then(function (resposta) {
                if (!resposta.ok) {
                    throw new Error('Falha na busca');
                }
                return resposta.json();
            })
            .then(function (dados) {
                tbody.innerHTML = dados.html;
            })
            .catch(function () {
                mostrarToast('Não foi possível atualizar a busca. Tente novamente.');
            });
    }

    q.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(atualizar, 250);
    });

    campo.addEventListener('change', atualizar);

    form.addEventListener('submit', function (evento) {
        evento.preventDefault();
        clearTimeout(timer);
        atualizar();
    });
})();
