{{-- Listas que os templates de estudante usam para trocar IDs por nomes, e a listagem comum. --}}
<script type="text/javascript">
    var branches_list = @json($branch_list),
        categories_list = @json($student_categories_list);
</script>
<script type="text/javascript" src="{{ asset('static/custom/js/script.student-list.js') }}"></script>
