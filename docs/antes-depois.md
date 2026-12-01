# Pares Antes e Depois das refatorações

Este documento reúne um ou mais pares Antes/Depois de cada membro do grupo. O "Antes" é o commit `6e62b3e`: o código legado já migrado para o Laravel 13 e ainda sem as refatorações. O "Depois" é o `master` no commit `6ce9a2d`. Os links apontam para esses dois commits, e não para uma branch, para que continuem válidos.

Os nomes das refatorações e dos smells seguem o catálogo de Martin Fowler, *Refactoring: Improving the Design of Existing Code*, 2ª edição (2018). O nome fica em inglês, com a tradução entre parênteses na primeira vez.

Cada par traz o smell de origem, a refatoração aplicada, um trecho curto de código e o teste que garante o comportamento no `master`.

## Resumo

| Pessoa | PR | Smell | Refatoração | Teste |
|---|---|---|---|---|
| Tony | [#4](https://github.com/gjoao11/library-management-system/pull/4) | Duplicated Code | Extract Class, Move Function | `ReferenceListsTest` |
| Tony | [#11](https://github.com/gjoao11/library-management-system/pull/11) | Long Function | Extract Function, Move Function | `AddBookServiceTest`, `BooksTest` |
| Enzo | [#7](https://github.com/gjoao11/library-management-system/pull/7) | Long Function, condicional aninhada | Replace Nested Conditional with Guard Clauses, Move Function | `IssueBookServiceTest`, `LoanTest` |
| Manoel | [#8](https://github.com/gjoao11/library-management-system/pull/8) | Long Function, consultas N+1 | Move Function, Extract Function | `StudentServiceTest`, `StudentTest` |
| Manoel | [#18](https://github.com/gjoao11/library-management-system/pull/18) | Speculative Generality | Remove Dead Code | `StudentTest` |
| João | a definir | a definir | a definir | a definir |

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
- **Smell de origem:** Long Function no `show` do controller, com consultas N+1: duas consultas por empréstimo dentro do laço (`Issue::find` e `Books::find`).
- **Refatoração aplicada:** Move Function, do controller para `StudentService::show`, e Extract Function, com o método privado `issuedBooks`. O N+1 foi corrigido com duas consultas em lote (`whereIn` e `pluck`), e o curso e a categoria passaram a vir das relações do model.
- **Antes:** [`StudentController.php` L73-L124](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/StudentController.php#L73-L124), com o N+1 em [L113-L119](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/StudentController.php#L113-L119).
- **Depois:** [`StudentService.php` L18-L94](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Services/StudentService.php#L18-L94) e [`StudentController.php` L31-L39](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Http/Controllers/StudentController.php#L31-L39).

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

O título dos livros custava duas consultas por empréstimo e agora custa duas no total, qualquer que seja o número de empréstimos. O controller ficou só com a resposta, e o estudante inexistente volta 404 com a mensagem de domínio. A consulta dos empréstimos ficou igual à do legado de propósito, para não mudar quais livros aparecem.

**Teste:** `tests/Feature/StudentServiceTest.php`, métodos `test_number_of_queries_does_not_grow_with_the_number_of_loans` e `test_each_issued_book_gets_the_title_of_its_own_book`. O formato da resposta é conferido em `tests/Feature/StudentTest.php`, método `test_show_approved_student_has_exactly_these_keys_in_this_order`.

## 5. Métodos vazios do StudentController (Manoel)

- **Autor e PR:** Manoel (`Manoelvsz`), [PR #18](https://github.com/gjoao11/library-management-system/pull/18).
- **Smell de origem:** Speculative Generality (Generalidade Especulativa). O `Route::resource` registrava sete rotas, e três delas apontavam para métodos vazios, que respondiam 200 sem fazer nada.
- **Refatoração aplicada:** Remove Dead Code (Remover Código Morto). Os métodos `store`, `edit` e `destroy` saíram, e a rota de recurso ficou só com as quatro ações usadas.
- **Antes:** [`StudentController.php` L62-L65](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/StudentController.php#L62-L65), [L132-L135](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/StudentController.php#L132-L135), [L168-L171](https://github.com/gjoao11/library-management-system/blob/6e62b3e/app/Http/Controllers/StudentController.php#L168-L171) e [`routes/web.php` L71-L72](https://github.com/gjoao11/library-management-system/blob/6e62b3e/routes/web.php#L71-L72).
- **Depois:** [`routes/web.php` L74-L76](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/routes/web.php#L74-L76) e [`StudentController.php`](https://github.com/gjoao11/library-management-system/blob/6ce9a2d/app/Http/Controllers/StudentController.php), sem os três métodos.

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

O controller e as rotas mostram só o que o sistema faz. As três rotas vazias deixaram de responder 200 com o corpo vazio: agora respondem 405 ou 404, como qualquer rota inexistente.

**Teste:** `tests/Feature/StudentTest.php`, método `test_resource_routes_without_implementation_no_longer_exist`, que cobre `POST /student`, `GET /student/{id}/edit` e `DELETE /student/{id}`.

## 6. João

Par do João: a definir (sugestão: Remove Dead Code nos métodos vazios do `LogController`).
