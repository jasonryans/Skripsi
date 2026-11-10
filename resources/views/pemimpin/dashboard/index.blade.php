@extends('layouts.app')

@section('title', 'Dashboard Pemimpin')
@section('page_heading', 'Dashboard Pemimpin')

@section('content')
@php
$baseRole = auth()->user()->role;
@endphp

<section class="panel p-4 sm:p-5 lg:p-6">
    <div class="flex flex-col gap-4 border-b border-stone-200 pb-5 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-stone-900">Ringkasan kehadiran komsel Anda</h2>
        </div>
    </div>

    <div class="mt-5 grid gap-3 sm:grid-cols-2 2xl:grid-cols-4">
        <article class="dashboard-stat-card">
            <p class="dashboard-stat-label">Jumlah Anggota</p>
            <p class="dashboard-stat-value">{{ $stats['jumlah_anggota'] }}</p>
        </article>

        <article class="dashboard-stat-card">
            <p class="dashboard-stat-label">Total Kehadiran Jemaat 4 Bulan Terakhir</p>
            <p class="dashboard-stat-value">{{ $stats['total_kehadiran'] }}</p>
        </article>

        <article class="dashboard-stat-card">
            <p class="dashboard-stat-label">Total Pertemuan Bulan Ini</p>
            <p class="dashboard-stat-value">{{ $stats['pertemuan_bulan_ini'] }}</p>
        </article>

        <article class="dashboard-stat-card">
            <p class="dashboard-stat-label">Rata-rata Hadir</p>
            <p class="dashboard-stat-value">{{ $stats['rata_kehadiran'] }}%</p>
        </article>
    </div>
</section>

<div class="mt-6 grid gap-6 xl:grid-cols-[1.35fr_0.95fr]">
    <section class="panel p-4 sm:p-5 lg:p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-stone-900">Grafik Kehadiran Komsel</h2>
            </div>
            <a href="{{ route($baseRole.'.reports.dashboard') }}" class="btn-secondary">Lihat laporan lengkap →</a>
        </div>
        <div class="mt-5 h-64 sm:h-72">
            <canvas id="leaderTrendChart" class="h-full w-full"></canvas>
        </div>
    </section>

    <section class="panel overflow-hidden">
        <div class="border-b border-stone-200 px-5 py-4">
            <h2 class="text-lg font-semibold text-stone-900">Anggota Komsel</h2>
        </div>

        <div class="px-5 pt-4">
            <div class="grid grid-cols-2 rounded-full bg-stone-100 p-1" data-dashboard-tabs>
                <button type="button" class="dashboard-tab dashboard-tab-active" data-dashboard-tab-target="member-active">Aktif ({{ $activeMembers->count() }})</button>
                <button type="button" class="dashboard-tab" data-dashboard-tab-target="member-inactive">Kurang Aktif ({{ $lowAttendanceMembers->count() }})</button>
            </div>
        </div>

        <div class="px-5 pb-5 pt-4">
            @foreach ([
            'member-active' => ['members' => $activeMembers, 'empty' => 'Belum ada anggota dengan kehadiran minimal 50%.'],
            'member-inactive' => ['members' => $lowAttendanceMembers, 'empty' => 'Tidak ada anggota dengan kehadiran di bawah 50%.'],
            ] as $panelId => $panel)
            <div id="{{ $panelId }}" class="{{ $loop->first ? '' : 'hidden' }}" data-dashboard-tab-panel>
                <div class="dashboard-panel-scroll divide-y divide-stone-100">
                    @forelse ($panel['members'] as $member)
                    <a href="{{ route($baseRole.'.reports.jemaat', $member['user']) }}" class="block rounded-2xl px-4 py-4 transition hover:bg-stone-50">
                        <div class="flex items-center justify-between gap-4">
                            <div class="min-w-0">
                                <p class="font-medium text-stone-900">
                                    {{ $member['user']->nama }}
                                    @if ($member['user']->id === auth()->id())
                                    <span class="ml-1 text-xs font-normal text-stone-500">(Anda)</span>
                                    @endif
                                    @if ($member['user']->role !== 'jemaat')
                                    <span class="ml-2"><x-status-badge :value="$member['user']->role" /></span>
                                    @endif
                                </p>
                                <p class="mt-1 text-sm text-stone-500">
                                    @if ($member['summary']['total'] > 0)
                                    {{ $member['summary']['hadir'] }} hadir dari {{ $member['summary']['total'] }} pertemuan terakhir
                                    @else
                                    Belum ada pertemuan tercatat
                                    @endif
                                </p>
                            </div>
                            @if ($member['summary']['total'] > 0)
                            <span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold {{ $member['summary']['eligible'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $member['summary']['persentase'] }}%</span>
                            @endif
                        </div>
                    </a>
                    @empty
                    <p class="px-4 py-6 text-sm text-stone-500">{{ $panel['empty'] }}</p>
                    @endforelse
                </div>
            </div>
            @endforeach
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