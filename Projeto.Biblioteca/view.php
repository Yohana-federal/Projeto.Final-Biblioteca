<?php
if (!defined('BIBLIOTECA_BOOT')) {
    http_response_code(403);
    exit;
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Biblioteca Escolar — MVP Fase 1</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body>
<header>
    <div class="brand">📚 Biblioteca Escolar</div>
    <?php if ($user !== null): ?>
        <div class="user-area">
            <span>Olá, <strong><?= e((string)$user['nome']) ?></strong></span>
            <span class="badge"><?= e((string)$user['perfil']) ?></span>
            <?php if ((string)($user['perfil'] ?? '') === 'BIBLIOTECARIO'): ?>
                <a class="btn" href="bibliotecario.php">Painel</a>
            <?php endif; ?>
            <a class="btn" href="index.php?route=catalogo">Catálogo</a>
            <form method="post" action="index.php" style="margin:0;">
                <input type="hidden" name="acao" value="logout">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <button class="secondary" type="submit">Sair</button>
            </form>
        </div>
    <?php endif; ?>
</header>

<main>
    <?= $flashHtml ?>

    <?php if ($route === 'login'): ?>
        <section class="card login-form">
            <h1>Entrar</h1>
            <p class="subtitle">Login obrigatório para consultar o catálogo.</p>

            <form method="post" action="index.php">
                <input type="hidden" name="acao" value="login">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" required autocomplete="username"
                       placeholder="aluno@escola.test">

                <label for="senha">Senha</label>
                <input id="senha" name="senha" type="password" required autocomplete="current-password"
                       placeholder="••••••">

                <button type="submit">Entrar</button>
            </form>

            <?php if ($demo): ?>
                <div class="demo-box">
                    <strong>Modo demonstração</strong> — o banco ainda não foi criado.
                    Use <code>aluno@escola.test</code> ou <code>biblioteca@escola.test</code>
                    com a senha <code>123456</code>.<br>
                    Quando criar <code>database/schema.sql</code>, edite as constantes <code>DB_*</code>
                    em <code>app.php</code>.
                </div>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="card">
            <h1>Catálogo</h1>
            <p class="subtitle">Busque por título, autor, assunto ou ISBN.</p>

            <form id="formBusca" class="search-row" method="get" action="index.php">
                <input type="hidden" name="route" value="catalogo">
                <div>
                    <label for="campo">Buscar por</label>
                    <select id="campo" name="campo">
                        <option value="titulo" <?= $campo === 'titulo' ? 'selected' : '' ?>>Título</option>
                        <option value="autor" <?= $campo === 'autor' ? 'selected' : '' ?>>Autor</option>
                        <option value="assunto" <?= $campo === 'assunto' ? 'selected' : '' ?>>Assunto</option>
                        <option value="isbn" <?= $campo === 'isbn' ? 'selected' : '' ?>>ISBN</option>
                    </select>
                </div>
                <div>
                    <label for="q">Termo</label>
                    <input id="q" name="q" type="search" value="<?= e($q) ?>"
                           placeholder="Digite e veja os resultados...">
                </div>
                <button type="submit">Buscar</button>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Título</th>
                        <th>Autor</th>
                        <th>Assunto</th>
                        <th>ISBN</th>
                        <th>Disponibilidade</th>
                    </tr>
                    </thead>
                    <tbody id="resultados"><?= $rowsHtml ?></tbody>
                </table>
            </div>

            <?php if ($demo): ?>
                <div class="demo-box">
                    Exibindo livros de demonstração. Sem reserva, sem capa e sem prateleira —
                    conforme decidido no PRODUCT.md.
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<footer>
    MVP Fase 1 — login por senha + catálogo. Painel, renovação, relatórios e notificação: próximas fases.
</footer>
</body>
</html>
