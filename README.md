# Library Management System

Sistema de gerenciamento de biblioteca: painel para o bibliotecário cadastrar livros, aprovar estudantes e controlar empréstimos e devoluções, além de páginas públicas de busca de livros e cadastro de estudantes.

Este repositório é um fork de [prabhakar267/library-management-system](https://github.com/prabhakar267/library-management-system), usado no trabalho **"Evolução e Modernização de um Sistema Legado"** (UCSAL). O sistema foi atualizado de Laravel 4.2 para Laravel 13 e está sendo refatorado.

| | Legado (tag `legacy-laravel-4.2`) | Atual |
|---|---|---|
| PHP | 5.6 | 8.5 |
| Laravel | 4.2.22 | 13 |
| MySQL | 5.7 | 8.4 |
| Ambiente | instalação manual (XAMPP, mcrypt) | Docker (Laravel Sail) |
| Testes | nenhum | testes de caracterização + CI |

No front-end, o jQuery foi atualizado do 1.9.1 para o 3.8.0 e o Underscore.js do 1.8.3 para o 1.13.8, e o jQuery UI, que nenhuma tela usava, foi removido. O Bootstrap 2.2.2 continua, e o visual e o comportamento das telas permanecem os mesmos. Os detalhes estão em [`docs/mudancas-bibliotecas.md`](docs/mudancas-bibliotecas.md).

As telas novas (fase C do [`docs/plano-evolucao.md`](docs/plano-evolucao.md)) usam outro layout, `x-layouts.app`, com Tailwind CSS 4, DaisyUI, Alpine.js e ícones Lucide, gerados pelo Vite. As telas antigas não carregam esses arquivos, porque DaisyUI e Bootstrap usam as mesmas classes.

## Pré-requisitos

- **Docker** com o motor rodando (`docker info` deve responder).
- **Git**.
- No **Windows**: WSL2, com o repositório clonado **dentro do WSL** (`~/...`), e não em `/mnt/c/...`. Em `/mnt/c`, o Sail fica muito lento e as permissões dos scripts quebram.

PHP e Composer locais **não** são necessários: tudo roda em contêineres.

## Primeira execução

1. Clonar e entrar na pasta:

   ```bash
   git clone git@github.com:gjoao11/library-management-system.git
   cd library-management-system
   ```

2. Instalar as dependências com um contêiner temporário. O `vendor/bin/sail` só passa a existir depois disso:

   ```bash
   docker run --rm \
       -u "$(id -u):$(id -g)" \
       -v "$(pwd):/var/www/html" \
       -w /var/www/html \
       laravelsail/php84-composer:latest \
       composer install --ignore-platform-reqs
   ```

   Se você tem PHP 8.3+ e Composer instalados, basta `composer install`.

3. Criar o `.env` e subir os contêineres. Na primeira vez, o Docker constrói a imagem, o que demora alguns minutos:

   ```bash
   cp .env.example .env
   ./vendor/bin/sail up -d
   ```

   O `.env.example` vem com `APP_DEBUG=false`. Para ver o erro completo localmente, basta pôr `APP_DEBUG=true` no `.env`.

4. Gerar a chave da aplicação e criar o banco com os dados de demonstração:

   ```bash
   ./vendor/bin/sail artisan key:generate
   ./vendor/bin/sail artisan migrate:fresh --seed
   ```

5. Instalar as dependências do front e gerar o build. O Node roda dentro do contêiner, então não precisa estar instalado na máquina:

   ```bash
   ./vendor/bin/sail npm ci
   ./vendor/bin/sail npm run build
   ```

   Sem o build, as telas do layout novo dão erro (`Vite manifest not found`). As telas antigas funcionam sem ele.

6. Abrir http://localhost:8080 e entrar com `bibliotecario` / `DemoBiblioteca123`.

   Essa conta é a de administrador: só ela vê o item "Create librarian account" no menu e cria as contas dos outros bibliotecários. Num banco que já existia antes do papel de administrador, rode `sail artisan migrate` e promova uma conta com `sail artisan app:make-admin {username}`.

As credenciais e todos os dados de demonstração são fictícios e servem só para uso local. Eles são os mesmos do ambiente do legado (`legacy/seed/data.php`), para que as duas versões mostrem telas idênticas.

### Portas

| Serviço | Endereço |
|---|---|
| Aplicação | http://localhost:8080 (`APP_PORT`) |
| MySQL | `localhost:3308` (`FORWARD_DB_PORT`), usuário `sail`, senha `password` |

Se alguma porta estiver em uso, troque o valor no `.env`.

## Dia a dia

Crie um atalho para não digitar `./vendor/bin/sail` toda vez:

```bash
alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'   # bash/zsh
abbr -a sail vendor/bin/sail                                          # fish
```

| Comando | Para quê |
|---|---|
| `sail up -d` / `sail stop` | Subir / parar os contêineres |
| `sail artisan ...` | Comandos do Artisan |
| `sail composer ...` | Composer dentro do contêiner |
| `sail npm ci` | Instalar as dependências do front a partir do `package-lock.json` |
| `sail npm run dev` | Servidor do Vite com recarga automática, para mexer nas telas novas (porta 5173) |
| `sail npm run build` | Gerar o build do front em `public/build` |
| `sail artisan migrate:fresh --seed` | Recriar o banco com os dados de demonstração (**apaga tudo**) |
| `sail artisan app:make-admin {username}` | Dar o papel de administrador a uma conta (`--revoke` tira) |
| `sail test` | Rodar os testes |
| `sail pint` | Formatar o código |
| `sail mysql` | Abrir o cliente do MySQL |

## Testes e estilo

```bash
sail test           # testes de feature, no banco MySQL "testing"
sail pint --test    # confere a formatação sem alterar nada
sail pint           # formata
```

- Os testes são **de caracterização**: registram o comportamento atual do sistema, inclusive o estranho, para que a refatoração não mude nada sem querer. Se um teste quebrar porque o comportamento mudou **de propósito**, atualize o teste no mesmo PR e explique a mudança na descrição.
- Eles rodam no banco `testing`, separado do `laravel`, então rodar os testes não apaga os dados usados no navegador.
- O CI (GitHub Actions) roda o Pint, os testes e o build do front em todo PR, com PHP 8.5, MySQL 8.4 e Node 24 (a mesma versão do Sail). Os checks são obrigatórios para o merge.
- Para instalar um pacote do front, use `sail npm install pacote` e faça commit do `package-lock.json` junto. O CI usa `npm ci`, que falha se o lock não bater com o `package.json`.

## Como contribuir

1. Crie uma branch a partir do `master` atualizado:

   ```bash
   git switch master && git pull
   git switch -c tipo/descricao-curta     # ex.: refactor/livros-service
   ```

2. Faça commits pequenos, no formato [Conventional Commits](https://www.conventionalcommits.org/pt-br/) (`feat:`, `fix:`, `refactor:`, `test:`, `docs:` etc.).

3. Antes do push, rode `sail pint` e `sail test`.

4. Abra o PR **para este repositório**. Como ele é um fork, o GitHub sugere o repositório original (`prabhakar267/library-management-system`) como base: troque o seletor de base para `gjoao11/library-management-system`, branch `master`.

5. O `master` é protegido:
   - o merge só acontece via PR, com **1 aprovação** de outra pessoa do grupo e o CI verde;
   - o merge é feito com **"Create a merge commit"**, porque squash e rebase estão desabilitados para preservar o histórico.

### `git blame`

O commit que formatou o código todo com o Pint está listado em `.git-blame-ignore-revs`. O GitHub já o ignora. No seu clone, rode uma vez:

```bash
git config blame.ignoreRevsFile .git-blame-ignore-revs
```

## Versão legada

O sistema original (Laravel 4.2, PHP 5.6, MySQL 5.7) roda em Docker a partir da tag `legacy-laravel-4.2`, para comparação e demonstração lado a lado. Veja [`legacy/README.md`](legacy/README.md).

Ele roda em http://127.0.0.1:8081 e pode ficar no ar junto com a versão atual.

## Funcionalidades

- **Acesso público:** busca de livros e formulário de cadastro de estudante.
- **Bibliotecário** (com login):
  - busca de livros, exemplares e estudantes no painel inicial;
  - cadastro de livros: informa-se a quantidade de exemplares e cada exemplar recebe um ID automaticamente;
  - aprovação ou rejeição dos estudantes cadastrados e listagem dos aprovados;
  - empréstimo e devolução de exemplares, e listagem dos empréstimos em andamento.
- **Categorias de estudante** com limite de empréstimos simultâneos.

Capturas de tela da versão original (2015) estão em [`meta/`](meta/README.md).

## Licença e créditos

Sistema original de [Prabhakar Gupta](https://github.com/prabhakar267), sob a [licença MIT](LICENSE). O front-end usa o template [Edmin](http://egrappler.com/responsive-bootstrap-admin-template-edmin/), baseado em Bootstrap 2.2.2.
