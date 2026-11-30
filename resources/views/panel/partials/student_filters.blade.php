{{-- Filtros das listagens de estudantes (aprovação e aprovados). Os ids são lidos por script.student-list.js. --}}
<div class="controls">
    <select class="span3" id="branch_select">
        @foreach($branch_list as $branch)
            <option value="{{ $branch->id }}">{{ $branch->branch }}</option>
        @endforeach
    </select>
    <select class="span3" id="category_select">
        <option value="0">All Categories</option>
        @foreach($student_categories_list as $student_category)
            <option value="{{ $student_category->cat_id }}">{{ $student_category->category }}</option>
        @endforeach
    </select>
    <select class="span3" id="year_select">
        <option value="0">All Years</option>
        <option>2015</option>
        <option>2014</option>
        <option>2013</option>
        <option>2012</option>
        <option>2011</option>
    </select>
</div>
