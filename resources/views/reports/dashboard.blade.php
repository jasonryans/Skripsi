@extends('layouts.app')

@section('title', 'Laporan Kehadiran')
@section('page_heading', 'Laporan Kehadiran')
@section('page_subtitle', 'Evaluasi distribusi status kehadiran dan rata-rata per komsel berdasarkan periode yang dipilih.')

@section('content')
    @php
        $statusLabels = [
            'hadir' => 'Hadir',
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'alpha' => 'Alpha',
        ];
        $statusColors = [
            'hadir' => '#1f6d5a',
            'izin' => '#d97706',
            'sakit' => '#0369a1',
            'alpha' => '#be123c',
        ];
        $statusChartHasData = $statusDistributionTotal > 0;
    @endphp

    <section class="panel p-6 print:hidden">
        <form action="{{ route($routeBase.'.reports.dashboard') }}" method="GET" class="grid gap-4 md:grid-cols-3">
            <div>
                <label class="label" for="tanggal_mulai">Tanggal Mulai</label>
                <input id="tanggal_mulai" name="tanggal_mulai" type="date" class="input" value="{{ request('tanggal_mulai') }}">
            </div>
            <div>
                <label class="label" for="tanggal_selesai">Tanggal Selesai</label>
                <input id="tanggal_selesai" name="tanggal_selesai" type="date" class="input" value="{{ request('tanggal_selesai') }}">
                @error('tanggal_selesai')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex items-end gap-3">
                <button type="submit" class="btn-primary">Terapkan</button>
                <a href="{{ route($routeBase.'.reports.dashboard') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </section>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-stone-600">
            Periode: <span class="font-semibold text-stone-900">{{ $periode }}</span>
        </p>
        <div class="flex flex-wrap gap-3 print:hidden">
            <a href="{{ route($routeBase.'.reports.eligibility') }}" class="btn-secondary">Laporan Eligibilitas →</a>
            <button type="button" class="btn-primary" onclick="window.print()">Cetak</button>
        </div>
    </div>

    <div class="mt-4 grid gap-4 md:grid-cols-3">
        <x-metric-card label="Total Pertemuan" :value="$summary['total_pertemuan']" />
        <x-metric-card label="Rata-rata Kehadiran" :value="$summary['rata_kehadiran'].'%'" />
        <x-metric-card label="Total Jemaat Terjangkau" :value="$summary['total_jemaat']" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[0.9fr_1.1fr]">
        <section class="panel p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-stone-900">Laporan Status Kehadiran</h2>
                </div>
                <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-stone-600">
                    Total {{ $statusDistributionTotal }}
                </span>
            </div>

            <div class="relative mt-5 h-72">
                <canvas id="statusPieChart" class="h-full w-full" aria-label="Pie chart distribusi status kehadiran"></canvas>
                @unless ($statusChartHasData)
                    <div class="pointer-events-none absolute inset-0 flex items-center justify-center px-6 text-center text-sm text-stone-500">
                        Belum ada data kehadiran untuk ditampilkan pada periode ini.
                    </div>
                @endunless
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                @foreach ($statusLabels as $statusKey => $statusLabel)
                    <article class="rounded-2xl border border-stone-200 bg-stone-50 px-4 py-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="h-3.5 w-3.5 rounded-full" style="background-color: {{ $statusColors[$statusKey] }}"></span>
                                <p class="font-medium text-stone-700">{{ $statusLabel }}</p>
                            </div>
                            <p class="text-lg font-semibold text-stone-900">{{ $statusDistribution[$statusKey] }}</p>
                        </div>
                        <p class="mt-1 text-sm text-stone-500">
                            {{ $statusDistributionTotal > 0 ? number_format(($statusDistribution[$statusKey] / $statusDistributionTotal) * 100, 1) : '0.0' }}%
                        </p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="panel overflow-hidden">
            <div class="border-b border-stone-200 px-6 py-4">
                <h2 class="text-lg font-semibold text-stone-900">Rata-rata Kehadiran per Komsel</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-stone-50 text-left text-stone-500">
                        <tr>
                            <th class="px-6 py-3 font-semibold">Komsel</th>
                            <th class="px-6 py-3 font-semibold">Rata-rata</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse ($averageByKomsel as $komsel)
                            <tr>
                                <td class="px-6 py-4 font-medium text-stone-900">{{ $komsel->nama_komsel }}</td>
                                <td class="px-6 py-4 text-stone-600">{{ number_format((float) $komsel->pertemuans_avg_persentase_kehadiran, 1) }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-6 py-6 text-center text-stone-500">Belum ada data komsel.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        if (window.Chart) {
            const statusDistribution = @json(array_values($statusDistribution));
            const statusDistributionTotal = Number(@json($statusDistributionTotal));
            const pieSliceLabelPlugin = {
                id: 'pieSliceLabelPlugin',
                afterDatasetsDraw(chart) {
                    if (statusDistributionTotal === 0) {
                        return;
                    }

                    const {
                        ctx
                    } = chart;
                    const dataset = chart.data.datasets[0];
                    const meta = chart.getDatasetMeta(0);

                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';

                    meta.data.forEach((slice, index) => {
                        const value = Number(dataset.data[index] ?? 0);

                        if (value <= 0) {
                            return;
                        }

                        const percentage = (value / statusDistributionTotal) * 100;

                        if (percentage < 7) {
                            return;
                        }

                        const position = slice.tooltipPosition();
                        const label = chart.data.labels[index];
                        const percentageLabel = `${percentage.toFixed(1)}%`;

                        ctx.fillStyle = '#fafaf9';
                        ctx.font = '600 12px system-ui, sans-serif';
                        ctx.fillText(label, position.x, position.y - 9);

                        ctx.font = '700 13px system-ui, sans-serif';
                        ctx.fillText(percentageLabel, position.x, position.y + 10);
                    });

                    ctx.restore();
                }
            };

            new Chart(document.getElementById('statusPieChart'), {
                type: 'pie',
                plugins: [pieSliceLabelPlugin],
                data: {
                    labels: statusDistributionTotal > 0 ? ['Hadir', 'Izin', 'Sakit', 'Alpha'] : ['Belum ada data'],
                    datasets: [{
                        data: statusDistributionTotal > 0 ? statusDistribution : [1],
                        backgroundColor: statusDistributionTotal > 0
                            ? ['#1f6d5a', '#d97706', '#0369a1', '#be123c']
                            : ['#d6d3d1'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false,
                        },
                        tooltip: {
                            callbacks: {
                                label(context) {
                                    if (statusDistributionTotal === 0) {
                                        return 'Belum ada data kehadiran';
                                    }

                                    const value = Number(context.parsed ?? 0);
                                    const percentage = ((value / statusDistributionTotal) * 100).toFixed(1);

                                    return `${context.label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }
    </script>
@endpush
