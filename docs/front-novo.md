# Front novo (fase C)

Padrão das telas da fase C do [`plano-evolucao.md`](plano-evolucao.md). Blade monta o HTML, Alpine.js cuida da interação e Tailwind com DaisyUI 5 cuidam do estilo. Os componentes ficam em `resources/views/components/` e são anônimos.

## Layouts

- `<x-layouts.app>`: página em branco com o build do Vite (fase B). Serve para login, criação de conta e telas públicas.
- `<x-layouts.panel title="...">`: painel do bibliotecário. Usa o `x-layouts.app` e acrescenta a barra com "ALMS", o menu lateral, a mensagem de sessão `global` e o rodapé com o link "Fork on Github". Em tela estreita, o menu vira gaveta (drawer) aberta pelo botão da barra.

## Componentes

| Componente | Uso |
|---|---|
| `<x-field name="username" label="Username" required />` | Para inputs de texto (`text`, `password`, `number`, `email` etc.): label, input com `old()` e erro do `@error`. Com erro, o input ganha `aria-invalid` e o id da mensagem no `aria-describedby`. Aceita `type`, `value`, `id` e atributos do input. `book[title]` vira `book.title` no `old()` e no erro. Senha nunca volta preenchida. |
| `<x-button>Save</x-button>` | Botão `submit` primário. `variant`: `primary`, `neutral`, `error`, `ghost` ou outro valor para o botão simples. Com `href`, vira link. |
| `<x-alert type="success">Texto</x-alert>` | Alerta com ícone. `type`: `success`, `error`, `warning` ou `info`. O slot aceita blocos, como uma `<ul>`. |
| `<x-session-alert />` | Mostra a mensagem da sessão, se houver. Padrão: chave `global`, tipo `success`. Ex.: `<x-session-alert key="error" type="error" />`. |
| `<x-table :headers="['Title', 'Author']" empty="No such books found in library">...</x-table>` | Tabela com cabeçalho. As linhas `<tr>` vão no slot. Sem linhas, mostra a mensagem `empty`. |
| `<x-pagination :paginator="$books" />` | Paginação com `join` do DaisyUI para o `paginate()` ou `simplePaginate()`. Some quando há uma página só. Use `->withQueryString()` para manter os filtros. |
| `<x-panel-menu />` | Menu do painel, com os itens do menu antigo e um ícone por item. "Create librarian account" só aparece para quem tem `is_admin`. O item da página atual fica marcado; a chave `active` de cada item aceita outros padrões de rota (ex.: `books.*`). |

Ícones: o único padrão é `<x-icon name="lucide-book-open" class="size-4" />`, porque ele lê o SVG pelo nome, enquanto as tags `<x-lucide-*>` dependem de uma lista que o pacote monta lendo a pasta de ícones e que vem incompleta no Docker Desktop do Windows. Não use ícones de marca (como `github`): o Lucide os removeu, e o ícone sumiria numa atualização do pacote.

## Como uma tela migra

1. A view passa a usar `<x-layouts.app>` ou `<x-layouts.panel>` e os componentes acima.
2. Filtros e buscas viram formulários GET com paginação. Cadastros e empréstimos viram formulários POST com redirecionamento, `@csrf` e mensagens de validação.
3. O controller devolve a view com os dados prontos, sem a rota JSON.
4. Os testes que conferem o JSON antigo são reescritos de propósito para conferir o HTML e o redirecionamento.

## O que sai junto

No mesmo PR da tela saem o template Underscore, o script e as rotas JSON que só ela usava (tabela da seção 4 do plano). jQuery, Underscore, Bootstrap 2, Font Awesome 3, `theme.css`, `script.common.js` e os layouts antigos saem no PR de limpeza, no fim.

## Regra visual

Simples e funcional. Componentes DaisyUI padrão (`btn`, `input`, `fieldset`, `alert`, `table`, `menu`, `join`, `drawer`) com o tema padrão `light`, espaçamento e tipografia padrão. Sem gradientes, sombras chamativas, emojis, hero, animações nem cards decorativos. Ícone só onde ajuda a achar o item. Campos e textos ficam como hoje.
