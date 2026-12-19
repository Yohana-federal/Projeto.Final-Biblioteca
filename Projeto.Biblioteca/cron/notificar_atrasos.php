<?php
declare(strict_types=1);

/**
 * cron/notificar_atrasos.php
 *
 * Rotina diária de notificação de atrasos (M15/M20).
 * - 1º aviso quando o empréstimo está atrasado.
 * - Reforços a cada 21 dias até a devolução.
 * - Canal: e-mail + registro no painel (tabela notificacao).
 *
 * Execução manual (XAMPP):
 *   C:\xampp\php\php.exe C:\xampp\htdocs\Projeto.Biblioteca\cron\notificar_atrasos.php
 *
 * Agendador do Windows (diário): aponte para o php.exe com este arquivo como argumento.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

date_default_timezone_set('America/Sao_Paulo');

const DB_HOST = '127.0.0.1';
const DB_NAME = 'biblioteca_escolar';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

function db(): PDO
{
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

function enviarEmail(string $destinatario, string $assunto, string $mensagem): bool
{
    // MVP: usa mail() do PHP. Configure SMTP no php.ini/sendmail do XAMPP para envio real.
    // Retorna false quando o envio não é possível; o registro fica sem enviado_em para nova tentativa.
    $headers = "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "From: biblioteca@escola.local\r\n";
    return @mail($destinatario, $assunto, $mensagem, $headers);
}

$pdo = db();
$hoje = (new DateTimeImmutable('today'))->format('Y-m-d');
$agora = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

echo "[{$agora}] Iniciando verificação de atrasos...\n";

// Seleciona empréstimos ATIVOS e atrasados cujo aluno tem um usuário com e-mail.
$sql = "
    SELECT
        e.id AS emprestimo_id,
        e.data_devolucao_prevista,
        a.nome AS aluno_nome,
        l.titulo AS livro_titulo,
        u.id AS usuario_id,
        u.email AS destinatario,
        COALESCE(MAX(n.reforco_num), 0) AS ultimo_reforco,
        MAX(n.proximo_envio_em) AS ultimo_proximo
    FROM emprestimo e
    JOIN aluno a ON a.id = e.aluno_id
    JOIN exemplar ex ON ex.id = e.exemplar_id
    JOIN livro l ON l.id = ex.livro_id
    JOIN usuario u ON u.id = (SELECT MIN(u2.id) FROM usuario u2 WHERE u2.aluno_id = a.id AND u2.ativo = 1)
    LEFT JOIN notificacao n ON n.emprestimo_id = e.id
    WHERE e.status = 'ATIVO'
      AND e.data_devolucao_prevista < :hoje
    GROUP BY e.id, e.data_devolucao_prevista, a.nome, l.titulo, u.id, u.email
";
$stmt = $pdo->prepare($sql);
$stmt->execute([':hoje' => $hoje]);
$atrasados = $stmt->fetchAll();

$criados = 0;
$enviados = 0;
$ignorados = 0;

foreach ($atrasados as $row) {
    $emprestimoId = (int)$row['emprestimo_id'];
    $ultimoReforco = (int)$row['ultimo_reforco'];
    $ultimoProximo = $row['ultimo_proximo'] ? (string)$row['ultimo_proximo'] : null;

    // Decide se deve criar aviso: 1º aviso (sem nenhum) OU passou a data do próximo reforço.
    $deveCriar = false;
    $novoReforco = 1;
    if ($ultimoReforco === 0) {
        $deveCriar = true;
        $novoReforco = 1;
    } elseif ($ultimoProximo !== null && $ultimoProximo <= $hoje) {
        $deveCriar = true;
        $novoReforco = $ultimoReforco + 1;
    }

    if (!$deveCriar) {
        $ignorados++;
        continue;
    }

    $mensagem = sprintf(
        'Olá, %s. O livro "%s" está com devolução atrasada (prevista para %s). Por favor, devolva o exemplar na biblioteca para regularizar sua situação.',
        (string)$row['aluno_nome'],
        (string)$row['livro_titulo'],
        date('d/m/Y', strtotime((string)$row['data_devolucao_prevista']))
    );
    if ($novoReforco > 1) {
        $mensagem .= ' Este é um lembrete de reforço.';
    }

    $destinatario = (string)$row['destinatario'];
    $proximo = (new DateTimeImmutable($hoje))->modify('+21 days')->format('Y-m-d');

    // Registra a notificação (painel). Unicidade por (emprestimo_id, reforco_num).
    $ins = $pdo->prepare(
        'INSERT INTO notificacao (emprestimo_id, usuario_id, reforco_num, destinatario, mensagem, criado_em, enviado_em, proximo_envio_em)
         VALUES (:eid, :uid, :ref, :dest, :msg, :criado, NULL, :prox)
         ON DUPLICATE KEY UPDATE mensagem = VALUES(mensagem)'
    );
    $ins->execute([
        ':eid' => $emprestimoId,
        ':uid' => (int)$row['usuario_id'],
        ':ref' => $novoReforco,
        ':dest' => $destinatario,
        ':msg' => $mensagem,
        ':criado' => $agora,
        ':prox' => $proximo,
    ]);
    $criados++;

    // Tenta enviar e-mail. Se ok, marca enviado_em.
    $assunto = $novoReforco === 1 ? 'Aviso de atraso - Biblioteca Escolar' : 'Lembrete de atraso - Biblioteca Escolar';
    if ($destinatario !== '' && enviarEmail($destinatario, $assunto, $mensagem)) {
        $upd = $pdo->prepare('UPDATE notificacao SET enviado_em = :enviado WHERE emprestimo_id = :eid AND reforco_num = :ref');
        $upd->execute([':enviado' => $agora, ':eid' => $emprestimoId, ':ref' => $novoReforco]);
        $enviados++;
        echo "  [OK] Empréstimo #{$emprestimoId} reforço {$novoReforco} enviado para {$destinatario}\n";
    } else {
        echo "  [PENDENTE] Empréstimo #{$emprestimoId} reforço {$novoReforco} registrado (e-mail não enviado/configurado)\n";
    }
}

echo "[{$agora}] Concluído. Atrasados: " . count($atrasados) . " | criados: {$criados} | e-mails enviados: {$enviados} | ignorados: {$ignorados}\n";
