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
    <title>Biblioteca Escolar — Acesso do Bibliotecário</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/bibliotecario.js" defer></script>
</head>
<body>
<header>
    <div class="brand">📚 Biblioteca Escolar</div>
    <div class="user-area">
        <span>Olá, <strong><?= e($nomeUsuario) ?></strong></span>
        <span class="badge">BIBLIOTECÁRIO</span>
        <a class="btn" href="bibliotecario.php?sec=painel">Painel</a>
        <a class="btn" href="index.php?route=catalogo">Catálogo</a>
        <form method="post" action="bibliotecario.php" style="margin:0;">
            <input type="hidden" name="acao" value="logout">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <button class="secondary" type="submit">Sair</button>
        </form>
    </div>
</header>

<main>
    <?= $flashHtml ?>

    <section class="card">
        <h1>Painel do bibliotecário</h1>
        <p class="subtitle">Cadastre livros, registre empréstimos/devoluções e acompanhe a situação do acervo.</p>

        <nav class="tabs" aria-label="Seções do bibliotecário">
            <a class="tab <?= $sec === 'painel' ? 'ativa' : '' ?>" href="bibliotecario.php?sec=painel">Visão geral</a>
            <a class="tab <?= $sec === 'cadastro' ? 'ativa' : '' ?>" href="bibliotecario.php?sec=cadastro">Cadastrar livro</a>
            <a class="tab <?= $sec === 'emprestimo' ? 'ativa' : '' ?>" href="bibliotecario.php?sec=emprestimo">Empréstimo</a>
            <a class="tab <?= $sec === 'devolucao' ? 'ativa' : '' ?>" href="bibliotecario.php?sec=devolucao">Devolução</a>
            <a class="tab <?= $sec === 'relatorios' ? 'ativa' : '' ?>" href="bibliotecario.php?sec=relatorios">Relatórios</a>
        </nav>

        <?php if ($sec === 'painel'): ?>
            <div class="grid-3">
                <div class="stat">
                    <div class="stat-label">Empréstimos ativos</div>
                    <div class="stat-value"><?= count($emprestimosAtivos) ?></div>
                </div>
                <div class="stat">
                    <div class="stat-label">Atrasados</div>
                    <div class="stat-value stat-danger"><?= count($atrasados) ?></div>
                </div>
                <div class="stat">
                    <div class="stat-label">Títulos no acervo</div>
                    <div class="stat-value"><?= count($acervoResumo) ?></div>
                </div>
            </div>

            <h2 class="section-title">Empréstimos ativos</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Aluno</th>
                        <th>Matrícula</th>
                        <th>Turma</th>
                        <th>Livro</th>
                        <th>Código de barras</th>
                        <th>Prevista</th>
                        <th>Situação</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($emprestimosAtivos === []): ?>
                        <tr><td colspan="7" class="vazio">Nenhum empréstimo ativo.</td></tr>
                    <?php else: ?>
                        <?php foreach ($emprestimosAtivos as $emp): ?>
                            <?php $atrasado = (string)$emp['data_prevista'] < date('Y-m-d'); ?>
                            <tr>
                                <td><?= e((string)$emp['aluno_nome']) ?></td>
                                <td class="mono"><?= e((string)$emp['aluno_matricula']) ?></td>
                                <td><?= e((string)($emp['turma'] ?? '')) ?></td>
                                <td><?= e((string)$emp['titulo']) ?></td>
                                <td class="mono"><?= e((string)$emp['codigo_barras']) ?></td>
                                <td><?= e((string)$emp['data_prevista']) ?></td>
                                <td>
                                    <?php if ($atrasado): ?>
                                        <span class="status indisponivel">Atrasado</span>
                                    <?php else: ?>
                                        <span class="status ok">No prazo</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($sec === 'cadastro'): ?>
            <h2 class="section-title">Cadastro manual de livro</h2>
            <p class="muted-note">Informe os dados do título. O sistema gera o código de barras de cada exemplar automaticamente.</p>

            <form method="post" action="bibliotecario.php?sec=cadastro" class="form-grid">
                <input type="hidden" name="acao" value="cadastrar_livro">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

                <div class="field field-wide">
                    <label for="titulo">Título *</label>
                    <input id="titulo" name="titulo" type="text" required value="<?= e($formCadastro['titulo']) ?>">
                </div>
                <div class="field">
                    <label for="autor">Autor *</label>
                    <input id="autor" name="autor" type="text" required value="<?= e($formCadastro['autor']) ?>">
                </div>
                <div class="field">
                    <label for="assunto">Assunto</label>
                    <input id="assunto" name="assunto" type="text" value="<?= e($formCadastro['assunto']) ?>">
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
                    <label for="ano_publicacao">Ano</label>
                    <input id="ano_publicacao" name="ano_publicacao" type="number" min="1500" max="2100" value="<?= e($formCadastro['ano_publicacao']) ?>">
                </div>
                <div class="field">
                    <label for="quantidade">Quantidade de exemplares</label>
                    <input id="quantidade" name="quantidade" type="number" min="1" max="50" value="<?= e($formCadastro['quantidade']) ?>">
                </div>
                <div class="field field-actions">
                    <button type="submit">Cadastrar e gerar códigos</button>
                </div>
            </form>

            <?php if ($codigosGerados !== []): ?>
                <div class="code-box">
                    <h3>Códigos de barras gerados</h3>
                    <p class="muted-note">Anote/cole estes códigos nas etiquetas dos exemplares.</p>
                    <ul class="code-list">
                        <?php foreach ($codigosGerados as $codigo): ?>
                            <li class="mono"><?= e($codigo) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

        <?php elseif ($sec === 'emprestimo'): ?>
            <h2 class="section-title">Registrar empréstimo</h2>
            <p class="muted-note">Busque a matrícula (API externa / cadastro local) e informe o código de barras do exemplar. Regras: 2 livros por aluno, 7 dias, bloqueio se houver atraso.</p>

            <form method="post" action="bibliotecario.php?sec=emprestimo" class="form-grid">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <div class="field">
                    <label for="matricula">Matrícula do aluno</label>
                    <input id="matricula" name="matricula" type="text" required value="<?= e($formEmprestimo['matricula']) ?>" placeholder="Ex.: 2026001">
                </div>
                <div class="field">
                    <label for="codigo_barras_emp">Código de barras do exemplar</label>
                    <input id="codigo_barras_emp" name="codigo_barras" type="text" value="<?= e($formEmprestimo['codigo_barras']) ?>" placeholder="Leia ou digite o código">
                </div>
                <div class="field field-actions inline-actions">
                    <button type="submit" name="acao" value="buscar_matricula" class="secondary">Buscar matrícula</button>
                    <button type="submit" name="acao" value="registrar_emprestimo">Registrar empréstimo</button>
                </div>
            </form>

            <?php if (is_array($alunoEncontrado)): ?>
                <div class="demo-box" style="margin-top:14px;">
                    <strong>Aluno:</strong> <?= e((string)$alunoEncontrado['nome']) ?>
                    — matrícula <span class="mono"><?= e((string)$alunoEncontrado['matricula']) ?></span>
                    — turma <?= e((string)($alunoEncontrado['turma'] ?? '-')) ?>
                    — situação <?= e((string)($alunoEncontrado['situacao'] ?? 'ATIVO')) ?>
                </div>
            <?php endif; ?>

        <?php elseif ($sec === 'devolucao'): ?>
            <h2 class="section-title">Registrar devolução</h2>
            <p class="muted-note">Leia ou digite o código de barras do exemplar devolvido.</p>

            <form method="post" action="bibliotecario.php?sec=devolucao" class="form-grid">
                <input type="hidden" name="acao" value="registrar_devolucao">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <div class="field field-wide">
                    <label for="codigo_barras_dev">Código de barras do exemplar</label>
                    <input id="codigo_barras_dev" name="codigo_barras" type="text" required autofocus value="<?= e($formDevolucao['codigo_barras']) ?>" placeholder="Leia ou digite o código">
                </div>
                <div class="field field-actions">
                    <button type="submit">Confirmar devolução</button>
                </div>
            </form>

        <?php elseif ($sec === 'relatorios'): ?>
            <h2 class="section-title">Relatórios (visão rápida)</h2>
            <p class="muted-note">Versão inicial em tabela. Relatórios completos (mais emprestados, atrasados por turma, movimentação por mês) serão expandidos na Fase 3.</p>

            <div class="grid-2">
                <div>
                    <h3>Atrasados</h3>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Aluno</th>
                                <th>Turma</th>
                                <th>Livro</th>
                                <th>Prevista</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if ($atrasados === []): ?>
                                <tr><td colspan="4" class="vazio">Nenhum atraso no momento.</td></tr>
                            <?php else: ?>
                                <?php foreach ($atrasados as $emp): ?>
                                    <tr>
                                        <td><?= e((string)$emp['aluno_nome']) ?></td>
                                        <td><?= e((string)($emp['turma'] ?? '')) ?></td>
                                        <td><?= e((string)$emp['titulo']) ?></td>
                                        <td class="mono"><?= e((string)$emp['data_prevista']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <h3>Acervo (disponibilidade)</h3>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Título</th>
                                <th>Autor</th>
                                <th>Disponíveis / Total</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if ($acervoResumo === []): ?>
                                <tr><td colspan="3" class="vazio">Nenhum livro cadastrado.</td></tr>
                            <?php else: ?>
                                <?php foreach ($acervoResumo as $livro): ?>
                                    <?php $total = (int)($livro['total'] ?? 0); $disp = (int)($livro['disponiveis'] ?? 0); ?>
                                    <tr>
                                        <td><?= e((string)$livro['titulo']) ?></td>
                                        <td><?= e((string)($livro['autor'] ?? '')) ?></td>
                                        <td>
                                            <?php if ($disp > 0): ?>
                                                <span class="status ok"><?= $disp ?>/<?= $total ?></span>
                                            <?php else: ?>
                                                <span class="status indisponivel"><?= $disp ?>/<?= $total ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($demo): ?>
            <div class="demo-box">
                <strong>Modo demonstração.</strong> Os cadastros e empréstimos ficam salvos apenas na sessão do navegador.
                Quando o banco <code>database/schema.sql</code> for importado e as credenciais forem configuradas em
                <code>bibliotecario_app.php</code>, as operações passam a usar o MySQL.
            </div>
        <?php endif; ?>
    </section>
</main>

<footer>
    Acesso do bibliotecário — MVP. Empréstimo: 2 livros/aluno, 7 dias, bloqueio por atraso. Renovação e notificações: próximas fases.
</footer>
</body>
</html>
