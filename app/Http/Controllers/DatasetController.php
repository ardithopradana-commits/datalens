<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Dataset;
use App\Models\DatasetColumn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DatasetController extends Controller
{
    public function index()
    {
        return redirect()->route('dashboard');
    }

    public function create()
    {
        return view('datasets.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ], [
            'name.required' => 'Nama dataset wajib diisi.',
            'name.max' => 'Nama dataset maksimal 150 karakter.',
            'csv_file.required' => 'Pilih file CSV terlebih dahulu.',
            'csv_file.mimes' => 'File harus berformat .csv.',
            'csv_file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $file = $request->file('csv_file');
        $originalFilename = $file->getClientOriginalName();
        $fileSize = $file->getSize();
        $filePath = $file->store('datasets');

        $parsed = $this->inspectCsv(Storage::path($filePath), 1);

        if ($parsed['columnCount'] === 0 || $parsed['rowCount'] === 0) {
            Storage::delete($filePath);

            return back()
                ->withInput()
                ->withErrors(['csv_file' => 'File CSV kosong atau tidak memiliki baris data yang valid.']);
        }

        try {
            $dataset = DB::transaction(function () use ($validated, $originalFilename, $filePath, $fileSize, $parsed, $request) {
                $dataset = Dataset::create([
                    'user_id' => Auth::id(),
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? null,
                    'original_filename' => $originalFilename,
                    'file_path' => $filePath,
                    'file_size' => $fileSize,
                    'row_count' => $parsed['rowCount'],
                    'column_count' => $parsed['columnCount'],
                    'status' => 'active',
                ]);

                $this->syncDatasetColumns($dataset, $parsed['columnStats']);

                ActivityLog::create([
                    'user_id' => Auth::id(),
                    'action' => 'upload_dataset',
                    'description' => "Mengunggah dataset '{$dataset->name}' ({$parsed['rowCount']} baris x {$parsed['columnCount']} kolom, Quality Score: {$parsed['quality']['overall']}%).",
                    'ip_address' => $request->ip(),
                ]);

                return $dataset;
            });
        } catch (Throwable $e) {
            Storage::delete($filePath);
            throw $e;
        }

        return redirect()
            ->route('datasets.show', $dataset)
            ->with('success', "Dataset '{$dataset->name}' berhasil diunggah ({$parsed['rowCount']} baris x {$parsed['columnCount']} kolom).");
    }

    public function show(Dataset $dataset)
    {
        $this->authorizeDataset($dataset);

        $fullPath = Storage::path($dataset->file_path);
        $parsed = file_exists($fullPath)
            ? $this->inspectCsv($fullPath, 5)
            : [
                'headers' => [],
                'previewRows' => [],
                'columnStats' => [],
                'rowCount' => 0,
                'columnCount' => 0,
                'quality' => [
                    'overall' => 0,
                    'completeness' => 0,
                    'uniqueness' => 0,
                    'validity' => 0,
                    'duplicateRows' => 0,
                    'totalMissing' => 0,
                    'grade' => 'N/A',
                ],
            ];

        return view('datasets.show', [
            'dataset' => $dataset,
            'headers' => $parsed['headers'],
            'previewRows' => $parsed['previewRows'],
            'columnStats' => $parsed['columnStats'],
            'quality' => $parsed['quality'],
        ]);
    }

    public function edit(Dataset $dataset)
    {
        $this->authorizeDataset($dataset);

        return view('datasets.edit', compact('dataset'));
    }

    public function update(Request $request, Dataset $dataset)
    {
        $this->authorizeDataset($dataset);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:active,processing,failed'],
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:10240'],
        ], [
            'name.required' => 'Nama dataset wajib diisi.',
            'name.max' => 'Nama dataset maksimal 150 karakter.',
            'csv_file.mimes' => 'File pengganti harus berformat .csv.',
            'csv_file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $updateData = [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
        ];

        $oldFilePath = null;
        $newFilePath = null;
        $parsed = null;

        if ($request->hasFile('csv_file')) {
            $file = $request->file('csv_file');
            $newFilePath = $file->store('datasets');
            $parsed = $this->inspectCsv(Storage::path($newFilePath), 1);

            if ($parsed['columnCount'] === 0 || $parsed['rowCount'] === 0) {
                Storage::delete($newFilePath);

                return back()
                    ->withInput()
                    ->withErrors(['csv_file' => 'File CSV pengganti kosong atau tidak valid.']);
            }

            $oldFilePath = $dataset->file_path;
            $updateData['original_filename'] = $file->getClientOriginalName();
            $updateData['file_path'] = $newFilePath;
            $updateData['file_size'] = $file->getSize();
            $updateData['row_count'] = $parsed['rowCount'];
            $updateData['column_count'] = $parsed['columnCount'];
        }

        try {
            DB::transaction(function () use ($dataset, $updateData, $parsed, $request) {
                $dataset->update($updateData);

                if ($parsed !== null) {
                    $this->syncDatasetColumns($dataset, $parsed['columnStats']);
                }

                ActivityLog::create([
                    'user_id' => Auth::id(),
                    'action' => 'update_dataset',
                    'description' => "Memperbarui informasi dataset '{$dataset->name}'.",
                    'ip_address' => $request->ip(),
                ]);
            });

            if ($oldFilePath && Storage::exists($oldFilePath)) {
                Storage::delete($oldFilePath);
            }
        } catch (Throwable $e) {
            if ($newFilePath && Storage::exists($newFilePath)) {
                Storage::delete($newFilePath);
            }
            throw $e;
        }

        return redirect()
            ->route('datasets.show', $dataset)
            ->with('success', "Dataset '{$dataset->name}' berhasil diperbarui.");
    }
    public function destroy(Request $request, Dataset $dataset)
    {
        $this->authorizeDataset($dataset);

        $datasetName = $dataset->name;
        $filesToDelete = array_filter([$dataset->file_path]);

        foreach ($dataset->cleaningReports as $cleanReport) {
            if (!empty($cleanReport->cleaned_file_path)) {
                $filesToDelete[] = $cleanReport->cleaned_file_path;
            }
        }

        foreach ($dataset->analyses()->with('reports')->get() as $analysis) {
            foreach ($analysis->reports as $pdfReport) {
                if (!empty($pdfReport->file_path)) {
                    $filesToDelete[] = $pdfReport->file_path;
                }
            }
        }

        DB::transaction(function () use ($dataset) {
            foreach ($dataset->analyses as $analysis) {
                $analysis->reports()->delete();
                $analysis->visualizations()->delete();
                $analysis->metrics()->delete();
                $analysis->delete();
            }

            $dataset->cleaningReports()->delete();
            $dataset->columns()->delete();
            $dataset->delete();
        });

        foreach (array_unique($filesToDelete) as $path) {
            if (Storage::exists($path)) {
                Storage::delete($path);
            }
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'delete_dataset',
            'description' => "Menghapus dataset '{$datasetName}' beserta seluruh riwayat analisis, laporan PDF, dan file terkait.",
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('dashboard')
            ->with('success', "Dataset '{$datasetName}' beserta seluruh riwayat dan file fisiknya berhasil dihapus.");
    }

    public function syncColumnsForDataset(Dataset $dataset): void
    {
        $fullPath = Storage::path($dataset->file_path);
        if (!file_exists($fullPath)) {
            return;
        }

        $parsed = $this->inspectCsv($fullPath, 1);
        $this->syncDatasetColumns($dataset, $parsed['columnStats']);
    }

    private function syncDatasetColumns(Dataset $dataset, array $columnStats): void
    {
        DatasetColumn::where('dataset_id', $dataset->id)->delete();

        foreach ($columnStats as $index => $col) {
            DatasetColumn::create([
                'dataset_id' => $dataset->id,
                'column_name' => mb_substr((string) $col['name'], 0, 150),
                'data_type' => mb_substr((string) $col['type'], 0, 30),
                'ordinal_position' => $index + 1,
                'missing_count' => (int) ($col['missing'] ?? 0),
                'unique_count' => (int) ($col['unique'] ?? 0),
            ]);
        }
    }

    private function authorizeDataset(Dataset $dataset): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($dataset->user_id !== Auth::id() && !$user?->isAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola dataset ini.');
        }
    }

    private function inspectCsv(string $filePath, int $previewLimit = 5): array
    {
        $delimiter = $this->detectDelimiter($filePath);
        $headers = [];
        $previewRows = [];
        $columnValues = [];
        $rowHashes = [];
        $rowCount = 0;

        if (($handle = fopen($filePath, 'r')) !== false) {
            $rawHeader = fgetcsv($handle, 0, $delimiter, '"', '');
            if ($rawHeader !== false) {
                $rawHeader[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $rawHeader[0]);

                foreach ($rawHeader as $idx => $colName) {
                    $cleanName = trim((string) $colName);
                    $headers[] = $cleanName !== '' ? $cleanName : 'column_' . ($idx + 1);
                    $columnValues[$idx] = [];
                }

                $colCount = count($headers);

                while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                    if (count($row) === 1 && ($row[0] === null || trim((string) $row[0]) === '')) {
                        continue;
                    }

                    $normalizedRow = [];
                    for ($i = 0; $i < $colCount; $i++) {
                        $val = isset($row[$i]) ? trim((string) $row[$i]) : '';
                        $normalizedRow[] = $val;
                        $columnValues[$i][] = $val;
                    }

                    $rowHashes[] = md5(implode('|', $normalizedRow));

                    if ($rowCount < $previewLimit) {
                        $previewRows[] = $normalizedRow;
                    }

                    $rowCount++;
                }
            }

            fclose($handle);
        }

        $columnStats = [];
        $totalMissing = 0;
        $totalTypeConsistentCells = 0;
        $totalValidCells = 0;

        foreach ($headers as $idx => $name) {
            $values = $columnValues[$idx] ?? [];
            $validValues = [];
            $missingCount = 0;
            $numericValues = [];

            foreach ($values as $v) {
                $lower = strtolower($v);
                if ($v === '' || $lower === 'na' || $lower === 'n/a' || $lower === 'null' || $lower === 'nan') {
                    $missingCount++;
                } else {
                    $validValues[] = $v;
                    $numCandidate = str_replace(',', '.', $v);
                    if (is_numeric($numCandidate)) {
                        $numericValues[] = (float) $numCandidate;
                    }
                }
            }

            $validCount = count($validValues);
            $uniqueCount = count(array_unique($validValues));
            $numCount = count($numericValues);
            $isNumeric = $validCount > 0 && ($numCount / $validCount) >= 0.8;

            $totalMissing += $missingCount;
            $totalValidCells += $validCount;
            $totalTypeConsistentCells += $isNumeric ? $numCount : $validCount;

            $columnStats[] = [
                'name' => $name,
                'type' => $isNumeric ? 'Numeric' : 'Categorical',
                'valid' => $validCount,
                'missing' => $missingCount,
                'missing_pct' => $rowCount > 0 ? round(($missingCount / $rowCount) * 100, 1) : 0,
                'unique' => $uniqueCount,
                'summary' => ($isNumeric && $numCount > 0)
                    ? 'Min: ' . round(min($numericValues), 2) . ' | Mean: ' . round(array_sum($numericValues) / $numCount, 2) . ' | Max: ' . round(max($numericValues), 2)
                    : $uniqueCount . ' kategori unik',
            ];
        }

        $colCount = count($headers);
        $totalCells = $rowCount * $colCount;
        $duplicateRows = $rowCount > 0 ? ($rowCount - count(array_unique($rowHashes))) : 0;

        $completeness = $totalCells > 0 ? round((1 - ($totalMissing / $totalCells)) * 100, 1) : 0;
        $uniqueness = $rowCount > 0 ? round((1 - ($duplicateRows / $rowCount)) * 100, 1) : 0;
        $validity = $totalValidCells > 0 ? round(($totalTypeConsistentCells / $totalValidCells) * 100, 1) : 0;
        $overallScore = round((0.4 * $completeness) + (0.3 * $uniqueness) + (0.3 * $validity), 1);

        $grade = match (true) {
            $overallScore >= 90 => 'Sangat Baik (Ready)',
            $overallScore >= 75 => 'Baik (Perlu Sedikit Cleaning)',
            $overallScore >= 50 => 'Cukup (Wajib Cleaning)',
            default => 'Rendah (Banyak Anomali)',
        };

        return [
            'headers' => $headers,
            'previewRows' => $previewRows,
            'columnStats' => $columnStats,
            'rowCount' => $rowCount,
            'columnCount' => $colCount,
            'quality' => [
                'overall' => $overallScore,
                'completeness' => $completeness,
                'uniqueness' => $uniqueness,
                'validity' => $validity,
                'duplicateRows' => $duplicateRows,
                'totalMissing' => $totalMissing,
                'grade' => $grade,
            ],
        ];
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
}