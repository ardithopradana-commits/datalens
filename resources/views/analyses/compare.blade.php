@extends('layouts.app')

@section('title', 'Perbandingan Analisis - DataLens')
@section('breadcrumb', 'Compare Analyses')

@section('content')
@php
    $baseTitle = $baseAnalysis->parameters['title'] ?? 'Analisis #' . $baseAnalysis->id;
    $targetTitle = $targetAnalysis->parameters['title'] ?? 'Analisis #' . $targetAnalysis->id;
    $baseViz = $baseAnalysis->visualizations->first();
    $targetViz = $targetAnalysis->visualizations->first();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-white mb-1">Perbandingan Dua Hasil Analisis</h4>
        <p class="small mb-0" style="color: var(--dl-muted);">
            Dataset: <a href="{{ route('datasets.show', $dataset) }}" class="text-info text-decoration-none fw-semibold">{{ $dataset->name }}</a>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('analyses.show', $baseAnalysis) }}" class="btn dl-btn-outline">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Analisis #{{ $baseAnalysis->id }}
        </a>
        <a href="{{ route('datasets.show', $dataset) }}" class="btn dl-btn-outline">
            Detail Dataset
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Analisis Base -->
    <div class="col-12 col-lg-6">
        <div class="dl-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <span class="badge bg-info bg-opacity-25 text-info border border-info mb-1">Analisis A (Base)</span>
                    <h5 class="fw-bold text-white mb-0">{{ $baseTitle }}</h5>
                </div>
                <a href="{{ route('analyses.show', $baseAnalysis) }}" class="btn btn-sm dl-btn-outline">Buka</a>
            </div>

            <div class="small mb-3" style="color: var(--dl-muted);">
                Tipe: <strong class="text-white text-uppercase">{{ $baseAnalysis->analysis_type }}</strong>
                &bull; Grafik: <strong class="text-info text-uppercase">{{ $baseViz?->chart_type ?? '-' }}</strong>
                &bull; Variabel: <code class="text-white">{{ $baseViz?->x_column ?? '-' }}</code>
                @if($baseViz?->y_column)
                    &rarr; <code class="text-info">{{ $baseViz->y_column }}</code>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table dl-table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Metrik</th>
                            <th>Nilai</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($baseAnalysis->metrics as $m)
                            <tr>
                                <td><code class="text-info">{{ $m->metric_name }}</code></td>
                                <td class="text-white fw-semibold">{{ $m->value_numeric !== null ? round((float) $m->value_numeric, 4) : '-' }}</td>
                                <td style="color: var(--dl-muted);">{{ $m->value_text ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center" style="color: var(--dl-muted);">Tidak ada metrik.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Analisis Target -->
    <div class="col-12 col-lg-6">
        <div class="dl-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <span class="badge bg-primary bg-opacity-25 text-primary border border-primary mb-1">Analisis B (Pembanding)</span>
                    <h5 class="fw-bold text-white mb-0">{{ $targetTitle }}</h5>
                </div>
                <a href="{{ route('analyses.show', $targetAnalysis) }}" class="btn btn-sm dl-btn-outline">Buka</a>
            </div>

            <div class="small mb-3" style="color: var(--dl-muted);">
                Tipe: <strong class="text-white text-uppercase">{{ $targetAnalysis->analysis_type }}</strong>
                &bull; Grafik: <strong class="text-info text-uppercase">{{ $targetViz?->chart_type ?? '-' }}</strong>
                &bull; Variabel: <code class="text-white">{{ $targetViz?->x_column ?? '-' }}</code>
                @if($targetViz?->y_column)
                    &rarr; <code class="text-info">{{ $targetViz->y_column }}</code>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table dl-table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Metrik</th>
                            <th>Nilai</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($targetAnalysis->metrics as $m)
                            <tr>
                                <td><code class="text-info">{{ $m->metric_name }}</code></td>
                                <td class="text-white fw-semibold">{{ $m->value_numeric !== null ? round((float) $m->value_numeric, 4) : '-' }}</td>
                                <td style="color: var(--dl-muted);">{{ $m->value_text ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center" style="color: var(--dl-muted);">Tidak ada metrik.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection