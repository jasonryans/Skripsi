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

        <div class="min-h-screen">
            <header class="border-b border-line bg-white">
                <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-3 py-3 sm:px-6">
                    <span class="text-base font-semibold text-stone-900">Absensi Komsel</span>

                    @auth
                        <div class="flex items-center gap-3 text-sm print:hidden">
                            <span class="hidden text-stone-700 sm:inline">
                                <span class="font-semibold">{{ auth()->user()->nama }}</span>
                                <span class="text-stone-500">({{ auth()->user()->role }})</span>
                            </span>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn-secondary">Keluar</button>
                            </form>
                        </div>
                    @endauth
                </div>

                @auth
                    <nav class="mx-auto max-w-6xl px-3 sm:px-6 print:hidden">
                        <button
                            type="button"
                            id="nav-toggle"
                            class="btn-secondary mb-3 w-full justify-between lg:hidden"
                            aria-controls="nav-menu"
                            aria-expanded="false"
                        >
                            <span>Menu</span>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M4 7h16M4 12h16M4 17h16" />
                            </svg>
                        </button>

                        <div id="nav-menu" class="hidden flex-col pb-3 lg:flex lg:flex-row lg:gap-6 lg:pb-0">
                            @foreach ($navItems as $item)
                                <a
                                    href="{{ $item['route'] }}"
                                    class="{{ $item['active'] ? 'border-[var(--color-brand-500)] text-stone-900' : 'border-transparent text-stone-600 hover:text-stone-900' }} border-l-2 py-2.5 pl-3 text-sm font-semibold transition lg:-mb-px lg:border-b-2 lg:border-l-0 lg:py-3 lg:pl-0"
                                >
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </nav>
                @endauth
            </header>

            <main class="mx-auto max-w-6xl px-3 pb-12 sm:px-6">
                <div class="pb-6 pt-8">
                    <h1 class="text-2xl font-semibold text-stone-900">@yield('page_heading', 'Komsel Care')</h1>
                    @hasSection('page_subtitle')
                        <p class="mt-1 max-w-3xl text-sm text-stone-600">@yield('page_subtitle')</p>
                    @endif
                </div>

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
                    confirmButtonColor: '#8d6b2d',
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
