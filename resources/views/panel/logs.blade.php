<x-layouts.panel title="Automated Library Management System">
    <section class="card card-border bg-base-100">
        <div class="card-body">
            <h1 class="card-title">Currently Issued Logs</h1>
        </div>
    </section>

    <x-table :headers="['Log ID', 'Book Issue ID', 'Book Name', 'Student ID', 'Student Name', 'Issued On', 'Return Date']" empty="No Logs">
        @foreach ($logs as $log)
            <tr>
                <td>{{ $log['id'] }}</td>
                <td>{{ $log['book_issue_id'] }}</td>
                <td>{{ $log['book_name'] }}</td>
                <td>{{ $log['student_id'] }}</td>
                <td>{{ $log['student_name'] }}</td>
                <td>{{ $log['issued_at'] }}</td>
                <td>{{ $log['return_at'] }}</td>
            </tr>
        @endforeach
    </x-table>

    <x-pagination :paginator="$logs" />
</x-layouts.panel>
