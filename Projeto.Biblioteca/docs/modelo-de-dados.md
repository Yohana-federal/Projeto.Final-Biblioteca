# Modelo de Dados — Biblioteca Escolar (v1)

Este documento mantém a separação pedida: **✅ Confirmado** = regra que você afirmou; **🧪 Hipótese** = suposição minha, ainda não validada.

> Observação sobre numeração: **H1–H5** são as hipóteses que ficaram em aberto. **M1–M19** são hipóteses **de modelagem** criadas por mim e não entram em conflito com H5/H6/H7 que você reescreveu e confirmou.

## ✅ Confirmado usado no modelo

- Empréstimo: **2 livros por aluno**, **7 dias**, sem regra diferente por perfil.
- Bloqueio: aluno com livro atrasado **não faz novo empréstimo**; sem multa; bibliotecário regulariza.
- Renovação: **+7 dias**, somente **empréstimo vigente e do próprio aluno**, limite de **3 renovações após o empréstimo inicial** (interpretação: até 28 dias no total). Pode ser feita pelo aluno no site ou pelo bibliotecário no balcão, a pedido do aluno.
- Perfis: aluno entra com **senha** (Google fica para depois), consulta catálogo e renova; bibliotecário opera cadastro, empréstimo, devolução e regularização.
- Catálogo: busca por **título, autor, assunto e ISBN**; sem capa e sem localização física.
- Relatórios: **mais emprestados**, **atrasados por turma**, **acervo disponível** e **movimentação por mês**, atualizados a cada empréstimo ou cadastro de livro.
- Matrícula do aluno vem de **sistema externo independente**, puxada por **API ao digitar a matrícula**.
- **Notificação ao aluno quando a devolução atrasa:** 1º aviso no atraso, por **e-mail + painel**, com **reforços a cada 3 semanas (21 dias) até devolver**.
- Acesso **web**, em computador da biblioteca e celular, com login obrigatório.

## 🧪 Hipóteses aplicadas no modelo

| ID | Hipótese | Onde aparece | Como validar |
|---|---|---|---|
| **H1** | Um título pode ter vários exemplares, cada um com código de barras único | Tabela `exemplar` (`codigo_barras` único; `livro_id` repetível) | Confirma se dois livros iguais recebem códigos diferentes |
| **H2** | A importação da matrícula é **somente leitura** em relação ao sistema externo; a biblioteca guarda só um espelho local | `aluno` + `importacao_matricula` | Confirmar se nunca será escrito de volta no sistema de origem |
| **H3** | A **turma/curso** que o aluno está vem da API | `aluno.turma` e `v_atrasados_por_turma` | Confirmar se a API fornece esse campo |
| **H4** | "Atualizado sempre que houver empréstimo ou cadastro" significa cálculo em tempo real na consulta | Views `v_*` (sem rotina agendada) | Confirmar se não é necessário gerar/archivar relatórios |
| **H5** | Aluno com atraso em outro livro pode renovar vigente | Trigger de renovação **não** bloqueia por atraso; o bloqueio vale só para novo empréstimo | Confirmar se foi intencional |
| **M1** | Renovação soma 7 dias à **data prevista atual**, não a partir do dia da renovação | `trg_renovacao_before_insert` | Confirmar se a contagem reinicia hoje |
| **M2** | ISBN é único por título no catálogo (evita duplicatas) | `uk_livro_isbn` | Confirmar se pode existir mais de um registro com o mesmo ISBN |
| **M3** | Banco será **MySQL/MariaDB** via XAMPP | `database/schema.sql` | Confirmar caso use outro SGBD |
| **M15** | A notificação é disparada por uma **rotina diária em PHP + agendador**, e não por trigger | `cron/notificar_atrasos.php` (a criar) | Confirmar se o aviso deve ser imediato ou diário |
| **M16** | Canal inicial: **e-mail + aviso no painel** do aluno | `notificacao.destinatario`, tela do aluno | Confirmar se quer WhatsApp/SMS |
| **M17** | Destinatário vem de `usuario.email` vinculado ao aluno | FK `notificacao.usuario_id` | Confirmar se a API externa fornece outro e-mail |
| **M18** | ~~Um aviso por empréstimo~~ — **descartada**: há reforços a cada 21 dias | Não usar `uk_notificacao_atraso`; usar `uk_notificacao_reforco` | — |
| **M19** | Agendamento via **Agendador de Tarefas do Windows** | `cron/notificar_atrasos.php` | Confirmar se haverá servidor Linux/cron |

## Diagrama entidade-relacionamento

```mermaid
erDiagram
    ALUNO ||--o{ USUARIO : "possui conta (opcional)"
    ALUNO ||--o{ EMPRESTIMO : "realiza"
    LIVRO ||--|{ EXEMPLAR : "possui"
    EXEMPLAR ||--o| EMPRESTIMO : "um ativo por vez"
    EMPRESTIMO ||--o{ RENOVACAO : "recebe (máx. 3)"
    EMPRESTIMO ||--o| NOTIFICACAO : "gera aviso de atraso"
    NOTIFICACAO }o--|| USUARIO : "destinatário"
    USUARIO ||--o{ EMPRESTIMO : "bibliotecário registra"
    USUARIO ||--o{ RENOVACAO : "aluno ou bibliotecário registra"
    USUARIO ||--o{ LIVRO : "bibliotecário cadastra"
    USUARIO ||--o{ EXEMPLAR : "bibliotecário cadastra"
    IMPORTACAO_MATRICULA ||..o{ ALUNO : "espelha"
```

## Tabelas

| Tabela | Função | Campos-chave |
|---|---|---|
| `aluno` | Espelho local da matrícula externa (H2, H3) | `matricula` única, `nome`, `turma`, `sincronizado_em` |
| `importacao_matricula` | Log de cada puxada de matrícula | `origem`, `executado_em`, `registros_inseridos`, `registros_atualizados` |
| `usuario` | Login por senha e/ou Google | `perfil`, `email`, `google_sub`, `senha_hash`, `aluno_id` |
| `livro` | Obra/título do catálogo | `isbn`, `titulo`, `autor`, `assunto` |
| `exemplar` | Cópia física identificada por código de barras (H1) | `codigo_barras` único, `status`, `livro_id` |
| `emprestimo` | Movimentação principal | `data_devolucao_prevista`, `status`, `renovacoes_count` |
| `renovacao` | Histórico de prorrogações | `via` (`SITE`/`BALCAO`), `data_prevista_anterior`, `data_prevista_nova` |
| `notificacao` | Aviso de atraso com reforços (M15–M17, M20; M18 descartada) | `reforco_num`, `proximo_envio_em`, `destinatario`, `mensagem`, `enviado_em`, `uk_notificacao_reforco` |

O DDL executável está em [`database/schema.sql`](../database/schema.sql).

## Regras garantidas por trigger

| Regra | Onde |
|---|---|
| Máximo de 2 empréstimos ativos por aluno | `trg_emprestimo_before_insert` |
| Aluno com atraso não consegue novo empréstimo (H6 confirmada) | `trg_emprestimo_before_insert` |
| Prazo padrão de 7 dias no empréstimo | `trg_emprestimo_before_insert` |
| Um mesmo exemplar não pode ter dois empréstimos ativos | `uk_emprestimo_exemplar_ativo` (coluna gerada) |
| Status do exemplar acompanha empréstimo/devolução | `trg_emprestimo_after_insert`, `trg_emprestimo_after_update` |
| Só renova empréstimo vigente | `trg_renovacao_before_insert` |
| Aluno renova apenas o próprio empréstimo no site | `trg_renovacao_before_insert` |
| Balcão só é operado por bibliotecário | `trg_renovacao_before_insert` |
| Máximo de 3 renovações por empréstimo | `trg_renovacao_before_insert` |
| Renovação prorroga 7 dias e incrementa contador (M1) | `trg_renovacao_after_insert` |

**Não foi implementado bloqueio de renovação por atraso em outro livro** — isso é a hipótese **H5** acima.

## Relatórios (views)

| Relatório confirmado | View |
|---|---|
| Acervo disponível | `v_acervo_disponivel` |
| Mais emprestados | `v_mais_emprestados` |
| Atrasados por turma | `v_atrasados_por_turma` (depende de H3) |
| Movimentação por mês | `v_movimentacao_por_mes` (empréstimos + devoluções + renovações) |

As views calculam na consulta, satisfazendo H4 para **relatórios** sem rotina noturna. A **notificação** usa rotina separada (M15).

## Rotina de importação da matrícula

`sp_importar_matricula(matricula, nome, turma, acao)` faz *upsert* do espelho local e registra um log em `importacao_matricula`. Ela **não grava no sistema externo** (H2). A puxada é feita via **API ao digitar a matrícula**; endpoints/autenticação da API ainda dependem de você (M12).

## Rotina de notificação de atraso (nova)

- Script `cron/notificar_atrasos.php` (a criar) roda diariamente e busca empréstimos `ATIVO` com `data_devolucao_prevista < CURDATE()` que ainda não têm aviso.
- Para cada um, insere em `notificacao` com `destinatario = usuario.email`, mensagem em português e `enviado_em` preenchido após o envio.
- `uk_notificacao_reforco (emprestimo_id, reforco_num)` evita aviso duplicado no mesmo ciclo.
- Após cada envio, `proximo_envio_em = CURDATE() + INTERVAL 21 DAY` (M20).
- A rotina para quando `emprestimo.status = 'DEVOLVIDO'`.
- O aviso também aparece no painel do aluno (M16).
- Dependências a confirmar: agendador do Windows (M19), canal de envio (M16) e e-mail da API (M17).

## Fora do escopo (confirmado)

Reserva, lista de espera, fila digital, capa, localização/prateleira, multa financeira, materiais que não sejam livros, regras de empréstimo diferentes por perfil, Google OAuth (adiado), filtros e exportação de relatórios.

## Próximo passo

Com o banco definido, posso seguir com **requisitos funcionais**, **fluxos/telas** ou já escrever o **backend PHP** (login por senha, catálogo, CRUD de livros, empréstimo/devolução, renovação, painel do aluno, notificação e relatórios em tela).
