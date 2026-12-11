# Front novo (fase C)

Padrão das telas da fase C do [`plano-evolucao.md`](plano-evolucao.md). Blade monta o HTML, Alpine.js cuida da interação e Tailwind com DaisyUI 5 cuidam do estilo. Os componentes ficam em `resources/views/components/` e são anônimos.

## Layouts

- `<x-layouts.app>`: página em branco com o build do Vite (fase B). Os outros dois layouts partem dele.
- `<x-layouts.guest title="...">`: telas de visitante (login, cadastro de estudante, busca pública). Barra com "ALMS", conteúdo centralizado e o rodapé com "Fork on Github". O rodapé repete o do painel e vira componente no PR de limpeza. Não mostra a mensagem de sessão sozinho: cada tela põe o `<x-session-alert>` com o tipo certo, porque a chave `global` é erro no login e sucesso no cadastro.
- `<x-layouts.panel title="...">`: painel do bibliotecário. Usa o `x-layouts.app` e acrescenta a barra com "ALMS", o menu lateral, a mensagem de sessão `global` e o rodapé com o link "Fork on Github". Em tela estreita, o menu vira gaveta (drawer) aberta pelo botão da barra. A mensagem `global` aparece sempre como sucesso; uma tela do painel que precise dela como erro tem de tratar isso no PR dela.

## Componentes

| Componente | Uso |
|---|---|
| `<x-field name="username" label="Username" required />` | Para inputs de texto (`text`, `password`, `number`, `email` etc.): label, input com `old()` e erro do `@error`. Com erro, o input ganha `aria-invalid` e o id da mensagem no `aria-describedby`. Aceita `type`, `value`, `id` e atributos do input. `book[title]` vira `book.title` no `old()` e no erro. Senha nunca volta preenchida. |
| `<x-select name="branch" label="Branch" :options="$branches->pluck('branch', 'id')" />` | Select com label, opções (`valor => texto`), opção marcada pelo `old()` ou pelo `value` e erro do `@error`, com os mesmos `aria-*` do `x-field`. Sem opção vazia: sem `old()` nem `value`, nenhuma fica marcada e o navegador mostra a primeira, como nas views antigas. |
| `<x-button>Save</x-button>` | Botão `submit` primário. `variant`: `primary`, `neutral`, `error`, `ghost` ou outro valor para o botão simples. Com `href`, vira link. |
| `<x-alert type="success">Texto</x-alert>` | Alerta com ícone. `type`: `success`, `error`, `warning` ou `info`. O slot aceita blocos, como uma `<ul>`. |
| `<x-session-alert />` | Mostra a mensagem da sessão, se houver. Padrão: chave `global`, tipo `success`. Ex.: `<x-session-alert key="error" type="error" />`. |
| `<x-table :headers="['Title', 'Author']" empty="No such books found in library">...</x-table>` | Tabela com cabeçalho. As linhas `<tr>` vão no slot. Sem linhas, mostra a mensagem `empty`. |
| `<x-pagination :paginator="$books" />` | Paginação com `join` do DaisyUI para o `paginate()` ou `simplePaginate()`. Some quando há uma página só. Use `->withQueryString()` para manter os filtros. |
| `<x-panel-menu />` | Menu do painel, com os itens do menu antigo e um ícone por item. "Create librarian account" só aparece para quem tem `is_admin`. O item da página atual fica marcado; a chave `active` de cada item aceita outros padrões de rota (ex.: `books.*`). |

O `@php` do começo do `x-field` e do `x-select` (chave do `old()`, id e `aria-*` do erro) é repetido; pode virar um só no PR de limpeza.

Ícones: o único padrão é `<x-icon name="lucide-book-open" class="size-4" />`, porque ele lê o SVG pelo nome, enquanto as tags `<x-lucide-*>` dependem de uma lista que o pacote monta lendo a pasta de ícones e que vem incompleta no Docker Desktop do Windows. Não use ícones de marca (como `github`): o Lucide os removeu, e o ícone sumiria numa atualização do pacote.

## Como uma tela migra

1. A view passa a usar `<x-layouts.guest>` (visitante) ou `<x-layouts.panel>` (painel) e os componentes acima. O título da aba fica o de hoje (`Automated Library Management System`).
2. Filtros e buscas viram formulários GET com paginação (`->paginate()->withQueryString()` no controller e `<x-pagination>` na view). Cadastros e empréstimos viram formulários POST com redirecionamento, `@csrf` e mensagens de validação.
3. O controller devolve a view com os dados prontos, sem a rota JSON.
4. Os testes que conferem o JSON antigo são reescritos de propósito para conferir o HTML e o redirecionamento.
5. Os testes que abrem a tela chamam `$this->withoutVite()`: o job de testes do CI não roda o build, e sem ele o `@vite` falha.
6. Testes de outros arquivos que abrem a tela (ex.: `RouteAccessTest`, `ReferenceListsTest`) só recebem o ajuste mínimo, como o `withoutVite()`, declarado no PR. O `FrontendLibrariesTest` usa uma tela ainda antiga como exemplo; quando ela migra, troque o exemplo.
7. Campo sem componente (como `<textarea>`) fica direto na view, com o mesmo padrão de erro do `x-field`: classe `-error`, `aria-invalid`, `aria-describedby` e `<p id="...-error" class="text-error">`.
8. Textos, labels, placeholders e opções ficam os da tela antiga, até os estranhos (ex.: o título "Student Registration Form" da busca pública). Uma troca de texto vira sugestão no PR, não mudança.

## Telas migradas

| PR | Tela | O que mudou |
|---|---|---|
| #39 | Login (`/sign-in`) | `account/signin` passou a usar o `x-layouts.guest`, o `x-field`, o `x-button` e o `<x-session-alert type="error" />`. Mesmos campos, textos, "Remember me" e links da seção do estudante. A credencial inválida aparece como alerta de erro (antes, verde). O usuário digitado volta depois de um erro de validação, e o erro do usuário aparece embaixo do campo; antes o campo lia chaves que não existiam (`login`, `user_login`). Nenhum arquivo saiu: `account/index`, `account/message` e `account/navigation_*` ainda servem a criação de conta, a busca pública e o cadastro de estudante. |
| #40 | Criação de conta (`/create`) | `account/create` passou a usar o `x-layouts.panel` (antes, o layout antigo das contas, de visitante), com o menu e o item "Create librarian account" marcado, e o `x-field` e o `x-button`. Mudança de propósito: desde o A1 só o admin logado abre a tela, então ela fica no painel. Mesmos campos, placeholders, botão "Create Account" e link "Back to the panel"; os campos ganharam label. A mensagem de sucesso vem do layout do painel (alerta de sucesso). Os erros de validação aparecem embaixo de cada campo, com borda vermelha; o usuário continua voltando preenchido. Nenhum arquivo saiu: `account/index` e os parciais seguem com o cadastro de estudante e a busca pública, e o `account/message` com o layout antigo do painel. |
| #41 | Cadastro de estudante (`/student-registration`) | `public/registration` passou a usar o `x-layouts.guest`, o `x-field`, o novo `x-select`, o `x-button` e o `<x-session-alert />` (sucesso). Mesmos campos, placeholders, opções de curso e categoria, botão "Register for Library" e link "Go Back!"; os campos ganharam label (os selects, "Branch" e "Category"). Os erros de validação aparecem embaixo de cada campo, com borda vermelha; o que foi digitado e as opções escolhidas continuam voltando. Em tela estreita, os campos ficam um embaixo do outro. Nenhum arquivo saiu: `account/index` e `account/navigation_*` seguem com a busca pública (`/book`), e o `account/message` com o layout antigo do painel. O `FrontendLibrariesTest` passou a usar `/book` como exemplo do layout antigo das contas. |
| #42 | Busca pública de livros (`/book`) | `public/book-search` passou a usar o `x-layouts.guest`, o `x-button`, o `x-table` e o `x-pagination`. A busca virou formulário GET (`/book?search=...`, 20 por página, com a busca mantida nos links), e o `BooksController::searchBook` monta os resultados com a mesma consulta do `GET /books/{termo}`. Mesma caixa de texto, botão "Search Book", colunas (Book ID, Book Title, Author, Description, Category, Status), "Available"/"Not Available" e "No such books found in library". Busca vazia só mostra o formulário, como antes; o `TrimStrings` do Laravel apara o termo, então a busca só com espaços também (antes, buscava pelos espaços), e um `search` que não é texto (`?search[]=`) também. O título continua "Student Registration Form", como na tela antiga. Saíram `script.searchbook.js`, `account/index` e `account/navigation_*`. Ficam: `underscore/search_book` e `GET /books/{termo}`, que a página inicial (tela 11) usa, e o `account/message`, do layout antigo do painel. O `FrontendLibrariesTest` passou a usar `/all-books` como exemplo de tela antiga. |
| #43 | Cadastro de livro (`/add-books`) | `panel/addbook` passou a usar o `x-layouts.panel`, o `x-field` e o `x-select` com nomes `book[...]`, e o `x-button`. O `POST /books` deixou de receber o JSON em `add_book_data` e de responder em texto: recebe o formulário, valida no `StoreBookRequest` (mesmas regras, sem o `prepareForValidation`) e volta para `/add-books` com o erro embaixo de cada campo ou com "Books Added successfully to Database" no alerta do painel. Mesmos campos, labels, placeholders, opções e botão "Add Books". Saiu a parte do cadastro do `script.addbook.js` (e com ela o aviso "Book Details Not Complete", trocado pelos erros do servidor); a da lista fica até o C6. A descrição usa um `<textarea>` direto na view, porque o `x-field` é só para inputs. O erro de `book` (POST sem nenhum campo, só forjado) aparece num alerta no topo. Mudanças de propósito: "1.5" exemplares agora é recusado (antes o `parseInt` do script gravava 1), e o formulário volta vazio depois do sucesso. |

## O que sai junto

No mesmo PR da tela saem o template Underscore, o script e as rotas JSON que só ela usava (tabela da seção 4 do plano). Antes de apagar, confira com `grep` nas views, nos JS (`public/static/custom/js`) e nos testes: o que outra tela antiga ainda usa fica até ela migrar. Hoje ficam `underscore/search_book` e `GET /books/{termo}` (página inicial, tela 11), `GET /books` e o resto do `script.addbook.js` (lista de livros, tela 6) e o `account/message` (layout antigo do painel, `layout/index`). jQuery, Underscore, Bootstrap 2, Font Awesome 3, `theme.css`, `script.common.js` e os layouts antigos saem no PR de limpeza, no fim.

## Regra visual

Simples e funcional. Componentes DaisyUI padrão (`btn`, `input`, `fieldset`, `alert`, `table`, `menu`, `join`, `drawer`) com o tema padrão `light`, espaçamento e tipografia padrão. Sem gradientes, sombras chamativas, emojis, hero, animações nem cards decorativos. Ícone só onde ajuda a achar o item. Campos e textos ficam como hoje.
