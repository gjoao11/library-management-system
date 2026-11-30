function loadResults(){
    studentList.load({
        url: config.path.ajax + '/student',
        table: '#approval-table',
        template: '#approvalstudents_show',
        emptyMessage: 'No Students for approval for these filters'
    });
}

function approveStudent(studentID, flag, btn) {
    var module_body = btn.parents('.module-body');

    ajaxHelper.request({
        type: 'POST',
        data: {
            _method: 'PUT',
            flag: flag
        },
        url: config.path.ajax + '/student/' + studentID,
        loading: '#approval-table',
        // Antes o alerta de erro mostrava só "error"; agora mostra a mensagem do servidor.
        alertTarget: module_body,
        success: function(data) {
            ajaxHelper.showAlert(module_body, 'success', data);
            loadResults();
        }
    });
}

$(document).ready(function(){
    studentList.reloadOnFilterChange(loadResults);

    $(document).on('click', '.student-status', function(){
        var studentID = $(this).parents('tr').data('student-id'),
            flag = $(this).data('status');

        approveStudent(studentID, flag, $(this));
    });

    loadResults();
});
