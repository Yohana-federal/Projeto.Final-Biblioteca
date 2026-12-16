# PRODUCT.md — Sistema de Biblioteca Escolar

**Atualizado em:** 16/12/2026

Este arquivo consolida **tudo que foi decidido** até agora. Convenção usada:

- ✅ **Confirmado** = decisão dita pelo usuário.
- 🧪 **Hipótese** = suposição minha, ainda não validada.
- ❌ **Descartado** = decisão explicitamente negada ou removida.

---

## 1. Visão geral

Criar um sistema web para uma **biblioteca escolar fictícia do mundo real**, usada por:

- **Bibliotecários**: operam cadastro, empréstimo, devolução, regularização de bloqueio e renovação no balcão.
- **Alunos**: fazem login, consultam o catálogo, veem seus próprios empréstimos e renovam pelo site.

**Dores que o sistema resolve:**

1. Não saber **quem está com cada exemplar**.
2. Controle de **atrasos**.
3. **Fila para empréstimo** (organizada presencialmente, sem controle no sistema).
4. **Catálogo desatualizado**.

---

## 2. ✅ Decisões confirmadas

### 2.1 Usuários e permissões

| Perfil | Permissões |
|---|---|
| **Bibliotecário** | Cadastrar livros/exemplares, puxar matrícula, registrar empréstimo, ler código de barras na devolução, regularizar bloqueio, renovar a pedido do aluno, ver relatórios |
| **Aluno** | Login obrigatório, consultar catálogo, ver painel com **seus** empréstimos, renovar **seus próprios** empréstimos pelo site |

- **Sem reserva e sem lista de espera.**
- **Sem fila digital** — a fila existe apenas presencialmente.

### 2.2 Acervo e catálogo

- Acervo formado **somente por livros**.
- Cada livro tem **ISBN**.
- Cada exemplar físico tem **código de barras gerado pelo sistema** no cadastro.
- Cadastro de livros é **formulário manual**.
- Busca por **título, autor, assunto e ISBN**.
- **Sem capa** e **sem localização/prateleira** (a parte física não aparece no sistema).

### 2.3 Empréstimo e devolução

- Limite de **2 livros por aluno**.
- Prazo de **7 dias**.
- **Sem regras diferentes por perfil** (a regra é para alunos).
- Aluno com **livro atrasado não consegue novo empréstimo**.
- **Sem multa financeira**.
- Quem regulariza o bloqueio é o **bibliotecário**.
- Devolução feita pelo bibliotecário por **leitura do código de barras**.

### 2.4 Renovação

- Prazo mantido: **+7 dias**.
- Vale apenas para **empréstimos vigentes e do próprio aluno**.
- Limite: **3 renovações contando após o empréstimo inicial** — interpretado como 3 prorrogações adicionais (até 28 dias no total).
- Pode ser feita:
  - pelo **aluno**, pelo site;
  - pelo **bibliotecário**, no balcão, a pedido do aluno.
- Após renovar, a tela mostra o **novo prazo** e a mensagem **“restam X de 3 renovações”**.

### 2.5 Notificação de atraso

- O aluno recebe notificação **quando a devolução atrasa**.
- **1º aviso:** no dia em que o prazo é ultrapassado.
- **Canal:** **e-mail + painel** do aluno.
- **Reforços:** **a cada 3 semanas (21 dias)** — dia 21, dia 42, dia 63...
- **Sem limite de reforços:** continua **até o aluno devolver** o livro.
- A notificação para automaticamente quando o empréstimo é devolvido.

### 2.6 Relatórios

Relatórios confirmados:

1. **Mais emprestados**
2. **Atrasados por turma**
3. **Acervo disponível**
4. **Movimentação por mês**

- Atualizados **a cada empréstimo ou cadastro de livro**.
- No MVP: **somente tabela na tela**.
- **Sem filtros** e **sem exportação** (CSV/XLSX/PDF).

### 2.7 Integração com matrícula externa

- A matrícula do aluno vem de um **sistema externo independente**.
- A puxada é feita por **API do sistema externo**, ao **digitar a matrícula**.
- O sistema puxa/espelha o registro localmente.

### 2.8 Acesso e autenticação

- Acesso **web**, via:
  - computador da biblioteca;
  - celular dos alunos.
- **Login obrigatório para consultar** o catálogo.
- MVP começa com **login por senha**.
- **Google OAuth está adiado**: ainda não existe Client ID/Secret.
- Mensagens de erro do sistema aparecem em **português amigável**, em **linha/toast**.

### 2.9 Stack e MVP

- Stack definida: **HTML/CSS + JavaScript + PHP + MySQL**.
- Ambiente: **XAMPP** (Apache + MySQL + PHP).
- Prioridade de implementação: **Fase 1 = login por senha + catálogo**.
- JavaScript usado para busca assíncrona e validações leves — sem SPA.

---

## 3. ❌ Fora de escopo / descartado

- Reserva e lista de espera.
- Fila digital (controle da fila no sistema).
- Capa e localização física/prateleira.
- Multa financeira.
- Materiais que não sejam livros.
- Regras de empréstimo diferentes por perfil.
- Google OAuth no MVP (adiado).
- Filtros e exportação de relatórios.
- WhatsApp/SMS como canal de notificação (canal confirmado: e-mail + painel).
- App nativo.

---

## 4. 🧪 Hipóteses em aberto

| ID | Hipótese | Impacto |
|---|---|---|
| **H1** | Um título pode ter vários exemplares, cada um com código de barras único | Tabela `exemplar` |
| **H2** | A API é **somente leitura** — a biblioteca nunca grava de volta no sistema externo | `aluno` + `importacao_matricula` |
| **H3** | A **turma/curso** do aluno vem da API | Campo `aluno.turma` e relatório “atrasados por turma” |
| **H4** | Relatórios são calculados em tempo real na consulta, sem rotina noturna | Views `v_*` |
| **H5** | Aluno com atraso em **outro** livro pode renovar um empréstimo vigente | Trigger de renovação **não** bloqueia por atraso |
| **M1** | Renovação soma 7 dias à **data prevista atual**, não a partir do dia da renovação | `trg_renovacao_before_insert` |
| **M2** | ISBN é único por título no catálogo | `uk_livro_isbn` |
| **M3 / M14** | MySQL é o SGBD; os detalhes finais de ambiente/configuração ficam para depois | DDL a criar depois |
| **M4** | PHP puro, sem framework e sem Composer por enquanto (Google adiado) | Estrutura do backend |
| **M5** | Autenticação com **sessões PHP** (`$_SESSION`) | Controle de login |
| **M6** | Leitor de código de barras atua como teclado (digita + Enter) | Tela de devolução |
| **M11** | Formato do código gerado: sequencial interno (ex.: `EX-000001`) ou EAN-13 | Geração em `exemplar` |
| **M12** | API externa: endpoint, token e campos retornados | Rotina de matrícula |
| **M13** | Versão do PHP não definida (assumida 7.4+/8.x) | Ambiente |
| **M15** | Notificação disparada por **rotina diária em PHP + agendador** | `cron/notificar_atrasos.php` |
| **M17** | Destinatário do e-mail vem de `usuario.email` | Tabela `notificacao` |
| **M19** | Agendamento pelo **Agendador de Tarefas do Windows** | Execução da rotina |

**Hipóteses resolvidas:** M16 (e-mail + painel) e M20 (3 semanas, até devolver) foram confirmadas. M18 (aviso único) foi descartada.

---

## 5. 📦 Estado atual dos artefatos

Arquivos criados:

- `docs/modelo-de-dados.md` — decisões, DER, tabelas, triggers, views e hipóteses.
- `index.php` — bootstrap que conecta as partes separadas.
- `app.php` — lógica PHP (sessão, login, busca, banco, regras e dados de demo).
- `view.php` — HTML da interface.
- `assets/css/style.css` — estilos.
- `assets/js/app.js` — busca assíncrona.

**Não incluído agora:** `database/schema.sql`. O DDL MySQL será criado depois, junto com a implementação do banco.

### Quando o DDL for criado

A tabela `notificacao` deve nascer **já com reforços**, sem a hipótese antiga **M18**:

- Não usar `UNIQUE KEY uk_notificacao_atraso (emprestimo_id)`.
- Incluir `reforco_num` e `proximo_envio_em`.
- Usar unicidade por `(emprestimo_id, reforco_num)`.
- Após cada envio, agendar `CURDATE() + INTERVAL 21 DAY`.
- Parar quando `emprestimo.status = 'DEVOLVIDO'`.

---

## 6. 🗺️ Roteiro do MVP

### Fase 1 — prioridade confirmada

- Login por senha (sessão PHP).
- Catálogo com busca por título/autor/assunto/ISBN.
- Exibição de disponibilidade por exemplar.
- Layout responsivo (PC + celular).

### Fase 2 — operação

- Cadastro manual de livros e geração do código de barras.
- Puxada de matrícula via API ao digitar.
- Empréstimo (limite 2, bloqueio por atraso, prazo 7 dias).
- Devolução por leitura de código de barras.
- Renovação site/balcão com tela pós-renovação.
- Painel do aluno.

### Fase 3 — gestão

- Relatórios em tabela (4 views).
- Notificação de atraso por e-mail + painel, com reforços de 21 dias.
- Tradução das mensagens de erro para português amigável.

---

## 7. Regras de negócio — referência rápida

| Situação | Regra |
|---|---|
| Novo empréstimo | Máx. 2 livros ativos por aluno |
| Aluno com atraso | Não pode fazer novo empréstimo |
| Prazo inicial | 7 dias |
| Renovação | +7 dias, vigente, próprio aluno, máx. 3 |
| Atraso | Notificação imediata + reforços a cada 21 dias |
| Devolução | Bibliotecário lê código de barras; bloqueio é liberado |
| Reserva | Não existe |
| Fila | Presencial, sem sistema |
| Relatório | Tabela na tela, sem exportação |
| Matrícula | API externa, puxada por digitação |
| Login | Senha no MVP; Google depois |
| Erros | Mensagens amigáveis em linha/toast |

---

## 8. Próximos passos

1. Criar `database/schema.sql` já com os reforços de 21 dias na tabela `notificacao`.
2. Implementar a **Fase 2**: painel do aluno, renovação e cadastro de livros.
3. Criar `cron/notificar_atrasos.php` (Fase 3).
4. Validar as hipóteses **H1–H5** e **M1–M19** com o usuário conforme o desenvolvimento avança.
