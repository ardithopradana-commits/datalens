<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle }}</title>
    <style>
        @page {
            margin: 22mm 18mm 20mm 18mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.5;
        }
        .header {
            border-bottom: 2px solid #0284c7;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .brand {
            font-size: 18px;
            font-weight: bold;
            color: #0284c7;
            letter-spacing: 0.5px;
        }
        .brand-sub {
            font-size: 10px;
            color: #64748b;
        }
        .doc-title {
            font-size: 15px;
            font-weight: bold;
            color: #0f172a;
            margin: 10px 0 4px 0;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            background-color: #f1f5f9;
            border-left: 4px solid #0284c7;
            padding: 6px 10px;
            margin: 16px 0 10px 0;
            text-transform: uppercase;
        }
        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.meta-table td {
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
            font-size: 10.5px;
        }
        table.meta-table td.label {
            width: 22%;
            font-weight: bold;
            background-color: #f8fafc;
            color: #334155;
        }
        .chart-box {
            border: 1px solid #cbd5e1;
            background-color: #0f172a;
            padding: 12px;
            text-align: center;
            border-radius: 4px;
            margin-bottom: 12px;
        }
        .chart-box img {
            max-width: 100%;
            max-height: 270px;
        }
        .notes-box {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 10px 12px;
            border-radius: 4px;
            font-size: 11px;
            color: #1e293b;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        table.data-table th {
            background-color: #0f172a;
            color: #ffffff;
            text-align: left;
            padding: 7px 8px;
            font-size: 10px;
            text-transform: uppercase;
            border: 1px solid #0f172a;
        }
        table.data-table td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            font-size: 10.5px;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            background-color: #e0f2fe;
            color: #0369a1;
            font-weight: bold;
            font-size: 9.5px;
            border-radius: 3px;
            text-transform: uppercase;
        }
        .footer {
            margin-top: 24px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 9.5px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $analysisTitle = $analysis->parameters['title'] ?? 'Analisis #' . $analysis->id;
        $notes = trim((string) ($analysis->parameters['notes'] ?? ''));
        $aggregation = strtoupper((string) ($analysis->parameters['aggregation'] ?? 'count'));
    @endphp

    <div class="header">
        <div class="brand">DataLens</div>
        <div class="brand-sub">Sistem Informasi Manajemen, Analisis, dan Visualisasi Dataset</div>
        <div class="doc-title">{{ $reportTitle }}</div>
    </div>

    <div class="section-title">1. Informasi Dataset &amp; Konfigurasi Analisis</div>
    <table class="meta-table">
        <tr>
            <td class="label">Nama Dataset</td>
            <td>{{ $dataset->name }}</td>
            <td class="label">Dimensi Data</td>
            <td>{{ number_format((int) $dataset->row_count) }} baris &times; {{ number_format((int) $dataset->column_count) }} kolom</td>
        </tr>
        <tr>
            <td class="label">Judul Analisis</td>
            <td>{{ $analysisTitle }}</td>
            <td class="label">Mode Analisis</td>
            <td>{{ strtoupper($analysis->analysis_type) }}</td>
        </tr>
        <tr>
            <td class="label">Jenis Grafik</td>
            <td>{{ strtoupper($visualization?->chart_type ?? '-') }}</td>
            <td class="label">Metode Agregasi</td>
            <td>{{ $aggregation }}</td>
        </tr>
        <tr>
            <td class="label">Variabel X</td>
            <td>{{ $visualization?->x_column ?? '-' }}</td>
            <td class="label">Variabel Y</td>
            <td>{{ $visualization?->y_column ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Analis / Pembuat</td>
            <td>{{ $generatedBy }}</td>
            <td class="label">Waktu Cetak</td>
            <td>{{ $generatedAt->format('d M Y, H:i') }} WIB</td>
        </tr>
    </table>

    @if($chartImage)
        <div class="section-title">2. Visualisasi Grafik</div>
        <div class="chart-box">
            <img src="{{ $chartImage }}" alt="Grafik Visualisasi">
        </div>
    @endif

    <div class="section-title">{{ $chartImage ? '3' : '2' }}. Catatan &amp; Interpretasi Analis</div>
    <div class="notes-box">
        @if($notes !== '')
            {!! nl2br(e($notes)) !!}
        @else
            <em>Tidak ada catatan interpretasi yang dilampirkan pada analisis ini.</em>
        @endif
    </div>

    <div class="section-title">{{ $chartImage ? '4' : '3' }}. Ringkasan Metrik Statistik Deskriptif</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 28%;">Kolom Variabel</th>
                <th style="width: 22%;">Metrik Statistik</th>
                <th style="width: 22%;">Nilai Numerik</th>
                <th style="width: 28%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @if($analysis->metrics->count() > 0)
                @foreach($analysis->metrics as $metric)
                    <tr>
                        <td><strong>{{ $metric->column_name }}</strong></td>
                        <td><span class="badge">{{ str_replace('_', ' ', $metric->metric_name) }}</span></td>
                        <td>
                            {{ $metric->value_numeric !== null ? rtrim(rtrim(number_format((float) $metric->value_numeric, 4, '.', ','), '0'), '.') : '-' }}
                        </td>
                        <td>{{ $metric->value_text }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="4" style="text-align: center; color: #64748b;">Tidak ada data metrik statistik.</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini dibuat secara otomatis oleh DataLens &bull; {{ $generatedAt->format('d/m/Y H:i') }}
    </div>
</body>
</html>