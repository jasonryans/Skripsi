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
                        ['label' => 'Pertemuan', 'route' => route('admin.pertemuans.index'), 'active' => request()->routeIs('admin.pertemuans.*')],
                        ['label' => 'Laporan', 'route' => route('admin.reports.dashboard'), 'active' => request()->routeIs('admin.reports.*')],
                    ],
                    'pemimpin', 'sekretaris' => [
                        ['label' => 'Dashboard', 'route' => route($base.'.dashboard'), 'active' => request()->routeIs($base.'.dashboard')],
                        ['label' => 'Pertemuan', 'route' => route($base.'.pertemuans.index'), 'active' => request()->routeIs($base.'.pertemuans.*')],
                        ['label' => 'Registrasi Wajah', 'route' => route($base.'.faces.index'), 'active' => request()->routeIs($base.'.faces.*')],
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
                        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-stone-900">@yield('page_heading', 'Sistem Manajemen dan Absensi Komunitas Sel')</h1>
                    </div>

                    @auth
                        <div class="flex flex-wrap items-center gap-3">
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
                <nav class="mx-auto flex max-w-7xl flex-wrap gap-2 px-4 py-4">
                    @foreach ($navItems as $item)
                        <a
                            href="{{ $item['route'] }}"
                            class="{{ $item['active'] ? 'bg-stone-900 text-white' : 'bg-white text-stone-700 hover:bg-stone-50' }} rounded-full border border-stone-200 px-4 py-2 text-sm font-medium transition"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
            @endauth

            <main class="mx-auto max-w-7xl px-4 pb-10">
                @if (session('success'))
                    <div class="mb-4 rounded-3xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">{{ session('success') }}</div>
                @endif
                @if (session('warning'))
                    <div class="mb-4 rounded-3xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">{{ session('warning') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-3xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">{{ session('error') }}</div>
                @endif

                @yield('content')
            </main>
        </div>
        @stack('scripts')
    </body>
</html>
