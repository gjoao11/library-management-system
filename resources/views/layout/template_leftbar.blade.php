<div class="span3">
    <div class="sidebar">
        <ul class="widget widget-menu unstyled">
            <li>
                <a href="{{ route('home') }}">
                    <i class="menu-icon icon-home"></i>Home
                </a>
            </li>
            <li>
                <a href="{{ route('students-for-approval') }}">
                    <i class="menu-icon icon-filter"></i>Students for approval
                </a>
            </li>
            <li>
                <a href="{{ route('registered-students') }}">
                    <i class="menu-icon icon-group"></i>All Students Registered
                </a>
            </li>
            <li>
                <a href="{{ route('all-books') }}">
                    <i class="menu-icon icon-th-list"></i>All Books in Library
                </a>
            </li>
            <li>
                <a href="{{ route('add-books') }}">
                    <i class="menu-icon icon-folder-open-alt"></i>Add Books
                </a>
            </li>
            <li>
                <a href="{{ route('issue-return') }}">
                    <i class="menu-icon icon-signout"></i>Issue / Return Books
                </a>
            </li>
            <li>
                <a href="{{ route('currently-issued') }}">
                    <i class="menu-icon icon-list-ul"></i>View all books currently issued
                </a>
            </li>
            @if(auth()->user()?->is_admin)
                <li>
                    <a href="{{ route('account-create') }}">
                        <i class="menu-icon icon-user"></i>Create librarian account
                    </a>
                </li>
            @endif
        </ul>
        
        <ul class="widget widget-menu unstyled">
            <li>
                <form action="{{ route('account-sign-out') }}" method="POST" class="logout-form">
                    @csrf
                    <button type="submit" class="logout-link">
                        <i class="menu-icon icon-wrench"></i>Logout
                    </button>
                </form>
            </li>
        </ul>
    </div>
</div>