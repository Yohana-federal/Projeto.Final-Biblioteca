<?php
declare(strict_types=1);

/**
 * bibliotecario_app.php — lógica do acesso do bibliotecário.
 * Não gera HTML. Apenas prepara variáveis para bibliotecario_view.php.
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
 * CONFIG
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
function fmtData(string $data): string
{
    if ($data === '' || $data === '0000-00-00') { return '-'; }
    $ts = strtotime($data);
    return $ts ? date('d/m/Y', $ts) : $data;
}
function gerarCodigoBarras(string $prefixo = 'BIB'): string
{
    return $prefixo . '-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(6)));
}
function anoValido(string $ano): bool
{
    return $ano === '' || (ctype_digit($ano) && (int)$ano >= 1500 && (int)$ano <= 2100);
}
function dataValidaYmd(string $data): bool
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $data);
    return $dt !== false && $dt->format('Y-m-d') === $data;
}
function livroCamposExcedem(string $titulo, string $autor, string $assunto, string $editora, string $isbn): bool
{
    return mb_strlen($titulo, 'UTF-8') > 200 || mb_strlen($autor, 'UTF-8') > 150
        || mb_strlen($assunto, 'UTF-8') > 150 || mb_strlen($editora, 'UTF-8') > 120 || strlen($isbn) > 20;
}
function quantidadeValida(string $quantidade): bool
{
    return ctype_digit($quantidade) && (int)$quantidade >= 1 && (int)$quantidade <= 50;
}
function enviarEmail(string $destinatario, string $assunto, string $mensagem): bool
{
    $headers = "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "From: biblioteca@escola.local\r\n";
    return @mail($destinatario, $assunto, $mensagem, $headers);
}
function notificarDevolucaoDb(PDO $pdo, int $emprestimoId): void
{
    try {
        $stmtEmp = $pdo->prepare("SELECT e.aluno_id, l.titulo FROM emprestimo e JOIN exemplar ex ON ex.id = e.exemplar_id JOIN livro l ON l.id = ex.livro_id WHERE e.id = :id LIMIT 1");
        $stmtEmp->execute([':id' => $emprestimoId]);
        $empNotif = $stmtEmp->fetch();
        if (!$empNotif) { return; }
        $stmtUsr = $pdo->prepare('SELECT id, email FROM usuario WHERE aluno_id = :aid AND ativo = 1 ORDER BY id LIMIT 1');
        $stmtUsr->execute([':aid' => (int)$empNotif['aluno_id']]);
        $usrNotif = $stmtUsr->fetch();
        if (!$usrNotif) { return; }
        $mensagem = 'Devolução registrada: o livro "' . (string)$empNotif['titulo'] . '" foi devolvido em ' . date('d/m/Y') . '. Obrigado pela devolução!';
        $agora = date('Y-m-d H:i:s');
        $insNotif = $pdo->prepare("INSERT INTO notificacao (emprestimo_id, usuario_id, reforco_num, destinatario, mensagem, criado_em, enviado_em, proximo_envio_em) VALUES (:eid, :uid, 0, :dest, :msg, :criado, NULL, NULL) ON DUPLICATE KEY UPDATE mensagem = VALUES(mensagem), destinatario = VALUES(destinatario), lido_em = NULL");
        $insNotif->execute([':eid' => $emprestimoId, ':uid' => (int)$usrNotif['id'], ':dest' => (string)$usrNotif['email'], ':msg' => $mensagem, ':criado' => $agora]);
        if (enviarEmail((string)$usrNotif['email'], 'Devolução registrada - Biblioteca Escolar', $mensagem)) {
            $pdo->prepare('UPDATE notificacao SET enviado_em = :enviado WHERE emprestimo_id = :eid AND reforco_num = 0')->execute([':enviado' => $agora, ':eid' => $emprestimoId]);
        }
    } catch (Throwable $erro) {
        // notificação é complementar: nunca bloqueia a devolução
    }
}
function notificarDevolucaoDemo(array $emp): void
{
    if (!isset($_SESSION['demo_avisos']) || !is_array($_SESSION['demo_avisos'])) { $_SESSION['demo_avisos'] = []; }
    $maxId = 0;
    foreach ($_SESSION['demo_avisos'] as $a) { $maxId = max($maxId, (int)($a['id'] ?? 0)); }
    $_SESSION['demo_avisos'][] = [
        'id' => $maxId + 1,
        'lido' => false,
        'mensagem' => 'Devolução registrada: o livro "' . (string)($emp['titulo'] ?? '') . '" foi devolvido em ' . date('d/m/Y') . '. Obrigado pela devolução!',
        'criado_em' => date('Y-m-d H:i:s'),
    ];
}

function garantirDemoState(): void
{
    if (!isset($_SESSION['demo_livros']) || !is_array($_SESSION['demo_livros'])) {
        $_SESSION['demo_livros'] = [
            ['id' => 1, 'isbn' => '9788535914849', 'titulo' => 'Dom Casmurro', 'autor' => 'Machado de Assis', 'assunto' => 'Literatura', 'editora' => 'Companhia das Letras', 'ano_publicacao' => '1899', 'total' => 3, 'disponiveis' => 2],
            ['id' => 2, 'isbn' => '9788535902778', 'titulo' => 'Memorial do Convento', 'autor' => 'José Saramago', 'assunto' => 'Literatura', 'editora' => 'Caminho', 'ano_publicacao' => '1982', 'total' => 2, 'disponiveis' => 0],
            ['id' => 3, 'isbn' => '9788500011748', 'titulo' => 'O Pequeno Príncipe', 'autor' => 'Antoine de Saint-Exupéry', 'assunto' => 'Infantil', 'editora' => 'Agir', 'ano_publicacao' => '1943', 'total' => 4, 'disponiveis' => 3],
            ['id' => 4, 'isbn' => '9788566250252', 'titulo' => 'Matemática - Ensino Médio', 'autor' => 'Equipe Pedagógica', 'assunto' => 'Matemática', 'editora' => 'Educar', 'ano_publicacao' => '2020', 'total' => 5, 'disponiveis' => 4],
            ['id' => 5, 'isbn' => '9788535914840', 'titulo' => 'Capitães da Areia', 'autor' => 'Jorge Amado', 'assunto' => 'Literatura', 'editora' => 'Companhia das Letras', 'ano_publicacao' => '1937', 'total' => 2, 'disponiveis' => 1],
            ['id' => 6, 'isbn' => '9788584390502', 'titulo' => 'História do Brasil', 'autor' => 'Maria Rothenberg', 'assunto' => 'História', 'editora' => 'Contexto', 'ano_publicacao' => '2018', 'total' => 3, 'disponiveis' => 3],
        ];
    } else {
        foreach ($_SESSION['demo_livros'] as &$l) {
            if (!isset($l['editora'])) { $l['editora'] = ''; }
            if (!isset($l['ano_publicacao'])) { $l['ano_publicacao'] = ''; }
        }
        unset($l);
    }
    if (!isset($_SESSION['demo_exemplares']) || !is_array($_SESSION['demo_exemplares'])) {
        $_SESSION['demo_exemplares'] = [
            ['codigo' => 'BIB-000001', 'titulo' => 'Dom Casmurro', 'status' => 'DISPONIVEL'],
            ['codigo' => 'BIB-000002', 'titulo' => 'Dom Casmurro', 'status' => 'DISPONIVEL'],
            ['codigo' => 'BIB-000003', 'titulo' => 'Dom Casmurro', 'status' => 'EMPRESTADO'],
            ['codigo' => 'BIB-000004', 'titulo' => 'Memorial do Convento', 'status' => 'EMPRESTADO'],
            ['codigo' => 'BIB-000005', 'titulo' => 'Memorial do Convento', 'status' => 'EMPRESTADO'],
            ['codigo' => 'BIB-000006', 'titulo' => 'O Pequeno Príncipe', 'status' => 'DISPONIVEL'],
            ['codigo' => 'BIB-000007', 'titulo' => 'O Pequeno Príncipe', 'status' => 'EMPRESTADO'],
        ];
    }
    if (!isset($_SESSION['demo_emprestimos']) || !is_array($_SESSION['demo_emprestimos'])) {
        $_SESSION['demo_emprestimos'] = [
            ['id' => 1, 'aluno_matricula' => '2026001', 'aluno_nome' => 'Ana Souza', 'turma' => '3A', 'codigo_barras' => 'BIB-000003', 'titulo' => 'Dom Casmurro', 'data_emprestimo' => date('Y-m-d', strtotime('-5 days')), 'data_prevista' => date('Y-m-d', strtotime('+2 days')), 'status' => 'ATIVO', 'renovacoes' => 0],
            ['id' => 2, 'aluno_matricula' => '2026002', 'aluno_nome' => 'Bruno Lima', 'turma' => '2B', 'codigo_barras' => 'BIB-000004', 'titulo' => 'Memorial do Convento', 'data_emprestimo' => date('Y-m-d', strtotime('-12 days')), 'data_prevista' => date('Y-m-d', strtotime('-2 days')), 'status' => 'ATIVO', 'renovacoes' => 0],
        ];
    }
    if (!isset($_SESSION['demo_next_emprestimo_id'])) {
        $_SESSION['demo_next_emprestimo_id'] = 3;
    }
    if (!isset($_SESSION['demo_next_livro_id'])) {
        $max = 6;
        foreach ($_SESSION['demo_livros'] as $l) { $max = max($max, (int)($l['id'] ?? 0)); }
        $_SESSION['demo_next_livro_id'] = $max + 1;
    }
}
function demoAlunos(): array
{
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
        if ($emp['aluno_matricula'] === $matricula && $emp['status'] === 'ATIVO') { $total++; }
    }
    return $total;
}
function alunoTemAtrasoDemo(string $matricula): bool
{
    $hoje = date('Y-m-d');
    foreach ($_SESSION['demo_emprestimos'] as $emp) {
        if ($emp['aluno_matricula'] === $matricula && $emp['status'] === 'ATIVO' && $emp['data_prevista'] < $hoje) { return true; }
    }
    return false;
}
function acharExemplarDemo(string $codigo): ?int
{
    foreach ($_SESSION['demo_exemplares'] as $i => $ex) {
        if (strcasecmp($ex['codigo'], $codigo) === 0) { return $i; }
    }
    return null;
}
function demoLivroPorId(int $id): ?array
{
    foreach ($_SESSION['demo_livros'] as $livro) {
        if ((int)($livro['id'] ?? 0) === $id) { return $livro; }
    }
    return null;
}
function demoEmprestimoPorId(int $id): ?array
{
    foreach ($_SESSION['demo_emprestimos'] as $emp) {
        if ((int)($emp['id'] ?? 0) === $id) { return $emp; }
    }
    return null;
}
function isbnJaCadastradoDemo(string $isbn, int $excetoId = 0): bool
{
    if ($isbn === '') { return false; }
    foreach ($_SESSION['demo_livros'] as $l) {
        if ((int)($l['id'] ?? 0) !== $excetoId && (string)($l['isbn'] ?? '') === $isbn) { return true; }
    }
    return false;
}
function recalcularDisponibilidadeDemoPorTitulo(string $titulo): void
{
    // O total do livro é preservado (a lista de exemplares do demo é parcial);
    // apenas os disponíveis são ajustados: total - exemplares emprestados do título.
    foreach ($_SESSION['demo_livros'] as $i => $livro) {
        if ((string)($livro['titulo'] ?? '') !== $titulo) { continue; }
        $emprestados = 0;
        foreach ($_SESSION['demo_exemplares'] as $ex) {
            if ((string)($ex['titulo'] ?? '') === $titulo && (string)($ex['status'] ?? '') === 'EMPRESTADO') { $emprestados++; }
        }
        $_SESSION['demo_livros'][$i]['disponiveis'] = max(0, (int)($livro['total'] ?? 0) - $emprestados);
    }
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

$secBruto = $_GET['sec'] ?? 'painel';
$sec = is_string($secBruto) ? $secBruto : 'painel';
$permitidas = ['painel', 'cadastro', 'emprestimo', 'devolucao', 'relatorios', 'livros', 'livro_detalhe', 'livro_novo', 'livro_editar', 'emprestimos', 'emprestimo_detalhe', 'emprestimo_novo', 'emprestimo_editar'];
if (!in_array($sec, $permitidas, true)) { $sec = 'painel'; }
// compat: rota antiga do formulário aponta para o CRUD
if ($sec === 'emprestimo' && $_SERVER['REQUEST_METHOD'] !== 'POST') { $sec = 'emprestimos'; }

$formCadastro = ['titulo' => '', 'autor' => '', 'assunto' => '', 'isbn' => '', 'editora' => '', 'ano_publicacao' => '', 'quantidade' => '1'];
$formEmprestimo = ['id' => 0, 'matricula' => '', 'codigo_barras' => '', 'data_prevista' => '', 'status' => 'ATIVO'];
$formDevolucao = ['codigo_barras' => ''];
$formLivro = ['id' => 0, 'titulo' => '', 'autor' => '', 'assunto' => '', 'isbn' => '', 'editora' => '', 'ano_publicacao' => '', 'quantidade' => '1'];
$alunoEncontrado = null;
$codigosGerados = [];
$livroDetalhe = null;
$livrosCrud = [];
$emprestimoDetalhe = null;
$emprestimosCrud = [];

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
        if (ini_get('session.use_cookies')) {
            setcookie(session_name(), '', time() - 42000, '/', '', false, true);
        }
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
        } elseif (!anoValido($formCadastro['ano_publicacao'])) {
            setFlash('Ano de publicação inválido (use um ano entre 1500 e 2100).');
        } elseif (livroCamposExcedem($formCadastro['titulo'], $formCadastro['autor'], $formCadastro['assunto'], $formCadastro['editora'], $formCadastro['isbn'])) {
            setFlash('Algum campo excede o tamanho máximo: título 200, autor 150, assunto 150, editora 120 ou ISBN 20 caracteres.');
        } elseif (!quantidadeValida($formCadastro['quantidade'])) {
            setFlash('Quantidade de exemplares inválida (use um número inteiro de 1 a 50).');
        } elseif ($demo && isbnJaCadastradoDemo($formCadastro['isbn'])) {
            setFlash('Já existe um livro com este ISBN.');
        } elseif ($demo) {
            $novoId = (int)$_SESSION['demo_next_livro_id']++;
            $_SESSION['demo_livros'][] = [
                'id' => $novoId,
                'isbn' => $formCadastro['isbn'],
                'titulo' => $formCadastro['titulo'],
                'autor' => $formCadastro['autor'],
                'assunto' => $formCadastro['assunto'],
                'editora' => $formCadastro['editora'],
                'ano_publicacao' => $formCadastro['ano_publicacao'],
                'total' => $qtd,
                'disponiveis' => $qtd,
            ];
            for ($i = 0; $i < $qtd; $i++) {
                $codigo = gerarCodigoBarras('BIB');
                $codigosGerados[] = $codigo;
                $_SESSION['demo_exemplares'][] = ['codigo' => $codigo, 'titulo' => $formCadastro['titulo'], 'status' => 'DISPONIVEL'];
            }
            setFlash('Livro cadastrado com sucesso. Código(s) de barras gerado(s) abaixo.', 'ok');
            $formCadastro = ['titulo' => '', 'autor' => '', 'assunto' => '', 'isbn' => '', 'editora' => '', 'ano_publicacao' => '', 'quantidade' => '1'];
        } else {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO livro (isbn, titulo, autor, assunto, editora, ano_publicacao, criado_por_usuario_id) VALUES (:isbn, :titulo, :autor, :assunto, :editora, :ano, :uid)');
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
                $stmtEx = $pdo->prepare("INSERT INTO exemplar (livro_id, codigo_barras, status, registrado_por_usuario_id) VALUES (:livro_id, :codigo, 'DISPONIVEL', :uid)");
                for ($i = 0; $i < $qtd; $i++) {
                    $codigo = gerarCodigoBarras('BIB');
                    $stmtEx->execute([':livro_id' => $livroId, ':codigo' => $codigo, ':uid' => (int)($user['id'] ?? 0)]);
                    $codigosGerados[] = $codigo;
                }
                $pdo->commit();
                setFlash('Livro cadastrado com sucesso. Código(s) de barras gerado(s) abaixo.', 'ok');
                $formCadastro = ['titulo' => '', 'autor' => '', 'assunto' => '', 'isbn' => '', 'editora' => '', 'ano_publicacao' => '', 'quantidade' => '1'];
            } catch (Throwable $erro) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                setFlash(strpos($erro->getMessage(), 'uk_livro_isbn') !== false ? 'Já existe um livro com este ISBN.' : 'Não foi possível cadastrar o livro. Verifique os dados e tente novamente.');
            }
        }

    } elseif ($acao === 'livro_criar') {
        $sec = 'livro_novo';
        $formLivro['titulo'] = trim((string)($_POST['titulo'] ?? ''));
        $formLivro['autor'] = trim((string)($_POST['autor'] ?? ''));
        $formLivro['assunto'] = trim((string)($_POST['assunto'] ?? ''));
        $formLivro['isbn'] = preg_replace('/[^0-9Xx-]/', '', trim((string)($_POST['isbn'] ?? ''))) ?? '';
        $formLivro['editora'] = trim((string)($_POST['editora'] ?? ''));
        $formLivro['ano_publicacao'] = trim((string)($_POST['ano_publicacao'] ?? ''));
        $formLivro['quantidade'] = trim((string)($_POST['quantidade'] ?? '1'));
        $qtd = max(1, min(50, (int)$formLivro['quantidade']));

        if ($formLivro['titulo'] === '' || $formLivro['autor'] === '') {
            setFlash('Preencha pelo menos título e autor.');
        } elseif (!anoValido($formLivro['ano_publicacao'])) {
            setFlash('Ano de publicação inválido (use um ano entre 1500 e 2100).');
        } elseif (livroCamposExcedem($formLivro['titulo'], $formLivro['autor'], $formLivro['assunto'], $formLivro['editora'], $formLivro['isbn'])) {
            setFlash('Algum campo excede o tamanho máximo: título 200, autor 150, assunto 150, editora 120 ou ISBN 20 caracteres.');
        } elseif (!quantidadeValida($formLivro['quantidade'])) {
            setFlash('Quantidade de exemplares inválida (use um número inteiro de 1 a 50).');
        } elseif ($demo && isbnJaCadastradoDemo($formLivro['isbn'])) {
            setFlash('Já existe um livro com este ISBN.');
        } elseif ($demo) {
            $novoId = (int)$_SESSION['demo_next_livro_id']++;
            $_SESSION['demo_livros'][] = [
                'id' => $novoId, 'isbn' => $formLivro['isbn'], 'titulo' => $formLivro['titulo'], 'autor' => $formLivro['autor'],
                'assunto' => $formLivro['assunto'], 'editora' => $formLivro['editora'], 'ano_publicacao' => $formLivro['ano_publicacao'],
                'total' => $qtd, 'disponiveis' => $qtd,
            ];
            for ($i = 0; $i < $qtd; $i++) {
                $_SESSION['demo_exemplares'][] = ['codigo' => gerarCodigoBarras('BIB'), 'titulo' => $formLivro['titulo'], 'status' => 'DISPONIVEL'];
            }
            setFlash('Livro cadastrado com sucesso.', 'ok');
            header('Location: bibliotecario.php?sec=livro_detalhe&id=' . $novoId);
            exit;
        } else {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO livro (isbn, titulo, autor, assunto, editora, ano_publicacao, criado_por_usuario_id) VALUES (:isbn,:titulo,:autor,:assunto,:editora,:ano,:uid)');
                $stmt->execute([
                    ':isbn' => $formLivro['isbn'] !== '' ? $formLivro['isbn'] : null,
                    ':titulo' => $formLivro['titulo'],
                    ':autor' => $formLivro['autor'],
                    ':assunto' => $formLivro['assunto'] !== '' ? $formLivro['assunto'] : null,
                    ':editora' => $formLivro['editora'] !== '' ? $formLivro['editora'] : null,
                    ':ano' => $formLivro['ano_publicacao'] !== '' ? (int)$formLivro['ano_publicacao'] : null,
                    ':uid' => (int)($user['id'] ?? 0),
                ]);
                $livroId = (int)$pdo->lastInsertId();
                $stmtEx = $pdo->prepare("INSERT INTO exemplar (livro_id, codigo_barras, status, registrado_por_usuario_id) VALUES (:livro_id, :codigo, 'DISPONIVEL', :uid)");
                for ($i = 0; $i < $qtd; $i++) {
                    $stmtEx->execute([':livro_id' => $livroId, ':codigo' => gerarCodigoBarras('BIB'), ':uid' => (int)($user['id'] ?? 0)]);
                }
                $pdo->commit();
                setFlash('Livro cadastrado com sucesso.', 'ok');
                header('Location: bibliotecario.php?sec=livro_detalhe&id=' . $livroId);
                exit;
            } catch (Throwable $erro) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                setFlash(strpos($erro->getMessage(), 'uk_livro_isbn') !== false ? 'Já existe um livro com este ISBN.' : 'Não foi possível cadastrar o livro. Verifique os dados.');
            }
        }

    } elseif ($acao === 'livro_atualizar') {
        $sec = 'livro_editar';
        $id = (int)($_POST['id'] ?? 0);
        $formLivro = [
            'id' => $id,
            'titulo' => trim((string)($_POST['titulo'] ?? '')),
            'autor' => trim((string)($_POST['autor'] ?? '')),
            'assunto' => trim((string)($_POST['assunto'] ?? '')),
            'isbn' => preg_replace('/[^0-9Xx-]/', '', trim((string)($_POST['isbn'] ?? ''))) ?? '',
            'editora' => trim((string)($_POST['editora'] ?? '')),
            'ano_publicacao' => trim((string)($_POST['ano_publicacao'] ?? '')),
            'quantidade' => '0',
        ];
        if ($id <= 0 || $formLivro['titulo'] === '' || $formLivro['autor'] === '') {
            setFlash('Preencha pelo menos título e autor.');
        } elseif (!anoValido($formLivro['ano_publicacao'])) {
            setFlash('Ano de publicação inválido (use um ano entre 1500 e 2100).');
        } elseif (livroCamposExcedem($formLivro['titulo'], $formLivro['autor'], $formLivro['assunto'], $formLivro['editora'], $formLivro['isbn'])) {
            setFlash('Algum campo excede o tamanho máximo: título 200, autor 150, assunto 150, editora 120 ou ISBN 20 caracteres.');
        } elseif ($demo && isbnJaCadastradoDemo($formLivro['isbn'], $id)) {
            setFlash('Já existe um livro com este ISBN.');
        } elseif ($demo) {
            $ok = false;
            foreach ($_SESSION['demo_livros'] as $i => $l) {
                if ((int)$l['id'] === $id) {
                    $tituloAntigo = (string)$l['titulo'];
                    $_SESSION['demo_livros'][$i]['titulo'] = $formLivro['titulo'];
                    $_SESSION['demo_livros'][$i]['autor'] = $formLivro['autor'];
                    $_SESSION['demo_livros'][$i]['assunto'] = $formLivro['assunto'];
                    $_SESSION['demo_livros'][$i]['isbn'] = $formLivro['isbn'];
                    $_SESSION['demo_livros'][$i]['editora'] = $formLivro['editora'];
                    $_SESSION['demo_livros'][$i]['ano_publicacao'] = $formLivro['ano_publicacao'];
                    if ($tituloAntigo !== '' && $tituloAntigo !== $formLivro['titulo']) {
                        foreach ($_SESSION['demo_exemplares'] as $jEx => $exDemo) {
                            if ((string)($exDemo['titulo'] ?? '') === $tituloAntigo) { $_SESSION['demo_exemplares'][$jEx]['titulo'] = $formLivro['titulo']; }
                        }
                        foreach ($_SESSION['demo_emprestimos'] as $jEmp => $empDemo) {
                            if ((string)($empDemo['titulo'] ?? '') === $tituloAntigo) { $_SESSION['demo_emprestimos'][$jEmp]['titulo'] = $formLivro['titulo']; }
                        }
                        recalcularDisponibilidadeDemoPorTitulo($formLivro['titulo']);
                    }
                    $ok = true; break;
                }
            }
            if ($ok) { setFlash('Livro atualizado com sucesso.', 'ok'); header('Location: bibliotecario.php?sec=livro_detalhe&id=' . $id); exit; }
            setFlash('Livro não encontrado.');
        } else {
            try {
                $stmtChkLivro = $pdo->prepare('SELECT COUNT(*) FROM livro WHERE id = :id');
                $stmtChkLivro->execute([':id' => $id]);
                if ((int)$stmtChkLivro->fetchColumn() === 0) { throw new RuntimeException('Livro não encontrado.'); }
                $stmt = $pdo->prepare('UPDATE livro SET isbn=:isbn,titulo=:titulo,autor=:autor,assunto=:assunto,editora=:editora,ano_publicacao=:ano WHERE id=:id');
                $stmt->execute([
                    ':isbn' => $formLivro['isbn'] !== '' ? $formLivro['isbn'] : null,
                    ':titulo' => $formLivro['titulo'],
                    ':autor' => $formLivro['autor'],
                    ':assunto' => $formLivro['assunto'] !== '' ? $formLivro['assunto'] : null,
                    ':editora' => $formLivro['editora'] !== '' ? $formLivro['editora'] : null,
                    ':ano' => $formLivro['ano_publicacao'] !== '' ? (int)$formLivro['ano_publicacao'] : null,
                    ':id' => $id,
                ]);
                setFlash('Livro atualizado com sucesso.', 'ok');
                header('Location: bibliotecario.php?sec=livro_detalhe&id=' . $id);
                exit;
            } catch (Throwable $erro) {
                $msgErroLivro = $erro->getMessage();
                if ($msgErroLivro === 'Livro não encontrado.') { setFlash('Livro não encontrado.'); }
                elseif (strpos($msgErroLivro, 'uk_livro_isbn') !== false) { setFlash('Já existe um livro com este ISBN.'); }
                else { setFlash('Não foi possível atualizar o livro.'); }
            }
        }

    } elseif ($acao === 'livro_excluir') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            setFlash('Livro inválido.');
        } elseif ($demo) {
            $emprestado = false; $tituloAlvo = '';
            foreach ($_SESSION['demo_livros'] as $l) { if ((int)$l['id'] === $id) { $tituloAlvo = (string)$l['titulo']; break; } }
            foreach ($_SESSION['demo_exemplares'] as $ex) { if ($ex['titulo'] === $tituloAlvo && $ex['status'] === 'EMPRESTADO') { $emprestado = true; break; } }
            if ($tituloAlvo === '') { setFlash('Livro não encontrado.'); }
            elseif ($emprestado) { setFlash('Não é possível excluir: há exemplar emprestado deste livro.'); }
            else {
                $_SESSION['demo_livros'] = array_values(array_filter($_SESSION['demo_livros'], fn($l) => (int)$l['id'] !== $id));
                $_SESSION['demo_exemplares'] = array_values(array_filter($_SESSION['demo_exemplares'], fn($ex) => $ex['titulo'] !== $tituloAlvo));
                setFlash('Livro excluído com sucesso.', 'ok');
            }
        } else {
            try {
                $stmtLivro = $pdo->prepare('SELECT COUNT(*) FROM livro WHERE id = :id');
                $stmtLivro->execute([':id' => $id]);
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM exemplar e JOIN emprestimo em ON em.exemplar_id = e.id AND em.status='ATIVO' WHERE e.livro_id = :id");
                $stmt->execute([':id' => $id]);
                $ativosLivro = (int)$stmt->fetchColumn();
                $stmtHist = $pdo->prepare('SELECT COUNT(*) FROM exemplar e JOIN emprestimo em ON em.exemplar_id = e.id WHERE e.livro_id = :id');
                $stmtHist->execute([':id' => $id]);
                if ((int)$stmtLivro->fetchColumn() === 0) {
                    setFlash('Livro não encontrado.');
                } elseif ($ativosLivro > 0) {
                    setFlash('Não é possível excluir: há exemplar emprestado deste livro.');
                } elseif ((int)$stmtHist->fetchColumn() > 0) {
                    setFlash('Não é possível excluir: este livro possui empréstimos registrados.');
                } else {
                    $pdo->beginTransaction();
                    $pdo->prepare('DELETE FROM exemplar WHERE livro_id = :id')->execute([':id' => $id]);
                    $pdo->prepare('DELETE FROM livro WHERE id = :id')->execute([':id' => $id]);
                    $pdo->commit();
                    setFlash('Livro excluído com sucesso.', 'ok');
                }
            } catch (Throwable $erro) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                setFlash('Não foi possível excluir o livro.');
            }
        }
        header('Location: bibliotecario.php?sec=livros');
        exit;

    } elseif ($acao === 'buscar_matricula') {
        $secBrutoBusca = $_GET['sec'] ?? '';
        $sec = in_array($secBrutoBusca, ['emprestimo_novo','emprestimo_editar','emprestimo'], true) ? $secBrutoBusca : 'emprestimo';
        if ($sec === 'emprestimo_editar') { $formEmprestimo['id'] = (int)($_POST['id'] ?? ($_GET['id'] ?? 0)); $formEmprestimo['data_prevista'] = trim((string)($_POST['data_prevista'] ?? '')); $formEmprestimo['status'] = strtoupper(trim((string)($_POST['status'] ?? 'ATIVO'))); }
        $formEmprestimo['matricula'] = trim((string)($_POST['matricula'] ?? ''));
        $formEmprestimo['codigo_barras'] = trim((string)($_POST['codigo_barras'] ?? ''));
        if ($formEmprestimo['matricula'] === '') {
            setFlash('Informe a matrícula do aluno.');
        } elseif ($demo) {
            $alunoEncontrado = buscarAlunoDemo($formEmprestimo['matricula']);
            if ($alunoEncontrado === null) { setFlash('Matrícula não encontrada na API externa (simulação).'); }
            else { setFlash('Aluno localizado: ' . $alunoEncontrado['nome'] . ' (' . $alunoEncontrado['turma'] . ').', 'ok'); }
        } else {
            try {
                $stmt = $pdo->prepare('SELECT matricula, nome, turma, situacao FROM aluno WHERE matricula = :mat LIMIT 1');
                $stmt->execute([':mat' => $formEmprestimo['matricula']]);
                $alunoEncontrado = $stmt->fetch() ?: null;
                if ($alunoEncontrado === null) { setFlash('Matrícula não encontrada no cadastro local. A importação pela API será configurada depois.'); }
                elseif ((string)($alunoEncontrado['situacao'] ?? 'ATIVO') !== 'ATIVO') { setFlash('Aluno localizado no cadastro local: ' . $alunoEncontrado['nome'] . '. Situação inativa: não é possível emprestar.'); }
                else { setFlash('Aluno localizado no cadastro local: ' . $alunoEncontrado['nome'] . '.', 'ok'); }
            } catch (Throwable $erro) {
                setFlash('Não foi possível consultar a matrícula.');
            }
        }
    } elseif ($acao === 'registrar_emprestimo' || $acao === 'emprestimo_criar') {
        $sec = ($acao === 'emprestimo_criar') ? 'emprestimo_novo' : 'emprestimo';
        $formEmprestimo['matricula'] = trim((string)($_POST['matricula'] ?? ''));
        $formEmprestimo['codigo_barras'] = trim((string)($_POST['codigo_barras'] ?? ''));
        if ($formEmprestimo['matricula'] === '' || $formEmprestimo['codigo_barras'] === '') {
            setFlash('Informe a matrícula e o código de barras do exemplar.');
        } elseif ($demo) {
            $aluno = buscarAlunoDemo($formEmprestimo['matricula']);
            $idxEx = acharExemplarDemo($formEmprestimo['codigo_barras']);
            if ($aluno === null) { setFlash('Matrícula não encontrada. Busque a matrícula antes de emprestar.'); }
            elseif ($idxEx === null) { setFlash('Código de barras não encontrado.'); }
            elseif ($_SESSION['demo_exemplares'][$idxEx]['status'] !== 'DISPONIVEL') { setFlash('Este exemplar não está disponível para empréstimo.'); }
            elseif (contarEmprestimosAtivosDemo($formEmprestimo['matricula']) >= 2) { setFlash('Limite de 2 livros por aluno atingido.'); }
            elseif (alunoTemAtrasoDemo($formEmprestimo['matricula'])) { setFlash('Aluno com livro atrasado: novo empréstimo bloqueado.'); }
            else {
                $_SESSION['demo_exemplares'][$idxEx]['status'] = 'EMPRESTADO';
                $novoId = (int)$_SESSION['demo_next_emprestimo_id']++;
                $_SESSION['demo_emprestimos'][] = [
                    'id' => $novoId,
                    'aluno_matricula' => $aluno['matricula'], 'aluno_nome' => $aluno['nome'], 'turma' => $aluno['turma'],
                    'codigo_barras' => $_SESSION['demo_exemplares'][$idxEx]['codigo'], 'titulo' => $_SESSION['demo_exemplares'][$idxEx]['titulo'],
                    'data_emprestimo' => date('Y-m-d'), 'data_prevista' => date('Y-m-d', strtotime('+7 days')), 'status' => 'ATIVO', 'renovacoes' => 0,
                ];
                recalcularDisponibilidadeDemoPorTitulo((string)$_SESSION['demo_exemplares'][$idxEx]['titulo']);
                if ($acao === 'emprestimo_criar') { setFlash('Empréstimo registrado com sucesso.', 'ok'); header('Location: bibliotecario.php?sec=emprestimo_detalhe&id=' . $novoId); exit; }
                $alunoEncontrado = $aluno;
                setFlash('Empréstimo registrado. Prazo de devolução: 7 dias.', 'ok');
                $formEmprestimo['codigo_barras'] = '';
            }
        } else {
            try {
                $pdo->beginTransaction();
                $stmtAluno = $pdo->prepare("SELECT id, matricula, nome, turma, situacao FROM aluno WHERE matricula = :mat AND situacao = 'ATIVO' LIMIT 1");
                $stmtAluno->execute([':mat' => $formEmprestimo['matricula']]);
                $aluno = $stmtAluno->fetch();
                if (!$aluno) { throw new RuntimeException('Matrícula não encontrada ou inativa.'); }
                $stmtEx = $pdo->prepare('SELECT id, status FROM exemplar WHERE codigo_barras = :c LIMIT 1 FOR UPDATE');
                $stmtEx->execute([':c' => $formEmprestimo['codigo_barras']]);
                $ex = $stmtEx->fetch();
                if (!$ex) { throw new RuntimeException('Código de barras não encontrado.'); }
                if ($ex['status'] !== 'DISPONIVEL') { throw new RuntimeException('Este exemplar não está disponível para empréstimo.'); }
                $stmtIns = $pdo->prepare("INSERT INTO emprestimo (exemplar_id, aluno_id, bibliotecario_id, data_emprestimo, status) VALUES (:ex, :aluno, :bib, NOW(), 'ATIVO')");
                $stmtIns->execute([':ex' => (int)$ex['id'], ':aluno' => (int)$aluno['id'], ':bib' => (int)($user['id'] ?? 0)]);
                $novoId = (int)$pdo->lastInsertId();
                $pdo->commit();
                if ($acao === 'emprestimo_criar') { setFlash('Empréstimo registrado com sucesso.', 'ok'); header('Location: bibliotecario.php?sec=emprestimo_detalhe&id=' . $novoId); exit; }
                $alunoEncontrado = $aluno;
                setFlash('Empréstimo registrado com sucesso. Prazo: 7 dias.', 'ok');
                $formEmprestimo['codigo_barras'] = '';
            } catch (Throwable $erro) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                $msg = $erro->getMessage();
                $mensagensConhecidas = ['Limite de 2 livros por aluno atingido.', 'Aluno com livro atrasado: novo emprestimo bloqueado.', 'Matrícula não encontrada ou inativa.', 'Código de barras não encontrado.', 'Este exemplar não está disponível para empréstimo.'];
                if (strpos($msg, 'Limite de 2 livros') !== false) {
                    setFlash('Limite de 2 livros por aluno atingido.');
                } elseif (strpos($msg, 'livro atrasado') !== false && strpos($msg, 'bloqueado') !== false) {
                    setFlash('Aluno com livro atrasado: novo empréstimo bloqueado.');
                } elseif (in_array($msg, $mensagensConhecidas, true)) {
                    setFlash($msg);
                } else {
                    setFlash('Não foi possível registrar o empréstimo.');
                }
            }
        }
    } elseif ($acao === 'emprestimo_atualizar') {
        $sec = 'emprestimo_editar';
        $id = (int)($_POST['id'] ?? 0);
        $formEmprestimo = [
            'id' => $id,
            'matricula' => trim((string)($_POST['matricula'] ?? '')),
            'codigo_barras' => trim((string)($_POST['codigo_barras'] ?? '')),
            'data_prevista' => trim((string)($_POST['data_prevista'] ?? '')),
            'status' => strtoupper(trim((string)($_POST['status'] ?? 'ATIVO'))),
        ];
        if ($id <= 0 || $formEmprestimo['matricula'] === '' || $formEmprestimo['codigo_barras'] === '' || $formEmprestimo['data_prevista'] === '') {
            setFlash('Preencha matrícula, código de barras e data prevista.');
        } elseif (!in_array($formEmprestimo['status'], ['ATIVO','DEVOLVIDO'], true)) {
            setFlash('Status inválido.');
        } elseif (!dataValidaYmd($formEmprestimo['data_prevista'])) {
            setFlash('Data prevista inválida.');
        } elseif ($demo) {
            foreach ($_SESSION['demo_emprestimos'] as $iEmp => $emp) {
                if ((int)$emp['id'] === $id) {
                    $aluno = buscarAlunoDemo($formEmprestimo['matricula']);
                    if ($aluno === null) { setFlash('Matrícula não encontrada.'); break; }
                    $idxExNovo = acharExemplarDemo($formEmprestimo['codigo_barras']);
                    if ($idxExNovo === null) { setFlash('Código de barras não encontrado.'); break; }
                    if ($formEmprestimo['status'] === 'ATIVO') {
                        $ativosOutro = 0; $atrasoOutro = false;
                        foreach ($_SESSION['demo_emprestimos'] as $outro) {
                            if ((int)($outro['id'] ?? 0) === $id || ($outro['aluno_matricula'] ?? '') !== $aluno['matricula'] || ($outro['status'] ?? '') !== 'ATIVO') { continue; }
                            $ativosOutro++;
                            if ((string)($outro['data_prevista'] ?? '') < date('Y-m-d')) { $atrasoOutro = true; }
                        }
                        if ($ativosOutro >= 2) { setFlash('Limite de 2 livros por aluno atingido.'); break; }
                        if ($atrasoOutro) { setFlash('Aluno com livro atrasado: novo empréstimo bloqueado.'); break; }
                    }
                    $oldCodigo = (string)$emp['codigo_barras'];
                    $oldStatus = (string)$emp['status'];
                    $oldTitulo = (string)$emp['titulo'];
                    if ($oldStatus === 'ATIVO') { $idxOld = acharExemplarDemo($oldCodigo); if ($idxOld !== null) { $_SESSION['demo_exemplares'][$idxOld]['status'] = 'DISPONIVEL'; } }
                    if ($formEmprestimo['status'] === 'ATIVO') {
                        if ($_SESSION['demo_exemplares'][$idxExNovo]['status'] !== 'DISPONIVEL' && strcasecmp($_SESSION['demo_exemplares'][$idxExNovo]['codigo'], $oldCodigo) !== 0) {
                            if ($oldStatus === 'ATIVO') { $idxOld = acharExemplarDemo($oldCodigo); if ($idxOld !== null) $_SESSION['demo_exemplares'][$idxOld]['status']='EMPRESTADO'; }
                            setFlash('O exemplar informado não está disponível.'); break;
                        }
                        $_SESSION['demo_exemplares'][$idxExNovo]['status'] = 'EMPRESTADO';
                    }
                    $_SESSION['demo_emprestimos'][$iEmp]['aluno_matricula'] = $aluno['matricula'];
                    $_SESSION['demo_emprestimos'][$iEmp]['aluno_nome'] = $aluno['nome'];
                    $_SESSION['demo_emprestimos'][$iEmp]['turma'] = $aluno['turma'];
                    $_SESSION['demo_emprestimos'][$iEmp]['codigo_barras'] = $_SESSION['demo_exemplares'][$idxExNovo]['codigo'];
                    $_SESSION['demo_emprestimos'][$iEmp]['titulo'] = $_SESSION['demo_exemplares'][$idxExNovo]['titulo'];
                    $_SESSION['demo_emprestimos'][$iEmp]['data_prevista'] = $formEmprestimo['data_prevista'];
                    $_SESSION['demo_emprestimos'][$iEmp]['status'] = $formEmprestimo['status'];
                    recalcularDisponibilidadeDemoPorTitulo($oldTitulo);
                    recalcularDisponibilidadeDemoPorTitulo((string)$_SESSION['demo_exemplares'][$idxExNovo]['titulo']);
                    if ($oldStatus === 'ATIVO' && $formEmprestimo['status'] === 'DEVOLVIDO') { notificarDevolucaoDemo($_SESSION['demo_emprestimos'][$iEmp]); }
                    setFlash('Empréstimo atualizado com sucesso.', 'ok');
                    header('Location: bibliotecario.php?sec=emprestimo_detalhe&id=' . $id);
                    exit;
                }
            }
            if (empty($_SESSION['flash'])) { setFlash('Empréstimo não encontrado.'); }
        } else {
            try {
                $pdo->beginTransaction();
                $stmtEmp = $pdo->prepare('SELECT id, exemplar_id, status FROM emprestimo WHERE id = :id LIMIT 1 FOR UPDATE');
                $stmtEmp->execute([':id' => $id]);
                $empAtual = $stmtEmp->fetch();
                if (!$empAtual) {
                    $pdo->rollBack();
                    setFlash('Empréstimo não encontrado.');
                } else {
                    $stmtAlu = $pdo->prepare("SELECT id FROM aluno WHERE matricula = :mat AND situacao = 'ATIVO' LIMIT 1");
                    $stmtAlu->execute([':mat' => $formEmprestimo['matricula']]);
                    $alunoUpd = $stmtAlu->fetch();
                    $stmtExUpd = $pdo->prepare('SELECT id, status FROM exemplar WHERE codigo_barras = :c LIMIT 1 FOR UPDATE');
                    $stmtExUpd->execute([':c' => $formEmprestimo['codigo_barras']]);
                    $exNovo = $stmtExUpd->fetch();
                    $bloqueioUpd = null;
                    if ($formEmprestimo['status'] === 'ATIVO' && $alunoUpd) {
                        $stmtLimUpd = $pdo->prepare("SELECT COUNT(*) FROM emprestimo WHERE aluno_id = :aid AND status = 'ATIVO' AND id <> :id");
                        $stmtLimUpd->execute([':aid' => (int)$alunoUpd['id'], ':id' => $id]);
                        if ((int)$stmtLimUpd->fetchColumn() >= 2) {
                            $bloqueioUpd = 'Limite de 2 livros por aluno atingido.';
                        } else {
                            $stmtAtrUpd = $pdo->prepare("SELECT COUNT(*) FROM emprestimo WHERE aluno_id = :aid AND status = 'ATIVO' AND id <> :id AND data_devolucao_prevista < CURDATE()");
                            $stmtAtrUpd->execute([':aid' => (int)$alunoUpd['id'], ':id' => $id]);
                            if ((int)$stmtAtrUpd->fetchColumn() > 0) { $bloqueioUpd = 'Aluno com livro atrasado: novo empréstimo bloqueado.'; }
                        }
                    }
                    if (!$alunoUpd) {
                        $pdo->rollBack();
                        setFlash('Matrícula não encontrada ou inativa.');
                    } elseif (!$exNovo) {
                        $pdo->rollBack();
                        setFlash('Código de barras não encontrado.');
                    } elseif ($bloqueioUpd !== null) {
                        $pdo->rollBack();
                        setFlash($bloqueioUpd);
                    } elseif ($exNovo['status'] !== 'DISPONIVEL' && (int)$exNovo['id'] !== (int)$empAtual['exemplar_id']) {
                        $pdo->rollBack();
                        setFlash('O exemplar informado não está disponível.');
                    } else {
                        $exprReal = $formEmprestimo['status'] === 'DEVOLVIDO'
                            ? 'data_devolucao_real = COALESCE(data_devolucao_real, NOW())'
                            : 'data_devolucao_real = NULL';
                        $stmtUpd = $pdo->prepare("UPDATE emprestimo SET aluno_id = :aluno, exemplar_id = :ex, data_devolucao_prevista = :prev, status = :st, {$exprReal} WHERE id = :id");
                        $stmtUpd->execute([':aluno' => (int)$alunoUpd['id'], ':ex' => (int)$exNovo['id'], ':prev' => $formEmprestimo['data_prevista'], ':st' => $formEmprestimo['status'], ':id' => $id]);
                        $exAntigoId = (int)$empAtual['exemplar_id'];
                        $exNovoId = (int)$exNovo['id'];
                        if ($exAntigoId !== $exNovoId && (string)$empAtual['status'] === 'ATIVO') {
                            $pdo->prepare("UPDATE exemplar SET status = 'DISPONIVEL' WHERE id = :id")->execute([':id' => $exAntigoId]);
                        }
                        if ($formEmprestimo['status'] === 'ATIVO') {
                            $pdo->prepare("UPDATE exemplar SET status = 'EMPRESTADO' WHERE id = :id")->execute([':id' => $exNovoId]);
                        } elseif ($exAntigoId === $exNovoId && (string)$empAtual['status'] === 'ATIVO') {
                            $pdo->prepare("UPDATE exemplar SET status = 'DISPONIVEL' WHERE id = :id")->execute([':id' => $exNovoId]);
                        }
                        $pdo->commit();
                        if ((string)$empAtual['status'] === 'ATIVO' && $formEmprestimo['status'] === 'DEVOLVIDO') { notificarDevolucaoDb($pdo, $id); }
                        setFlash('Empréstimo atualizado com sucesso.', 'ok');
                        header('Location: bibliotecario.php?sec=emprestimo_detalhe&id=' . $id);
                        exit;
                    }
                }
            } catch (Throwable $erro) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                setFlash('Não foi possível atualizar o empréstimo.');
            }
        }
    } elseif ($acao === 'emprestimo_excluir') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { setFlash('Empréstimo inválido.'); }
        elseif ($demo) {
            $achou = null;
            foreach ($_SESSION['demo_emprestimos'] as $emp) { if ((int)$emp['id'] === $id) { $achou = $emp; break; } }
            if ($achou === null) { setFlash('Empréstimo não encontrado.'); }
            else {
                if ((string)$achou['status'] === 'ATIVO') {
                    $idxEx = acharExemplarDemo((string)$achou['codigo_barras']);
                    if ($idxEx !== null) { $_SESSION['demo_exemplares'][$idxEx]['status'] = 'DISPONIVEL'; recalcularDisponibilidadeDemoPorTitulo((string)$_SESSION['demo_exemplares'][$idxEx]['titulo']); }
                }
                $_SESSION['demo_emprestimos'] = array_values(array_filter($_SESSION['demo_emprestimos'], fn($e) => (int)$e['id'] !== $id));
                setFlash('Empréstimo excluído com sucesso.', 'ok');
            }
        } else {
            try {
                $stmt = $pdo->prepare("SELECT em.id, em.status, em.exemplar_id FROM emprestimo em WHERE em.id = :id LIMIT 1");
                $stmt->execute([':id' => $id]);
                $emp = $stmt->fetch();
                $stmtRef = $pdo->prepare('SELECT ((SELECT COUNT(*) FROM renovacao WHERE emprestimo_id = :id) + (SELECT COUNT(*) FROM notificacao WHERE emprestimo_id = :id2))');
                $stmtRef->execute([':id' => $id, ':id2' => $id]);
                if (!$emp) { setFlash('Empréstimo não encontrado.'); }
                elseif ((int)$stmtRef->fetchColumn() > 0) { setFlash('Não é possível excluir: este empréstimo possui renovações ou notificações registradas.'); }
                else {
                    $pdo->beginTransaction();
                    if ((string)$emp['status'] === 'ATIVO') {
                        $pdo->prepare("UPDATE exemplar SET status='DISPONIVEL' WHERE id=:id")->execute([':id' => (int)$emp['exemplar_id']]);
                    }
                    $pdo->prepare('DELETE FROM emprestimo WHERE id=:id')->execute([':id' => $id]);
                    $pdo->commit();
                    setFlash('Empréstimo excluído com sucesso.', 'ok');
                }
            } catch (Throwable $erro) {
                if ($pdo && $pdo->inTransaction()) { $pdo->rollBack(); }
                setFlash('Não foi possível excluir o empréstimo.');
            }
        }
        header('Location: bibliotecario.php?sec=emprestimos');
        exit;

    } elseif ($acao === 'registrar_devolucao') {
        $sec = 'devolucao';
        $formDevolucao['codigo_barras'] = trim((string)($_POST['codigo_barras'] ?? ''));
        if ($formDevolucao['codigo_barras'] === '') {
            setFlash('Informe o código de barras do exemplar.');
        } elseif ($demo) {
            $idxEx = acharExemplarDemo($formDevolucao['codigo_barras']);
            if ($idxEx === null) { setFlash('Código de barras não encontrado.'); }
            else {
                $achou = false;
                foreach ($_SESSION['demo_emprestimos'] as $i => $emp) {
                    if (strcasecmp($emp['codigo_barras'], $formDevolucao['codigo_barras']) === 0 && $emp['status'] === 'ATIVO') {
                        $_SESSION['demo_emprestimos'][$i]['status'] = 'DEVOLVIDO';
                        $_SESSION['demo_exemplares'][$idxEx]['status'] = 'DISPONIVEL';
                        notificarDevolucaoDemo($emp);
                        $achou = true;
                        setFlash('Devolução registrada para "' . $emp['titulo'] . '" (' . $emp['aluno_nome'] . ').', 'ok');
                        $formDevolucao['codigo_barras'] = '';
                        break;
                    }
                }
                if (!$achou) { setFlash('Não há empréstimo ativo para este exemplar.'); }
            }
        } else {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("SELECT em.id FROM emprestimo em JOIN exemplar ex ON ex.id = em.exemplar_id WHERE ex.codigo_barras = :c AND em.status = 'ATIVO' LIMIT 1 FOR UPDATE");
                $stmt->execute([':c' => $formDevolucao['codigo_barras']]);
                $emp = $stmt->fetch();
                if (!$emp) { throw new RuntimeException('Não há empréstimo ativo para este exemplar.'); }
                $stmtUp = $pdo->prepare("UPDATE emprestimo SET status = 'DEVOLVIDO', data_devolucao_real = NOW() WHERE id = :id");
                $stmtUp->execute([':id' => (int)$emp['id']]);
                $pdo->commit();
                notificarDevolucaoDb($pdo, (int)$emp['id']);
                setFlash('Devolução registrada com sucesso.', 'ok');
                $formDevolucao['codigo_barras'] = '';
            } catch (Throwable $erro) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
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
$totalEmprestimos = 0;
$totalDevolvidos = 0;
$totalAtrasados = 0;
$totalTitulos = 0;
$maisEmprestados = [];
$atrasadosPorTurma = [];
$movimentacaoMes = [];

if ($demo) {
    foreach ($_SESSION['demo_emprestimos'] as $emp) {
        if ($emp['status'] === 'ATIVO') {
            $totalEmprestimos++;
            $emprestimosAtivos[] = $emp;
            if ($emp['data_prevista'] < date('Y-m-d')) { $atrasados[] = $emp; }
        } else {
            $totalDevolvidos++;
        }
    }
    $totalAtrasados = count($atrasados);
    $totalTitulos = count($_SESSION['demo_livros']);
    $acervoResumo = $_SESSION['demo_livros'];
    // CRUD empréstimos (demo)
    $emprestimosCrud = $_SESSION['demo_emprestimos'];
    usort($emprestimosCrud, function($a,$b){ return strcmp((string)($b['data_emprestimo'] ?? ''),(string)($a['data_emprestimo'] ?? '')) ?: ((int)($b['id']??0) <=> (int)($a['id']??0)); });
    $idEmp = (int)($_GET['id'] ?? 0);
    if ($sec === 'emprestimo_detalhe' || $sec === 'emprestimo_editar') {
        $emprestimoDetalhe = $idEmp > 0 ? demoEmprestimoPorId($idEmp) : null;
        if ($emprestimoDetalhe === null && $sec === 'emprestimo_detalhe') { setFlash('Empréstimo não encontrado.'); $sec = 'emprestimos'; }
        if ($sec === 'emprestimo_editar') {
            if ($emprestimoDetalhe === null) { setFlash('Empréstimo não encontrado.'); $sec = 'emprestimos'; }
            else { $formEmprestimo = ['id'=>(int)$emprestimoDetalhe['id'],'matricula'=>(string)$emprestimoDetalhe['aluno_matricula'],'codigo_barras'=>(string)$emprestimoDetalhe['codigo_barras'],'data_prevista'=>(string)$emprestimoDetalhe['data_prevista'],'status'=>(string)$emprestimoDetalhe['status']]; $alunoEncontrado = buscarAlunoDemo((string)$emprestimoDetalhe['aluno_matricula']); }
        }
    }

    $contagem = [];
    foreach ($_SESSION['demo_emprestimos'] as $emp) { $contagem[$emp['titulo']] = ($contagem[$emp['titulo']] ?? 0) + 1; }
    arsort($contagem);
    foreach ($contagem as $titulo => $qtd) { $maisEmprestados[] = ['titulo' => $titulo, 'total' => $qtd]; }

    $turmas = [];
    foreach ($atrasados as $emp) { $t = $emp['turma'] ?: 'Sem turma'; $turmas[$t] = ($turmas[$t] ?? 0) + 1; }
    foreach ($turmas as $turma => $qtd) { $atrasadosPorTurma[] = ['turma' => $turma, 'total' => $qtd]; }

    $mes = date('Y-m');
    $movimentacaoMes[] = ['mes' => $mes, 'emprestimos' => count($_SESSION['demo_emprestimos']), 'devolucoes' => $totalDevolvidos, 'renovacoes' => 0];

    // CRUD livros (demo)
    $livrosCrud = $_SESSION['demo_livros'];
    $idLivro = (int)($_GET['id'] ?? 0);
    if ($sec === 'livro_detalhe' || $sec === 'livro_editar') {
        $livroDetalhe = $idLivro > 0 ? demoLivroPorId($idLivro) : null;
        if ($livroDetalhe === null && $sec === 'livro_detalhe') { setFlash('Livro não encontrado.'); $sec = 'livros'; }
        if ($sec === 'livro_editar') {
            if ($livroDetalhe === null) { setFlash('Livro não encontrado.'); $sec = 'livros'; }
            else { $formLivro = ['id' => (int)$livroDetalhe['id'], 'titulo' => (string)$livroDetalhe['titulo'], 'autor' => (string)$livroDetalhe['autor'], 'assunto' => (string)($livroDetalhe['assunto'] ?? ''), 'isbn' => (string)($livroDetalhe['isbn'] ?? ''), 'editora' => (string)($livroDetalhe['editora'] ?? ''), 'ano_publicacao' => (string)($livroDetalhe['ano_publicacao'] ?? ''), 'quantidade' => '0']; }
        }
    }
} else {
    try {
        $stmt = $pdo->query("SELECT em.id, a.matricula AS aluno_matricula, a.nome AS aluno_nome, a.turma, ex.codigo_barras, l.titulo, em.data_devolucao_prevista AS data_prevista, em.status FROM emprestimo em JOIN aluno a ON a.id = em.aluno_id JOIN exemplar ex ON ex.id = em.exemplar_id JOIN livro l ON l.id = ex.livro_id WHERE em.status = 'ATIVO' ORDER BY em.data_devolucao_prevista ASC, a.nome ASC LIMIT 100");
        $emprestimosAtivos = $stmt->fetchAll();
        foreach ($emprestimosAtivos as $emp) { if ((string)$emp['data_prevista'] < date('Y-m-d')) { $atrasados[] = $emp; } }
        $acervoResumo = $pdo->query("SELECT l.id, l.titulo, l.autor, l.assunto, l.isbn, l.editora, l.ano_publicacao, COUNT(e.id) AS total, COALESCE(SUM(e.status = 'DISPONIVEL'), 0) AS disponiveis FROM livro l LEFT JOIN exemplar e ON e.livro_id = l.id GROUP BY l.id, l.titulo, l.autor, l.assunto, l.isbn, l.editora, l.ano_publicacao ORDER BY l.titulo ASC LIMIT 200")->fetchAll();
        $totalEmprestimos = (int)$pdo->query("SELECT COUNT(*) FROM emprestimo WHERE status = 'ATIVO'")->fetchColumn();
        $totalDevolvidos = (int)$pdo->query("SELECT COUNT(*) FROM emprestimo WHERE status = 'DEVOLVIDO'")->fetchColumn();
        $totalAtrasados = (int)$pdo->query("SELECT COUNT(*) FROM emprestimo WHERE status = 'ATIVO' AND data_devolucao_prevista < CURDATE()")->fetchColumn();
        $totalTitulos = (int)$pdo->query("SELECT COUNT(*) FROM livro")->fetchColumn();
        $maisEmprestados = $pdo->query("SELECT l.titulo, COUNT(em.id) AS total FROM emprestimo em JOIN exemplar ex ON ex.id = em.exemplar_id JOIN livro l ON l.id = ex.livro_id GROUP BY l.id, l.titulo ORDER BY total DESC, l.titulo ASC LIMIT 10")->fetchAll();
        $atrasadosPorTurma = $pdo->query("SELECT COALESCE(a.turma, 'Sem turma') AS turma, COUNT(*) AS total FROM emprestimo em JOIN aluno a ON a.id = em.aluno_id WHERE em.status = 'ATIVO' AND em.data_devolucao_prevista < CURDATE() GROUP BY a.turma ORDER BY total DESC")->fetchAll();
        $movimentacaoMes = $pdo->query("SELECT mes, SUM(emprestimos) AS emprestimos, SUM(devolucoes) AS devolucoes, 0 AS renovacoes FROM (SELECT DATE_FORMAT(data_emprestimo, '%Y-%m') AS mes, COUNT(*) AS emprestimos, 0 AS devolucoes FROM emprestimo GROUP BY DATE_FORMAT(data_emprestimo, '%Y-%m') UNION ALL SELECT DATE_FORMAT(data_devolucao_real, '%Y-%m') AS mes, 0 AS emprestimos, COUNT(*) AS devolucoes FROM emprestimo WHERE data_devolucao_real IS NOT NULL GROUP BY DATE_FORMAT(data_devolucao_real, '%Y-%m')) AS mov GROUP BY mes ORDER BY mes DESC LIMIT 6")->fetchAll();

        // CRUD empréstimos (db)
        $emprestimosCrud = $pdo->query("SELECT em.id, a.matricula AS aluno_matricula, a.nome AS aluno_nome, a.turma, ex.codigo_barras, l.titulo, em.data_emprestimo, em.data_devolucao_prevista AS data_prevista, em.data_devolucao_real, em.status FROM emprestimo em JOIN aluno a ON a.id = em.aluno_id JOIN exemplar ex ON ex.id = em.exemplar_id JOIN livro l ON l.id = ex.livro_id ORDER BY em.data_emprestimo DESC, em.id DESC LIMIT 200")->fetchAll();
        $idEmp = (int)($_GET['id'] ?? 0);
        if ($sec === 'emprestimo_detalhe' || $sec === 'emprestimo_editar') {
            if ($idEmp > 0) {
                $stmtE = $pdo->prepare("SELECT em.id, a.matricula AS aluno_matricula, a.nome AS aluno_nome, a.turma, ex.codigo_barras, l.titulo, em.data_emprestimo, em.data_devolucao_prevista AS data_prevista, em.data_devolucao_real, em.status FROM emprestimo em JOIN aluno a ON a.id = em.aluno_id JOIN exemplar ex ON ex.id = em.exemplar_id JOIN livro l ON l.id = ex.livro_id WHERE em.id = :id LIMIT 1");
                $stmtE->execute([':id' => $idEmp]);
                $emprestimoDetalhe = $stmtE->fetch() ?: null;
            }
            if ($emprestimoDetalhe === null && $sec === 'emprestimo_detalhe') { setFlash('Empréstimo não encontrado.'); $sec = 'emprestimos'; }
            if ($sec === 'emprestimo_editar') {
                if ($emprestimoDetalhe === null) { setFlash('Empréstimo não encontrado.'); $sec = 'emprestimos'; }
                else { $formEmprestimo = ['id'=>(int)$emprestimoDetalhe['id'],'matricula'=>(string)$emprestimoDetalhe['aluno_matricula'],'codigo_barras'=>(string)$emprestimoDetalhe['codigo_barras'],'data_prevista'=>(string)$emprestimoDetalhe['data_prevista'],'status'=>(string)$emprestimoDetalhe['status']]; }
            }
        }

        // CRUD livros (db)
        $livrosCrud = $acervoResumo;
        $idLivro = (int)($_GET['id'] ?? 0);
        if ($sec === 'livro_detalhe' || $sec === 'livro_editar') {
            if ($idLivro > 0) {
                $stmtL = $pdo->prepare("SELECT l.*, COUNT(e.id) AS total, COALESCE(SUM(e.status='DISPONIVEL'),0) AS disponiveis FROM livro l LEFT JOIN exemplar e ON e.livro_id = l.id WHERE l.id = :id GROUP BY l.id");
                $stmtL->execute([':id' => $idLivro]);
                $livroDetalhe = $stmtL->fetch() ?: null;
            }
            if ($livroDetalhe === null && $sec === 'livro_detalhe') { setFlash('Livro não encontrado.'); $sec = 'livros'; }
            if ($sec === 'livro_editar') {
                if ($livroDetalhe === null) { setFlash('Livro não encontrado.'); $sec = 'livros'; }
                else { $formLivro = ['id' => (int)$livroDetalhe['id'], 'titulo' => (string)$livroDetalhe['titulo'], 'autor' => (string)$livroDetalhe['autor'], 'assunto' => (string)($livroDetalhe['assunto'] ?? ''), 'isbn' => (string)($livroDetalhe['isbn'] ?? ''), 'editora' => (string)($livroDetalhe['editora'] ?? ''), 'ano_publicacao' => (string)($livroDetalhe['ano_publicacao'] ?? ''), 'quantidade' => '0']; }
            }
        }
    } catch (Throwable $erro) {
        // mantém vazios
    }
}

$csrf = (string)$_SESSION['csrf'];
$flashHtml = flashHtml();
$nomeUsuario = (string)($user['nome'] ?? 'Bibliotecário');
