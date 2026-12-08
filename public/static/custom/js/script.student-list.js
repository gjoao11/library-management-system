// Listagem de estudantes com os filtros de curso, categoria e ano. Usada nas
// telas de aprovação (script.student-approval.js) e de aprovados
// (script.students.js), que antes repetiam este código inteiro.
var studentList = (function(){

    // Cada filtro só vai na URL quando não está em "All" (valor 0).
    function filtersQuery() {
        var query = [];

        if ($('#branch_select').val() != 0) {
            query.push('branch=' + encodeURIComponent($('#branch_select').val()));
        }

        if ($('#year_select').val() != 0) {
            query.push('year=' + encodeURIComponent($('#year_select').val()));
        }

        if ($('#category_select').val() != 0) {
            query.push('category=' + encodeURIComponent($('#category_select').val()));
        }

        return query.join('&');
    }

    function load(options) {
        var table = $(options.table),
            rowTemplate = _.template($(options.template).html());

        return ajaxHelper.request({
            url: options.url + '?' + filtersQuery(),
            loading: table,
            error: function(xhr) {
                // readyState 0: a chamada nem chegou ao servidor (por exemplo, a
                // página foi fechada no meio da carga). Nesse caso não há o que avisar.
                if (xhr.readyState === 0) {
                    return;
                }
                ajaxHelper.showAlert(table.parents('.module-body'), 'danger', ajaxHelper.errorMessage(xhr));
            },
            success: function(data) {
                if ($.isEmptyObject(data)) {
                    table.html('<tr><td colspan="99">' + options.emptyMessage + '</td></tr>');
                    return;
                }

                table.html('');
                for (var student in data) {
                    table.append(rowTemplate(data[student]));
                }
            }
        });
    }

    function reloadOnFilterChange(reload) {
        $('#branch_select, #category_select, #year_select').change(function() {
            reload();
        });
    }

    return {
        load: load,
        reloadOnFilterChange: reloadOnFilterChange
    };
})();
