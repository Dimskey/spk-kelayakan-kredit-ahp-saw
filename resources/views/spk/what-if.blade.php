@extends('layouts.app')

@section('title', 'Simulasi Skenario (What-If) — SPK Kredit B2B')

@section('header_status')
    <div class="hidden xl:inline-flex items-center gap-2 px-3 py-1.5 rounded-full border border-blue-200 bg-blue-50 text-xs text-blue-800 whitespace-nowrap shrink-0">
        <span class="inline-block w-2 h-2 rounded-full bg-blue-600 shrink-0"></span>
        <span class="font-semibold">Simulasi Aman</span>
        <span class="text-blue-300">&bull;</span>
        <span>{{ number_format($baselineSummary['total'], 0, ',', '.') }} Pelanggan</span>
    </div>
@endsection

@section('content')
@php
    $criteriaPayload = $criteria->map(fn ($c): array => [
        'code' => $c->code,
        'name' => $c->name,
        'type' => strtolower((string) $c->type),
        'weight' => (float) $c->weight,
    ])->values();
@endphp

<div x-data="whatIfWorkbench({
        customers: @js($customersPayload),
        criteria: @js($criteriaPayload),
        baselineSummary: @js($baselineSummary),
        defaultThresholds: @js($defaultThresholds),
        simulateUrl: '{{ route('spk.whatif.simulate') }}',
        csrfToken: '{{ csrf_token() }}'
     })"
     x-init="init()"
     class="space-y-6">

    {{-- Header Banner --}}
    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200/80 text-[11px] font-semibold text-blue-800">
                Simulasi Kredit (What-If)
            </div>
            <h1 class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                Simulasi Skenario &amp; Sensitivitas Kredit
            </h1>
            <p class="mt-1 text-sm text-slate-600 max-w-2xl">
                Uji dampak perubahan skor pelanggan maupun penyesuaian kebijakan bobot &amp; batas nilai tempo secara langsung tanpa memengaruhi data aktif.
            </p>
        </div>

        {{-- Mode Switcher --}}
        <div class="inline-flex p-1 rounded-xl border border-slate-200 bg-slate-100 shrink-0 self-start lg:self-center">
            <button type="button"
                    x-on:click="setMode('customer')"
                    :class="mode === 'customer' ? 'bg-blue-700 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-4 py-2 rounded-lg text-xs font-semibold transition-all cursor-pointer">
                Simulasi Per Pelanggan
            </button>
            <button type="button"
                    x-on:click="setMode('portfolio')"
                    :class="mode === 'portfolio' ? 'bg-blue-700 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-4 py-2 rounded-lg text-xs font-semibold transition-all cursor-pointer">
                Simulasi Kebijakan &amp; Batas Nilai
            </button>
        </div>
    </div>

    {{-- Beginner-Friendly Guide --}}
    <div x-data="{ showGuide: false }" class="bg-blue-50/60 border border-blue-200/80 rounded-xl overflow-hidden">
        <div class="px-5 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-5 h-5 rounded-full bg-blue-700 text-white text-[11px] font-bold flex items-center justify-center shrink-0">?</span>
                <h2 class="text-xs sm:text-sm font-semibold text-slate-900">Panduan Singkat: Cara Menggunakan Simulasi What-If</h2>
            </div>
            <button type="button"
                    x-on:click="showGuide = !showGuide"
                    class="px-3 py-1 rounded-lg border border-blue-200 bg-white text-xs font-semibold text-blue-700 hover:bg-blue-50 transition-colors cursor-pointer"
                    x-text="showGuide ? 'Sembunyikan' : 'Lihat Panduan'">
            </button>
        </div>

        <div x-show="showGuide" x-cloak x-transition class="px-5 pb-5 pt-2 border-t border-blue-200/70 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-1.5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-blue-700">1. Konsep Uji Coba</div>
                    <h3 class="text-xs font-bold text-slate-900">Bebas Risiko</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Semua angka di sini bersifat <strong class="text-slate-900">simulasi</strong> untuk melihat gambaran dampak keputusan, sehingga data asli di database tetap aman.
                    </p>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-1.5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-blue-700">2. Pilih Mode</div>
                    <h3 class="text-xs font-bold text-slate-900">Per Pelanggan vs Kebijakan</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        <strong>Per Pelanggan:</strong> cek efek jika 1 pelanggan melengkapi dokumennya.<br>
                        <strong>Kebijakan:</strong> uji pengetatan atau pelonggaran syarat kredit ke seluruh populasi.
                    </p>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-1.5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-blue-700">3. Arti Nilai</div>
                    <h3 class="text-xs font-bold text-slate-900">Benefit vs Cost</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        <strong class="text-emerald-700">Benefit:</strong> skor makin besar (5) makin baik.<br>
                        <strong class="text-rose-700">Cost (Risiko):</strong> skor makin kecil (1) makin aman.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Error Alert --}}
    <div x-show="errorMessage" x-cloak class="px-4 py-3 rounded-xl border border-rose-200 bg-rose-50 text-rose-900 text-xs font-medium flex items-center justify-between">
        <span x-text="errorMessage"></span>
        <button type="button" x-on:click="errorMessage = null" class="text-xs font-semibold underline cursor-pointer">Tutup</button>
    </div>

    {{-- Main Workbench Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        {{-- LEFT PANEL: SCENARIO CONTROLS --}}
        <div class="lg:col-span-5 min-w-0 bg-white border border-slate-200 rounded-xl p-5 shadow-2xs space-y-5">

            {{-- MODE 1: CUSTOMER SCENARIO CONTROLS --}}
            <template x-if="mode === 'customer'">
                <div class="space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Parameter Pelanggan</h2>
                            <p class="text-xs text-slate-500">Pilih pelanggan lalu ubah skor kriteria (1–5)</p>
                        </div>
                        <button type="button"
                                x-on:click="resetCustomerScores()"
                                class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 transition-colors cursor-pointer">
                            Reset Aktual
                        </button>
                    </div>

                    <div>
                        <label for="whatif-customer" class="block text-xs font-semibold text-slate-800 mb-1.5">Pilih Pelanggan</label>
                        <select id="whatif-customer"
                                x-model.number="selectedCustomerId"
                                x-on:change="onCustomerChange()"
                                class="w-full px-3 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-900 focus:bg-white focus:outline-none focus:border-blue-600">
                            <template x-for="cust in customers" :key="cust.id">
                                <option :value="cust.id" x-text="`#${cust.rank} · ${cust.code} — ${cust.name} (${cust.recommended_top})`"></option>
                            </template>
                        </select>
                    </div>

                    {{-- Quick Customer Presets --}}
                    <div class="flex flex-wrap gap-2">
                        <button type="button"
                                x-on:click="applyCustomerPreset('upgrade')"
                                class="px-3 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-semibold hover:bg-emerald-100 transition-colors cursor-pointer">
                            Simulasi Dokumen Lengkap
                        </button>
                        <button type="button"
                                x-on:click="applyCustomerPreset('risk')"
                                class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-800 text-xs font-semibold hover:bg-rose-100 transition-colors cursor-pointer">
                            Simulasi Risiko Tinggi
                        </button>
                    </div>

                    {{-- C1..C5 Score Buttons --}}
                    <div class="space-y-3">
                        <template x-for="crit in criteria" :key="crit.code">
                            <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-200">
                                <div class="flex items-center justify-between gap-2 mb-2.5">
                                    <div class="min-w-0">
                                        <span class="font-mono-tabular text-xs font-bold text-blue-700" x-text="crit.code"></span>
                                        <span class="text-xs font-semibold text-slate-900 ml-1" x-text="crit.name"></span>
                                    </div>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full border"
                                          :class="crit.type === 'cost' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
                                          x-text="crit.type === 'cost' ? 'Cost (Risiko)' : 'Benefit'"></span>
                                </div>

                                <div class="grid grid-cols-5 gap-2">
                                    <template x-for="val in [1, 2, 3, 4, 5]" :key="val">
                                        <button type="button"
                                                x-on:click="customerScores[crit.code] = val; runSimulation()"
                                                :class="customerScores[crit.code] === val
                                                    ? 'bg-blue-700 text-white border-blue-700 font-bold shadow-2xs'
                                                    : 'bg-white text-slate-700 border-slate-200 hover:border-blue-400'"
                                                class="py-2 rounded-lg border text-xs font-mono-tabular transition-colors cursor-pointer"
                                                x-text="val"></button>
                                    </template>
                                </div>

                                <div class="mt-2 flex items-center justify-between text-[11px] font-mono-tabular text-slate-500">
                                    <span>Skor Asli: <strong class="text-slate-900" x-text="currentBaselineCustomer()?.scores[crit.code] ?? '-'"></strong></span>
                                    <span>Simulasi: <strong class="text-blue-700" x-text="customerScores[crit.code]"></strong></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            {{-- MODE 2: PORTFOLIO WEIGHT & THRESHOLD CONTROLS --}}
            <template x-if="mode === 'portfolio'">
                <div class="space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Bobot &amp; Batas Nilai Kebijakan</h2>
                            <p class="text-xs text-slate-500">Persentase bobot otomatis dinormalisasi ke 100%</p>
                        </div>
                        <button type="button"
                                x-on:click="resetPolicy()"
                                class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 transition-colors cursor-pointer">
                            Reset Awal
                        </button>
                    </div>

                    {{-- Quick Policy Presets --}}
                    <div class="flex flex-wrap gap-2">
                        <button type="button"
                                x-on:click="applyPolicyPreset('strict')"
                                class="px-3 py-1.5 rounded-lg border border-amber-200 bg-amber-50 text-amber-800 text-xs font-semibold hover:bg-amber-100 transition-colors cursor-pointer">
                            Kebijakan Ketat (0.85 / 0.65)
                        </button>
                        <button type="button"
                                x-on:click="applyPolicyPreset('growth')"
                                class="px-3 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-semibold hover:bg-emerald-100 transition-colors cursor-pointer">
                            Ekspansi Kredit (0.75 / 0.55)
                        </button>
                    </div>

                    {{-- Weight Sliders --}}
                    <div class="space-y-3.5">
                        <template x-for="crit in criteria" :key="crit.code">
                            <div>
                                <div class="flex justify-between text-xs mb-1.5">
                                    <span class="font-medium text-slate-800">
                                        <span class="font-mono-tabular font-bold text-blue-700" x-text="crit.code"></span>
                                        <span x-text="crit.name"></span>
                                    </span>
                                    <span class="font-mono-tabular font-bold text-blue-700"
                                          x-text="`${(normalizedWeight(crit.code) * 100).toFixed(1)}%`"></span>
                                </div>
                                <input type="range"
                                       min="5"
                                       max="100"
                                       step="1"
                                       x-model.number="rawWeights[crit.code]"
                                       x-on:input.debounce.200ms="runSimulation()"
                                       class="swiss-range">
                            </div>
                        </template>
                    </div>

                    {{-- Threshold Sliders --}}
                    <div class="pt-4 border-t border-slate-100 space-y-3.5">
                        <div class="text-xs font-bold text-slate-900">Batas Skor Minimal Tempo Pembayaran</div>
                        <div>
                            <div class="flex justify-between text-xs mb-1.5">
                                <span class="font-semibold text-emerald-700">Minimal Net 30 Hari</span>
                                <span class="font-mono-tabular font-bold text-slate-900" x-text="Number(thresholds.net_30).toFixed(2)"></span>
                            </div>
                            <input type="range" min="0.55" max="0.95" step="0.01"
                                   x-model.number="thresholds.net_30"
                                   x-on:input.debounce.200ms="runSimulation()"
                                   class="swiss-range">
                        </div>
                        <div>
                            <div class="flex justify-between text-xs mb-1.5">
                                <span class="font-semibold text-amber-700">Minimal Net 14 Hari</span>
                                <span class="font-mono-tabular font-bold text-slate-900" x-text="Number(thresholds.net_14).toFixed(2)"></span>
                            </div>
                            <input type="range" min="0.35" max="0.85" step="0.01"
                                   x-model.number="thresholds.net_14"
                                   x-on:input.debounce.200ms="runSimulation()"
                                   class="swiss-range">
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- RIGHT PANEL: BEFORE VS AFTER & PORTFOLIO IMPACT --}}
        <div class="lg:col-span-7 min-w-0 space-y-5">

            {{-- Customer Comparison Card --}}
            <template x-if="mode === 'customer' && result?.target_comparison">
                <div class="bg-blue-50/70 border border-blue-200 rounded-xl p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="text-xs font-semibold text-blue-700">Hasil Simulasi Pelanggan</span>
                            <h3 class="text-base font-bold text-slate-900">
                                <span class="font-mono-tabular" x-text="result.target_comparison.code"></span>
                                &mdash;
                                <span x-text="result.target_comparison.name"></span>
                            </h3>
                        </div>
                        <span x-show="loading" class="text-xs font-semibold text-blue-700">Menghitung...</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="bg-white rounded-xl border border-slate-200 p-4">
                            <div class="text-xs text-slate-500">Perubahan Peringkat</div>
                            <div class="mt-1.5 flex items-baseline gap-2 font-mono-tabular">
                                <span class="text-sm text-slate-400 line-through" x-text="`#${result.target_comparison.before.rank}`"></span>
                                <span class="text-xl font-bold text-slate-900" x-text="`#${result.target_comparison.after.rank}`"></span>
                                <span x-show="result.target_comparison.rank_delta !== 0"
                                      :class="result.target_comparison.rank_delta > 0 ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-rose-700 bg-rose-50 border-rose-200'"
                                      class="text-[11px] font-bold px-1.5 py-0.5 rounded-md border"
                                      x-text="result.target_comparison.rank_delta > 0 ? `+${result.target_comparison.rank_delta}` : result.target_comparison.rank_delta"></span>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl border border-slate-200 p-4">
                            <div class="text-xs text-slate-500">Skor Kelayakan Baru</div>
                            <div class="mt-1.5 flex items-baseline gap-2 font-mono-tabular">
                                <span class="text-xl font-bold text-slate-900" x-text="result.target_comparison.after.preference_score.toFixed(4)"></span>
                                <span x-show="result.target_comparison.score_delta !== 0"
                                      :class="result.target_comparison.score_delta > 0 ? 'text-emerald-700' : 'text-rose-700'"
                                      class="text-xs font-bold"
                                      x-text="`${result.target_comparison.score_delta > 0 ? '+' : ''}${result.target_comparison.score_delta.toFixed(4)}`"></span>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl border border-slate-200 p-4">
                            <div class="text-xs text-slate-500">Rekomendasi Tempo</div>
                            <div class="mt-2 flex items-center gap-2 font-mono-tabular">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold opacity-70"
                                      :class="topClass(result.target_comparison.before.recommended_top)"
                                      x-text="result.target_comparison.before.recommended_top"></span>
                                <span class="text-slate-400 text-xs">&rarr;</span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold"
                                      :class="topClass(result.target_comparison.after.recommended_top)"
                                      x-text="result.target_comparison.after.recommended_top"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            {{-- Portfolio Distribution Impact --}}
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-2xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Dampak pada Populasi Pelanggan</h2>
                        <p class="text-xs text-slate-500">Perbandingan distribusi rekomendasi Aktual vs Simulasi</p>
                    </div>
                    <span class="font-mono-tabular text-xs px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-800 font-semibold">
                        <strong x-text="result?.flipped_count ?? 0"></strong> Berubah Status
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-3.5">
                    <div class="p-4 rounded-xl status-net30">
                        <div class="text-xs font-semibold">Net 30 Hari</div>
                        <div class="mt-1.5 flex items-baseline justify-between font-mono-tabular">
                            <span class="text-2xl font-bold" x-text="result?.simulated_summary.net_30 ?? baselineSummary.net_30"></span>
                            <span class="text-[11px] font-medium" x-text="formatDelta((result?.simulated_summary.net_30 ?? baselineSummary.net_30) - baselineSummary.net_30)"></span>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl status-net14">
                        <div class="text-xs font-semibold">Net 14 Hari</div>
                        <div class="mt-1.5 flex items-baseline justify-between font-mono-tabular">
                            <span class="text-2xl font-bold" x-text="result?.simulated_summary.net_14 ?? baselineSummary.net_14"></span>
                            <span class="text-[11px] font-medium" x-text="formatDelta((result?.simulated_summary.net_14 ?? baselineSummary.net_14) - baselineSummary.net_14)"></span>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl status-cbd">
                        <div class="text-xs font-semibold">CBD (Tunai)</div>
                        <div class="mt-1.5 flex items-baseline justify-between font-mono-tabular">
                            <span class="text-2xl font-bold" x-text="result?.simulated_summary.cbd ?? baselineSummary.cbd"></span>
                            <span class="text-[11px] font-medium" x-text="formatDelta((result?.simulated_summary.cbd ?? baselineSummary.cbd) - baselineSummary.cbd)"></span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Changed / Flipped Customers Table --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70">
                    <h3 class="text-sm font-bold text-slate-900">Pelanggan yang Berubah Status / Peringkat</h3>
                    <p class="text-xs text-slate-500">Menampilkan hingga 25 pelanggan dengan perubahan signifikan akibat simulasi</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-semibold text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Pelanggan</th>
                                <th class="px-4 py-3">Peringkat</th>
                                <th class="px-4 py-3">Skor Akhir</th>
                                <th class="px-4 py-3 text-right">Perubahan Rekomendasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-if="!result || result.changed_customers.length === 0">
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-xs text-slate-500">
                                        Belum ada perubahan peringkat atau status rekomendasi. Ubah pengaturan pada panel parameter untuk mencoba skenario.
                                    </td>
                                </tr>
                            </template>
                            <template x-for="row in (result?.changed_customers ?? [])" :key="row.customer_id">
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900" x-text="row.name"></div>
                                        <div class="font-mono-tabular text-[11px] text-slate-500" x-text="row.code"></div>
                                    </td>
                                    <td class="px-4 py-3 font-mono-tabular">
                                        <span class="text-slate-400" x-text="`#${row.before_rank}`"></span>
                                        <span class="mx-1 text-slate-300">&rarr;</span>
                                        <span class="font-bold text-slate-900" x-text="`#${row.after_rank}`"></span>
                                    </td>
                                    <td class="px-4 py-3 font-mono-tabular">
                                        <span class="font-semibold text-slate-900" x-text="row.after_score.toFixed(4)"></span>
                                        <span :class="row.score_delta >= 0 ? 'text-emerald-700' : 'text-rose-700'"
                                              class="text-[11px] ml-1"
                                              x-text="`(${row.score_delta >= 0 ? '+' : ''}${row.score_delta.toFixed(4)})`"></span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono-tabular whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] opacity-75"
                                              :class="topClass(row.before_top)"
                                              x-text="row.before_top"></span>
                                        <span class="mx-1 text-slate-300">&rarr;</span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                              :class="topClass(row.after_top)"
                                              x-text="row.after_top"></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function whatIfWorkbench(config) {
        return {
            mode: 'customer',
            customers: config.customers || [],
            criteria: config.criteria || [],
            baselineSummary: config.baselineSummary,
            selectedCustomerId: config.customers?.[0]?.id ?? null,
            customerScores: { C1: 3, C2: 3, C3: 3, C4: 3, C5: 1 },
            rawWeights: {},
            thresholds: {
                net_30: Number(config.defaultThresholds?.net_30 ?? 0.80),
                net_14: Number(config.defaultThresholds?.net_14 ?? 0.60),
            },
            result: null,
            loading: false,
            errorMessage: null,

            init() {
                this.resetPolicy(false);
                this.resetCustomerScores(false);
                if (this.customers.length > 0) {
                    this.runSimulation();
                }
            },

            setMode(newMode) {
                this.mode = newMode;
                this.runSimulation();
            },

            currentBaselineCustomer() {
                return this.customers.find((c) => c.id === Number(this.selectedCustomerId)) || null;
            },

            onCustomerChange() {
                this.resetCustomerScores(true);
            },

            resetCustomerScores(triggerSim = true) {
                const cust = this.currentBaselineCustomer();
                if (cust) {
                    this.customerScores = { ...cust.scores };
                }
                if (triggerSim && this.customers.length > 0) {
                    this.runSimulation();
                }
            },

            applyCustomerPreset(type) {
                if (type === 'upgrade') {
                    this.customerScores.C2 = 5;
                    this.customerScores.C4 = 5;
                    this.customerScores.C5 = 1;
                } else if (type === 'risk') {
                    this.customerScores.C5 = 5;
                }
                this.runSimulation();
            },

            resetPolicy(triggerSim = true) {
                const weights = {};
                this.criteria.forEach((c) => {
                    weights[c.code] = Math.round(Number(c.weight) * 100);
                });
                this.rawWeights = weights;
                this.thresholds = {
                    net_30: Number(config.defaultThresholds?.net_30 ?? 0.80),
                    net_14: Number(config.defaultThresholds?.net_14 ?? 0.60),
                };
                if (triggerSim && this.customers.length > 0) {
                    this.runSimulation();
                }
            },

            applyPolicyPreset(type) {
                if (type === 'strict') {
                    this.thresholds = { net_30: 0.85, net_14: 0.65 };
                } else {
                    this.thresholds = { net_30: 0.75, net_14: 0.55 };
                }
                this.runSimulation();
            },

            normalizedWeight(code) {
                const total = Object.values(this.rawWeights).reduce((acc, v) => acc + Number(v || 0), 0);
                if (total <= 0) return 0;
                return Number(this.rawWeights[code] || 0) / total;
            },

            async runSimulation() {
                if (this.customers.length === 0) return;

                this.loading = true;
                this.errorMessage = null;

                try {
                    const response = await fetch(config.simulateUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': config.csrfToken,
                        },
                        body: JSON.stringify({
                            mode: this.mode,
                            customer_id: this.selectedCustomerId,
                            scores: this.customerScores,
                            weights: this.rawWeights,
                            thresholds: this.thresholds,
                        }),
                    });

                    const data = await response.json();
                    if (!response.ok) {
                        this.errorMessage = data.message || 'Gagal menjalankan simulasi What-If.';
                        return;
                    }

                    this.result = data;
                } catch (err) {
                    this.errorMessage = 'Terjadi kesalahan jaringan saat menjalankan simulasi.';
                } finally {
                    this.loading = false;
                }
            },

            topClass(top) {
                if (top === 'NET_30') return 'status-net30';
                if (top === 'NET_14') return 'status-net14';
                return 'status-cbd';
            },

            formatDelta(delta) {
                if (delta > 0) return `+${delta} vs asli`;
                if (delta < 0) return `${delta} vs asli`;
                return 'tetap';
            },
        };
    }
</script>
@endsection
