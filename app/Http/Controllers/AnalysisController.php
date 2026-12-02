<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Analysis;
use App\Models\AnalysisMetric;
use App\Models\Dataset;
use App\Models\Visualization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AnalysisController extends Controller
{
    public function create(Dataset $dataset)
    {
        $this->authorizeOwner($dataset);

        [$headers, $rows] = $this->readCsvRows($dataset);
        $columnsMeta = $this->detectColumnsMeta($headers, $rows);

        return view('analyses.create', [
            'dataset' => $dataset,
            'headers' => $headers,
            'columnsMeta' => $columnsMeta,
            'totalRows' => count($rows),
        ]);
    }

    public function store(Request $request, Dataset $dataset)
    {
        $this->authorizeOwner($dataset);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'analysis_type' => ['required', Rule::in(['descriptive', 'bivariate', 'correlation'])],
            'chart_type' => ['required', Rule::in(['histogram', 'bar', 'pie', 'scatter', 'line', 'heatmap'])],
            'x_column' => ['nullable', 'string', 'max:150'],
            'y_column' => ['nullable', 'string', 'max:150'],
            'aggregation' => ['nullable', Rule::in(['none', 'avg', 'sum', 'max', 'min'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        [$headers, $rows] = $this->readCsvRows($dataset);
        if (empty($headers) or empty($rows)) {
            return back()->withInput()->with('error', 'Dataset kosong atau tidak dapat dibaca.');
        }

        $columnsMeta = $this->detectColumnsMeta($headers, $rows);
        $colTypes = collect($columnsMeta)->pluck('type', 'name')->toArray();

        $mode = $validated['analysis_type'];
        $chartType = $validated['chart_type'];
        $xColumn = $validated['x_column'] ?? null;
        $yColumn = $validated['y_column'] ?? null;
        $aggregation = $validated['aggregation'] ?? 'none';

        if ($mode === 'correlation') {
            $computed = $this->computeCorrelationMatrix($headers, $rows, $colTypes);
            if ($computed === null) {
                return back()->withInput()->with('error', 'Minimal diperlukan 2 kolom numerik valid untuk menghitung Correlation Matrix.');
            }
            $xColumn = 'ALL_NUMERIC';
            $yColumn = null;
            $aggregation = 'none';
            $chartType = 'heatmap';
        } elseif ($mode === 'descriptive') {
            if (!$xColumn or !in_array($xColumn, $headers, true)) {
                return back()->withInput()->with('error', 'Silakan pilih Variabel Utama (X) yang valid.');
            }
            $computed = $this->computeDescriptive($xColumn, $chartType, $rows, $colTypes[$xColumn] ?? 'categorical');
            $yColumn = null;
            $aggregation = 'none';
        } else {
            if (!$xColumn or !in_array($xColumn, $headers, true)) {
                return back()->withInput()->with('error', 'Silakan pilih Variabel X yang valid.');
            }
            if (!$yColumn or !in_array($yColumn, $headers, true)) {
                return back()->withInput()->with('error', 'Silakan pilih Variabel Target (Y - Numerik) untuk Bivariate Analysis.');
            }
            if (($colTypes[$yColumn] ?? 'categorical') !== 'numeric') {
                return back()->withInput()->with('error', 'Variabel Target (Y) harus bertipe Numerik.');
            }
            $computed = $this->computeBivariate($xColumn, $yColumn, $chartType, $aggregation, $rows, $colTypes);
            if ($computed === null) {
                return back()->withInput()->with('error', 'Data pasangan variabel X dan Y tidak mencukupi untuk dianalisis.');
            }
        }

        $analysis = DB::transaction(function () use ($dataset, $validated, $mode, $chartType, $xColumn, $yColumn, $aggregation, $computed) {
            $analysis = Analysis::create([
                'dataset_id' => $dataset->id,
                'user_id' => Auth::id(),
                'analysis_type' => $mode,
                'status' => 'completed',
                'parameters' => [
                    'title' => $validated['title'],
                    'x_column' => $xColumn,
                    'y_column' => $yColumn ?? 'Univariat (Distribusi)',
                    'aggregation' => $aggregation,
                    'notes' => $validated['notes'] ?? '',
                ],
                'executed_at' => now(),
            ]);

            Visualization::create([
                'analysis_id' => $analysis->id,
                'chart_type' => $chartType,
                'x_column' => $xColumn,
                'y_column' => $yColumn,
                'aggregation' => $aggregation,
                'title' => $validated['title'],
                'chart_config' => $computed['chart_config'],
            ]);

            foreach ($computed['metrics'] as $m) {
                AnalysisMetric::create([
                    'analysis_id' => $analysis->id,
                    'column_name' => $m['column_name'],
                    'metric_name' => $m['metric_name'],
                    'value_numeric' => $m['value_numeric'] ?? null,
                    'value_text' => $m['value_text'] ?? null,
                ]);
            }

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'create_analysis',
                'description' => 'Menjalankan analisis [' . $mode . '] "' . $validated['title'] . '" pada dataset "' . $dataset->name . '".',
            ]);

            return $analysis;
        });

        return redirect()->route('analyses.show', $analysis)->with('success', 'Analisis statistik & visualisasi berhasil dijalankan.');
    }

    public function show(Analysis $analysis)
    {
        $this->authorizeOwner($analysis->dataset);

        $analysis->load(['dataset', 'visualizations', 'metrics', 'reports']);
        $visualization = $analysis->visualizations->first();

        $peerAnalyses = Analysis::where('dataset_id', $analysis->dataset_id)
            ->where('id', '!=', $analysis->id)
            ->latest()
            ->get();

        return view('analyses.show', [
            'analysis' => $analysis,
            'dataset' => $analysis->dataset,
            'visualization' => $visualization,
            'peerAnalyses' => $peerAnalyses,
        ]);
    }

    public function compare(Request $request)
    {
        $validated = $request->validate([
            'base' => ['required', 'integer', 'exists:analyses,id'],
            'target' => ['required', 'integer', 'exists:analyses,id'],
        ]);

        $baseAnalysis = Analysis::with(['dataset', 'visualizations', 'metrics'])
            ->whereHas('dataset', fn ($q) => $q->where('user_id', Auth::id()))
            ->findOrFail($validated['base']);

        $targetAnalysis = Analysis::with(['dataset', 'visualizations', 'metrics'])
            ->whereHas('dataset', fn ($q) => $q->where('user_id', Auth::id()))
            ->findOrFail($validated['target']);

        if ($baseAnalysis->dataset_id !== $targetAnalysis->dataset_id) {
            return back()->with('error', 'Analisis yang dibandingkan harus berasal dari dataset yang sama.');
        }

        return view('analyses.compare', [
            'baseAnalysis' => $baseAnalysis,
            'targetAnalysis' => $targetAnalysis,
            'dataset' => $baseAnalysis->dataset,
        ]);
    }

public function edit(Analysis $analysis)
    {
        $this->authorizeOwner($analysis->dataset);

        return view('analyses.edit', [
            'analysis' => $analysis,
            'dataset' => $analysis->dataset,
        ]);
    }

    public function update(Request $request, Analysis $analysis)
    {
        $this->authorizeOwner($analysis->dataset);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $params = $analysis->parameters ?? [];
        $params['title'] = $validated['title'];
        $params['notes'] = $validated['notes'] ?? '';

        $analysis->update(['parameters' => $params]);
        $analysis->visualizations()->update(['title' => $validated['title']]);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'update_analysis',
            'description' => 'Memperbarui judul/catatan analisis "' . $validated['title'] . '".',
        ]);

        return redirect()->route('analyses.show', $analysis)->with('success', 'Judul dan catatan interpretasi berhasil diperbarui.');
    }

    public function destroy(Analysis $analysis)
    {
        $this->authorizeOwner($analysis->dataset);

        $dataset = $analysis->dataset;
        $title = $analysis->parameters['title'] ?? 'Analisis #' . $analysis->id;

        foreach ($analysis->reports as $rep) {
            if ($rep->file_path and Storage::disk('local')->exists($rep->file_path)) {
                Storage::disk('local')->delete($rep->file_path);
            }
        }

        $analysis->delete();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'delete_analysis',
            'description' => 'Menghapus hasil analisis "' . $title . '" dari dataset "' . $dataset->name . '".',
        ]);

        return redirect()->route('datasets.show', $dataset)->with('success', 'Hasil analisis berhasil dihapus.');
    }

    private function authorizeOwner(Dataset $dataset): void
    {
        if ($dataset->user_id !== Auth::id() and Auth::user()?->role !== 'admin') {
            abort(403, 'Anda tidak memiliki akses ke dataset ini.');
        }
    }

    private function readCsvRows(Dataset $dataset): array
    {
        $path = Storage::disk('local')->path($dataset->file_path);
        if (!file_exists($path)) {
            return [[], []];
        }

        $handle = fopen($path, 'r');
        if (!$handle) {
            return [[], []];
        }

        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = (substr_count((string) $firstLine, ';') > substr_count((string) $firstLine, ',')) ? ';' : ',';

        $headers = [];
        $rows = [];
        $rowIndex = 0;

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($rowIndex === 0) {
                $headers = array_map(fn ($h) => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $h)), $data);
            } else {
                if (count($data) === 1 and trim((string) $data[0]) === '') {
                    continue;
                }
                $assoc = [];
                foreach ($headers as $i => $colName) {
                    $key = $colName !== '' ? $colName : 'Column_' . ($i + 1);
                    $assoc[$key] = isset($data[$i]) ? trim((string) $data[$i]) : '';
                }
                $rows[] = $assoc;
            }
            $rowIndex++;
        }

        fclose($handle);

        return [$headers, $rows];
    }

    private function detectColumnsMeta(array $headers, array $rows): array
    {
        $meta = [];
        foreach ($headers as $col) {
            $nonEmpty = 0;
            $numericCount = 0;

            foreach ($rows as $r) {
                $val = $r[$col] ?? '';
                if (in_array(strtoupper($val), ['', 'NA', 'NULL'], true)) {
                    continue;
                }
                $nonEmpty++;
                if (is_numeric($val)) {
                    $numericCount++;
                }
            }

            $isNumeric = $nonEmpty > 0 and ($numericCount / $nonEmpty) >= 0.8;
            $meta[] = [
                'name' => $col,
                'type' => $isNumeric ? 'numeric' : 'categorical',
            ];
        }

        return $meta;
    }

    private function computeDescriptive(string $col, string $chartType, array $rows, string $type): array
    {
        if ($type === 'numeric') {
            $values = [];
            foreach ($rows as $idx => $r) {
                $raw = $r[$col] ?? '';
                if ($raw !== '' and is_numeric($raw)) {
                    $values[] = ['row' => $idx + 2, 'val' => (float) $raw];
                }
            }

            $nums = array_column($values, 'val');
            $n = count($nums);
            if ($n === 0) {
                return [
                    'chart_config' => [
                        'render_type' => 'bar',
                        'title' => 'Distribusi ' . $col,
                        'labels' => ['Tidak ada data'],
                        'values' => [0],
                        'dataset_label' => $col,
                    ],
                    'metrics' => [],
                ];
            }

            sort($nums);
            $mean = array_sum($nums) / $n;
            $median = $this->percentile($nums, 50);
            $q1 = $this->percentile($nums, 25);
            $q3 = $this->percentile($nums, 75);
            $iqr = $q3 - $q1;
            $lowerFence = $q1 - (1.5 * $iqr);
            $upperFence = $q3 + (1.5 * $iqr);

            $variance = $n > 1
                ? array_sum(array_map(fn ($v) => pow($v - $mean, 2), $nums)) / ($n - 1)
                : 0.0;
            $stdDev = sqrt($variance);

            $freqMap = [];
            foreach ($nums as $v) {
                $k = (string) round($v, 4);
                $freqMap[$k] = ($freqMap[$k] ?? 0) + 1;
            }
            arsort($freqMap);
            $modeKey = array_key_first($freqMap);
            $modeVal = (float) $modeKey;

            $outliers = [];
            foreach ($values as $item) {
                if ($item['val'] < $lowerFence or $item['val'] > $upperFence) {
                    $outliers[] = ['row' => $item['row'], 'value' => round($item['val'], 4)];
                }
            }

            $bins = max(5, min(20, (int) ceil(1 + 3.322 * log10(max(2, $n)))));
            $min = $nums[0];
            $max = $nums[$n - 1];
            $width = ($max - $min) > 0 ? ($max - $min) / $bins : 1.0;

            $labels = [];
            $counts = array_fill(0, $bins, 0);
            for ($b = 0; $b < $bins; $b++) {
                $low = $min + ($b * $width);
                $high = ($b === $bins - 1) ? $max : ($min + (($b + 1) * $width));
                $labels[] = round($low, 1) . ' - ' . round($high, 1);
            }
            foreach ($nums as $v) {
                $idxBin = ($max - $min) > 0 ? (int) floor(($v - $min) / $width) : 0;
                $idxBin = max(0, min($bins - 1, $idxBin));
                $counts[$idxBin]++;
            }

            $renderType = in_array($chartType, ['histogram', 'bar'], true) ? $chartType : 'histogram';

            return [
                'chart_config' => [
                    'render_type' => $renderType,
                    'title' => 'Distribusi ' . $col,
                    'labels' => $labels,
                    'values' => $counts,
                    'dataset_label' => 'Frekuensi (' . $col . ')',
                    'boxplot_stats' => [
                        'min' => round($min, 4),
                        'q1' => round($q1, 4),
                        'median' => round($median, 4),
                        'q3' => round($q3, 4),
                        'max' => round($max, 4),
                    ],
                    'outlier_info' => [
                        'iqr' => round($iqr, 4),
                        'lower_fence' => round($lowerFence, 4),
                        'upper_fence' => round($upperFence, 4),
                        'count' => count($outliers),
                        'samples' => array_slice($outliers, 0, 12),
                    ],
                ],
                'metrics' => [
                    ['column_name' => $col, 'metric_name' => 'count', 'value_numeric' => $n, 'value_text' => $n . ' nilai numerik valid'],
                    ['column_name' => $col, 'metric_name' => 'mean', 'value_numeric' => $mean, 'value_text' => 'Rata-rata aritmatika'],
                    ['column_name' => $col, 'metric_name' => 'median', 'value_numeric' => $median, 'value_text' => 'Nilai tengah (Persentil ke-50)'],
                    ['column_name' => $col, 'metric_name' => 'mode', 'value_numeric' => $modeVal, 'value_text' => 'Frekuensi tertinggi (' . $freqMap[$modeKey] . 'x)'],
                    ['column_name' => $col, 'metric_name' => 'std_dev', 'value_numeric' => $stdDev, 'value_text' => 'Simpangan baku sampel'],
                    ['column_name' => $col, 'metric_name' => 'variance', 'value_numeric' => $variance, 'value_text' => 'Variansi sampel'],
                    ['column_name' => $col, 'metric_name' => 'iqr', 'value_numeric' => $iqr, 'value_text' => 'Q3 - Q1'],
                    ['column_name' => $col, 'metric_name' => 'outliers_count', 'value_numeric' => count($outliers), 'value_text' => 'Di luar pagar 1.5*IQR'],
                ],
            ];
        }

        $counts = [];
        $valid = 0;
        foreach ($rows as $r) {
            $val = $r[$col] ?? '';
            if (in_array(strtoupper($val), ['', 'NA', 'NULL'], true)) {
                continue;
            }
            $valid++;
            $counts[$val] = ($counts[$val] ?? 0) + 1;
        }
        arsort($counts);
        $top = array_slice($counts, 0, 15, true);
        $renderType = in_array($chartType, ['bar', 'pie'], true) ? $chartType : 'bar';

        $metrics = [
            ['column_name' => $col, 'metric_name' => 'valid_count', 'value_numeric' => $valid, 'value_text' => $valid . ' baris valid'],
            ['column_name' => $col, 'metric_name' => 'unique_categories', 'value_numeric' => count($counts), 'value_text' => count($counts) . ' kategori unik'],
        ];
        if (!empty($top)) {
            $topKey = array_key_first($top);
            $metrics[] = [
                'column_name' => $col,
                'metric_name' => 'top_category',
                'value_numeric' => $top[$topKey],
                'value_text' => $topKey . ' (' . round(($top[$topKey] / max(1, $valid)) * 100, 2) . '%)',
            ];
        }

        return [
            'chart_config' => [
                'render_type' => $renderType,
                'title' => 'Frekuensi Kategori ' . $col,
                'labels' => array_keys($top),
                'values' => array_values($top),
                'dataset_label' => 'Jumlah Baris (' . $col . ')',
            ],
            'metrics' => $metrics,
        ];
    }

    private function computeBivariate(string $xCol, string $yCol, string $chartType, string $agg, array $rows, array $colTypes): ?array
    {
        $xType = $colTypes[$xCol] ?? 'categorical';

        if ($xType === 'numeric' and $chartType === 'scatter') {
            $pairs = [];
            foreach ($rows as $r) {
                $vx = $r[$xCol] ?? '';
                $vy = $r[$yCol] ?? '';
                if (is_numeric($vx) and is_numeric($vy)) {
                    $pairs[] = ['x' => (float) $vx, 'y' => (float) $vy];
                }
            }

            $n = count($pairs);
            if ($n < 2) {
                return null;
            }

            $xs = array_column($pairs, 'x');
            $ys = array_column($pairs, 'y');
            $pearson = $this->pearsonCorrelation($xs, $ys);
            $spearman = $this->spearmanCorrelation($xs, $ys);

            $meanX = array_sum($xs) / $n;
            $meanY = array_sum($ys) / $n;
            $num = 0.0;
            $denX = 0.0;
            for ($i = 0; $i < $n; $i++) {
                $dx = $xs[$i] - $meanX;
                $dy = $ys[$i] - $meanY;
                $num += $dx * $dy;
                $denX += $dx * $dx;
            }
            $slope = $denX > 0 ? $num / $denX : 0.0;
            $intercept = $meanY - ($slope * $meanX);
            $r2 = pow($pearson, 2);

            $minX = min($xs);
            $maxX = max($xs);
            $regLine = [
                ['x' => $minX, 'y' => round($intercept + ($slope * $minX), 4)],
                ['x' => $maxX, 'y' => round($intercept + ($slope * $maxX), 4)],
            ];

            $sampledPairs = $n > 400
                ? array_slice($pairs, 0, 400)
                : $pairs;

            $absR = abs($pearson);
            $interp = $absR >= 0.7 ? 'Kuat' : ($absR >= 0.4 ? 'Sedang' : ($absR >= 0.2 ? 'Lemah' : 'Sangat Lemah / Tidak Berkorelasi'));

            return [
                'chart_config' => [
                    'render_type' => 'scatter',
                    'title' => $xCol . ' vs ' . $yCol,
                    'x_label' => $xCol,
                    'y_label' => $yCol,
                    'scatter_points' => $sampledPairs,
                    'regression_line' => $regLine,
                    'bivariate_summary' => [
                        'n' => $n,
                        'pearson_r' => round($pearson, 4),
                        'spearman_rho' => round($spearman, 4),
                        'r_squared' => round($r2, 4),
                        'equation' => 'y_hat = ' . round($intercept, 3) . ' + (' . round($slope, 4) . ')x',
                        'interpretation' => $interp,
                    ],
                ],
                'metrics' => [
                    ['column_name' => $xCol . ' vs ' . $yCol, 'metric_name' => 'paired_observations', 'value_numeric' => $n, 'value_text' => $n . ' pasangan valid'],
                    ['column_name' => $xCol . ' vs ' . $yCol, 'metric_name' => 'pearson_r', 'value_numeric' => $pearson, 'value_text' => round($pearson, 4) . ' (' . $interp . ')'],
                    ['column_name' => $xCol . ' vs ' . $yCol, 'metric_name' => 'spearman_rho', 'value_numeric' => $spearman, 'value_text' => (string) round($spearman, 4)],
                    ['column_name' => $xCol . ' vs ' . $yCol, 'metric_name' => 'linear_regression', 'value_numeric' => $r2, 'value_text' => 'y_hat = ' . round($intercept, 3) . ' + (' . round($slope, 4) . ')x | R2 = ' . round($r2, 4)],
                ],
            ];
        }

        $groups = [];
        foreach ($rows as $r) {
            $k = trim((string) ($r[$xCol] ?? ''));
            $vy = $r[$yCol] ?? '';
            if ($k === '' or !is_numeric($vy)) {
                continue;
            }
            $groups[$k][] = (float) $vy;
        }

        if (empty($groups)) {
            return null;
        }

        $method = in_array($agg, ['avg', 'sum', 'max', 'min'], true) ? $agg : 'avg';
        $aggregated = [];
        foreach ($groups as $k => $vals) {
            $aggregated[$k] = match ($method) {
                'sum' => array_sum($vals),
                'max' => max($vals),
                'min' => min($vals),
                default => array_sum($vals) / count($vals),
            };
        }
        arsort($aggregated);
        $top = array_slice($aggregated, 0, 15, true);
        $renderType = in_array($chartType, ['bar', 'line', 'pie'], true) ? $chartType : 'bar';

        $metrics = [];
        foreach ($top as $k => $val) {
            $metrics[] = [
                'column_name' => $xCol . ' -> ' . $yCol,
                'metric_name' => strtoupper($method) . ' (' . $k . ')',
                'value_numeric' => $val,
                'value_text' => 'Kelompok ' . $k,
            ];
        }

        return [
            'chart_config' => [
                'render_type' => $renderType,
                'title' => strtoupper($method) . ' ' . $yCol . ' berdasarkan ' . $xCol,
                'labels' => array_keys($top),
                'values' => array_map(fn ($v) => round((float) $v, 4), array_values($top)),
                'dataset_label' => strtoupper($method) . ' (' . $yCol . ')',
            ],
            'metrics' => $metrics,
        ];
    }

    private function computeCorrelationMatrix(array $headers, array $rows, array $colTypes): ?array
    {
        $numericCols = [];
        foreach ($headers as $col) {
            if (($colTypes[$col] ?? 'categorical') === 'numeric') {
                $numericCols[] = $col;
            }
        }

        if (count($numericCols) < 2) {
            return null;
        }

        $series = [];
        foreach ($numericCols as $col) {
            $vals = [];
            foreach ($rows as $r) {
                $v = $r[$col] ?? '';
                $vals[] = is_numeric($v) ? (float) $v : null;
            }
            $series[$col] = $vals;
        }

        $matrix = [];
        $metrics = [];

        foreach ($numericCols as $c1) {
            foreach ($numericCols as $c2) {
                if ($c1 === $c2) {
                    $matrix[$c1][$c2] = 1.0;
                    continue;
                }
                $px = [];
                $py = [];
                $countRows = count($rows);
                for ($i = 0; $i < $countRows; $i++) {
                    if ($series[$c1][$i] !== null and $series[$c2][$i] !== null) {
                        $px[] = $series[$c1][$i];
                        $py[] = $series[$c2][$i];
                    }
                }
                $rVal = count($px) >= 2 ? $this->pearsonCorrelation($px, $py) : 0.0;
                $matrix[$c1][$c2] = round($rVal, 4);

                if (strcmp($c1, $c2) < 0) {
                    $metrics[] = [
                        'column_name' => $c1 . ' & ' . $c2,
                        'metric_name' => 'pearson_r',
                        'value_numeric' => $rVal,
                        'value_text' => 'Korelasi linear pasangan variabel numerik',
                    ];
                }
            }
        }

        return [
            'chart_config' => [
                'render_type' => 'heatmap',
                'title' => 'Matriks Korelasi Pearson (Variabel Numerik)',
                'matrix_columns' => $numericCols,
                'matrix_values' => $matrix,
            ],
            'metrics' => $metrics,
        ];
    }

    private function pearsonCorrelation(array $x, array $y): float
    {
        $n = min(count($x), count($y));
        if ($n < 2) {
            return 0.0;
        }

        $meanX = array_sum($x) / $n;
        $meanY = array_sum($y) / $n;

        $num = 0.0;
        $sumSqX = 0.0;
        $sumSqY = 0.0;

        for ($i = 0; $i < $n; $i++) {
            $dx = $x[$i] - $meanX;
            $dy = $y[$i] - $meanY;
            $num += $dx * $dy;
            $sumSqX += $dx * $dx;
            $sumSqY += $dy * $dy;
        }

        $den = sqrt($sumSqX * $sumSqY);
        return $den > 0 ? max(-1.0, min(1.0, $num / $den)) : 0.0;
    }

    private function spearmanCorrelation(array $x, array $y): float
    {
        $n = min(count($x), count($y));
        if ($n < 2) {
            return 0.0;
        }

        return $this->pearsonCorrelation($this->computeRanks($x), $this->computeRanks($y));
    }

    private function computeRanks(array $values): array
    {
        $n = count($values);
        $indexed = [];
        foreach ($values as $idx => $val) {
            $indexed[] = ['idx' => $idx, 'val' => $val];
        }

        usort($indexed, fn ($a, $b) => $a['val'] <=> $b['val']);

        $ranks = array_fill(0, $n, 0.0);
        $i = 0;
        while ($i < $n) {
            $j = $i;
            while ($j + 1 < $n and $indexed[$j + 1]['val'] === $indexed[$i]['val']) {
                $j++;
            }
            $avgRank = (($i + $j) / 2) + 1.0;
            for ($k = $i; $k <= $j; $k++) {
                $ranks[$indexed[$k]['idx']] = $avgRank;
            }
            $i = $j + 1;
        }

        return $ranks;
    }

    private function percentile(array $sortedValues, float $p): float
    {
        $n = count($sortedValues);
        if ($n === 0) {
            return 0.0;
        }
        if ($n === 1) {
            return (float) $sortedValues[0];
        }

        $pos = ($p / 100.0) * ($n - 1);
        $lower = (int) floor($pos);
        $upper = (int) ceil($pos);
        $weight = $pos - $lower;

        return ((float) $sortedValues[$lower] * (1.0 - $weight)) + ((float) $sortedValues[$upper] * $weight);
    }
}