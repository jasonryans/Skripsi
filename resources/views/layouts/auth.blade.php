<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Komsel Care')</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body>
        <div class="min-h-screen">
            <main class="mx-auto grid min-h-screen w-full max-w-6xl place-items-center px-3 py-10 sm:px-6">
                @yield('content')
            </main>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: @json(session('success')),
                    confirmButtonColor: '#8d6b2d',
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Terjadi kesalahan',
                    text: @json(session('error')),
                    confirmButtonColor: '#dc2626',
                });
            @endif
        </script>
        @stack('scripts')
    </body>
</html>
