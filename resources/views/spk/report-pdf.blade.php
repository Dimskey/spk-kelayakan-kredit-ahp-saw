<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan SPK Kelayakan Kredit B2B (AHP &amp; SAW)</title>
    <style>
        @page {
            margin: 18mm 14mm 16mm 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9px;
            line-height: 1.45;
            color: #18181b;
            margin: 0;
            padding: 0;
        }
        .mono {
            font-family: 'DejaVu Sans Mono', monospace;
        }
        .muted {
            color: #52525b;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .header-banner {
            background-color: #eef7ef;
            border: 1.5px solid #86efac;
            border-radius: 6px;
            padding: 12px 14px;
            margin-bottom: 12px;
        }
        .header-kicker {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #047857;
            margin-bottom: 3px;
        }
        .header-title {
            font-size: 14px;
            font-weight: bold;
            color: #09090b;
            margin: 0 0 4px 0;
        }
        .header-sub {
            font-size: 9px;
            color: #3f3f46;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            border: 1px solid #d4d4d8;
        }
        .meta-table td {
            padding: 5px 8px;
            border: 1px solid #e4e4e7;
            background-color: #fafafa;
            font-size: 8.5px;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #064e3b;
            background-color: #eef7ef;
            border-left: 4px solid #047857;
            padding: 5px 8px;
            margin: 14px 0 8px 0;
            page-break-after: avoid;
        }
        .sub-title {
            font-size: 9.5px;
            font-weight: bold;
            color: #09090b;
            margin: 9px 0 4px 0;
            page-break-after: avoid;
        }
        .formula-box {
            background-color: #f8fafc;
            border: 1px solid #d4d4d8;
            border-radius: 4px;
            padding: 7px 10px;
            margin: 6px 0 8px 0;
            font-size: 8.5px;
            page-break-inside: avoid;
        }
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }
        .kpi-table td {
            width: 25%;
            border: 1px solid #d4d4d8;
            padding: 7px 9px;
            vertical-align: top;
            background-color: #ffffff;
        }
        .kpi-label {
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #52525b;
        }
        .kpi-value {
            font-size: 14px;
            font-weight: bold;
            margin: 3px 0 2px 0;
            color: #09090b;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .data-table th {
            background-color: #f4f4f5;
            border: 1px solid #d4d4d8;
            padding: 5px 6px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #27272a;
            text-align: left;
        }
        .data-table td {
            border: 1px solid #e4e4e7;
            padding: 4.5px 6px;
            font-size: 8.5px;
            vertical-align: top;
        }
        .data-table tr:nth-child(even) td {
            background-color: #fcfcfc;
        }
        .badge {
            display: inline-block;
            padding: 1.5px 5px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: bold;
        }
        .badge-net30 {
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .badge-net14 {
            background-color: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        .badge-cbd {
            background-color: #fff1f2;
            color: #be123c;
            border: 1px solid #fecdd3;
        }
        .avoid-break {
            page-break-inside: avoid;
        }
        .page-break {
            page-break-before: always;
        }
        .footer-note {
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px solid #e4e4e7;
            font-size: 8px;
            color: #71717a;
            text-align: center;
        }
    </style>
</head>
<body>
    {{-- HEADER BANNER --}}
    <div class="header-banner">
        <div class="header-kicker">Sistem Pendukung Keputusan (SPK) Kredit B2B · Metode AHP &amp; SAW</div>
        <h1 class="header-title">Laporan Evaluasi Kelayakan Fasilitas Kredit (Term of Payment)</h1>
        <p class="header-sub">
            Dokumentasi lengkap tahapan pembobotan <em>Analytical Hierarchy Process</em> (AHP), normalisasi dan perankingan
            <em>Simple Additive Weighting</em> (SAW), serta rekomendasi keputusan kredit pelanggan B2B.
        </p>
    </div>

    {{-- METADATA --}}
    <table class="meta-table">
        <tr>
            <td><strong>Tanggal Cetak:</strong> <span class="mono">{{ $generatedAt }}</span></td>
            <td><strong>Sesi AHP Aktif:</strong> {{ $activeSession->name }}</td>
            <td><strong>Consistency Ratio (CR):</strong> <span class="mono">{{ number_format((float) $activeSession->cr, 6) }}</span>
                ({{ $activeSession->is_consistent ? 'KONSISTEN' : 'TIDAK KONSISTEN' }})
            </td>
        </tr>
        <tr>
            <td><strong>Kriteria Aktif:</strong> <span class="mono">{{ $criteria->count() }}</span> Kriteria</td>
            <td><strong>Total Populasi:</strong> <span class="mono">{{ number_format($macro['total'], 0, ',', '.') }}</span> Entitas</td>
            <td>
                <strong>Filter Aktif:</strong>
                @if (count($activeFilterBreadcrumbs) === 0)
                    Semua Pelanggan ({{ number_format($totalFiltered, 0, ',', '.') }} entitas)
                @else
                    {{ collect($activeFilterBreadcrumbs)->pluck('label')->implode(' · ') }}
                    ({{ number_format($totalFiltered, 0, ',', '.') }} entitas)
                @endif
            </td>
        </tr>
    </table>

    {{-- BAGIAN 1: RINGKASAN EKSEKUTIF PORTOFOLIO --}}
    <div class="section-title">1. Ringkasan Eksekutif Portofolio (Level 0)</div>
    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-label">Populasi Teranalisis</div>
                <div class="kpi-value mono">{{ number_format($macro['total'], 0, ',', '.') }}</div>
                <div class="muted mono" style="font-size: 7.5px;">
                    Min {{ number_format($macro['min_score'], 4) }} · Avg {{ number_format($macro['avg_score'], 4) }} · Max {{ number_format($macro['max_score'], 4) }}
                </div>
            </td>
            <td style="background-color: #f0fdf4;">
                <div class="kpi-label" style="color: #047857;">Layak Kredit · NET_30</div>
                <div class="kpi-value mono" style="color: #047857;">{{ number_format($macro['net_30'], 0, ',', '.') }} ({{ number_format($macro['net_30_pct'], 1) }}%)</div>
                <div class="muted mono" style="font-size: 7.5px;">V_i >= {{ number_format((float) $thresholds['net_30'], 2) }}</div>
            </td>
            <td style="background-color: #fffbeb;">
                <div class="kpi-label" style="color: #b45309;">Bersyarat · NET_14</div>
                <div class="kpi-value mono" style="color: #b45309;">{{ number_format($macro['net_14'], 0, ',', '.') }} ({{ number_format($macro['net_14_pct'], 1) }}%)</div>
                <div class="muted mono" style="font-size: 7.5px;">{{ number_format((float) $thresholds['net_14'], 2) }} <= V_i < {{ number_format((float) $thresholds['net_30'], 2) }}</div>
            </td>
            <td style="background-color: #fff1f2;">
                <div class="kpi-label" style="color: #be123c;">Wajib Tunai · CBD</div>
                <div class="kpi-value mono" style="color: #be123c;">{{ number_format($macro['cbd'], 0, ',', '.') }} ({{ number_format($macro['cbd_pct'], 1) }}%)</div>
                <div class="muted mono" style="font-size: 7.5px;">V_i < {{ number_format((float) $thresholds['net_14'], 2) }}</div>
            </td>
        </tr>
    </table>

    <div class="formula-box">
        <strong>Audit Gap Kebijakan:</strong>
        Terdapat <strong class="mono">{{ number_format($macro['upgrade_candidates'], 0, ',', '.') }}</strong> pelanggan berstatus <em>CBD</em> yang dinilai layak naik ke fasilitas kredit (<em>Kandidat Upgrade</em>),
        serta <strong class="mono">{{ number_format($macro['risk_exposures'], 0, ',', '.') }}</strong> pelanggan bertempo kredit yang direkomendasikan turun menjadi <em>CBD</em> (<em>Eksposur Risiko</em>).
    </div>

    {{-- BAGIAN 2: TAHAPAN METODE AHP --}}
    <div class="section-title">2. Tahapan Pembobotan Kriteria — Analytical Hierarchy Process (AHP)</div>
    <p style="margin: 0 0 6px 0;">
        Metode <strong>AHP</strong> digunakan untuk menentukan bobot prioritas relatif (<span class="mono">w_j</span>) setiap kriteria berdasarkan perbandingan berpasangan skala Saaty (1–9) dan memvalidasi konsistensi penilaian pengambil keputusan.
    </p>

    <div class="sub-title">2.1 Definisi Kriteria Aktif</div>
    <table class="data-table avoid-break">
        <thead>
            <tr>
                <th style="width: 10%;">Kode</th>
                <th style="width: 28%;">Nama Kriteria</th>
                <th style="width: 12%;">Sifat</th>
                <th style="width: 34%;">Deskripsi Penilaian</th>
                <th class="text-right" style="width: 16%;">Bobot (w_j)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($criteria as $criterion)
                <tr>
                    <td class="mono"><strong>{{ $criterion->code }}</strong></td>
                    <td>{{ $criterion->name }}</td>
                    <td class="mono">{{ strtoupper($criterion->type) }}</td>
                    <td>{{ $criterion->description }}</td>
                    <td class="text-right mono"><strong>{{ number_format((float) $criterion->weight, 6) }}</strong> ({{ number_format((float) $criterion->weight * 100, 1) }}%)</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="sub-title">2.2 Langkah 1 — Matriks Perbandingan Berpasangan (A_{{ $criteria->count() }}x{{ $criteria->count() }})</div>
    <table class="data-table avoid-break">
        <thead>
            <tr>
                <th>Kriteria</th>
                @foreach ($criteria as $col)
                    <th class="text-right mono">{{ $col->code }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($criteria as $i => $row)
                <tr>
                    <td class="mono"><strong>{{ $row->code }}</strong> — {{ $row->name }}</td>
                    @foreach ($criteria as $j => $col)
                        <td class="text-right mono">{{ number_format((float) ($ahpCalculation['raw_matrix'][$i][$j] ?? 0), 4) }}</td>
                    @endforeach
                </tr>
            @endforeach
            <tr style="background-color: #f4f4f5; font-weight: bold;">
                <td>Jumlah Kolom (Sigma a_ij)</td>
                @foreach ($criteria as $j => $col)
                    <td class="text-right mono">{{ number_format((float) ($ahpCalculation['column_sums'][$j] ?? 0), 4) }}</td>
                @endforeach
            </tr>
        </tbody>
    </table>

    <div class="sub-title">2.3 Langkah 2 — Matriks Normalisasi &amp; Vektor Bobot Prioritas (w_i)</div>
    <div class="formula-box">
        <strong>Rumus Normalisasi AHP:</strong>
        <span class="mono">a'_ij = a_ij / Sigma_k(a_kj)</span> &nbsp;|&nbsp;
        <strong>Bobot Prioritas:</strong>
        <span class="mono">w_i = (1 / n) * Sigma_j(a'_ij)</span>, dengan jumlah total <span class="mono">Sigma(w_i) = 1.0000</span>.
    </div>
    <table class="data-table avoid-break">
        <thead>
            <tr>
                <th>Kriteria</th>
                @foreach ($criteria as $col)
                    <th class="text-right mono">{{ $col->code }}</th>
                @endforeach
                <th class="text-right">Bobot (w_i)</th>
                <th class="text-right">Lambda_i</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($criteria as $i => $row)
                <tr>
                    <td class="mono"><strong>{{ $row->code }}</strong></td>
                    @foreach ($criteria as $j => $col)
                        <td class="text-right mono">{{ number_format((float) ($ahpCalculation['normalized_matrix'][$i][$j] ?? 0), 4) }}</td>
                    @endforeach
                    <td class="text-right mono"><strong>{{ number_format((float) ($ahpCalculation['weights'][$i] ?? 0), 6) }}</strong></td>
                    <td class="text-right mono">{{ number_format((float) ($ahpCalculation['consistency_vector'][$i] ?? 0), 4) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="sub-title">2.4 Langkah 3 — Pengujian Konsistensi Matriks AHP</div>
    <table class="meta-table avoid-break">
        <tr>
            <td><strong>Eigenvalue (lambda_max):</strong> <span class="mono">{{ number_format((float) $ahpCalculation['lambda_max'], 6) }}</span></td>
            <td><strong>Consistency Index (CI):</strong> <span class="mono">{{ number_format((float) $ahpCalculation['ci'], 6) }}</span></td>
            <td><strong>Random Index (RI):</strong> <span class="mono">{{ number_format((float) $ahpCalculation['ri'], 4) }}</span></td>
            <td>
                <strong>Consistency Ratio (CR):</strong>
                <span class="mono"><strong>{{ number_format((float) $ahpCalculation['cr'], 6) }}</strong></span>
                <span class="badge {{ $ahpCalculation['is_consistent'] ? 'badge-net30' : 'badge-cbd' }}">
                    {{ $ahpCalculation['is_consistent'] ? 'KONSISTEN (CR <= 0.10)' : 'TIDAK KONSISTEN' }}
                </span>
            </td>
        </tr>
    </table>

    {{-- BAGIAN 3: TAHAPAN METODE SAW --}}
    <div class="section-title">3. Tahapan Perankingan — Simple Additive Weighting (SAW)</div>
    <div class="formula-box">
        <div><strong>1. Penentuan Rating Kecocokan (<span class="mono">x_ij</span>):</strong> Setiap pelanggan dinilai pada skala 1–5 untuk seluruh kriteria aktif.</div>
        <div style="margin-top: 3px;"><strong>2. Normalisasi Matriks Keputusan (<span class="mono">r_ij</span>):</strong>
            &bull; Kriteria <em>Benefit</em>: <span class="mono">r_ij = x_ij / max_i(x_ij)</span> &nbsp;
            &bull; Kriteria <em>Cost</em>: <span class="mono">r_ij = min_i(x_ij) / x_ij</span>
        </div>
        <div style="margin-top: 3px;"><strong>3. Nilai Preferensi Akhir (<span class="mono">V_i</span>):</strong> <span class="mono">V_i = Sigma_j(w_j * r_ij)</span></div>
        <div style="margin-top: 3px;"><strong>4. Klasifikasi Keputusan ToP:</strong>
            <span class="badge badge-net30">NET_30</span> V_i >= {{ number_format((float) $thresholds['net_30'], 2) }} &nbsp;
            <span class="badge badge-net14">NET_14</span> {{ number_format((float) $thresholds['net_14'], 2) }} <= V_i < {{ number_format((float) $thresholds['net_30'], 2) }} &nbsp;
            <span class="badge badge-cbd">CBD</span> V_i < {{ number_format((float) $thresholds['net_14'], 2) }}
        </div>
    </div>

    <div class="sub-title">3.1 Nilai Ekstremum Populasi untuk Normalisasi SAW</div>
    <table class="data-table avoid-break">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Kriteria</th>
                <th>Sifat</th>
                <th class="text-right">Bobot w_j</th>
                <th class="text-right">Min Populasi</th>
                <th class="text-right">Max Populasi</th>
                <th>Acuan Normalisasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($criteria as $criterion)
                @php
                    $ext = $sawExtrema[$criterion->code] ?? ['min' => 0, 'max' => 0];
                @endphp
                <tr>
                    <td class="mono"><strong>{{ $criterion->code }}</strong></td>
                    <td>{{ $criterion->name }}</td>
                    <td class="mono">{{ strtoupper($criterion->type) }}</td>
                    <td class="text-right mono">{{ number_format((float) $criterion->weight, 4) }}</td>
                    <td class="text-right mono">{{ number_format($ext['min'], 2) }}</td>
                    <td class="text-right mono">{{ number_format($ext['max'], 2) }}</td>
                    <td class="mono">
                        {{ $criterion->type === 'cost' ? 'min = ' . number_format($ext['min'], 2) . ' / x_ij' : 'x_ij / max = ' . number_format($ext['max'], 2) }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($assessments->isNotEmpty())
        @php $topSample = $assessments->first(); @endphp
        <div class="sub-title">3.2 Contoh Perhitungan Detail Pelanggan Peringkat #{{ $topSample->rank }} ({{ $topSample->customer->customer_name }})</div>
        <table class="data-table avoid-break">
            <thead>
                <tr>
                    <th>Kriteria</th>
                    <th class="text-right">Skor x_ij</th>
                    <th class="text-right">Normalisasi r_ij</th>
                    <th class="text-right">Bobot w_j</th>
                    <th class="text-right">Terbobot (w_j * r_ij)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($criteria as $criterion)
                    <tr>
                        <td><span class="mono"><strong>{{ $criterion->code }}</strong></span> — {{ $criterion->name }}</td>
                        <td class="text-right mono">{{ $topSample->getScoreFor($criterion->code) ?? '-' }}</td>
                        <td class="text-right mono">{{ number_format($topSample->getNormalizedFor($criterion->code), 4) }}</td>
                        <td class="text-right mono">{{ number_format((float) $criterion->weight, 4) }}</td>
                        <td class="text-right mono"><strong>{{ number_format($topSample->getWeightedFor($criterion->code), 4) }}</strong></td>
                    </tr>
                @endforeach
                <tr style="background-color: #eef7ef; font-weight: bold;">
                    <td colspan="4" class="text-right">Total Nilai Preferensi Akhir (V_i) &rarr; Rekomendasi {{ $topSample->recommended_top }}</td>
                    <td class="text-right mono">{{ number_format((float) $topSample->preference_score, 4) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- BAGIAN 4: HASIL PERANKINGAN PELANGGAN --}}
    <div class="page-break"></div>
    <div class="section-title">4. Hasil Perankingan &amp; Rekomendasi Term of Payment (SAW)</div>
    @if ($totalFiltered > $maxPdfRows)
        <p class="muted" style="margin: 0 0 6px 0;">
            Menampilkan <strong>{{ $maxPdfRows }}</strong> peringkat teratas dari total <strong>{{ number_format($totalFiltered, 0, ',', '.') }}</strong> entitas terfilter. Gunakan ekspor CSV untuk mengunduh seluruh baris secara penuh.
        </p>
    @endif

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-right" style="width: 6%;">Rank</th>
                <th style="width: 11%;">Kode</th>
                <th style="width: 28%;">Nama Pelanggan</th>
                <th style="width: 10%;">Term Lama</th>
                @foreach ($criteria as $criterion)
                    <th class="text-right mono">{{ $criterion->code }}</th>
                @endforeach
                <th class="text-right" style="width: 10%;">Skor V_i</th>
                <th style="width: 13%;">Rekomendasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($assessments as $assessment)
                @php
                    $cust = $assessment->customer;
                    $badgeClass = match ($assessment->recommended_top) {
                        'NET_30' => 'badge-net30',
                        'NET_14' => 'badge-net14',
                        default => 'badge-cbd',
                    };
                @endphp
                <tr>
                    <td class="text-right mono"><strong>#{{ $assessment->rank }}</strong></td>
                    <td class="mono">{{ $cust->customer_code }}</td>
                    <td>
                        <strong>{{ $cust->customer_name }}</strong>
                        <div class="muted" style="font-size: 7.5px;">{{ strtoupper($cust->business_entity ?: '-') }} · {{ strtoupper($cust->customer_type ?: '-') }}</div>
                    </td>
                    <td class="mono">{{ $cust->current_payment_term ?: '-' }}</td>
                    @foreach ($criteria as $criterion)
                        @php $score = $assessment->getScoreFor($criterion->code); @endphp
                        <td class="text-right mono">{{ $score === null ? '-' : (floor($score) == $score ? (int) $score : $score) }}</td>
                    @endforeach
                    <td class="text-right mono"><strong>{{ number_format((float) $assessment->preference_score, 4) }}</strong></td>
                    <td><span class="badge {{ $badgeClass }}">{{ $assessment->recommended_top }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 6 + $criteria->count() }}" class="text-center muted" style="padding: 16px;">
                        Tidak ada data pelanggan yang cocok dengan filter aktif.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        Dicetak dari Aplikasi SPK Kelayakan Kredit B2B (AHP &amp; SAW) pada {{ $generatedAt }} · Sesi AHP: {{ $activeSession->name }} (CR = {{ number_format((float) $activeSession->cr, 4) }})
    </div>
</body>
</html>
