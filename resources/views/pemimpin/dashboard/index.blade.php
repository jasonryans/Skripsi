@extends('layouts.app')

@section('title', 'Dashboard Pemimpin')
@section('page_heading', 'Dashboard Pemimpin')

@section('content')
    @php
        $baseRole = auth()->user()->role;
        $trendLabels = collect($trend['labels'] ?? []);
        $periodStart = $trendLabels->first() ?? 'Tidak ada data';
        $periodEnd = $trendLabels->last() ?? 'Tidak ada data';
        $latestPertemuan = $recentPertemuans->first();
        $attentionCount = $lowAttendanceMembers->count();
    @endphp

    <div class="grid gap-6 xl:grid-cols-[1.35fr_0.95fr]">
        <section class="panel p-5 lg:p-6">
            <div class="flex flex-col gap-4 border-b border-stone-200 pb-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <span class="dashboard-pill">Statistik 4 Bulan</span>
                    <h2 class="mt-3 text-2xl font-semibold tracking-tight text-stone-900">Ringkasan kehadiran komsel Anda</h2>
                </div>
                <!-- <div class="flex flex-wrap gap-2">
                    <a href="{{ route($baseRole.'.pertemuans.create') }}" class="btn-nav">Buat Pertemuan</a>
                </div> -->
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-2 2xl:grid-cols-4">
                <article class="dashboard-stat-card">
                    <p class="dashboard-stat-label">Jumlah Anggota</p>
                    <p class="dashboard-stat-value">{{ $stats['jumlah_anggota'] }}</p>
                    <p class="dashboard-stat-hint">{{ $managedKomselLabel }}</p>
                </article>

                <article class="dashboard-stat-card">
                    <p class="dashboard-stat-label">Total Pertemuan</p>
                    <p class="dashboard-stat-value">{{ $stats['total_pertemuan'] }}</p>
                    <p class="dashboard-stat-hint">Akumulasi 4 bulan terakhir</p>
                </article>

                <article class="dashboard-stat-card">
                    <p class="dashboard-stat-label">Bulan Ini</p>
                    <p class="dashboard-stat-value">{{ $stats['pertemuan_bulan_ini'] }}</p>
                    <p class="dashboard-stat-hint">Aktivitas pada {{ now()->translatedFormat('F Y') }}</p>
                </article>

                <article class="dashboard-stat-card">
                    <p class="dashboard-stat-label">Rata-rata Hadir</p>
                    <p class="dashboard-stat-value">{{ $stats['rata_kehadiran'] }}%</p>
                    <p class="dashboard-stat-hint">Rata-rata persentase 4 bulan terakhir</p>
                </article>
            </div>
        </section>

        <section class="panel p-5 lg:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="dashboard-pill">Pemantauan Cepat</span>
                    <h2 class="mt-3 text-lg font-semibold text-stone-900">Fokus tindak lanjut</h2>
                </div>
            </div>

            <div class="mt-5 grid gap-3">
                <article class="dashboard-mini-card">
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-500">Periode Aktif</p>
                    <p class="mt-2 text-lg font-semibold text-stone-900">{{ $periodStart }} - {{ $periodEnd }}</p>
                    <p class="mt-2 text-sm text-stone-500">Semua grafik dan rata-rata memakai jendela 4 bulan terakhir.</p>
                </article>

                <article class="dashboard-mini-card">
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-500">Perlu Perhatian</p>
                    <div class="mt-2 flex items-end justify-between gap-3">
                        <p class="text-3xl font-semibold tracking-tight text-stone-900">{{ $attentionCount }}</p>
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Anggota di bawah 50%</span>
                    </div>
                    <p class="mt-2 text-sm text-stone-500">Fokuskan follow up ke anggota dengan kehadiran rendah lebih dulu.</p>
                </article>

                <article class="dashboard-mini-card">
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-500">Pertemuan Terakhir</p>
                    @if ($latestPertemuan)
                        <p class="mt-2 text-lg font-semibold text-stone-900">{{ $latestPertemuan->topik_firman }}</p>
                        <p class="mt-1 text-sm text-stone-500">{{ $latestPertemuan->tanggal->translatedFormat('d M Y') }} • Kehadiran {{ $latestPertemuan->persentase_kehadiran }}%</p>
                    @else
                        <p class="mt-2 text-sm text-stone-500">Belum ada pertemuan yang tercatat pada komsel ini.</p>
                    @endif
                </article>
            </div>

            <!-- <div class="mt-5 grid gap-3 sm:grid-cols-3 xl:grid-cols-1">
                <a href="{{ route($baseRole.'.pertemuans.create') }}" class="btn-nav justify-start">Buat Pertemuan Baru</a>
                <a href="{{ route($baseRole.'.faces.index') }}" class="btn-secondary justify-start">Registrasi Wajah Jemaat</a>
                <a href="{{ route($baseRole.'.reports.dashboard') }}" class="btn-secondary justify-start">Lihat Laporan Kehadiran</a>
            </div> -->
        </section>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1.35fr_0.95fr]">
        <section class="panel p-5 lg:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-stone-900">Grafik Kehadiran Komsel</h2>
                    <p class="mt-1 text-sm text-stone-500">Pergerakan rata-rata kehadiran per bulan dalam 4 bulan terakhir.</p>
                </div>
                <span class="dashboard-pill">Tampilan Ringkas</span>
            </div>
            <div class="mt-5 h-64 sm:h-72">
                <canvas id="leaderTrendChart" class="h-full w-full"></canvas>
            </div>
        </section>

        <section class="panel overflow-hidden">
            <div class="border-b border-stone-200 px-5 py-4">
                <h2 class="text-lg font-semibold text-stone-900">Aktivitas Penting</h2>
                <p class="mt-1 text-sm text-stone-500">Dua daftar utama digabung dalam satu panel agar halaman tetap pendek.</p>
            </div>

            <div class="px-5 pt-4">
                <div class="grid grid-cols-2 rounded-full bg-stone-100 p-1" data-dashboard-tabs>
                    <button type="button" class="dashboard-tab dashboard-tab-active" data-dashboard-tab-target="meeting-list">Pertemuan</button>
                    <button type="button" class="dashboard-tab" data-dashboard-tab-target="attention-list">Perlu Perhatian</button>
                </div>
            </div>

            <div class="px-5 pb-5 pt-4">
                <div id="meeting-list" data-dashboard-tab-panel>
                    <div class="dashboard-panel-scroll divide-y divide-stone-100">
                        @forelse ($recentPertemuans as $pertemuan)
                            <a href="{{ route($baseRole.'.pertemuans.show', $pertemuan) }}" class="block rounded-2xl px-4 py-4 transition hover:bg-stone-50">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <p class="font-medium text-stone-900">{{ $pertemuan->topik_firman }}</p>
                                        <p class="mt-1 text-sm text-stone-500">{{ $pertemuan->tanggal->translatedFormat('d M Y') }}</p>
                                    </div>
                                    <span class="rounded-full bg-[var(--color-brand-50)] px-3 py-1 text-xs font-semibold text-[var(--color-brand-700)]">{{ $pertemuan->persentase_kehadiran }}%</span>
                                </div>
                            </a>
                        @empty
                            <p class="px-4 py-6 text-sm text-stone-500">Belum ada pertemuan di komsel ini.</p>
                        @endforelse
                    </div>
                </div>

                <div id="attention-list" class="hidden" data-dashboard-tab-panel>
                    <div class="dashboard-panel-scroll divide-y divide-stone-100">
                        @forelse ($lowAttendanceMembers as $member)
                            <div class="px-4 py-4">
                                <div class="flex items-center justify-between gap-4">
                                    <div>
                                        <p class="font-medium text-stone-900">{{ $member['user']->nama }}</p>
                                        <p class="mt-1 text-sm text-stone-500">{{ $member['summary']['hadir'] }} hadir dari {{ $member['summary']['total'] }} pertemuan dalam 4 bulan</p>
                                    </div>
                                    <x-status-badge :value="$member['summary']['eligible'] ? 'Eligible' : 'Tidak Eligible'" />
                                </div>
                            </div>
                        @empty
                            <p class="px-4 py-6 text-sm text-stone-500">Belum ada anggota dengan persentase di bawah 50%.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        if (window.Chart) {
            const attendanceValueLabelPlugin = {
                id: 'attendanceValueLabelPlugin',
                afterDatasetsDraw(chart) {
                    const {
                        ctx
                    } = chart;
                    const dataset = chart.data.datasets[0];
                    const meta = chart.getDatasetMeta(0);

                    ctx.save();
                    ctx.font = '600 12px system-ui, sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';

                    meta.data.forEach((bar, index) => {
                        const value = Number(dataset.data[index] ?? 0);
                        const label = `${value.toFixed(1)}%`;
                        const barHeight = Math.abs(bar.base - bar.y);
                        const drawInsideBar = barHeight >= 26;

                        ctx.fillStyle = drawInsideBar ? '#f5f5f4' : '#44403c';
                        ctx.fillText(label, bar.x, drawInsideBar ? bar.y + 14 : bar.y - 10);
                    });

                    ctx.restore();
                }
            };

            new Chart(document.getElementById('leaderTrendChart'), {
                type: 'bar',
                plugins: [attendanceValueLabelPlugin],
                data: {
                    labels: @json($trend['labels']),
                    datasets: [{
                        label: 'Rata-rata Kehadiran',
                        data: @json($trend['data']),
                        backgroundColor: '#8d6b2d',
                        borderRadius: 12
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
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
                        y: {
                            beginAtZero: true,
                            max: 100
                        }
                    }
                }
            });
        }

        document.querySelectorAll('[data-dashboard-tabs]').forEach((tabs) => {
            const buttons = tabs.querySelectorAll('[data-dashboard-tab-target]');
            const panels = tabs.closest('.panel').querySelectorAll('[data-dashboard-tab-panel]');

            buttons.forEach((button) => {
                button.addEventListener('click', () => {
                    const targetId = button.dataset.dashboardTabTarget;

                    buttons.forEach((item) => item.classList.remove('dashboard-tab-active'));
                    panels.forEach((panel) => panel.classList.add('hidden'));

                    button.classList.add('dashboard-tab-active');
                    tabs.closest('.panel').querySelector(`#${targetId}`)?.classList.remove('hidden');
                });
            });
        });
    </script>
@endpush
