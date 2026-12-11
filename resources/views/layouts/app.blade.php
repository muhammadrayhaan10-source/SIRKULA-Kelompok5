<!DOCTYPE html>
<html lang="id" data-footer="true" data-color="light-green">

@include('layouts.head')

<body>
    <div id="root">
        @include('layouts.navbar')

        <main>
            @yield('content')
        </main>

        <!-- Layout Footer Start -->
        @include('layouts.footer')
        <!-- Layout Footer End -->
    </div>

    @stack('modals')

    <!-- Vendor Scripts Start -->
    @include('layouts.scripts')
    <!-- Page Specific Scripts End -->
</body>

</html>
