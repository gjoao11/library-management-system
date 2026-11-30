function loadResults(){
    studentList.load({
        url: config.path.ajax + '/student/create',
        table: '#students-table',
        template: '#allstudents_show',
        emptyMessage: 'No Students for these filters'
    });
}

$(document).ready(function(){
    studentList.reloadOnFilterChange(loadResults);
    loadResults();
});
