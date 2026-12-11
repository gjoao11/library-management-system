<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BooksController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| O CSRF não é mais um grupo explícito: o middleware do grupo `web` já
| valida o token em todo POST/PUT/PATCH/DELETE (no 4.2 só os três POSTs
| abaixo eram protegidos, pelo filtro `csrf`).
|
| Os redirecionamentos dos middlewares `auth` e `guest` (antes, filtros
| em app/filters.php) estão configurados em bootstrap/app.php.
|
*/

// Página de exemplo do layout novo (fase B). Sai na fase C.
Route::view('/ui-exemplo', 'ui-exemplo')->name('ui-exemplo');

// Unauthenticated group
Route::middleware('guest')->group(function () {

    // Sign in (POST)
    Route::post('/sign-in', [AccountController::class, 'postSignIn'])->name('account-sign-in-post');

    // Student registration (POST)
    Route::post('/student-registration', [StudentController::class, 'postRegistration'])->name('student-registration-post');

    // Sign in (GET)
    Route::get('/sign-in', [AccountController::class, 'getSignIn'])->name('account-sign-in');

    // Student Registeration form
    Route::get('/student-registration', [StudentController::class, 'getRegistration'])->name('student-registration');
});

// Busca pública de livros: aberta a visitantes e ao bibliotecário logado
Route::get('/book', [BooksController::class, 'searchBook'])->name('search-book');

// Listagem do catálogo, pública. A busca (show) fica no fim do arquivo.
Route::resource('books', BooksController::class)->only(['index']);

// Authenticated group
Route::middleware('auth')->group(function () {

    // Home Page of Control Panel
    Route::get('/', [HomeController::class, 'home'])->name('home');

    // Render Add Books panel
    Route::get('/add-books', [BooksController::class, 'renderAddBooks'])->name('add-books');

    // Render All Books panel
    Route::get('/all-books', [BooksController::class, 'renderAllBooks'])->name('all-books');

    // Cadastro de livros (POST /books) e detalhes do exemplar (GET /books/{id}/edit,
    // que mostra quem está com ele), só para o bibliotecário logado
    // O id do exemplar é sempre número, para "/edit" não ser confundido com parte de uma busca.
    Route::resource('books', BooksController::class)->only(['store', 'edit'])->where(['book' => '[0-9]+']);

    // Students
    Route::get('/registered-students', [StudentController::class, 'renderStudents'])->name('registered-students');

    // Render students approval panel
    Route::get('/students-for-approval', [StudentController::class, 'renderApprovalStudents'])->name('students-for-approval');

    // Main students Controlller resource (só as rotas que as telas usam;
    // store, edit e destroy nunca tiveram implementação)
    Route::resource('student', StudentController::class)->only(['index', 'create', 'show', 'update']);

    // Issue Logs
    Route::get('/issue-return', [LogController::class, 'renderIssueReturn'])->name('issue-return');

    // Render logs panel
    Route::get('/currently-issued', [LogController::class, 'renderLogs'])->name('currently-issued');

    // Main Logs Controlller resource (só as rotas que as telas usam; create,
    // show, update e destroy nunca tiveram implementação)
    Route::resource('issue-log', LogController::class)->only(['index', 'store']);

    // Devolução de exemplar via POST (substitui o GET /issue-log/{id}/edit)
    Route::post('/issue-log/{id}/return', [LogController::class, 'returnCopy'])->name('issue-log-return');

    // Sign out (POST)
    Route::post('/sign-out', [AccountController::class, 'postSignOut'])->name('account-sign-out');

    // Criação de contas de bibliotecário, só para o administrador (antes era pública)
    Route::middleware('admin')->group(function () {
        Route::get('/create', [AccountController::class, 'getCreate'])->name('account-create');
        Route::post('/create', [AccountController::class, 'postCreate'])->name('account-create-post');
    });
});

// Busca de livros, pública (só a página inicial usa; a busca pública /book não). O termo
// pode ter "/" (por exemplo "Entrada/Saída"), por isso aceita qualquer texto. Fica
// por último para não engolir GET /books/{id}/edit.
Route::get('/books/{book}', [BooksController::class, 'show'])->where('book', '.+')->name('books.show');
