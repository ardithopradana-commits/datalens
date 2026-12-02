<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CleaningReport;
use App\Models\Dataset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CleaningReportController extends Controller
{
    public function create(Dataset $dataset)
    {
        $this->authorizeDataset($dataset);

        $fullPath = Storage::path($dataset->file_path);
        if (!file_exists($fullPath)) {
            return redirect()
                ->route('datasets.show', $dataset)
                ->with('error', 'File fisik CSV tidak ditemukan di storage.');
        }

        $audit = $this->auditCsv($fullPath);

        return view('datasets.clean', [
            'dataset' => $dataset,
            'audit' => $audit,
        ]);
    }

    public function store(Request $request, Dataset $dataset)
    {
        $this->authorizeDataset($dataset);

        $validated = $request->validate([
            'missing_strategy' => ['required', 'in:keep,drop_rows,mean,median,mode'],
            'remove_empty_rows' => ['nullable', 'boolean'],
            'remove_duplicates' => ['nullable', 'boolean'],
            'apply_to_dataset' => ['nullable', 'boolean'],
        ]);

        $fullPath = Storage::path($dataset->file_path);
        if (!file_exists($fullPath)) {
            return redirect()
                ->route('datasets.show', $dataset)
                ->with('error', 'File fisik CSV tidak ditemukan.');
        }

        $removeEmpty = $request->boolean('remove_empty_rows');
        $removeDuplicates = $request->boolean('remove_duplicates');
        $applyToDataset = $request->boolean('apply_to_dataset');
        $strategy = $validated['missing_strategy'];

        $result = $this->processCleaning($fullPath, $removeEmpty, $removeDuplicates, $strategy);

        if (count($result['rows']) === 0) {
            return back()->with('error', 'Seluruh baris terhapus oleh aturan cleaning. Pilih metode imputasi (Mean/Median/Modus) agar data tidak habis.');
        }

        $cleanedFilename = 'cleaned_' . now()->format('Ymd_His') . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $dataset->original_filename);
        $cleanedRelPath = 'datasets/cleaned/' . $cleanedFilename;
        Storage::makeDirectory('datasets/cleaned');

        $outHandle = fopen(Storage::path($cleanedRelPath), 'w');
        fputcsv($outHandle, $result['headers'], $result['delimiter']);
        foreach ($result['rows'] as $cleanRow) {
            fputcsv($outHandle, $cleanRow, $result['delimiter']);
        }
        fclose($outHandle);

        $cleanedSize = Storage::size($cleanedRelPath);

        CleaningReport::create([
            'dataset_id' => $dataset->id,
            'user_id' => Auth::id(),
            'missing_values_count' => $result['missing_handled'],
            'duplicate_rows_count' => $result['duplicates_removed'],
            'empty_rows_count' => $result['empty_removed'],
            'actions' => $result['actions'],
            'cleaned_file_path' => $cleanedRelPath,
        ]);

        if ($applyToDataset) {
            $oldPath = $dataset->file_path;
            $dataset->update([
                'file_path' => $cleanedRelPath,
                'file_size' => $cleanedSize,
                'row_count' => $result['final_rows'],
                'column_count' => count($result['headers']),
                'status' => 'active',
            ]);

            // Sinkronkan ulang metadata kolom di tabel dataset_columns agar akurat
            (new DatasetController())->syncColumnsForDataset($dataset);

            // Pertahankan file asli di datasets/, hanya hapus jika oldPath adalah file hasil cleaning sementara yang tidak direferensikan
            $isTempCleaned = str_starts_with($oldPath, 'datasets/cleaned/');
            $stillReferenced = CleaningReport::where('cleaned_file_path', $oldPath)->exists();
            if ($isTempCleaned && !$stillReferenced && Storage::exists($oldPath)) {
                Storage::delete($oldPath);
            }
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'clean_dataset',
            'description' => "Data cleaning '{$dataset->name}': {$result['initial_rows']} -> {$result['final_rows']} baris, missing {$result['missing_detected']} terdeteksi ({$result['missing_handled']} ditangani via {$strategy}), duplikat {$result['duplicates_removed']} dihapus.",
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('datasets.show', $dataset)
            ->with('success', "Cleaning selesai! Baris: {$result['initial_rows']} -> {$result['final_rows']} | Missing terdeteksi: {$result['missing_detected']}, ditangani: {$result['missing_handled']} (sisa: {$result['missing_remaining']}) | Duplikat dihapus: {$result['duplicates_removed']}.");
    }

    public function download(CleaningReport $cleaningReport)
    {
        $this->authorizeDataset($cleaningReport->dataset);

        if (!$cleaningReport->cleaned_file_path || !Storage::exists($cleaningReport->cleaned_file_path)) {
            return back()->with('error', 'File hasil cleaning tidak ditemukan.');
        }

        return Storage::download(
            $cleaningReport->cleaned_file_path,
            'cleaned_' . $cleaningReport->dataset->original_filename
        );
    }

    public function destroy(Request $request, CleaningReport $cleaningReport)
    {
        $dataset = $cleaningReport->dataset;
        $this->authorizeDataset($dataset);

        $filePath = $cleaningReport->cleaned_file_path;
        $cleaningReport->delete();

        if ($filePath && $dataset->file_path !== $filePath && Storage::exists($filePath)) {
            Storage::delete($filePath);
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'delete_cleaning_report',
            'description' => "Menghapus laporan cleaning pada dataset '{$dataset->name}'.",
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('datasets.show', $dataset)
            ->with('success', 'Riwayat laporan cleaning berhasil dihapus.');
    }

    private function authorizeDataset(Dataset $dataset): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($dataset->user_id !== Auth::id() && !$user?->isAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola dataset ini.');
        }
    }

    private function isMissing(string $value): bool
    {
        $lower = strtolower(trim($value));
        return $lower === '' || in_array($lower, ['na', 'n/a', 'null', 'nan'], true);
    }

    private function detectDelimiter(string $filePath): string
    {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return ',';
        }
        $firstLine = fgets($handle) ?: '';
        fclose($handle);

        return substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
    }

    private function readCsvAll(string $filePath): array
    {
        $delimiter = $this->detectDelimiter($filePath);
        $headers = [];
        $rows = [];

        if (($handle = fopen($filePath, 'r')) !== false) {
            $rawHeader = fgetcsv($handle, 0, $delimiter);
            if ($rawHeader !== false) {
                $rawHeader[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $rawHeader[0]);
                foreach ($rawHeader as $idx => $col) {
                    $clean = trim((string) $col);
                    $headers[] = $clean !== '' ? $clean : 'column_' . ($idx + 1);
                }

                $colCount = count($headers);
                while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                    $normalized = [];
                    for ($i = 0; $i < $colCount; $i++) {
                        $normalized[] = isset($row[$i]) ? trim((string) $row[$i]) : '';
                    }
                    $rows[] = $normalized;
                }
            }
            fclose($handle);
        }

        return [
            'delimiter' => $delimiter,
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    private function auditCsv(string $filePath): array
    {
        $parsed = $this->readCsvAll($filePath);
        $emptyRows = 0;
        $missingCells = 0;
        $seenHashes = [];
        $duplicateRows = 0;

        foreach ($parsed['rows'] as $row) {
            $nonEmptyCells = array_filter($row, fn ($cell) => !$this->isMissing($cell));
            if (count($nonEmptyCells) === 0) {
                $emptyRows++;
                continue;
            }

            foreach ($row as $cell) {
                if ($this->isMissing($cell)) {
                    $missingCells++;
                }
            }

            $hash = implode("\x1F", $row);
            if (isset($seenHashes[$hash])) {
                $duplicateRows++;
            } else {
                $seenHashes[$hash] = true;
            }
        }

        return [
            'total_rows' => count($parsed['rows']),
            'empty_rows' => $emptyRows,
            'duplicate_rows' => $duplicateRows,
            'missing_cells' => $missingCells,
        ];
    }

    private function processCleaning(string $filePath, bool $removeEmpty, bool $removeDuplicates, string $strategy): array
    {
        $parsed = $this->readCsvAll($filePath);
        $headers = $parsed['headers'];
        $colCount = count($headers);
        $rows = $parsed['rows'];
        $initialRows = count($rows);

        // Hitung total missing awal (Deteksi)
        $missingDetected = 0;
        foreach ($rows as $row) {
            foreach ($row as $cell) {
                if ($this->isMissing($cell)) {
                    $missingDetected++;
                }
            }
        }

        $emptyRemoved = 0;
        $duplicatesRemoved = 0;
        $missingHandled = 0;
        $rowsDroppedForMissing = 0;
        $actions = [];

        // 1. Penanganan baris kosong total
        $step1Rows = [];
        foreach ($rows as $row) {
            $isCompletelyEmpty = count(array_filter($row, fn ($c) => !$this->isMissing($c))) === 0;
            if ($isCompletelyEmpty && $removeEmpty) {
                $emptyRemoved++;
                continue;
            }
            $step1Rows[] = $row;
        }
        $actions[] = $removeEmpty
            ? "Deteksi & Hapus Baris Kosong: {$emptyRemoved} baris kosong total dihapus."
            : "Baris Kosong: tidak dihapus (dibiarkan).";

        // 2. Penanganan baris duplikat
        $step2Rows = [];
        $seen = [];
        foreach ($step1Rows as $row) {
            $hash = implode("\x1F", $row);
            if ($removeDuplicates && isset($seen[$hash])) {
                $duplicatesRemoved++;
                continue;
            }
            $seen[$hash] = true;
            $step2Rows[] = $row;
        }
        $actions[] = $removeDuplicates
            ? "Deteksi & Hapus Duplikat: {$duplicatesRemoved} baris duplikat identik dihapus."
            : "Duplikat: tidak dihapus (dibiarkan).";

        // 3. Hitung statistik per kolom untuk imputasi (Mean / Median / Modus)
        $fillValues = [];
        if (in_array($strategy, ['mean', 'median', 'mode'], true)) {
            for ($col = 0; $col < $colCount; $col++) {
                $valid = [];
                $numeric = [];
                foreach ($step2Rows as $row) {
                    $val = $row[$col];
                    if (!$this->isMissing($val)) {
                        $valid[] = $val;
                        $numCandidate = str_replace(',', '.', $val);
                        if (is_numeric($numCandidate)) {
                            $numeric[] = (float) $numCandidate;
                        }
                    }
                }

                $isNumericCol = count($valid) > 0 && (count($numeric) / count($valid)) >= 0.8;

                if (count($valid) === 0) {
                    $fillValues[$col] = '0';
                    continue;
                }

                if ($strategy === 'mean' && $isNumericCol) {
                    $fillValues[$col] = (string) round(array_sum($numeric) / count($numeric), 4);
                } elseif ($strategy === 'median' && $isNumericCol) {
                    sort($numeric);
                    $cnt = count($numeric);
                    $mid = intdiv($cnt, 2);
                    $median = ($cnt % 2 === 0)
                        ? ($numeric[$mid - 1] + $numeric[$mid]) / 2
                        : $numeric[$mid];
                    $fillValues[$col] = (string) round($median, 4);
                } else {
                    $freq = array_count_values($valid);
                    arsort($freq);
                    $fillValues[$col] = (string) array_key_first($freq);
                }
            }
        }

        // 4. Terapkan strategi missing value
        $finalRows = [];
        foreach ($step2Rows as $row) {
            $hasMissing = false;
            $rowMissingCount = 0;
            for ($col = 0; $col < $colCount; $col++) {
                if ($this->isMissing($row[$col])) {
                    $hasMissing = true;
                    $rowMissingCount++;
                }
            }

            if ($strategy === 'drop_rows' && $hasMissing) {
                $missingHandled += $rowMissingCount;
                $rowsDroppedForMissing++;
                continue;
            }

            if (in_array($strategy, ['mean', 'median', 'mode'], true) && $hasMissing) {
                for ($col = 0; $col < $colCount; $col++) {
                    if ($this->isMissing($row[$col])) {
                        $row[$col] = $fillValues[$col];
                        $missingHandled++;
                    }
                }
            }

            $finalRows[] = $row;
        }

        // Hitung sisa missing setelah cleaning
        $missingRemaining = 0;
        foreach ($finalRows as $row) {
            foreach ($row as $cell) {
                if ($this->isMissing($cell)) {
                    $missingRemaining++;
                }
            }
        }

        $finalRowsCount = count($finalRows);

        $strategyLabels = [
            'keep' => "Missing Values (Metode: Keep): {$missingDetected} sel terdeteksi, 0 ditangani, {$missingRemaining} tersisa.",
            'drop_rows' => "Missing Values (Metode: Drop Rows): {$missingDetected} sel terdeteksi, {$rowsDroppedForMissing} baris ({$missingHandled} sel) dihapus, {$missingRemaining} tersisa.",
            'mean' => "Missing Values (Metode: Imputasi Mean/Modus): {$missingDetected} sel terdeteksi, {$missingHandled} sel diisi otomatis, {$missingRemaining} tersisa.",
            'median' => "Missing Values (Metode: Imputasi Median/Modus): {$missingDetected} sel terdeteksi, {$missingHandled} sel diisi otomatis, {$missingRemaining} tersisa.",
            'mode' => "Missing Values (Metode: Imputasi Modus): {$missingDetected} sel terdeteksi, {$missingHandled} sel diisi otomatis, {$missingRemaining} tersisa.",
        ];
        $actions[] = $strategyLabels[$strategy];
        $actions[] = "Ringkasan Dimensi (Before -> After): {$initialRows} baris awal -> {$finalRowsCount} baris tersisa (selisih " . ($initialRows - $finalRowsCount) . " baris).";

        return [
            'delimiter' => $parsed['delimiter'],
            'headers' => $headers,
            'rows' => $finalRows,
            'initial_rows' => $initialRows,
            'final_rows' => $finalRowsCount,
            'empty_removed' => $emptyRemoved,
            'duplicates_removed' => $duplicatesRemoved,
            'missing_detected' => $missingDetected,
            'missing_handled' => $missingHandled,
            'missing_remaining' => $missingRemaining,
            'actions' => $actions,
        ];
    }
}