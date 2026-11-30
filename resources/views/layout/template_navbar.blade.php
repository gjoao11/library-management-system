<div class="navbar navbar-fixed-top">
    <div class="navbar-inner">
        <div class="container">
            <a class="btn btn-navbar" data-toggle="collapse" data-target=".navbar-inverse-collapse">
                <i class="icon-reorder shaded"></i></a>
                <a class="brand" href="{{ URL::route('home') }}">ALMS</a>
            <div class="nav-collapse collapse navbar-inverse-collapse">
                <ul class="nav pull-right">
                    <li class="nav-user dropdown"><a href="#" class="dropdown-toggle" data-toggle="dropdown" data-target=".nav-user">
                        <img src="{{ asset('static/images/user.png') }}" class="nav-avatar" />
                        <b class="caret"></b></a>
                        <ul class="dropdown-menu">
                            <li><a href="https://github.com/prabhakar267/library-management-system" target="_blank">Fork on Github</a></li>
                            <li class="divider"></li>
                            <li>
                                <form action="{{ route('account-sign-out') }}" method="POST" class="logout-form">
                                    @csrf
                                    <button type="submit" class="logout-link">Logout</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>