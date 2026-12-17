<?php
declare(strict_types=1);

/**
 * bibliotecario.php — ponto de entrada do acesso do bibliotecário
 *
 * Conecta as partes separadas:
 *   - bibliotecario_app.php  ... lógica PHP (sessão, acesso, ações)
 *   - bibliotecario_view.php ... HTML da interface
 *   - assets/css/style.css   ... estilos compartilhados
 *   - assets/js/bibliotecario.js ... interações da tela
 *
 * Para manutenção: mexa em bibliotecario_app.php, bibliotecario_view.php,
 * assets/css/style.css ou assets/js/bibliotecario.js.
 */

define('BIBLIOTECA_BOOT', true);

require_once __DIR__ . '/bibliotecario_app.php';
require_once __DIR__ . '/bibliotecario_view.php';
