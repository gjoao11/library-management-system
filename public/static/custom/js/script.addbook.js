function loadResults(){

    var url = config.path.ajax 
            + "/books?category_id=" + $('#category_fill').val();

    var table = $('#all-books');
    
    var default_tpl = _.template($('#allbooks_show').html());

    ajaxHelper.request({
        url : url,
        loading : table,
        success : function(data){
            if($.isEmptyObject(data)){
                table.html('<tr><td colspan="99">No Books in this category</td></tr>');
            } else {
                table.html('');
                for (var i = 0; i < data.length; i++) {
                    table.append(default_tpl(data[i]));
                }
            }
        }
    });
}

$(document).ready(function(){

    $("#category_fill").change(function(){
        loadResults();
    });

    $(document).on("click","#addbooks",function(){

        var form = $(this).parents('form'),
            module_body = $(this).parents('.module-body'),
            sendJSON ={},
            send_flag = true,
            f$ = function(selector) {
                return form.find(selector);
            };

        sendJSON.title = f$('input[data-form-field~=title]').val();
        sendJSON.author = f$('input[data-form-field~=author]').val();
        sendJSON.description = f$('textarea[data-form-field~=description]').val();
        sendJSON.category = f$('select[data-form-field~=category]').val();
        sendJSON.number = parseInt(f$('input[data-form-field~=number]').val(), 10);

        // Campo vazio vira NaN, que passava pela checagem antiga (NaN == null é false).
        if(sendJSON.title == "" || sendJSON.author == "" || sendJSON.description == "" || isNaN(sendJSON.number) || sendJSON.number < 1){
            module_body.prepend(templates.alert_box( {type: 'danger', message: 'Book Details Not Complete'} ));
            send_flag = false;
        }
        
        if(send_flag == true){

            ajaxHelper.request({
                type : 'POST',
                data : {
                    add_book_data : JSON.stringify(sendJSON)
                },
                url : config.path.ajax + '/books',
                loading : form,
                alertTarget : module_body,
                success: function(data) {
                    ajaxHelper.showAlert(module_body, 'success', data);
                }
            });
        }
    }); // add books to database

    // O mesmo arquivo serve /add-books e /all-books; só a listagem tem a tabela.
    if($('#allbooks_show').length > 0){
        loadResults();
    }

});
