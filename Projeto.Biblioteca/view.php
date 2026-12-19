<?php
if (!defined('BIBLIOTECA_BOOT')) {
    http_response_code(403);
    exit;
}
$nome = (string)($user['nome'] ?? '');
$perfil = (string)($user['perfil'] ?? '');
$titulosPagina = ['login' => 'Entrar', 'catalogo' => 'Catálogo', 'painel' => 'Meus empréstimos', 'avisos' => 'Avisos', 'quem-somos' => 'Quem somos', 'como-chegar' => 'Como chegar'];
$tituloPagina = $titulosPagina[$route] ?? '';
$iniciais = '';
foreach (preg_split('/\s+/', trim($nome)) as $p) {
    if ($p !== '' && strlen($iniciais) < 2) { $iniciais .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8')); }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>(function(){try{var f=localStorage.getItem('bibFontScale');if(f){document.documentElement.style.fontSize=f+'%';}if(localStorage.getItem('bibContraste')==='1'){document.documentElement.classList.add('alto-contraste');}}catch(e){}})();</script>
    <title>Biblioteca Escolar<?= $tituloPagina !== '' ? ' - ' . e($tituloPagina) : '' ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='12' fill='%23BEA781'/%3E%3Ctext x='32' y='44' font-size='36' text-anchor='middle' fill='%233D3128' font-family='Arial' font-weight='bold'%3EB%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body class="<?= $user === null ? 'page-login' : 'page-app' ?>">
<a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

<?php if ($user === null && !in_array($route, ['quem-somos', 'como-chegar'], true)): ?>
    <div class="login-shell">
        <div class="login-panel" role="main" tabindex="-1" id="conteudo">
            <div class="access-tools" role="group" aria-label="Acessibilidade: tamanho do texto e contraste">
                <span class="access-label">Texto:</span>
                <button type="button" class="access-btn" data-font-step="-1" aria-label="Diminuir tamanho do texto">A-</button>
                <button type="button" class="access-btn" data-font-reset aria-label="Restaurar tamanho do texto">A</button>
                <button type="button" class="access-btn" data-font-step="1" aria-label="Aumentar tamanho do texto">A+</button>
                <button type="button" class="access-btn" data-contrast-toggle aria-pressed="false" aria-label="Ativar alto contraste">Contraste</button>
            </div>
            <div class="login-brand">
                <div class="brand-mark" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none"><path d="M12 6.5c-1.5-1.1-3.5-1.75-5.5-1.75H4.25A1.75 1.75 0 0 0 2.5 6.5v10.75c0 .966.784 1.75 1.75 1.75H6.5c2 0 4 .65 5.5 1.75m0-14.25c1.5-1.1 3.5-1.75 5.5-1.75h2.25c.966 0 1.75.784 1.75 1.75v10.75a1.75 1.75 0 0 1-1.75 1.75H17.5c-2 0-4 .65-5.5 1.75m0-14.25V20.75" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </div>
                <span class="brand-name">Biblioteca Escolar</span>
            </div>

            <div class="login-card card">
                <div class="login-card-head">
                    <p class="eyebrow">Acesso ao sistema</p>
                    <h1>Bem-vindo de volta</h1>
                    <p class="subtitle">Entre com seu e-mail e senha para acessar o catálogo e seus empréstimos.</p>
                </div>

                <?= $flashHtml ?>

                <form method="post" action="index.php?route=login" class="form-stack">
                    <input type="hidden" name="acao" value="login">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

                    <div class="field">
                        <label for="email">E-mail</label>
                        <input id="email" name="email" type="email" required autocomplete="username" placeholder="seu.nome@escola.com">
                    </div>

                    <div class="field">
                        <label for="senha">Senha</label>
                        <input id="senha" name="senha" type="password" required autocomplete="current-password" placeholder="Digite sua senha">
                    </div>

                    <button type="submit" class="btn-primary btn-full">Entrar</button>
                </form>

                <?php if ($demo): ?>
                    <div class="demo-box">
                        <strong>Modo demonstração</strong>
                        <p>Banco não conectado. Use uma das contas abaixo (senha <code>123456</code>):</p>
                        <ul>
                            <li><code>aluno@escola.test</code> — aluno (painel + renovação)</li>
                            <li><code>biblioteca@escola.test</code> — bibliotecário</li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
            <p class="login-foot">Acesso restrito a alunos e equipe da biblioteca.</p>
            <p class="login-foot"><a href="index.php?route=quem-somos" style="color:inherit;text-decoration:underline;">Quem somos</a> · <a href="index.php?route=como-chegar" style="color:inherit;text-decoration:underline;">Como chegar</a></p>
        </div>
    </div>

<?php elseif (in_array($route, ['quem-somos','como-chegar'], true)): ?>
    <div class="login-shell">
        <div class="login-panel" role="main" tabindex="-1" id="conteudo">
            <div class="access-tools" role="group" aria-label="Acessibilidade: tamanho do texto e contraste">
                <span class="access-label">Texto:</span>
                <button type="button" class="access-btn" data-font-step="-1" aria-label="Diminuir tamanho do texto">A-</button>
                <button type="button" class="access-btn" data-font-reset aria-label="Restaurar tamanho do texto">A</button>
                <button type="button" class="access-btn" data-font-step="1" aria-label="Aumentar tamanho do texto">A+</button>
                <button type="button" class="access-btn" data-contrast-toggle aria-pressed="false" aria-label="Ativar alto contraste">Contraste</button>
            </div>
            <div class="login-brand">
                <div class="brand-mark" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none"><path d="M12 6.5c-1.5-1.1-3.5-1.75-5.5-1.75H4.25A1.75 1.75 0 0 0 2.5 6.5v10.75c0 .966.784 1.75 1.75 1.75H6.5c2 0 4 .65 5.5 1.75m0-14.25c1.5-1.1 3.5-1.75 5.5-1.75h2.25c.966 0 1.75.784 1.75 1.75v10.75a1.75 1.75 0 0 1-1.75 1.75H17.5c-2 0-4 .65-5.5 1.75m0-14.25V20.75" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </div>
                <span class="brand-name">Biblioteca Escolar</span>
            </div>
            <div class="login-card card">
                <?php if ($route === 'quem-somos'): ?>
                    <div class="login-card-head">
                        <p class="eyebrow">Institucional</p>
                        <h1>Quem somos</h1>
                        <p class="subtitle">A Biblioteca Escolar apoia alunos e professores com um acervo organizado e empréstimos simples e acessíveis.</p>
                    </div>
                    <div class="form-stack" style="gap:12px; color:var(--ink-soft); line-height:1.7;">
                        <p>Nosso objetivo é incentivar a leitura e facilitar o acesso aos livros da escola, com consulta ao catálogo e acompanhamento de empréstimos pela internet.</p>
                        <p>Atendimento e empréstimos são realizados pela equipe da biblioteca no balcão.</p>
                    </div>
                <?php else: ?>
                    <div class="login-card-head">
                        <p class="eyebrow">Institucional</p>
                        <h1>Como chegar</h1>
                        <p class="subtitle">Estamos dentro da escola, prontos para receber você.</p>
                    </div>
                    <div class="form-stack" style="gap:12px; color:var(--ink-soft); line-height:1.7;">
                        <p><strong style="color:var(--ink);">Endereço:</strong> (preencha com o endereço da escola)</p>
                        <p><strong style="color:var(--ink);">Horário:</strong> em horário de funcionamento da escola.</p>
                        <p><strong style="color:var(--ink);">Contato:</strong> procure a equipe da biblioteca no balcão.</p>
                    </div>
                <?php endif; ?>
                <?= $flashHtml ?>
                <div style="margin-top:20px; display:flex; gap:10px; flex-wrap:wrap;">
                    <a class="btn-primary" href="index.php?route=login" style="text-decoration:none;">Entrar no sistema</a>
                    <a class="btn-secondary" href="index.php?route=<?= $route === 'quem-somos' ? 'como-chegar' : 'quem-somos' ?>" style="text-decoration:none;"><?= $route === 'quem-somos' ? 'Como chegar' : 'Quem somos' ?></a>
                </div>
            </div>
            <p class="login-foot"><a href="index.php?route=login" style="color:inherit;text-decoration:underline;">Voltar ao login</a></p>
        </div>
    </div>

<?php else: ?>
    <div class="app-shell">
        <aside class="sidebar">
            <div class="sidebar-brand">
                <div class="brand-mark" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M12 6.5c-1.5-1.1-3.5-1.75-5.5-1.75H4.25A1.75 1.75 0 0 0 2.5 6.5v10.75c0 .966.784 1.75 1.75 1.75H6.5c2 0 4 .65 5.5 1.75m0-14.25c1.5-1.1 3.5-1.75 5.5-1.75h2.25c.966 0 1.75.784 1.75 1.75v10.75a1.75 1.75 0 0 1-1.75 1.75H17.5c-2 0-4 .65-5.5 1.75m0-14.25V20.75" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </div>
                <span class="brand-name">Biblioteca<br><small>Escolar</small></span>
            </div>

            <nav class="side-nav" aria-label="Navegação principal">
                <a class="side-link <?= $route === 'painel' ? 'active' : '' ?>" href="index.php?route=painel">
                    <span class="side-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v11a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5v-11Z" stroke="currentColor" stroke-width="1.6"/><path d="M8 8h8M8 12h5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span>
                    <span>Meus empréstimos</span>
                </a>
                <a class="side-link <?= $route === 'catalogo' ? 'active' : '' ?>" href="index.php?route=catalogo">
                    <span class="side-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="m21 21-4.3-4.3M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span>
                    <span>Catálogo</span>
                </a>
                <a class="side-link <?= $route === 'avisos' ? 'active' : '' ?>" href="index.php?route=avisos">
                    <span class="side-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M12 5a4 4 0 0 0-4 4v2.5l-1.5 2.5h11L16 11.5V9a4 4 0 0 0-4-4Z" stroke="currentColor" stroke-width="1.6"/><path d="M9 17a3 3 0 0 0 6 0" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span>
                    <span>Avisos</span>
                    <?php if ($avisosNaoLidos > 0): ?><span class="nav-badge"><?= (int)$avisosNaoLidos ?></span><?php endif; ?>
                </a>
                <?php if ($perfil === 'BIBLIOTECARIO'): ?>
                    <div class="side-sep"></div>
                    <a class="side-link" href="bibliotecario.php">
                        <span class="side-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M4 7h16M4 12h16M4 17h10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span>
                        <span>Área do bibliotecário</span>
                    </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-foot">
                <div class="access-tools" role="group" aria-label="Acessibilidade: tamanho do texto e contraste">
                    <span class="access-label">Texto:</span>
                    <button type="button" class="access-btn" data-font-step="-1" aria-label="Diminuir tamanho do texto">A-</button>
                    <button type="button" class="access-btn" data-font-reset aria-label="Restaurar tamanho do texto">A</button>
                    <button type="button" class="access-btn" data-font-step="1" aria-label="Aumentar tamanho do texto">A+</button>
                    <button type="button" class="access-btn" data-contrast-toggle aria-pressed="false" aria-label="Ativar alto contraste">Contraste</button>
                </div>
                <div class="user-chip">
                    <div class="avatar" aria-hidden="true"><?= e($iniciais !== '' ? $iniciais : 'U') ?></div>
                    <div class="user-chip-info">
                        <div class="user-chip-name"><?= e($nome) ?></div>
                        <div class="user-chip-role"><?= e($perfil === 'BIBLIOTECARIO' ? 'Bibliotecário' : 'Aluno') ?></div>
                    </div>
                </div>
                <form method="post" action="index.php">
                    <input type="hidden" name="acao" value="logout">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <button class="btn-ghost btn-full" type="submit">Sair</button>
                </form>
            </div>
        </aside>

        <div class="main-wrap">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="mobile-menu" id="mobileMenu" type="button" aria-label="Abrir menu" aria-expanded="false">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </button>
                    <div>
                        <p class="eyebrow"><?php
                            if ($route === 'painel') { echo 'Área do aluno'; }
                            elseif ($route === 'catalogo') { echo 'Acervo'; }
                            else { echo 'Comunicações'; }
                        ?></p>
                        <h2 class="topbar-title"><?php
                            if ($route === 'painel') { echo 'Meus empréstimos'; }
                            elseif ($route === 'catalogo') { echo 'Catálogo de livros'; }
                            else { echo 'Avisos'; }
                        ?></h2>
                    </div>
                </div>
                <div class="topbar-right">
                    <span class="pill pill-muted"><?= $demo ? 'Modo demonstração' : 'Conectado' ?></span>
                </div>
            </header>

            <main class="content" id="conteudo" tabindex="-1">
                <?= $flashHtml ?>

                <?php if ($route === 'painel'): ?>
                    <?php
                        $hoje = date('Y-m-d');
                        $atrasadosCount = (int)$totalAtrasadosAluno;
                    ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon stat-icon-blue" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M7 4.5h7l4 4V17A2.5 2.5 0 0 1 15.5 19.5h-8A2.5 2.5 0 0 1 5 17V7a2.5 2.5 0 0 1 2-2.45Z" stroke="currentColor" stroke-width="1.6"/><path d="M14 4.5V9h4" stroke="currentColor" stroke-width="1.6"/></svg></div>
                            <div><div class="stat-label">Empréstimos ativos</div><div class="stat-value"><?= (int)$totalEmprestimosAtivos ?></div></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon <?= $atrasadosCount > 0 ? 'stat-icon-red' : 'stat-icon-green' ?>" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="7.5" stroke="currentColor" stroke-width="1.6"/><path d="M12 8v4l2.5 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></div>
                            <div><div class="stat-label">Atrasados</div><div class="stat-value <?= $atrasadosCount > 0 ? 'text-danger' : '' ?>"><?= $atrasadosCount ?></div></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon stat-icon-amber" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M12 5a4 4 0 0 0-4 4v2.5l-1.5 2.5h11L16 11.5V9a4 4 0 0 0-4-4Z" stroke="currentColor" stroke-width="1.6"/><path d="M9 17a3 3 0 0 0 6 0" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></div>
                            <div><div class="stat-label">Avisos não lidos</div><div class="stat-value"><?= (int)$avisosNaoLidos ?></div></div>
                        </div>
                    </div>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title">Seus livros emprestados</h3>
                                <p class="card-sub">Acompanhe prazos e renove quando precisar. Limite: 2 livros, 7 dias, até 3 renovações.</p>
                            </div>
                        </div>

                        <div class="table-wrap">
                            <table class="table">
                                <thead>
                                <tr>
                                    <th>Livro</th>
                                    <th>Emprestado em</th>
                                    <th>Devolução prevista</th>
                                    <th>Situação</th>
                                    <th>Renovações</th>
                                    <th class="col-acoes">Ação</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php if ($meusEmprestimos === []): ?>
                                    <tr><td colspan="6" class="vazio">
                                        <div class="empty-state">
                                            <div class="empty-title">Nenhum empréstimo encontrado</div>
                                            <div class="empty-sub">Quando você pegar um livro na biblioteca, ele aparecerá aqui.</div>
                                        </div>
                                    </td></tr>
                                <?php else: ?>
                                    <?php foreach ($meusEmprestimos as $emp): ?>
                                        <?php
                                            $ehAtivo = ($emp['status'] ?? '') === 'ATIVO';
                                            $prevista = (string)($emp['data_prevista'] ?? '');
                                            $atrasado = $ehAtivo && $prevista < $hoje;
                                            $renovacoes = (int)($emp['renovacoes'] ?? 0);
                                            $restam = max(0, 3 - $renovacoes);
                                            $podeRenovar = $ehAtivo && !$atrasado && $renovacoes < 3;
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="book-cell">
                                                    <div class="book-title"><?= e((string)($emp['titulo'] ?? '')) ?></div>
                                                    <div class="book-meta"><?= e((string)($emp['autor'] ?? '')) ?><?php if (!empty($emp['codigo_barras'])): ?><?= !empty($emp['autor']) ? ' · ' : '' ?><span class="mono"><?= e((string)$emp['codigo_barras']) ?></span><?php endif; ?></div>
                                                </div>
                                            </td>
                                            <td><?= e(fmtData((string)($emp['data_emprestimo'] ?? ''))) ?></td>
                                            <td class="<?= $atrasado ? 'text-danger fw-600' : '' ?>"><?= e(fmtData($prevista)) ?></td>
                                            <td>
                                                <?php if (!$ehAtivo): ?>
                                                    <span class="status status-neutral">Devolvido</span>
                                                <?php elseif ($atrasado): ?>
                                                    <span class="status indisponivel">Atrasado</span>
                                                <?php else: ?>
                                                    <span class="status ok">No prazo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="muted"><?= $renovacoes ?>/3</span>
                                                <?php if ($ehAtivo): ?><span class="muted small">(restam <?= $restam ?>)</span><?php endif; ?>
                                            </td>
                                            <td class="col-acoes">
                                                <?php if ($podeRenovar): ?>
                                                    <form method="post" action="index.php?route=painel" class="inline-form" onsubmit="return confirm('Renovar este empréstimo por mais 7 dias?');">
                                                        <input type="hidden" name="acao" value="renovar">
                                                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                                        <input type="hidden" name="emprestimo_id" value="<?= (int)$emp['id'] ?>">
                                                        <button type="submit" class="btn-sm">Renovar +7 dias</button>
                                                    </form>
                                                <?php elseif ($ehAtivo && $atrasado): ?>
                                                    <span class="muted small">Devolva na biblioteca</span>
                                                <?php elseif ($ehAtivo && $renovacoes >= 3): ?>
                                                    <span class="muted small">Limite atingido</span>
                                                <?php else: ?>
                                                    <span class="muted small">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <p class="page-note">Regras: a renovação só é permitida para empréstimos no prazo, feitos pelo próprio aluno, com no máximo 3 renovações (cada uma adiciona 7 dias).</p>

                <?php elseif ($route === 'catalogo'): ?>
                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title">Buscar no acervo</h3>
                                <p class="card-sub">Pesquise por título, autor, assunto ou ISBN.</p>
                            </div>
                        </div>

                        <form id="formBusca" class="search-row" method="get" action="index.php">
                            <input type="hidden" name="route" value="catalogo">
                            <div class="field">
                                <label for="campo">Buscar por</label>
                                <select id="campo" name="campo">
                                    <option value="titulo" <?= $campo === 'titulo' ? 'selected' : '' ?>>Título</option>
                                    <option value="autor" <?= $campo === 'autor' ? 'selected' : '' ?>>Autor</option>
                                    <option value="assunto" <?= $campo === 'assunto' ? 'selected' : '' ?>>Assunto</option>
                                    <option value="isbn" <?= $campo === 'isbn' ? 'selected' : '' ?>>ISBN</option>
                                </select>
                            </div>
                            <div class="field field-grow">
                                <label for="q">Termo de busca</label>
                                <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Digite para pesquisar...">
                            </div>
                            <div class="field field-action">
                                <label class="label-hidden" aria-hidden="true">Buscar</label>
                                <button type="submit" class="btn-primary">Buscar</button>
                            </div>
                        </form>

                        <div class="table-wrap">
                            <table class="table">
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
                    </section>

                <?php elseif ($route === 'avisos'): ?>
                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title">Seus avisos</h3>
                                <p class="card-sub">Avisos de atraso e comunicações da biblioteca. Reforços são enviados a cada 21 dias até a devolução.</p>
                            </div>
                        </div>

                        <?php if ($avisos === []): ?>
                            <div class="empty-state empty-state-pad">
                                <div class="empty-title">Nenhum aviso por aqui</div>
                                <div class="empty-sub">Quando houver algum aviso sobre seus empréstimos, ele aparecerá nesta página.</div>
                            </div>
                        <?php else: ?>
                            <ul class="notice-list">
                                <?php foreach ($avisos as $aviso): ?>
                                    <?php
                                        $lido = $demo ? !empty($aviso['lido']) : !empty($aviso['lido_em']);
                                        $dataAviso = (string)($aviso['criado_em'] ?? '');
                                        $tsAviso = $dataAviso !== '' ? strtotime($dataAviso) : false;
                                    ?>
                                    <li class="notice <?= $lido ? 'notice-read' : 'notice-unread' ?>">
                                        <div class="notice-dot" aria-hidden="true"></div>
                                        <div class="notice-body">
                                            <div class="notice-msg"><?= e((string)($aviso['mensagem'] ?? '')) ?></div>
                                            <div class="notice-meta"><?= e($tsAviso !== false ? date('d/m/Y H:i', $tsAviso) : '') ?></div>
                                        </div>
                                        <?php if (!$lido): ?>
                                            <form method="post" action="index.php?route=avisos" class="notice-action">
                                                <input type="hidden" name="acao" value="marcar_aviso_lido">
                                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="aviso_id" value="<?= (int)($aviso['id'] ?? 0) ?>">
                                                <button type="submit" class="btn-ghost btn-sm-ghost">Marcar como lido</button>
                                            </form>
                                        <?php elseif ($lido): ?>
                                            <span class="notice-read-label">Lido</span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

                <?php if ($demo): ?>
                    <p class="page-note page-note-demo">Modo demonstração ativo: os dados são exemplos e as ações ficam salvas apenas na sessão. Importe <code>database/schema.sql</code> e configure <code>app.php</code> para usar o MySQL.</p>
                <?php endif; ?>
            </main>

            <footer class="footer">
                <span>Biblioteca Escolar</span>
                <span class="footer-sep">·</span>
                <span>Empréstimo: 2 livros · 7 dias · até 3 renovações</span>
            </footer>
        </div>
    </div>
<?php endif; ?>

</body>
</html>
