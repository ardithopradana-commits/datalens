<?php

use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CleaningReportController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\ReportController;
use App\Models\ActivityLog;
use App\Models\Analysis;
use App\Models\Dataset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $datasets = Dataset::withCount(['cleaningReports', 'analyses'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('dashboard', [
            'datasets' => $datasets,
            'totalDatasets' => $datasets->count(),
            'totalRows' => $datasets->sum('row_count'),
            'totalCleanings' => $datasets->sum('cleaning_reports_count'),
            'totalAnalyses' => $datasets->sum('analyses_count'),
        ]);
    })->name('dashboard');

    Route::resource('datasets', DatasetController::class);

    // Rute Modul Data Cleaning
    Route::get('/datasets/{dataset}/clean', [CleaningReportController::class, 'create'])->name('datasets.clean.create');
    Route::post('/datasets/{dataset}/clean', [CleaningReportController::class, 'store'])->name('datasets.clean.store');
    Route::get('/cleaning-reports/{cleaningReport}/download', [CleaningReportController::class, 'download'])->name('cleaning-reports.download');
    Route::delete('/cleaning-reports/{cleaningReport}', [CleaningReportController::class, 'destroy'])->name('cleaning-reports.destroy');

    // Rute Modul Analisis Statistik & Visualisasi
   Route::get('/analyses', function () {
        $analyses = Analysis::with(['dataset', 'visualizations'])
            ->withCount('reports')
            ->whereHas('dataset', fn ($q) => $q->where('user_id', Auth::id()))
            ->latest()
            ->get();

        return view('analyses.index', compact('analyses'));
    })->name('analyses.index');
    
    Route::get('/datasets/{dataset}/analyses/create', [AnalysisController::class, 'create'])->name('datasets.analyses.create');
    Route::post('/datasets/{dataset}/analyses', [AnalysisController::class, 'store'])->name('datasets.analyses.store');
    Route::get('/analyses/{analysis}', [AnalysisController::class, 'show'])->name('analyses.show');
    Route::get('/analyses/{analysis}/edit', [AnalysisController::class, 'edit'])->name('analyses.edit');
    Route::put('/analyses/{analysis}', [AnalysisController::class, 'update'])->name('analyses.update');
    Route::delete('/analyses/{analysis}', [AnalysisController::class, 'destroy'])->name('analyses.destroy');

    // Rute Modul Laporan PDF (DomPDF)
    
    Route::post('/analyses/{analysis}/reports', [ReportController::class, 'store'])->name('analyses.reports.store');
    Route::get('/reports/{report}/download', [ReportController::class, 'download'])->name('reports.download');
    Route::delete('/reports/{report}', [ReportController::class, 'destroy'])->name('reports.destroy');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/logs', function (Request $request) {
        $query = ActivityLog::with('user')->latest();

        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('description', 'like', "%{$term}%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%"));
            });
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        $logs = $query->paginate(20);

        return view('admin.logs', compact('logs'));
    })->name('admin.logs');
});
