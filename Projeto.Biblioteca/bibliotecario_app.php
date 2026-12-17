<?php
declare(strict_types=1);

/**
 * bibliotecario_app.php — lógica do acesso do bibliotecário (MVP).
 * Não gera HTML. Apenas prepara variáveis para bibliotecario_view.php.
 */

if (!defined('BIBLIOTECA_BOOT')) {
    http_response_code(403);
    exit;
}

session_start();
date_default_timezone_set('America/Sao_Paulo');

/* ============================================================
 * CONFIG — mesmas credenciais do app.php
 * ============================================================ */
const DB_HOST = '127.0.0.1';
const DB_NAME = 'biblioteca_escolar';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';
/* ============================================================ */

function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function setFlash(string $mensagem): void
{
    $_SESSION['flash'] = $mensagem;
}

function flashHtml(): string
{
    $mensagem = (string)($_SESSION['flash'] ?? '');
    unset($_SESSION['flash']);

    if ($mensagem === '') {
        return '';
    }

    return '<div class="toast show" id="toast" role="alert">' . e($mensagem) . '</div>';
}

function conectar(): ?PDO
{
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $pdo->query('SELECT 1 FROM usuario LIMIT 1');
        $pdo->query('SELECT 1 FROM livro LIMIT 1');
        $pdo->query('SELECT 1 FROM exemplar LIMIT 1');
        return $pdo;
    } catch (Throwable $erro) {
        return null;
    }
}

function soDigitos(string $valor): string
{
    return preg_replace('/\D+/', '', $valor) ?? '';
}

function gerarCodigoBarras(string $prefixo = 'BIB'): string
{
    // Gera código interno legível. No banco, o UNIQUE garante unicidade.
    return $prefixo . '-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

function garantirDemoState(): void
{
    if (!isset($_SESSION['demo_livros']) || !is_array($_SESSION['demo_livros'])) {
        $_SESSION['demo_livros'] = [
            ['id' => 1, 'isbn' => '9788535914849', 'titulo' => 'Dom Casmurro', 'autor' => 'Machado de Assis', 'assunto' => 'Literatura', 'total' => 3, 'disponiveis' => 2],
            ['id' => 2, 'isbn' => '9788535902778', 'titulo' => 'Memorial do Convento', 'autor' => 'José Saramago', 'assunto' => 'Literatura', 'total' => 2, 'disponiveis' => 0],
            ['id' => 3, 'isbn' => '9788500011748', 'titulo' => 'O Pequeno Príncipe', 'autor' => 'Antoine de Saint-Exupéry', 'assunto' => 'Infantil', 'total' => 4, 'disponiveis' => 3],
        ];
    }

    if (!isset($_SESSION['demo_exemplares']) || !is_array($_SESSION['demo_exemplares'])) {
        $_SESSION['demo_exemplares'] = [
            ['codigo' => 'BIB-000001', 'titulo' => 'Dom Casmurro', 'status' => 'DISPONIVEL'],
            ['codigo' => 'BIB-000002', 'titulo' => 'Dom Casmurro', 'status' => 'DISPONIVEL'],
            ['codigo' => 'BIB-000003', 'titulo' => 'Dom Casmurro', 'status' => 'EMPRESTADO'],
            ['codigo' => 'BIB-000004', 'titulo' => 'Memorial do Convento', 'status' => 'EMPRESTADO'],
            ['codigo' => 'BIB-000005', 'titulo' => 'Memorial do Convento', 'status' => 'EMPRESTADO'],
            ['codigo' => 'BIB-000006', 'titulo' => 'O Pequeno Príncipe', 'status' => 'DISPONIVEL'],
        ];
    }

    if (!isset($_SESSION['demo_emprestimos']) || !is_array($_SESSION['demo_emprestimos'])) {
        $_SESSION['demo_emprestimos'] = [
            [
                'id' => 1,
                'aluno_matricula' => '2026001',
                'aluno_nome' => 'Ana Souza',
                'turma' => '3A',
                'codigo_barras' => 'BIB-000003',
                'titulo' => 'Dom Casmurro',
                'data_prevista' => date('Y-m-d', strtotime('+3 days')),
                'status' => 'ATIVO',
            ],
            [
                'id' => 2,
                'aluno_matricula' => '2026002',
                'aluno_nome' => 'Bruno Lima',
                'turma' => '2B',
                'codigo_barras' => 'BIB-000004',
                'titulo' => 'Memorial do Convento',
                'data_prevista' => date('Y-m-d', strtotime('-2 days')),
                'status' => 'ATIVO',
            ],
        ];
    }

    if (!isset($_SESSION['demo_next_emprestimo_id'])) {
        $_SESSION['demo_next_emprestimo_id'] = 3;
    }
}

function demoAlunos(): array
{
    // Simula retorno da API externa de matrícula (M8/M9/M10/H2/H3).
    return [
        '2026001' => ['matricula' => '2026001', 'nome' => 'Ana Souza', 'turma' => '3A', 'situacao' => 'ATIVO'],
        '2026002' => ['matricula' => '2026002', 'nome' => 'Bruno Lima', 'turma' => '2B', 'situacao' => 'ATIVO'],
        '2026003' => ['matricula' => '2026003', 'nome' => 'Carla Mendes', 'turma' => '1C', 'situacao' => 'ATIVO'],
    ];
}

function buscarAlunoDemo(string $matricula): ?array
{
    $alunos = demoAlunos();
    return $alunos[$matricula] ?? null;
}

function contarEmprestimosAtivosDemo(string $matricula): int
{
    $total = 0;
    foreach ($_SESSION['demo_emprestimos'] as $emp) {
        if ($emp['aluno_matricula'] === $matricula && $emp['status'] === 'ATIVO') {
            $total++;
        }
    }
    return $total;
}

function alunoTemAtrasoDemo(string $matricula): bool
{
    $hoje = date('Y-m-d');
    foreach ($_SESSION['demo_emprestimos'] as $emp) {
        if ($emp['aluno_matricula'] === $matricula && $emp['status'] === 'ATIVO' && $emp['data_prevista'] < $hoje) {
            return true;
        }
    }
    return false;
}

function acharExemplarDemo(string $codigo): ?int
{
    foreach ($_SESSION['demo_exemplares'] as $i => $ex) {
        if (strcasecmp($ex['codigo'], $codigo) === 0) {
            return $i;
        }
    }
    return null;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$pdo = conectar();
$demo = ($pdo === null);
$user = $_SESSION['user'] ?? null;

if ($user === null) {
    header('Location: index.php?route=login');
    exit;
}

if (($user['perfil'] ?? '') !== 'BIBLIOTECARIO') {
    setFlash('Acesso restrito ao bibliotecário.');
    header('Location: index.php?route=catalogo');
    exit;
}

garantirDemoState();

$sec = (string)($_GET['sec'] ?? 'painel');
$permitidas = ['painel', 'cadastro', 'emprestimo', 'devolucao', 'relatorios'];
if (!in_array($sec, $permitidas, true)) {
    $sec = 'painel';
}

/* Valores padrão para repopular formulários */
$formCadastro = ['titulo' => '', 'autor' => '', 'assunto' => '', 'isbn' => '', 'editora' => '', 'ano_publicacao' => '', 'quantidade' => '1'];
$formEmprestimo = ['matricula' => '', 'codigo_barras' => ''];
$formDevolucao = ['codigo_barras' => ''];
$alunoEncontrado = null;
$codigosGerados = [];

/* ============================================================
 * AÇÕES POST
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string)($_POST['acao'] ?? '');
    $token = (string)($_POST['csrf'] ?? '');

    if (!hash_equals((string)$_SESSION['csrf'], $token)) {
        setFlash('Sessão expirada. Recarregue a página e tente novamente.');
    } elseif ($acao === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php?route=login');
        exit;
    } elseif ($acao === 'cadastrar_livro') {
        $sec = 'cadastro';
        $formCadastro['titulo'] = trim((string)($_POST['titulo'] ?? ''));
        $formCadastro['autor'] = trim((string)($_POST['autor'] ?? ''));
        $formCadastro['assunto'] = trim((string)($_POST['assunto'] ?? ''));
        $formCadastro['isbn'] = preg_replace('/[^0-9Xx-]/', '', trim((string)($_POST['isbn'] ?? ''))) ?? '';
        $formCadastro['editora'] = trim((string)($_POST['editora'] ?? ''));
        $formCadastro['ano_publicacao'] = trim((string)($_POST['ano_publicacao'] ?? ''));
        $formCadastro['quantidade'] = trim((string)($_POST['quantidade'] ?? '1'));
        $qtd = max(1, min(50, (int)$formCadastro['quantidade']));

        if ($formCadastro['titulo'] === '' || $formCadastro['autor'] === '') {
            setFlash('Preencha pelo menos título e autor.');
        } elseif ($demo) {
            $novoId = count($_SESSION['demo_livros']) + 100;
            $_SESSION['demo_livros'][] = [
                'id' => $novoId,
                'isbn' => $formCadastro['isbn'],
                'titulo' => $formCadastro['titulo'],
                'autor' => $formCadastro['autor'],
                'assunto' => $formCadastro['assunto'],
                'total' => $qtd,
                'disponiveis' => $qtd,
            ];
            for ($i = 0; $i < $qtd; $i++) {
                $codigo = gerarCodigoBarras('BIB');
                $codigosGerados[] = $codigo;
                $_SESSION['demo_exemplares'][] = [
                    'codigo' => $codigo,
                    'titulo' => $formCadastro['titulo'],
                    'status' => 'DISPONIVEL',
                ];
            }
            setFlash('Livro cadastrado com sucesso. Código(s) de barras gerado(s) abaixo.');
            $formCadastro = ['titulo' => '', 'autor' => '', 'assunto' => '', 'isbn' => '', 'editora' => '', 'ano_publicacao' => '', 'quantidade' => '1'];
        } else {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'INSERT INTO livro (isbn, titulo, autor, assunto, editora, ano_publicacao, criado_por_usuario_id)
                     VALUES (:isbn, :titulo, :autor, :assunto, :editora, :ano, :uid)'
                );
                $stmt->execute([
                    ':isbn' => $formCadastro['isbn'] !== '' ? $formCadastro['isbn'] : null,
                    ':titulo' => $formCadastro['titulo'],
                    ':autor' => $formCadastro['autor'],
                    ':assunto' => $formCadastro['assunto'] !== '' ? $formCadastro['assunto'] : null,
                    ':editora' => $formCadastro['editora'] !== '' ? $formCadastro['editora'] : null,
                    ':ano' => $formCadastro['ano_publicacao'] !== '' ? (int)$formCadastro['ano_publicacao'] : null,
                    ':uid' => (int)($user['id'] ?? 0),
                ]);
                $livroId = (int)$pdo->lastInsertId();

                $stmtEx = $pdo->prepare(
                    'INSERT INTO exemplar (livro_id, codigo_barras, status, registrado_por_usuario_id)
                     VALUES (:livro_id, :codigo, \'DISPONIVEL\', :uid)'
                );
                for ($i = 0; $i < $qtd; $i++) {
                    $codigo = gerarCodigoBarras('BIB');
                    $stmtEx->execute([
                        ':livro_id' => $livroId,
                        ':codigo' => $codigo,
                        ':uid' => (int)($user['id'] ?? 0),
                    ]);
                    $codigosGerados[] = $codigo;
                }
                $pdo->commit();
                setFlash('Livro cadastrado com sucesso. Código(s) de barras gerado(s) abaixo.');
                $formCadastro = ['titulo' => '', 'autor' => '', 'assunto' => '', 'isbn' => '', 'editora' => '', 'ano_publicacao' => '', 'quantidade' => '1'];
            } catch (Throwable $erro) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                setFlash('Não foi possível cadastrar o livro. Verifique os dados e tente novamente.');
            }
        }
    } elseif ($acao === 'buscar_matricula') {
        $sec = 'emprestimo';
        $formEmprestimo['matricula'] = trim((string)($_POST['matricula'] ?? ''));
        $formEmprestimo['codigo_barras'] = trim((string)($_POST['codigo_barras'] ?? ''));
        if ($formEmprestimo['matricula'] === '') {
            setFlash('Informe a matrícula do aluno.');
        } elseif ($demo) {
            $alunoEncontrado = buscarAlunoDemo($formEmprestimo['matricula']);
            if ($alunoEncontrado === null) {
                setFlash('Matrícula não encontrada na API externa (simulação).');
            } else {
                setFlash('Aluno localizado: ' . $alunoEncontrado['nome'] . ' (' . $alunoEncontrado['turma'] . ').');
            }
        } else {
            // Modo com banco: a integração real com a API externa será implementada depois.
            // Por enquanto, consulta o espelho local (tabela aluno).
            try {
                $stmt = $pdo->prepare('SELECT matricula, nome, turma, situacao FROM aluno WHERE matricula = :mat LIMIT 1');
                $stmt->execute([':mat' => $formEmprestimo['matricula']]);
                $alunoEncontrado = $stmt->fetch() ?: null;
                if ($alunoEncontrado === null) {
                    setFlash('Matrícula não encontrada no cadastro local. A importação pela API será configurada depois.');
                } else {
                    setFlash('Aluno localizado no cadastro local: ' . $alunoEncontrado['nome'] . '.');
                }
            } catch (Throwable $erro) {
                setFlash('Não foi possível consultar a matrícula.');
            }
        }
    } elseif ($acao === 'registrar_emprestimo') {
        $sec = 'emprestimo';
        $formEmprestimo['matricula'] = trim((string)($_POST['matricula'] ?? ''));
        $formEmprestimo['codigo_barras'] = trim((string)($_POST['codigo_barras'] ?? ''));

        if ($formEmprestimo['matricula'] === '' || $formEmprestimo['codigo_barras'] === '') {
            setFlash('Informe a matrícula e o código de barras do exemplar.');
        } elseif ($demo) {
            $aluno = buscarAlunoDemo($formEmprestimo['matricula']);
            $idxEx = acharExemplarDemo($formEmprestimo['codigo_barras']);
            if ($aluno === null) {
                setFlash('Matrícula não encontrada. Busque a matrícula antes de emprestar.');
            } elseif ($idxEx === null) {
                setFlash('Código de barras não encontrado.');
            } elseif ($_SESSION['demo_exemplares'][$idxEx]['status'] !== 'DISPONIVEL') {
                setFlash('Este exemplar não está disponível para empréstimo.');
            } elseif (contarEmprestimosAtivosDemo($formEmprestimo['matricula']) >= 2) {
                setFlash('Limite de 2 livros por aluno atingido.');
            } elseif (alunoTemAtrasoDemo($formEmprestimo['matricula'])) {
                setFlash('Aluno com livro atrasado: novo empréstimo bloqueado.');
            } else {
                $_SESSION['demo_exemplares'][$idxEx]['status'] = 'EMPRESTADO';
                $_SESSION['demo_emprestimos'][] = [
                    'id' => $_SESSION['demo_next_emprestimo_id']++,
                    'aluno_matricula' => $aluno['matricula'],
                    'aluno_nome' => $aluno['nome'],
                    'turma' => $aluno['turma'],
                    'codigo_barras' => $_SESSION['demo_exemplares'][$idxEx]['codigo'],
                    'titulo' => $_SESSION['demo_exemplares'][$idxEx]['titulo'],
                    'data_prevista' => date('Y-m-d', strtotime('+7 days')),
                    'status' => 'ATIVO',
                ];
                $alunoEncontrado = $aluno;
                setFlash('Empréstimo registrado. Prazo de devolução: 7 dias.');
                $formEmprestimo['codigo_barras'] = '';
            }
        } else {
            try {
                $pdo->beginTransaction();
                $stmtAluno = $pdo->prepare('SELECT id, nome FROM aluno WHERE matricula = :mat AND situacao = \'ATIVO\' LIMIT 1');
                $stmtAluno->execute([':mat' => $formEmprestimo['matricula']]);
                $aluno = $stmtAluno->fetch();
                if (!$aluno) {
                    throw new RuntimeException('Matrícula não encontrada ou inativa.');
                }
                $stmtEx = $pdo->prepare('SELECT id, status FROM exemplar WHERE codigo_barras = :c LIMIT 1 FOR UPDATE');
                $stmtEx->execute([':c' => $formEmprestimo['codigo_barras']]);
                $ex = $stmtEx->fetch();
                if (!$ex) {
                    throw new RuntimeException('Código de barras não encontrado.');
                }
                if ($ex['status'] !== 'DISPONIVEL') {
                    throw new RuntimeException('Este exemplar não está disponível para empréstimo.');
                }
                $stmtIns = $pdo->prepare(
                    'INSERT INTO emprestimo (exemplar_id, aluno_id, bibliotecario_id, data_emprestimo, status)
                     VALUES (:ex, :aluno, :bib, NOW(), \'ATIVO\')'
                );
                $stmtIns->execute([
                    ':ex' => (int)$ex['id'],
                    ':aluno' => (int)$aluno['id'],
                    ':bib' => (int)($user['id'] ?? 0),
                ]);
                $pdo->commit();
                setFlash('Empréstimo registrado com sucesso. Prazo: 7 dias.');
                $formEmprestimo['codigo_barras'] = '';
            } catch (Throwable $erro) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $msg = $erro->getMessage();
                $mensagensConhecidas = [
                    'Limite de 2 livros por aluno atingido.',
                    'Aluno com livro atrasado: novo emprestimo bloqueado.',
                    'Matrícula não encontrada ou inativa.',
                    'Código de barras não encontrado.',
                    'Este exemplar não está disponível para empréstimo.',
                ];
                setFlash(in_array($msg, $mensagensConhecidas, true) ? $msg : 'Não foi possível registrar o empréstimo.');
            }
        }
    } elseif ($acao === 'registrar_devolucao') {
        $sec = 'devolucao';
        $formDevolucao['codigo_barras'] = trim((string)($_POST['codigo_barras'] ?? ''));
        if ($formDevolucao['codigo_barras'] === '') {
            setFlash('Informe o código de barras do exemplar.');
        } elseif ($demo) {
            $idxEx = acharExemplarDemo($formDevolucao['codigo_barras']);
            if ($idxEx === null) {
                setFlash('Código de barras não encontrado.');
            } else {
                $achou = false;
                foreach ($_SESSION['demo_emprestimos'] as $i => $emp) {
                    if (strcasecmp($emp['codigo_barras'], $formDevolucao['codigo_barras']) === 0 && $emp['status'] === 'ATIVO') {
                        $_SESSION['demo_emprestimos'][$i]['status'] = 'DEVOLVIDO';
                        $_SESSION['demo_exemplares'][$idxEx]['status'] = 'DISPONIVEL';
                        $achou = true;
                        setFlash('Devolução registrada para "' . $emp['titulo'] . '" (' . $emp['aluno_nome'] . ').');
                        $formDevolucao['codigo_barras'] = '';
                        break;
                    }
                }
                if (!$achou) {
                    setFlash('Não há empréstimo ativo para este exemplar.');
                }
            }
        } else {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'SELECT em.id
                     FROM emprestimo em
                     JOIN exemplar ex ON ex.id = em.exemplar_id
                     WHERE ex.codigo_barras = :c AND em.status = \'ATIVO\'
                     LIMIT 1
                     FOR UPDATE'
                );
                $stmt->execute([':c' => $formDevolucao['codigo_barras']]);
                $emp = $stmt->fetch();
                if (!$emp) {
                    throw new RuntimeException('Não há empréstimo ativo para este exemplar.');
                }
                $stmtUp = $pdo->prepare('UPDATE emprestimo SET status = \'DEVOLVIDO\', data_devolucao_real = NOW() WHERE id = :id');
                $stmtUp->execute([':id' => (int)$emp['id']]);
                $pdo->commit();
                setFlash('Devolução registrada com sucesso.');
                $formDevolucao['codigo_barras'] = '';
            } catch (Throwable $erro) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $msg = $erro->getMessage();
                setFlash($msg === 'Não há empréstimo ativo para este exemplar.' ? $msg : 'Não foi possível registrar a devolução.');
            }
        }
    }
}

/* ============================================================
 * DADOS PARA A VIEW
 * ============================================================ */
$emprestimosAtivos = [];
$atrasados = [];
$acervoResumo = [];

if ($demo) {
    foreach ($_SESSION['demo_emprestimos'] as $emp) {
        if ($emp['status'] === 'ATIVO') {
            $emprestimosAtivos[] = $emp;
            if ($emp['data_prevista'] < date('Y-m-d')) {
                $atrasados[] = $emp;
            }
        }
    }
    $acervoResumo = $_SESSION['demo_livros'];
} else {
    try {
        $stmt = $pdo->query(
            "SELECT em.id, a.matricula AS aluno_matricula, a.nome AS aluno_nome, a.turma,
                    ex.codigo_barras, l.titulo, em.data_devolucao_prevista AS data_prevista, em.status
             FROM emprestimo em
             JOIN aluno a ON a.id = em.aluno_id
             JOIN exemplar ex ON ex.id = em.exemplar_id
             JOIN livro l ON l.id = ex.livro_id
             WHERE em.status = 'ATIVO'
             ORDER BY em.data_devolucao_prevista ASC, a.nome ASC
             LIMIT 100"
        );
        $emprestimosAtivos = $stmt->fetchAll();
        foreach ($emprestimosAtivos as $emp) {
            if ((string)$emp['data_prevista'] < date('Y-m-d')) {
                $atrasados[] = $emp;
            }
        }

        $stmt2 = $pdo->query(
            'SELECT l.titulo, l.autor, l.assunto, l.isbn,
                    COUNT(e.id) AS total,
                    COALESCE(SUM(e.status = \'DISPONIVEL\'), 0) AS disponiveis
             FROM livro l
             LEFT JOIN exemplar e ON e.livro_id = l.id
             GROUP BY l.id, l.titulo, l.autor, l.assunto, l.isbn
             ORDER BY l.titulo ASC
             LIMIT 100'
        );
        $acervoResumo = $stmt2->fetchAll();
    } catch (Throwable $erro) {
        // Mantém listas vazias; a view mostra estado vazio.
    }
}

$csrf = (string)$_SESSION['csrf'];
$flashHtml = flashHtml();
$nomeUsuario = (string)($user['nome'] ?? 'Bibliotecário');
