<?php
declare(strict_types=1);

/**
 * app.php — toda a lógica PHP do MVP Fase 1.
 * Não gera HTML. Apenas prepara variáveis para view.php.
 */

if (!defined('BIBLIOTECA_BOOT')) {
    http_response_code(403);
    exit;
}

session_start();
date_default_timezone_set('America/Sao_Paulo');

/* ============================================================
 * CONFIG — edite aqui quando criar o banco (database/schema.sql)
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

/**
 * Tenta conectar no MySQL. Se não der, entra em MODO DEMO.
 */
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
    $permitidos = [
        'titulo'  => 'titulo',
        'autor'   => 'autor',
        'assunto' => 'assunto',
        'isbn'    => 'isbn',
    ];

    return $permitidos[$campo] ?? 'titulo';
}

function buscarLivros(PDO $pdo, string $campo, string $q): array
{
    $sql = "
        SELECT l.id, l.isbn, l.titulo, l.autor, l.assunto,
               COUNT(e.id) AS total,
               COALESCE(SUM(e.status = 'DISPONIVEL'), 0) AS disponiveis
        FROM livro l
        LEFT JOIN exemplar e ON e.livro_id = l.id
    ";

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
        return mb_strpos(mb_strtolower((string)$livro[$campo], 'UTF-8'), $q) !== false;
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

/* ============================================================
 * DADOS DE DEMONSTRAÇÃO (até o schema.sql ser criado)
 * ============================================================ */
$senhaDemo = password_hash('123456', PASSWORD_DEFAULT);

$demoUsuarios = [
    ['email' => 'aluno@escola.test', 'senha_hash' => $senhaDemo, 'nome' => 'Ana Souza', 'perfil' => 'ALUNO'],
    ['email' => 'biblioteca@escola.test', 'senha_hash' => $senhaDemo, 'nome' => 'Bibliotecária', 'perfil' => 'BIBLIOTECARIO'],
];

$demoLivros = [
    ['id' => 1, 'isbn' => '9788535914849', 'titulo' => 'Dom Casmurro', 'autor' => 'Machado de Assis', 'assunto' => 'Literatura', 'total' => 3, 'disponiveis' => 2],
    ['id' => 2, 'isbn' => '9788535902778', 'titulo' => 'Memorial do Convento', 'autor' => 'José Saramago', 'assunto' => 'Literatura', 'total' => 2, 'disponiveis' => 0],
    ['id' => 3, 'isbn' => '9788500011748', 'titulo' => 'O Pequeno Príncipe', 'autor' => 'Antoine de Saint-Exupéry', 'assunto' => 'Infantil', 'total' => 4, 'disponiveis' => 3],
    ['id' => 4, 'isbn' => '9788566250252', 'titulo' => 'Matemática – Ensino Médio', 'autor' => 'Equipe Pedagógica', 'assunto' => 'Matemática', 'total' => 5, 'disponiveis' => 4],
    ['id' => 5, 'isbn' => '9788535914840', 'titulo' => 'Capitães da Areia', 'autor' => 'Jorge Amado', 'assunto' => 'Literatura', 'total' => 2, 'disponiveis' => 1],
    ['id' => 6, 'isbn' => '9788584390502', 'titulo' => 'História do Brasil', 'autor' => 'Maria Rothenberg', 'assunto' => 'História', 'total' => 3, 'disponiveis' => 3],
];
/* ============================================================ */

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$pdo = conectar();
$demo = ($pdo === null);

$route = (string)($_GET['route'] ?? 'login');
if (!in_array($route, ['login', 'catalogo'], true)) {
    $route = 'login';
}

/* ============================================================
 * AÇÕES POST (login / logout)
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
                $_SESSION['user'] = [
                    'nome'   => $usuario['nome'],
                    'perfil' => $usuario['perfil'],
                    'demo'   => true,
                ];

                $destino = $usuario['perfil'] === 'BIBLIOTECARIO'
                    ? 'bibliotecario.php'
                    : 'index.php?route=catalogo';
                header('Location: ' . $destino);
                exit;
            }

            setFlash('E-mail ou senha incorretos.');
        } else {
            try {
                $stmt = $pdo->prepare(
                    'SELECT id, nome, senha_hash, perfil, aluno_id
                     FROM usuario
                     WHERE email = :email AND ativo = 1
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
                    $_SESSION['user'] = [
                        'id'       => (int)$usuario['id'],
                        'nome'     => (string)$usuario['nome'],
                        'perfil'   => (string)$usuario['perfil'],
                        'aluno_id' => $usuario['aluno_id'] === null ? null : (int)$usuario['aluno_id'],
                        'demo'     => false,
                    ];

                    $destino = $usuario['perfil'] === 'BIBLIOTECARIO'
                        ? 'bibliotecario.php'
                        : 'index.php?route=catalogo';
                    header('Location: ' . $destino);
                    exit;
                }
            } catch (Throwable $erro) {
                setFlash('Não foi possível entrar. Tente novamente em instantes.');
            }
        }
    } elseif ($acao === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php?route=login');
        exit;
    }
}

/* ============================================================
 * CONTROLE DE ACESSO
 * ============================================================ */
if ($route === 'catalogo' && empty($_SESSION['user'])) {
    header('Location: index.php?route=login');
    exit;
}

$campo = campoValido((string)($_GET['campo'] ?? 'titulo'));
$q = trim((string)($_GET['q'] ?? ''));
$rows = [];

if ($route === 'catalogo') {
    try {
        if ($demo) {
            $rows = buscarLivrosDemo($demoLivros, $campo, $q);
        } else {
            $rows = buscarLivros($pdo, $campo, $q);
        }
    } catch (Throwable $erro) {
        $rows = [];
        setFlash('Não foi possível consultar o catálogo.');
    }

    if (!empty($_GET['ajax'])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'html' => renderRows($rows),
            'demo' => $demo,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

/* Variáveis consumidas por view.php */
$user = $_SESSION['user'] ?? null;
$csrf = (string)$_SESSION['csrf'];
$rowsHtml = renderRows($rows);
$flashHtml = flashHtml();
