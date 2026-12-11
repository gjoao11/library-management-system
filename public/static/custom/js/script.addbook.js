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

    // Desde o C5 só a listagem (/all-books) usa este arquivo.
    loadResults();

});
