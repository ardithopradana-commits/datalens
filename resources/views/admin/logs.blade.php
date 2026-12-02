@extends('layouts.app')

@section('title', 'Activity Logs - DataLens')
@section('breadcrumb', 'Activity Logs')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-white mb-1">System Activity Logs</h4>
        <p class="mb-0" style="color: var(--dl-muted); font-size: 0.875rem;">
            Audit trail seluruh aktivitas pengguna, pengelolaan dataset, pembersihan data, dan pelaporan PDF.
        </p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn dl-btn-outline">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
    </a>
</div>

<div class="dl-table-wrapper">
    <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-color: var(--dl-border) !important;">
        <form method="GET" action="{{ route('admin.logs') }}" class="d-flex flex-wrap gap-2 w-100">
            <div class="flex-grow-1" style="max-width: 340px;">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control dl-search-input" placeholder="Cari deskripsi aktivitas atau nama pengguna...">
            </div>
            <select name="action" class="form-select dl-search-input" style="max-width: 210px;">
                <option value="">Semua Jenis Aksi</option>
                <option value="login" {{ request('action') === 'login' ? 'selected' : '' }}>Login</option>
                <option value="logout" {{ request('action') === 'logout' ? 'selected' : '' }}>Logout</option>
                <option value="register" {{ request('action') === 'register' ? 'selected' : '' }}>Register</option>
                <option value="upload_dataset" {{ request('action') === 'upload_dataset' ? 'selected' : '' }}>Upload Dataset</option>
                <option value="update_dataset" {{ request('action') === 'update_dataset' ? 'selected' : '' }}>Update Dataset</option>
                <option value="delete_dataset" {{ request('action') === 'delete_dataset' ? 'selected' : '' }}>Delete Dataset</option>
                <option value="clean_dataset" {{ request('action') === 'clean_dataset' ? 'selected' : '' }}>Data Cleaning</option>
                <option value="create_analysis" {{ request('action') === 'create_analysis' ? 'selected' : '' }}>Create Analysis</option>
                <option value="generate_report" {{ request('action') === 'generate_report' ? 'selected' : '' }}>Generate PDF</option>
            </select>
            <button type="submit" class="btn dl-btn-outline">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if(request()->filled('search') || request()->filled('action'))
                <a href="{{ route('admin.logs') }}" class="btn dl-btn-outline text-secondary">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="table dl-table">
            <thead>
                <tr>
                    <th style="width: 60px;">#</th>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Aksi</th>
                    <th>Deskripsi Aktivitas</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td style="color: var(--dl-muted);">{{ $logs->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap" style="font-size: 0.8rem; color: var(--dl-muted);">
                        {{ $log->created_at?->format('d M Y, H:i:s') ?? '-' }}
                    </td>
                    <td>
                        <div class="fw-semibold text-white">{{ $log->user->name ?? 'System / Deleted User' }}</div>
                        <div style="font-size: 0.75rem; color: var(--dl-muted);">{{ $log->user->email ?? '-' }}</div>
                    </td>
                    <td>
                        <span class="badge bg-secondary bg-opacity-25 text-info border border-info border-opacity-25">
                            {{ $log->action }}
                        </span>
                    </td>
                    <td>{{ $log->description }}</td>
                    <td class="font-monospace" style="font-size: 0.8rem; color: var(--dl-muted);">{{ $log->ip_address ?? '-' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-4" style="color: var(--dl-muted);">
                        Belum ada catatan aktivitas yang sesuai dengan filter.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
    <div class="p-3 border-top" style="border-color: var(--dl-border) !important;">
        {{ $logs->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
