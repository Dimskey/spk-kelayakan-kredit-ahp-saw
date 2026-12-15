@extends('layouts.app')

@section('title', 'Bobot Kriteria (AHP) — SPK Kredit B2B')

@section('header_status')
    <div class="hidden xl:inline-flex items-center gap-2 px-3 py-1.5 rounded-full border border-slate-200 bg-slate-50 text-xs text-slate-600 whitespace-nowrap shrink-0">
        <span class="inline-block w-2 h-2 rounded-full shrink-0 {{ $activeSession->is_consistent ? 'bg-blue-500' : 'bg-rose-500' }}"></span>
        <span>CR <strong class="font-mono-tabular font-semibold text-slate-900">{{ number_format($activeSession->cr, 4) }}</strong></span>
        <span class="text-slate-300">&bull;</span>
        <span><strong class="font-mono-tabular text-slate-900">{{ $criteria->count() }}&times;{{ $criteria->count() }}</strong> Matriks</span>
    </div>
@endsection

@php
    $isAdmin = auth()->check() && auth()->user()->isAdmin();
@endphp

@section('nav_actions')
    @if ($isAdmin)
        <a href="{{ route('spk.master.index', ['tab' => 'criteria']) }}"
           class="px-3 py-2 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition-colors">
            Kelola Kriteria ({{ $criteria->count() }})
        </a>
        <form method="POST"
              action="{{ route('spk.ahp.reset') }}"
              x-on:submit.prevent="window.dispatchEvent(new CustomEvent('ahp-reset-baseline', { detail: { url: $el.action } }))">
            @csrf
            <button type="submit"
                    class="px-3 py-2 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition-colors cursor-pointer">
                Reset Baseline Default
            </button>
        </form>
    @else
        <span class="px-3 py-1.5 text-xs font-semibold rounded-full border border-blue-200 bg-blue-50 text-blue-800">
            Mode Lihat Saja (Manager)
        </span>
    @endif
@endsection

@section('content')
@php
    $criteriaPayload = $criteria->map(fn ($c) => [
        'id' => $c->id,
        'code' => $c->code,
        'name' => $c->name,
        'type' => $c->type,
        'weight' => (float) $c->weight,
    ])->values();
@endphp

<div x-data="ahpInspector()"
     x-on:ahp-reset-baseline.window="resetBaseline($event.detail.url)"
     class="space-y-6">

    @if (session('status'))
        <div data-flash-status="1" class="border border-blue-200 bg-blue-50 text-blue-900 px-4 py-3 rounded-xl text-sm font-medium flex items-center justify-between gap-3">
            <span>{{ session('status') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-xs font-semibold text-blue-700 hover:text-blue-950 cursor-pointer">Tutup</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="border border-rose-200 bg-rose-50 text-rose-900 px-4 py-3 rounded-xl text-sm font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    <div x-show="applyMessage" x-cloak class="border px-4 py-3 rounded-xl text-sm font-medium flex items-center justify-between gap-3"
         :class="applyError ? 'border-rose-200 bg-rose-50 text-rose-900' : 'border-blue-200 bg-blue-50 text-blue-900'">
        <span x-text="applyMessage"></span>
        <button type="button" x-on:click="applyMessage = null" class="text-xs font-semibold cursor-pointer">Tutup</button>
    </div>

    @if (! $isAdmin)
        <div class="border border-blue-200 bg-blue-50/70 text-blue-950 px-4 py-3 rounded-xl text-xs leading-relaxed">
            <strong>Mode Lihat Saja (Manager)</strong> — Anda dapat meninjau bobot prioritas kriteria dan pengujian konsistensi AHP secara transparan. Perubahan bobot hanya dapat dilakukan oleh akun Admin.
        </div>
    @endif

    {{-- Header & Quick Guide --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200/80 text-[11px] font-semibold text-blue-800">
                Pembobotan Metode AHP
            </div>
            <h1 class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                Pengaturan Prioritas &amp; Konsistensi Kriteria
            </h1>
            <p class="mt-1 text-sm text-slate-600 max-w-2xl">
                Bandingkan tingkat kepentingan antarkriteria untuk menghitung persentase bobot. Agar hasil adil dan logis, nilai <strong class="text-slate-800">Rasio Konsistensi (CR)</strong> harus &le; 0.10.
            </p>
        </div>
        <div class="px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs text-slate-600 shrink-0 shadow-2xs">
            Sesi Aktif: <strong class="text-slate-900 font-semibold">{{ $activeSession->name }}</strong>
            <span class="mx-1.5 text-slate-300">&bull;</span>
            <span class="font-mono-tabular text-slate-700">{{ $criteria->count() }}&times;{{ $criteria->count() }} Kriteria</span>
        </div>
    </div>

    {{-- Beginner Guide Card --}}
    <div x-data="{ showHint: false }" class="bg-blue-50/60 border border-blue-200/80 rounded-xl px-4 py-3 text-xs text-slate-700">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-blue-700 text-white text-[11px] font-bold inline-flex items-center justify-center shrink-0">?</span>
                <span class="font-semibold text-slate-900">Cara Mengisi Tabel Perbandingan:</span>
                <span class="text-slate-600 hidden sm:inline">Pilih angka &gt; 1 jika kriteria <strong>baris (kiri)</strong> lebih penting, atau pecahan <strong>1/x</strong> jika kriteria <strong>kolom (atas)</strong> yang lebih penting.</span>
            </div>
            <button type="button" x-on:click="showHint = !showHint" class="text-xs font-semibold text-blue-700 hover:underline shrink-0 cursor-pointer" x-text="showHint ? 'Tutup Panduan' : 'Lihat Skala'"></button>
        </div>
        <div x-show="showHint" x-cloak class="mt-3 pt-3 border-t border-blue-200/70 grid grid-cols-2 sm:grid-cols-5 gap-2 text-[11px]">
            <div class="p-2 rounded-lg bg-white border border-blue-100"><strong class="font-mono-tabular text-blue-700">1</strong> = Sama penting</div>
            <div class="p-2 rounded-lg bg-white border border-blue-100"><strong class="font-mono-tabular text-blue-700">3</strong> = Sedikit lebih penting</div>
            <div class="p-2 rounded-lg bg-white border border-blue-100"><strong class="font-mono-tabular text-blue-700">5</strong> = Jelas lebih penting</div>
            <div class="p-2 rounded-lg bg-white border border-blue-100"><strong class="font-mono-tabular text-blue-700">7</strong> = Sangat kuat pentingnya</div>
            <div class="p-2 rounded-lg bg-white border border-blue-100"><strong class="font-mono-tabular text-blue-700">9</strong> = Mutlak paling penting</div>
        </div>
    </div>

    {{-- Live Consistency Metric Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3.5">
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Status Validasi</div>
            <div class="mt-2">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold"
                      :class="calc.is_consistent ? 'status-net30' : 'status-cbd'"
                      x-text="calc.is_consistent ? 'Konsisten (Sah)' : 'Belum Konsisten'"></span>
            </div>
            <div class="mt-1.5 text-[11px] text-slate-400" x-text="calc.is_consistent ? 'Bobot siap diterapkan' : 'Perbaiki pasangan kontradiktif'"></div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Rasio Konsistensi (CR)</div>
            <div class="mt-1.5 text-xl font-bold font-mono-tabular"
                 :class="calc.is_consistent ? 'text-blue-700' : 'text-rose-700'"
                 x-text="Number(calc.cr).toFixed(6)"></div>
            <div class="mt-1 text-[11px] text-slate-400">Syarat sah: &le; 0.1000</div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Eigenvalue (&lambda;<sub>max</sub>)</div>
            <div class="mt-1.5 text-xl font-bold font-mono-tabular text-slate-900" x-text="Number(calc.lambda_max).toFixed(4)"></div>
            <div class="mt-1 text-[11px] text-slate-400">Ideal mendekati <span x-text="criteria.length"></span></div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Consistency Index (CI)</div>
            <div class="mt-1.5 text-xl font-bold font-mono-tabular text-slate-900" x-text="Number(calc.ci).toFixed(6)"></div>
            <div class="mt-1 text-[11px] text-slate-400">Simpangan konsistensi</div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Random Index (RI)</div>
            <div class="mt-1.5 text-xl font-bold font-mono-tabular text-slate-900" x-text="Number(calc.ri).toFixed(4)"></div>
            <div class="mt-1 text-[11px] text-slate-400">Acuan Saaty (n = <span x-text="criteria.length"></span>)</div>
        </div>
    </div>

    {{-- Live Visual Priority Bar Summary --}}
    <section class="bg-white border border-slate-200 rounded-xl p-5 shadow-2xs space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Ringkasan Bobot Prioritas Saat Ini</h2>
                <p class="text-xs text-slate-500">Persentase pengaruh tiap kriteria terhadap keputusan kredit (Total = 100%)</p>
            </div>
            <span x-show="loadingPreview" x-cloak class="text-xs font-medium text-blue-700">Memperbarui hitung...</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <template x-for="(row, i) in criteria" :key="'wb-' + row.code">
                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2 py-0.5 rounded-md text-xs font-mono-tabular font-bold bg-blue-50 text-blue-700 border border-blue-200" x-text="row.code"></span>
                        <span class="text-sm font-bold font-mono-tabular text-slate-900" x-text="(calc.weights[i] * 100).toFixed(1) + '%'"></span>
                    </div>
                    <div class="text-xs font-semibold text-slate-800 truncate" :title="row.name" x-text="row.name"></div>
                    <div class="h-2 w-full rounded-full bg-slate-200 overflow-hidden">
                        <div class="h-full rounded-full bg-blue-600 transition-all duration-300" :style="'width:' + (calc.weights[i] * 100).toFixed(1) + '%'"></div>
                    </div>
                </div>
            </template>
        </div>
    </section>

    {{-- Interactive Pairwise Comparison Matrix + Apply Controls --}}
    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
            <div>
                <span class="text-xs font-semibold text-blue-700">Langkah 1 &middot; Matriks Perbandingan Berpasangan</span>
                <h2 class="text-sm font-bold text-slate-900">
                    @if ($isAdmin)
                        Editor Prioritas Antarkriteria (Segitiga bawah otomatis menyesuaikan 1/nilai)
                    @else
                        Matriks Perbandingan Aktif (Mode Lihat Saja)
                    @endif
                </h2>
            </div>
            @if ($isAdmin)
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            x-on:click="loadInconsistentDemo()"
                            class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 transition-colors cursor-pointer">
                        Uji Contoh Tidak Konsisten
                    </button>
                    <button type="button"
                            x-on:click="loadSavedMatrix()"
                            class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 transition-colors cursor-pointer">
                        Kembalikan Nilai Tersimpan
                    </button>
                </div>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-semibold text-slate-500">
                        <th class="text-left px-4 py-3 min-w-[210px]">Kriteria (Baris vs Kolom)</th>
                        <template x-for="(col, j) in criteria" :key="'h-' + col.code">
                            <th class="text-right px-3.5 py-3 font-mono-tabular" x-text="col.code"></th>
                        </template>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(row, i) in criteria" :key="'r-' + row.code">
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono-tabular text-[11px] font-bold px-2 py-0.5 bg-blue-50 text-blue-700 border border-blue-200 rounded-md" x-text="row.code"></span>
                                    <span class="font-semibold text-slate-900" x-text="row.name"></span>
                                </div>
                            </td>
                            <template x-for="(col, j) in criteria" :key="'c-' + i + '-' + j">
                                <td class="px-3.5 py-2.5 text-right border-l border-slate-100 font-mono-tabular">
                                    <template x-if="i === j">
                                        <span class="inline-block px-2.5 py-1 text-slate-400 bg-slate-50 border border-slate-200 rounded-md">1.00</span>
                                    </template>
                                    <template x-if="i < j">
                                        @if ($isAdmin)
                                            <select :value="closestSaatyValue(matrix[i][j])"
                                                    x-on:change="updatePair(i, j, parseFloat($event.target.value))"
                                                    class="px-2.5 py-1.5 text-xs bg-white border border-blue-200 rounded-lg font-mono-tabular text-slate-900 focus:outline-none focus:border-blue-600 cursor-pointer shadow-2xs">
                                                <template x-for="opt in saatyOptions" :key="opt.label">
                                                    <option :value="opt.value" :selected="Math.abs(matrix[i][j] - opt.value) < 0.001" x-text="opt.label"></option>
                                                </template>
                                            </select>
                                        @else
                                            <span class="font-semibold text-slate-900" x-text="Number(matrix[i][j]).toFixed(4)"></span>
                                        @endif
                                    </template>
                                    <template x-if="i > j">
                                        <span class="text-slate-400" x-text="Number(matrix[i][j]).toFixed(4)"></span>
                                    </template>
                                </td>
                            </template>
                        </tr>
                    </template>
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-slate-200 bg-slate-50/80 font-mono-tabular text-xs font-bold text-slate-800">
                        <td class="px-4 py-3 font-sans text-xs text-slate-600">Jumlah Total Kolom (&Sigma; a<sub>ij</sub>)</td>
                        <template x-for="(sumVal, j) in calc.column_sums" :key="'cs-' + j">
                            <td class="px-3.5 py-3 text-right border-l border-slate-200" x-text="Number(sumVal).toFixed(4)"></td>
                        </template>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($isAdmin)
            <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-[260px]">
                    <label class="text-xs font-semibold text-slate-700">Nama Kebijakan:</label>
                    <input type="text"
                           x-model="sessionName"
                           placeholder="Misal: Kebijakan Kredit Q4 (Prioritas Legalitas)"
                           class="flex-1 min-w-[220px] max-w-md px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-blue-600">
                </div>

                <div class="flex items-center gap-3">
                    <button type="button"
                            x-on:click="applyMatrix()"
                            :disabled="!calc.is_consistent || applying"
                            class="px-4 py-2.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                            :class="calc.is_consistent ? 'bg-blue-700 text-white hover:bg-blue-800 shadow-2xs' : 'bg-rose-100 text-rose-800 border border-rose-300'">
                        <span x-show="!applying">Terapkan Bobot &amp; Hitung Ulang Pelanggan</span>
                        <span x-show="applying" x-cloak>Menyimpan &amp; Menghitung SAW...</span>
                    </button>
                </div>
            </div>
        @endif
    </section>

    {{-- Step 2 & Step 3: Normalized Matrix + Consistency Diagnostics --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <section class="lg:col-span-7 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70">
                <span class="text-xs font-semibold text-blue-700">Langkah 2 &middot; Normalisasi Matriks</span>
                <h2 class="text-sm font-bold text-slate-900">Matriks Normalisasi &amp; Vektor Bobot Prioritas (w<sub>i</sub>)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs border-collapse font-mono-tabular">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-semibold text-slate-500 font-sans">
                            <th class="text-left px-4 py-2.5">Kriteria</th>
                            <template x-for="col in criteria" :key="'nh-' + col.code">
                                <th class="text-right px-3 py-2.5 font-mono-tabular" x-text="col.code"></th>
                            </template>
                            <th class="text-right px-4 py-2.5 bg-blue-50/60 text-blue-900">Bobot (w<sub>i</sub>)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(row, i) in criteria" :key="'nr-' + row.code">
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-2.5 font-sans font-medium text-slate-900">
                                    <span class="font-mono-tabular font-bold mr-1.5 text-blue-700" x-text="row.code"></span>
                                    <span class="text-xs text-slate-600" x-text="row.name"></span>
                                </td>
                                <template x-for="(val, j) in calc.normalized_matrix[i]" :key="'nv-' + i + '-' + j">
                                    <td class="px-3 py-2.5 text-right border-l border-slate-100 text-slate-700" x-text="Number(val).toFixed(4)"></td>
                                </template>
                                <td class="px-4 py-2.5 text-right border-l border-slate-100 bg-blue-50/40 font-bold text-blue-800">
                                    <span x-text="Number(calc.weights[i]).toFixed(4)"></span>
                                    <span class="text-[11px] font-medium text-slate-500 ml-1" x-text="'(' + (calc.weights[i] * 100).toFixed(1) + '%)'"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="lg:col-span-5 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70">
                    <span class="text-xs font-semibold text-blue-700">Langkah 3 &middot; Uji Konsistensi</span>
                    <h2 class="text-sm font-bold text-slate-900">Vektor Konsistensi &amp; Saran Perbaikan</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs border-collapse font-mono-tabular">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-semibold text-slate-500 font-sans">
                                <th class="text-left px-4 py-2.5">Kriteria</th>
                                <th class="text-right px-3 py-2.5">Bobot</th>
                                <th class="text-right px-3 py-2.5">A&middot;w</th>
                                <th class="text-right px-4 py-2.5">&lambda;<sub>i</sub></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(row, i) in criteria" :key="'cv-' + row.code">
                                <tr>
                                    <td class="px-4 py-2.5 font-bold text-slate-900" x-text="row.code"></td>
                                    <td class="px-3 py-2.5 text-right text-slate-500" x-text="Number(calc.weights[i]).toFixed(4)"></td>
                                    <td class="px-3 py-2.5 text-right text-slate-800" x-text="Number(calc.weighted_sums[i]).toFixed(4)"></td>
                                    <td class="px-4 py-2.5 text-right font-bold text-slate-900" x-text="Number(calc.consistency_vector[i]).toFixed(4)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="border-t border-slate-200 p-4 bg-slate-50/70 space-y-2">
                <div class="text-xs font-semibold text-slate-700">
                    Pasangan dengan Selisih Terbesar (jika CR &gt; 0.10, sesuaikan pasangan ini):
                </div>
                <div class="space-y-1.5 text-xs font-mono-tabular">
                    <template x-for="(dev, idx) in calc.deviations.slice(0, 3)" :key="'dev-' + idx">
                        <div class="flex items-center justify-between px-3 py-2 bg-white border border-slate-200 rounded-lg"
                             :class="!calc.is_consistent && idx === 0 ? 'border-rose-400 bg-rose-50/80 text-rose-900' : 'text-slate-800'">
                            <span>
                                <strong x-text="criteria[dev.row_index]?.code"></strong> vs <strong x-text="criteria[dev.col_index]?.code"></strong>
                                <span class="text-slate-500 ml-1 text-[11px]" x-text="'(input: ' + Number(dev.actual_value).toFixed(2) + ', ideal: ' + Number(dev.implied_ratio).toFixed(2) + ')'"></span>
                            </span>
                            <span class="font-bold" x-text="Number(dev.relative_error).toFixed(2) + 'x'"></span>
                        </div>
                    </template>
                </div>
            </div>
        </section>
    </div>

    {{-- Criteria Reference & Session History --}}
    <div id="ahp-static-panels">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <section class="lg:col-span-8 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Rubrik Penilaian Kriteria Aktif ({{ $criteria->count() }} Kriteria)</h2>
                    <p class="text-xs text-slate-500">Acuan konversi data pelanggan ke skala skor 1–5</p>
                </div>
                @if ($isAdmin)
                    <a href="{{ route('spk.master.index', ['tab' => 'criteria']) }}" class="text-xs font-semibold text-blue-700 hover:underline">Ubah di Master &rarr;</a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-semibold text-slate-500">
                            <th class="text-left px-4 py-2.5">Kode &amp; Sifat</th>
                            <th class="text-left px-3 py-2.5">Kriteria</th>
                            <th class="text-left px-3 py-2.5">Sumber Kolom</th>
                            <th class="text-left px-4 py-2.5">Panduan Skor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($criteria as $criterion)
                            <tr>
                                <td class="px-4 py-3 align-top whitespace-nowrap">
                                    <span class="font-mono-tabular font-bold text-slate-900">{{ $criterion->code }}</span>
                                    <span class="ml-1 text-[10px] font-semibold uppercase px-1.5 py-0.5 rounded-md border {{ $criterion->type === 'cost' ? 'status-cbd' : 'status-net30' }}">{{ $criterion->type }}</span>
                                    @if (in_array($criterion->type, ['target', 'threshold'], true) && $criterion->target_value !== null)
                                        <div class="mt-1 text-[10px] font-mono-tabular text-slate-500">T = {{ number_format($criterion->target_value, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <div class="font-semibold text-slate-900">{{ $criterion->name }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ $criterion->description }}</div>
                                </td>
                                <td class="px-3 py-3 align-top font-mono-tabular text-[11px] text-slate-500">
                                    {{ implode(', ', $criterion->source_columns ?? []) }}
                                </td>
                                <td class="px-4 py-3 align-top text-[11px] space-y-1">
                                    @foreach (($criterion->rubric ?? []) as $scoreKey => $desc)
                                        <div>
                                            <span class="font-mono-tabular font-bold text-slate-800">{{ $scoreKey }}:</span>
                                            <span class="text-slate-600">{{ $desc }}</span>
                                        </div>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="lg:col-span-4 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70">
                <h2 class="text-sm font-bold text-slate-900">Riwayat Kebijakan Bobot</h2>
                <p class="text-xs text-slate-500">6 sesi kalibrasi AHP terakhir</p>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach ($sessionHistory as $hist)
                    <div class="px-4 py-3 text-xs flex items-center justify-between gap-2 {{ $hist->is_active ? 'bg-blue-50/40' : '' }}">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 truncate">{{ $hist->name }}</div>
                            <div class="text-[11px] font-mono-tabular text-slate-500 mt-0.5">
                                {{ $hist->matrix_size }}&times;{{ $hist->matrix_size }} &bull; CR: {{ number_format($hist->cr, 4) }}
                            </div>
                        </div>
                        @if ($hist->is_active)
                            <span class="px-2 py-0.5 text-[10px] font-semibold status-net30 rounded-full shrink-0">AKTIF</span>
                        @else
                            <span class="px-2 py-0.5 text-[10px] font-medium border border-slate-200 text-slate-500 rounded-full shrink-0">ARSIP</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
        </div>

        @php
            $ahpPageState = [
                'calc' => $ahpCalculation,
                'criteria' => $criteriaPayload,
                'sessionName' => $activeSession->name,
            ];
        @endphp
        <script type="application/json" id="ahp-page-state">@json($ahpPageState)</script>
    </div>
</div>

<script>
    window.__AHP_INITIAL_CALC__ = @js($ahpCalculation);
    window.__AHP_CRITERIA__ = @js($criteriaPayload);

    function ahpInspector() {
        const initialCalc = window.__AHP_INITIAL_CALC__;
        return {
            criteria: window.__AHP_CRITERIA__ || [],
            savedMatrix: JSON.parse(JSON.stringify(initialCalc.raw_matrix)),
            matrix: JSON.parse(JSON.stringify(initialCalc.raw_matrix)),
            calc: initialCalc,
            sessionName: '',
            loadingPreview: false,
            applying: false,
            resetting: false,
            applyMessage: null,
            applyError: false,
            saatyOptions: [
                { label: '9 (Mutlak lebih penting)', value: 9 },
                { label: '8', value: 8 },
                { label: '7 (Sangat kuat)', value: 7 },
                { label: '6', value: 6 },
                { label: '5 (Kuat lebih penting)', value: 5 },
                { label: '4', value: 4 },
                { label: '3 (Sedikit lebih penting)', value: 3 },
                { label: '2', value: 2 },
                { label: '1 (Sama penting)', value: 1 },
                { label: '1/2 (0.50)', value: 0.5 },
                { label: '1/3 (0.33)', value: 1 / 3 },
                { label: '1/4 (0.25)', value: 0.25 },
                { label: '1/5 (0.20)', value: 0.2 },
                { label: '1/6 (0.17)', value: 1 / 6 },
                { label: '1/7 (0.14)', value: 1 / 7 },
                { label: '1/8 (0.13)', value: 0.125 },
                { label: '1/9 (0.11)', value: 1 / 9 },
            ],

            closestSaatyValue(val) {
                let best = this.saatyOptions[0].value;
                let minDiff = Infinity;
                for (const opt of this.saatyOptions) {
                    const diff = Math.abs(val - opt.value);
                    if (diff < minDiff) {
                        minDiff = diff;
                        best = opt.value;
                    }
                }
                return best;
            },

            updatePair(i, j, val) {
                this.matrix[i][j] = val;
                this.matrix[j][i] = 1 / val;
                this.previewMatrix();
            },

            loadSavedMatrix() {
                this.matrix = JSON.parse(JSON.stringify(this.savedMatrix));
                this.applyMessage = null;
                this.previewMatrix();
            },

            loadInconsistentDemo() {
                const n = this.matrix.length;
                if (n < 3) {
                    this.applyMessage = 'Matriks 2×2 secara matematis selalu konsisten (CR = 0). Aktifkan minimal 3 kriteria di Master untuk uji inkonsistensi.';
                    this.applyError = false;
                    return;
                }

                const pairs = {
                    '0-1': 9,
                    '0-2': 1 / 9,
                    '1-2': 9,
                };
                if (n >= 4) {
                    pairs['0-3'] = 5;
                    pairs['2-3'] = 1 / 5;
                }
                if (n >= 5) {
                    pairs['1-4'] = 7;
                    pairs['2-4'] = 1 / 3;
                    pairs['3-4'] = 5;
                }

                for (let i = 0; i < n; i++) {
                    for (let j = 0; j < n; j++) {
                        if (i === j) {
                            this.matrix[i][j] = 1;
                        } else if (i < j) {
                            const v = pairs[`${i}-${j}`] ?? 1;
                            this.matrix[i][j] = v;
                            this.matrix[j][i] = 1 / v;
                        }
                    }
                }
                this.applyMessage = 'Contoh penilaian bertentangan dimuat: perhatikan CR melebihi 0.10 sehingga tombol Terapkan Bobot otomatis dikunci.';
                this.applyError = true;
                this.previewMatrix();
            },

            async previewMatrix() {
                this.loadingPreview = true;
                try {
                    const response = await fetch('{{ route('spk.ahp.preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        },
                        body: JSON.stringify({ matrix: this.matrix }),
                    });
                    if (response.ok) {
                        this.calc = await response.json();
                    }
                } finally {
                    this.loadingPreview = false;
                }
            },

            async applyMatrix() {
                if (!this.calc.is_consistent || this.applying) return;
                this.applying = true;
                this.applyMessage = null;
                this.applyError = false;

                try {
                    const response = await fetch('{{ route('spk.ahp.apply') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        },
                        body: JSON.stringify({
                            matrix: this.matrix,
                            session_name: this.sessionName,
                        }),
                    });
                    const data = await response.json();
                    if (!response.ok) {
                        this.applyError = true;
                        this.applyMessage = data.message || 'Gagal menyimpan bobot AHP.';
                        return;
                    }
                    this.savedMatrix = JSON.parse(JSON.stringify(this.matrix));
                    this.applyMessage = data.message;
                    this.applyError = false;

                    try {
                        const freshPage = await window.spkFetchDocument(window.location.href);
                        const freshPanels = freshPage.doc.getElementById('ahp-static-panels');
                        const currentPanels = document.getElementById('ahp-static-panels');
                        if (freshPanels && currentPanels) {
                            currentPanels.innerHTML = freshPanels.innerHTML;
                        }
                        window.spkSyncLayoutSlots(freshPage.doc);
                    } catch {
                        // ignore layout sync error after successful save
                    }
                } catch (err) {
                    this.applyError = true;
                    this.applyMessage = 'Terjadi kesalahan jaringan saat menyimpan bobot AHP.';
                } finally {
                    this.applying = false;
                }
            },

            async resetBaseline(url) {
                if (this.resetting) return;
                this.resetting = true;
                this.applyMessage = null;
                this.applyError = false;

                try {
                    const fd = new FormData();
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    fd.append('_token', token);

                    const result = await window.spkFetchDocument(url, {
                        method: 'POST',
                        body: fd,
                    });

                    const freshPanels = result.doc.getElementById('ahp-static-panels');
                    const currentPanels = document.getElementById('ahp-static-panels');
                    if (freshPanels && currentPanels) {
                        currentPanels.innerHTML = freshPanels.innerHTML;
                    }
                    window.spkSyncLayoutSlots(result.doc);

                    const stateEl = result.doc.getElementById('ahp-page-state');
                    if (stateEl) {
                        const state = JSON.parse(stateEl.textContent);
                        if (Array.isArray(state.criteria)) {
                            this.criteria = state.criteria;
                        }
                        if (state.calc && Array.isArray(state.calc.raw_matrix)) {
                            this.calc = state.calc;
                            this.matrix = JSON.parse(JSON.stringify(state.calc.raw_matrix));
                            this.savedMatrix = JSON.parse(JSON.stringify(state.calc.raw_matrix));
                        }
                    }

                    this.sessionName = '';
                    const statusText = result.doc.querySelector('[data-flash-status] span')?.textContent?.trim();
                    this.applyMessage = statusText || 'Bobot AHP & kriteria dikembalikan ke Baseline Default.';
                    this.applyError = false;
                } catch (err) {
                    this.applyError = true;
                    this.applyMessage = 'Gagal mereset baseline AHP. Silakan coba lagi.';
                } finally {
                    this.resetting = false;
                }
            }
        };
    }
</script>
@endsection
