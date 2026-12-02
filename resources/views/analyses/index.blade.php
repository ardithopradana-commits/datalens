@extends('layouts.app')

@section('title', 'Daftar Analisis - DataLens')
@section('breadcrumb', 'Analysis')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-white mb-1">Riwayat Analisis & Visualisasi</h4>
        <p class="mb-0" style="color: var(--dl-muted); font-size: 0.875rem;">
            Seluruh hasil perhitungan statistik deskriptif, grafik Chart.js, dan laporan PDF yang telah dibuat.
        </p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn dl-btn-outline">
        <i class="bi bi-plus-lg me-1"></i> Pilih Dataset untuk Analisis Baru
    </a>
</div>

<div class="dl-table-wrapper">
    <div class="table-responsive">
        <table class="table dl-table">
            <thead>
                <tr>
                    <th style="width: 60px;">#</th>
                    <th>Judul Analisis</th>
                    <th>Dataset Sumber</th>
                    <th>Tipe Grafik</th>
                    <th>Variabel</th>
                    <th>Laporan PDF</th>
                    <th>Dibuat Pada</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($analyses as $analysis)
                @php
                    $params = $analysis->parameters ?? [];
                    $viz = $analysis->visualizations->first();
                    $title = $params['title'] ?? ucfirst(str_replace('_', ' ', $analysis->analysis_type));
                    $xCol = $params['x_column'] ?? $params['column'] ?? '-';
                    $yCol = $params['y_column'] ?? null;
                @endphp
                <tr>
                    <td style="color: var(--dl-muted);">{{ $loop->iteration }}</td>
                    <td>
                        <div class="fw-semibold text-white">{{ $title }}</div>
                        @if(!empty($params['notes']))
                            <div class="text-truncate" style="max-width: 260px; font-size: 0.78rem; color: var(--dl-muted);">
                                {{ $params['notes'] }}
                            </div>
                        @endif
                    </td>
                    <td>
                        @if($analysis->dataset)
                            <a href="{{ route('datasets.show', $analysis->dataset) }}" class="text-info text-decoration-none">
                                {{ $analysis->dataset->name }}
                            </a>
                        @else
                            <span style="color: var(--dl-muted);">-</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge bg-primary bg-opacity-25 text-info border border-info border-opacity-25 text-uppercase">
                            {{ $viz->chart_type ?? $analysis->analysis_type }}
                        </span>
                    </td>
                    <td style="font-size: 0.82rem;">
                        <span class="text-white">{{ $xCol }}</span>
                        @if($yCol)
                            <span style="color: var(--dl-muted);"> vs </span>
                            <span class="text-white">{{ $yCol }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25">
                            {{ $analysis->reports_count }} PDF
                        </span>
                    </td>
                    <td class="text-nowrap" style="font-size: 0.8rem; color: var(--dl-muted);">
                        {{ $analysis->created_at?->format('d M Y, H:i') }}
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('analyses.show', $analysis) }}" class="btn btn-sm dl-btn-outline">
                            <i class="bi bi-bar-chart-line me-1"></i> Buka Analisis
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5" style="color: var(--dl-muted);">
                        Belum ada analisis tersimpan. Buka salah satu dataset di Dashboard lalu klik <strong>Buat Analisis</strong>.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection