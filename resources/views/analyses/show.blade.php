@extends('layouts.app')

@section('title', ($analysis->parameters['title'] ?? 'Detail Analisis') . ' - DataLens')
@section('breadcrumb', 'Analysis Result')

@section('content')
@php
    $params = $analysis->parameters ?? [];
    $title = $params['title'] ?? 'Analisis #' . $analysis->id;
    $notes = $params['notes'] ?? '';
    $cfg = $visualization?->chart_config ?? [];
    $renderType = $cfg['render_type'] ?? ($visualization?->chart_type ?? 'bar');
    $bivSummary = $cfg['bivariate_summary'] ?? null;
    $outlierInfo = $cfg['outlier_info'] ?? null;
    $boxplotStats = $cfg['boxplot_stats'] ?? null;
    $matrixCols = $cfg['matrix_columns'] ?? [];
    $matrixVals = $cfg['matrix_values'] ?? [];
@endphp

<!-- Header Bar -->
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
            <h4 class="fw-bold text-white mb-0">{{ $title }}</h4>
            <span class="badge bg-info bg-opacity-25 text-info border border-info text-uppercase">
                {{ $analysis->analysis_type }}
            </span>
            <span class="badge bg-primary bg-opacity-25 text-primary border border-primary text-uppercase">
                {{ $renderType }}
            </span>
        </div>
        <p class="small mb-0" style="color: var(--dl-muted);">
            Dataset: <a href="{{ route('datasets.show', $dataset) }}" class="text-info text-decoration-none fw-semibold">{{ $dataset->name }}</a>
            &bull; Dieksekusi {{ ($analysis->executed_at ?? $analysis->created_at)->format('d M Y, H:i') }}
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('datasets.show', $dataset) }}" class="btn dl-btn-outline">
            <i class="bi bi-arrow-left me-1"></i> Detail Dataset
        </a>
        <a href="{{ route('datasets.analyses.create', $dataset) }}" class="btn dl-btn-outline">
            <i class="bi bi-plus-lg me-1"></i> Analisis Baru
        </a>
        <a href="{{ route('analyses.edit', $analysis) }}" class="btn dl-btn-outline">
            <i class="bi bi-pencil-square me-1"></i> Edit Judul &amp; Catatan
        </a>
        <form id="generatePdfForm" action="{{ route('analyses.reports.store', $analysis) }}" method="POST" class="d-inline">
            @csrf
            <input type="hidden" name="chart_image" id="chartImageInput">
            <button type="submit" class="btn btn-success btn-sm py-2 px-3 fw-semibold">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Buat Laporan PDF
            </button>
        </form>
        <form action="{{ route('analyses.destroy', $analysis) }}" method="POST" onsubmit="return confirm('Hapus hasil analisis ini secara permanen?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger btn-sm py-2 px-3">
                <i class="bi bi-trash me-1"></i> Hapus
            </button>
        </form>
    </div>
</div>

<!-- Bandingkan Riwayat Analisis -->
@if($peerAnalyses->isNotEmpty() and Route::has('analyses.compare'))
    <div class="dl-card p-3 px-4 mb-4">
        <form action="{{ route('analyses.compare') }}" method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="base" value="{{ $analysis->id }}">
            <div class="col-md-5">
                <div class="small fw-semibold text-white">
                    <i class="bi bi-arrow-left-right me-1 text-info"></i> Bandingkan Hasil Analisis Ini dengan Analisis Lain
                </div>
            </div>
            <div class="col-md-5">
                <select name="target" class="form-select form-select-sm dl-search-input" required>
                    <option value="">-- Pilih Analisis Pembanding --</option>
                    @foreach($peerAnalyses as $peer)
                        <option value="{{ $peer->id }}">
                            {{ $peer->parameters['title'] ?? 'Analisis #' . $peer->id }} ({{ strtoupper($peer->analysis_type) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 text-end">
                <button type="submit" class="btn btn-sm btn-info text-dark fw-semibold w-100">Bandingkan</button>
            </div>
        </form>
    </div>
@endif

<!-- Ringkasan Bivariat (Jika Mode Bivariate + Scatter) -->
@if($bivSummary)
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="dl-card p-3 px-4">
                <div class="small mb-1" style="color: var(--dl-muted);">Pearson Correlation (r)</div>
                <h4 class="fw-bold text-info mb-0">{{ $bivSummary['pearson_r'] }}</h4>
                <div class="small mt-1" style="color: var(--dl-muted);">{{ $bivSummary['interpretation'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="dl-card p-3 px-4">
                <div class="small mb-1" style="color: var(--dl-muted);">Spearman Rank (&rho;)</div>
                <h4 class="fw-bold text-primary mb-0">{{ $bivSummary['spearman_rho'] }}</h4>
                <div class="small mt-1" style="color: var(--dl-muted);">n = {{ number_format($bivSummary['n']) }} pasangan</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="dl-card p-3 px-4">
                <div class="small mb-1" style="color: var(--dl-muted);">Koefisien Determinasi (R&sup2;)</div>
                <h4 class="fw-bold text-success mb-0">{{ $bivSummary['r_squared'] }}</h4>
                <div class="small mt-1" style="color: var(--dl-muted);">{{ round($bivSummary['r_squared'] * 100, 1) }}% variansi Y dijelaskan X</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="dl-card p-3 px-4">
                <div class="small mb-1" style="color: var(--dl-muted);">Persamaan Regresi Linear</div>
                <div class="fw-bold text-white small mt-1"><code>{{ $bivSummary['equation'] }}</code></div>
            </div>
        </div>
    </div>
@endif

<!-- Visualisasi Utama -->
<div class="dl-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-semibold text-white mb-0">
            <i class="bi bi-bar-chart-fill me-2 text-info"></i>{{ $cfg['title'] ?? $title }}
        </h6>
        <span class="small" style="color: var(--dl-muted);">
            Variabel: <code class="text-white">{{ $visualization?->x_column ?? '-' }}</code>
            @if(!empty($visualization?->y_column))
                &rarr; <code class="text-info">{{ $visualization->y_column }}</code>
            @endif
        </span>
    </div>

    @if($renderType === 'heatmap' and !empty($matrixCols))
        <div class="table-responsive">
            <table class="table dl-table text-center align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-start">Variabel</th>
                        @foreach($matrixCols as $colH)
                            <th>{{ $colH }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($matrixCols as $rowCol)
                        <tr>
                            <td class="text-start fw-semibold text-white">{{ $rowCol }}</td>
                            @foreach($matrixCols as $colCol)
                                @php
                                    $val = $matrixVals[$rowCol][$colCol] ?? 0;
                                    $bg = $val >= 0.5
                                        ? 'rgba(16, 185, 129, ' . min(0.75, max(0.15, abs($val))) . ')'
                                        : ($val <= -0.5
                                            ? 'rgba(244, 63, 94, ' . min(0.75, max(0.15, abs($val))) . ')'
                                            : 'rgba(56, 189, 248, ' . min(0.45, max(0.08, abs($val))) . ')');
                                @endphp
                                <td style="background-color: {{ $bg }}; color: #fff; font-weight: 600;">
                                    {{ number_format((float) $val, 4) }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div style="position: relative; height: 380px;">
            <canvas id="analysisChartCanvas"></canvas>
        </div>
    @endif
</div>

<!-- Boxplot Stats & Outlier IQR (Jika Mode Descriptive Numerik) -->
@if($boxplotStats or $outlierInfo)
    <div class="row g-3 mb-4">
        @if($boxplotStats)
            <div class="col-12 col-lg-6">
                <div class="dl-card p-4 h-100">
                    <h6 class="fw-semibold text-white mb-3">
                        <i class="bi bi-sliders me-2 text-primary"></i>Ringkasan Lima Serangkai &amp; Kuartil
                    </h6>
                    <div class="row g-2 text-center">
                        <div class="col">
                            <div class="p-2 rounded-3" style="background: #16181f; border: 1px solid var(--dl-border);">
                                <div class="small" style="color: var(--dl-muted);">Min</div>
                                <div class="fw-bold text-white">{{ $boxplotStats['min'] }}</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="p-2 rounded-3" style="background: #16181f; border: 1px solid var(--dl-border);">
                                <div class="small" style="color: var(--dl-muted);">Q1 (25%)</div>
                                <div class="fw-bold text-info">{{ $boxplotStats['q1'] }}</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="p-2 rounded-3" style="background: #16181f; border: 1px solid var(--dl-border);">
                                <div class="small" style="color: var(--dl-muted);">Median</div>
                                <div class="fw-bold text-success">{{ $boxplotStats['median'] }}</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="p-2 rounded-3" style="background: #16181f; border: 1px solid var(--dl-border);">
                                <div class="small" style="color: var(--dl-muted);">Q3 (75%)</div>
                                <div class="fw-bold text-info">{{ $boxplotStats['q3'] }}</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="p-2 rounded-3" style="background: #16181f; border: 1px solid var(--dl-border);">
                                <div class="small" style="color: var(--dl-muted);">Max</div>
                                <div class="fw-bold text-white">{{ $boxplotStats['max'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if($outlierInfo)
            <div class="col-12 col-lg-6">
                <div class="dl-card p-4 h-100">
                    <h6 class="fw-semibold text-white mb-2">
                        <i class="bi bi-exclamation-diamond me-2 text-warning"></i>Deteksi Nilai Ekstrem / Outlier (Metode IQR)
                    </h6>
                    <div class="small mb-2" style="color: var(--dl-muted);">
                        IQR: <strong class="text-white">{{ $outlierInfo['iqr'] }}</strong>
                        &bull; Batas Bawah: <code class="text-info">{{ $outlierInfo['lower_fence'] }}</code>
                        &bull; Batas Atas: <code class="text-warning">{{ $outlierInfo['upper_fence'] }}</code>
                    </div>
                    <div class="small text-white fw-semibold mb-1">
                        Ditemukan {{ $outlierInfo['count'] }} nilai di luar batas pagar IQR:
                    </div>
                    @if(!empty($outlierInfo['samples']))
                        <div class="d-flex flex-wrap gap-1">
                            @foreach($outlierInfo['samples'] as $smp)
                                <span class="badge bg-warning bg-opacity-15 text-warning border border-warning">
                                    Baris #{{ $smp['row'] }}: {{ $smp['value'] }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <div class="small text-success">Tidak ada nilai outlier ekstrem yang terdeteksi.</div>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endif

<!-- Tabel Metrik Statistik -->
<div class="dl-table-wrapper mb-4">
    <div class="p-3 px-4 border-bottom" style="border-color: var(--dl-border) !important;">
        <h6 class="fw-semibold text-white mb-0">
            <i class="bi bi-table me-2 text-primary"></i>Rincian Metrik Statistik Terhitung
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table dl-table mb-0">
            <thead>
                <tr>
                    <th>Variabel / Pasangan</th>
                    <th>Metrik</th>
                    <th>Nilai Numerik</th>
                    <th>Keterangan / Interpretasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($analysis->metrics as $metric)
                    <tr>
                        <td class="fw-semibold text-white">{{ $metric->column_name }}</td>
                        <td><code class="text-info">{{ $metric->metric_name }}</code></td>
                        <td class="text-white">{{ $metric->value_numeric !== null ? round((float) $metric->value_numeric, 4) : '-' }}</td>
                        <td style="color: var(--dl-muted);">{{ $metric->value_text ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center py-3" style="color: var(--dl-muted);">Tidak ada metrik tersimpan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Catatan Interpretasi -->
@if($notes !== '')
    <div class="dl-card p-4 mb-4">
        <h6 class="fw-semibold text-white mb-2"><i class="bi bi-journal-text me-2 text-info"></i>Catatan Interpretasi</h6>
        <p class="mb-0" style="color: var(--dl-muted); white-space: pre-line;">{{ $notes }}</p>
    </div>
@endif

<!-- Riwayat Laporan PDF -->
<div class="dl-table-wrapper">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--dl-border) !important;">
        <h6 class="fw-semibold text-white mb-0">
            <i class="bi bi-file-earmark-pdf-fill me-2 text-success"></i>Riwayat Laporan PDF ({{ $analysis->reports->count() }})
        </h6>
        <span class="small" style="color: var(--dl-muted);">Klik "Buat Laporan PDF" di atas untuk mencetak versi terbaru</span>
    </div>
    <div class="table-responsive">
        <table class="table dl-table mb-0">
            <thead>
                <tr>
                    <th>Judul Laporan</th>
                    <th>Waktu Dibuat</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($analysis->reports->sortByDesc('id') as $rep)
                    <tr>
                        <td class="fw-semibold text-white">{{ $rep->title }}</td>
                        <td style="color: var(--dl-muted);">{{ ($rep->generated_at ?? $rep->created_at)?->format('d M Y, H:i') }}</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-2">
                                <a href="{{ route('reports.download', $rep) }}" class="btn btn-sm btn-success fw-semibold">
                                    <i class="bi bi-download me-1"></i> Download PDF
                                </a>
                                <form action="{{ route('reports.destroy', $rep) }}" method="POST" onsubmit="return confirm('Hapus file laporan PDF ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center py-3" style="color: var(--dl-muted);">
                            Belum ada laporan PDF yang dibuat untuk analisis ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('analysisChartCanvas');
    if (ctx) {
        const cfg = @json($cfg);
        const renderType = cfg.render_type || 'bar';

        if (renderType === 'scatter') {
            const datasets = [
                {
                    type: 'scatter',
                    label: (cfg.x_label || 'X') + ' vs ' + (cfg.y_label || 'Y'),
                    data: cfg.scatter_points || [],
                    backgroundColor: 'rgba(56, 189, 248, 0.65)',
                    borderColor: '#38bdf8',
                    pointRadius: 4,
                }
            ];

            if (Array.isArray(cfg.regression_line) && cfg.regression_line.length === 2) {
                datasets.push({
                    type: 'line',
                    label: 'Garis Regresi Linear',
                    data: cfg.regression_line,
                    borderColor: '#c084fc',
                    borderWidth: 2.5,
                    pointRadius: 0,
                    tension: 0,
                });
            }

            new Chart(ctx, {
                data: { datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { labels: { color: '#e2e8f0' } } },
                    scales: {
                        x: {
                            type: 'linear',
                            title: { display: true, text: cfg.x_label || 'X', color: '#94a3b8' },
                            ticks: { color: '#94a3b8' },
                            grid: { color: 'rgba(148, 163, 184, 0.12)' },
                        },
                        y: {
                            title: { display: true, text: cfg.y_label || 'Y', color: '#94a3b8' },
                            ticks: { color: '#94a3b8' },
                            grid: { color: 'rgba(148, 163, 184, 0.12)' },
                        }
                    }
                }
            });
        } else {
            const labels = cfg.labels || [];
            const values = cfg.values || [];
            const isPie = renderType === 'pie';
            const palette = [
                '#38bdf8', '#818cf8', '#34d399', '#fbbf24', '#f472b6',
                '#a78bfa', '#2dd4bf', '#fb923c', '#60a5fa', '#e879f9'
            ];

            new Chart(ctx, {
                type: isPie ? 'pie' : (renderType === 'line' ? 'line' : 'bar'),
                data: {
                    labels: labels,
                    datasets: [{
                        label: cfg.dataset_label || 'Nilai',
                        data: values,
                        backgroundColor: isPie ? palette : 'rgba(56, 189, 248, 0.65)',
                        borderColor: isPie ? '#16181f' : '#38bdf8',
                        borderWidth: isPie ? 2 : 1.5,
                        tension: renderType === 'line' ? 0.3 : 0,
                        fill: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { labels: { color: '#e2e8f0' } } },
                    scales: isPie ? {} : {
                        x: {
                            ticks: { color: '#94a3b8' },
                            grid: { color: 'rgba(148, 163, 184, 0.12)' },
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { color: '#94a3b8' },
                            grid: { color: 'rgba(148, 163, 184, 0.12)' },
                        }
                    }
                }
            });
        }
    }

    const pdfForm = document.getElementById('generatePdfForm');
    if (pdfForm) {
        pdfForm.addEventListener('submit', function () {
            const canvas = document.getElementById('analysisChartCanvas');
            const input = document.getElementById('chartImageInput');
            if (canvas && input) {
                input.value = canvas.toDataURL('image/png');
            }
        });
    }
</script>
@endpush