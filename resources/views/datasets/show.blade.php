@extends('layouts.app')

@section('title', $dataset->name . ' - DataLens')
@section('breadcrumb', 'Dataset Detail')

@section('content')
<!-- Header Bar -->
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h4 class="fw-bold text-white mb-0">{{ $dataset->name }}</h4>
            @if($dataset->status === 'active')
                <span class="dl-badge-trend"><i class="bi bi-check-circle-fill"></i> Active</span>
            @elseif($dataset->status === 'processing')
                <span class="badge bg-warning bg-opacity-25 text-warning border border-warning">Processing</span>
            @else
                <span class="badge bg-danger bg-opacity-25 text-danger border border-danger">Failed</span>
            @endif
        </div>
        <p class="small mb-0" style="color: var(--dl-muted);">
            {{ $dataset->description ?: 'Tidak ada deskripsi tambahan.' }}
            &bull; File asli: <code class="text-info">{{ $dataset->original_filename }}</code>
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('dashboard') }}" class="btn dl-btn-outline">
            <i class="bi bi-arrow-left me-1"></i> Dashboard
        </a>
        <a href="{{ route('datasets.clean.create', $dataset) }}" class="btn btn-primary btn-sm py-2 px-3 fw-semibold">
            <i class="bi bi-magic me-1"></i> Data Cleaning
        </a>
        <a href="{{ route('datasets.analyses.create', $dataset) }}" class="btn btn-info btn-sm py-2 px-3 fw-semibold text-dark">
            <i class="bi bi-bar-chart-line-fill me-1"></i> Buat Analisis
        </a>
        <a href="{{ route('datasets.edit', $dataset) }}" class="btn dl-btn-outline">
            <i class="bi bi-pencil-square me-1"></i> Edit Dataset
        </a>
        <form action="{{ route('datasets.destroy', $dataset) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus dataset ini beserta seluruh riwayat analisis, laporan PDF, dan file CSV-nya secara permanen?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger btn-sm py-2 px-3">
                <i class="bi bi-trash me-1"></i> Hapus
            </button>
        </form>
    </div>
</div>

<!-- 4 Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="dl-card p-3 px-4">
            <div class="small mb-1" style="color: var(--dl-muted);">Total Baris (Rows)</div>
            <h4 class="fw-bold text-white mb-0">{{ number_format($dataset->row_count) }}</h4>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="dl-card p-3 px-4">
            <div class="small mb-1" style="color: var(--dl-muted);">Total Kolom (Variables)</div>
            <h4 class="fw-bold text-white mb-0">{{ number_format($dataset->column_count) }}</h4>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="dl-card p-3 px-4">
            <div class="small mb-1" style="color: var(--dl-muted);">Ukuran File</div>
            <h4 class="fw-bold text-white mb-0">{{ number_format($dataset->file_size / 1024, 1) }} KB</h4>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="dl-card p-3 px-4">
            <div class="small mb-1" style="color: var(--dl-muted);">Diunggah Pada</div>
            <h5 class="fw-bold text-white mb-0">{{ $dataset->created_at->format('d M Y, H:i') }}</h5>
        </div>
    </div>
</div>

<!-- Data Quality Score Card -->
<div class="dl-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-semibold text-white mb-1">
                <i class="bi bi-shield-check me-2 text-success"></i>Data Quality Score
            </h6>
            <div class="small" style="color: var(--dl-muted);">
                Formula terukur: <code>Score = (0.4 &times; Completeness) + (0.3 &times; Uniqueness) + (0.3 &times; Validity)</code>
            </div>
        </div>
        <div class="text-end">
            <span class="fs-4 fw-bold text-white">{{ $quality['overall'] ?? 0 }}%</span>
            <span class="badge bg-info bg-opacity-25 text-info border border-info ms-2">{{ $quality['grade'] ?? 'N/A' }}</span>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-md-4">
            <div class="p-3 rounded-3" style="background-color: #16181f; border: 1px solid var(--dl-border);">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-white fw-semibold">Completeness (40%)</span>
                    <span class="text-info fw-bold">{{ $quality['completeness'] ?? 0 }}%</span>
                </div>
                <div class="progress mb-2" style="height: 6px; background-color: #252833;">
                    <div class="progress-bar bg-info" style="width: {{ $quality['completeness'] ?? 0 }}%"></div>
                </div>
                <div style="font-size: 0.75rem; color: var(--dl-muted);">
                    {{ number_format($quality['totalMissing'] ?? 0) }} sel kosong/NA terdeteksi dari total {{ number_format($dataset->row_count * $dataset->column_count) }} sel.
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="p-3 rounded-3" style="background-color: #16181f; border: 1px solid var(--dl-border);">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-white fw-semibold">Uniqueness (30%)</span>
                    <span class="text-primary fw-bold">{{ $quality['uniqueness'] ?? 0 }}%</span>
                </div>
                <div class="progress mb-2" style="height: 6px; background-color: #252833;">
                    <div class="progress-bar bg-primary" style="width: {{ $quality['uniqueness'] ?? 0 }}%"></div>
                </div>
                <div style="font-size: 0.75rem; color: var(--dl-muted);">
                    {{ number_format($quality['duplicateRows'] ?? 0) }} baris duplikat identik terdeteksi dari {{ number_format($dataset->row_count) }} baris.
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="p-3 rounded-3" style="background-color: #16181f; border: 1px solid var(--dl-border);">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-white fw-semibold">Validity (30%)</span>
                    <span class="text-success fw-bold">{{ $quality['validity'] ?? 0 }}%</span>
                </div>
                <div class="progress mb-2" style="height: 6px; background-color: #252833;">
                    <div class="progress-bar bg-success" style="width: {{ $quality['validity'] ?? 0 }}%"></div>
                </div>
                <div style="font-size: 0.75rem; color: var(--dl-muted);">
                    Konsistensi format nilai terhadap tipe data dominan pada masing-masing kolom.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Preview 5 Baris Pertama (df.head(5)) -->
<div class="dl-table-wrapper mb-4">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--dl-border) !important;">
        <h6 class="fw-semibold text-white mb-0">
            <i class="bi bi-table me-2 text-primary"></i>Preview Data &mdash; <code>df.head(5)</code>
        </h6>
        <span class="small" style="color: var(--dl-muted);">Menampilkan {{ count($previewRows) }} baris pertama dari {{ number_format($dataset->row_count) }} baris</span>
    </div>
    <div class="table-responsive">
        <table class="table dl-table text-nowrap">
            <thead>
                <tr>
                    <th style="width: 55px;">Row</th>
                    @foreach($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($previewRows as $rIdx => $row)
                    <tr>
                        <td style="color: var(--dl-muted);">{{ $rIdx + 1 }}</td>
                        @foreach($row as $cell)
                            <td>
                                @if($cell === '')
                                    <span class="badge bg-danger bg-opacity-10 text-danger">NULL</span>
                                @else
                                    {{ $cell }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<!-- Profiling Kolom Otomatis -->
<div class="dl-table-wrapper mb-4">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--dl-border) !important;">
        <h6 class="fw-semibold text-white mb-0">
            <i class="bi bi-columns-gap me-2 text-info"></i>Profiling Struktur &amp; Kualitas Kolom
        </h6>
        <span class="small" style="color: var(--dl-muted);">Deteksi tipe data &amp; missing value otomatis</span>
    </div>
    <div class="table-responsive">
        <table class="table dl-table">
            <thead>
                <tr>
                    <th style="width: 55px;">#</th>
                    <th>Nama Variabel</th>
                    <th>Tipe Data</th>
                    <th>Valid</th>
                    <th>Missing Value</th>
                    <th>Ringkasan Statistik</th>
                </tr>
            </thead>
            <tbody>
                @foreach($columnStats as $idx => $col)
                    <tr>
                        <td style="color: var(--dl-muted);">{{ $idx + 1 }}</td>
                        <td class="fw-semibold text-white">{{ $col['name'] }}</td>
                        <td>
                            @if($col['type'] === 'Numeric')
                                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">Numeric</span>
                            @else
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">Categorical</span>
                            @endif
                        </td>
                        <td class="text-white">{{ number_format($col['valid']) }}</td>
                        <td>
                            @if($col['missing'] > 0)
                                <span class="text-warning fw-semibold">{{ number_format($col['missing']) }} ({{ $col['missing_pct'] }}%)</span>
                            @else
                                <span class="text-success">0 (0%)</span>
                            @endif
                        </td>
                        <td style="color: var(--dl-muted);">{{ $col['summary'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Riwayat Laporan Data Cleaning -->
<div class="dl-table-wrapper mb-4">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--dl-border) !important;">
        <h6 class="fw-semibold text-white mb-0">
            <i class="bi bi-stars me-2 text-warning"></i>Riwayat Data Cleaning ({{ $dataset->cleaningReports->count() }})
        </h6>
        <a href="{{ route('datasets.clean.create', $dataset) }}" class="btn btn-sm dl-btn-outline">
            <i class="bi bi-plus-lg me-1"></i> Jalankan Cleaning Baru
        </a>
    </div>
    <div class="table-responsive">
        <table class="table dl-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Missing Diproses</th>
                    <th>Duplikat Dihapus</th>
                    <th>Baris Kosong</th>
                    <th>Tindakan Preprocessing</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dataset->cleaningReports()->latest()->get() as $report)
                    <tr>
                        <td style="color: var(--dl-muted);">{{ $report->created_at->format('d M Y, H:i') }}</td>
                        <td class="text-white fw-semibold">{{ number_format($report->missing_values_count) }} sel</td>
                        <td class="text-white">{{ number_format($report->duplicate_rows_count) }} baris</td>
                        <td class="text-white">{{ number_format($report->empty_rows_count) }} baris</td>
                        <td>
                            <ul class="mb-0 ps-3 small" style="color: var(--dl-muted);">
                                @foreach($report->actions ?? [] as $act)
                                    <li>{{ $act }}</li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('cleaning-reports.download', $report) }}" class="btn btn-sm dl-btn-outline" title="Unduh CSV Bersih">
                                    <i class="bi bi-download"></i> Unduh CSV Bersih
                                </a>
                                <form action="{{ route('cleaning-reports.destroy', $report) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus riwayat laporan cleaning ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Laporan">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4" style="color: var(--dl-muted);">
                            Belum ada proses cleaning yang dijalankan pada dataset ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Riwayat Analisis & Visualisasi -->
<div class="dl-table-wrapper">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--dl-border) !important;">
        <h6 class="fw-semibold text-white mb-0">
            <i class="bi bi-bar-chart-steps me-2 text-info"></i>Riwayat Analisis &amp; Visualisasi ({{ $dataset->analyses->count() }})
        </h6>
        <a href="{{ route('datasets.analyses.create', $dataset) }}" class="btn btn-sm dl-btn-outline">
            <i class="bi bi-plus-lg me-1"></i> Analisis Baru
        </a>
    </div>
    <div class="table-responsive">
        <table class="table dl-table">
            <thead>
                <tr>
                    <th>Judul Analisis</th>
                    <th>Tipe &amp; Grafik</th>
                    <th>Variabel</th>
                    <th>Waktu Eksekusi</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dataset->analyses()->with('visualizations')->latest()->get() as $item)
                    @php $viz = $item->visualizations->first(); @endphp
                    <tr>
                        <td class="fw-semibold text-white">
                            {{ $item->parameters['title'] ?? 'Analisis #' . $item->id }}
                        </td>
                        <td>
                            <span class="badge bg-info bg-opacity-25 text-info border border-info text-uppercase me-1">
                                {{ $viz?->chart_type ?? '-' }}
                            </span>
                            <span class="small text-uppercase" style="color: var(--dl-muted);">{{ $item->analysis_type }}</span>
                        </td>
                        <td style="color: var(--dl-muted);">
                            <code class="text-white">{{ $viz?->x_column ?? '-' }}</code>
                            @if($viz?->y_column)
                                &rarr; <code class="text-info">{{ $viz->y_column }}</code>
                            @endif
                        </td>
                        <td style="color: var(--dl-muted);">
                            {{ ($item->executed_at ?? $item->created_at)->format('d M Y, H:i') }}
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('analyses.show', $item) }}" class="btn btn-sm dl-btn-outline" title="Lihat Grafik & Metrik">
                                    <i class="bi bi-eye"></i> Lihat
                                </a>
                                <a href="{{ route('analyses.edit', $item) }}" class="btn btn-sm dl-btn-outline" title="Edit Interpretasi">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('analyses.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus hasil analisis ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Analisis">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4" style="color: var(--dl-muted);">
                            Belum ada analisis yang dijalankan pada dataset ini. Klik <strong>Buat Analisis</strong> untuk membuat grafik &amp; ringkasan statistik.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection