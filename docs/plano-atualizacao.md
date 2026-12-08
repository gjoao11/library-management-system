# Plano de atualização tecnológica

Este documento reúne o plano de atualização do sistema de biblioteca e as estratégias para sua evolução futura. O texto final foi escrito depois das primeiras etapas, por isso indica a situação de cada uma e registra, na seção 6, o que mudou em relação ao previsto.

## 1. Objetivo e escopo

O objetivo é tirar o sistema de tecnologias sem suporte e colocá-lo numa base atual, **sem mudar o que ele faz**, para que o grupo possa refatorá-lo com segurança.

| Faz parte | Não faz parte |
|---|---|
| Linguagem, framework e banco | Refatoração interna de cada módulo, que fica no plano de modularização |
| Ambiente de desenvolvimento, testes e integração contínua | Funcionalidades novas |
| Bibliotecas do front-end que podem subir sem mudar as telas | Redesenho das telas |

Problemas de código encontrados no caminho são anotados e corrigidos na refatoração. A exceção é o que impede o sistema de funcionar na versão nova.

## 2. Situação inicial e alvo

O ponto de partida é a tag `legacy-laravel-4.2`, o último commit em que o código e as dependências eram compatíveis. Depois dela, o Dependabot elevou o framework (`4.2.22` para `6.20.14`, commit `fda8903`) sem que o código fosse adaptado, e o `master` deixou de rodar.

| Item | Legado | Alvo | Motivo do alvo |
|---|---|---|---|
| PHP | 5.6 | 8.5 | O 5.6 não recebe correções desde 2018. O 8.5 tem correções de segurança até dezembro de 2029 [1]. O 8.6 foi evitado por ser recente demais para o ecossistema. O 8.5 é a versão do ambiente (Sail) e do CI. O `composer.json` aceita 8.3 ou superior, mas as versões travadas no `composer.lock` exigem ao menos 8.4.1 |
| Laravel | 4.2.22 | 13 | Versão atual, com correções de segurança até março de 2028 [2] |
| MySQL | 5.7 | 8.4 | O 5.7 perdeu o suporte em outubro de 2023 [3]. O 8.4 é uma versão LTS, com suporte principal até abril de 2029 [4] |
| Ambiente | Instalação manual (XAMPP, mcrypt) | Docker, com Laravel Sail | Mesma versão de PHP e de banco para todo o grupo |
| Testes | Nenhum | Testes de caracterização em MySQL | Permitem refatorar e perceber quando o comportamento muda |
| Integração contínua | Nenhuma | GitHub Actions, com Pint e testes | Nenhum PR entra no `master` sem passar pelos dois |
| jQuery | 1.9.1 | 3.8.0 | Versão mais nova avaliada que roda com o Bootstrap 2 sem o jQuery Migrate (bastou um atributo no menu do usuário) |
| Underscore | 1.8.3 | 1.13.8 | Corrige uma falha conhecida no `_.template` |
| jQuery UI | 1.10.1 | Removido | Era carregado em todas as páginas e nenhuma usava |
| Bootstrap e Font Awesome | 2.2.2 e 3.0.2 | Sem mudança nesta fase | Subir de versão muda o HTML e o visual (ver 7.5) |

## 3. Estratégia

1. **Congelar o legado.** Ele continua rodando em Docker, com dados de demonstração, para comparação lado a lado.
2. **Esqueleto novo, com o código migrado para dentro dele.** Entre o 4.2 e o 13 há muitas versões principais. Subir uma a uma exigiria adaptar o projeto a versões intermediárias que também já não têm suporte.
3. **Primeiro manter o comportamento, depois melhorar.** Atualização e refatoração ficam em PRs separados. Assim, quando algo quebra, dá para saber qual das duas causou o problema.
4. **Um commit por passo.** Mover arquivo e alterar conteúdo ficam em commits diferentes, o que preserva o histórico e facilita a revisão.
5. **Rede de segurança antes de dividir o trabalho.** Testes e integração contínua vêm antes da refatoração em paralelo.

## 4. Etapas

| Etapa | Conteúdo | Pronto quando | Situação |
|---|---|---|---|
| 1. Congelar o legado | Tag, ambiente Docker em `legacy/`, dados de demonstração | O legado sobe em Docker e as telas funcionam | Concluída (PR #1) |
| 2. Trocar a base | Remover a infraestrutura do 4.2, mover o código, instalar o esqueleto do Laravel 13 e o Sail | O framework novo sobe com o código do sistema dentro | Concluída (PR #1) |
| 3. Adaptar o código | Banco, models, rotas e autenticação, controllers, views e JavaScript | O sistema faz o mesmo que o legado, salvo diferenças documentadas | Concluída (PR #1) |
| 4. Rede de segurança | Factories, testes de caracterização, Pint e integração contínua | CI verde e obrigatório para o merge | Concluída (PRs #1 e #3) |
| 5. Documentar | README novo e commit de formatação fora do `git blame` | Outra pessoa consegue rodar o projeto pelo README | Concluída (PR #2) |
| 6. Bibliotecas do front-end | jQuery, Underscore, jQuery UI e escape nos templates | Telas iguais no navegador e console sem erros | Código no `master` (PR #5); falta registrar a conferência das telas |
| 7. Evolução futura | Seção 7 | Definido em cada item | Não iniciada |

Na etapa 3, a paridade foi conferida à mão, com as duas versões abertas, e as respostas de `GET /books` e `GET /books/dom` foram idênticas. Os 61 testes de caracterização foram escritos na etapa 4, já sobre o código migrado. Eles protegem a refatoração, mas não comparam automaticamente o sistema novo com o legado.

A refatoração dos módulos já começou, em PRs separados dos da atualização. Estão no `master` a fundação comum (PR #4), os models e o cadastro de estudantes (PR #6) e os empréstimos (PR #7). Os demais módulos seguem em PRs próprios.

## 5. Riscos

| Risco | Consequência | Como é tratado |
|---|---|---|
| Pouca experiência do grupo com PHP e Laravel | Estimativas ruins e problemas descobertos só na execução | Passos pequenos, revisão em todo PR e ajustes registrados (seção 6) |
| Quebras silenciosas, em que o código roda mas muda de comportamento | Erros que só aparecem em uso, ou falhas de segurança | Comparação com o legado, testes de caracterização e testes de mutação nos pontos críticos |
| Banco mais rígido (modo estrito do MySQL) | Gravações que o legado aceitava passam a falhar | Testes no MySQL, não no SQLite, e correções de schema por migration |
| Várias pessoas alterando o código ao mesmo tempo | Conflitos e regressões | Divisão por módulo, `master` protegido, uma aprovação e CI obrigatórios |
| Ambientes diferentes em cada máquina | Erros que só uma pessoa consegue reproduzir | Docker para a versão nova e para o legado |
| Prazo curto | Atualização incompleta na entrega | O que muda o visual ou o modelo de dados foi para a evolução futura |

## 6. Ajustes durante a execução

Parte das decisões só pôde ser tomada com o código rodando. Estes foram os principais ajustes:

| Previsto | O que aconteceu | Efeito no plano |
|---|---|---|
| Trocar `Input::has()` por `has()` | O método de mesmo nome mudou de sentido: um filtro vazio passaria a devolver lista vazia, sem erro | Usado `filled()` |
| Adaptar as views ao novo `{{ }}`, que escapa HTML | Os `json_encode` dentro das views também seriam escapados e as listas do JavaScript ficariam vazias | Nove trechos passaram a usar `@json` |
| Configurar o CSRF do AJAX no layout da página | O script do topo roda antes de o jQuery ser carregado | Configuração movida para `script.common.js` |
| Escrever testes AJAX com o cliente padrão do Laravel | O cliente envia um `Accept` diferente do jQuery e recebe outra resposta | Os testes passaram a imitar o cabeçalho do jQuery |
| Subir o jQuery para o 4.1.0 | O Bootstrap 2 usa uma função que o jQuery 4 removeu | Adotado o 3.8.0; o jQuery deve sair no item 7.5 |
| Se houvesse tempo, refazer o front-end com Blade, Alpine.js, Tailwind CSS e DaisyUI | O prazo não permite refazer e conferir todas as telas | Passou para a evolução futura (7.4 e 7.5) |
| CI com as actions então usadas | O GitHub avisou que elas usavam um runtime desatualizado | Actions atualizadas no PR #3 |

## 7. Evolução futura

O andamento destes itens, junto com os defeitos que ainda existem, está em [`plano-evolucao.md`](plano-evolucao.md).

Os itens estão na ordem sugerida. Há duas frentes que podem andar em paralelo: **back-end** (7.2 e 7.3) e **front-end** (7.4 e 7.5). O item 7.1 vem antes das duas e pode começar já, e a API (7.6) vem depois delas. Os demais pressupõem a refatoração dos módulos concluída.

| Ordem | Item | Risco | Depende de |
|---|---|---|---|
| 1 | Atualização contínua com o Dependabot | Baixo | CI atual |
| 2 | Renomear os models | Baixo | Refatoração concluída |
| 3 | Evoluir o banco | Alto | Item 2 |
| 4 | Build moderno do front-end | Baixo | Item 1 |
| 5 | Revisão do front-end | Alto | Item 4 |
| 6 | API JSON | Médio | Itens 2, 3 e 5 |

### 7.1 Atualização contínua com o Dependabot

- **Motivo:** o sistema ficou anos parado no Laravel 4.2. Para não repetir isso, versões menores precisam entrar aos poucos. O Laravel 13 perde as correções de segurança em março de 2028, então uma versão principal por ano deve ser prevista.
- **O que fazer:** criar `.github/dependabot.yml` para Composer e GitHub Actions, com PRs agrupados. O npm entra junto com o item 7.4. Versões principais continuam manuais, com leitura do guia de atualização.
- **Risco:** baixo. O próprio projeto já foi quebrado por uma atualização automática. A diferença é que agora o CI roda os testes e o merge exige aprovação.
- **Pronto quando:** um PR do Dependabot passa pelo CI e é mergeado após revisão.

### 7.2 Renomear os models

- **Motivo:** vários nomes não dizem o que representam. `Issue` é um exemplar do livro, não um empréstimo, e o empréstimo se chama `Logs`.
- **O que fazer:** renomear só as classes e manter as tabelas, declaradas em `$table`.

| Hoje | Sugestão | Tabela |
|---|---|---|
| `Books` | `Book` | `books` |
| `Categories` | `BookCategory` | `book_categories` |
| `Issue` | `BookCopy` | `book_issue` |
| `Logs` | `Loan` | `book_issue_log` |
| `StudentCategories` | `StudentCategory` | `student_categories` |

- **Risco:** baixo no comportamento, mas toca muitos arquivos e conflita com qualquer PR aberto. Por isso só deve ser feito depois da refatoração, uma classe por PR.
- **Pronto quando:** nenhum nome antigo resta no código e os testes passam sem mudança de expectativa.

### 7.3 Evoluir o banco

- **Motivo:** o schema não protege os dados. Não há chaves estrangeiras nas tabelas do domínio, as datas do empréstimo são textos e a situação do estudante está espalhada em duas colunas.
- **O que fazer**, com uma migration por mudança:
  1. procurar registros órfãos ou duplicados e corrigi-los;
  2. igualar os tipos das colunas relacionadas (`book_issue.book_id` e `students.branch` têm tipo diferente do `id` que referenciam) e criar as chaves estrangeiras;
  3. converter `issued_at` e `return_time`, hoje textos (`string(50)`) com o timestamp Unix, em colunas de data, com `return_time` nulo enquanto não houver devolução;
  4. trocar `approved` e `rejected` por uma única coluna de status;
  5. garantir no banco que `username` seja único, o que hoje só a validação do cadastro faz;
  6. remover a tabela `cms_user_apis`, que o sistema não usa;
  7. avaliar se `students.books_issued` e `book_issue.available_status` devem ser calculados a partir dos empréstimos, para não haver dois lugares com a mesma informação.
- **Risco:** alto, porque altera dados existentes. Cada migration precisa de cópia de segurança, teste com uma cópia do banco e caminho de volta. Nas conversões, a coluna nova é criada e preenchida antes de a antiga ser removida.
- **Pronto quando:** as migrations rodam num banco com dados reais sem perda, e um registro inconsistente é recusado pelo próprio banco.

### 7.4 Build moderno do front-end

- **Motivo:** as bibliotecas são arquivos copiados para `public/static`, sem gerenciador de pacotes. Não há aviso de versão vulnerável, e as páginas dependem da ordem das tags `<script>`.
- **O que fazer:** usar o Vite, que já veio no esqueleto do Laravel com o Tailwind CSS 4 configurado, mas que nenhuma view usa. Instalar o Alpine.js e o DaisyUI pelo npm, versionar o arquivo de lock, carregar os arquivos gerados com `@vite` num layout novo e incluir o build no CI. Os scripts atuais não passam pelo Vite: eles deixam de existir no item 7.5, e adaptá-los antes seria trabalho jogado fora.
- **Risco:** baixo, porque as telas atuais não mudam. O grupo passa a depender do Node, que deve rodar pelo Sail para todos usarem a mesma versão.
- **Pronto quando:** o CI gera o build, uma página de exemplo usa o layout novo e as telas atuais continuam iguais.

### 7.5 Revisão do front-end

- **Motivo:** as listas são montadas no navegador com jQuery e templates Underscore: a página chega vazia, o JavaScript busca o JSON e gera o HTML. Isso divide cada tela entre Blade, template e script, e traz problemas que o Blade já resolve, como escape, CSRF e tratamento de erro. No visual, o Bootstrap 2.2.2 é de 2012, não recebe correções e prende o jQuery na versão 3. Essa revisão era intenção do grupo para esta fase, se houvesse tempo.

| Papel | Hoje | Proposta |
|---|---|---|
| Montar as telas | Templates Underscore preenchidos por AJAX | Blade, com o HTML pronto do servidor e componentes reutilizáveis |
| Interação na página | jQuery e plugins do Bootstrap | Alpine.js, só onde houver interação |
| Estilo | Bootstrap 2.2.2 e `theme.css` | Tailwind CSS |
| Componentes visuais | Bootstrap 2.2.2 | DaisyUI (botões, formulários, alertas, menus), com um tema único |
| Ícones | Font Awesome 3.0.2, como fonte | Lucide, como componentes Blade |

- **Por que essa combinação:** o Blade faz a maior parte do trabalho. Filtros e buscas viram formulários GET, com paginação do Laravel, e cadastros e empréstimos viram formulários POST com redirecionamento e mensagens de validação. O Alpine.js cobre o que resta, como menus, confirmações e consultas sem recarregar a página. O Tailwind e o DaisyUI não exigem JavaScript próprio. Passar para o Bootstrap 5 também obrigaria a reescrever o HTML, sem resolver a divisão das telas.
- **Ícones:** as telas usam 12 ícones. A sugestão é o pacote `mallardduck/blade-lucide-icons`, que insere cada ícone como SVG (`<x-lucide-book />`), sem arquivo de fonte e sem passar pelo build. Se o grupo preferir manter os ícones atuais, o `owenvoke/blade-fontawesome` faz o mesmo com uma versão atual do Font Awesome. Os dois usam a mesma base (`blade-ui-kit/blade-icons`), que aceita o Laravel 13.
- **O que fazer:**
  1. registrar as telas atuais e criar testes de navegador para os fluxos principais;
  2. criar o layout novo e os componentes Blade comuns (campo, botão, alerta, tabela, menu);
  3. migrar uma tela por vez, da mais simples para a mais complexa: login e cadastros, depois listas e buscas, por fim empréstimo e devolução. Telas antigas e novas convivem em layouts separados;
  4. em cada tela migrada, apagar o template Underscore, o script e as rotas JSON que só ela usava;
  5. ao fim, remover jQuery, Underscore, Bootstrap, Font Awesome 3 e `theme.css`.
- **Risco:** alto. Muda o visual e o fluxo de todas as telas, e os testes de caracterização que conferem JSON precisarão ser reescritos de propósito, junto com cada tela. Além disso, DaisyUI e Bootstrap têm classes de mesmo nome (`btn`, `alert`, `navbar`) e o Tailwind redefine os estilos básicos do navegador, daí os layouts separados.
- **Pronto quando:** todas as telas usam o layout novo, foram conferidas em tela larga e estreita, e nenhum dos arquivos do passo 5 resta no repositório.

### 7.6 API JSON

- **Motivo:** hoje as telas consomem JSON por rotas misturadas às das páginas e sem formato definido: várias devolvem os models com as colunas do banco, e o cadastro de livro responde um texto. Com o Blade montando as telas (7.5), a maior parte dessas rotas deixa de ser necessária. A API passa a ter outro papel: atender clientes de fora, como um aplicativo ou a integração com outro sistema. **Só vale construí-la quando houver um desses clientes.**
- **O que fazer:** criar rotas em `/api/v1` com API Resources, códigos HTTP coerentes, paginação e testes de contrato, reaproveitando os serviços da refatoração. A autenticação seria por token (Sanctum). As poucas consultas feitas pelo Alpine.js continuam em rotas internas, com a sessão do usuário.
- **Risco:** médio. Um contrato público é difícil de mudar depois, e cada rota precisa definir quem pode usá-la. O cadastro de livros mostra o cuidado necessário: no código migrado, a rota era pública e o visitante só era barrado por uma restrição do banco.
- **Pronto quando:** um cliente externo usa a API e o formato está coberto por testes.

### 7.7 O que não é recomendado agora

- **Quebrar o monólito em serviços.** O sistema é pequeno, tem um banco só e uma equipe só. Os serviços trariam rede, implantação e consistência entre bancos sem resolver um problema existente. A separação por módulos dentro do monólito é suficiente.
- **Trocar de banco de dados.** Nenhuma necessidade atual justifica sair do MySQL, e os testes dependem do comportamento dele.

## Referências

1. endoflife.date, PHP: <https://endoflife.date/php>
2. Laravel, política de suporte: <https://laravel.com/docs/13.x/releases>
3. Microsoft Tech Community, fim do suporte do MySQL 5.7: <https://techcommunity.microsoft.com/blog/adformysql/-/4448971>
4. itechtics, versões e suporte do MySQL: <https://www.itechtics.com/eol/mysql>

Ver também [`mudancas-bibliotecas.md`](mudancas-bibliotecas.md), [`mudancas-fundacao.md`](mudancas-fundacao.md) e o PR #1, que descreve cada quebra de compatibilidade.
