<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Komsel Care')</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        @stack('head')
    </head>
    <body>
        @php
            $navItems = [];

            if (auth()->check()) {
                $base = auth()->user()->role;

                $navItems = match ($base) {
                    'admin' => [
                        ['label' => 'Dashboard', 'route' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard')],
                        ['label' => 'Pengguna', 'route' => route('admin.users.index'), 'active' => request()->routeIs('admin.users.*')],
                        ['label' => 'Komsel', 'route' => route('admin.komsels.index'), 'active' => request()->routeIs('admin.komsels.*')],
                        ['label' => 'Registrasi Wajah', 'route' => route('admin.faces.index'), 'active' => request()->routeIs('admin.faces.*')],
                        ['label' => 'Pertemuan', 'route' => route('admin.pertemuans.index'), 'active' => request()->routeIs('admin.pertemuans.*')],
                    ],
                    'pemimpin', 'sekretaris' => [
                        ['label' => 'Dashboard', 'route' => route($base.'.dashboard'), 'active' => request()->routeIs($base.'.dashboard')],
                        ['label' => 'Pertemuan', 'route' => route($base.'.pertemuans.index'), 'active' => request()->routeIs($base.'.pertemuans.*')],
                        ['label' => 'Laporan', 'route' => route($base.'.reports.dashboard'), 'active' => request()->routeIs($base.'.reports.*')],
                        ['label' => 'Riwayat Kehadiran', 'route' => route('jemaat.kehadiran.index'), 'active' => request()->routeIs('jemaat.kehadiran.*')],

                    ],
                    default => [
                        ['label' => 'Dashboard', 'route' => route('jemaat.dashboard'), 'active' => request()->routeIs('jemaat.dashboard')],
                        ['label' => 'Riwayat Kehadiran', 'route' => route('jemaat.kehadiran.index'), 'active' => request()->routeIs('jemaat.kehadiran.*')],
                    ],
                };
            }
        @endphp

        <div class="min-h-screen bg-[radial-gradient(circle_at_top_left,_rgba(141,107,45,0.12),_transparent_32%),linear-gradient(180deg,_#f7f3ea_0%,_#f5f5f4_45%,_#fafaf9_100%)]">
            <header class="border-b border-white/60 bg-white/70 backdrop-blur-xl">
                <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-[var(--color-brand-500)]">Absensi Komsel</p>
                        <h1 class="mt-1 text-xl font-semibold tracking-tight text-stone-900 sm:text-2xl">@yield('page_heading', 'Sistem Manajemen dan Absensi Komunitas Sel')</h1>
                        @hasSection('page_subtitle')
                            <p class="mt-1 max-w-3xl text-sm text-stone-500">@yield('page_subtitle')</p>
                        @endif
                    </div>

                    @auth
                        <div class="flex flex-wrap items-center gap-3 print:hidden">
                            <div class="rounded-full border border-stone-200 bg-white px-4 py-2 text-sm text-stone-700">
                                <span class="font-semibold">{{ auth()->user()->nama }}</span>
                                <span class="mx-2 text-stone-300">•</span>
                                <span class="capitalize">{{ auth()->user()->role }}</span>
                            </div>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn-secondary">Logout</button>
                            </form>
                        </div>
                    @endauth
                </div>
            </header>

            @auth
                <nav class="mx-auto max-w-7xl px-4 py-4 print:hidden">
                    <button
                        type="button"
                        id="nav-toggle"
                        class="btn-secondary w-full justify-between lg:hidden"
                        aria-controls="nav-menu"
                        aria-expanded="false"
                    >
                        <span>Menu</span>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </button>

                    <div id="nav-menu" class="mt-2 hidden flex-col gap-2 lg:mt-0 lg:flex lg:flex-row lg:flex-wrap">
                        @foreach ($navItems as $item)
                            <a
                                href="{{ $item['route'] }}"
                                class="{{ $item['active'] ? 'bg-stone-900 text-white' : 'bg-white text-stone-700 hover:bg-stone-50' }} rounded-full border border-stone-200 px-4 py-2 text-sm font-medium transition"
                            >
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                </nav>
            @endauth

            <main class="mx-auto max-w-7xl px-4 pb-10">
                @yield('content')
            </main>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            (() => {
                const toggle = document.getElementById('nav-toggle');
                const menu = document.getElementById('nav-menu');

                if (!toggle || !menu) {
                    return;
                }

                toggle.addEventListener('click', () => {
                    const open = menu.classList.toggle('hidden') === false;
                    menu.classList.toggle('flex', open);
                    toggle.setAttribute('aria-expanded', String(open));
                });
            })();

            document.addEventListener('submit', (event) => {
                const form = event.target;

                if (!form.matches('[data-swal-confirm]') || form.dataset.submitting === 'true') {
                    return;
                }

                event.preventDefault();

                Swal.fire({
                    title: form.dataset.swalTitle || 'Anda yakin?',
                    text: form.dataset.swalConfirm,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: form.dataset.swalConfirmButton || 'Ya, lanjutkan',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#78716c',
                    reverseButtons: true,
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.dataset.submitting = 'true';
                        HTMLFormElement.prototype.submit.call(form);
                    }
                });
            });

            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: @json(session('success')),
                    confirmButtonColor: '#1f6d5a',
                });
            @endif

            @if (session('warning'))
                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian',
                    text: @json(session('warning')),
                    confirmButtonColor: '#d97706',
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
