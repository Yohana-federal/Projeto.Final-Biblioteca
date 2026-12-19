-- =============================================================
-- Modelo de Dados - Biblioteca Escolar (v1)
-- ✅ Confirmado: regras afirmadas pelo usuario
-- 🧪 H1-H5: hipoteses em aberto
-- 🧪 M1-M19: hipoteses de modelagem (nao conflitam com H5/H6/H7 confirmadas)
-- ✅ M16/M20: notificacao por e-mail + painel, reforcos a cada 21 dias ate devolver
-- SGBD assumido: MySQL/MariaDB via XAMPP (M3/M14)
-- =============================================================

CREATE DATABASE IF NOT EXISTS biblioteca_escolar
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE biblioteca_escolar;

-- -------------------------------------------------------------
-- ✅ Matricula vem de sistema externo independente, puxada por API
-- 🧪 H2: espelho local, somente leitura em relacao ao sistema externo
-- 🧪 H3: turma/curso que o aluno esta vem da API
-- -------------------------------------------------------------
CREATE TABLE aluno (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  matricula VARCHAR(40) NOT NULL,
  nome VARCHAR(120) NOT NULL,
  turma VARCHAR(40) NULL,
  situacao ENUM('ATIVO', 'INATIVO') NOT NULL DEFAULT 'ATIVO',
  origem VARCHAR(80) NOT NULL DEFAULT 'SISTEMA_EXTERNO',
  sincronizado_em DATETIME NULL,
  UNIQUE KEY uk_aluno_matricula (matricula),
  KEY idx_aluno_turma (turma)
) ENGINE=InnoDB;

CREATE TABLE importacao_matricula (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  origem VARCHAR(120) NOT NULL,
  executado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  registros_inseridos INT UNSIGNED NOT NULL DEFAULT 0,
  registros_atualizados INT UNSIGNED NOT NULL DEFAULT 0,
  registros_erro INT UNSIGNED NOT NULL DEFAULT 0,
  observacao VARCHAR(255) NULL
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- ✅ Login por senha no MVP (Google adiado)
-- -------------------------------------------------------------
CREATE TABLE usuario (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  google_sub VARCHAR(255) NULL,
  senha_hash VARCHAR(255) NULL,
  perfil ENUM('ALUNO', 'BIBLIOTECARIO') NOT NULL,
  aluno_id INT UNSIGNED NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ultimo_login_em DATETIME NULL,
  UNIQUE KEY uk_usuario_email (email),
  UNIQUE KEY uk_usuario_google_sub (google_sub),
  KEY idx_usuario_aluno (aluno_id),
  CONSTRAINT chk_usuario_login CHECK (google_sub IS NOT NULL OR senha_hash IS NOT NULL),
  CONSTRAINT fk_usuario_aluno FOREIGN KEY (aluno_id)
    REFERENCES aluno(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- ✅ Catalogo: titulo, autor, assunto, ISBN. Sem capa/localizacao
-- 🧪 M2: ISBN unico por titulo no catalogo
-- -------------------------------------------------------------
CREATE TABLE livro (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  isbn VARCHAR(20) NULL,
  titulo VARCHAR(200) NOT NULL,
  autor VARCHAR(150) NOT NULL,
  assunto VARCHAR(150) NULL,
  editora VARCHAR(120) NULL,
  ano_publicacao SMALLINT UNSIGNED NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  criado_por_usuario_id INT UNSIGNED NOT NULL,
  UNIQUE KEY uk_livro_isbn (isbn),
  FULLTEXT KEY ft_livro_busca (titulo, autor, assunto, isbn),
  CONSTRAINT fk_livro_usuario FOREIGN KEY (criado_por_usuario_id)
    REFERENCES usuario(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- ✅ Codigo de barras gerado pelo sistema no cadastro manual
-- 🧪 H1: varios exemplares por titulo, codigo de barras unico por copia
-- 🧪 M11: formato do codigo gerado (sequencial interno ou EAN-13)
-- -------------------------------------------------------------
CREATE TABLE exemplar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  livro_id INT UNSIGNED NOT NULL,
  codigo_barras VARCHAR(64) NOT NULL,
  status ENUM('DISPONIVEL', 'EMPRESTADO') NOT NULL DEFAULT 'DISPONIVEL',
  registrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  registrado_por_usuario_id INT UNSIGNED NOT NULL,
  UNIQUE KEY uk_exemplar_codigo_barras (codigo_barras),
  KEY idx_exemplar_livro_status (livro_id, status),
  CONSTRAINT fk_exemplar_livro FOREIGN KEY (livro_id)
    REFERENCES livro(id) ON DELETE RESTRICT,
  CONSTRAINT fk_exemplar_usuario FOREIGN KEY (registrado_por_usuario_id)
    REFERENCES usuario(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- ✅ Emprestimo: 2 livros/aluno, 7 dias, bloqueio se atrasado
-- Coluna gerada impede 2 emprestimos ATIVOS do mesmo exemplar.
-- -------------------------------------------------------------
CREATE TABLE emprestimo (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exemplar_id INT UNSIGNED NOT NULL,
  aluno_id INT UNSIGNED NOT NULL,
  bibliotecario_id INT UNSIGNED NOT NULL,
  data_emprestimo DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  data_devolucao_prevista DATE NULL,
  data_devolucao_real DATETIME NULL,
  status ENUM('ATIVO', 'DEVOLVIDO') NOT NULL DEFAULT 'ATIVO',
  renovacoes_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  exemplar_ativo_key INT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN status = 'ATIVO' THEN exemplar_id ELSE NULL END
  ) STORED,
  UNIQUE KEY uk_emprestimo_exemplar_ativo (exemplar_ativo_key),
  KEY idx_emprestimo_aluno_status (aluno_id, status),
  KEY idx_emprestimo_prevista (data_devolucao_prevista),
  CONSTRAINT fk_emprestimo_exemplar FOREIGN KEY (exemplar_id)
    REFERENCES exemplar(id) ON DELETE RESTRICT,
  CONSTRAINT fk_emprestimo_aluno FOREIGN KEY (aluno_id)
    REFERENCES aluno(id) ON DELETE RESTRICT,
  CONSTRAINT fk_emprestimo_bibliotecario FOREIGN KEY (bibliotecario_id)
    REFERENCES usuario(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- ✅ Renovacao: vigente, proprio aluno, max. 3, via SITE ou BALCAO
-- -------------------------------------------------------------
CREATE TABLE renovacao (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  emprestimo_id BIGINT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED NOT NULL,
  via ENUM('SITE', 'BALCAO') NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  data_prevista_anterior DATE NOT NULL,
  data_prevista_nova DATE NOT NULL,
  KEY idx_renovacao_emprestimo (emprestimo_id),
  KEY idx_renovacao_criado_em (criado_em),
  CONSTRAINT fk_renovacao_emprestimo FOREIGN KEY (emprestimo_id)
    REFERENCES emprestimo(id) ON DELETE RESTRICT,
  CONSTRAINT fk_renovacao_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuario(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- ✅ Notificacao ao aluno quando a devolucao atrasa
-- ✅ M16: canal = e-mail + painel
-- ✅ M20: 1o aviso no atraso; reforcos a cada 21 dias ATE devolver
-- 🧪 M15: disparo por rotina diaria em PHP + agendador
-- 🧪 M17: destinatario = usuario.email vinculado ao aluno
-- 🧪 M19: agendador = Agendador de Tarefas do Windows
-- ❌ M18 descartada: NAO usar aviso unico por emprestimo
-- -------------------------------------------------------------
CREATE TABLE notificacao (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  emprestimo_id BIGINT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED NOT NULL,
  reforco_num TINYINT UNSIGNED NOT NULL DEFAULT 1,
  destinatario VARCHAR(190) NOT NULL,
  mensagem VARCHAR(500) NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  enviado_em DATETIME NULL,
  lido_em DATETIME NULL,
  proximo_envio_em DATE NULL,
  UNIQUE KEY uk_notificacao_reforco (emprestimo_id, reforco_num),
  KEY idx_notificacao_usuario (usuario_id),
  KEY idx_notificacao_enviado (enviado_em),
  KEY idx_notificacao_proximo_envio (proximo_envio_em),
  CONSTRAINT fk_notificacao_emprestimo FOREIGN KEY (emprestimo_id)
    REFERENCES emprestimo(id) ON DELETE RESTRICT,
  CONSTRAINT fk_notificacao_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuario(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================================
-- TRIGGERS
-- =============================================================
DELIMITER $$

-- ✅ Limite de 2 livros + bloqueio por atraso + prazo de 7 dias
CREATE TRIGGER trg_emprestimo_before_insert
BEFORE INSERT ON emprestimo
FOR EACH ROW
BEGIN
  DECLARE v_ativos INT DEFAULT 0;
  DECLARE v_atrasados INT DEFAULT 0;

  IF NEW.data_emprestimo IS NULL THEN
    SET NEW.data_emprestimo = NOW();
  END IF;

  SELECT COUNT(*) INTO v_ativos
  FROM emprestimo
  WHERE aluno_id = NEW.aluno_id AND status = 'ATIVO';

  IF v_ativos >= 2 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Limite de 2 livros por aluno atingido.';
  END IF;

  SELECT COUNT(*) INTO v_atrasados
  FROM emprestimo
  WHERE aluno_id = NEW.aluno_id
    AND status = 'ATIVO'
    AND data_devolucao_prevista < CURDATE();

  IF v_atrasados > 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Aluno com livro atrasado: novo emprestimo bloqueado.';
  END IF;

  SET NEW.data_devolucao_prevista = DATE_ADD(DATE(NEW.data_emprestimo), INTERVAL 7 DAY);
END$$

CREATE TRIGGER trg_emprestimo_after_insert
AFTER INSERT ON emprestimo
FOR EACH ROW
BEGIN
  UPDATE exemplar SET status = 'EMPRESTADO' WHERE id = NEW.exemplar_id;
END$$

CREATE TRIGGER trg_emprestimo_before_update
BEFORE UPDATE ON emprestimo
FOR EACH ROW
BEGIN
  IF NEW.status = 'DEVOLVIDO' AND OLD.status = 'ATIVO'
     AND NEW.data_devolucao_real IS NULL THEN
    SET NEW.data_devolucao_real = NOW();
  END IF;
  IF NEW.status = 'ATIVO' THEN
    SET NEW.data_devolucao_real = NULL;
  END IF;
END$$

CREATE TRIGGER trg_emprestimo_after_update
AFTER UPDATE ON emprestimo
FOR EACH ROW
BEGIN
  IF NEW.status = 'DEVOLVIDO' AND OLD.status = 'ATIVO' THEN
    UPDATE exemplar SET status = 'DISPONIVEL' WHERE id = NEW.exemplar_id;
  END IF;
END$$

-- ✅ Vigente + proprio aluno no site + balcao so bibliotecario + max. 3
-- 🧪 H5: nao ha bloqueio de renovacao por atraso em OUTRO livro
-- 🧪 M1: prorroga a prevista atual em 7 dias (nao reinicia hoje)
CREATE TRIGGER trg_renovacao_before_insert
BEFORE INSERT ON renovacao
FOR EACH ROW
BEGIN
  DECLARE v_aluno_id INT UNSIGNED;
  DECLARE v_status VARCHAR(20);
  DECLARE v_prevista DATE;
  DECLARE v_renovacoes TINYINT UNSIGNED;
  DECLARE v_perfil VARCHAR(20);
  DECLARE v_usuario_aluno_id INT UNSIGNED;

  SELECT e.aluno_id, e.status, e.data_devolucao_prevista, e.renovacoes_count
    INTO v_aluno_id, v_status, v_prevista, v_renovacoes
  FROM emprestimo e
  WHERE e.id = NEW.emprestimo_id;

  IF v_status <> 'ATIVO' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'So e possivel renovar emprestimo vigente.';
  END IF;

  IF v_renovacoes >= 3 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Limite de 3 renovacoes atingido para este emprestimo.';
  END IF;

  SELECT perfil, aluno_id
    INTO v_perfil, v_usuario_aluno_id
  FROM usuario
  WHERE id = NEW.usuario_id;

  IF NEW.via = 'SITE'
     AND (v_perfil <> 'ALUNO' OR v_usuario_aluno_id <> v_aluno_id) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'O aluno so pode renovar seus proprios emprestimos.';
  END IF;

  IF NEW.via = 'BALCAO' AND v_perfil <> 'BIBLIOTECARIO' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Renovacao no balcao deve ser feita por bibliotecario.';
  END IF;

  SET NEW.data_prevista_anterior = v_prevista;
  SET NEW.data_prevista_nova = DATE_ADD(v_prevista, INTERVAL 7 DAY);
END$$

CREATE TRIGGER trg_renovacao_after_insert
AFTER INSERT ON renovacao
FOR EACH ROW
BEGIN
  UPDATE emprestimo
     SET data_devolucao_prevista = NEW.data_prevista_nova,
         renovacoes_count = renovacoes_count + 1
   WHERE id = NEW.emprestimo_id;
END$$

-- 🧪 H2: espelha o sistema externo sem gravar de volta nele
CREATE PROCEDURE sp_importar_matricula(
  IN p_matricula VARCHAR(40),
  IN p_nome VARCHAR(120),
  IN p_turma VARCHAR(40),
  OUT p_acao VARCHAR(12)
)
BEGIN
  DECLARE v_id INT UNSIGNED DEFAULT NULL;
  DECLARE v_log_id BIGINT UNSIGNED;

  INSERT INTO importacao_matricula(origem) VALUES ('SISTEMA_EXTERNO');
  SET v_log_id = LAST_INSERT_ID();

  SELECT id INTO v_id FROM aluno WHERE matricula = p_matricula;

  IF v_id IS NULL THEN
    INSERT INTO aluno(matricula, nome, turma, sincronizado_em)
    VALUES (p_matricula, p_nome, p_turma, NOW());
    SET p_acao = 'INSERIDO';
    UPDATE importacao_matricula SET registros_inseridos = 1 WHERE id = v_log_id;
  ELSE
    UPDATE aluno
       SET nome = p_nome,
           turma = p_turma,
           sincronizado_em = NOW()
     WHERE id = v_id;
    SET p_acao = 'ATUALIZADO';
    UPDATE importacao_matricula SET registros_atualizados = 1 WHERE id = v_log_id;
  END IF;
END$$

DELIMITER ;

-- =============================================================
-- RELATORIOS (✅ calculados na consulta - H4)
-- =============================================================

CREATE VIEW v_acervo_disponivel AS
SELECT l.id AS livro_id,
       l.isbn,
       l.titulo,
       COALESCE(COUNT(e.id), 0) AS total_exemplares,
       COALESCE(SUM(e.status = 'DISPONIVEL'), 0) AS disponiveis,
       COALESCE(SUM(e.status = 'EMPRESTADO'), 0) AS emprestados
FROM livro l
LEFT JOIN exemplar e ON e.livro_id = l.id
GROUP BY l.id, l.isbn, l.titulo;

CREATE VIEW v_mais_emprestados AS
SELECT l.id AS livro_id,
       l.titulo,
       l.autor,
       COUNT(em.id) AS total_emprestimos
FROM livro l
JOIN exemplar e ON e.livro_id = l.id
JOIN emprestimo em ON em.exemplar_id = e.id
GROUP BY l.id, l.titulo, l.autor
ORDER BY total_emprestimos DESC;

CREATE VIEW v_atrasados_por_turma AS
SELECT COALESCE(a.turma, 'SEM_TURMA') AS turma,
       COUNT(*) AS atrasados
FROM emprestimo em
JOIN aluno a ON a.id = em.aluno_id
WHERE em.status = 'ATIVO'
  AND em.data_devolucao_prevista < CURDATE()
GROUP BY COALESCE(a.turma, 'SEM_TURMA');

CREATE VIEW v_movimentacao_por_mes AS
SELECT mes,
       SUM(emprestimos) AS emprestimos,
       SUM(devolucoes) AS devolucoes,
       SUM(renovacoes) AS renovacoes
FROM (
  SELECT DATE_FORMAT(data_emprestimo, '%Y-%m') AS mes,
         COUNT(*) AS emprestimos,
         0 AS devolucoes,
         0 AS renovacoes
  FROM emprestimo
  GROUP BY mes
  UNION ALL
  SELECT DATE_FORMAT(data_devolucao_real, '%Y-%m') AS mes,
         0 AS emprestimos,
         COUNT(*) AS devolucoes,
         0 AS renovacoes
  FROM emprestimo
  WHERE data_devolucao_real IS NOT NULL
  GROUP BY mes
  UNION ALL
  SELECT DATE_FORMAT(criado_em, '%Y-%m') AS mes,
         0 AS emprestimos,
         0 AS devolucoes,
         COUNT(*) AS renovacoes
  FROM renovacao
  GROUP BY mes
) AS m
GROUP BY mes
ORDER BY mes;
