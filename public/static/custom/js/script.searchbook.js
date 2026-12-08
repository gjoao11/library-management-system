function loadResults(string){
    var url = config.path.ajax 
            + "/books/" + encodeURIComponent(string);

    var table = $('#book-results'),
        table_parent_row = table.parents('.row'),
        default_tpl = _.template($('#search_book').html());


    table_parent_row.show();

    ajaxHelper.request({
        url : url,
        loading : table,
        success : function(data){
            if($.isEmptyObject(data)){
                table.html('<tr><td colspan="99">No such books found in library</td></tr>');
            } else {
                table.html('');
                for(var i = 0; i < data.length; i++) {
                    table.append(default_tpl(data[i]));
                }
            }
        }
    });
}

$(document).ready(function(){   
    $("#search_book_button").click(function() {
        var search_query = $(this).parents('form').find('textarea').val();

        if(search_query != '')
            loadResults(search_query);
    });
});
