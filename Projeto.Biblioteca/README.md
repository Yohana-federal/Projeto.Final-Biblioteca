# Biblioteca Escolar — MVP Fase 1

Sistema web de biblioteca escolar construído com **HTML/CSS + JavaScript + PHP + MySQL**.

Nesta primeira fase estão implementados:

- Login por senha com sessão PHP e proteção CSRF.
- Catálogo com busca por **título, autor, assunto e ISBN**.
- Disponibilidade por exemplar (disponível / indisponível).
- Busca assíncrona com `fetch`, sem recarregar a página.
- Mensagens amigáveis em português e layout responsivo.

Também estão implementados: painel do aluno com renovação, área do bibliotecário (cadastro de livros, empréstimos, devoluções e relatórios) e notificações de atraso (reforços a cada 21 dias) e de devolução registrada ao aluno. Login com Google fica para uma próxima fase. As decisões completas estão em [`PRODUCT.md`](PRODUCT.md) e [`docs/modelo-de-dados.md`](docs/modelo-de-dados.md).

## Estrutura de arquivos

```text
index.php                 ponto de entrada do aluno (bootstrap)
app.php                   lógica PHP: sessão, login, busca, banco e regras
view.php                  HTML da interface do aluno
bibliotecario.php         ponto de entrada do bibliotecário (bootstrap)
bibliotecario_app.php     lógica PHP do bibliotecário (cadastro, empréstimos, devoluções, relatórios)
bibliotecario_view.php    HTML da interface do bibliotecário
assets/css/style.css      estilos
assets/js/app.js          busca assíncrona
assets/js/bibliotecario.js interações do bibliotecário
cron/notificar_atrasos.php rotina diária de notificações de atraso (executar via CLI)
database/schema.sql       DDL MySQL (tabelas, triggers, views e procedure)
docs/modelo-de-dados.md   modelo de dados e hipóteses
PRODUCT.md                decisões do produto e roteiro do MVP
README.md                 este arquivo
```

O `index.php` apenas define `BIBLIOTECA_BOOT` e carrega `app.php` e `view.php`. A lógica, o HTML, o CSS e o JavaScript ficam separados para facilitar a manutenção.

## Como executar

### Com o Apache do XAMPP

Coloque a pasta `Projeto.Biblioteca` dentro de `htdocs` e acesse:

```text
http://localhost/Projeto.Biblioteca/index.php
```

### Com o servidor embutido do PHP

No diretório `C:\xampp\htdocs`:

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8000 -t 'C:\xampp\htdocs'
```

Depois acesse:

```text
http://127.0.0.1:8000/Projeto.Biblioteca/index.php
```

## Login de demonstração

Enquanto o banco não for importado, o sistema entra automaticamente em **Modo demonstração**:

```text
aluno@escola.test        / 123456
biblioteca@escola.test   / 123456
```

## Acessibilidade e responsivo

- Layout adaptado ao celular: menu lateral vira gaveta com botão, cartões e formulários em uma coluna, tabelas empilhadas (sem rolagem horizontal) em telas pequenas e alvos de toque de 44px em dispositivos sensíveis ao toque.
- Barra **Texto/Contraste** na tela de login, nas páginas institucionais e nas barras laterais: botões `A-`, `A` e `A+` ajustam o tamanho do texto (87,5% a 150%, salvo no navegador) e o botão **Contraste** ativa o alto contraste. O zoom do navegador nunca é bloqueado.
- A fonte base usa unidades relativas (`rem`), respeitando o tamanho de fonte configurado no navegador do usuário.

## Banco de dados

1. Importe `database/schema.sql` no MySQL/phpMyAdmin.
2. Edite as constantes no topo de `app.php` e de `bibliotecario_app.php` (mesmos valores nos dois arquivos):

```php
const DB_HOST = '127.0.0.1';
const DB_NAME = 'biblioteca_escolar';
const DB_USER = 'root';
const DB_PASS = '';
```

Depois disso o login passa a usar os usuários cadastrados no banco e o catálogo consulta as tabelas `livro` e `exemplar`.

## Regras já modeladas no banco

- Empréstimo: até **2 livros por aluno**, prazo de **7 dias** e bloqueio se houver atraso.
- Renovação: apenas empréstimo vigente, do próprio aluno, **+7 dias**, máximo de **3 renovações**.
- Notificação: 1º aviso no atraso, por **e-mail + painel**, com reforços a cada **21 dias** até a devolução.
- Relatórios calculados por views: mais emprestados, atrasados por turma, acervo disponível e movimentação por mês.

## Onde mexer

- Textos e estrutura das telas: `view.php`.
- Cores, espaçamentos e responsividade: `assets/css/style.css`.
- Comportamento da busca no navegador: `assets/js/app.js`.
- Regras de negócio, login e consultas: `app.php`.
- Configuração do banco e dados de demonstração: topo de `app.php`.
