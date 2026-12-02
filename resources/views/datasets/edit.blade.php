@extends('layouts.app')

@section('title', 'Edit Dataset - DataLens')
@section('breadcrumb', 'Edit Dataset')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-7">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold text-white mb-1">Edit Dataset</h4>
                <p class="small mb-0" style="color: var(--dl-muted);">
                    Perbarui metadata dataset atau unggah ulang file CSV versi revisi.
                </p>
            </div>
            <a href="{{ route('datasets.show', $dataset) }}" class="btn dl-btn-outline">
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

            <form action="{{ route('datasets.update', $dataset) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label small fw-semibold text-white">Nama Dataset <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="name" class="form-control dl-search-input py-2" value="{{ old('name', $dataset->name) }}" maxlength="150" required>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label small fw-semibold text-white">Deskripsi</label>
                    <textarea name="description" id="description" rows="3" class="form-control dl-search-input">{{ old('description', $dataset->description) }}</textarea>
                </div>

                <div class="mb-3">
                    <label for="status" class="form-label small fw-semibold text-white">Status Dataset</label>
                    <select name="status" id="status" class="form-select dl-search-input py-2">
                        <option value="active" {{ old('status', $dataset->status) === 'active' ? 'selected' : '' }}>Active (Siap Analisis)</option>
                        <option value="processing" {{ old('status', $dataset->status) === 'processing' ? 'selected' : '' }}>Processing (Dalam Proses)</option>
                        <option value="failed" {{ old('status', $dataset->status) === 'failed' ? 'selected' : '' }}>Failed (Bermasalah)</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label for="csv_file" class="form-label small fw-semibold text-white">
                        Ganti File CSV <span style="color: var(--dl-muted);">(Opsional)</span>
                    </label>
                    <input type="file" name="csv_file" id="csv_file" class="form-control dl-search-input py-2" accept=".csv,text/csv">
                    <div class="form-text mt-2" style="color: var(--dl-muted); font-size: 0.78rem;">
                        File saat ini: <code class="text-info">{{ $dataset->original_filename }}</code> ({{ number_format($dataset->row_count) }} baris &times; {{ $dataset->column_count }} kolom). Biarkan kosong jika tidak ingin mengganti file.
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2 border-top" style="border-color: var(--dl-border) !important;">
                    <a href="{{ route('datasets.show', $dataset) }}" class="btn dl-btn-outline">Batal</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection