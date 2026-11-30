<tr data-student-id="<%- obj.student_id %>">
@include('underscore.student_columns')
	<td>
		<a class="btn btn-success student-status" data-status="1">Approve</a>
		<a class="btn btn-danger student-status" data-status="0">Reject</a>
	</td>
</tr>
