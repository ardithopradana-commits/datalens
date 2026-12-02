<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Analysis;
use App\Models\Dataset;
use App\Models\Report;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function store(Request $request, Analysis $analysis)
    {
        $dataset = $analysis->dataset;
        $this->authorizeDataset($dataset);

        $analysis->load(['dataset', 'user', 'metrics', 'visualizations']);
        $visualization = $analysis->visualizations->first();

        $chartImage = $request->input('chart_image');
        if (!is_string($chartImage) || !str_starts_with($chartImage, 'data:image/png;base64,')) {
            $chartImage = null;
        }

        $analysisTitle = $analysis->parameters['title'] ?? 'Analisis #' . $analysis->id;
        $reportTitle = mb_substr('Laporan Analisis: ' . $analysisTitle, 0, 150);

        $pdf = Pdf::loadView('reports.pdf', [
            'analysis' => $analysis,
            'dataset' => $dataset,
            'visualization' => $visualization,
            'chartImage' => $chartImage,
            'reportTitle' => $reportTitle,
            'generatedBy' => Auth::user()?->name ?? 'Analis DataLens',
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        $slug = Str::slug($analysisTitle) ?: 'analisis-' . $analysis->id;
        $fileName = 'laporan_' . $slug . '_' . time() . '.pdf';
        $filePath = 'reports/' . $fileName;

        Storage::put($filePath, $pdf->output());

        Report::create([
            'analysis_id' => $analysis->id,
            'user_id' => Auth::id(),
            'title' => $reportTitle,
            'file_path' => $filePath,
            'generated_at' => now(),
        ]);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'generate_report',
            'description' => "Mencetak laporan PDF '{$reportTitle}' dari dataset '{$dataset->name}'.",
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('analyses.show', $analysis)
            ->with('success', 'Laporan PDF berhasil dibuat! Klik tombol Download PDF di bawah untuk mengunduhnya.');
    }

    public function download(Report $report)
    {
        $this->authorizeDataset($report->analysis->dataset);

        if (!Storage::exists($report->file_path)) {
            return back()->with('error', 'File PDF tidak ditemukan di storage.');
        }

        $downloadName = (Str::slug($report->title) ?: 'laporan-analisis') . '.pdf';

        return Storage::download($report->file_path, $downloadName);
    }

    public function destroy(Request $request, Report $report)
    {
        $analysis = $report->analysis;
        $this->authorizeDataset($analysis->dataset);

        $title = $report->title;

        if (Storage::exists($report->file_path)) {
            Storage::delete($report->file_path);
        }

        $report->delete();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'delete_report',
            'description' => "Menghapus laporan PDF '{$title}'.",
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('analyses.show', $analysis)
            ->with('success', 'Laporan PDF berhasil dihapus.');
    }
private function authorizeDataset(Dataset $dataset): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($dataset->user_id !== Auth::id() && !$user?->isAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk dataset ini.');
        }
    }
}