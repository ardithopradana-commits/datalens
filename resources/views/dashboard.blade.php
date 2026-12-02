@extends('layouts.app')

@section('title', 'Dashboard - DataLens')
@section('breadcrumb', 'Overview')

@section('content')
<!-- Header Row -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-white mb-0">Welcome back, {{ auth()->user()->name }}</h4>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('datasets.create') }}" class="btn dl-btn-outline d-flex align-items-center gap-2">
            <i class="bi bi-plus-square"></i>
            <span>Upload Dataset</span>
        </a>
    </div>
</div>

<!-- 4 KPI Cards Row -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dl-card p-3 px-4 h-100">
            <h3 class="fw-bold text-white mb-1">{{ number_format($totalDatasets) }}</h3>
            <div class="small mb-2" style="color: var(--dl-muted);">Total Datasets</div>
            <span class="dl-badge-trend">
                <i class="bi bi-graph-up-arrow"></i> CSV Active
            </span>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dl-card p-3 px-4 h-100">
            <h3 class="fw-bold text-white mb-1">{{ number_format($totalRows) }}</h3>
            <div class="small mb-2" style="color: var(--dl-muted);">Total Rows Processed</div>
            <span class="dl-badge-trend">
                <i class="bi bi-graph-up-arrow"></i> Records
            </span>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dl-card p-3 px-4 h-100">
            <h3 class="fw-bold text-white mb-1">{{ number_format($totalCleanings) }}</h3>
            <div class="small mb-2" style="color: var(--dl-muted);">Cleaning Reports</div>
            <span class="dl-badge-trend">
                <i class="bi bi-graph-up-arrow"></i> Automated
            </span>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dl-card p-3 px-4 h-100">
            <h3 class="fw-bold text-white mb-1">{{ number_format($totalAnalyses) }}</h3>
            <div class="small mb-2" style="color: var(--dl-muted);">Saved Analyses</div>
            <span class="dl-badge-trend">
                <i class="bi bi-graph-up-arrow"></i> Insights
            </span>
        </div>
    </div>
</div>

<!-- Middle Charts Row -->
<div id="analytics-section" class="row g-3 mb-4">
    <!-- Left Card: Donut Chart & Vertical Metrics -->
    <div class="col-12 col-lg-5">
        <div class="dl-card p-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-semibold text-white mb-0">Data Quality</h6>
                    <span class="dl-badge-trend"><i class="bi bi-graph-up-arrow"></i> Overview</span>
                </div>
                <div class="btn-group btn-group-sm" role="group" id="qualityFilterGroup">
                    <button type="button" class="btn dl-btn-outline py-1 px-2 active" data-filter="all" style="font-size: 0.72rem;">All</button>
                    <button type="button" class="btn dl-btn-outline py-1 px-2" data-filter="active" style="font-size: 0.72rem;">Active</button>
                    <button type="button" class="btn dl-btn-outline py-1 px-2" data-filter="processing" style="font-size: 0.72rem;">Processing</button>
                </div>
            </div>

            <div class="row align-items-center my-auto g-3">
                <div class="col-6 d-flex justify-content-center">
                    <div style="width: 165px; height: 165px;">
                        <canvas id="qualityDonutChart"></canvas>
                    </div>
                </div>
                <div class="col-6 d-flex flex-column gap-3">
                    <div class="dl-metric-item">
                        <div id="qualityRecordsLabel" style="font-size: 0.75rem; color: var(--dl-muted);">Total Records</div>
                        <div id="qualityRecordsValue" class="fw-bold fs-5 text-white">{{ number_format($totalRows) }}</div>
                    </div>
                    <div class="dl-metric-item purple">
                        <div style="font-size: 0.75rem; color: var(--dl-muted);">Active Datasets</div>
                        <div class="fw-bold fs-5 text-white">{{ $datasets->where('status', 'active')->count() }}</div>
                    </div>
                    <div class="dl-metric-item">
                        <div style="font-size: 0.75rem; color: var(--dl-muted);">Processing</div>
                        <div class="fw-bold fs-5 text-white">{{ $datasets->where('status', 'processing')->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Card: Stacked Bar Chart -->
    <div class="col-12 col-lg-7">
        <div class="dl-card p-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-semibold text-white mb-0">Dataset &amp; Analysis Activity</h6>
                    <span class="dl-badge-trend"><i class="bi bi-calendar3"></i> 7 Hari Terakhir</span>
                </div>
                <div class="d-flex align-items-center gap-3" style="font-size: 0.78rem; color: var(--dl-muted);">
                    <span><i class="bi bi-circle-fill me-1" style="color: #a855f7; font-size: 0.55rem;"></i> Cleaned</span>
                    <span><i class="bi bi-circle-fill me-1" style="color: #6366f1; font-size: 0.55rem;"></i> Uploads</span>
                    <span><i class="bi bi-circle-fill me-1" style="color: #38bdf8; font-size: 0.55rem;"></i> Analyses</span>
                </div>
            </div>

            <div style="height: 205px;">
                <canvas id="activityBarChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Bottom Data Table -->
<div id="datasets-section" class="dl-table-wrapper">
    <div class="p-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom" style="border-color: var(--dl-border) !important;">
        <div class="position-relative" style="min-width: 240px;">
            <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3" style="color: var(--dl-muted); font-size: 0.8rem;"></i>
            <input type="text" id="datasetSearchInput" class="form-control dl-search-input ps-5" placeholder="Search dataset...">
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('datasets.create') }}" class="btn dl-btn-outline d-flex align-items-center gap-2">
                <i class="bi bi-cloud-arrow-up"></i>
                <span>Upload CSV</span>
            </a>
            <a href="{{ route('datasets.create') }}" class="btn dl-btn-outline px-2" title="Upload Dataset Baru">
                <i class="bi bi-plus-lg"></i>
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table dl-table" id="datasetTable">
            <thead>
                <tr>
                    <th style="width: 60px;">No.</th>
                    <th>Dataset Name</th>
                    <th>Dimensions</th>
                    <th>Status</th>
                    <th>Uploaded Date</th>
                    <th>File Size</th>
                    <th class="text-end">Details</th>
                </tr>
            </thead>
            <tbody>
                @forelse($datasets as $index =>$dataset)
                    <tr class="dataset-row">
                        <td style="color: var(--dl-muted);">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</td>
                        <td>
                            <a href="{{ route('datasets.show', $dataset) }}" class="fw-semibold text-white text-decoration-none">
                                {{ $dataset->name }}
                            </a>
                            <div style="font-size: 0.75rem; color: var(--dl-muted);">{{ $dataset->original_filename }}</div>
                        </td>
                        <td>
                            <span class="text-white fw-medium">{{ number_format($dataset->row_count) }}</span>
                            <span style="color: var(--dl-muted);">rows &times;</span>
                            <span class="text-white fw-medium">{{ $dataset->column_count }}</span>
                            <span style="color: var(--dl-muted);">cols</span>
                        </td>
                        <td>
                            @if($dataset->status === 'active')
                                <span class="dl-badge-trend"><i class="bi bi-check-circle-fill"></i> Active</span>
                            @elseif($dataset->status === 'processing')
                                <span class="badge bg-warning bg-opacity-25 text-warning border border-warning px-2 py-1">Processing</span>
                            @else
                                <span class="badge bg-danger bg-opacity-25 text-danger border border-danger px-2 py-1">Failed</span>
                            @endif
                        </td>
                        <td style="color: var(--dl-muted);">{{ $dataset->created_at->format('d/m/Y') }}</td>
                        <td style="color: var(--dl-muted);">{{ number_format($dataset->file_size / 1024, 1) }} KB</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('datasets.show', $dataset) }}" class="btn btn-sm dl-btn-outline" title="Lihat Detail & Preview">
                                    Details
                                </a>
                                <a href="{{ route('datasets.edit', $dataset) }}" class="btn btn-sm dl-btn-outline" title="Edit Dataset">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('datasets.destroy', $dataset) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus dataset {{ $dataset->name }} secara permanen?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Dataset">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5" style="color: var(--dl-muted);">
                            <i class="bi bi-file-earmark-spreadsheet fs-3 d-block mb-2 text-secondary"></i>
                            Belum ada dataset CSV yang diunggah. Klik tombol <strong>Upload Dataset</strong> di kanan atas untuk memulai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
@php
    $qualityStats = [
        'allRows' => (int) $totalRows,
        'activeRows' => (int) $datasets->where('status', 'active')->sum('row_count'),
        'processingRows' => (int) $datasets->where('status', 'processing')->sum('row_count'),
        'activeCount' => (int) $datasets->where('status', 'active')->count(),
        'processingCount' => (int) $datasets->where('status', 'processing')->count(),
        'failedCount' => (int) $datasets->where('status', 'failed')->count(),
    ];

    $chartPayload = $activityChart ?? [
        'labels' => [],
        'cleaned' => [],
        'uploads' => [],
        'analyses' => [],
    ];
@endphp
<script>
    // Filter Pencarian Tabel Dataset
    const searchInput = document.getElementById('datasetSearchInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', function () {
            const keyword = this.value.toLowerCase();
            document.querySelectorAll('#datasetTable .dataset-row').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(keyword) ? '' : 'none';
            });
        });
    }

    // Donut Chart & Filter Status (All / Active / Processing)
    const donutCtx = document.getElementById('qualityDonutChart');
    if (donutCtx) {
        const qStats = @json($qualityStats);
        const qualityChart = new Chart(donutCtx, {
            type: 'doughnut',
            data: {
                labels: ['Active Datasets', 'Processing', 'Failed'],
                datasets: [{
                    data: [
                        Math.max(qStats.activeCount, 1),
                        qStats.processingCount,
                        qStats.failedCount
                    ],
                    backgroundColor: ['#38bdf8', '#a855f7', '#6366f1'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: { display: false }
                }
            }
        });

        const recordsLabel = document.getElementById('qualityRecordsLabel');
        const recordsValue = document.getElementById('qualityRecordsValue');

        document.querySelectorAll('#qualityFilterGroup button').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('#qualityFilterGroup button').forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                const mode = this.dataset.filter;
                if (mode === 'active') {
                    recordsLabel.textContent = 'Active Records';
                    recordsValue.textContent = qStats.activeRows.toLocaleString('en-US');
                    qualityChart.data.datasets[0].data = [Math.max(qStats.activeCount, 1), 0, 0];
                } else if (mode === 'processing') {
                    recordsLabel.textContent = 'Processing Records';
                    recordsValue.textContent = qStats.processingRows.toLocaleString('en-US');
                    qualityChart.data.datasets[0].data = [0, Math.max(qStats.processingCount, 1), 0];
                } else {
                    recordsLabel.textContent = 'Total Records';
                    recordsValue.textContent = qStats.allRows.toLocaleString('en-US');
                    qualityChart.data.datasets[0].data = [Math.max(qStats.activeCount, 1), qStats.processingCount, qStats.failedCount];
                }
                qualityChart.update();
            });
        });
    }

    // Stacked Bar Chart (Real-time 7 Hari Terakhir)
    const barCtx = document.getElementById('activityBarChart');
    if (barCtx) {
        const activityData = @json($chartPayload);

        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: activityData.labels,
                datasets: [
                    {
                        label: 'Cleaned',
                        data: activityData.cleaned,
                        backgroundColor: '#a855f7',
                        borderRadius: 4
                    },
                    {
                        label: 'Uploads',
                        data: activityData.uploads,
                        backgroundColor: '#6366f1',
                        borderRadius: 4
                    },
                    {
                        label: 'Analyses',
                        data: activityData.analyses,
                        backgroundColor: '#38bdf8',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        ticks: { color: '#8b92a5', font: { size: 11 } }
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        grid: { color: '#272a36' },
                        border: { display: false },
                        ticks: {
                            color: '#8b92a5',
                            font: { size: 11 },
                            stepSize: 1,
                            precision: 0
                        }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
</script>
@endpush