@extends('layouts.app')

@section('title', 'Data Cleaning - ' . $dataset->name)
@section('breadcrumb', 'Data Cleaning')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold text-white mb-1">Data Cleaning &amp; Preprocessing</h4>
                <p class="small mb-0" style="color: var(--dl-muted);">
                    Dataset: <strong class="text-white">{{ $dataset->name }}</strong> (<code class="text-info">{{ $dataset->original_filename }}</code>)
                </p>
            </div>
            <a href="{{ route('datasets.show', $dataset) }}" class="btn dl-btn-outline">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <!-- Tahap 1: Deteksi (Audit Kondisi Awal Before Cleaning) -->
        <div class="mb-2 d-flex align-items-center gap-2">
            <span class="badge bg-info bg-opacity-25 text-info border border-info">Tahap 1: Deteksi</span>
            <span class="small" style="color: var(--dl-muted);">Hasil pemindaian kondisi awal dataset sebelum pembersihan</span>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="dl-card p-3 px-4">
                    <div class="small mb-1" style="color: var(--dl-muted);">Total Baris Awal</div>
                    <h4 class="fw-bold text-white mb-0">
                        {{ number_format($audit['total_rows']) }}
                    </h4>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="dl-card p-3 px-4">
                    <div class="small mb-1" style="color: var(--dl-muted);">Missing Values</div>
                    <h4 class="fw-bold {{ $audit['missing_cells'] > 0 ? 'text-warning' : 'text-success' }} mb-0">
                        {{ number_format($audit['missing_cells']) }} <span class="fs-6 fw-normal">sel</span>
                    </h4>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="dl-card p-3 px-4">
                    <div class="small mb-1" style="color: var(--dl-muted);">Baris Duplikat</div>
                    <h4 class="fw-bold {{ $audit['duplicate_rows'] > 0 ? 'text-warning' : 'text-success' }} mb-0">
                        {{ number_format($audit['duplicate_rows']) }} <span class="fs-6 fw-normal">baris</span>
                    </h4>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="dl-card p-3 px-4">
                    <div class="small mb-1" style="color: var(--dl-muted);">Baris Kosong</div>
                    <h4 class="fw-bold {{ $audit['empty_rows'] > 0 ? 'text-warning' : 'text-success' }} mb-0">
                        {{ number_format($audit['empty_rows']) }} <span class="fs-6 fw-normal">baris</span>
                    </h4>
                </div>
            </div>
        </div>

        <!-- Tahap 2 & 3: Penanganan & Pelaporan -->
        <div class="dl-card p-4">
            <form action="{{ route('datasets.clean.store', $dataset) }}" method="POST">
                @csrf

                <div class="mb-2 d-flex align-items-center gap-2">
                    <span class="badge bg-primary bg-opacity-25 text-primary border border-primary">Tahap 2: Penanganan</span>
                    <span class="small" style="color: var(--dl-muted);">Pilih metode eliminasi duplikasi dan imputasi nilai hilang</span>
                </div>

                <h6 class="fw-semibold text-white mt-3 mb-3">A. Pembersihan Baris (Row Deduplication)</h6>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="remove_empty_rows" id="remove_empty_rows" value="1" checked>
                    <label class="form-check-label text-white small" for="remove_empty_rows">
                        Hapus baris kosong total (seluruh kolom bernilai kosong/NULL)
                    </label>
                </div>

                <div class="form-check form-switch mb-4">
                    <input class="form-check-input" type="checkbox" name="remove_duplicates" id="remove_duplicates" value="1" checked>
                    <label class="form-check-label text-white small" for="remove_duplicates">
                        Hapus baris duplikat identik (deduplikasi record)
                    </label>
                </div>

                <h6 class="fw-semibold text-white mb-2">B. Metode Penanganan Missing Value</h6>
                <p class="small mb-3" style="color: var(--dl-muted);">
                    Untuk imputasi <strong>Mean</strong> dan <strong>Median</strong>, kolom bertipe kategorikal akan otomatis diisi menggunakan <strong>Modus</strong>.
                </p>

                <div class="mb-4">
                    <select name="missing_strategy" class="form-select dl-search-input py-2" required>
                        <option value="median" selected>Imputasi Median (Tahan terhadap outlier numerik) + Modus (Kategorikal)</option>
                        <option value="mean">Imputasi Mean (Rata-rata numerik) + Modus (Kategorikal)</option>
                        <option value="mode">Imputasi Modus (Nilai paling sering muncul untuk semua kolom)</option>
                        <option value="drop_rows">Listwise Deletion (Hapus seluruh baris yang memiliki missing value)</option>
                        <option value="keep">Biarkan missing value apa adanya</option>
                    </select>
                </div>

                <div class="mb-2 d-flex align-items-center gap-2">
                    <span class="badge bg-success bg-opacity-25 text-success border border-success">Tahap 3: Pelaporan &amp; Output</span>
                    <span class="small" style="color: var(--dl-muted);">Arsip CSV bersih terpisah &amp; log ringkasan perubahan</span>
                </div>
                <div class="form-check form-switch mt-3 mb-4">
                    <input class="form-check-input" type="checkbox" name="apply_to_dataset" id="apply_to_dataset" value="1" checked>
                    <label class="form-check-label text-white small" for="apply_to_dataset">
                        Gunakan file hasil cleaning sebagai dataset aktif untuk analisis selanjutnya (file asli tetap aman tersimpan di storage)
                    </label>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top" style="border-color: var(--dl-border) !important;">
                    <a href="{{ route('datasets.show', $dataset) }}" class="btn dl-btn-outline">Batal</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-magic me-1"></i> Jalankan Cleaning &amp; Buat Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection