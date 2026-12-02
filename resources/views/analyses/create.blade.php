@extends('layouts.app')

@section('title', 'Buat Analisis Baru - ' . $dataset->name)
@section('breadcrumb', 'New Analysis')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold text-white mb-1">Eksplorasi Statistik &amp; Visualisasi Grafik</h4>
                <p class="small mb-0" style="color: var(--dl-muted);">
                    Dataset: <strong class="text-white">{{ $dataset->name }}</strong> ({{ number_format($totalRows) }} baris)
                </p>
            </div>
            <a href="{{ route('datasets.show', $dataset) }}" class="btn dl-btn-outline">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>

        @if(session('error'))
            <div class="alert alert-danger border-0 mb-3" style="background: rgba(244, 63, 94, 0.15); color: #fda4af;">
                <i class="bi bi-exclamation-octagon-fill me-2"></i>{{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger border-0 mb-3" style="background: rgba(244, 63, 94, 0.15); color: #fda4af;">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Gagal menjalankan analisis:</div>
                <ul class="mb-0 ps-3 small">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="dl-card p-4">
            <form action="{{ route('datasets.analyses.store', $dataset) }}" method="POST">
                @csrf

                <!-- Pilih Modul Analisis -->
                <div class="mb-4">
                    <label class="form-label text-white small fw-semibold mb-2">1. Pilih Modul Analisis Statistika <span class="text-danger">*</span></label>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <input type="radio" class="btn-check" name="analysis_type" id="modeDesc" value="descriptive"
                                   {{ old('analysis_type', 'descriptive') === 'descriptive' ? 'checked' : '' }}>
                            <label class="btn dl-btn-outline w-100 text-start p-3 h-100" for="modeDesc">
                                <div class="fw-bold text-white mb-1"><i class="bi bi-calculator me-1 text-info"></i> Descriptive Statistics</div>
                                <div style="font-size: 0.75rem; color: var(--dl-muted);">
                                    Mean, Median, Modus, Varians, Std Dev, Kuartil Q1–Q3, &amp; Deteksi Outlier (IQR).
                                </div>
                            </label>
                        </div>
                        <div class="col-md-4">
                            <input type="radio" class="btn-check" name="analysis_type" id="modeBiv" value="bivariate"
                                   {{ old('analysis_type') === 'bivariate' ? 'checked' : '' }}>
                            <label class="btn dl-btn-outline w-100 text-start p-3 h-100" for="modeBiv">
                                <div class="fw-bold text-white mb-1"><i class="bi bi-graph-up-arrow me-1 text-primary"></i> Bivariate Analysis</div>
                                <div style="font-size: 0.75rem; color: var(--dl-muted);">
                                    Hubungan 2 variabel (X vs Y): Scatter Plot, Korelasi Pearson/Spearman, &amp; Regresi Linear.
                                </div>
                            </label>
                        </div>
                        <div class="col-md-4">
                            <input type="radio" class="btn-check" name="analysis_type" id="modeCorr" value="correlation"
                                   {{ old('analysis_type') === 'correlation' ? 'checked' : '' }}>
                            <label class="btn dl-btn-outline w-100 text-start p-3 h-100" for="modeCorr">
                                <div class="fw-bold text-white mb-1"><i class="bi bi-grid-3x3-gap-fill me-1 text-warning"></i> Correlation Matrix</div>
                                <div style="font-size: 0.75rem; color: var(--dl-muted);">
                                    Matriks Heatmap korelasi Pearson ($r$) untuk seluruh variabel numerik sekaligus.
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Judul -->
                <div class="mb-3">
                    <label class="form-label text-white small fw-semibold">2. Judul Analisis / Grafik <span class="text-danger">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" class="form-control dl-search-input py-2"
                           placeholder="Contoh: Distribusi Nominal Penjualan & Deteksi Outlier" required>
                </div>

                <!-- Konfigurasi Variabel & Grafik -->
                <div class="row g-3 mb-3" id="variableConfigRow">
                    <div class="col-md-4" id="xColumnWrapper">
                        <label class="form-label text-white small fw-semibold" id="xColumnLabel">Variabel Utama (X) <span class="text-danger">*</span></label>
                        <select name="x_column" id="xColumnSelect" class="form-select dl-search-input py-2">
                            <option value="">-- Pilih Variabel X --</option>
                            @foreach($columnsMeta as $col)
                                <option value="{{ $col['name'] }}" data-type="{{ $col['type'] }}" {{ old('x_column') === $col['name'] ? 'selected' : '' }}>
                                    {{ $col['name'] }} ({{ $col['type'] === 'numeric' ? 'Numerik' : 'Kategorikal' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4" id="yColumnWrapper">
                        <label class="form-label text-white small fw-semibold">Variabel Target (Y - Numerik) <span class="text-danger">*</span></label>
                        <select name="y_column" id="yColumnSelect" class="form-select dl-search-input py-2">
                            <option value="">-- Pilih Variabel Y --</option>
                            @foreach($columnsMeta as $col)
                                @if($col['type'] === 'numeric')
                                    <option value="{{ $col['name'] }}" {{ old('y_column') === $col['name'] ? 'selected' : '' }}>
                                        {{ $col['name'] }} (Numerik)
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label text-white small fw-semibold">Jenis Visualisasi <span class="text-danger">*</span></label>
                        <select name="chart_type" id="chartTypeSelect" class="form-select dl-search-input py-2" required>
                            <option value="histogram" {{ old('chart_type') === 'histogram' ? 'selected' : '' }}>Histogram (Distribusi Numerik)</option>
                            <option value="bar" {{ old('chart_type') === 'bar' ? 'selected' : '' }}>Bar Chart (Frekuensi / Agregasi)</option>
                            <option value="pie" {{ old('chart_type') === 'pie' ? 'selected' : '' }}>Pie Chart (Proporsi Kategori)</option>
                            <option value="scatter" {{ old('chart_type') === 'scatter' ? 'selected' : '' }}>Scatter Plot + Garis Regresi</option>
                            <option value="line" {{ old('chart_type') === 'line' ? 'selected' : '' }}>Line Chart (Tren Berurutan)</option>
                            <option value="heatmap" {{ old('chart_type') === 'heatmap' ? 'selected' : '' }}>Correlation Heatmap Matrix</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-4" id="aggregationRow">
                    <div class="col-md-5" id="aggregationWrapper">
                        <label class="form-label text-white small fw-semibold">Metode Agregasi (Jika X Kategorikal)</label>
                        <select name="aggregation" id="aggregationSelect" class="form-select dl-search-input py-2">
                            <option value="none" {{ old('aggregation') === 'none' ? 'selected' : '' }}>Tanpa Agregasi (Data Mentah / Scatter)</option>
                            <option value="avg" {{ old('aggregation') === 'avg' ? 'selected' : '' }}>Mean / Average (Rata-rata Y)</option>
                            <option value="sum" {{ old('aggregation') === 'sum' ? 'selected' : '' }}>Sum (Total Penjumlahan Y)</option>
                            <option value="max" {{ old('aggregation') === 'max' ? 'selected' : '' }}>Max (Nilai Tertinggi Y)</option>
                            <option value="min" {{ old('aggregation') === 'min' ? 'selected' : '' }}>Min (Nilai Terendah Y)</option>
                        </select>
                    </div>
                    <div class="col-md-7 d-flex align-items-end">
                        <div class="small p-2 px-3 rounded-3 w-100" id="modeHintBox" style="background: rgba(56, 189, 248, 0.08); border: 1px solid rgba(56, 189, 248, 0.25); color: #bae6fd;">
                            <i class="bi bi-lightbulb me-1"></i>
                            <span id="modeHintText">Pilih variabel numerik untuk menghitung statistik deskriptif lengkap dan mendeteksi outlier IQR secara otomatis.</span>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label text-white small fw-semibold">Catatan Hipotesis / Interpretasi Awal (Opsional)</label>
                    <textarea name="notes" rows="3" class="form-control dl-search-input"
                              placeholder="Tuliskan hipotesis awal atau fokus analisis yang ingin dieksplorasi...">{{ old('notes') }}</textarea>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top" style="border-color: var(--dl-border) !important;">
                    <a href="{{ route('datasets.show', $dataset) }}" class="btn dl-btn-outline">Batal</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-play-fill me-1"></i> Jalankan Analisis
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const modeRadios = document.querySelectorAll('input[name="analysis_type"]');
    const xWrapper = document.getElementById('xColumnWrapper');
    const yWrapper = document.getElementById('yColumnWrapper');
    const aggWrapper = document.getElementById('aggregationWrapper');
    const xSelect = document.getElementById('xColumnSelect');
    const ySelect = document.getElementById('yColumnSelect');
    const chartSelect = document.getElementById('chartTypeSelect');
    const aggSelect = document.getElementById('aggregationSelect');
    const hintText = document.getElementById('modeHintText');

    function syncAnalysisForm() {
        const selectedMode = document.querySelector('input[name="analysis_type"]:checked').value;
        const selectedXOpt = xSelect.options[xSelect.selectedIndex];
        const xType = selectedXOpt ? selectedXOpt.getAttribute('data-type') : '';

        if (selectedMode === 'correlation') {
            xWrapper.classList.add('d-none');
            yWrapper.classList.add('d-none');
            aggWrapper.classList.add('d-none');
            chartSelect.value = 'heatmap';
            hintText.textContent = 'Correlation Matrix otomatis menghitung korelasi Pearson (r) berpasangan untuk seluruh kolom numerik di dalam dataset.';
        } else if (selectedMode === 'descriptive') {
            xWrapper.classList.remove('d-none');
            yWrapper.classList.add('d-none');
            aggWrapper.classList.add('d-none');
            ySelect.value = '';
            aggSelect.value = 'none';

            if (xType === 'numeric' && !['histogram', 'bar'].includes(chartSelect.value)) {
                chartSelect.value = 'histogram';
            } else if (xType === 'categorical' && !['bar', 'pie'].includes(chartSelect.value)) {
                chartSelect.value = 'bar';
            }
            hintText.textContent = 'Descriptive Statistics menghitung pemusatan data, sebaran (varians & std dev), kuartil, serta outlier metode IQR.';
        } else {
            xWrapper.classList.remove('d-none');
            yWrapper.classList.remove('d-none');
            aggWrapper.classList.remove('d-none');

            if (xType === 'numeric') {
                chartSelect.value = 'scatter';
                aggSelect.value = 'none';
                hintText.textContent = 'Dua variabel numerik terpilih: sistem akan menampilkan Scatter Plot, garis regresi linear, persamaan y_hat, R², Pearson r, dan Spearman rho.';
            } else {
                if (chartSelect.value === 'scatter' || chartSelect.value === 'histogram' || chartSelect.value === 'heatmap') {
                    chartSelect.value = 'bar';
                }
                if (aggSelect.value === 'none') {
                    aggSelect.value = 'avg';
                }
                hintText.textContent = 'Variabel X kategorikal & Y numerik: sistem akan membandingkan agregasi (Mean/Sum/Max/Min) antar kelompok kategori.';
            }
        }
    }

    modeRadios.forEach(r => r.addEventListener('change', syncAnalysisForm));
    xSelect.addEventListener('change', syncAnalysisForm);
    syncAnalysisForm();
</script>
@endpush