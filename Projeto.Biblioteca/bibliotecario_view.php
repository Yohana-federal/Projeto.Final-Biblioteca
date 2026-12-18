<?php
if (!defined('BIBLIOTECA_BOOT')) { http_response_code(403); exit; }
$nome = (string)($nomeUsuario ?? 'BibliotecÃƒÆ’Ã‚Â¡rio');
$iniciais = '';
foreach (preg_split('/\s+/', trim($nome)) as $p) { if ($p !== '' && strlen($iniciais) < 2) { $iniciais .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8')); } }
$sec = $sec ?? 'painel';
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Biblioteca Escolar - Painel do BibliotecÃƒÆ’Ã‚Â¡rio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/bibliotecario.js" defer></script>
</head>
<body class="page-app">
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-mark" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M12 6.5c-1.5-1.1-3.5-1.75-5.5-1.75H4.25A1.75 1.75 0 0 0 2.5 6.5v10.75c0 .966.784 1.75 1.75 1.75H6.5c2 0 4 .65 5.5 1.75m0-14.25c1.5-1.1 3.5-1.75 5.5-1.75h2.25c.966 0 1.75.784 1.75 1.75v10.75a1.75 1.75 0 0 1-1.75 1.75H17.5c-2 0-4 .65-5.5 1.75m0-14.25V20.75" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
            </div>
            <span class="brand-name">Biblioteca<br><small>Escolar</small></span>
        </div>

        <nav class="side-nav" aria-label="NavegaÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o do bibliotecÃƒÆ’Ã‚Â¡rio">
            <a class="side-link <?= $sec === 'painel' ? 'active' : '' ?>" href="bibliotecario.php?sec=painel">
                <span class="side-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M4 4h7v7H4V4Zm9 0h7v7h-7V4ZM4 13h7v7H4v-7Zm9 0h7v7h-7v-7Z" stroke="currentColor" stroke-width="1.6"/></svg></span>
                <span>VisÃƒÆ’Ã‚Â£o geral</span>
            </a>
            <a class="side-link <?= in_array($sec, ['livros','livro_detalhe','livro_novo','livro_editar'], true) ? 'active' : '' ?>" href="bibliotecario.php?sec=livros">
                <span class="side-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M6 4.5h9.5A1.5 1.5 0 0 1 17 6v13l-2.5-1.5L12 19l-2.5-1.5L7 19V6a1.5 1.5 0 0 1 1.5-1.5Z" stroke="currentColor" stroke-width="1.6"/><path d="M9 8h5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span>
                <span>Livros</span>
            </a>
            <a class="side-link <?= in_array($sec, ['emprestimos','emprestimo_detalhe','emprestimo_novo','emprestimo_editar','emprestimo'], true) ? 'active' : '' ?>" href="bibliotecario.php?sec=emprestimos">
                <span class="side-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M7 7h10M7 12h6M7 17h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M5 4h14v16H5z" stroke="currentColor" stroke-width="1.6"/></svg></span>
                <span>EmprÃ©stimos</span>
            </a>
            <a class="side-link <?= $sec === 'devolucao' ? 'active' : '' ?>" href="bibliotecario.php?sec=devolucao">
                <span class="side-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M7 10 4 7l3-3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M4 7h10a4 4 0 0 1 0 8H9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span>
                <span>DevoluÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o</span>
            </a>
            <a class="side-link <?= $sec === 'cadastro' ? 'active' : '' ?>" href="bibliotecario.php?sec=cadastro">
                <span class="side-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span>
                <span>Cadastrar livro</span>
            </a>
            <a class="side-link <?= $sec === 'relatorios' ? 'active' : '' ?>" href="bibliotecario.php?sec=relatorios">
                <span class="side-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M5 19V9m7 10V5m7 14v-7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span>
                <span>RelatÃƒÆ’Ã‚Â³rios</span>
            </a>
            <div class="side-sep"></div>
            <a class="side-link" href="index.php?route=catalogo">
                <span class="side-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="m21 21-4.3-4.3M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span>
                <span>Ver catÃƒÆ’Ã‚Â¡logo</span>
            </a>
        </nav>

        <div class="sidebar-foot">
            <div class="user-chip">
                <div class="avatar" aria-hidden="true"><?= e($iniciais !== '' ? $iniciais : 'B') ?></div>
                <div class="user-chip-info">
                    <div class="user-chip-name"><?= e($nome) ?></div>
                    <div class="user-chip-role">BibliotecÃƒÆ’Ã‚Â¡rio</div>
                </div>
            </div>
            <form method="post" action="bibliotecario.php">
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
                    <p class="eyebrow">ÃƒÆ’Ã‚Ârea do bibliotecÃƒÆ’Ã‚Â¡rio</p>
                    <h2 class="topbar-title"><?php
                        $tit = ['painel' => 'VisÃ£o geral', 'cadastro' => 'Cadastrar livro', 'emprestimo' => 'Registrar emprÃ©stimo', 'devolucao' => 'Registrar devoluÃ§Ã£o', 'relatorios' => 'RelatÃ³rios', 'livros' => 'Livros', 'livro_detalhe' => 'Detalhes do livro', 'livro_novo' => 'Novo livro registrado', 'livro_editar' => 'Editar livro', 'emprestimos' => 'EmprÃ©stimos', 'emprestimo_detalhe' => 'Detalhes do emprÃ©stimo', 'emprestimo_novo' => 'Realizar emprÃ©stimo', 'emprestimo_editar' => 'Editar emprÃ©stimo'];
                        echo e($tit[$sec] ?? 'Painel');
                    ?></h2>
                </div>
            </div>
            <div class="topbar-right">
                <span class="pill pill-muted"><?= $demo ? 'Modo demonstraÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o' : 'Conectado' ?></span>
            </div>
        </header>

        <main class="content">
            <?= $flashHtml ?>

            <?php if ($sec === 'livros'): ?>
                <div class="page-head">
                    <div>
                        <p class="eyebrow">Acervo</p>
                        <h3 class="page-title">Empréstimos realizados</h3>
                        <p class="card-sub">Clique no tÃƒÆ’Ã‚Â­tulo para ver os detalhes. Use os ÃƒÆ’Ã‚Â­cones para editar ou excluir.</p>
                    </div>
                    <div class="page-head-actions">
                        <a class="btn-primary" href="bibliotecario.php?sec=livro_novo">Novo livro registrado</a>
                    </div>
                </div>

                <section class="card">
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>TÃƒÆ’Ã‚Â­tulo</th><th>Autor</th><th>Assunto</th><th>ISBN</th><th>DisponÃƒÆ’Ã‚Â­veis</th><th class="col-acoes">AÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Âµes</th></tr></thead>
                            <tbody>
                            <?php if (empty($livrosCrud)): ?>
                                <tr><td colspan="6" class="vazio"><div class="empty-state"><div class="empty-title">Nenhum livro cadastrado</div><div class="empty-sub">Clique em ÃƒÂ¢Ã¢â€šÂ¬Ã…â€œNovo livro registradoÃƒÂ¢Ã¢â€šÂ¬Ã‚Â para adicionar o primeiro tÃƒÆ’Ã‚Â­tulo.</div></div></td></tr>
                            <?php else: foreach ($livrosCrud as $livro): $idL=(int)($livro['id']??0); $total=(int)($livro['total']??0); $disp=(int)($livro['disponiveis']??0); ?>
                                <tr>
                                    <td><a class="table-link" href="bibliotecario.php?sec=livro_detalhe&id=<?= $idL ?>"><?= e((string)$livro['titulo']) ?></a></td>
                                    <td><?= e((string)($livro['autor'] ?? '')) ?></td>
                                    <td><?= e((string)($livro['assunto'] ?? '-')) ?></td>
                                    <td class="mono"><?= e((string)($livro['isbn'] ?? '-')) ?></td>
                                    <td><?= $disp > 0 ? '<span class="status ok">'.$disp.'/'.$total.'</span>' : '<span class="status indisponivel">'.$disp.'/'.$total.'</span>' ?></td>
                                    <td class="col-acoes">
                                        <div class="row-actions">
                                            <a class="icon-btn" href="bibliotecario.php?sec=livro_editar&id=<?= $idL ?>" title="Editar" aria-label="Editar">
                                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 20h4l10.2-10.2a1 1 0 0 0 0-1.4l-2.6-2.6a1 1 0 0 0-1.4 0L4 16v4Z" stroke="currentColor" stroke-width="1.7"/><path d="m12.5 6.5 3 3" stroke="currentColor" stroke-width="1.7"/></svg>
                                            </a>
                                            <form method="post" action="bibliotecario.php?sec=livros" class="inline-form" onsubmit="return confirm('Excluir este livro? Esta aÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o nÃƒÆ’Ã‚Â£o pode ser desfeita.');">
                                                <input type="hidden" name="acao" value="livro_excluir">
                                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="id" value="<?= $idL ?>">
                                                <button type="submit" class="icon-btn icon-btn-danger" title="Excluir" aria-label="Excluir">
                                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7Z" stroke="currentColor" stroke-width="1.7"/><path d="M9 7V5h6v2M10 11v5m4-5v5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            <?php elseif ($sec === 'livro_detalhe' && $livroDetalhe): ?>
                <a class="back-link" href="bibliotecario.php?sec=livros">ÃƒÂ¢Ã¢â‚¬Â Ã‚Â Voltar para a lista de livros</a>
                <section class="card">
                    <div class="card-header">
                        <div>
                            <p class="eyebrow">Detalhes</p>
                            <h3 class="card-title" style="font-size:1.25rem;"><?= e((string)$livroDetalhe['titulo']) ?></h3>
                            <p class="card-sub">InformaÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Âµes completas do livro cadastrado no acervo.</p>
                        </div>
                        <div class="page-head-actions">
                            <a class="btn-secondary" href="bibliotecario.php?sec=livro_editar&id=<?= (int)$livroDetalhe['id'] ?>">Editar</a>
                            <form method="post" action="bibliotecario.php?sec=livros" class="inline-form" onsubmit="return confirm('Excluir este livro? Esta aÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o nÃƒÆ’Ã‚Â£o pode ser desfeita.');">
                                <input type="hidden" name="acao" value="livro_excluir">
                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int)$livroDetalhe['id'] ?>">
                                <button type="submit" class="btn-ghost" style="border-color:#E5C3B9;color:#A94E43;">Excluir</button>
                            </form>
                        </div>
                    </div>
                    <div class="detail-grid">
                        <div class="detail-item"><span class="detail-label">TÃƒÆ’Ã‚Â­tulo</span><div class="detail-value"><?= e((string)$livroDetalhe['titulo']) ?></div></div>
                        <div class="detail-item"><span class="detail-label">Autor</span><div class="detail-value"><?= e((string)($livroDetalhe['autor'] ?? '-')) ?></div></div>
                        <div class="detail-item"><span class="detail-label">Assunto</span><div class="detail-value"><?= e((string)($livroDetalhe['assunto'] ?? '-')) ?></div></div>
                        <div class="detail-item"><span class="detail-label">ISBN</span><div class="detail-value mono"><?= e((string)($livroDetalhe['isbn'] ?? '-')) ?></div></div>
                        <div class="detail-item"><span class="detail-label">Editora</span><div class="detail-value"><?= e((string)($livroDetalhe['editora'] ?? '-')) ?></div></div>
                        <div class="detail-item"><span class="detail-label">Ano de publicaÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o</span><div class="detail-value"><?= e((string)($livroDetalhe['ano_publicacao'] ?? '-')) ?></div></div>
                        <div class="detail-item"><span class="detail-label">Exemplares disponÃƒÆ’Ã‚Â­veis</span><div class="detail-value"><?= (int)($livroDetalhe['disponiveis'] ?? 0) ?> de <?= (int)($livroDetalhe['total'] ?? 0) ?></div></div>
                        <div class="detail-item"><span class="detail-label">SituaÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o</span><div class="detail-value"><?php $disp=(int)($livroDetalhe['disponiveis']??0); echo $disp>0 ? '<span class="status ok">DisponÃƒÆ’Ã‚Â­vel</span>' : '<span class="status indisponivel">IndisponÃƒÆ’Ã‚Â­vel</span>'; ?></div></div>
                    </div>
                </section>

            <?php elseif ($sec === 'livro_novo' || ($sec === 'livro_editar' && $livroDetalhe)): ?>
                <a class="back-link" href="bibliotecario.php?sec=livros">ÃƒÂ¢Ã¢â‚¬Â Ã‚Â Voltar para a lista de livros</a>
                <section class="card">
                    <div class="card-header">
                        <div>
                            <p class="eyebrow">Acervo</p>
                            <h3 class="card-title"><?= $sec === 'livro_editar' ? 'Editar livro' : 'Novo livro registrado' ?></h3>
                            <p class="card-sub"><?= $sec === 'livro_editar' ? 'Atualize os dados do livro.' : 'Preencha os dados do tÃƒÆ’Ã‚Â­tulo para cadastrÃƒÆ’Ã‚Â¡-lo no acervo.' ?></p>
                        </div>
                    </div>
                    <form method="post" action="bibliotecario.php?sec=<?= $sec === 'livro_editar' ? 'livro_editar&id='.(int)$formLivro['id'] : 'livro_novo' ?>" class="form-grid">
                        <input type="hidden" name="acao" value="<?= $sec === 'livro_editar' ? 'livro_atualizar' : 'livro_criar' ?>">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <?php if ($sec === 'livro_editar'): ?><input type="hidden" name="id" value="<?= (int)$formLivro['id'] ?>"><?php endif; ?>
                        <div class="field field-full">
                            <label for="titulo">TÃƒÆ’Ã‚Â­tulo *</label>
                            <input id="titulo" name="titulo" type="text" required value="<?= e($formLivro['titulo']) ?>" placeholder="Ex.: Dom Casmurro">
                        </div>
                        <div class="field">
                            <label for="autor">Autor *</label>
                            <input id="autor" name="autor" type="text" required value="<?= e($formLivro['autor']) ?>" placeholder="Nome do autor">
                        </div>
                        <div class="field">
                            <label for="assunto">Assunto</label>
                            <input id="assunto" name="assunto" type="text" value="<?= e($formLivro['assunto']) ?>" placeholder="Ex.: Literatura">
                        </div>
                        <div class="field">
                            <label for="isbn">ISBN</label>
                            <input id="isbn" name="isbn" type="text" value="<?= e($formLivro['isbn']) ?>" placeholder="978...">
                        </div>
                        <div class="field">
                            <label for="editora">Editora</label>
                            <input id="editora" name="editora" type="text" value="<?= e($formLivro['editora']) ?>">
                        </div>
                        <div class="field">
                            <label for="ano_publicacao">Ano de publicaÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o</label>
                            <input id="ano_publicacao" name="ano_publicacao" type="number" min="1500" max="2100" value="<?= e($formLivro['ano_publicacao']) ?>" placeholder="2024">
                        </div>
                        <?php if ($sec === 'livro_novo'): ?>
                        <div class="field">
                            <label for="quantidade">Quantidade de exemplares</label>
                            <input id="quantidade" name="quantidade" type="number" min="1" max="50" value="<?= e($formLivro['quantidade']) ?>">
                            <p class="field-hint">Um cÃƒÆ’Ã‚Â³digo de barras serÃƒÆ’Ã‚Â¡ gerado para cada exemplar.</p>
                        </div>
                        <?php endif; ?>
                        <div class="field-full form-actions">
                            <button type="submit" class="btn-primary"><?= $sec === 'livro_editar' ? 'Salvar alteraÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Âµes' : 'Cadastrar livro' ?></button>
                            <a class="btn-secondary" href="bibliotecario.php?sec=livros">Cancelar</a>
                        </div>
                    </form>
                </section>
            <?php elseif ($sec === 'painel'): ?>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-blue" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M7 4.5h7l4 4V17A2.5 2.5 0 0 1 15.5 19.5h-8A2.5 2.5 0 0 1 5 17V7a2.5 2.5 0 0 1 2-2.45Z" stroke="currentColor" stroke-width="1.6"/><path d="M14 4.5V9h4" stroke="currentColor" stroke-width="1.6"/></svg></div>
                        <div><div class="stat-label">EmprÃƒÆ’Ã‚Â©stimos ativos</div><div class="stat-value"><?= count($emprestimosAtivos) ?></div></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon <?= count($atrasados) > 0 ? 'stat-icon-red' : 'stat-icon-green' ?>" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="7.5" stroke="currentColor" stroke-width="1.6"/><path d="M12 8v4l2.5 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></div>
                        <div><div class="stat-label">Atrasados</div><div class="stat-value <?= count($atrasados) > 0 ? 'text-danger' : '' ?>"><?= count($atrasados) ?></div></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-amber" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M5 6h14M5 12h14M5 18h8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></div>
                        <div><div class="stat-label">TÃƒÆ’Ã‚Â­tulos no acervo</div><div class="stat-value"><?= count($acervoResumo) ?></div></div>
                    </div>
                </div>

                <section class="card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">EmprÃƒÆ’Ã‚Â©stimos ativos</h3>
                            <p class="card-sub">Acompanhe os emprÃƒÆ’Ã‚Â©stimos em andamento e identifique atrasos.</p>
                        </div>
                        <a class="btn-secondary" href="bibliotecario.php?sec=emprestimo">Novo emprÃƒÆ’Ã‚Â©stimo</a>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Aluno</th><th>MatrÃƒÆ’Ã‚Â­cula</th><th>Turma</th><th>Livro</th><th>CÃƒÆ’Ã‚Â³digo</th><th>Prevista</th><th>SituaÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o</th></tr></thead>
                            <tbody>
                            <?php if ($emprestimosAtivos === []): ?>
                                <tr><td colspan="7" class="vazio"><div class="empty-state"><div class="empty-title">Nenhum emprÃƒÆ’Ã‚Â©stimo ativo</div><div class="empty-sub">Os emprÃƒÆ’Ã‚Â©stimos registrados aparecerÃƒÆ’Ã‚Â£o aqui.</div></div></td></tr>
                            <?php else: foreach ($emprestimosAtivos as $emp): $atrasado = (string)$emp['data_prevista'] < date('Y-m-d'); ?>
                                <tr>
                                    <td><?= e((string)$emp['aluno_nome']) ?></td>
                                    <td class="mono"><?= e((string)$emp['aluno_matricula']) ?></td>
                                    <td><?= e((string)($emp['turma'] ?? '-')) ?></td>
                                    <td><div class="book-title"><?= e((string)$emp['titulo']) ?></div></td>
                                    <td class="mono"><?= e((string)$emp['codigo_barras']) ?></td>
                                    <td class="<?= $atrasado ? 'text-danger fw-600' : '' ?>"><?= e(fmtData((string)$emp['data_prevista'])) ?></td>
                                    <td><?= $atrasado ? '<span class="status indisponivel">Atrasado</span>' : '<span class="status ok">No prazo</span>' ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            <?php elseif ($sec === 'cadastro'): ?>
                <section class="card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Cadastro manual de livro</h3>
                            <p class="card-sub">Preencha os dados do tÃƒÆ’Ã‚Â­tulo. O sistema gera o cÃƒÆ’Ã‚Â³digo de barras de cada exemplar automaticamente.</p>
                        </div>
                    </div>
                    <form method="post" action="bibliotecario.php?sec=cadastro" class="form-grid">
                        <input type="hidden" name="acao" value="cadastrar_livro">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <div class="field field-full">
                            <label for="titulo">TÃƒÆ’Ã‚Â­tulo *</label>
                            <input id="titulo" name="titulo" type="text" required value="<?= e($formCadastro['titulo']) ?>" placeholder="Ex.: Dom Casmurro">
                        </div>
                        <div class="field">
                            <label for="autor">Autor *</label>
                            <input id="autor" name="autor" type="text" required value="<?= e($formCadastro['autor']) ?>" placeholder="Nome do autor">
                        </div>
                        <div class="field">
                            <label for="assunto">Assunto</label>
                            <input id="assunto" name="assunto" type="text" value="<?= e($formCadastro['assunto']) ?>" placeholder="Ex.: Literatura">
                        </div>
                        <div class="field">
                            <label for="isbn">ISBN</label>
                            <input id="isbn" name="isbn" type="text" value="<?= e($formCadastro['isbn']) ?>" placeholder="978...">
                        </div>
                        <div class="field">
                            <label for="editora">Editora</label>
                            <input id="editora" name="editora" type="text" value="<?= e($formCadastro['editora']) ?>">
                        </div>
                        <div class="field">
                            <label for="ano_publicacao">Ano de publicaÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o</label>
                            <input id="ano_publicacao" name="ano_publicacao" type="number" min="1500" max="2100" value="<?= e($formCadastro['ano_publicacao']) ?>" placeholder="2024">
                        </div>
                        <div class="field">
                            <label for="quantidade">Quantidade de exemplares</label>
                            <input id="quantidade" name="quantidade" type="number" min="1" max="50" value="<?= e($formCadastro['quantidade']) ?>">
                            <p class="field-hint">Um cÃƒÆ’Ã‚Â³digo de barras serÃƒÆ’Ã‚Â¡ gerado para cada exemplar.</p>
                        </div>
                        <div class="field-full form-actions">
                            <button type="submit" class="btn-primary">Cadastrar e gerar cÃƒÆ’Ã‚Â³digos</button>
                            <a class="btn-secondary" href="bibliotecario.php?sec=painel">Cancelar</a>
                        </div>
                    </form>
                </section>

                <?php if ($codigosGerados !== []): ?>
                    <section class="card" style="margin-top:20px;">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title">CÃƒÆ’Ã‚Â³digos de barras gerados</h3>
                                <p class="card-sub">Anote ou cole estes cÃƒÆ’Ã‚Â³digos nas etiquetas dos exemplares.</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table class="table" style="min-width:0;">
                                <thead><tr><th>#</th><th>CÃƒÆ’Ã‚Â³digo de barras</th></tr></thead>
                                <tbody>
                                <?php foreach ($codigosGerados as $i => $codigo): ?>
                                    <tr><td><?= $i + 1 ?></td><td class="mono fw-600"><?= e($codigo) ?></td></tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endif; ?>

            <?php elseif ($sec === 'emprestimos'): ?>
                <div class="page-head">
                    <div>
                        <p class="eyebrow">CirculaÃ§Ã£o</p>
                        <h3 class="page-title">EmprÃ©stimos realizados</h3>
                        <p class="card-sub">Clique em um item para ver os detalhes. Use os Ã­cones para editar ou excluir.</p>
                    </div>
                    <div class="page-head-actions">
                        <a class="btn-primary" href="bibliotecario.php?sec=emprestimo_novo">Empréstimo realizado</a>
                    </div>
                </div>

                <section class="card">
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Aluno</th><th>Livro</th><th>CÃ³digo de barras</th><th>EmprÃ©stimo</th><th>Prevista</th><th>Status</th><th class="col-acoes">AÃ§Ãµes</th></tr></thead>
                            <tbody>
                            <?php if (empty($emprestimosCrud)): ?>
                                <tr><td colspan="7" class="vazio"><div class="empty-state"><div class="empty-title">Nenhum emprÃ©stimo registrado</div><div class="empty-sub">Clique em â€œEmprÃ©stimo realizadoâ€ para registrar o primeiro.</div></div></td></tr>
                            <?php else: foreach ($emprestimosCrud as $emp): $idE=(int)($emp['id']??0); $atraso = (($emp['status'] ?? '') === 'ATIVO' && (string)($emp['data_prevista'] ?? '') < date('Y-m-d')); ?>
                                <tr>
                                    <td><a class="table-link" href="bibliotecario.php?sec=emprestimo_detalhe&id=<?= $idE ?>"><?= e((string)($emp['aluno_nome'] ?? 'Aluno')) ?></a><div class="muted" style="font-size:.74rem; margin-top:2px;">MatrÃ­cula: <span class="mono"><?= e((string)($emp['aluno_matricula'] ?? '')) ?></span></div></td>
                                    <td><?= e((string)($emp['titulo'] ?? '')) ?></td>
                                    <td class="mono"><?= e((string)($emp['codigo_barras'] ?? '')) ?></td>
                                    <td><?= e(fmtData((string)($emp['data_emprestimo'] ?? ''))) ?></td>
                                    <td><?= e(fmtData((string)($emp['data_prevista'] ?? ''))) ?></td>
                                    <td><?php if (($emp['status'] ?? '') === 'DEVOLVIDO'): ?><span class="status" style="background:#EEE6D7;color:#6B5A49;">Devolvido</span><?php elseif ($atraso): ?><span class="status atrasado">Atrasado</span><?php else: ?><span class="status ok">Ativo</span><?php endif; ?></td>
                                    <td class="col-acoes">
                                        <div class="row-actions">
                                            <a class="icon-btn" href="bibliotecario.php?sec=emprestimo_editar&id=<?= $idE ?>" title="Editar" aria-label="Editar">
                                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 20h4l10.2-10.2a1 1 0 0 0 0-1.4l-2.6-2.6a1 1 0 0 0-1.4 0L4 16v4Z" stroke="currentColor" stroke-width="1.7"/><path d="m12.5 6.5 3 3" stroke="currentColor" stroke-width="1.7"/></svg>
                                            </a>
                                            <form method="post" action="bibliotecario.php?sec=emprestimos" class="inline-form" onsubmit="return confirm('Excluir este emprÃ©stimo? Esta aÃ§Ã£o nÃ£o pode ser desfeita.');">
                                                <input type="hidden" name="acao" value="emprestimo_excluir">
                                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="id" value="<?= $idE ?>">
                                                <button type="submit" class="icon-btn icon-btn-danger" title="Excluir" aria-label="Excluir">
                                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7Z" stroke="currentColor" stroke-width="1.7"/><path d="M9 7V5h6v2M10 11v5m4-5v5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            <?php elseif ($sec === 'emprestimo_detalhe' && $emprestimoDetalhe): $atraso = (($emprestimoDetalhe['status'] ?? '') === 'ATIVO' && (string)($emprestimoDetalhe['data_prevista'] ?? '') < date('Y-m-d')); ?>
                <a class="back-link" href="bibliotecario.php?sec=emprestimos">â† Voltar para a lista de emprÃ©stimos</a>
                <section class="card">
                    <div class="card-header">
                        <div>
                            <p class="eyebrow">Detalhes</p>
                            <h3 class="card-title" style="font-size:1.25rem;">EmprÃ©stimo #<?= (int)$emprestimoDetalhe['id'] ?></h3>
                            <p class="card-sub">InformaÃ§Ãµes completas do emprÃ©stimo registrado.</p>
                        </div>
                        <div class="page-head-actions">
                            <a class="btn-secondary" href="bibliotecario.php?sec=emprestimo_editar&id=<?= (int)$emprestimoDetalhe['id'] ?>">Editar</a>
                            <form method="post" action="bibliotecario.php?sec=emprestimos" class="inline-form" onsubmit="return confirm('Excluir este emprÃ©stimo? Esta aÃ§Ã£o nÃ£o pode ser desfeita.');">
                                <input type="hidden" name="acao" value="emprestimo_excluir">
                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int)$emprestimoDetalhe['id'] ?>">
                                <button type="submit" class="btn-ghost" style="border-color:#E5C3B9;color:#A94E43;">Excluir</button>
                            </form>
                        </div>
                    </div>
                    <div class="detail-grid">
                        <div class="detail-item"><span class="detail-label">Aluno</span><div class="detail-value"><?= e((string)$emprestimoDetalhe['aluno_nome']) ?></div></div>
                        <div class="detail-item"><span class="detail-label">MatrÃ­cula</span><div class="detail-value mono"><?= e((string)$emprestimoDetalhe['aluno_matricula']) ?></div></div>
                        <div class="detail-item"><span class="detail-label">Turma</span><div class="detail-value"><?= e((string)($emprestimoDetalhe['turma'] ?? '-')) ?></div></div>
                        <div class="detail-item"><span class="detail-label">Livro</span><div class="detail-value"><?= e((string)$emprestimoDetalhe['titulo']) ?></div></div>
                        <div class="detail-item"><span class="detail-label">CÃ³digo de barras</span><div class="detail-value mono"><?= e((string)$emprestimoDetalhe['codigo_barras']) ?></div></div>
                        <div class="detail-item"><span class="detail-label">Status</span><div class="detail-value"><?php if (($emprestimoDetalhe['status'] ?? '') === 'DEVOLVIDO'): ?><span class="status" style="background:#EEE6D7;color:#6B5A49;">Devolvido</span><?php elseif ($atraso): ?><span class="status atrasado">Atrasado</span><?php else: ?><span class="status ok">Ativo</span><?php endif; ?></div></div>
                        <div class="detail-item"><span class="detail-label">Data do emprÃ©stimo</span><div class="detail-value"><?= e(fmtData((string)($emprestimoDetalhe['data_emprestimo'] ?? ''))) ?></div></div>
                        <div class="detail-item"><span class="detail-label">DevoluÃ§Ã£o prevista</span><div class="detail-value"><?= e(fmtData((string)($emprestimoDetalhe['data_prevista'] ?? ''))) ?></div></div>
                        <div class="detail-item"><span class="detail-label">DevoluÃ§Ã£o real</span><div class="detail-value"><?= e(fmtData((string)($emprestimoDetalhe['data_devolucao_real'] ?? ''))) ?></div></div>
                    </div>
                </section>

            <?php elseif ($sec === 'emprestimo_novo' || ($sec === 'emprestimo_editar' && $emprestimoDetalhe)): ?>
                <a class="back-link" href="bibliotecario.php?sec=emprestimos">â† Voltar para a lista de emprÃ©stimos</a>
                <div class="panel-grid">
                    <section class="card">
                        <div class="card-header">
                            <div>
                                <p class="eyebrow">CirculaÃ§Ã£o</p>
                                <h3 class="card-title"><?= $sec === 'emprestimo_editar' ? 'Editar emprÃ©stimo' : 'Realizar emprÃ©stimo' ?></h3>
                                <p class="card-sub"><?= $sec === 'emprestimo_editar' ? 'Atualize os dados do emprÃ©stimo.' : 'Busque a matrÃ­cula do aluno e informe o cÃ³digo de barras do exemplar.' ?></p>
                            </div>
                        </div>
                        <form method="post" action="bibliotecario.php?sec=<?= $sec === 'emprestimo_editar' ? 'emprestimo_editar&id='.(int)$formEmprestimo['id'] : 'emprestimo_novo' ?>" class="form-grid">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <?php if ($sec === 'emprestimo_editar'): ?><input type="hidden" name="id" value="<?= (int)$formEmprestimo['id'] ?>"><?php endif; ?>
                            <div class="field">
                                <label for="matricula">MatrÃ­cula do aluno</label>
                                <input id="matricula" name="matricula" type="text" required value="<?= e($formEmprestimo['matricula']) ?>" placeholder="Ex.: 2026001">
                                <p class="field-hint">A matrÃ­cula Ã© consultada na API externa (simulada no modo demo).</p>
                            </div>
                            <div class="field">
                                <label for="codigo_barras_emp">CÃ³digo de barras do exemplar</label>
                                <input id="codigo_barras_emp" name="codigo_barras" type="text" required value="<?= e($formEmprestimo['codigo_barras']) ?>" placeholder="Leia ou digite o cÃ³digo">
                            </div>
                            <?php if ($sec === 'emprestimo_editar'): ?>
                            <div class="field">
                                <label for="data_prevista">Data prevista de devoluÃ§Ã£o</label>
                                <input id="data_prevista" name="data_prevista" type="date" required value="<?= e($formEmprestimo['data_prevista']) ?>">
                            </div>
                            <div class="field">
                                <label for="status">Status</label>
                                <select id="status" name="status">
                                    <option value="ATIVO" <?= $formEmprestimo['status'] === 'ATIVO' ? 'selected' : '' ?>>Ativo</option>
                                    <option value="DEVOLVIDO" <?= $formEmprestimo['status'] === 'DEVOLVIDO' ? 'selected' : '' ?>>Devolvido</option>
                                </select>
                            </div>
                            <?php endif; ?>
                            <div class="field-full form-actions">
                                <?php if ($sec === 'emprestimo_novo'): ?>
                                    <button type="submit" name="acao" value="buscar_matricula" class="btn-secondary">Buscar matrÃ­cula</button>
                                    <button type="submit" name="acao" value="emprestimo_criar" class="btn-primary">Confirmar emprÃ©stimo</button>
                                <?php else: ?>
                                    <button type="submit" name="acao" value="emprestimo_atualizar" class="btn-primary">Salvar alteraÃ§Ãµes</button>
                                    <a class="btn-secondary" href="bibliotecario.php?sec=emprestimos">Cancelar</a>
                                <?php endif; ?>
                            </div>
                        </form>

                        <?php if (is_array($alunoEncontrado)): ?>
                            <div class="result-box">
                                <h4>Aluno localizado</h4>
                                <p><span class="muted">Nome:</span> <strong><?= e((string)$alunoEncontrado['nome']) ?></strong></p>
                                <p><span class="muted">MatrÃ­cula:</span> <span class="mono"><?= e((string)$alunoEncontrado['matricula']) ?></span></p>
                                <p><span class="muted">Turma:</span> <?= e((string)($alunoEncontrado['turma'] ?? '-')) ?></p>
                                <p><span class="muted">SituaÃ§Ã£o:</span> <span class="tag <?= (string)($alunoEncontrado['situacao'] ?? '') === 'ATIVO' ? 'tag-ok' : 'tag-warn' ?>"><?= e((string)($alunoEncontrado['situacao'] ?? 'ATIVO')) ?></span></p>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title">Regras do emprÃ©stimo</h3>
                                <p class="card-sub">ConferÃªncia rÃ¡pida antes de registrar.</p>
                            </div>
                        </div>
                        <div class="kv-list">
                            <div class="kv-row"><span class="kv-label">Limite por aluno</span><span class="kv-value">2 livros</span></div>
                            <div class="kv-row"><span class="kv-label">Prazo padrÃ£o</span><span class="kv-value">7 dias</span></div>
                            <div class="kv-row"><span class="kv-label">RenovaÃ§Ãµes</span><span class="kv-value">atÃ© 3 (pelo site do aluno)</span></div>
                            <div class="kv-row"><span class="kv-label">Bloqueio</span><span class="kv-value">Aluno com atraso nÃ£o pega novo livro</span></div>
                            <div class="kv-row"><span class="kv-label">Exemplar</span><span class="kv-value">Apenas disponÃ­vel (sem reserva)</span></div>
                        </div>
                    </section>
                </div>
            <?php elseif ($sec === 'emprestimo'): ?>
                <div class="panel-grid">
                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title">Registrar emprÃƒÆ’Ã‚Â©stimo</h3>
                                <p class="card-sub">Busque a matrÃƒÆ’Ã‚Â­cula do aluno e informe o cÃƒÆ’Ã‚Â³digo de barras do exemplar.</p>
                            </div>
                        </div>
                        <form method="post" action="bibliotecario.php?sec=emprestimo" class="form-grid">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <div class="field">
                                <label for="matricula">MatrÃƒÆ’Ã‚Â­cula do aluno</label>
                                <input id="matricula" name="matricula" type="text" required value="<?= e($formEmprestimo['matricula']) ?>" placeholder="Ex.: 2026001">
                                <p class="field-hint">A matrÃƒÆ’Ã‚Â­cula ÃƒÆ’Ã‚Â© consultada na API externa (simulada no modo demo).</p>
                            </div>
                            <div class="field">
                                <label for="codigo_barras_emp">CÃƒÆ’Ã‚Â³digo de barras do exemplar</label>
                                <input id="codigo_barras_emp" name="codigo_barras" type="text" value="<?= e($formEmprestimo['codigo_barras']) ?>" placeholder="Leia ou digite o cÃƒÆ’Ã‚Â³digo">
                            </div>
                            <div class="field-full form-actions">
                                <button type="submit" name="acao" value="buscar_matricula" class="btn-secondary">Buscar matrÃƒÆ’Ã‚Â­cula</button>
                                <button type="submit" name="acao" value="registrar_emprestimo" class="btn-primary">Confirmar emprÃƒÆ’Ã‚Â©stimo</button>
                            </div>
                        </form>

                        <?php if (is_array($alunoEncontrado)): ?>
                            <div class="result-box">
                                <h4>Aluno localizado</h4>
                                <p><span class="muted">Nome:</span> <strong><?= e((string)$alunoEncontrado['nome']) ?></strong></p>
                                <p><span class="muted">MatrÃƒÆ’Ã‚Â­cula:</span> <span class="mono"><?= e((string)$alunoEncontrado['matricula']) ?></span></p>
                                <p><span class="muted">Turma:</span> <?= e((string)($alunoEncontrado['turma'] ?? '-')) ?></p>
                                <p><span class="muted">SituaÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o:</span> <span class="tag <?= (string)($alunoEncontrado['situacao'] ?? '') === 'ATIVO' ? 'tag-ok' : 'tag-warn' ?>"><?= e((string)($alunoEncontrado['situacao'] ?? 'ATIVO')) ?></span></p>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title">Regras do emprÃƒÆ’Ã‚Â©stimo</h3>
                                <p class="card-sub">ConferÃƒÆ’Ã‚Âªncia rÃƒÆ’Ã‚Â¡pida antes de registrar.</p>
                            </div>
                        </div>
                        <div class="kv-list">
                            <div class="kv-row"><span class="kv-label">Limite por aluno</span><span class="kv-value">2 livros</span></div>
                            <div class="kv-row"><span class="kv-label">Prazo padrÃƒÆ’Ã‚Â£o</span><span class="kv-value">7 dias</span></div>
                            <div class="kv-row"><span class="kv-label">RenovaÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Âµes</span><span class="kv-value">atÃƒÆ’Ã‚Â© 3 (pelo site do aluno)</span></div>
                            <div class="kv-row"><span class="kv-label">Bloqueio</span><span class="kv-value">Aluno com atraso nÃƒÆ’Ã‚Â£o pega novo livro</span></div>
                            <div class="kv-row"><span class="kv-label">Exemplar</span><span class="kv-value">Apenas disponÃƒÆ’Ã‚Â­vel (sem reserva)</span></div>
                        </div>
                    </section>
                </div>

            <?php elseif ($sec === 'devolucao'): ?>
                <div class="panel-grid">
                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title">Registrar devoluÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o</h3>
                                <p class="card-sub">Leia ou digite o cÃƒÆ’Ã‚Â³digo de barras do exemplar devolvido.</p>
                            </div>
                        </div>
                        <form method="post" action="bibliotecario.php?sec=devolucao" class="form-grid">
                            <input type="hidden" name="acao" value="registrar_devolucao">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <div class="field field-full">
                                <label for="codigo_barras_dev">CÃƒÆ’Ã‚Â³digo de barras do exemplar</label>
                                <input id="codigo_barras_dev" name="codigo_barras" type="text" required autofocus value="<?= e($formDevolucao['codigo_barras']) ?>" placeholder="Leia ou digite o cÃƒÆ’Ã‚Â³digo">
                                <p class="field-hint">O leitor de cÃƒÆ’Ã‚Â³digo de barras funciona como um teclado ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â basta focar o campo e bipar.</p>
                            </div>
                            <div class="field-full form-actions">
                                <button type="submit" class="btn-primary">Confirmar devoluÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o</button>
                            </div>
                        </form>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title">ÃƒÆ’Ã…Â¡ltimos emprÃƒÆ’Ã‚Â©stimos ativos</h3>
                                <p class="card-sub">ReferÃƒÆ’Ã‚Âªncia rÃƒÆ’Ã‚Â¡pida para conferÃƒÆ’Ã‚Âªncia.</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table class="table" style="min-width:0;">
                                <thead><tr><th>Aluno</th><th>Livro</th><th>CÃƒÆ’Ã‚Â³digo</th></tr></thead>
                                <tbody>
                                <?php $ult = array_slice($emprestimosAtivos, 0, 6); if ($ult === []): ?>
                                    <tr><td colspan="3" class="vazio">Nenhum emprÃƒÆ’Ã‚Â©stimo ativo.</td></tr>
                                <?php else: foreach ($ult as $emp): ?>
                                    <tr>
                                        <td><?= e((string)$emp['aluno_nome']) ?></td>
                                        <td><?= e((string)$emp['titulo']) ?></td>
                                        <td class="mono"><?= e((string)$emp['codigo_barras']) ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

            <?php elseif ($sec === 'relatorios'): ?>
                <div class="stats-grid" style="margin-bottom:20px;">
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-blue" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M5 19V9m7 10V5m7 14v-7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></div>
                        <div><div class="stat-label">EmprÃƒÆ’Ã‚Â©stimos ativos</div><div class="stat-value"><?= count($emprestimosAtivos) ?></div></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-green" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="m5 12 4 4 10-9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></div>
                        <div><div class="stat-label">Devolvidos</div><div class="stat-value"><?= (int)$totalDevolvidos ?></div></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-red" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="7.5" stroke="currentColor" stroke-width="1.6"/><path d="M12 8v4l2.5 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></div>
                        <div><div class="stat-label">Atrasados</div><div class="stat-value <?= count($atrasados) > 0 ? 'text-danger' : '' ?>"><?= count($atrasados) ?></div></div>
                    </div>
                </div>

                <div class="panel-grid">
                    <section class="card">
                        <div class="card-header"><div><h3 class="card-title">Livros mais emprestados</h3><p class="card-sub">TÃƒÆ’Ã‚Â­tulos com maior saÃƒÆ’Ã‚Â­da.</p></div></div>
                        <div class="table-wrap">
                            <table class="table" style="min-width:0;">
                                <thead><tr><th>TÃƒÆ’Ã‚Â­tulo</th><th>Total</th></tr></thead>
                                <tbody>
                                <?php if ($maisEmprestados === []): ?><tr><td colspan="2" class="vazio">Sem dados.</td></tr>
                                <?php else: foreach ($maisEmprestados as $r): ?>
                                    <tr><td><?= e((string)$r['titulo']) ?></td><td class="fw-600"><?= (int)$r['total'] ?></td></tr>
                                <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="card">
                        <div class="card-header"><div><h3 class="card-title">Atrasados por turma</h3><p class="card-sub">Onde estÃƒÆ’Ã‚Â£o os atrasos.</p></div></div>
                        <div class="table-wrap">
                            <table class="table" style="min-width:0;">
                                <thead><tr><th>Turma</th><th>Atrasados</th></tr></thead>
                                <tbody>
                                <?php if ($atrasadosPorTurma === []): ?><tr><td colspan="2" class="vazio">Nenhum atraso no momento.</td></tr>
                                <?php else: foreach ($atrasadosPorTurma as $r): ?>
                                    <tr><td><?= e((string)$r['turma']) ?></td><td class="fw-600 text-danger"><?= (int)$r['total'] ?></td></tr>
                                <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <div class="panel-grid" style="margin-top:20px;">
                    <section class="card">
                        <div class="card-header"><div><h3 class="card-title">Acervo disponÃƒÆ’Ã‚Â­vel</h3><p class="card-sub">DisponÃƒÆ’Ã‚Â­veis / total por tÃƒÆ’Ã‚Â­tulo.</p></div></div>
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>TÃƒÆ’Ã‚Â­tulo</th><th>Autor</th><th>DisponÃƒÆ’Ã‚Â­veis / Total</th></tr></thead>
                                <tbody>
                                <?php if ($acervoResumo === []): ?><tr><td colspan="3" class="vazio">Nenhum livro cadastrado.</td></tr>
                                <?php else: foreach ($acervoResumo as $livro): $total=(int)($livro['total']??0); $disp=(int)($livro['disponiveis']??0); ?>
                                    <tr>
                                        <td><?= e((string)$livro['titulo']) ?></td>
                                        <td><?= e((string)($livro['autor'] ?? '')) ?></td>
                                        <td><?= $disp > 0 ? '<span class="status ok">'.$disp.'/'.$total.'</span>' : '<span class="status indisponivel">'.$disp.'/'.$total.'</span>' ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="card">
                        <div class="card-header"><div><h3 class="card-title">MovimentaÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o por mÃƒÆ’Ã‚Âªs</h3><p class="card-sub">EmprÃƒÆ’Ã‚Â©stimos e devoluÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Âµes.</p></div></div>
                        <div class="table-wrap">
                            <table class="table" style="min-width:0;">
                                <thead><tr><th>MÃƒÆ’Ã‚Âªs</th><th>EmprÃƒÆ’Ã‚Â©stimos</th><th>DevoluÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Âµes</th></tr></thead>
                                <tbody>
                                <?php if ($movimentacaoMes === []): ?><tr><td colspan="3" class="vazio">Sem dados.</td></tr>
                                <?php else: foreach ($movimentacaoMes as $r): ?>
                                    <tr><td class="mono"><?= e((string)$r['mes']) ?></td><td><?= (int)$r['emprestimos'] ?></td><td><?= (int)($r['devolucoes'] ?? 0) ?></td></tr>
                                <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            <?php endif; ?>

            <?php if ($demo): ?>
                <p class="page-note page-note-demo">Modo demonstraÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Â£o ativo: os dados sÃƒÆ’Ã‚Â£o exemplos e as aÃƒÆ’Ã‚Â§ÃƒÆ’Ã‚Âµes ficam salvas apenas na sessÃƒÆ’Ã‚Â£o. Importe <code>database/schema.sql</code> e configure <code>bibliotecario_app.php</code> para usar o MySQL.</p>
            <?php endif; ?>
        </main>

        <footer class="footer">
            <span>Biblioteca Escolar</span>
            <span class="footer-sep">Ãƒâ€šÃ‚Â·</span>
            <span>Painel do bibliotecÃƒÆ’Ã‚Â¡rio</span>
        </footer>
    </div>
</div>
</body>
</html>
