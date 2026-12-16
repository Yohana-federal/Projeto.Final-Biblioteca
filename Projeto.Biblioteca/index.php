<?php
declare(strict_types=1);

/**
 * index.php — ponto de entrada (bootstrap)
 *
 * Conecta as três partes separadas:
 *   - app.php ................ lógica PHP (sessão, login, busca, banco, regras)
 *   - view.php ............... HTML da interface
 *   - assets/css/style.css ... estilos
 *   - assets/js/app.js ....... busca assíncrona
 *
 * Para manutenção: mexa em app.php, view.php, style.css ou app.js.
 * Este arquivo deve continuar enxuto.
 */

define('BIBLIOTECA_BOOT', true);

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/view.php';
