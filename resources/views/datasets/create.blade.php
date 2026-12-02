@extends('layouts.app')

@section('title', 'Upload Dataset - DataLens')
@section('breadcrumb', 'Upload Dataset')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-7">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold text-white mb-1">Upload Dataset CSV</h4>
                <p class="small mb-0" style="color: var(--dl-muted);">
                    Unggah file berformat <code>.csv</code> untuk menghitung dimensi data dan memulai eksplorasi.
                </p>
            </div>
            <a href="{{ route('dashboard') }}" class="btn dl-btn-outline">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <div class="dl-card p-4">
            @if ($errors->any())
                <div class="alert alert-danger border-0 small">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('datasets.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label small fw-semibold text-white">Nama Dataset <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="name" class="form-control dl-search-input py-2" value="{{ old('name') }}" placeholder="Contoh: Data Pasien Diabetes 2026" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label small fw-semibold text-white">Deskripsi <span style="color: var(--dl-muted);">(Opsional)</span></label>
                    <textarea name="description" id="description" rows="3" class="form-control dl-search-input" placeholder="Catatan singkat mengenai sumber data atau tujuan analisis...">{{ old('description') }}</textarea>
                </div>

                <div class="mb-4">
                    <label for="csv_file" class="form-label small fw-semibold text-white">File Dataset (.csv) <span class="text-danger">*</span></label>
                    <input type="file" name="csv_file" id="csv_file" class="form-control dl-search-input py-2" accept=".csv,text/csv" required>
                    <div class="form-text mt-2" style="color: var(--dl-muted); font-size: 0.78rem;">
                        <i class="bi bi-info-circle me-1"></i> Mendukung pemisah koma (<code>,</code>) maupun titik koma (<code>;</code>). Ukuran maksimal 10 MB.
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2 border-top" style="border-color: var(--dl-border) !important;">
                    <a href="{{ route('dashboard') }}" class="btn dl-btn-outline">Batal</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-cloud-arrow-up me-1"></i> Unggah &amp; Proses
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection