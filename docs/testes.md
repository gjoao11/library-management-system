# Comportamentos e os testes que os cobrem

Este documento liga cada mudança de comportamento dos PRs ao teste que a cobre. O "Antes" é o commit `6e62b3e`, o legado já migrado para o Laravel 13. Os testes de caracterização do PR #1 fixaram o comportamento legado. Quando um PR mudou um comportamento de propósito, ele ajustou ou criou o teste correspondente.

Cada teste aparece como `arquivo::método`, com o caminho a partir de `tests/`. Todos foram conferidos no `master` em `6ce9a2d`, salvo quando a linha diz outra coisa. As mudanças só de front entram como conferência manual no navegador. Ainda não há prints dessas conferências no repositório.

Para rodar os testes:

```bash
sail test
```

Para rodar um arquivo ou um método só:

```bash
sail test tests/Feature/BooksTest.php
sail test --filter=test_store_requires_a_signed_in_librarian
```

Os números oficiais de testes e asserções são os do CI de cada PR.

## Fundação

| PR | Comportamento ou defeito | Antes e depois | Teste que cobre |
|---|---|---|---|
| #1 | POST sem token CSRF | Aceito no legado, que não protegia as rotas `resource`. Agora responde 419. | Sem teste automatizado. O Laravel desliga a checagem de CSRF nos testes. |
| #1 | Formato do erro JSON | De `{"error":{"message"}}` para `{"message"}`. | `Feature/DomainExceptionRenderingTest.php::test_ajax_gets_the_message_without_debug` |
| #1 | Mensagens na tela com `{{ }}` | Interpretadas como HTML. Agora são escapadas. | Sem teste automatizado. |
| #4 | Erro de domínio (não encontrado, regra de negócio) | Virava 500, e a mensagem só aparecia com debug. Agora responde 404 ou 422 só com a mensagem. | `Feature/DomainExceptionRenderingTest.php::test_ajax_gets_status_with_only_the_message_with_debug`, `Feature/DomainExceptionRenderingTest.php::test_page_request_keeps_the_status_and_is_not_json`, `Unit/Exceptions/DomainHttpExceptionTest.php::test_exception_carries_message_and_client_error_status` |
| #4 | Listas de referência das telas | Cada tela criava um `HomeController` e rodava as três consultas. Agora recebe só as listas que usa, na mesma ordem. | `Feature/ReferenceListsTest.php::test_page_receives_book_categories_sorted_by_name`, `Feature/ReferenceListsTest.php::test_page_receives_branches_and_student_categories_sorted_by_id`, `Feature/ReferenceListsTest.php::test_composer_keeps_a_list_passed_by_the_controller` |
| #13 | Erro inesperado (500) no AJAX | Mostrava o stack trace com debug ligado. Agora, com `APP_DEBUG=false`, responde `{"message":"Server Error"}`. | `Feature/BusinessMessagesWithoutDebugTest.php::test_unexpected_error_hides_the_details` |
| #13 | Mensagens de negócio sem debug | Dependiam do debug ligado no `phpunit.xml`. Agora saem iguais com o debug desligado. | `Feature/BusinessMessagesWithoutDebugTest.php::test_unknown_copy_keeps_the_message`, `Feature/BusinessMessagesWithoutDebugTest.php::test_unknown_student_keeps_the_message`, `Feature/BusinessMessagesWithoutDebugTest.php::test_loan_beyond_limit_keeps_the_message`, `Feature/BusinessMessagesWithoutDebugTest.php::test_wrong_password_keeps_the_message` |
| #13 | Erro inesperado (500) fora do AJAX | Mostrava o stack trace. Agora mostra a página "Server Error" do Laravel. | Sem teste automatizado. |

## Catálogo

| PR | Comportamento ou defeito | Antes e depois | Teste que cobre |
|---|---|---|---|
| #1, #11 | Cadastro de livro sem login | Barrado só pelo `NOT NULL` do banco, com 500. Agora vai para `/sign-in` (401 por AJAX). | `Feature/BooksTest.php::test_store_requires_a_signed_in_librarian` |
| #11 | Cadastro de livro inválido | Respondia 500. Agora volta (302) para `/add-books` com a mensagem embaixo do campo; o 422 em JSON só vale por AJAX. | `Feature/BooksTest.php::test_store_with_incomplete_data_shows_the_error_under_the_field`, `Feature/BooksTest.php::test_store_without_book_data_is_rejected`, `Feature/BooksTest.php::test_store_with_unknown_category_is_rejected` (renomeados no #43, quando o cadastro virou formulário POST e o erro passou a voltar para o formulário) |
| #11 | Número negativo de exemplares | Aceito. Agora volta (302) para `/add-books` com o erro embaixo do campo (422 em JSON só por AJAX). | `Feature/BooksTest.php::test_store_requires_at_least_one_copy` (caso `negativo`; no #43 o teste próprio entrou no data provider) |
| #11 | Título, autor ou descrição só com espaços | Aceitos. Agora voltam (302) para `/add-books` com o erro embaixo de cada campo (422 em JSON só por AJAX). | `Feature/BooksTest.php::test_store_with_blank_text_fields_is_rejected` (renomeado no #43) |
| #11 | Falha ao gravar um exemplar | Controle manual com uma flag de erro. Agora o livro e os exemplares entram na mesma transação, e nada é gravado. | `Unit/Services/AddBookServiceTest.php::test_nothing_is_saved_when_a_copy_insert_fails` |
| #11 | Detalhe de exemplar inexistente | Respondia 500. Agora responde 404 com a mesma mensagem. | `Feature/BooksTest.php::test_edit_with_unknown_copy_returns_404_with_message`, `Unit/Services/CopyDetailsServiceTest.php::test_unknown_copy_throws_not_found` |
| #11 | Rotas vazias de `/books` (`PUT` e `DELETE`) | Respondiam 200 com o corpo vazio. Agora respondem 405. | `Feature/BooksTest.php::test_unused_resource_routes_are_gone` |
| #11 | Chaves `avaliable` e `avaliability` no JSON | Grafia errada. Agora são `available` e `availability`. | `Feature/BooksTest.php::test_all_books_page_lists_books_with_copy_counts` (antes `test_index_lists_books_with_copy_counts`; desde o #44 confere os contadores na tela, porque o JSON da lista saiu), `Feature/BooksTest.php::test_show_searches_title_or_author_and_reports_availability` |
| #11 | Consultas da listagem de livros | 1 consulta mais 2 por livro. Agora é 1 consulta. | `Feature/BooksTest.php::test_all_books_page_runs_the_same_queries_whatever_the_number_of_books` (antes `test_index_runs_a_single_query_whatever_the_number_of_books`; desde o #44 confere que o número de consultas da tela não cresce com o número de livros) |
| #1, #44 | Filtro de categoria vazio | Mantido até o #44: o `GET /books` listava todos os livros (com `has()` no lugar de `filled()`, viria vazio). O #44 tirou essa rota; em `/all-books`, sem categoria válida vale a primeira da lista, como o select da tela antiga fazia. | `Feature/BooksTest.php::test_all_books_page_starts_with_the_first_category` (antes `test_index_ignores_empty_category_filter`) |

## Empréstimos

| PR | Comportamento ou defeito | Antes e depois | Teste que cobre |
|---|---|---|---|
| #1 (`3c05f23`) | Bug do "15-Jan" na data de devolução | Sempre 15-Jan no PHP 5.6 e 500 no Laravel 13. Agora é a data do empréstimo mais 14 dias. | `Feature/LoanTest.php::test_index_lists_open_loans_with_return_date_14_days_later` |
| #7 | Devolução | Feita por `GET /issue-log/{id}/edit`. Agora é `POST /issue-log/{id}/return`, e o `GET` responde 404. | `Feature/LoanTest.php::test_returns_lent_copy`, `Feature/LoanTest.php::test_get_edit_no_longer_returns_copy`, `Unit/Services/IssueBookServiceTest.php::test_returns_lent_copy` |
| #7 | Empréstimo para aluno inexistente | Respondia 500. Agora responde 404. | `Feature/LoanTest.php::test_does_not_issue_to_unknown_student`, `Unit/Services/IssueBookServiceTest.php::test_throws_when_student_does_not_exist` |
| #7 | Empréstimo para aluno não aprovado | Respondia 500. Agora responde 422. | `Feature/LoanTest.php::test_does_not_issue_to_student_not_approved`, `Unit/Services/IssueBookServiceTest.php::test_throws_when_student_is_not_approved` |
| #7 | Empréstimo acima do limite da categoria | Respondia 500. Agora responde 422. | `Feature/LoanTest.php::test_does_not_issue_beyond_category_limit`, `Unit/Services/IssueBookServiceTest.php::test_throws_when_student_reached_category_limit` |
| #7 | Empréstimo de exemplar inexistente | Respondia 500. Agora responde 404. | `Feature/LoanTest.php::test_does_not_issue_unknown_copy`, `Unit/Services/IssueBookServiceTest.php::test_throws_when_copy_does_not_exist` |
| #7 | Empréstimo de exemplar já emprestado | Respondia 500. Agora responde 422. | `Feature/LoanTest.php::test_does_not_issue_copy_already_lent`, `Unit/Services/IssueBookServiceTest.php::test_throws_when_copy_is_unavailable` |
| #7 | Devolução de exemplar que não está emprestado | Respondia 500. Agora responde 404. | `Feature/LoanTest.php::test_does_not_return_copy_that_is_not_lent`, `Unit/Services/IssueBookServiceTest.php::test_throws_when_returning_copy_that_is_not_lent` |
| #7 | IDs não numéricos no empréstimo | Sem validação de entrada. Agora responde 422. | `Feature/LoanTest.php::test_does_not_issue_with_non_numeric_ids` |
| #7 | Listagem com livro do exemplar inexistente | Respondia 500. Agora devolve `book_name: null`. | Sem teste automatizado. |
| #7 | Ordem das chaves no JSON da listagem | Mudou, sem efeito nas telas, que leem por nome. | Sem teste automatizado. |
| #24 (aberto) | Rotas vazias de `/issue-log` (`create`, `show`, `update`, `destroy`) | Respondiam 200 com o corpo vazio. Passam a responder 404. | `Feature/LoanTest.php::test_resource_routes_without_implementation_no_longer_exist`, só na branch `refactor/log-controller-dead-code`. Ainda não está no `master`. |

## Estudantes

| PR | Comportamento ou defeito | Antes e depois | Teste que cobre |
|---|---|---|---|
| #6, #8 | Aprovação e rejeição com `flag` 1 ou 0 | Mantidas. | `Feature/StudentTest.php::test_update_with_flag_1_approves`, `Feature/StudentTest.php::test_update_with_flag_0_rejects` |
| #8 | `GET /student/{id}` de aluno inexistente | Respondia 500, com a mensagem só por causa do debug. Agora responde 404 com `{"message":"Invalid Student ID"}`. | `Feature/StudentTest.php::test_show_unknown_student_returns_404_with_only_the_message`, `Feature/StudentServiceTest.php::test_unknown_student_returns_null` |
| #8 | `PUT /student/{id}` com `flag` ausente ou diferente de 0 e 1 | Aprovava ou rejeitava conforme o valor. Agora responde 422 e não altera o aluno. | `Feature/StudentTest.php::test_update_with_invalid_flag_returns_422_and_changes_nothing` |
| #8 | `PUT` de aluno inexistente sem `flag` | Mantido: 404 antes de olhar o `flag`. | `Feature/StudentTest.php::test_update_unknown_student_returns_404_even_without_flag` |
| #8 | Consultas da ficha do aluno | 4 consultas mais 2 por empréstimo. Agora são no máximo 6, com o JSON igual. | `Feature/StudentServiceTest.php::test_number_of_queries_does_not_grow_with_the_number_of_loans`, `Feature/StudentTest.php::test_show_approved_student_has_exactly_these_keys_in_this_order` |
| #8 | Ficha com exemplar ou livro inexistente | Continua 500. Só a mensagem interna do PHP mudou. Acontece só com dados inconsistentes. | Sem teste automatizado. |
| #18 | `PUT` de aluno inexistente | Continua 404, mas a mensagem passa de `No query results for model [App\Models\Student] 999` para `Invalid Student ID`. | `Feature/StudentTest.php::test_update_unknown_student_returns_only_the_domain_message` |
| #18 | Rotas vazias de `/student` | `POST /student` e `DELETE /student/{id}` passam de 200 vazio para 405. `GET /student/{id}/edit` passa de 200 vazio para 404. | `Feature/StudentTest.php::test_resource_routes_without_implementation_no_longer_exist` |
| #9 | Cadastro público com erro de validação | Curso e categoria voltavam para a primeira opção. Agora continuam selecionados. | `Feature/StudentPagesTest.php::test_registration_form_keeps_the_chosen_branch_and_category_after_an_error` |

## Contas

| PR | Comportamento ou defeito | Antes e depois | Teste que cobre |
|---|---|---|---|
| #1 | Cadastro de bibliotecário sem nome | Quebrava no modo estrito do MySQL (`name` e `remember_token` `NOT NULL`). Agora cria a conta com `name` nulo. | `Feature/AccountTest.php::test_creates_librarian_account_without_name` |
| #14 | Logout | Era `GET /sign-out`. Agora é `POST /sign-out` com `@csrf`, e o `GET` responde 405 sem encerrar a sessão. | `Feature/AccountTest.php::test_signs_out`, `Feature/AccountTest.php::test_sign_out_rejects_get_requests` |

## Front

Estas mudanças aparecem no navegador. Quando existe um teste do lado do servidor, ele está indicado. Nenhuma tem print no repositório.

| PR | Comportamento ou defeito | Antes e depois | Teste que cobre |
|---|---|---|---|
| #4 | Leitura das mensagens de erro no JavaScript | Usava `eval`. Agora usa `JSON.parse`. | Conferência manual no navegador: pendente. |
| #5 | Bibliotecas do front | jQuery 1.9.1, Underscore 1.8.3 e jQuery UI. Agora jQuery 3.8.0 e Underscore 1.13.8, sem jQuery UI. | `Feature/FrontendLibrariesTest.php::test_page_loads_the_current_front_libraries`, `Feature/FrontendLibrariesTest.php::test_library_files_exist`. Conferência manual no navegador: pendente. |
| #5 | Templates Underscore | `<%= %>` interpretava HTML vindo do banco. Agora `<%- %>` escapa, salvo na disponibilidade da busca de livros. | Conferência manual no navegador: pendente. |
| #5 | Dropdown do menu do usuário | Quebrava no jQuery novo, porque o link aponta para `#`. Agora abre com `data-target=".nav-user"`. | Conferência manual no navegador: pendente. |
| #5 | `script.logs.js` | Usava `jQuery.parseJSON`. Agora usa `JSON.parse`. | Conferência manual no navegador: pendente. |
| #7 | Tela de empréstimos (`script.logs.js`) | `$.ajax` direto, devolução por `GET` e `console.log`. Agora usa o `ajaxHelper` e envia o `POST` de devolução. | O `POST` está em `Feature/LoanTest.php::test_returns_lent_copy`. Conferência manual no navegador: pendente (o PR #7 relata a conferência, sem print). |
| #9 | Erro na aprovação de estudante | O alerta mostrava a palavra "error". Agora mostra a mensagem do servidor. | Conferência manual no navegador: pendente (o PR #9 relata a conferência, sem print). |
| #9 | Erro na listagem de estudantes | A tabela ficava parada sem aviso. Agora aparece um alerta com a mensagem do servidor. | Conferência manual no navegador: pendente. |
| #9 | Listagens de aprovação e de aprovados | Código repetido nos dois scripts e templates. Agora há uma listagem comum e partials, com o mesmo HTML nas linhas. | `Feature/StudentPagesTest.php::test_list_page_has_filters_scripts_and_row_template`, `Feature/StudentPagesTest.php::test_approval_row_template_has_the_common_columns_and_the_buttons`, `Feature/StudentPagesTest.php::test_approved_row_template_has_the_common_columns_email_and_books`. Conferência manual no navegador: pendente. |
| #9 | `console.log` e `flag` global na aprovação | Existiam. Agora saíram. | Conferência manual no navegador: pendente. |
| #11 | Erro de console em `/add-books` | A tela tentava carregar uma tabela que não existe nela. Agora não há erro. | Conferência manual no navegador: pendente. |
| #11 | Buscas e botão de disponibilidade | Um AJAX próprio por busca e um `console.log` esquecido. Agora usam o `ajaxHelper`, e o botão é montado no template. | Conferência manual no navegador: pendente. |
| #11 | Começo e fim das páginas | Repetidos nos dois layouts. Agora vêm de `common/head` e `common/scripts`. | `Feature/FrontendLibrariesTest.php::test_page_loads_the_current_front_libraries` (os dois layouts). Conferência manual no navegador: pendente. |
| #13 | Mensagem na tela para erro 500 | Mostrava a mensagem que viesse do servidor. Agora mostra "Something went wrong. Please try again.". | Conferência manual no navegador: pendente. |
| #36 | Layout novo com Vite, Tailwind, DaisyUI e Alpine.js | Não existia. Agora `x-layouts.app` carrega `resources/css/app.css` e `resources/js/app.js` pelo `@vite`, sem jQuery nem Underscore. O build roda no CI. | `Feature/NewLayoutTest.php::test_layout_loads_the_vite_entrypoints_and_renders_the_slot`, `Feature/NewLayoutTest.php::test_layout_does_not_load_the_old_front_libraries`. Conferência manual no navegador em `/ui-exemplo`: feita. |
| #36 | Telas antigas com o layout novo no projeto | Continuam iguais e não carregam o build do Vite. | `Feature/FrontendLibrariesTest.php::test_page_does_not_load_the_vite_assets` |
| #38 | Campo de formulário `x-field` | Não existia. Agora mostra label, input com `old()` e erro do `@error`; senha não volta preenchida. | `Feature/FrontComponentsTest.php::test_field_renders_label_input_and_old_value`, `Feature/FrontComponentsTest.php::test_field_uses_the_given_value_without_old_input`, `Feature/FrontComponentsTest.php::test_field_shows_the_validation_error`, `Feature/FrontComponentsTest.php::test_field_joins_its_error_with_a_given_aria_describedby`, `Feature/FrontComponentsTest.php::test_field_with_array_name_uses_dot_notation_for_old_and_errors`, `Feature/FrontComponentsTest.php::test_password_field_never_repeats_the_old_value` |
| #38 | Botão `x-button` | Não existia. Agora gera `btn` com variante, ou link com `href`. | `Feature/FrontComponentsTest.php::test_button_is_a_primary_submit_by_default`, `Feature/FrontComponentsTest.php::test_button_accepts_variant_type_and_extra_classes`, `Feature/FrontComponentsTest.php::test_button_with_href_is_a_link` |
| #38 | Alertas `x-alert` e `x-session-alert` | Não existiam. Agora há os quatro tipos do DaisyUI, com a mensagem escapada, e a mensagem de sessão (`global` por padrão). | `Feature/FrontComponentsTest.php::test_alert_renders_each_type`, `Feature/FrontComponentsTest.php::test_alert_escapes_the_message`, `Feature/FrontComponentsTest.php::test_session_alert_shows_the_global_message`, `Feature/FrontComponentsTest.php::test_session_alert_accepts_another_key_and_type`, `Feature/FrontComponentsTest.php::test_session_alert_renders_nothing_without_a_message` |
| #38 | Tabela `x-table` | Não existia. Agora gera cabeçalho, linhas e a mensagem de lista vazia. | `Feature/FrontComponentsTest.php::test_table_renders_headers_and_rows`, `Feature/FrontComponentsTest.php::test_table_shows_the_empty_message_without_rows` |
| #38 | Paginação `x-pagination` | Não existia. Agora gera a paginação com `join` para o paginator do Laravel, mantendo a query string. | `Feature/FrontComponentsTest.php::test_pagination_renders_pages_with_the_current_one_active`, `Feature/FrontComponentsTest.php::test_pagination_disables_previous_on_the_first_page_and_marks_gaps`, `Feature/FrontComponentsTest.php::test_pagination_keeps_the_query_string`, `Feature/FrontComponentsTest.php::test_simple_pagination_has_only_previous_and_next`, `Feature/FrontComponentsTest.php::test_pagination_renders_nothing_with_a_single_page` |
| #38 | Menu do painel `x-panel-menu` | Não existia. Agora tem os itens do menu antigo, na mesma ordem, com ícone Lucide, logout por POST, item marcado também por padrões de rota e o item de criar conta só para o admin. | `Feature/PanelLayoutTest.php::test_menu_has_the_items_of_the_old_sidebar_in_the_same_order`, `Feature/PanelLayoutTest.php::test_each_menu_item_has_a_lucide_icon`, `Feature/PanelLayoutTest.php::test_logout_is_a_post_form_with_csrf`, `Feature/PanelLayoutTest.php::test_menu_marks_the_current_page`, `Feature/PanelLayoutTest.php::test_menu_item_is_marked_by_its_extra_route_patterns`, `Feature/PanelLayoutTest.php::test_menu_without_a_signed_in_user_has_no_admin_item`, `Feature/PanelLayoutTest.php::test_create_account_item_is_hidden_from_a_regular_librarian`, `Feature/PanelLayoutTest.php::test_create_account_item_is_shown_to_the_admin` |
| #38 | Layout do painel `x-layouts.panel` | Não existia. Agora usa o `x-layouts.app` com barra, menu em gaveta e mensagem de sessão. Nenhuma tela usa ainda. | `Feature/PanelLayoutTest.php::test_panel_layout_composes_the_app_layout_with_menu_and_drawer`, `Feature/PanelLayoutTest.php::test_panel_layout_shows_the_session_message`, `Feature/PanelLayoutTest.php::test_panel_layout_uses_the_app_name_without_title`. Conferência manual no navegador: a partir da primeira tela do painel na fase C. |
| #39 | Tela de login no layout novo | Usava o layout antigo, com Bootstrap e jQuery. Agora usa o `x-layouts.guest` e os componentes do C0, com os mesmos campos, textos e links. | `Feature/AccountTest.php::test_sign_in_page_uses_the_new_layout_with_the_same_fields_and_texts`, `Feature/AccountTest.php::test_sign_in_page_no_longer_links_to_sign_up`, `Feature/FrontendLibrariesTest.php::test_page_does_not_load_the_vite_assets` (o caso das contas passou a ser `/student-registration`). Conferência manual no navegador: pendente. |
| #39 | Credencial inválida no login | Alerta verde com a mensagem. Agora alerta de erro, com o mesmo texto. | `Feature/AccountTest.php::test_wrong_password_shows_the_error_alert_on_the_sign_in_page`, `Feature/AccountTest.php::test_does_not_sign_in_with_wrong_password` |
| #39 | Erro de validação no login | Só o erro da senha aparecia, e o usuário digitado se perdia. Agora os dois erros aparecem embaixo dos campos e o usuário volta preenchido. | `Feature/AccountTest.php::test_empty_sign_in_shows_the_errors_under_the_fields`, `Feature/AccountTest.php::test_username_comes_back_after_a_validation_error` |
| #39 | "Remember me" no login | Coberto só no `AuthService`. Agora também pela rota: grava o token e o cookie de lembrar. | `Feature/AccountTest.php::test_remember_me_keeps_the_librarian_signed_in` |
| #40 | Tela de criação de conta no layout novo | Usava o layout antigo das contas (de visitante), com Bootstrap e jQuery. Agora usa o `x-layouts.panel`, com o menu, e os componentes do C0, com os mesmos campos, textos e link. | `Feature/AccountTest.php::test_admin_sees_the_create_account_form_in_the_panel_layout` (antes `test_admin_sees_the_create_account_form`, só com o título). Conferência manual no navegador: pendente. |
| #40 | Mensagem de conta criada | Alerta verde do layout antigo. Agora alerta de sucesso do layout do painel, com o mesmo texto. | `Feature/AccountTest.php::test_created_account_shows_the_success_alert_on_the_form`, `Feature/AccountTest.php::test_admin_creates_librarian_account_without_name` |
| #40 | Erro de validação na criação de conta | O erro aparecia em texto solto, sem destaque. Agora aparece embaixo do campo, com borda vermelha. O usuário continua voltando preenchido, e as senhas não. | `Feature/AccountTest.php::test_empty_create_account_shows_the_errors_under_the_fields`, `Feature/AccountTest.php::test_username_comes_back_after_a_create_account_error`, `Feature/AccountTest.php::test_create_account_rejects_duplicated_username` |
| #41 | Select de formulário `x-select` | Não existia. Agora mostra label, opções, a opção do `old()` (ou do `value`) marcada e o erro do `@error`. | `Feature/FrontComponentsTest.php::test_select_renders_label_and_options_without_a_selected_one`, `Feature/FrontComponentsTest.php::test_select_marks_the_old_value`, `Feature/FrontComponentsTest.php::test_select_marks_the_given_value_without_old_input`, `Feature/FrontComponentsTest.php::test_select_shows_the_validation_error` |
| #41 | Tela de cadastro de estudante no layout novo | Usava o layout antigo das contas, com Bootstrap e jQuery. Agora usa o `x-layouts.guest` e os componentes, com os mesmos campos, opções, textos e link. | `Feature/StudentPagesTest.php::test_registration_form_uses_the_new_layout_with_the_same_fields_and_texts`, `Feature/StudentPagesTest.php::test_registration_form_starts_without_a_selected_branch_or_category` (o select conferido passou a ser o do `x-select`), `Feature/FrontendLibrariesTest.php::test_page_does_not_load_the_vite_assets` (o caso das contas passou a ser `/book`). Conferência manual no navegador: pendente. |
| #41 | Mensagem de cadastro de estudante | Alerta verde do layout antigo. Agora alerta de sucesso do layout de visitante, com o mesmo texto. | `Feature/StudentPagesTest.php::test_registration_shows_the_success_alert_on_the_form`, `Feature/StudentTest.php::test_public_registration_creates_pending_student` |
| #41 | Erro de validação no cadastro de estudante | Os erros apareciam em texto solto, juntos no fim de cada linha. Agora cada um aparece embaixo do seu campo, com borda vermelha. O que foi digitado e as opções escolhidas continuam voltando. | `Feature/StudentPagesTest.php::test_invalid_registration_shows_the_errors_under_the_fields_with_the_typed_input`, `Feature/StudentPagesTest.php::test_registration_form_keeps_the_chosen_branch_and_category_after_an_error` |
| #42 | Busca pública de livros no layout novo | Usava o layout antigo das contas e o `script.searchbook.js`, que chamava `GET /books/{termo}` e montava a tabela com Underscore. Agora é um formulário GET no `x-layouts.guest`, com a tabela pronta no servidor, os mesmos textos e colunas, e a busca vazia só mostra o formulário. | `Feature/PublicBookSearchTest.php::test_page_shows_only_the_form_without_a_search`, `Feature/PublicBookSearchTest.php::test_search_lists_books_by_title_or_author_with_category_and_availability`, `Feature/PublicBookSearchTest.php::test_blank_or_non_text_search_shows_only_the_form`, `Feature/PublicBookSearchTest.php::test_search_without_results_shows_the_empty_message`, `Feature/PublicBookSearchTest.php::test_search_accepts_terms_with_a_slash`, `Feature/ReferenceListsTest.php::test_composer_keeps_a_list_passed_by_the_controller` (passou a conferir a categoria nos resultados), `Feature/FrontendLibrariesTest.php::test_page_does_not_load_the_vite_assets` (o exemplo de tela antiga passou a ser `/all-books`). Conferência manual no navegador: pendente. |
| #42 | Paginação da busca pública | A lista vinha inteira. Agora vem em páginas de 20, e os links mantêm a busca. | `Feature/PublicBookSearchTest.php::test_results_are_paginated_keeping_the_search` |
| #43 | Cadastro de livro no layout novo | Usava o layout antigo do painel e o `script.addbook.js`, que mandava o livro como JSON em `add_book_data` por AJAX e mostrava a resposta em texto. Agora é um formulário POST no `x-layouts.panel`, com os mesmos campos, textos e opções; o `POST /books` redireciona para `/add-books` com a mensagem de sucesso. | `Feature/BooksTest.php::test_add_books_page_uses_the_panel_layout_with_the_same_fields_and_texts`, `Feature/BooksTest.php::test_store_creates_book_and_its_copies`, `Feature/BooksTest.php::test_added_book_shows_the_success_alert_on_the_form`, `Feature/BooksTest.php::test_store_requires_a_signed_in_librarian`. Conferência manual no navegador: pendente. |
| #43 | Erros do cadastro de livro | O script barrava campos vazios com "Book Details Not Complete", e o resto vinha do servidor num alerta. Agora o servidor valida tudo e cada erro aparece embaixo do seu campo, inclusive a quantidade inteira maior que 0 do A13; o que foi digitado volta. | `Feature/BooksTest.php::test_store_requires_at_least_one_copy`, `Feature/BooksTest.php::test_store_with_blank_text_fields_is_rejected`, `Feature/BooksTest.php::test_typed_values_come_back_after_an_error` |
| #44 | Lista de livros no layout novo | Usava o layout antigo do painel e o `script.addbook.js`, que chamava `GET /books?category_id=...` e montava as linhas com Underscore. Agora é um formulário GET no `x-layouts.panel`, com a tabela pronta no servidor, as mesmas colunas, o mesmo título e o mesmo texto de lista vazia; trocar a categoria recarrega a lista. | `Feature/BooksTest.php::test_all_books_page_lists_books_with_copy_counts`, `Feature/BooksTest.php::test_all_books_page_filters_by_category`, `Feature/BooksTest.php::test_all_books_page_starts_with_the_first_category`, `Feature/BooksTest.php::test_all_books_page_without_books_in_the_category_shows_the_empty_message`, `Feature/RouteAccessTest.php::test_authenticated_page_redirects_visitors_to_sign_in`, `Feature/RouteAccessTest.php::test_authenticated_page_is_shown_to_signed_in_users`, `Feature/FrontendLibrariesTest.php::test_page_does_not_load_the_vite_assets` (o exemplo de tela antiga passou a ser `/registered-students`). Conferência manual no navegador: pendente. |
| #44 | Paginação e categoria inválida na lista de livros | A lista vinha inteira, e o filtro só chegava pelo select. Agora vem em páginas de 20, com a categoria mantida nos links; uma categoria que não existe ou que não é texto (`?category_id[]=`) mostra a primeira categoria, sem erro. | `Feature/BooksTest.php::test_all_books_page_is_paginated_keeping_the_category`, `Feature/BooksTest.php::test_all_books_page_with_malformed_or_unknown_category_uses_the_first`, `Feature/BooksTest.php::test_all_books_page_without_categories_shows_the_empty_message` (sem nenhuma categoria cadastrada, 200 com "No Books in this category") |
| #44 | `GET /books` (lista de livros em JSON, pública) | Respondia a lista com os contadores de exemplares. Só a lista de livros usava; agora responde 405. | `Feature/RouteAccessTest.php::test_books_json_list_is_gone` (antes `test_books_resource_is_public`) |
| #14 | Botões de logout na navbar e na leftbar | Eram links. Agora são formulários com botão, com a mesma aparência. | Conferência manual no navegador: pendente (o PR #14 relata a conferência, sem print no repositório). |

## PRs sem mudança de comportamento

Estes PRs não mudaram comportamento de propósito. Os testes indicados garantem que o comportamento ficou igual.

| PR | O que fez | Teste que garante |
|---|---|---|
| #2, #3, #10, #15, #17, #23 | Documentação e CI. | Não se aplica. |
| #6 | Escopos e relações no `Student` e Form Request no cadastro público. | `Feature/StudentModelTest.php::test_pending_scope_returns_only_students_waiting_for_approval`, `Feature/StudentModelTest.php::test_loaded_relations_do_not_replace_the_id_columns_in_json`, `Feature/StudentTest.php::test_invalid_registration_redirects_even_when_the_request_asks_for_json` |
| #12 | `AuthService` e `SignInRequest` no login. | `Feature/AccountTest.php::test_does_not_sign_in_with_wrong_password`, `Unit/Services/AuthServiceTest.php::test_remember_flag_sets_remember_token` |
| #16 | Remoção de `sortQuery()` e `paginateQuery()` do `BaseController`. | Suíte completa, sem teste novo. |
| #19 | `URL::route` trocado por `route()` nas views de conta. | `Feature/RouteAccessTest.php::test_guest_page_is_shown_to_visitors` |
| #20 | Testes unitários do `AuthService`. | `Unit/Services/AuthServiceTest.php::test_authenticates_user_with_valid_credentials`, `Unit/Services/AuthServiceTest.php::test_throws_when_password_is_invalid`, `Unit/Services/AuthServiceTest.php::test_throws_when_user_does_not_exist` |
| #21 | `CreateAccountRequest` no cadastro de conta. | `Feature/AccountTest.php::test_create_account_requires_matching_passwords`, `Feature/AccountTest.php::test_create_account_rejects_duplicated_username` |
| #22 | Trait `Filterable` no lugar de `BaseController::filterQuery`. | `Feature/StudentTest.php::test_listing_filters_by_branch`, `Feature/StudentTest.php::test_pending_listing_filters_by_branch` |

## Mudanças ainda sem teste automatizado

- POST sem token CSRF responde 419 (#1). O Laravel desliga a checagem de CSRF nos testes.
- Mensagens na tela escapadas pelo `{{ }}` (#1).
- Página "Server Error" num 500 fora do AJAX (#13).
- Listagem de empréstimos com `book_name: null` quando o livro não existe, e a nova ordem das chaves (#7).
- Mensagem interna diferente na ficha do aluno com dados inconsistentes, que continua 500 (#8).
- Todas as linhas da seção Front que dependem só da conferência manual no navegador, ainda sem print.
- O teste das rotas vazias de `/issue-log` só entra no `master` com o merge do #24.
