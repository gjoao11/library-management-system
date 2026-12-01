# Pares Antes e Depois das refatorações

Este documento reúne um ou mais pares Antes/Depois de cada membro do grupo. O "Antes" é o commit `6e62b3e`: o código legado já migrado para o Laravel 13 e ainda sem as refatorações. O "Depois" é o `master` no commit `6ce9a2d`. Os links apontam para esses dois commits, e não para uma branch, para que continuem válidos. Há duas exceções, explicadas em cada seção: o par do João, que usa os commits do PR #24, e a correção de defeito, que compara o legado em Laravel 4.2 com o commit da correção.

Os nomes das refatorações e dos smells seguem o catálogo de Martin Fowler, *Refactoring: Improving the Design of Existing Code*, 2ª edição (2018). O nome fica em inglês, com a tradução entre parênteses na primeira vez.

Cada par traz o smell de origem, a refatoração aplicada, um trecho curto de código e o teste que garante o comportamento no `master`.

## Resumo

| Pessoa | PR | Smell | Refatoração | Teste |
|---|---|---|---|---|
| Tony | [#4](https://github.com/gjoao11/library-management-system/pull/4) | Duplicated Code | Extract Class, Move Function | `ReferenceListsTest` |
| Tony | [#11](https://github.com/gjoao11/library-management-system/pull/11) | Long Function | Extract Function, Move Function | `AddBookServiceTest`, `BooksTest` |
| Enzo | [#7](https://github.com/gjoao11/library-management-system/pull/7) | Long Function, condicional aninhada | Replace Nested Conditional with Guard Clauses, Move Function | `IssueBookServiceTest`, `LoanTest` |
| Manoel | [#8](https://github.com/gjoao11/library-management-system/pull/8) | Long Function, consultas N+1 | Extract Class, Extract Function | `StudentServiceTest`, `StudentTest` |
| Manoel | [#18](https://github.com/gjoao11/library-management-system/pull/18) | Speculative Generality | Remove Dead Code | `StudentTest` |
| João | [#24](https://github.com/gjoao11/library-management-system/pull/24) | Speculative Generality | Remove Dead Code | `LoanTest` |
| João | [#1](https://github.com/gjoao11/library-management-system/pull/1), commit `3c05f23` | Defeito: devolução sempre em 15-Jan | Correção de defeito (não é refatoração) | `LoanTest` |

## 1. Listas de referência fora dos controllers (Tony)

- **Autor e PR:** Tony (`AnthonyFOVaz`), [PR #4](https://github.com/gjoao11/library-management-system/pull/4).
- **Smell de origem:** Duplicated Code (Código Duplicado). Seis métodos de dois controllers criavam um `HomeController` só para ler as listas de categorias, cursos e categorias de estudante.
- **Refatoração aplicada:** Extract Class (Extrair Classe) e Move Function (Mover Função). As consultas saíram do construtor do `HomeController` para a classe `App\Services\ReferenceLists`, e a entrega às views foi para um view composer.
- **Antes:** [`BooksController.php` L233-L252](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/BooksController.php#L233-L252), [`StudentController.php` L173-L201](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/StudentController.php#L173-L201) e [`HomeController.php` L11-L22](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/HomeController.php#L11-L22).
- **Depois:** [`ReferenceLists.php` L10-L26](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Services/ReferenceLists.php#L10-L26) e [`AppServiceProvider.php` L28-L53](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Providers/AppServiceProvider.php#L28-L53).

Antes:

```php
// HomeController: o construtor faz as três consultas a cada "new"
public function __construct()
{
    $this->categories_list = Categories::select()->orderBy('category')->get();
    $this->branch_list = Branch::select()->orderBy('id')->get();
    $this->student_categories_list = StudentCategories::select()->orderBy('cat_id')->get();
}

// BooksController (o mesmo padrão em renderAllBooks e searchBook)
public function renderAddBooks()
{
    $db_control = new HomeController;

    return view('panel.addbook', ['categories_list' => $db_control->categories_list]);
}

// StudentController (o mesmo padrão em renderApprovalStudents e getRegistration)
public function renderStudents()
{
    $db_control = new HomeController;

    return view('panel.students', [
        'branch_list' => $db_control->branch_list,
        'student_categories_list' => $db_control->student_categories_list,
    ]);
}
```

Depois:

```php
class ReferenceLists
{
    public function bookCategories(): Collection
    {
        return Categories::orderBy('category')->get();
    }

    public function branches(): Collection
    {
        return Branch::orderBy('id')->get();
    }

    public function studentCategories(): Collection
    {
        return StudentCategories::orderBy('cat_id')->get();
    }
}

// AppServiceProvider: cada view recebe só as listas que usa
View::composer(
    ['panel.index', 'panel.addbook', 'panel.allbook', 'public.book-search'],
    fn (ViewInstance $view) => $this->fillMissing($view, [
        'categories_list' => fn (ReferenceLists $lists) => $lists->bookCategories(),
    ]),
);

// BooksController
public function renderAddBooks()
{
    return view('panel.addbook');
}
```

Um controller deixou de instanciar outro controller para ler dados. As consultas têm um só lugar, e cada página faz só as consultas das listas que mostra, em vez das três sempre. Os seis métodos `render*` ficaram com uma linha.

**Teste:** `tests/Feature/ReferenceListsTest.php`, métodos `test_page_receives_book_categories_sorted_by_name` e `test_page_receives_branches_and_student_categories_sorted_by_id`, que passam pelas oito páginas que usam as listas.

## 2. Cadastro de livro em serviço e Form Request (Tony)

- **Autor e PR:** Tony (`AnthonyFOVaz`), [PR #11](https://github.com/gjoao11/library-management-system/pull/11).
- **Smell de origem:** Long Function (Função Longa). O `store` lia o JSON, gravava o livro e os exemplares e controlava erro com uma flag, sem validar a entrada.
- **Refatoração aplicada:** Extract Function (Extrair Função) e Move Function. A gravação foi para `AddBookService::add`, e a leitura e a validação do JSON foram para `StoreBookRequest`.
- **Antes:** [`BooksController.php` L75-L117](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/BooksController.php#L75-L117).
- **Depois:** [`BooksController.php` L25-L30](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Http/Controllers/BooksController.php#L25-L30), [`AddBookService.php` L8-L29](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Services/AddBookService.php#L8-L29) e [`StoreBookRequest.php` L15-L32](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Http/Requests/StoreBookRequest.php#L15-L32).

Antes:

```php
public function store(Request $request)
{
    $books = (array) json_decode($request->input('add_book_data'));

    DB::transaction(function () use ($books) {
        $db_flag = false;
        $user_id = Auth::id();
        $book_title = Books::insertGetId([
            'title' => $books['title'],
            // ... author, description, category_id, added_by
        ]);
        $newId = $book_title;

        if (! $book_title) {
            $db_flag = true;
        } else {
            $number_of_issues = $books['number'];

            for ($i = 0; $i < $number_of_issues; $i++) {
                $issues = Issue::create(['book_id' => $newId, 'added_by' => $user_id]);
                if (! $issues) {
                    $db_flag = true;
                }
            }
        }

        if ($db_flag) {
            throw new \Exception('Invalid update data provided');
        }
    });

    return 'Books Added successfully to Database';
}
```

Depois:

```php
// BooksController
public function store(StoreBookRequest $request, AddBookService $books)
{
    $books->add($request->book(), Auth::id());

    return 'Books Added successfully to Database';
}

// AddBookService
public function add(array $data, int $userId): Books
{
    return DB::transaction(function () use ($data, $userId) {
        $book = Books::create([
            'title' => $data['title'],
            // ... author, description, category_id, added_by
        ]);

        $book->copies()->createMany(
            array_fill(0, $data['number'], ['added_by' => $userId])
        );

        return $book;
    });
}
```

O controller ficou com uma tarefa: receber o pedido e responder. A validação está no `StoreBookRequest`, e um dado inválido volta 422 em vez de 500. A flag `$db_flag` e o laço saíram, porque a transação já desfaz tudo quando um insert falha.

**Teste:** `tests/Unit/Services/AddBookServiceTest.php`, métodos `test_creates_book_with_its_available_copies` e `test_nothing_is_saved_when_a_copy_insert_fails`. Na rota, `tests/Feature/BooksTest.php`, método `test_store_creates_book_and_its_copies`.

## 3. Empréstimo com cláusulas de guarda (Enzo)

- **Autor e PR:** Enzo (`enzolima16`), [PR #7](https://github.com/gjoao11/library-management-system/pull/7).
- **Smell de origem:** Long Function, com `if/else` aninhado em cinco níveis. A regra de negócio do empréstimo estava no controller.
- **Refatoração aplicada:** Replace Nested Conditional with Guard Clauses (Substituir Condicional Aninhada por Cláusulas de Guarda) e Move Function. Cada regra virou uma guarda que lança exceção e sai, e o método foi para `IssueBookService::issue`.
- **Antes:** [`LogController.php` L57-L119](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/LogController.php#L57-L119).
- **Depois:** [`IssueBookService.php` L16-L61](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Services/IssueBookService.php#L16-L61) e [`LogController.php` L50-L63](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Http/Controllers/LogController.php#L50-L63).

Antes:

```php
$student = Student::find($studentID);

if ($student == null) {
    throw new \Exception('Invalid Student ID');
} else {
    $approved = $student->approved;

    if ($approved == 0) {
        throw new \Exception('Student still not approved by Admin Librarian');
    } else {
        // ... busca o max_allowed da categoria
        if ($books_issued >= $max_allowed) {
            throw new \Exception('Student cannot issue any more books');
        } else {
            $book = Issue::find($bookID);
            if ($book == null) {
                throw new \Exception('Invalid Book Issue ID');
            } else {
                $book_availability = $book->available_status;
                if ($book_availability != 1) {
                    throw new \Exception('Book not available for issue');
                } else {
                    DB::transaction(function () use ($bookID, $studentID) {
                        // ... grava o log, marca o exemplar, soma no aluno
                    });

                    return 'Successfully Issued';
                }
            }
        }
    }
}
```

Depois:

```php
$student = Student::lockForUpdate()->find($studentId);
if (! $student) {
    throw new DomainNotFoundException('Invalid Student ID');
}
if ($student->approved !== 1) {
    throw new BusinessRuleException('Student still not approved by Admin Librarian');
}

$category = StudentCategories::where('cat_id', '=', $student->category)->firstOrFail();
if ($student->books_issued >= $category->max_allowed) {
    throw new BusinessRuleException('Student cannot issue any more books');
}

$copy = Issue::lockForUpdate()->find($issueId);
if (! $copy) {
    throw new DomainNotFoundException('Invalid Book Issue ID');
}
if ($copy->available_status !== 1) {
    throw new BusinessRuleException('Book not available for issue');
}

// ... grava o log, marca o exemplar, soma no aluno
```

O caminho feliz deixou de ficar no quinto nível de indentação e passou a ser lido de cima para baixo. Cada regra ocupa um `if` curto, com a mesma mensagem de antes. As exceções de domínio fazem a resposta ser 404 ou 422, em vez de 500. O `lockForUpdate` dentro da transação evita que dois empréstimos simultâneos usem o mesmo exemplar.

**Teste:** `tests/Unit/Services/IssueBookServiceTest.php`, com um método por guarda: `test_throws_when_student_does_not_exist`, `test_throws_when_student_is_not_approved`, `test_throws_when_student_reached_category_limit`, `test_throws_when_copy_does_not_exist` e `test_throws_when_copy_is_unavailable`, além de `test_issues_available_copy_to_approved_student`. Na rota, `tests/Feature/LoanTest.php`, método `test_issues_available_copy_to_approved_student`.

## 4. Ficha do estudante sem N+1 (Manoel)

- **Autor e PR:** Manoel (`Manoelvsz`), [PR #8](https://github.com/gjoao11/library-management-system/pull/8).
- **Smell de origem:** Long Function, com consultas N+1. O `show` do controller fazia tudo: buscava o estudante, a categoria e o curso com `find` e, para cada empréstimo, fazia `Issue::find` e `Books::find` dentro do laço. Eram 4 consultas mais 2 por empréstimo. Era também o método com o maior NPath do sistema (16), com CCN 5, segundo o [`docs/metricas.md`](metricas.md). Um aluno inexistente lançava `\Exception`, que virava erro 500.
- **Refatoração aplicada:** Extract Class, porque a montagem da ficha saiu do controller para a classe nova `StudentService`, e Extract Function, com o método privado `issuedBooks`. O curso e a categoria vêm das relações `studentBranch()` e `studentCategory()` do model. O N+1 foi corrigido com duas consultas em lote (`whereIn` e `pluck`), e não com eager loading.
- **Antes:** [`StudentController.php` L73-L124](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/StudentController.php#L73-L124), com o N+1 em [L113-L119](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/StudentController.php#L113-L119).
- **Depois:** [`StudentService.php` L18-L94](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Services/StudentService.php#L18-L94), com as consultas em lote em [L83-L86](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Services/StudentService.php#L83-L86), e [`StudentController.php` L31-L39](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Http/Controllers/StudentController.php#L31-L39).

Antes:

```php
public function show($id)
{
    $student = Student::find($id);
    // ... troca os IDs de categoria e curso pelos nomes e trata rejeitado e pendente

    $student_issued_books = Logs::select('book_issue_id', 'issued_at')
        ->where('student_id', '=', $id)
        ->orderBy('created_at', 'desc')
        ->take($student->books_issued)
        ->get();

    foreach ($student_issued_books as $issued_book) {
        $issue = Issue::find($issued_book->book_issue_id);
        $book = Books::find($issue->book_id);
        $issued_book->name = $book->title;

        $issued_book->issued_at = date('d-M', $issued_book->issued_at);
    }

    $student->issued_books = $student_issued_books;

    return $student;
}
```

Depois:

```php
private function issuedBooks(int|string $id, int $booksIssued): Collection
{
    $issuedBooks = Logs::select('book_issue_id', 'issued_at')
        ->where('student_id', '=', $id)
        ->orderBy('created_at', 'desc')
        ->take($booksIssued)
        ->get();

    if ($issuedBooks->isEmpty()) {
        return $issuedBooks;
    }

    $bookIdByIssue = Issue::whereIn('issue_id', $issuedBooks->pluck('book_issue_id'))
        ->pluck('book_id', 'issue_id');
    $titleByBook = Books::whereIn('book_id', $bookIdByIssue->values())
        ->pluck('title', 'book_id');

    foreach ($issuedBooks as $issuedBook) {
        $issuedBook->name = $titleByBook[$bookIdByIssue[$issuedBook->book_issue_id]];
        $issuedBook->issued_at = date('d-M', $issuedBook->issued_at);
    }

    return $issuedBooks;
}
```

O custo da tela crescia com o número de livros emprestados, e o controller misturava HTTP com a montagem da resposta. Agora são no máximo 6 consultas, qualquer que seja o número de empréstimos. O controller ficou só com a chamada ao serviço e a `DomainNotFoundException`, que responde 404. A consulta dos empréstimos ficou igual à do legado de propósito, para não mudar quais livros aparecem. Pelo `docs/metricas.md`, o `show` foi de CCN 5 e NPath 16 para CCN 4 e NPath 8, e o `issuedBooks` tem CCN 3 e NPath 4.

**Teste:** `tests/Feature/StudentServiceTest.php`, método `test_number_of_queries_does_not_grow_with_the_number_of_loans`, que mede as consultas com 1 e com 5 empréstimos e exige o mesmo número, no máximo 6. O método `test_each_issued_book_gets_the_title_of_its_own_book` confere que cada empréstimo recebe o título do seu livro. O JSON de `GET /student/{id}` ficou igual ao anterior, e testes de caracterização como `test_show_approved_student_has_exactly_these_keys_in_this_order`, em `tests/Feature/StudentTest.php`, travam o formato.

## 5. Métodos vazios do StudentController (Manoel)

- **Autor e PR:** Manoel (`Manoelvsz`), [PR #18](https://github.com/gjoao11/library-management-system/pull/18).
- **Smell de origem:** Speculative Generality (Generalidade Especulativa). O `Route::resource('student', ...)` registrava sete rotas, e `store`, `edit` e `destroy` eram métodos vazios: `POST /student`, `GET /student/{id}/edit` e `DELETE /student/{id}` respondiam 200 com a página em branco. Nenhuma tela ou teste usava essas rotas. Elas confundiam quem lê o código e apareciam nas métricas.
- **Refatoração aplicada:** Remove Dead Code (Remover Código Morto). Os três métodos vazios saíram, junto com os comentários padrão de recurso, e a rota de recurso ficou só com as quatro ações usadas. No mesmo PR, o `update` trocou o `findOrFail` por `find` e `DomainNotFoundException`, como o `show`. Antes, o 404 trazia a mensagem interna do Laravel, `No query results for model [App\Models\Student] 999`, que mostra o nome da classe mesmo com o debug desligado.
- **Antes:** [`StudentController.php` L62-L65](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/StudentController.php#L62-L65), [L132-L135](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/StudentController.php#L132-L135), [L168-L171](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/StudentController.php#L168-L171), o `findOrFail` em [L147](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/StudentController.php#L147) e [`routes/web.php` L71-L72](https://github.com/gjoao11/library-management-system/blob/6e62b3e/routes/web.php#L71-L72).
- **Depois:** [`routes/web.php` L74-L76](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/routes/web.php#L74-L76) e [`StudentController.php` L31-L63](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Http/Controllers/StudentController.php#L31-L63), sem os três métodos e com o `update` respondendo só `{"message":"Invalid Student ID"}`.

Antes:

```php
// routes/web.php
Route::resource('student', StudentController::class);

// StudentController
public function store()
{
    //
}

public function edit($id)
{
    //
}

public function destroy($id)
{
    //
}
```

Depois:

```php
// routes/web.php
// Main students Controlller resource (só as rotas que as telas usam;
// store, edit e destroy nunca tiveram implementação)
Route::resource('student', StudentController::class)->only(['index', 'create', 'show', 'update']);

// StudentController: restam index, create, show, update e os métodos das telas
```

O controller e as rotas mostram só o que o sistema faz. As três rotas vazias deixaram de responder 200 com o corpo vazio: agora respondem 405 ou 404, como qualquer rota inexistente. Pelo `docs/metricas.md`, medindo `app/` com este PR, o PHPMD foi de 1 violação para 0, e os clones de PHP, de 3 para 0.

**Teste:** `tests/Feature/StudentTest.php`, método `test_resource_routes_without_implementation_no_longer_exist`, com o data provider `removedResourceRoutes`, que cobre `POST /student`, `GET /student/{id}/edit` e `DELETE /student/{id}`. O método `test_update_unknown_student_returns_only_the_domain_message` cobre a mensagem do 404. Com o código antigo, só esses 4 casos falham, e os outros 21 casos de `StudentTest` passam nas duas versões.

## 6. Métodos vazios do LogController (João)

- **Autor e PR:** João Gilberto (`gjoao11`), [PR #24](https://github.com/gjoao11/library-management-system/pull/24). O PR está aprovado, mas ainda não foi integrado ao `master`.
- **Smell de origem:** Speculative Generality. O `Route::resource('issue-log', ...)` registrava as rotas `create`, `show`, `update` e `destroy`, que apontavam para métodos vazios. Elas respondiam 200 com o corpo vazio, e nenhuma tela as chamava.
- **Refatoração aplicada:** Remove Dead Code. Os quatro métodos vazios saíram, e a rota passou de `->except(['edit'])` para `->only(['index', 'store'])`.
- **Antes:** [`LogController.php` L45-L89](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Http/Controllers/LogController.php#L45-L89) e [`routes/web.php` L85](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/routes/web.php#L85). Aqui o "Antes" é o `6ce9a2d`, base do PR, porque o `->except(['edit'])` só existe a partir dele. Os quatro métodos vazios já estavam iguais em `6e62b3e`, espalhados entre o `store` e o `edit` antigos.
- **Depois:** [`LogController.php` L45-L69](https://github.com/gjoao11/library-management-system/blob/73425b0/app/Http/Controllers/LogController.php#L45-L69), sem os quatro métodos, e [`routes/web.php` L84-L86](https://github.com/gjoao11/library-management-system/blob/73425b0/routes/web.php#L84-L86), no commit `73425b0` do PR. Este link depende do merge do PR #24: se o merge mudar o SHA, o link precisa ser atualizado.

Antes:

```php
// routes/web.php
Route::resource('issue-log', LogController::class)->except(['edit']);

// LogController
public function create()
{
    //
}

public function show($id)
{
    //
}

public function update($id)
{
    //
}

public function destroy($id)
{
    //
}
```

Depois:

```php
// routes/web.php
// Main Logs Controlller resource (só as rotas que as telas usam; create,
// show, update e destroy nunca tiveram implementação)
Route::resource('issue-log', LogController::class)->only(['index', 'store']);

// LogController: restam index, store, returnCopy e os métodos das telas
```

É a mesma refatoração do PR #18, aplicada aos empréstimos. O controller e as rotas mostram só o que o sistema faz. A mudança de comportamento é declarada: as rotas vazias passam de 200 com o corpo vazio para 404.

**Teste:** `tests/Feature/LoanTest.php`, método `test_resource_routes_without_implementation_no_longer_exist`, com o data provider `removedResourceRoutes`. Ele cobre `GET /issue-log/create`, `GET /issue-log/{id}`, `PUT` e `PATCH /issue-log/{id}` e `DELETE /issue-log/{id}`, todos com 404.

## Correção de defeito

Esta seção não é uma refatoração, porque muda o comportamento de propósito. Ela fica no documento porque o defeito foi achado durante a migração e tem teste de regressão.

### Devolução sempre em 15-Jan (João)

- **Autor e commit:** João Gilberto (`gjoao11`), commit [`3c05f23`](https://github.com/gjoao11/library-management-system/commit/3c05f23f073db3ca3fe90d1d968701d983e7e5b3), de 27/11/2026, dentro do [PR #1](https://github.com/gjoao11/library-management-system/pull/1).
- **Defeito:** a tela de empréstimos em andamento mostrava sempre "15-Jan" como data de devolução.
- **Antes:** [`app/controllers/LogController.php` L30-L31](https://github.com/gjoao11/library-management-system/blob/64e436a/app/controllers/LogController.php#L30-L31), no legado em Laravel 4.2 (tag `legacy-laravel-4.2`, commit `64e436a`). Como a correção entrou no PR #1, o `6e62b3e` já a contém, e por isso o "Antes" é o legado.
- **Depois:** [`LogController.php` L43-L45](https://github.com/gjoao11/library-management-system/blob/3c05f23f073db3ca3fe90d1d968701d983e7e5b3/app/Http/Controllers/LogController.php#L43-L45).

Antes:

```php
$logs[$i]['issued_at'] = date('d-M', $logs[$i]['issued_at']);
$logs[$i]['return_at'] = date('d-M', $logs[$i]['issued_at'] + 1209600);
```

Depois:

```php
$issued_timestamp = (int) $logs[$i]['issued_at'];
$logs[$i]['issued_at'] = date('d-M', $issued_timestamp);
$logs[$i]['return_at'] = date('d-M', $issued_timestamp + 1209600);
```

A primeira linha trocava o `issued_at` pelo texto formatado, por exemplo "27-Nov". A segunda somava 14 dias (1209600 s) a esse texto. O PHP converte "27-Nov" no número 27, então a conta dava 1209627 s, que é 15 de janeiro de 1970 no fuso UTC do sistema. Como o dia do mês vai de 1 a 31, a soma cai sempre em 15 de janeiro, e o resultado era sempre "15-Jan". No PHP 5.6 do legado, a conta não gerava aviso, e a tela mostrava a data errada. No PHP 8.5 do projeto, a conta ainda dá 1209627, mas emite o aviso `A non-numeric value encountered`. O Laravel transforma esse aviso em `ErrorException`, então a listagem responderia com erro 500. A correção guarda o timestamp inteiro e calcula as duas datas a partir dele. Um empréstimo em 20-Nov, por exemplo, mostra a devolução em 04-Dec.

**Teste:** `tests/Feature/LoanTest.php`, método `test_index_lists_open_loans_with_return_date_14_days_later`, que cria um empréstimo em 20/11/2026 e exige `issued_at` igual a "20-Nov" e `return_at` igual a "04-Dec".
