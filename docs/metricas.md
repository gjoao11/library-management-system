# Métricas do código (M3)

Este documento mede o código em dois momentos: o "Antes", no commit `6e62b3e` (o sistema já em Laravel 13, antes da refatoração por módulos), e o "Depois", no `master` final. As medições valem para comparar o efeito das refatorações em complexidade, duplicação, tamanho de método e acoplamento.

Todas as ferramentas fazem análise estática: leem os arquivos sem executar o sistema. Por isso o resultado não depende do banco nem dos dados, só do código do commit medido.

## Ferramentas

| Ferramenta | Versão | O que mede |
|---|---|---|
| [phploc](https://github.com/sebastianbergmann/phploc) | 7.0.2 | Tamanho (linhas, classes, métodos) e complexidade média |
| [PHP Depend](https://pdepend.org/) | 3.1.0 | Complexidade e tamanho por método, acoplamento por classe |
| [PHPMD](https://phpmd.org/) | 3.0.0 | Regras de tamanho e de design (regras `codesize` e `design`) |
| [jscpd](https://github.com/kucherenko/jscpd) | 5.4.3 | Duplicação em PHP, JavaScript e Blade |

O phploc está arquivado pelo autor, mas continua funcionando e é a referência mais citada para tamanho de código PHP. O PHP usado foi o 8.5, a mesma versão do Sail e do CI.

## Como repetir

Os comandos abaixo rodam dentro do contêiner do Sail, que já tem PHP 8.5, Composer e Node. As ferramentas ficam em `/tmp/metricas`, dentro do contêiner, para não entrarem no `composer.json` do projeto.

1. Instalar as ferramentas (uma vez por contêiner):

   ```bash
   sail bash -c 'mkdir -p /tmp/metricas && composer --working-dir=/tmp/metricas require --dev \
       phploc/phploc:7.0.2 pdepend/pdepend:3.1.0 phpmd/phpmd:3.0.0'
   ```

   O `sail bash` cria a pasta com o usuário `sail`, o mesmo que roda o Composer. Criada com `sail exec`, ela ficaria do `root` e o Composer não conseguiria escrever nela.

2. Extrair o commit medido para uma pasta temporária. Assim não é preciso trocar de branch, e alterações locais não atrapalham. Para o "Antes":

   ```bash
   mkdir -p storage/metricas-antes
   git archive 6e62b3e app public/static/custom/js resources/views | tar -x -C storage/metricas-antes
   ```

   A pasta fica dentro do projeto porque o contêiner só enxerga a pasta do projeto. Para o "Depois", troque `6e62b3e` pelo commit do `master` final.

3. Medir:

   ```bash
   sail php /tmp/metricas/vendor/bin/phploc storage/metricas-antes/app
   sail php /tmp/metricas/vendor/bin/pdepend --summary-xml=/tmp/metricas/pdepend.xml storage/metricas-antes/app
   sail php /tmp/metricas/vendor/bin/phpmd analyze storage/metricas-antes/app --format text --ruleset codesize --ruleset design
   sail npx -y jscpd@5.4.3 storage/metricas-antes/app --min-tokens 50
   sail npx -y jscpd@5.4.3 storage/metricas-antes/public/static/custom/js --min-tokens 50
   sail npx -y jscpd@5.4.3 storage/metricas-antes/resources/views --min-tokens 50
   ```

   O `/tmp/metricas/pdepend.xml` fica dentro do contêiner (leia com `sail bash -c 'cat /tmp/metricas/pdepend.xml'`) e tem os números por classe e por método (atributos `ccn`, `ccn2`, `npath`, `loc`, `eloc`, `ca`, `ce` e `cbo`). As tabelas abaixo saíram dele. O PHPMD termina com código de saída 2 quando encontra violações, o que é esperado.

4. Apagar a pasta temporária, para ela não entrar num commit por engano:

   ```bash
   rm -rf storage/metricas-antes
   ```

O que foi medido: `app/` (PHP), `public/static/custom/js/` (o JavaScript do sistema, sem as bibliotecas de terceiros) e `resources/views/` (Blade e templates Underscore). Ficaram de fora `vendor/`, `tests/`, `database/` e as bibliotecas em `public/static/scripts/` e `public/static/bootstrap/`, porque não são código do grupo ou não são o alvo da refatoração.

## Antes (`6e62b3e`)

### Tamanho (phploc, `app/`)

| Métrica | Valor |
|---|---|
| Linhas (LOC) | 1110 |
| Linhas sem comentário (NCLOC) | 982 |
| Linhas lógicas (LLOC) | 260 |
| Classes | 17 (7 controllers, 9 models, 1 provider) |
| Métodos | 45 |
| Tamanho médio de método | 3 LLOC |
| Maior método | 25 LLOC |

### Complexidade (phploc e PHP Depend, `app/`)

Complexidade ciclomática (CCN) é o número de caminhos independentes dentro de um método: começa em 1, e cada `if`, `elseif`, `for`, `foreach`, `while`, `case`, `catch` e `?:` soma um. Esta é a CCN do PHP Depend (atributo `ccn`), que não conta `&&` e `||`; a variante que conta é a `ccn2`. Neste código as duas só diferem em `BaseController::sortQuery` (5 e 6, por causa de um `&&`). NPath é o número de caminhos possíveis de execução, que cresce de forma multiplicativa quando há decisões em sequência.

| Métrica | Valor | Ferramenta |
|---|---|---|
| CCN total (soma dos 45 métodos) | 82 | PHP Depend (`ccn`) |
| CCN média por método | 1,82 (82 ÷ 45) | PHP Depend (`ccn`) |
| CCN máxima de um método | 6 | PHP Depend e phploc |

O phploc também informa uma média, de 1,67, mas calcula de outro jeito. Para comparar Antes e Depois, use sempre a mesma linha da mesma ferramenta.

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

CBO (acoplamento entre objetos) é quantas outras classes do sistema uma classe usa. Ce (acoplamento eferente) conta as dependências que saem da classe, e Ca (acoplamento aferente) conta quantas classes dependem dela. Os models não usam nenhuma outra classe (Ce = 0), então a tabela mostra só os controllers, onde está o acoplamento.

| Controller | CBO | Ce | Ca | Métodos | Soma da CCN (WMC) | Linhas |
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

## Depois (`master` final)

A preencher quando os PRs da Fase 2 (T1, E1, E2 e M1) estiverem no `master`, com os mesmos comandos e as mesmas versões.
