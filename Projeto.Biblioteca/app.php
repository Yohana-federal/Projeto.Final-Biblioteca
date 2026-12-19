<?php
declare(strict_types=1);

/**
 * app.php — lógica PHP do MVP (login, catálogo, painel do aluno).
 * Não gera HTML. Apenas prepara variáveis para view.php.
 */

if (!defined('BIBLIOTECA_BOOT')) {
    http_response_code(403);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
date_default_timezone_set('America/Sao_Paulo');

/* ============================================================
 * CONFIG — edite aqui depois de importar database/schema.sql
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

function setFlash(string $mensagem, string $tipo = 'info'): void
{
    $_SESSION['flash'] = ['msg' => $mensagem, 'tipo' => $tipo];
}

function flashHtml(): string
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    if (!is_array($flash) || empty($flash['msg'])) {
        // compatibilidade com formato antigo
        if (is_string($flash) && $flash !== '') {
            return '<div class="toast show" id="toast" role="alert">' . e($flash) . '</div>';
        }
        return '';
    }

    $tipo = ($flash['tipo'] ?? 'info') === 'ok' ? ' toast-ok' : '';
    return '<div class="toast show' . $tipo . '" id="toast" role="alert">' . e((string)$flash['msg']) . '</div>';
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

function campoValido(string $campo): string
{
    $permitidos = ['titulo' => 'titulo', 'autor' => 'autor', 'assunto' => 'assunto', 'isbn' => 'isbn'];
    return $permitidos[$campo] ?? 'titulo';
}

function buscarLivros(PDO $pdo, string $campo, string $q): array
{
    $sql = "SELECT l.id, l.isbn, l.titulo, l.autor, l.assunto,
                   COUNT(e.id) AS total,
                   COALESCE(SUM(e.status = 'DISPONIVEL'), 0) AS disponiveis
            FROM livro l
            LEFT JOIN exemplar e ON e.livro_id = l.id";
    $parametros = [];
    if ($q !== '') {
        $sql .= " WHERE l.{$campo} LIKE :q";
        $parametros[':q'] = '%' . addcslashes($q, '%_\\') . '%';
    }
    $sql .= " GROUP BY l.id, l.isbn, l.titulo, l.autor, l.assunto
              ORDER BY l.titulo ASC
              LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    return $stmt->fetchAll();
}

function buscarLivrosDemo(array $livros, string $campo, string $q): array
{
    if ($q === '') {
        return $livros;
    }
    $q = mb_strtolower($q, 'UTF-8');
    return array_values(array_filter($livros, static function (array $livro) use ($campo, $q): bool {
        return mb_strpos(mb_strtolower((string)($livro[$campo] ?? ''), 'UTF-8'), $q) !== false;
    }));
}

function renderRows(array $rows): string
{
    if ($rows === []) {
        return '<tr><td colspan="5" class="vazio">Nenhum livro encontrado.</td></tr>';
    }
    $html = '';
    foreach ($rows as $livro) {
        $total = (int)($livro['total'] ?? 0);
        $disponiveis = (int)($livro['disponiveis'] ?? 0);
        $status = $disponiveis > 0
            ? '<span class="status ok">Disponível (' . $disponiveis . '/' . $total . ')</span>'
            : '<span class="status indisponivel">Indisponível (0/' . $total . ')</span>';
        $html .= '<tr>';
        $html .= '<td><strong>' . e((string)($livro['titulo'] ?? '')) . '</strong></td>';
        $html .= '<td>' . e((string)($livro['autor'] ?? '')) . '</td>';
        $html .= '<td>' . e((string)($livro['assunto'] ?? '')) . '</td>';
        $html .= '<td class="mono">' . e((string)($livro['isbn'] ?? '')) . '</td>';
        $html .= '<td>' . $status . '</td>';
        $html .= '</tr>';
    }
    return $html;
}

function fmtData(string $data): string
{
    if ($data === '' || $data === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($data);
    return $ts ? date('d/m/Y', $ts) : $data;
}

function garantirDemoAluno(): void
{
    if (!isset($_SESSION['demo_meus_emprestimos']) || !is_array($_SESSION['demo_meus_emprestimos'])) {
        $_SESSION['demo_meus_emprestimos'] = [
            [
                'id' => 9001,
                'titulo' => 'Dom Casmurro',
                'autor' => 'Machado de Assis',
                'codigo_barras' => 'BIB-000003',
                'data_emprestimo' => date('Y-m-d', strtotime('-5 days')),
                'data_prevista' => date('Y-m-d', strtotime('+2 days')),
                'renovacoes' => 0,
                'status' => 'ATIVO',
            ],
            [
                'id' => 9002,
                'titulo' => 'O Pequeno Príncipe',
                'autor' => 'Antoine de Saint-Exupéry',
                'codigo_barras' => 'BIB-000006',
                'data_emprestimo' => date('Y-m-d', strtotime('-10 days')),
                'data_prevista' => date('Y-m-d', strtotime('-1 day')),
                'renovacoes' => 1,
                'status' => 'ATIVO',
            ],
        ];
    }
    if (!isset($_SESSION['demo_avisos']) || !is_array($_SESSION['demo_avisos'])) {
        $_SESSION['demo_avisos'] = [
            [
                'id' => 1,
                'lido' => false,
                'mensagem' => 'O empréstimo de "O Pequeno Príncipe" está atrasado. Devolva o livro na biblioteca para regularizar sua situação.',
                'criado_em' => date('Y-m-d H:i:s', strtotime('-1 day')),
            ],
        ];
    }
}

/* ============================================================
 * DADOS DEMO
 * ============================================================ */
$senhaDemo = password_hash('123456', PASSWORD_DEFAULT);
$demoUsuarios = [
    ['email' => 'aluno@escola.test', 'senha_hash' => $senhaDemo, 'nome' => 'Ana Souza', 'perfil' => 'ALUNO', 'aluno_id' => 1, 'matricula' => '2026001'],
    ['email' => 'biblioteca@escola.test', 'senha_hash' => $senhaDemo, 'nome' => 'Bibliotecária', 'perfil' => 'BIBLIOTECARIO', 'aluno_id' => null, 'matricula' => null],
];
$demoLivros = [
    ['id' => 1, 'isbn' => '9788535914849', 'titulo' => 'Dom Casmurro', 'autor' => 'Machado de Assis', 'assunto' => 'Literatura', 'total' => 3, 'disponiveis' => 2],
    ['id' => 2, 'isbn' => '9788535902778', 'titulo' => 'Memorial do Convento', 'autor' => 'José Saramago', 'assunto' => 'Literatura', 'total' => 2, 'disponiveis' => 0],
    ['id' => 3, 'isbn' => '9788500011748', 'titulo' => 'O Pequeno Príncipe', 'autor' => 'Antoine de Saint-Exupéry', 'assunto' => 'Infantil', 'total' => 4, 'disponiveis' => 3],
    ['id' => 4, 'isbn' => '9788566250252', 'titulo' => 'Matemática - Ensino Médio', 'autor' => 'Equipe Pedagógica', 'assunto' => 'Matemática', 'total' => 5, 'disponiveis' => 4],
    ['id' => 5, 'isbn' => '9788535914840', 'titulo' => 'Capitães da Areia', 'autor' => 'Jorge Amado', 'assunto' => 'Literatura', 'total' => 2, 'disponiveis' => 1],
    ['id' => 6, 'isbn' => '9788584390502', 'titulo' => 'História do Brasil', 'autor' => 'Maria Rothenberg', 'assunto' => 'História', 'total' => 3, 'disponiveis' => 3],
];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$pdo = conectar();
$demo = ($pdo === null);

$routeBruto = $_GET['route'] ?? 'login';
$route = is_string($routeBruto) ? $routeBruto : 'login';
$rotasPublicas = ['login', 'quem-somos', 'como-chegar'];
$rotasAluno = ['catalogo', 'painel', 'avisos'];
if (!in_array($route, array_merge($rotasPublicas, $rotasAluno), true)) {
    $route = 'login';
}

/* ============================================================
 * AÇÕES POST
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string)($_POST['acao'] ?? '');
    $token = (string)($_POST['csrf'] ?? '');

    if (!hash_equals((string)$_SESSION['csrf'], $token)) {
        setFlash('Sessão expirada. Recarregue a página e tente novamente.');
    } elseif ($acao === 'login') {
        $email = trim((string)($_POST['email'] ?? ''));
        $senha = (string)($_POST['senha'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('Informe um e-mail válido.');
        } elseif ($demo) {
            $usuario = null;
            foreach ($demoUsuarios as $candidato) {
                if ($candidato['email'] === $email) {
                    $usuario = $candidato;
                    break;
                }
            }
            if ($usuario !== null && password_verify($senha, $usuario['senha_hash'])) {
                session_regenerate_id(true);
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                $_SESSION['user'] = [
                    'id'       => null,
                    'nome'     => $usuario['nome'],
                    'perfil'   => $usuario['perfil'],
                    'aluno_id' => $usuario['aluno_id'],
                    'matricula' => $usuario['matricula'],
                    'demo'     => true,
                ];
                $destino = $usuario['perfil'] === 'BIBLIOTECARIO' ? 'bibliotecario.php' : 'index.php?route=painel';
                header('Location: ' . $destino);
                exit;
            }
            setFlash('E-mail ou senha incorretos.');
        } else {
            try {
                $stmt = $pdo->prepare(
                    'SELECT u.id, u.nome, u.senha_hash, u.perfil, u.aluno_id, a.matricula
                     FROM usuario u
                     LEFT JOIN aluno a ON a.id = u.aluno_id
                     WHERE u.email = :email AND u.ativo = 1
                     LIMIT 1'
                );
                $stmt->execute([':email' => $email]);
                $usuario = $stmt->fetch();
                if ($usuario === false) {
                    setFlash('E-mail ou senha incorretos.');
                } elseif (empty($usuario['senha_hash'])) {
                    setFlash('Esta conta usa login com Google. O login por senha ainda não está disponível.');
                } elseif (!password_verify($senha, (string)$usuario['senha_hash'])) {
                    setFlash('E-mail ou senha incorretos.');
                } else {
                    session_regenerate_id(true);
                    $_SESSION['csrf'] = bin2hex(random_bytes(32));
                    $_SESSION['user'] = [
                        'id'       => (int)$usuario['id'],
                        'nome'     => (string)$usuario['nome'],
                        'perfil'   => (string)$usuario['perfil'],
                        'aluno_id' => $usuario['aluno_id'] === null ? null : (int)$usuario['aluno_id'],
                        'matricula' => $usuario['matricula'] ?? null,
                        'demo'     => false,
                    ];
                    $destino = $usuario['perfil'] === 'BIBLIOTECARIO' ? 'bibliotecario.php' : 'index.php?route=painel';
                    header('Location: ' . $destino);
                    exit;
                }
            } catch (Throwable $erro) {
                setFlash('Não foi possível entrar. Tente novamente em instantes.');
            }
        }
    } elseif ($acao === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            setcookie(session_name(), '', time() - 42000, '/', '', false, true);
        }
        session_destroy();
        header('Location: index.php?route=login');
        exit;
    } elseif ($acao === 'renovar') {
        $user = $_SESSION['user'] ?? null;
        if ($user === null || ($user['perfil'] ?? '') !== 'ALUNO') {
            setFlash('Faça login como aluno para renovar.');
            header('Location: index.php?route=login');
            exit;
        }
        $emprestimoId = (int)($_POST['emprestimo_id'] ?? 0);
        garantirDemoAluno();

        if ($demo) {
            $ok = false;
            foreach ($_SESSION['demo_meus_emprestimos'] as $i => $emp) {
                if ((int)$emp['id'] !== $emprestimoId || $emp['status'] !== 'ATIVO') {
                    continue;
                }
                $hoje = date('Y-m-d');
                if ($emp['data_prevista'] < $hoje) {
                    setFlash('Este empréstimo está atrasado. A renovação não está disponível.');
                } elseif ((int)$emp['renovacoes'] >= 3) {
                    setFlash('Limite de 3 renovações atingido para este empréstimo.');
                } else {
                    $nova = date('Y-m-d', strtotime($emp['data_prevista'] . ' +7 days'));
                    $_SESSION['demo_meus_emprestimos'][$i]['data_prevista'] = $nova;
                    $_SESSION['demo_meus_emprestimos'][$i]['renovacoes'] = (int)$emp['renovacoes'] + 1;
                    $restam = 3 - (int)$_SESSION['demo_meus_emprestimos'][$i]['renovacoes'];
                    setFlash('Renovação feita com sucesso. Novo prazo: ' . fmtData($nova) . '. Restam ' . $restam . ' de 3 renovações.', 'ok');
                }
                $ok = true;
                break;
            }
            if (!$ok) {
                setFlash('Empréstimo não encontrado.');
            }
            header('Location: index.php?route=painel');
            exit;
        }

        // Modo com banco: usa a tabela renovacao (triggers aplicam as regras)
        try {
            $alunoId = (int)($user['aluno_id'] ?? 0);
            $uid = (int)($user['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT id, aluno_id, data_devolucao_prevista, renovacoes_count, status FROM emprestimo WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $emprestimoId]);
            $emp = $stmt->fetch();
            if (!$emp || (int)$emp['aluno_id'] !== $alunoId) {
                setFlash('Empréstimo não encontrado.');
            } elseif ($emp['status'] !== 'ATIVO') {
                setFlash('Só é possível renovar empréstimo vigente.');
            } elseif ((string)$emp['data_devolucao_prevista'] < date('Y-m-d')) {
                setFlash('Este empréstimo está atrasado. A renovação não está disponível.');
            } elseif ((int)$emp['renovacoes_count'] >= 3) {
                setFlash('Limite de 3 renovações atingido para este empréstimo.');
            } else {
                $stmtIns = $pdo->prepare('INSERT INTO renovacao (emprestimo_id, usuario_id, via) VALUES (:eid, :uid, \'SITE\')');
                $stmtIns->execute([':eid' => $emprestimoId, ':uid' => $uid]);
                $stmt2 = $pdo->prepare('SELECT data_devolucao_prevista, renovacoes_count FROM emprestimo WHERE id = :id');
                $stmt2->execute([':id' => $emprestimoId]);
                $novo = $stmt2->fetch();
                $novaData = (string)($novo['data_devolucao_prevista'] ?? '');
                $restam = 3 - (int)($novo['renovacoes_count'] ?? 0);
                setFlash('Renovação feita com sucesso. Novo prazo: ' . fmtData($novaData) . '. Restam ' . $restam . ' de 3 renovações.', 'ok');
            }
        } catch (Throwable $erro) {
            $msg = $erro->getMessage();
            $conhecidas = [
                'So e possivel renovar emprestimo vigente.',
                'Limite de 3 renovacoes atingido para este emprestimo.',
                'O aluno so pode renovar seus proprios emprestimos.',
            ];
            if (strpos($msg, 'Limite de 3 renovacoes') !== false) {
                setFlash('Limite de 3 renovações atingido para este empréstimo.');
            } elseif (strpos($msg, 'So e possivel renovar') !== false) {
                setFlash('Só é possível renovar empréstimo vigente.');
            } elseif (strpos($msg, 'proprios emprestimos') !== false) {
                setFlash('Este empréstimo não pertence à sua conta.');
            } elseif (strpos($msg, 'balcao') !== false) {
                setFlash('A renovação no balcão deve ser feita pelo bibliotecário.');
            } elseif (in_array($msg, $conhecidas, true)) {
                setFlash($msg);
            } else {
                setFlash('Não foi possível renovar. Tente novamente.');
            }
        }
        header('Location: index.php?route=painel');
        exit;
    } elseif ($acao === 'marcar_aviso_lido') {
        $avisoId = (int)($_POST['aviso_id'] ?? 0);
        $user = $_SESSION['user'] ?? null;
        if ($user && ($user['perfil'] ?? '') === 'ALUNO') {
            garantirDemoAluno();
            if ($demo) {
                foreach ($_SESSION['demo_avisos'] as $i => $a) {
                    if ((int)$a['id'] === $avisoId) {
                        $_SESSION['demo_avisos'][$i]['lido'] = true;
                    }
                }
            } else {
                try {
                    $stmt = $pdo->prepare('UPDATE notificacao SET lido_em = NOW() WHERE id = :id AND usuario_id = :uid AND lido_em IS NULL');
                    $stmt->execute([':id' => $avisoId, ':uid' => (int)($user['id'] ?? 0)]);
                } catch (Throwable $e) { /* coluna pode não existir ainda; ignora */ }
            }
        }
        header('Location: index.php?route=avisos');
        exit;
    }
}

/* ============================================================
 * CONTROLE DE ACESSO
 * ============================================================ */
$user = $_SESSION['user'] ?? null;
if (in_array($route, $rotasAluno, true) && $user === null) {
    header('Location: index.php?route=login');
    exit;
}
if (in_array($route, $rotasPublicas, true) && $route !== 'login' && $user === null) {
    // páginas públicas: acesso permitido sem login
}
if ($route === 'login' && $user !== null) {
    $destino = ($user['perfil'] ?? '') === 'BIBLIOTECARIO' ? 'bibliotecario.php' : 'index.php?route=painel';
    header('Location: ' . $destino);
    exit;
}

$campoBruto = $_GET['campo'] ?? 'titulo';
$campo = campoValido(is_string($campoBruto) ? $campoBruto : 'titulo');
$qBruto = $_GET['q'] ?? '';
$q = trim(is_string($qBruto) ? $qBruto : '');
$rows = [];
$meusEmprestimos = [];
$avisos = [];
$avisosNaoLidos = 0;
$totalEmprestimosAtivos = 0;
$totalAtrasadosAluno = 0;

if ($route === 'catalogo') {
    try {
        $fonteDemoCatalogo = (isset($_SESSION['demo_livros']) && is_array($_SESSION['demo_livros'])) ? $_SESSION['demo_livros'] : $demoLivros;
        $rows = $demo ? buscarLivrosDemo($fonteDemoCatalogo, $campo, $q) : buscarLivros($pdo, $campo, $q);
    } catch (Throwable $erro) {
        $rows = [];
        setFlash('Não foi possível consultar o catálogo.');
    }
    if (!empty($_GET['ajax'])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['html' => renderRows($rows), 'demo' => $demo], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if ($route === 'painel' && $user !== null) {
    if (($user['perfil'] ?? '') === 'BIBLIOTECARIO') {
        header('Location: bibliotecario.php');
        exit;
    }
    garantirDemoAluno();
    if ($demo) {
        $meusEmprestimos = $_SESSION['demo_meus_emprestimos'];
        $avisos = $_SESSION['demo_avisos'];
        $hojeDemo = date('Y-m-d');
        foreach ($meusEmprestimos as $empDemo) {
            if (($empDemo['status'] ?? '') === 'ATIVO') {
                $totalEmprestimosAtivos++;
                if ((string)($empDemo['data_prevista'] ?? '') < $hojeDemo) { $totalAtrasadosAluno++; }
            }
        }
    } else {
        try {
            $stmt = $pdo->prepare(
                "SELECT e.id, l.titulo, l.autor, ex.codigo_barras,
                        DATE(e.data_emprestimo) AS data_emprestimo,
                        e.data_devolucao_prevista AS data_prevista,
                        e.renovacoes_count AS renovacoes,
                        e.status
                 FROM emprestimo e
                 JOIN exemplar ex ON ex.id = e.exemplar_id
                 JOIN livro l ON l.id = ex.livro_id
                 WHERE e.aluno_id = :aid
                 ORDER BY (e.status = 'ATIVO') DESC, e.data_devolucao_prevista ASC
                 LIMIT 50"
            );
            $stmt->execute([':aid' => (int)($user['aluno_id'] ?? 0)]);
            $meusEmprestimos = $stmt->fetchAll();
        } catch (Throwable $erro) {
            $meusEmprestimos = [];
        }
        try {
            $stmtTot = $pdo->prepare("SELECT COALESCE(SUM(status = 'ATIVO'), 0) AS ativos, COALESCE(SUM(status = 'ATIVO' AND data_devolucao_prevista < CURDATE()), 0) AS atrasados FROM emprestimo WHERE aluno_id = :aid");
            $stmtTot->execute([':aid' => (int)($user['aluno_id'] ?? 0)]);
            $totAluno = $stmtTot->fetch();
            $totalEmprestimosAtivos = (int)($totAluno['ativos'] ?? 0);
            $totalAtrasadosAluno = (int)($totAluno['atrasados'] ?? 0);
        } catch (Throwable $erro) {
            $totalEmprestimosAtivos = 0;
            $totalAtrasadosAluno = 0;
        }
        try {
            $stmtN = $pdo->prepare('SELECT id, mensagem, criado_em, lido_em FROM notificacao WHERE usuario_id = :uid ORDER BY criado_em DESC LIMIT 20');
            $stmtN->execute([':uid' => (int)($user['id'] ?? 0)]);
            $avisos = $stmtN->fetchAll();
        } catch (Throwable $erro) {
            $avisos = []; // tabela pode não existir ainda
        }
    }
}

if ($route === 'avisos' && $user !== null) {
    if (($user['perfil'] ?? '') === 'BIBLIOTECARIO') {
        header('Location: bibliotecario.php');
        exit;
    }
    garantirDemoAluno();
    if ($demo) {
        $avisos = $_SESSION['demo_avisos'];
    } else {
        try {
            $stmtN = $pdo->prepare('SELECT id, mensagem, criado_em, lido_em FROM notificacao WHERE usuario_id = :uid ORDER BY criado_em DESC LIMIT 50');
            $stmtN->execute([':uid' => (int)($user['id'] ?? 0)]);
            $avisos = $stmtN->fetchAll();
        } catch (Throwable $erro) {
            $avisos = [];
        }
    }
}

// conta avisos não lidos para o badge (quando logado como aluno)
if ($user !== null && ($user['perfil'] ?? '') === 'ALUNO') {
    garantirDemoAluno();
    if ($demo) {
        foreach (($_SESSION['demo_avisos'] ?? []) as $a) {
            if (empty($a['lido'])) { $avisosNaoLidos++; }
        }
    } else {
        try {
            $stmtBadge = $pdo->prepare('SELECT COUNT(*) FROM notificacao WHERE usuario_id = :uid AND lido_em IS NULL');
            $stmtBadge->execute([':uid' => (int)($user['id'] ?? 0)]);
            $avisosNaoLidos = (int)$stmtBadge->fetchColumn();
        } catch (Throwable $erro) {
            $avisosNaoLidos = 0; // tabela/coluna pode não existir ainda
        }
    }
}

$csrf = (string)$_SESSION['csrf'];
$rowsHtml = renderRows($rows);
$flashHtml = flashHtml();
