# Métricas do código (M3)

> Medição datada. O front medido aqui (o JavaScript de `public/static/custom/js/` e os templates Underscore) saiu ao longo da fase C do [`plano-evolucao.md`](plano-evolucao.md), do #39 ao #50: cada PR de tela tirou o script e os templates da sua tela, e o PR de limpeza (#50) tirou o resto. As views das telas foram reescritas no layout novo. Os números continuam valendo para os dois commits medidos.

Este documento mede o código em dois momentos: o "Antes", no commit `6e62b3e` (o sistema já em Laravel 13, antes da refatoração por módulos), e o "Depois", no commit `44bf310` (o `master` com a Fase 2 inteira). As medições valem para comparar o efeito das refatorações em complexidade, duplicação, tamanho de método e acoplamento.

Todas as ferramentas fazem análise estática: leem os arquivos sem executar o sistema. Por isso o resultado não depende do banco nem dos dados, só do código do commit medido.

## Ferramentas

| Ferramenta | Versão | O que mede |
|---|---|---|
| [phploc](https://github.com/sebastianbergmann/phploc) | 7.0.2 | Tamanho (linhas, classes, métodos) e complexidade média |
| [PHP Depend](https://pdepend.org/) | 3.1.0 | Complexidade e tamanho por método, acoplamento por classe |
| [PHPMD](https://phpmd.org/) | 3.0.0 | Regras de tamanho e de design (regras `codesize` e `design`) |
| [jscpd](https://github.com/kucherenko/jscpd) | 5.4.3 | Duplicação em PHP, JavaScript e Blade |

O phploc está arquivado pelo autor, mas continua funcionando e é a referência mais citada para tamanho de código PHP. O PHP Depend 3.1.0 imprime "PDepend 3.0.0" no cabeçalho da saída; a versão instalada pode ser conferida com `composer show` em `/tmp/metricas`. O PHP usado foi o 8.5, a mesma versão do Sail e do CI.

## Como repetir

Os comandos abaixo rodam dentro do contêiner do Sail, que já tem PHP 8.5, Composer e Node. As ferramentas ficam em `/tmp/metricas`, dentro do contêiner, para não entrarem no `composer.json` do projeto.

1. Instalar as ferramentas (uma vez por contêiner):

   ```bash
   sail bash -c 'mkdir -p /tmp/metricas && composer --working-dir=/tmp/metricas require --dev \
       phploc/phploc:7.0.2 pdepend/pdepend:3.1.0 phpmd/phpmd:3.0.0'
   ```

   O `sail bash` cria a pasta com o usuário `sail`, o mesmo que roda o Composer. Criada com `sail exec`, ela ficaria do `root` e o Composer não conseguiria escrever nela.

2. Extrair o commit medido para uma pasta própria. Assim não é preciso trocar de branch, e alterações locais não atrapalham. Use uma pasta por commit: extrair um commit por cima de outro deixa para trás arquivos que só existem no primeiro (o `app/Models/IssueLog.php`, por exemplo, existe no "Antes" e não no "Depois").

   ```bash
   C=6e62b3e        # "Antes"; para o "Depois", C=44bf310
   mkdir -p storage/metricas-$C
   git archive $C app public/static/custom/js resources/views | tar -x -C storage/metricas-$C
   ```

   A pasta fica dentro do projeto porque o contêiner só enxerga a pasta do projeto.

3. Medir:

   ```bash
   sail php /tmp/metricas/vendor/bin/phploc --log-json=/tmp/metricas/phploc-$C.json storage/metricas-$C/app
   sail php /tmp/metricas/vendor/bin/pdepend --summary-xml=/tmp/metricas/pdepend-$C.xml storage/metricas-$C/app
   sail php /tmp/metricas/vendor/bin/phpmd analyze storage/metricas-$C/app --format text --ruleset codesize --ruleset design
   sail npx -y jscpd@5.4.3 storage/metricas-$C/app --min-tokens 50
   sail npx -y jscpd@5.4.3 storage/metricas-$C/public/static/custom/js --min-tokens 50
   sail npx -y jscpd@5.4.3 storage/metricas-$C/resources/views --min-tokens 50
   ```

   - O phploc mostra o resumo na tela; a média de tamanho de método com casas decimais está no JSON (`methodLlocAvg`), porque a saída de texto corta a parte decimal.
   - O XML do PHP Depend fica dentro do contêiner (leia com `sail bash -c "cat /tmp/metricas/pdepend-$C.xml"`) e tem os números por classe e por método: atributos `ccn`, `ccn2`, `npath`, `loc`, `eloc`, `wmc`, `ca`, `ce` e `cbo`. As tabelas abaixo saíram dele.
   - O PHPMD termina com código de saída 2 quando encontra violações, o que é esperado.

4. Apagar a pasta temporária. Ela já está no `.gitignore` (`/storage/metricas-*`), então não entra num commit por engano, mas ocupa espaço e pode confundir a próxima medição:

   ```bash
   rm -rf storage/metricas-$C
   ```

O que foi medido: `app/` (PHP), `public/static/custom/js/` (o JavaScript do sistema, sem as bibliotecas de terceiros) e `resources/views/` (Blade e templates Underscore). Ficaram de fora `vendor/`, `tests/`, `database/` e as bibliotecas em `public/static/scripts/` e `public/static/bootstrap/`, porque não são código do grupo ou não são o alvo da refatoração.

### O que cada métrica significa

- **LLOC (linhas lógicas):** conta instruções, não linhas do arquivo; comentários, chaves e linhas em branco ficam de fora.
- **CCN (complexidade ciclomática):** o número de caminhos independentes dentro de um método. Começa em 1, e cada `if`, `elseif`, `for`, `foreach`, `while`, `case`, `catch` e `?:` soma um. Este documento usa a CCN do PHP Depend (atributo `ccn`), que não conta `&&` e `||`; a variante que conta é a `ccn2`.
- **NPath:** o número de caminhos possíveis de execução, que cresce de forma multiplicativa quando há decisões em sequência.
- **WMC:** a soma da complexidade dos métodos de uma classe. No PHP Depend, o atributo `wmc` soma a `ccn2`, por isso pode ficar 1 acima da soma da `ccn` quando a classe tem `&&` ou `||`.
- **CBO (acoplamento entre objetos):** quantas outras classes uma classe referencia, sejam do projeto (models, serviços) ou do framework (`Request`, `Auth`, `DB`, `BelongsTo`). **Ce** (acoplamento eferente) conta as dependências que saem da classe; **Ca** (acoplamento aferente) conta quantas classes do projeto dependem dela.

## Antes (`6e62b3e`)

### Tamanho (phploc, `app/`)

| Métrica | Valor |
|---|---|
| Linhas (LOC) | 1110 |
| Linhas sem comentário (NCLOC) | 982 |
| Linhas lógicas (LLOC) | 260 |
| Classes | 17 (7 controllers, 9 models, 1 provider) |
| Métodos | 45 |
| Tamanho médio de método | 3,6 LLOC |
| Maior método | 25 LLOC |

### Complexidade (PHP Depend, `app/`)

| Métrica | Valor | Ferramenta |
|---|---|---|
| CCN total (soma dos 45 métodos) | 82 | PHP Depend (`ccn`) |
| CCN média por método | 1,82 (82 ÷ 45) | PHP Depend (`ccn`) |
| CCN máxima de um método | 6 | PHP Depend e phploc |

Neste código a `ccn` e a `ccn2` só diferem em `BaseController::sortQuery` (5 e 6, por causa de um `&&`). O phploc também informa uma média, de 1,67, mas calcula de outro jeito. Para comparar Antes e Depois, use sempre a mesma linha da mesma ferramenta.

Todos os métodos com CCN 3 ou mais:

| Método | CCN | NPath | Linhas | Linhas executáveis |
|---|---:|---:|---:|---:|
| `LogController::store` | 6 | 6 | 63 | 48 |
| `StudentController::show` | 5 | 16 | 52 | 38 |
| `BooksController::store` | 5 | 8 | 43 | 33 |
| `BaseController::sortQuery` | 5 | 6 | 16 | 15 |
| `BooksController::edit` | 4 | 8 | 55 | 41 |
| `AccountController::postSignIn` | 4 | 6 | 36 | 27 |
| `BaseController::paginateQuery` | 3 | 4 | 12 | 11 |
| `StudentController::postRegistration` | 3 | 3 | 38 | 33 |
| `AccountController::postCreate` | 3 | 3 | 32 | 25 |
| `BooksController::show` | 3 | 3 | 23 | 17 |
| `BaseController::filterQuery` | 3 | 3 | 9 | 8 |

### Acoplamento (PHP Depend, `app/`)

Os models não referenciam nenhuma outra classe (Ce = 0), então a tabela mostra só os controllers, onde está o acoplamento.

| Controller | CBO | Ce | Ca | Métodos | WMC | Linhas |
|---|---:|---:|---:|---:|---:|---:|
| `BooksController` | 13 | 13 | 0 | 11 | 21 | 238 |
| `StudentController` | 11 | 11 | 0 | 12 | 19 | 228 |
| `LogController` | 9 | 9 | 0 | 9 | 16 | 177 |
| `AccountController` | 5 | 5 | 0 | 5 | 10 | 94 |
| `HomeController` | 3 | 3 | 2 | 2 | 2 | 24 |
| `BaseController` | 0 | 0 | 0 | 3 | 12 | 52 |

O `HomeController` é o único controller com Ca > 0: outros dois controllers criam um `new HomeController` só para buscar as listas de referência. O T0 removeu essa dependência com a classe `ReferenceLists`.

### Regras de tamanho e design (PHPMD, `app/`)

| Arquivo:linha | Regra | O que diz |
|---|---|---|
| `BooksController.php:16` | TooManyPublicMethods | 11 métodos públicos (limite 10) |
| `StudentController.php:14` | TooManyPublicMethods | 11 métodos públicos (limite 10) |
| `BooksController.php:40` | CountInLoopExpression | `count()` dentro da condição do `for` |
| `LogController.php:25` | CountInLoopExpression | `count()` dentro da condição do `for` |

### Duplicação (jscpd, blocos de 50 tokens ou mais)

| Área | Arquivos | Linhas | Clones | Linhas duplicadas | % |
|---|---:|---:|---:|---:|---:|
| `app/` | 16 | 1102 | 10 | 85 | 7,7% |
| `public/static/custom/js/` | 7 | 546 | 10 | 155 | 28,4% |
| `resources/views/` | 26 | 1167 | 14 | 248 | 21,3% |

Ao comparar com o "Depois", olhe o número de clones e de linhas duplicadas, e não só a porcentagem. A porcentagem cai quando entra código novo sem duplicação, mesmo que nenhum clone tenha sido removido. Foi o que aconteceu com o T0: o JavaScript passou de 28,4% para 25,2% porque o helper de AJAX aumentou o total de linhas, mas os 10 clones continuaram lá.

Onde a duplicação aparece:

- **PHP:** dos 10 clones, 6 são entre `BooksController` e `StudentController`, 3 são dentro do próprio `BooksController` e 1 é a lista de `use` no topo de `BooksController` e `LogController`. São blocos de comentário padrão dos métodos de resource (`@param int $id`, `@return Response`), métodos vazios (como `update` e `destroy`) e o começo dos métodos `render*`, que criam um `new HomeController`. É duplicação de esqueleto, não de regra de negócio.
- **JavaScript:** a mesma chamada AJAX com alerta de erro e opacidade repetida em cada tela; `script.mainpage.js` e `script.searchbook.js` repetem a busca de livros; `script.students.js` e `script.student-approval.js` repetem a listagem de estudantes. O helper de AJAX criado no T0 é o ponto de partida para remover isso nas tarefas da Fase 2.
- **Blade:** `account/index` e `layout/index` repetem o `<head>` e os `<script>` (29 e 17 linhas); `panel/approval` e `panel/students` repetem o filtro (34 linhas); os templates `allstudents_show` e `approvalstudents_show` são quase iguais (35 linhas).

## Depois (`44bf310`)

`44bf310` é o `master` com a Fase 1 e a Fase 2 inteiras: T0 (#4), M2 (#5), T1 (#11), E1 (#7), E2 (#12 e #14), M1 (#6, #8 e #9), J1 (#10) e o README (#15). O T0 e o M2 também mexeram em código medido (`app/`, JavaScript e views), então os números do "Depois" incluem o efeito deles. Foi medido com os mesmos comandos e as mesmas versões. Para conferir a receita, o "Antes" foi medido de novo na mesma rodada e deu exatamente os números da seção anterior.

Ficaram fora da medição os PRs que entraram ou foram abertos depois de `44bf310`; os números abaixo valem para esse commit:

- **#13 (T4, desligar o debug):** mexe em `.env.example`, `phpunit.xml`, testes, README e docs, e acrescenta 3 linhas em `script.common.js`; isso não cria nem remove clones (com ele, o JavaScript teria 498 linhas e 9,2% de duplicação, em vez de 495 e 9,3%).
- **#16 (remove `sortQuery` e `paginateQuery` do `BaseController`):** tira esses dois métodos da lista de métodos com CCN 3 ou mais.
- **#18 (rotas de estudantes):** remove os métodos vazios do `StudentController`; medindo `app/` com ele, a violação do PHPMD vai a 0 e os clones de PHP vão de 3 a 0.

### Resumo da comparação

| Métrica | Antes | Depois | Ferramenta |
|---|---:|---:|---|
| Linhas lógicas (LLOC) em `app/` | 260 | 228 | phploc |
| Classes / métodos | 17 / 45 | 29 / 78 | phploc |
| Tamanho médio de método | 3,6 LLOC | 2,0 LLOC | phploc (`methodLlocAvg`) |
| Maior método | 25 LLOC | 20 LLOC | phploc |
| CCN média por método | 1,82 | 1,45 | PHP Depend (`ccn`) |
| CCN máxima de um método | 6 | 6 | PHP Depend |
| Métodos com CCN 3 ou mais | 11 | 10 | PHP Depend |
| Maior NPath | 16 | 32 | PHP Depend |
| CBO somado dos controllers | 41 | 24 | PHP Depend |
| Violações do PHPMD | 4 | 1 | PHPMD |
| Clones em PHP | 10 (85 linhas) | 3 (18 linhas) | jscpd |
| Clones em JavaScript | 10 (155 linhas) | 3 (46 linhas) | jscpd |
| Clones em Blade | 14 (248 linhas) | 11 (140 linhas) | jscpd |

As médias por método (tamanho e CCN) caem em parte por diluição: dos 33 métodos a mais, muitos são pequenos e têm CCN 1, como as relações dos models, o `rules` e o `authorize` das Form Requests e os construtores das exceções. A melhora aparece de forma mais direta no maior método, na lista de métodos com CCN 3 ou mais, no tamanho e no acoplamento dos controllers e na duplicação.

### Tamanho (phploc, `app/`)

| Métrica | Antes | Depois |
|---|---:|---:|
| Linhas (LOC) | 1110 | 1282 |
| Linhas sem comentário (NCLOC) | 982 | 1146 |
| Linhas lógicas (LLOC) | 260 | 228 |
| Classes | 17 | 29 |
| Métodos | 45 | 78 |
| Tamanho médio de método | 3,6 LLOC | 2,0 LLOC |
| Maior método | 25 LLOC | 20 LLOC |

As 29 classes do "Depois" são 7 controllers (contando o `Controller` abstrato), 8 models (o `IssueLog`, que não era usado, saiu no E1), 6 serviços (contando o `ReferenceLists` do T0), 3 Form Requests, 4 exceções e 1 provider. O total de linhas cresceu porque a lógica saiu dos controllers para classes novas, cada uma com cabeçalho, `use` e comentários; as linhas lógicas, que contam só instruções, caíram de 260 para 228.

### Complexidade (PHP Depend, `app/`)

| Métrica | Antes | Depois |
|---|---:|---:|
| CCN total | 82 | 113 |
| CCN média por método | 1,82 (82 ÷ 45) | 1,45 (113 ÷ 78) |
| CCN máxima de um método | 6 | 6 |

O phploc informa médias de 1,67 (Antes) e 1,41 (Depois); como dito acima, compare sempre a mesma ferramenta. A CCN total subiu porque há mais métodos; a média por método caiu. No "Depois", `ccn` e `ccn2` diferem em `BaseController::sortQuery` (5 e 6) e em `CopyDetailsService::show` (4 e 5).

Todos os métodos com CCN 3 ou mais:

| Método | CCN | NPath | Linhas | Linhas executáveis |
|---|---:|---:|---:|---:|
| `IssueBookService::issue` | 6 | 32 | 46 | 33 |
| `BaseController::sortQuery` | 5 | 6 | 16 | 15 |
| `CopyDetailsService::show` | 4 | 12 | 25 | 20 |
| `StudentService::show` | 4 | 8 | 40 | 28 |
| `IssueBookService::returnCopy` | 4 | 8 | 28 | 23 |
| `StudentService::issuedBooks` | 3 | 4 | 24 | 19 |
| `BaseController::paginateQuery` | 3 | 4 | 12 | 11 |
| `AccountController::postCreate` | 3 | 3 | 32 | 25 |
| `BaseController::filterQuery` | 3 | 3 | 9 | 8 |
| `AppServiceProvider::fillMissing` | 3 | 3 | 8 | 7 |

O que mudou nos métodos que eram os mais complexos:

- `LogController::store` (CCN 6, 63 linhas) virou `IssueBookService::issue` (CCN 6, 46 linhas). A CCN é a mesma porque as cinco condições da regra de empréstimo continuam existindo, mas os `if/else` aninhados viraram cláusulas de guarda (*Replace Nested Conditional with Guard Clauses*). O NPath subiu de 6 para 32 por um efeito da própria métrica: o PHP Depend multiplica os caminhos de `if`s em sequência (2 × 2 × 2 × 2 × 2 = 32), mesmo quando cada um termina o método com uma exceção, enquanto `if`s aninhados somam. Na prática, os caminhos possíveis continuam sendo 6 (uma saída por condição mais o empréstimo); o número alto não indica código mais difícil de ler.
- `StudentController::show` (CCN 5, NPath 16) virou `StudentService::show` (CCN 4, NPath 8) mais `StudentService::issuedBooks` (CCN 3, NPath 4), já sem o N+1.
- `BooksController::store` (CCN 5), `BooksController::edit` (CCN 4) e `AccountController::postSignIn` (CCN 4) saíram da lista: a lógica foi para `AddBookService`, `CopyDetailsService` e `AuthService`, e a validação para Form Requests.

### Acoplamento (PHP Depend, `app/`)

| Controller | CBO antes | CBO depois | WMC antes | WMC depois | Linhas antes | Linhas depois |
|---|---:|---:|---:|---:|---:|---:|
| `BooksController` | 13 | 5 | 21 | 8 | 238 | 57 |
| `StudentController` | 11 | 6 | 19 | 14 | 228 | 139 |
| `LogController` | 9 | 5 | 16 | 11 | 177 | 90 |
| `AccountController` | 5 | 8 | 10 | 9 | 94 | 75 |
| `HomeController` | 3 | 0 | 2 | 1 | 24 | 7 |
| `BaseController` | 0 | 0 | 12 | 12 | 52 | 52 |
| **Soma** | **41** | **24** | **80** | **55** | **813** | **420** |

O acoplamento dos controllers caiu 41% (CBO somado de 41 para 24), e as linhas deles quase pela metade (813 para 420). O `HomeController` deixou de ser usado por outros controllers (Ca 2 → 0). A exceção é o `AccountController`, que subiu de 5 para 8: ele passou a referenciar o `AuthService`, a `SignInRequest` e a `InvalidCredentialsException`, que são dependências explícitas de coisas que antes ficavam dentro dele.

O acoplamento não sumiu, mudou de lugar: os serviços concentram as dependências que estavam nos controllers.

| Serviço | CBO |
|---|---:|
| `IssueBookService` | 8 |
| `StudentService` | 5 |
| `CopyDetailsService` | 4 |
| `ReferenceLists` | 4 |
| `AddBookService` | 2 |
| `AuthService` | 2 |

Os models também passaram a ter Ce > 0 (`Books` 5, `Issue` 4, `Student` 4, `Categories` 2, `Logs` 2), porque agora declaram relações (os models relacionados e os tipos `HasMany` e `BelongsTo`) e escopos (`Builder`), em vez de cada controller buscar os registros relacionados com `find`.

### Regras de tamanho e design (PHPMD, `app/`)

| Arquivo:linha | Regra | O que diz |
|---|---|---|
| `StudentController.php:11` | TooManyPublicMethods | 11 métodos públicos (limite 10) |

Das quatro violações do "Antes", três sumiram: o `BooksController` ficou com 8 métodos, e os dois `count()` dentro de `for` saíram junto com os laços que faziam N+1. A que sobrou conta os métodos vazios `store`, `edit` e `destroy` do `StudentController`, que existem só porque o `Route::resource('student', ...)` registra essas rotas.

### Duplicação (jscpd, blocos de 50 tokens ou mais)

| Área | Arquivos | Linhas | Clones antes | Clones depois | Linhas duplicadas antes | Linhas duplicadas depois | % antes | % depois |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| `app/` | 24 | 1234 | 10 | 3 | 85 | 18 | 7,7% | 1,5% |
| `public/static/custom/js/` | 8 | 495 | 10 | 3 | 155 | 46 | 28,4% | 9,3% |
| `resources/views/` | 30 | 1080 | 14 | 11 | 248 | 140 | 21,3% | 13,0% |

As colunas "Arquivos" e "Linhas" são do "Depois". Aqui a queda é real, e não efeito de mais linhas no total: o número de clones e de linhas duplicadas caiu nas três áreas, e o JavaScript ficou com menos linhas do que tinha (546 → 495).

Onde a duplicação ainda aparece:

- **PHP:** os 3 clones são o bloco de comentário padrão (`@param int $id`, `@return Response`) dos métodos de resource do `StudentController`, ligando `show` (linha 55) a `edit` (71), `show` a `update` (82) e `update` a `destroy` (109). Tirar os métodos vazios com `Route::resource(...)->only([...])` resolveria a violação do PHPMD e 2 dos 3 clones; o terceiro, entre os comentários de `show` e `update`, só some removendo ou reescrevendo esses comentários padrão.
- **JavaScript:** `script.mainpage.js` e `script.searchbook.js` ainda repetem a busca de livros, `script.addbook.js` e `script.searchbook.js` repetem a montagem da tabela, e o `script.mainpage.js` repete dentro de si as buscas de exemplar e de estudante.
- **Blade:** os formulários de `account/create` e `account/signin`; a barra de navegação das contas e a do painel; em `panel/approval` e `panel/students`, o cabeçalho da tabela (as seis primeiras colunas são iguais; os filtros e as colunas das linhas já viraram partials no M1) e o fim da página com a linha "Loading..." e os scripts, trecho que `panel/allbook` também repete; os templates Underscore `allbooks_show` e `search_book`, que repetem a linha do livro (ID, título, autor, descrição e categoria); a busca de livros de `panel/index` e `public/book-search`; os formulários de busca dentro de `panel/index`; e dois blocos repetidos dentro de `panel/issue-return` e entre ela e `panel/logs`.

### Conclusão

As refatorações melhoraram o que a divisão pedia para medir:

- **Tamanho de método:** o maior método caiu de 25 para 20 linhas lógicas, e a média de 3,6 para 2,0 (em parte por diluição, como explicado no resumo).
- **Complexidade:** a média por método caiu de 1,82 para 1,45, e os métodos com CCN 3 ou mais passaram de 11 para 10. A máxima ficou em 6: a regra de empréstimo tem cinco condições e continua tendo, só que agora num serviço com cláusulas de guarda e testes próprios.
- **Acoplamento:** os controllers ficaram com quase metade das linhas (813 → 420) e 41% menos acoplamento (CBO somado de 41 para 24).
- **Duplicação:** os 34 clones de PHP, JavaScript e Blade viraram 17, e as linhas duplicadas foram de 488 para 204.

Os pontos que pioraram têm explicação no próprio desenho: o NPath do `IssueBookService::issue` sobe por causa de como a métrica trata `if`s em sequência, e o CBO do `AccountController` e dos serviços cresce porque as dependências deixaram de ficar escondidas dentro dos métodos.
