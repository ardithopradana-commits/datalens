@extends('layouts.app')

@section('title', 'Edit Analisis - DataLens')
@section('breadcrumb', 'Edit Analysis')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold text-white mb-1">Edit Analisis &amp; Catatan Interpretasi</h4>
                <p class="small mb-0" style="color: var(--dl-muted);">
                    Dataset: <strong class="text-white">{{ $dataset->name }}</strong>
                    &bull; Variabel: <code class="text-info">{{ $visualization?->x_column }}</code> vs <code class="text-info">{{ $visualization?->y_column }}</code>
                </p>
            </div>
            <a href="{{ route('analyses.show', $analysis) }}" class="btn dl-btn-outline">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <div class="dl-card p-4">
            <form action="{{ route('analyses.update', $analysis) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label text-white small fw-semibold">Judul Analisis / Grafik <span class="text-danger">*</span></label>
                    <input type="text" name="title" value="{{ old('title', $analysis->parameters['title'] ?? '') }}"
                           class="form-control dl-search-input py-2" required>
                </div>

                <div class="mb-3">
                    <label class="form-label text-white small fw-semibold">Jenis Tampilan Grafik <span class="text-danger">*</span></label>
                    <select name="chart_type" class="form-select dl-search-input py-2" required>
                        @php $currentType = old('chart_type', $visualization?->chart_type ?? 'bar'); @endphp
                        <option value="bar" {{ $currentType === 'bar' ? 'selected' : '' }}>Bar Chart</option>
                        <option value="line" {{ $currentType === 'line' ? 'selected' : '' }}>Line Chart</option>
                        <option value="pie" {{ $currentType === 'pie' ? 'selected' : '' }}>Pie Chart</option>
                        <option value="histogram" {{ $currentType === 'histogram' ? 'selected' : '' }}>Histogram</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label text-white small fw-semibold">Catatan &amp; Interpretasi Analis</label>
                    <textarea name="notes" rows="5" class="form-control dl-search-input"
                              placeholder="Tuliskan pola utama, anomali, perbandingan kategori tertinggi/terendah, serta rekomendasi keputusan...">{{ old('notes', $analysis->parameters['notes'] ?? '') }}</textarea>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top" style="border-color: var(--dl-border) !important;">
                    <a href="{{ route('analyses.show', $analysis) }}" class="btn dl-btn-outline">Batal</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection