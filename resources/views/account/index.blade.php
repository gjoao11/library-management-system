<!DOCTYPE html>
<html lang="en">
<head>
    @include('common.head')
</head>
<body>

    @include('account.navigation_top')
    @include('account.message')
    @yield('content')
    @include('account.navigation_bottom')

@include('common.scripts')

</body>
</html>