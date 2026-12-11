<x-layouts.panel title="Automated Library Management System">
    @php($boxes = ['book' => ['lucide-list', 'Find Book'], 'issue' => ['lucide-book', 'Find Book Issue'], 'student' => ['lucide-user', 'Find Student']])

    <div class="space-y-4" x-data="{ open: @js($open) }">
        <section class="card card-border bg-base-100">
            <div class="card-body">
                <h1 class="card-title">Automated Library Management System</h1>
            </div>
        </section>

        {{-- Sem JavaScript, cada caixa recarrega a página com o módulo dela aberto. --}}
        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ($boxes as $module => [$icon, $label])
                <a href="{{ route('home', [$module => '']) }}" class="btn h-auto flex-col py-4" x-on:click.prevent="open = '{{ $module }}'">
                    <x-icon :name="$icon" class="size-6" aria-hidden="true" />
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <section class="card card-border bg-base-100" x-show="open === 'book'" @if ($open !== 'book') style="display: none" @endif>
            <div class="card-body">
                <form action="{{ route('home') }}" method="GET">
                    <div class="fieldset">
                        <label class="fieldset-legend" for="home-book">Name or author<br>of the book</label>
                        <textarea id="home-book" name="book" rows="2" class="textarea w-full">{{ $open === 'book' ? $term : '' }}</textarea>
                    </div>

                    <div class="card-actions mt-2">
                        <x-button>Submit</x-button>
                    </div>
                </form>

                @if ($books)
                    @php($categories = $categories_list->pluck('category', 'id'))

                    <x-table :headers="['Book ID', 'Book Title', 'Author', 'Description', 'Category', 'Status']" empty="No such books found in library">
                        @foreach ($books as $book)
                            <tr>
                                <td>{{ $book->book_id }}</td>
                                <td>{{ $book->title }}</td>
                                <td>{{ $book->author }}</td>
                                <td>{{ $book->description }}</td>
                                <td>{{ $categories[$book->category_id] ?? '' }}</td>
                                <td>
                                    @if ($book->availability)
                                        <span class="badge badge-success">Available</span>
                                    @else
                                        <span class="badge badge-error">Not Available</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </x-table>

                    <x-pagination :paginator="$books" />
                @endif
            </div>
        </section>

        <section class="card card-border bg-base-100" x-show="open === 'issue'" @if ($open !== 'issue') style="display: none" @endif>
            <div class="card-body">
                <form action="{{ route('home') }}" method="GET">
                    <x-field name="issue" id="home-issue" label="Enter Book ID" type="number" :value="$open === 'issue' ? $term : null" :keep-old="false" />

                    <div class="card-actions mt-2">
                        <x-button>Submit</x-button>
                    </div>
                </form>

                @if ($open === 'issue' && $error)
                    <x-alert type="error">{{ $error }}</x-alert>
                @endif

                @if ($copy)
                    <h2 class="font-semibold">Book Details</h2>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                        <dt class="font-semibold">Book Name</dt>
                        <dd>{{ $copy['book_name'] }}</dd>
                        <dt class="font-semibold">Author</dt>
                        <dd>{{ $copy['author'] }}</dd>
                        <dt class="font-semibold">Book Category</dt>
                        <dd>{{ $copy['category'] }}</dd>
                        <dt class="font-semibold">Available Status</dt>
                        <dd>{{ $copy['available_status'] ? 'true' : 'false' }}</dd>
                        <dt class="font-semibold">Date of addition</dt>
                        <dd>{{ $copy['updated_at'] }}</dd>
                    </dl>

                    @isset($copy['student'])
                        <h2 class="font-semibold">Student Details</h2>
                        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                            <dt class="font-semibold">Student ID</dt>
                            <dd>{{ $copy['student']['student_id'] }}</dd>
                            <dt class="font-semibold">Student Name</dt>
                            <dd>{{ $copy['student']['first_name'] }} {{ $copy['student']['last_name'] }}</dd>
                            <dt class="font-semibold">Student Category</dt>
                            <dd>{{ $copy['student']['category'] }}</dd>
                            <dt class="font-semibold">Roll Number</dt>
                            <dd>{{ $copy['student']['roll_num'] }}</dd>
                        </dl>
                    @endisset
                @endif
            </div>
        </section>

        <section class="card card-border bg-base-100" x-show="open === 'student'" @if ($open !== 'student') style="display: none" @endif>
            <div class="card-body">
                <form action="{{ route('home') }}" method="GET">
                    <x-field name="student" id="home-student" label="Enter Student ID" :value="$open === 'student' ? $term : null" :keep-old="false" />

                    <div class="card-actions mt-2">
                        <x-button>Submit</x-button>
                    </div>
                </form>

                @if ($open === 'student' && $error)
                    <x-alert type="error">{{ $error }}</x-alert>
                @endif

                @if ($student)
                    {{-- Como no template antigo: o serviço só deixa "approved" no pendente e "rejected" no rejeitado. --}}
                    @php($fields = $student->getAttributes())
                    @php($approved = ! array_key_exists('approved', $fields) && ! array_key_exists('rejected', $fields))

                    <h2 class="font-semibold">Student Details</h2>
                    @if (array_key_exists('approved', $fields))
                        <p class="font-semibold text-error">Not Approved</p>
                    @endif
                    @if (array_key_exists('rejected', $fields))
                        <p class="font-semibold text-error">Rejected</p>
                    @endif
                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                        <dt class="font-semibold">Student ID</dt>
                        <dd>{{ $student->student_id }}</dd>
                        <dt class="font-semibold">Name of Student</dt>
                        <dd>{{ $student->first_name }} {{ $student->last_name }}</dd>
                        <dt class="font-semibold">Student Category</dt>
                        <dd>{{ $student->category }}</dd>
                        <dt class="font-semibold">Email ID</dt>
                        <dd>{{ $student->email_id }}</dd>
                        <dt class="font-semibold">Roll Number</dt>
                        <dd>{{ $student->roll_num }}/{{ $student->branch }}/{{ $student->year }}</dd>
                        @if ($approved)
                            <dt class="font-semibold">Number of Books Issued</dt>
                            <dd>{{ $student->books_issued }}</dd>
                        @endif
                    </dl>

                    @if ($approved && $student->issued_books->isNotEmpty())
                        <h2 class="font-semibold">Issued Books' Details</h2>
                        @foreach ($student->issued_books as $issued)
                            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                                <dt class="font-semibold">Issue ID</dt>
                                <dd>{{ $issued->book_issue_id }}</dd>
                                <dt class="font-semibold">Name of Book</dt>
                                <dd>{{ $issued->name }}</dd>
                                <dt class="font-semibold">Issued On</dt>
                                <dd>{{ $issued->issued_at }}</dd>
                            </dl>
                        @endforeach
                    @endif
                @endif
            </div>
        </section>
    </div>
</x-layouts.panel>
