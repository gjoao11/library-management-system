<x-layouts.panel title="Automated Library Management System">
    {{-- Os dois formulários mandam data[bookID]: só o que falhou recebe o que foi digitado. --}}
    @php($issueFailed = $errors->hasBag('issue') || session()->has('issue_error'))
    @php($returnFailed = $errors->hasBag('return') || session()->has('return_error'))
    {{-- Ao voltar pelo histórico (bfcache), o pageshow reabilita o botão travado no envio. --}}

    <section class="card card-border bg-base-100 max-w-2xl">
        <form class="card-body" action="{{ route('issue-log.store') }}" method="POST" x-data="{ sending: false }" x-on:submit="sending ? $event.preventDefault() : sending = true" x-on:pageshow.window="if ($event.persisted) sending = false">
            @csrf
            <h2 class="card-title">Issue a new Book</h2>

            <x-session-alert key="issue_success" />
            <x-session-alert key="issue_error" type="error" />

            <x-field name="data[studentID]" id="issue-student-id" label="Student ID" type="number" placeholder="Enter the student code here" bag="issue" :keep-old="$issueFailed" />
            <x-field name="data[bookID]" id="issue-book-id" label="Book ID" type="number" placeholder="Enter the book code here" bag="issue" :keep-old="$issueFailed" />

            <div class="card-actions mt-2">
                <x-button x-bind:disabled="sending">Issue Book</x-button>
            </div>
        </form>
    </section>

    <section class="card card-border bg-base-100 max-w-2xl">
        <form class="card-body" action="{{ route('issue-log-return') }}" method="POST" x-data="{ sending: false }" x-on:submit="sending ? $event.preventDefault() : sending = true" x-on:pageshow.window="if ($event.persisted) sending = false">
            @csrf
            <h2 class="card-title">Return a Book</h2>

            <x-session-alert key="return_success" />
            <x-session-alert key="return_error" type="error" />

            <x-field name="data[bookID]" id="return-book-id" label="Book ID" type="number" placeholder="Enter the book code here" bag="return" :keep-old="$returnFailed" />

            <div class="card-actions mt-2">
                <x-button x-bind:disabled="sending">Return Book</x-button>
            </div>
        </form>
    </section>
</x-layouts.panel>
