function issueBook(bookID, studentID, selectedForm){
    ajaxHelper.request({
        type : 'POST',
        url : config.path.ajax + '/issue-log',
        data : {
            data : {
                bookID : bookID,
                studentID : studentID
            }
        },
        loading : selectedForm,
        alertTarget : selectedForm,
        success: function(data) {
            ajaxHelper.showAlert(selectedForm, 'success', data);
        }
    });
}

function returnBook(bookID, selectedForm){
    ajaxHelper.request({
        type : 'POST',
        url : config.path.ajax + '/issue-log/' + bookID + '/return',
        loading : selectedForm,
        alertTarget : selectedForm,
        success: function(data) {
            ajaxHelper.showAlert(selectedForm, 'success', data);
        }
    });
}

$(document).ready(function(){
    $(document).on("click","#issuebook",function(){
        var selectedForm = $(this).parents('form'),
            studentID = selectedForm.find("input[data-form-field~=student-issue-id]").val(),
            bookID = selectedForm.find("input[data-form-field~=book-issue-id]").val();
        
        if(studentID == "" || bookID == ""){
            ajaxHelper.showAlert(selectedForm, 'danger', "Invalid Data");
        } else {
            issueBook(bookID, studentID, selectedForm);
        }
    });

    $(document).on("click","#returnbook",function(){
        var selectedForm = $(this).parents('form'),
            bookID = selectedForm.find("input[data-form-field~=book-issue-id]").val();
        
        if(bookID == ""){
            ajaxHelper.showAlert(selectedForm, 'danger', "Invalid Data");
        } else {
            returnBook(bookID, selectedForm);
        }
    });

});