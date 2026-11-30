# O que mudou no catálogo (T1)

O T1 arruma o módulo de livros e a parte das telas que todos compartilham, sem mudar o que aparece na tela.

A listagem de livros fazia duas contagens para cada livro, além da consulta da lista. Com 20 livros eram 41 idas ao banco. Agora o banco devolve a lista já com o total de exemplares e quantos estão disponíveis, numa consulta só. Para isso os models ganharam relações entre livro, categoria, exemplar e empréstimo. O `Books::issues()`, que apesar do nome contava todos os livros da tabela, saiu. O model `IssueLog`, que ninguém usava, já tinha saído no PR do Enzo.

O cadastro de livro ganhou validação no servidor. O JavaScript já barrava campo vazio, mas o que passasse por ele só era pego pelo banco, com erro de servidor. Agora volta a mensagem do campo no alerta vermelho. Duas coisas passaram a ser recusadas de propósito: número negativo de exemplares e título, autor ou descrição só com espaços. Os exemplares são criados pela relação, dentro da mesma transação, e a flag manual de erro sumiu. O cadastro passou a exigir login. Antes, o visitante só era barrado por acaso, pelo banco, que recusava o registro sem usuário. O detalhe do exemplar, que fazia sete consultas soltas com o exemplar emprestado (três com ele disponível) e vários `unset` no controller, virou um serviço que monta a resposta com os mesmos campos. Exemplar inexistente responde 404, com a mesma mensagem.

No JavaScript, as buscas da página inicial, da busca pública e das telas de livros passaram a usar a função comum de AJAX. Saiu um `console.log` esquecido, e as chaves `avaliable` e `avaliability` ganharam a grafia certa, junto com os templates que as leem. O botão de disponibilidade agora é montado no template. A tela de cadastro de livros parou de dar erro no console: ela usa o mesmo arquivo da listagem, que tentava carregar uma tabela que não existe ali.

O começo e o fim das páginas, que estavam repetidos nos dois layouts, foram para dois arquivos em `common/`.
