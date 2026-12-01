@extends('layouts.app')

@section('title', 'What-If Analysis — SPK Kredit B2B (AHP & SAW)')

@section('header_status')
    <div class="hidden md:flex items-center gap-2 px-2.5 py-1 rounded-sm border border-emerald-300 bg-[#eef7ef] text-[11px] font-mono-tabular">
        <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-700"></span>
        <span class="text-emerald-950 font-semibold">SIMULASI NON-DESTRUKTIF</span>
        <span class="text-emerald-300">|</span>
        <span class="text-emerald-900">{{ number_format($baselineSummary['total']) }} ENTITAS</span>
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
     class="space-y-5">

    {{-- Header Banner --}}
    <div class="bg-surface border border-hairline rounded-sm p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="font-mono-tabular text-[10px] uppercase tracking-wider px-2 py-0.5 rounded-xs bg-[#eef7ef] text-emerald-900 border border-emerald-200 font-semibold">
                    04 &middot; What-If Analysis
                </span>
                <span class="font-mono-tabular text-[11px] text-muted">
                    Sesi AHP: <strong class="text-ink">{{ $activeSession->name }}</strong>
                </span>
            </div>
            <h1 class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-ink">
                Simulasi Sensitivitas &amp; Skenario Kredit B2B
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-muted max-w-3xl">
                Uji perubahan skor kriteria pelanggan atau simulasi bobot kebijakan &amp; ambang batas <span class="font-mono-tabular text-ink">NET_30 / NET_14 / CBD</span> tanpa mengubah data produksi.
            </p>
        </div>

        {{-- Mode Switcher --}}
        <div class="inline-flex p-1 rounded-sm border border-hairline bg-canvas shrink-0 self-start lg:self-center">
            <button type="button"
                    x-on:click="setMode('customer')"
                    :class="mode === 'customer' ? 'bg-zinc-950 text-white shadow-2xs' : 'text-muted hover:text-ink'"
                    class="px-3.5 py-2 rounded-xs text-xs font-semibold transition-colors cursor-pointer">
                Simulasi Per Pelanggan
            </button>
            <button type="button"
                    x-on:click="setMode('portfolio')"
                    :class="mode === 'portfolio' ? 'bg-zinc-950 text-white shadow-2xs' : 'text-muted hover:text-ink'"
                    class="px-3.5 py-2 rounded-xs text-xs font-semibold transition-colors cursor-pointer">
                Sensitivitas Bobot &amp; Threshold
            </button>
        </div>
    </div>

    {{-- Beginner-Friendly Guide (Collapsible) --}}
    <div x-data="{ showGuide: true }" class="bg-[#eef7ef]/70 border border-emerald-200/80 rounded-sm overflow-hidden">
        <div class="px-5 py-3 flex items-center justify-between gap-3 border-b border-emerald-200/60 bg-[#eef7ef]">
            <div class="flex items-center gap-2.5">
                <span class="w-5 h-5 rounded-xs bg-zinc-950 text-white font-mono-tabular text-[11px] font-bold flex items-center justify-center">?</span>
                <div>
                    <h2 class="text-xs sm:text-sm font-bold text-ink">Panduan Pemula: Apa itu What-If Analysis &amp; Cara Pakainya di SPK Ini</h2>
                </div>
            </div>
            <button type="button"
                    x-on:click="showGuide = !showGuide"
                    class="px-2.5 py-1 rounded-xs border border-emerald-300 bg-white text-[11px] font-mono-tabular font-semibold text-emerald-950 hover:bg-emerald-50 transition-colors cursor-pointer"
                    x-text="showGuide ? 'Sembunyikan Panduan' : 'Tampilkan Panduan'">
            </button>
        </div>

        <div x-show="showGuide" x-transition class="p-5 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                {{-- Card 1: Pengertian --}}
                <div class="bg-white border border-zinc-900/10 rounded-sm p-4 space-y-1.5">
                    <div class="font-mono-tabular text-[10px] font-bold uppercase tracking-wider text-emerald-800">01 &middot; Konsep Dasar</div>
                    <h3 class="text-xs font-bold text-ink">Apa itu What-If Analysis?</h3>
                    <p class="text-[11px] text-muted leading-relaxed">
                        Artinya <strong class="text-ink">&ldquo;Bagaimana Jika...&rdquo;</strong>. Fitur ini adalah <strong class="text-ink">ruang uji coba (simulasi)</strong> untuk menebak dampak sebelum mengambil keputusan nyata. Anda bebas mengotak-atik angka di sini tanpa takut merusak data asli di database.
                    </p>
                </div>

                {{-- Card 2: Mode 1 vs Mode 2 --}}
                <div class="bg-white border border-zinc-900/10 rounded-sm p-4 space-y-1.5">
                    <div class="font-mono-tabular text-[10px] font-bold uppercase tracking-wider text-emerald-800">02 &middot; Penerapan di SPK</div>
                    <h3 class="text-xs font-bold text-ink">Dua Cara Simulasi</h3>
                    <p class="text-[11px] text-muted leading-relaxed">
                        <strong class="text-ink">1. Per Pelanggan:</strong> Uji skenario 1 entitas (misal: <em>&ldquo;Bagaimana jika dokumen pelanggan ini lengkap semua?&rdquo;</em>).<br>
                        <strong class="text-ink">2. Bobot &amp; Threshold:</strong> Uji kebijakan perusahaan ke seluruh pelanggan sekaligus (misal: memperketat syarat <span class="font-mono-tabular">NET_30</span>).
                    </p>
                </div>

                {{-- Card 3: Cara Membaca Hasil --}}
                <div class="bg-white border border-zinc-900/10 rounded-sm p-4 space-y-1.5">
                    <div class="font-mono-tabular text-[10px] font-bold uppercase tracking-wider text-emerald-800">03 &middot; Cara Baca Hasil</div>
                    <h3 class="text-xs font-bold text-ink">Benefit, Cost &amp; Skor V</h3>
                    <p class="text-[11px] text-muted leading-relaxed">
                        <span class="font-mono-tabular text-emerald-800 font-semibold">BENEFIT</span>: makin besar skor (5), makin bagus.<br>
                        <span class="font-mono-tabular text-rose-800 font-semibold">COST</span> (Risiko): makin kecil skor (1), makin bagus.<br>
                        <strong class="text-ink">Skor V</strong> (<span class="font-mono-tabular">0–1</span>) menentukan apakah klien dapat tempo <span class="font-mono-tabular">NET_30</span>, <span class="font-mono-tabular">NET_14</span>, atau tunai (<span class="font-mono-tabular">CBD</span>).
                    </p>
                </div>
            </div>

            <div class="px-3.5 py-2.5 rounded-sm bg-white/90 border border-hairline text-[11px] text-muted flex flex-wrap items-center justify-between gap-2">
                <span>
                    <strong class="text-ink">Contoh Cepat:</strong> Pilih mode <em>Simulasi Per Pelanggan</em> &rarr; pilih pelanggan berstatus <span class="font-mono-tabular text-rose-700 font-semibold">CBD</span> &rarr; klik tombol <strong class="text-ink">&ldquo;Simulasi Perbaikan Skor&rdquo;</strong> untuk melihat bagaimana statusnya bisa naik ke <span class="font-mono-tabular text-emerald-700 font-semibold">NET_30</span>.
                </span>
                <span class="font-mono-tabular text-[10px] text-emerald-800 font-semibold">100% AMAN &middot; TIDAK MENGUBAH DATA ASLI</span>
            </div>
        </div>
    </div>

    {{-- Error Alert --}}
    <div x-show="errorMessage" x-cloak class="px-4 py-3 rounded-sm border border-rose-300 bg-rose-50 text-rose-900 text-xs font-medium flex items-center justify-between">
        <span x-text="errorMessage"></span>
        <button type="button" x-on:click="errorMessage = null" class="font-mono-tabular text-[11px] underline cursor-pointer">TUTUP</button>
    </div>

    {{-- Main Workbench Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        {{-- LEFT PANEL: SCENARIO CONTROLS --}}
        <div class="lg:col-span-5 bg-surface border border-hairline rounded-sm p-5 space-y-5">

            {{-- MODE 1: CUSTOMER SCENARIO CONTROLS --}}
            <template x-if="mode === 'customer'">
                <div class="space-y-5">
                    <div class="flex items-center justify-between border-b border-hairline pb-3">
                        <div>
                            <h2 class="text-sm font-bold text-ink">Parameter Pelanggan</h2>
                            <p class="text-[11px] text-muted">Pilih entitas dan ubah skor kriteria (1–5)</p>
                        </div>
                        <button type="button"
                                x-on:click="resetCustomerScores()"
                                class="px-2.5 py-1 rounded-xs border border-hairline bg-canvas hover:bg-subtle text-[11px] font-medium text-ink transition-colors cursor-pointer">
                            Reset Aktual
                        </button>
                    </div>

                    <div>
                        <label for="whatif-customer" class="block text-xs font-semibold text-ink mb-1.5">Pilih Pelanggan</label>
                        <select id="whatif-customer"
                                x-model.number="selectedCustomerId"
                                x-on:change="onCustomerChange()"
                                class="w-full px-3 py-2 text-xs bg-canvas border border-hairline rounded-sm text-ink focus:bg-surface focus:outline-none focus:border-zinc-950">
                            <template x-for="cust in customers" :key="cust.id">
                                <option :value="cust.id" x-text="`#${cust.rank} · ${cust.code} — ${cust.name} (${cust.recommended_top})`"></option>
                            </template>
                        </select>
                    </div>

                    {{-- Quick Customer Presets --}}
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button"
                                x-on:click="applyCustomerPreset('upgrade')"
                                class="px-2.5 py-1 rounded-xs border border-emerald-300 bg-emerald-50 text-emerald-900 text-[11px] font-medium hover:bg-emerald-100 cursor-pointer">
                            Simulasi Perbaikan Skor (C2=5, C4=5)
                        </button>
                        <button type="button"
                                x-on:click="applyCustomerPreset('risk')"
                                class="px-2.5 py-1 rounded-xs border border-rose-300 bg-rose-50 text-rose-900 text-[11px] font-medium hover:bg-rose-100 cursor-pointer">
                            Simulasi Risiko Fraud (C5=5)
                        </button>
                    </div>

                    {{-- C1..C5 Score Buttons --}}
                    <div class="space-y-3.5">
                        <template x-for="crit in criteria" :key="crit.code">
                            <div class="p-3 rounded-sm bg-canvas border border-hairline">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <div class="min-w-0">
                                        <span class="font-mono-tabular text-[11px] font-bold text-ink" x-text="crit.code"></span>
                                        <span class="text-xs font-medium text-ink ml-1" x-text="crit.name"></span>
                                    </div>
                                    <span class="font-mono-tabular text-[10px] px-1.5 py-0.5 rounded-xs border"
                                          :class="crit.type === 'cost' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'"
                                          x-text="crit.type === 'cost' ? 'COST' : 'BENEFIT'"></span>
                                </div>

                                <div class="grid grid-cols-5 gap-1.5">
                                    <template x-for="val in [1, 2, 3, 4, 5]" :key="val">
                                        <button type="button"
                                                x-on:click="customerScores[crit.code] = val; runSimulation()"
                                                :class="customerScores[crit.code] === val
                                                    ? 'bg-zinc-950 text-white border-zinc-950 font-bold'
                                                    : 'bg-surface text-ink border-hairline hover:border-zinc-400'"
                                                class="py-1.5 rounded-xs border text-xs font-mono-tabular transition-colors cursor-pointer"
                                                x-text="val"></button>
                                    </template>
                                </div>

                                <div class="mt-1.5 flex items-center justify-between text-[10px] font-mono-tabular text-muted">
                                    <span>Aktual: <strong class="text-ink" x-text="currentBaselineCustomer()?.scores[crit.code] ?? '-'"></strong></span>
                                    <span>Simulasi: <strong class="text-emerald-700" x-text="customerScores[crit.code]"></strong></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            {{-- MODE 2: PORTFOLIO WEIGHT & THRESHOLD CONTROLS --}}
            <template x-if="mode === 'portfolio'">
                <div class="space-y-5">
                    <div class="flex items-center justify-between border-b border-hairline pb-3">
                        <div>
                            <h2 class="text-sm font-bold text-ink">Bobot &amp; Ambang Batas Kebijakan</h2>
                            <p class="text-[11px] text-muted">Otomatis dinormalisasi ke total 100%</p>
                        </div>
                        <button type="button"
                                x-on:click="resetPolicy()"
                                class="px-2.5 py-1 rounded-xs border border-hairline bg-canvas hover:bg-subtle text-[11px] font-medium text-ink transition-colors cursor-pointer">
                            Reset AHP Aktif
                        </button>
                    </div>

                    {{-- Quick Policy Presets --}}
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button"
                                x-on:click="applyPolicyPreset('strict')"
                                class="px-2.5 py-1 rounded-xs border border-amber-300 bg-amber-50 text-amber-900 text-[11px] font-medium hover:bg-amber-100 cursor-pointer">
                            Kebijakan Ketat (0.85 / 0.65)
                        </button>
                        <button type="button"
                                x-on:click="applyPolicyPreset('growth')"
                                class="px-2.5 py-1 rounded-xs border border-emerald-300 bg-emerald-50 text-emerald-900 text-[11px] font-medium hover:bg-emerald-100 cursor-pointer">
                            Ekspansi Kredit (0.75 / 0.55)
                        </button>
                    </div>

                    {{-- Weight Sliders --}}
                    <div class="space-y-3.5">
                        <template x-for="crit in criteria" :key="crit.code">
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="font-medium text-ink">
                                        <span class="font-mono-tabular font-bold" x-text="crit.code"></span>
                                        <span x-text="crit.name"></span>
                                    </span>
                                    <span class="font-mono-tabular font-bold text-emerald-800"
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
                    <div class="pt-4 border-t border-hairline space-y-3.5">
                        <div class="text-xs font-bold text-ink">Ambang Batas Term of Payment</div>
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-emerald-800">Minimal Skor NET_30</span>
                                <span class="font-mono-tabular font-bold text-ink" x-text="Number(thresholds.net_30).toFixed(2)"></span>
                            </div>
                            <input type="range" min="0.55" max="0.95" step="0.01"
                                   x-model.number="thresholds.net_30"
                                   x-on:input.debounce.200ms="runSimulation()"
                                   class="swiss-range">
                        </div>
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-amber-800">Minimal Skor NET_14</span>
                                <span class="font-mono-tabular font-bold text-ink" x-text="Number(thresholds.net_14).toFixed(2)"></span>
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
        <div class="lg:col-span-7 space-y-5">

            {{-- Customer Comparison Card (Visible in Customer Mode) --}}
            <template x-if="mode === 'customer' && result?.target_comparison">
                <div class="bg-[#eef7ef] border border-emerald-200/80 rounded-sm p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-mono-tabular text-[10px] uppercase tracking-wider text-emerald-900 font-semibold">Hasil Simulasi Entitas</span>
                            <h3 class="text-base font-bold text-ink">
                                <span class="font-mono-tabular" x-text="result.target_comparison.code"></span>
                                &mdash;
                                <span x-text="result.target_comparison.name"></span>
                            </h3>
                        </div>
                        <span x-show="loading" class="font-mono-tabular text-[11px] text-emerald-800">Menghitung...</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        {{-- Rank Delta --}}
                        <div class="bg-white rounded-sm border border-zinc-900/10 p-4">
                            <div class="text-[11px] font-mono-tabular text-muted">Peringkat Portofolio</div>
                            <div class="mt-1.5 flex items-baseline gap-2 font-mono-tabular">
                                <span class="text-sm text-muted line-through" x-text="`#${result.target_comparison.before.rank}`"></span>
                                <span class="text-xl font-bold text-ink" x-text="`#${result.target_comparison.after.rank}`"></span>
                                <span x-show="result.target_comparison.rank_delta !== 0"
                                      :class="result.target_comparison.rank_delta > 0 ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-rose-700 bg-rose-50 border-rose-200'"
                                      class="text-[10px] font-bold px-1.5 py-0.5 rounded-xs border"
                                      x-text="result.target_comparison.rank_delta > 0 ? `+${result.target_comparison.rank_delta}` : result.target_comparison.rank_delta"></span>
                            </div>
                        </div>

                        {{-- Preference Score V Delta --}}
                        <div class="bg-white rounded-sm border border-zinc-900/10 p-4">
                            <div class="text-[11px] font-mono-tabular text-muted">Skor Preferensi SAW (V)</div>
                            <div class="mt-1.5 flex items-baseline gap-2 font-mono-tabular">
                                <span class="text-xl font-bold text-ink" x-text="result.target_comparison.after.preference_score.toFixed(4)"></span>
                                <span x-show="result.target_comparison.score_delta !== 0"
                                      :class="result.target_comparison.score_delta > 0 ? 'text-emerald-700' : 'text-rose-700'"
                                      class="text-[11px] font-bold"
                                      x-text="`${result.target_comparison.score_delta > 0 ? '+' : ''}${result.target_comparison.score_delta.toFixed(4)}`"></span>
                            </div>
                        </div>

                        {{-- Recommended ToP Delta --}}
                        <div class="bg-white rounded-sm border border-zinc-900/10 p-4">
                            <div class="text-[11px] font-mono-tabular text-muted">Rekomendasi ToP</div>
                            <div class="mt-2 flex items-center gap-2 font-mono-tabular">
                                <span class="px-2 py-0.5 rounded-xs text-[10px] font-semibold opacity-70"
                                      :class="topClass(result.target_comparison.before.recommended_top)"
                                      x-text="result.target_comparison.before.recommended_top"></span>
                                <span class="text-muted text-xs">&rarr;</span>
                                <span class="px-2.5 py-0.5 rounded-xs text-xs font-bold"
                                      :class="topClass(result.target_comparison.after.recommended_top)"
                                      x-text="result.target_comparison.after.recommended_top"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            {{-- Portfolio Distribution Impact --}}
            <div class="bg-surface border border-hairline rounded-sm p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-hairline pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-ink">Dampak Distribusi Portofolio</h2>
                        <p class="text-[11px] text-muted">Perbandingan jumlah entitas Aktual vs Simulasi</p>
                    </div>
                    <span class="font-mono-tabular text-[11px] px-2 py-0.5 rounded-xs bg-canvas border border-hairline text-ink">
                        <strong x-text="result?.flipped_count ?? 0"></strong> Status Berubah
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div class="p-3.5 rounded-sm status-net30">
                        <div class="text-[10px] font-mono-tabular font-semibold uppercase">NET_30</div>
                        <div class="mt-1 flex items-baseline justify-between font-mono-tabular">
                            <span class="text-xl font-bold" x-text="result?.simulated_summary.net_30 ?? baselineSummary.net_30"></span>
                            <span class="text-[11px]" x-text="formatDelta((result?.simulated_summary.net_30 ?? baselineSummary.net_30) - baselineSummary.net_30)"></span>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-sm status-net14">
                        <div class="text-[10px] font-mono-tabular font-semibold uppercase">NET_14</div>
                        <div class="mt-1 flex items-baseline justify-between font-mono-tabular">
                            <span class="text-xl font-bold" x-text="result?.simulated_summary.net_14 ?? baselineSummary.net_14"></span>
                            <span class="text-[11px]" x-text="formatDelta((result?.simulated_summary.net_14 ?? baselineSummary.net_14) - baselineSummary.net_14)"></span>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-sm status-cbd">
                        <div class="text-[10px] font-mono-tabular font-semibold uppercase">CBD</div>
                        <div class="mt-1 flex items-baseline justify-between font-mono-tabular">
                            <span class="text-xl font-bold" x-text="result?.simulated_summary.cbd ?? baselineSummary.cbd"></span>
                            <span class="text-[11px]" x-text="formatDelta((result?.simulated_summary.cbd ?? baselineSummary.cbd) - baselineSummary.cbd)"></span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Changed / Flipped Customers Table --}}
            <div class="bg-surface border border-hairline rounded-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-hairline flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-ink">Entitas Terdampak Simulasi</h3>
                        <p class="text-[11px] text-muted">Menampilkan hingga 25 entitas dengan perubahan status ToP atau peringkat</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-canvas border-b border-hairline text-[10px] font-mono-tabular uppercase text-muted">
                            <tr>
                                <th class="px-4 py-2.5">Entitas</th>
                                <th class="px-4 py-2.5">Rank</th>
                                <th class="px-4 py-2.5">Skor V</th>
                                <th class="px-4 py-2.5 text-right">Perubahan ToP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline">
                            <template x-if="!result || result.changed_customers.length === 0">
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-xs text-muted">
                                        Belum ada perubahan peringkat atau status ToP dibanding kondisi aktual. Ubah parameter di sebelah kiri untuk melihat simulasi.
                                    </td>
                                </tr>
                            </template>
                            <template x-for="row in (result?.changed_customers ?? [])" :key="row.customer_id">
                                <tr class="hover:bg-canvas transition-colors">
                                    <td class="px-4 py-2.5">
                                        <div class="font-semibold text-ink" x-text="row.name"></div>
                                        <div class="font-mono-tabular text-[10px] text-muted" x-text="row.code"></div>
                                    </td>
                                    <td class="px-4 py-2.5 font-mono-tabular">
                                        <span class="text-muted" x-text="`#${row.before_rank}`"></span>
                                        <span class="mx-1 text-zinc-400">&rarr;</span>
                                        <span class="font-bold text-ink" x-text="`#${row.after_rank}`"></span>
                                    </td>
                                    <td class="px-4 py-2.5 font-mono-tabular">
                                        <span class="font-semibold text-ink" x-text="row.after_score.toFixed(4)"></span>
                                        <span :class="row.score_delta >= 0 ? 'text-emerald-700' : 'text-rose-700'"
                                              class="text-[10px] ml-1"
                                              x-text="`(${row.score_delta >= 0 ? '+' : ''}${row.score_delta.toFixed(4)})`"></span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono-tabular whitespace-nowrap">
                                        <span class="px-1.5 py-0.5 rounded-xs text-[10px] opacity-75"
                                              :class="topClass(row.before_top)"
                                              x-text="row.before_top"></span>
                                        <span class="mx-1 text-zinc-400">&rarr;</span>
                                        <span class="px-2 py-0.5 rounded-xs text-[10px] font-bold"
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
                if (delta > 0) return `+${delta} vs aktual`;
                if (delta < 0) return `${delta} vs aktual`;
                return 'tetap';
            },
        };
    }
</script>
@endsection
