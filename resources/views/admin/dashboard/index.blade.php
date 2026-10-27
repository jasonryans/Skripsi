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
            <x-metric-card class="h-full" label="Jemaat Kehadiran < 50%" :value="$stats['jemaat_kehadiran_rendah']" hint="Lihat daftar →" />
        </a>
    </div>

    <div class="mt-6">
        <section class="panel p-6">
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
                <h2 class="text-lg font-semibold text-stone-900">Komsel Belum Mengadakan Pertemuan Bulan Ini</h2>
                <p class="mt-1 text-sm text-stone-500">Komsel aktif yang perlu ditindaklanjuti.</p>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse ($komselsWithoutPertemuan as $komsel)
                    <a href="{{ route('admin.reports.komsel', $komsel) }}" class="flex items-center justify-between px-6 py-4 transition hover:bg-stone-50">
                        <p class="font-medium text-stone-900">{{ $komsel->nama_komsel }}</p>
                        <p class="text-sm text-stone-500">{{ $komsel->jemaats_count }} anggota</p>
                    </a>
                @empty
                    <p class="px-6 py-6 text-sm text-stone-500">Semua komsel aktif sudah mengadakan pertemuan bulan ini.</p>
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
                        <p class="font-medium text-stone-900">{{ $pertemuan->topik_firman }}</p>
                        <p class="mt-1 text-sm text-stone-500">{{ $pertemuan->komsel->nama_komsel }} • {{ $pertemuan->tanggal->translatedFormat('d M Y') }}</p>
                    </a>
                @empty
                    <p class="px-6 py-6 text-sm text-stone-500">Belum ada pertemuan tercatat.</p>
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
