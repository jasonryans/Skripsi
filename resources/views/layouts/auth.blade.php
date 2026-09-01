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
        <div class="relative min-h-screen overflow-hidden bg-[radial-gradient(circle_at_top,_rgba(141,107,45,0.16),_transparent_30%),linear-gradient(180deg,_#faf7f0_0%,_#f4efe5_46%,_#f8f7f4_100%)]">
            <div class="absolute inset-x-0 top-0 h-56 bg-[radial-gradient(circle,_rgba(31,109,90,0.12),_transparent_68%)]"></div>
            <div class="absolute -left-16 top-20 h-48 w-48 rounded-full bg-[var(--color-brand-100)]/45 blur-3xl"></div>
            <div class="absolute -right-10 bottom-16 h-56 w-56 rounded-full bg-[var(--color-accent-500)]/12 blur-3xl"></div>

            <main class="relative mx-auto grid min-h-screen w-full max-w-7xl place-items-center px-4 py-10">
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
                    confirmButtonColor: '#1f6d5a',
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
