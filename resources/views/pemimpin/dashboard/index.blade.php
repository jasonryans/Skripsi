@extends('layouts.app')

@section('title', 'Dashboard Pemimpin')
@section('page_heading', 'Dashboard Pemimpin')

@section('content')
@php
$baseRole = auth()->user()->role;
$trendData = collect($trend['data'] ?? []);
$trendHasData = $trendData->isNotEmpty();
$trendMaxIndex = $trendHasData ? $trendData->search($trendData->max()) : null;
@endphp

<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <article class="dashboard-stat-card">
            <p class="dashboard-stat-label">Jumlah Anggota</p>
            <p class="dashboard-stat-value">{{ $stats['jumlah_anggota'] }}</p>
        </article>

        <article class="dashboard-stat-card">
            <p class="dashboard-stat-label">Total Kehadiran 16 Pertemuan Terakhir</p>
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

<div class="mt-6 grid gap-6 xl:grid-cols-[1.35fr_0.95fr]">
    <section class="panel p-4 sm:p-5 lg:p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-stone-900">Grafik Kehadiran 16 Pertemuan Terakhir</h2>
            </div>
            <a href="{{ route($baseRole.'.reports.dashboard') }}" class="btn-secondary">Lihat laporan lengkap</a>
        </div>
        @if ($trendHasData)
            <div class="mt-5 h-64 sm:h-72">
                <canvas id="leaderTrendChart" class="h-full w-full" role="img" aria-label="Grafik garis kehadiran 16 pertemuan terakhir"></canvas>
            </div>
        @else
            <p class="mt-5 text-sm text-stone-500">Belum ada pertemuan tercatat.</p>
        @endif
    </section>

    <section class="panel overflow-hidden">
        <div class="border-b border-line px-5 py-4">
            <h2 class="text-lg font-semibold text-stone-900">Anggota Komsel</h2>
        </div>

        <div class="px-5 pt-4">
            <div class="grid grid-cols-2 border-b border-line" data-dashboard-tabs>
                <button type="button" class="dashboard-tab dashboard-tab-active" data-dashboard-tab-target="member-inactive">Kurang Aktif ({{ $lowAttendanceMembers->count() }})</button>
                <button type="button" class="dashboard-tab" data-dashboard-tab-target="member-active">Aktif ({{ $activeMembers->count() }})</button>
            </div>
        </div>

        <div class="px-5 pb-5 pt-4">
            @foreach ([
            'member-inactive' => ['members' => $lowAttendanceMembers, 'empty' => 'Tidak ada anggota dengan kehadiran di bawah 50%.'],
            'member-active' => ['members' => $activeMembers, 'empty' => 'Belum ada anggota dengan kehadiran minimal 50%.'],
            ] as $panelId => $panel)
            <div id="{{ $panelId }}" class="{{ $loop->first ? '' : 'hidden' }}" data-dashboard-tab-panel>
                <div class="dashboard-panel-scroll divide-y divide-line">
                    @forelse ($panel['members'] as $member)
                    <a href="{{ route($baseRole.'.reports.jemaat', $member['user']) }}" class="block rounded-md px-4 py-4 transition hover:bg-[var(--color-brand-50)]">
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
                            <span class="shrink-0 rounded px-2 py-0.5 text-xs font-semibold {{ $member['summary']['eligible'] ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-800' }}">{{ $member['summary']['persentase'] }}%</span>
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
    if (window.Chart && document.getElementById('leaderTrendChart')) {
        new Chart(document.getElementById('leaderTrendChart'), {
            type: 'line',
            data: {
                labels: @json($trend['labels']),
                datasets: [{
                    label: 'Rata-rata Kehadiran',
                    data: @json($trend['data']),
                    borderColor: '#8d6b2d',
                    backgroundColor: '#8d6b2d',
                    fill: false,
                    tension: 0,
                    borderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    clip: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        top: 8
                    }
                },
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
                        grid: {
                            color: '#e7e2d8'
                        }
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