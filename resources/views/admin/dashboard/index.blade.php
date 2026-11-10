@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('page_heading', 'Dashboard Admin')
@section('page_subtitle', 'Pantau statistik keseluruhan komunitas sel, pertemuan, dan kehadiran.')

@section('content')
    @php
        $trendValues = collect($trend['data'] ?? []);
        $trendHasData = $trendValues->contains(fn ($value) => (float) $value > 0);
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-metric-card label="Jemaat Aktif" :value="$stats['total_jemaat']" hint="Seluruh jemaat aktif di semua komsel" />
        <x-metric-card label="Komsel Aktif" :value="$stats['total_komsel']" hint="Komunitas sel yang masih berjalan" />
        <x-metric-card label="Pertemuan Bulan Ini" :value="$stats['pertemuan_bulan_ini']" hint="Pertemuan yang tercatat bulan berjalan" />
        <a href="{{ route('admin.reports.eligibility', ['sort' => 'asc']) }}" class="block transition hover:opacity-80">
            <x-metric-card class="h-full" :tone="$stats['jemaat_kehadiran_rendah'] > 0 ? 'warning' : 'default'" label="Jemaat Kehadiran < 50%" :value="$stats['jemaat_kehadiran_rendah']" hint="Perlu ditindaklanjuti — lihat daftar →" />
        </a>
    </div>

    <div class="mt-6">
        <section class="panel p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-stone-900">Grafik Kehadiran 4 Bulan Terakhir</h2>
                    <p class="mt-1 text-sm text-stone-500">
                        {{ $trendHasData ? 'Pergerakan rata-rata persentase kehadiran seluruh pertemuan.' : 'Line chart akan tampil setelah data pertemuan mulai tercatat.' }}
                    </p>
                </div>
                <a href="{{ route('admin.reports.dashboard') }}" class="btn-secondary">Lihat laporan lengkap →</a>
            </div>
            <div class="relative mt-6 h-72">
                <canvas id="adminTrendChart" class="h-full w-full"></canvas>
                @unless ($trendHasData)
                    <div class="pointer-events-none absolute inset-0 flex items-center justify-center rounded-[22px] border border-dashed border-stone-200 bg-stone-50/70 text-sm text-stone-500">
                        Belum ada data kehadiran untuk digambarkan.
                    </div>
                @endunless
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="panel overflow-hidden">
            <div class="border-b border-stone-200 px-6 py-4">
                <h2 class="text-lg font-semibold text-stone-900">Pertemuan Komsel Bulan Ini</h2>
                <p class="mt-1 text-sm text-stone-500">Komsel dengan pertemuan paling sedikit tampil di atas.</p>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse ($komselActivity as $komsel)
                    <a href="{{ route('admin.reports.komsel', $komsel) }}" class="flex items-center justify-between gap-3 px-6 py-4 transition hover:bg-stone-50">
                        <div class="min-w-0">
                            <p class="font-medium text-stone-900">{{ $komsel->nama_komsel }}</p>
                            <p class="mt-1 text-sm text-stone-500">
                                {{ $komsel->pertemuans_max_tanggal ? 'Terakhir ' . \Illuminate\Support\Carbon::parse($komsel->pertemuans_max_tanggal)->translatedFormat('d M Y') : 'Belum pernah bertemu' }}
                            </p>
                        </div>
                        <span class="{{ $komsel->pertemuan_bulan_ini_count === 0 ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }} inline-flex shrink-0 rounded-full px-3 py-1 text-xs font-semibold">
                            {{ $komsel->pertemuan_bulan_ini_count }} pertemuan
                        </span>
                    </a>
                @empty
                    <p class="px-4 sm:px-6 py-6 text-sm text-stone-500">Belum ada komsel aktif.</p>
                @endforelse
            </div>
        </section>

        <section class="panel overflow-hidden">
            <div class="border-b border-stone-200 px-6 py-4">
                <h2 class="text-lg font-semibold text-stone-900">Pertemuan Terbaru</h2>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse ($recentPertemuans as $pertemuan)
                    <a href="{{ route('admin.pertemuans.show', $pertemuan) }}" class="block px-6 py-4 transition hover:bg-stone-50">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-medium text-stone-900">{{ $pertemuan->topik_firman }}</p>
                                <p class="mt-1 text-sm text-stone-500">{{ $pertemuan->komsel->nama_komsel }} • {{ $pertemuan->tanggal->translatedFormat('d M Y') }}</p>
                            </div>
                            @php
                                $persen = (float) $pertemuan->persentase_kehadiran;
                                $badgeClass = $persen < 50
                                    ? 'bg-rose-100 text-rose-800'
                                    : ($persen < 75 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800');
                            @endphp
                            <span class="{{ $badgeClass }} inline-flex shrink-0 rounded-full px-3 py-1 text-xs font-semibold">
                                {{ rtrim(rtrim(number_format($persen, 1), '0'), '.') }}%
                            </span>
                        </div>
                    </a>
                @empty
                    <p class="px-4 sm:px-6 py-6 text-sm text-stone-500">Belum ada pertemuan tercatat.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        if (window.Chart) {
            const chartElement = document.getElementById('adminTrendChart');

            if (chartElement) {
                const context = chartElement.getContext('2d');
                const areaGradient = context.createLinearGradient(0, 0, 0, chartElement.clientHeight || 288);

                areaGradient.addColorStop(0, 'rgba(31, 109, 90, 0.28)');
                areaGradient.addColorStop(1, 'rgba(31, 109, 90, 0.02)');

                new Chart(chartElement, {
                type: 'line',
                data: {
                    labels: @json($trend['labels']),
                    datasets: [{
                        label: 'Rata-rata Kehadiran',
                        data: @json($trend['data']),
                        borderColor: '#1f6d5a',
                        backgroundColor: areaGradient,
                        fill: true,
                        tension: 0.35,
                        borderWidth: 3,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#1f6d5a',
                        pointBorderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label(context) {
                                    return `${context.dataset.label}: ${Number(context.parsed.y ?? 0).toFixed(1)}%`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            }
                        },
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback(value) {
                                    return `${value}%`;
                                }
                            }
                        }
                    }
                }
            });
            }
        }
    </script>
@endpush
