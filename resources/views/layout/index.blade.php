<!DOCTYPE html>
<html lang="en">
<head>
    @include('common.head')
</head>
<body>

    @include('layout.template_navbar')

<div class="wrapper">
    <div class="container">
        <div class="row">

            @include('layout.template_leftbar')

            <div class="span9">

            @include('account.message')
            @yield('content')

            </div>
        </div>
    </div>    
</div>

    @include('layout.template_footer')
    

@include('common.scripts')

</body>
</html>