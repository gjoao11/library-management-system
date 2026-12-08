# Plano de evolução

Este plano junta o que ficou para depois da entrega: os defeitos que ainda existem no `master` e a evolução futura prevista na seção 7 do [`plano-atualizacao.md`](plano-atualizacao.md). Ele parte do `master` em `bd9907f`. Os itens de evolução são resumidos aqui. Motivo, risco e critério de pronto completos continuam no plano de atualização.

Dois itens daquela seção ficaram de fora, porque o grupo não vai manter o projeto depois desta etapa: o Dependabot (7.1), que só se paga com manutenção contínua, e a API JSON (7.6), que o grupo já tinha descartado.

## 1. Visão geral

| Fase | Conteúdo | Risco | Depende de |
|---|---|---|---|
| A | Correções da versão atual | Baixo | Nada |
| B | Build do front (7.4) | Baixo | Nada |
| C | Front novo (7.5) | Alto | B e a fase A no `master` |
| D | Renomear models (7.2) | Baixo | C |
| E | Evoluir o banco (7.3) | Alto | D |

A e B podem andar em paralelo. A fase A vem antes do front porque as correções de back-end continuam valendo com o front novo, e os testes delas protegem a migração das telas. D e E ficam para depois do front porque mexem em muitos arquivos e entrariam em conflito com os PRs de tela.

## 2. Fase A: correções da versão atual

Cada correção entra com um teste que falha no código atual e passa depois dela. Os itens marcados "some no front novo" só precisam de correção se a fase C demorar.

### A.1 Segurança e privacidade

| Id | Defeito | Onde | Correção |
|---|---|---|---|
| A1 | Qualquer visitante cria uma conta de bibliotecário em `/create` e entra no painel | `routes/web.php`, grupo `guest` | Criar o papel de administrador: coluna `is_admin` em `users`, middleware `admin` no `/create`, seeder que marca o usuário inicial e o comando `app:make-admin {username}` para promover contas existentes. O link "Criar conta" só aparece para o admin (decisão na seção 7) |
| A2 | `GET /books/{id}/edit` é pública e mostra o nome e a matrícula de quem está com o exemplar | `routes/web.php`, `Route::resource('books', ...)->only([... 'edit'])` | Mover `edit` para o grupo `auth`. A busca pública só usa `show` |
| A3 | Depois de criar a conta, a tela diz que um e-mail de ativação foi enviado, mas nenhum e-mail é enviado e a conta não precisa ser ativada | `AccountController::postCreate` | Trocar a mensagem por uma que diga o que acontece |
| A4 | O erro de login diz "Wrong Email", mas o login é por usuário | `InvalidCredentialsException` | Trocar para "Wrong username or password" |

### A.2 Regras de negócio

| Id | Defeito | Onde | Correção |
|---|---|---|---|
| A5 | Aprovar ou rejeitar não confere a situação atual. Um aluno rejeitado pode ser aprovado e fica com `approved=1` e `rejected=1`: some das listas, mas pode pegar livro. Um aluno aprovado com livros emprestados pode ser rejeitado | `StudentController::update` | Aceitar só estudante pendente e responder 422 (`BusinessRuleException`) nos outros casos |
| A6 | O empréstimo aceita estudante com `rejected=1` se `approved=1` | `IssueBookService::issue` | Usar a mesma regra do scope `approved` (aprovado e não rejeitado) |
| A7 | A ficha do estudante pode listar livros já devolvidos. A consulta pega N empréstimos sem filtrar `return_time = 0` e ordena por `created_at`, que é sempre nulo. Foi mantido por paridade com o legado | `StudentService::issuedBooks` | Filtrar os empréstimos em aberto e ordenar por `issued_at`. O teste de caracterização que trava o defeito muda de propósito |
| A8 | Erro 500 quando falta um registro relacionado: estudante de um empréstimo (`LogController::index`), curso ou categoria do estudante (`StudentService::show`) | Arquivos citados | Tratar a relação nula, como o `CopyDetailsService` já faz |
| A9 | Categoria do estudante inexistente gera a mensagem interna do Laravel, porque o código usa `firstOrFail` | `IssueBookService::issue` | Usar `find` e lançar `DomainNotFoundException` |

A8 e A9 só acontecem com dados inconsistentes, e o banco hoje deixa esses dados existirem. A fase E resolve a causa. Estas correções evitam o erro 500 até lá.

### A.3 Front atual

| Id | Defeito | Onde | Correção |
|---|---|---|---|
| A10 | O filtro de ano das listas de estudantes só tem 2011 a 2015. Alunos de anos atuais só aparecem em "All Years" | `panel/partials/student_filters.blade.php` | Montar as opções com os anos que existem na tabela `students` |
| A11 | O filtro de curso não tem a opção "Todos" | Mesmo arquivo | Adicionar a opção, como nos outros filtros |
| A12 | O termo de busca vai para a URL sem codificação. Buscar "C#" ou um texto com `/` ou `?` quebra a busca | `script.mainpage.js`, `script.searchbook.js` | Usar `encodeURIComponent` no termo e nos IDs |
| A13 | No cadastro de livro, a quantidade vazia vira `NaN`, passa pela checagem e o livro é gravado com 0 exemplares sem aviso | `script.addbook.js` | Checar com `isNaN` e, no servidor, exigir `book.number` inteiro maior que 0 (decisão na seção 7) |
| A14 | O bibliotecário logado não abre a busca pública `/book`: o grupo `guest` o manda para o painel | `routes/web.php` | Tirar `/book` do grupo `guest` |

A10 a A13 somem no front novo, e A14 é de rota. O grupo decidiu corrigir A10 a A13 agora, no front atual.

### A.4 Testes

| Id | Problema | Correção |
|---|---|---|
| A15 | `tests/Unit/Exceptions/AuthServiceTest.php` declara o namespace `Tests\Unit`, que não bate com a pasta, e repete os testes de `tests/Unit/Services/AuthServiceTest.php` | Juntar os dois em `tests/Unit/Services/AuthServiceTest.php`, mantendo os casos que só um deles tem (mensagem e status da exceção, `remember`) |

### Pronto quando

Os itens escolhidos estão no `master`, cada um com seu teste, e as linhas correspondentes do [`testes.md`](testes.md) foram atualizadas.

## 3. Fase B: build do front (7.4)

- Instalar Alpine.js e DaisyUI pelo npm e versionar o `package-lock.json`.
- Criar um layout novo que carrega os arquivos gerados com `@vite`. Ele é separado dos layouts atuais, porque DaisyUI e Bootstrap usam as mesmas classes (`btn`, `alert`, `navbar`).
- Rodar `npm ci` e `npm run build` no CI. O Node roda pelo Sail, para todos usarem a mesma versão.
- Instalar o pacote de ícones `mallardduck/blade-lucide-icons` (decisão na seção 7).
- **Pronto quando:** o CI gera o build, uma página de exemplo usa o layout novo e as telas atuais continuam iguais.

## 4. Fase C: front novo (7.5)

Blade monta o HTML no servidor, Alpine.js cuida da interação, e Tailwind com DaisyUI cuidam do estilo. Filtros e buscas viram formulários GET com paginação, e cadastros e empréstimos viram formulários POST com redirecionamento e mensagens de validação.

### Preparação

1. Registrar prints das telas atuais. Isso também fecha as conferências manuais pendentes (seção 6).
2. Criar os componentes Blade comuns: campo, botão, alerta, tabela, menu e paginação.
3. Criar testes de navegador ou testes de feature que conferem o HTML dos fluxos principais.

### Ordem das telas

| Ordem | Tela | Rota | O que sai junto |
|---|---|---|---|
| 1 | Login | `/sign-in` | `account/*` antigo |
| 2 | Criação de conta (conforme a decisão de A1) | `/create` | |
| 3 | Cadastro de estudante | `/student-registration` | `public/registration` |
| 4 | Busca pública de livros | `/book` | `script.searchbook.js`, `underscore/search_book` |
| 5 | Cadastro de livro | `/add-books` | Parte de `script.addbook.js` e o JSON em texto de `POST /books` |
| 6 | Lista de livros | `/all-books` | Resto de `script.addbook.js`, `underscore/allbooks_show`, `GET /books` |
| 7 | Estudantes aprovados | `/registered-students` | `script.students.js`, `underscore/allstudents_show`, `GET /student/create` |
| 8 | Aprovação de estudantes | `/students-for-approval` | `script.student-approval.js`, `script.student-list.js`, partials e `GET /student` |
| 9 | Empréstimos em andamento | `/currently-issued` | Parte de `script.logs.js`, `underscore/all_logs_display`, `GET /issue-log` |
| 10 | Empréstimo e devolução | `/issue-return` | Resto de `script.logs.js` |
| 11 | Página inicial (buscas de livro, exemplar e estudante) | `/` | `script.mainpage.js`, `underscore/search_*`, `GET /books/{id}/edit`, `GET /student/{id}` |

Em cada tela: os testes que conferem o JSON antigo são reescritos de propósito, e o template Underscore, o script e as rotas JSON que só ela usava são apagados no mesmo PR.

### Ao final

Remover jQuery, Underscore, Bootstrap 2, Font Awesome 3, `theme.css`, `script.common.js` e os layouts antigos. Atualizar `FrontendLibrariesTest`.

**Pronto quando:** todas as telas usam o layout novo, foram conferidas em tela larga e estreita, e nenhum dos arquivos acima resta no repositório.

## 5. Fases D e E: models e banco (7.2 e 7.3)

**D. Renomear os models**, uma classe por PR, mantendo as tabelas em `$table`:

| Hoje | Novo |
|---|---|
| `Books` | `Book` |
| `Categories` | `BookCategory` |
| `Issue` | `BookCopy` |
| `Logs` | `Loan` |
| `StudentCategories` | `StudentCategory` |

**Pronto quando:** nenhum nome antigo resta no código e os testes passam sem mudança de expectativa.

**E. Evoluir o banco**, uma migration por mudança, com cópia de segurança e caminho de volta:

1. Procurar e corrigir registros órfãos ou duplicados.
2. Igualar os tipos das colunas relacionadas e criar as chaves estrangeiras.
3. Converter `issued_at` e `return_time`, hoje textos com timestamp Unix, em colunas de data, com `return_time` nulo enquanto o livro não volta.
4. Trocar `approved` e `rejected` por uma coluna de status. Isso torna impossível o estado que A5 corrige.
5. Tornar `username` único no banco.
6. Remover a tabela `cms_user_apis`.
7. Avaliar se `students.books_issued` e `book_issue.available_status` devem ser calculados a partir dos empréstimos.

**Pronto quando:** as migrations rodam numa cópia do banco sem perda de dados, e um registro inconsistente é recusado pelo próprio banco.

## 6. Pendências de documentação

O [`testes.md`](testes.md) tem cerca de 15 linhas com "Conferência manual no navegador: pendente", dos PRs #4, #5, #7, #9, #11, #13 e #14. Os prints da preparação da fase C servem como registro. As telas que forem substituídas antes da conferência podem ser marcadas como "substituída na fase C".

## 7. Decisões

| Decisão | Escolha | Afeta |
|---|---|---|
| Como criar contas de bibliotecário | Só um administrador cria contas, pelo `/create`. O primeiro admin vem do seeder ou do comando `app:make-admin` | A1 e tela 2 da fase C |
| Quantidade de exemplares no cadastro de livro | Obrigatória, inteira e maior que 0 | A13 e tela 5 |
| Corrigir A10 a A13 no front atual ou esperar a fase C | Corrigir agora | Fase A |
| Pacote de ícones | Lucide (`mallardduck/blade-lucide-icons`). O Font Awesome 3 sai no fim da fase C, e os ícones Lucide são SVG inline, sem fonte para carregar | Fase B e telas da fase C |
