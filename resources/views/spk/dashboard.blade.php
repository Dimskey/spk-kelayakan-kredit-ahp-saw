@extends('layouts.app')

@section('title', 'Ringkasan & Peringkat Kredit — SPK Kredit B2B')

@section('header_status')
    <div class="hidden xl:inline-flex items-center gap-2 px-3 py-1.5 rounded-full border border-slate-200 bg-slate-50 text-xs text-slate-600 whitespace-nowrap shrink-0"
         title="Status konsistensi pembobotan AHP dan jumlah pelanggan yang dievaluasi">
        <span class="inline-block w-2 h-2 rounded-full shrink-0 {{ $activeSession->is_consistent ? 'bg-blue-500' : 'bg-rose-500' }}"></span>
        <span>CR <strong class="font-mono-tabular font-semibold text-slate-900">{{ number_format($activeSession->cr, 4) }}</strong></span>
        <span class="text-slate-300">&bull;</span>
        <span><strong class="text-slate-900 font-mono-tabular">{{ $criteria->count() }}</strong> Kriteria</span>
        <span class="text-slate-300">&bull;</span>
        <span><strong class="text-slate-900 font-mono-tabular">{{ number_format($macro['total'], 0, ',', '.') }}</strong> Pelanggan</span>
    </div>
@endsection

@php
    $isAdmin = auth()->check() && auth()->user()->isAdmin();
@endphp

@section('nav_actions')
    @if ($isAdmin && ! $selectedHistory)
        <button type="button"
                onclick="window.dispatchEvent(new CustomEvent('open-history-modal'))"
                title="Simpan hasil perhitungan saat ini sebagai arsip history"
                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition-colors cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0z" />
            </svg>
            <span>Simpan History</span>
        </button>
    @elseif ($selectedHistory)
        <a href="{{ route('spk.dashboard') }}"
           x-on:click.prevent="window.dispatchEvent(new CustomEvent('dashboard-navigate', { detail: { url: $el.href } }))"
           class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 transition-colors">
            &larr; Kembali ke Data Aktif
        </a>
    @endif

    @if ($isAdmin)
        <button type="button"
                onclick="window.dispatchEvent(new CustomEvent('open-csv-modal'))"
                title="Unggah file CSV pelanggan baru atau sinkronkan ulang data"
                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition-colors cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
            </svg>
            <span>Impor / Sinkronkan CSV</span>
        </button>
    @endif

    <div x-data="{ exportOpen: false }"
         x-on:click.outside="exportOpen = false"
         x-on:keydown.escape.window="exportOpen = false"
         class="relative">
        <button type="button"
                x-on:click="exportOpen = !exportOpen"
                aria-haspopup="true"
                :aria-expanded="exportOpen.toString()"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold rounded-lg bg-blue-700 hover:bg-blue-800 text-white shadow-2xs transition-colors cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            <span>Ekspor Hasil</span>
            <svg class="w-3.5 h-3.5 transition-transform" :class="exportOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div x-show="exportOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="absolute right-0 mt-2 w-64 bg-white border border-slate-200 rounded-xl shadow-lg py-1.5 z-50">
            <a href="{{ route('spk.export.csv', request()->query()) }}"
               x-on:click="exportOpen = false"
               class="block px-4 py-2.5 text-xs hover:bg-slate-50 transition-colors">
                <div class="font-semibold text-slate-900">Unduh Data Excel / CSV (.csv)</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Daftar peringkat &amp; skor seluruh pelanggan</div>
            </a>
            <div class="my-1 border-t border-slate-100"></div>
            <a href="{{ route('spk.export.pdf', request()->query()) }}"
               x-on:click="exportOpen = false"
               class="block px-4 py-2.5 text-xs hover:bg-blue-50/70 transition-colors">
                <div class="font-semibold text-blue-800">Unduh Laporan Lengkap (.pdf)</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Ringkasan eksekutif, bobot AHP &amp; ranking</div>
            </a>
        </div>
    </div>
@endsection

@section('content')
@php
    $criteriaPayload = $criteria->map(fn ($c) => [
        'code' => $c->code,
        'name' => $c->name,
        'type' => $c->type,
        'weight' => (float) $c->weight,
    ])->values();

    $pageCustomersPayload = $assessments->getCollection()->map(function ($a) use ($criteria) {
        $scores = [];
        $normalized = [];
        $weighted = [];
        foreach ($criteria as $criterion) {
            $code = $criterion->code;
            $raw = $a->getScoreFor($code) ?? 0;
            $scores[$code] = floor($raw) == $raw ? (int) $raw : $raw;
            $normalized[$code] = $a->getNormalizedFor($code);
            $weighted[$code] = $a->getWeightedFor($code);
        }

        return [
            'id' => $a->customer->id,
            'code' => $a->customer->customer_code,
            'name' => $a->customer->customer_name,
            'entity' => strtoupper($a->customer->business_entity ?: '-'),
            'entity_name' => $a->customer->business_entity_name,
            'customer_type' => strtoupper($a->customer->customer_type ?: '-'),
            'current_term' => $a->customer->current_payment_term ?: '-',
            'rank' => $a->rank,
            'preference_score' => (float) $a->preference_score,
            'recommended_top' => $a->recommended_top,
            'scores' => $scores,
            'normalized' => $normalized,
            'weighted' => $weighted,
        ];
    })->values();

    $hasMatrixA = in_array('C1', $activeCodes, true);
    $hasMatrixB = in_array('C4', $activeCodes, true) && in_array('C5', $activeCodes, true);
    $baseQuery = $selectedHistory ? ['history_id' => $selectedHistory->id] : [];
@endphp

<div x-data="spkDashboard()"
     x-on:keydown.window="handleGlobalKeydown($event)"
     x-on:open-csv-modal.window="modalError = null; csvModalOpen = true"
     x-on:open-history-modal.window="modalError = null; historyModalOpen = true"
     x-on:dashboard-navigate.window="loadUrl($event.detail.url)"
     class="space-y-6">

    <div x-show="navLoading" x-cloak class="fixed top-0 left-0 right-0 z-50 h-0.5 bg-blue-600 animate-pulse"></div>

    <div id="dashboard-live-region"
         x-on:click="handleLiveClick($event)"
         :class="navLoading ? 'opacity-65 pointer-events-none transition-opacity duration-150' : 'transition-opacity duration-150'"
         class="space-y-6">

    @if (session('status'))
        <div class="border border-blue-200 bg-blue-50 text-blue-900 px-4 py-3 rounded-xl text-sm font-medium flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-2 h-2 rounded-full bg-blue-600 shrink-0"></span>
                <span>{{ session('status') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-xs font-semibold text-blue-700 hover:text-blue-950 cursor-pointer">Tutup</button>
        </div>
    @endif

    @if ($errors->any())
        <div data-flash-error="1" class="border border-rose-200 bg-rose-50 text-rose-900 px-4 py-3 rounded-xl text-sm font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- SECTION 1: RINGKASAN PORTOFOLIO --}}
    <section aria-label="Ringkasan Portofolio Kredit" class="space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200/80 text-[11px] font-semibold text-blue-800">
                    Ringkasan Portofolio
                </div>
                <h1 class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                    Dashboard Kelayakan Kredit Pelanggan B2B
                </h1>
                <p class="mt-1 text-sm text-slate-600 max-w-2xl">
                    Pantau rekomendasi metode pembayaran (<strong class="font-semibold text-slate-800">Net 30 Hari</strong>, <strong class="font-semibold text-slate-800">Net 14 Hari</strong>, atau <strong class="font-semibold text-slate-800">Tunai / CBD</strong>) berdasarkan kelengkapan dokumen dan profil risiko pelanggan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 bg-white border border-slate-200 rounded-xl px-4 py-2.5 shadow-2xs">
                <form method="GET" action="{{ route('spk.dashboard') }}" x-on:submit.prevent="submitFilterForm($event)" class="flex items-center gap-2">
                    <label for="history_id_select" class="text-xs font-semibold text-slate-600 whitespace-nowrap">
                        Periode Data:
                    </label>
                    <select id="history_id_select"
                            name="history_id"
                            x-on:change="selectHistory($event.target.value)"
                            class="py-1.5 px-3 text-xs bg-slate-50 border rounded-lg text-slate-800 focus:outline-none focus:border-blue-600 max-w-[260px] {{ $selectedHistory ? 'border-amber-400 bg-amber-50/50 font-semibold' : 'border-slate-200' }}">
                        <option value="" @selected(! $selectedHistory)>Data Aktif Saat Ini (Live)</option>
                        @foreach ($histories as $hist)
                            <option value="{{ $hist->id }}" @selected($selectedHistory && (int) $selectedHistory->id === (int) $hist->id)>
                                {{ $hist->name }} — {{ $hist->saved_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB ({{ $hist->total_customers }} pelanggan)
                            </option>
                        @endforeach
                    </select>
                </form>

                <div class="flex flex-wrap items-center gap-2.5 text-xs pt-1 sm:pt-0 sm:pl-3 sm:border-l sm:border-slate-200">
                    <span class="text-slate-500">Kebijakan: <strong class="text-slate-800 font-semibold">{{ $activeSession->name }}</strong></span>
                    <a href="{{ route('spk.ahp.inspector') }}" class="text-blue-700 hover:text-blue-900 font-semibold whitespace-nowrap">
                        Atur Bobot &rarr;
                    </a>
                </div>
            </div>
        </div>

        @if ($selectedHistory)
            <div class="border border-amber-300 bg-amber-50/80 text-amber-950 px-4 py-3.5 rounded-xl text-xs flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-0.5">
                    <div class="text-sm font-semibold">
                        Mode History Dashboard SAW: <span class="underline">{{ $selectedHistory->name }}</span>
                        <span class="font-normal text-amber-800 ml-1 text-xs">(Disimpan {{ $selectedHistory->saved_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB)</span>
                    </div>
                    <div class="text-xs text-amber-900">
                        Sedang melihat arsip perhitungan tersimpan. Data aktif utama pada sistem tidak berubah.
                        @if ($selectedHistory->notes)
                            <span class="ml-1">&middot; Catatan: <em>{{ $selectedHistory->notes }}</em></span>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('spk.dashboard') }}"
                       class="px-3 py-1.5 rounded-lg bg-white border border-amber-300 text-amber-950 hover:bg-amber-100 font-semibold transition-colors">
                        Kembali ke Data Aktif
                    </a>
                    @if ($isAdmin)
                        <form method="POST"
                              action="{{ route('spk.histories.destroy', $selectedHistory) }}"
                              x-on:submit.prevent="submitActionForm($event, 'Yakin ingin menghapus history perhitungan ini secara permanen?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg bg-rose-50 border border-rose-300 text-rose-800 hover:bg-rose-100 font-semibold transition-colors cursor-pointer">
                                Hapus History
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        {{-- 5 KPI Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3.5">
            {{-- Card 1: Total Pelanggan --}}
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs flex flex-col justify-between">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-600">Total Pelanggan</span>
                    <span class="p-1.5 rounded-lg bg-slate-100 text-slate-600 shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-bold font-mono-tabular text-slate-900">{{ number_format($macro['total'], 0, ',', '.') }}</span>
                    <span class="text-[11px] text-slate-500 whitespace-nowrap">Avg: <strong class="font-mono-tabular text-slate-700">{{ number_format($macro['avg_score'], 2) }}</strong></span>
                </div>
                <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500 whitespace-nowrap gap-2">
                    <span>Min: <strong class="font-mono-tabular text-slate-700">{{ number_format($macro['min_score'], 2) }}</strong></span>
                    <span>Maks: <strong class="font-mono-tabular text-slate-700">{{ number_format($macro['max_score'], 2) }}</strong></span>
                </div>
            </div>

            {{-- Card 2: NET_30 --}}
            <a href="{{ route('spk.dashboard', array_merge($baseQuery, ['top' => 'NET_30'])) }}"
               title="Klik untuk hanya menampilkan pelanggan yang direkomendasikan Net 30 Hari"
               class="bg-white border rounded-xl p-4 shadow-2xs flex flex-col justify-between transition-all hover:shadow-sm hover:border-blue-300 {{ $filters['top'] === 'NET_30' ? 'border-blue-500 ring-2 ring-blue-500/20 bg-blue-50/30' : 'border-slate-200' }}">
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-xs font-semibold text-blue-800">Layak Net 30</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono-tabular font-semibold bg-blue-50 text-blue-700 border border-blue-200 whitespace-nowrap shrink-0">
                        &ge; {{ number_format($thresholds['net_30'], 2) }}
                    </span>
                </div>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-bold font-mono-tabular text-blue-700">{{ number_format($macro['net_30'], 0, ',', '.') }}</span>
                    <span class="text-xs font-mono-tabular font-semibold text-blue-700">{{ number_format($macro['net_30_pct'], 1) }}%</span>
                </div>
                <div class="mt-3 space-y-1.5">
                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-blue-600" style="width: {{ min(100, $macro['net_30_pct']) }}%"></div>
                    </div>
                    <div class="text-[11px] text-slate-500">Profil kuat &amp; lengkap</div>
                </div>
            </a>

            {{-- Card 3: NET_14 --}}
            <a href="{{ route('spk.dashboard', array_merge($baseQuery, ['top' => 'NET_14'])) }}"
               title="Klik untuk hanya menampilkan pelanggan kategori Net 14 Hari"
               class="bg-white border rounded-xl p-4 shadow-2xs flex flex-col justify-between transition-all hover:shadow-sm hover:border-amber-300 {{ $filters['top'] === 'NET_14' ? 'border-amber-500 ring-2 ring-amber-500/20 bg-amber-50/30' : 'border-slate-200' }}">
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-xs font-semibold text-amber-800">Bersyarat Net 14</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono-tabular font-semibold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap shrink-0">
                        {{ number_format($thresholds['net_14'], 2) }}–{{ number_format(max(0, $thresholds['net_30'] - 0.01), 2) }}
                    </span>
                </div>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-bold font-mono-tabular text-amber-700">{{ number_format($macro['net_14'], 0, ',', '.') }}</span>
                    <span class="text-xs font-mono-tabular font-semibold text-amber-700">{{ number_format($macro['net_14_pct'], 1) }}%</span>
                </div>
                <div class="mt-3 space-y-1.5">
                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-amber-500" style="width: {{ min(100, $macro['net_14_pct']) }}%"></div>
                    </div>
                    <div class="text-[11px] text-slate-500">Layak tempo pendek</div>
                </div>
            </a>

            {{-- Card 4: CBD --}}
            <a href="{{ route('spk.dashboard', array_merge($baseQuery, ['top' => 'CBD'])) }}"
               title="Klik untuk hanya menampilkan pelanggan yang disarankan bayar tunai / CBD"
               class="bg-white border rounded-xl p-4 shadow-2xs flex flex-col justify-between transition-all hover:shadow-sm hover:border-rose-300 {{ $filters['top'] === 'CBD' ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200' }}">
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-xs font-semibold text-rose-800">Wajib Tunai (CBD)</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono-tabular font-semibold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap shrink-0">
                        &lt; {{ number_format($thresholds['net_14'], 2) }}
                    </span>
                </div>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-bold font-mono-tabular text-rose-700">{{ number_format($macro['cbd'], 0, ',', '.') }}</span>
                    <span class="text-xs font-mono-tabular font-semibold text-rose-700">{{ number_format($macro['cbd_pct'], 1) }}%</span>
                </div>
                <div class="mt-3 space-y-1.5">
                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-rose-600" style="width: {{ min(100, $macro['cbd_pct']) }}%"></div>
                    </div>
                    <div class="text-[11px] text-slate-500">Dokumen minim / berisiko</div>
                </div>
            </a>

            {{-- Card 5: Policy Audit Gap --}}
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs flex flex-col justify-between sm:col-span-2 lg:col-span-2 xl:col-span-1">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-700">Selisih Term Lama</span>
                    <span class="text-[11px] text-slate-400" title="Perbandingan rekomendasi sistem dengan term pembayaran historis pelanggan">Audit</span>
                </div>
                <div class="mt-2 space-y-2">
                    <a href="{{ route('spk.dashboard', array_merge($baseQuery, ['policy_gap' => 'upgrade_candidate'])) }}"
                       title="Pelanggan lama CBD yang kini memenuhi syarat kredit tempo"
                       class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border text-xs transition-colors {{ $filters['policy_gap'] === 'upgrade_candidate' ? 'border-blue-500 bg-blue-50 text-blue-900 font-semibold' : 'border-slate-200 bg-slate-50/70 hover:bg-slate-100 text-slate-700' }}">
                        <span class="truncate">Bisa Naik Kredit</span>
                        <span class="font-mono-tabular font-bold text-blue-700 shrink-0">{{ number_format($macro['upgrade_candidates'], 0, ',', '.') }}</span>
                    </a>
                    <a href="{{ route('spk.dashboard', array_merge($baseQuery, ['policy_gap' => 'risk_exposure'])) }}"
                       title="Pelanggan bertempo yang sebaiknya dikembalikan ke tunai/CBD"
                       class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border text-xs transition-colors {{ $filters['policy_gap'] === 'risk_exposure' ? 'border-rose-500 bg-rose-50 text-rose-900 font-semibold' : 'border-slate-200 bg-slate-50/70 hover:bg-slate-100 text-slate-700' }}">
                        <span class="truncate">Evaluasi Risiko</span>
                        <span class="font-mono-tabular font-bold text-rose-700 shrink-0">{{ number_format($macro['risk_exposures'], 0, ',', '.') }}</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Interactive Cross-Tabulation Cards + Active Criterion Weights --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            @if ($hasMatrixA)
                {{-- Matrix A: Business Entity x Recommended ToP --}}
                <div class="{{ $hasMatrixB ? 'lg:col-span-7' : 'lg:col-span-12' }} bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Sebaran Rekomendasi per Badan Usaha</h2>
                            <p class="text-xs text-slate-500">Ringkasan kelayakan kredit berdasarkan bentuk legalitas usaha pelanggan</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-[11px] font-medium border border-blue-100">
                            Klik angka untuk menyaring tabel
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-semibold text-slate-500">
                                    <th class="text-left px-4 py-2.5">Bentuk Badan Usaha (C1)</th>
                                    <th class="text-right px-3.5 py-2.5 text-blue-700">Net 30</th>
                                    <th class="text-right px-3.5 py-2.5 text-amber-700">Net 14</th>
                                    <th class="text-right px-3.5 py-2.5 text-rose-700">CBD</th>
                                    <th class="text-right px-4 py-2.5 text-slate-700">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($matrices['entity_vs_top'] as $c1Score => $row)
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="px-4 py-2.5 font-medium text-slate-800">
                                            <a href="{{ route('spk.dashboard', array_merge($baseQuery, ['c1' => $c1Score])) }}" class="hover:text-blue-700 flex items-center gap-2">
                                                <span class="font-mono-tabular text-[11px] font-semibold px-1.5 py-0.5 bg-slate-100 border border-slate-200 rounded-md text-slate-600">{{ $c1Score }}</span>
                                                <span>{{ $row['label'] }}</span>
                                            </a>
                                        </td>
                                        @foreach (['NET_30' => 'blue', 'NET_14' => 'amber', 'CBD' => 'rose'] as $topKey => $tone)
                                            @php
                                                $cnt = $row[$topKey];
                                                $isActiveCell = (string) $filters['c1'] === (string) $c1Score && $filters['top'] === $topKey;
                                                $cellBg = $cnt > 0
                                                    ? ($tone === 'blue' ? 'bg-blue-50/60 text-blue-800 hover:bg-blue-100/80' : ($tone === 'amber' ? 'bg-amber-50/60 text-amber-800 hover:bg-amber-100/80' : 'bg-rose-50/50 text-rose-800 hover:bg-rose-100/70'))
                                                    : 'text-slate-300';
                                            @endphp
                                            <td class="p-0 text-right border-l border-slate-100">
                                                @if ($cnt > 0)
                                                    <a href="{{ route('spk.dashboard', array_merge($baseQuery, ['c1' => $c1Score, 'top' => $topKey])) }}"
                                                       class="block px-3.5 py-2.5 font-mono-tabular transition-colors {{ $cellBg }} {{ $isActiveCell ? 'ring-2 ring-inset ring-blue-700 font-bold' : '' }}">
                                                        {{ number_format($cnt, 0, ',', '.') }}
                                                    </a>
                                                @else
                                                    <span class="block px-3.5 py-2.5 font-mono-tabular {{ $cellBg }}">0</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="px-4 py-2.5 text-right font-mono-tabular font-semibold text-slate-900 border-l border-slate-100 bg-slate-50/50">
                                            {{ number_format($row['total'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- Matrix B & Active Criteria Weights --}}
            <div class="{{ $hasMatrixA ? 'lg:col-span-5' : 'lg:col-span-12' }} bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden flex flex-col justify-between">
                @if ($hasMatrixB)
                    <div>
                        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Tipe Pelanggan &amp; Tingkat Risiko</h2>
                                <p class="text-xs text-slate-500">Hubungan pola pembelian (C4) dan risiko data (C5)</p>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-semibold text-slate-500">
                                        <th class="text-left px-4 py-2.5">Tipe Pelanggan</th>
                                        <th class="text-right px-3 py-2.5 text-blue-700">Risiko Rendah</th>
                                        <th class="text-right px-3 py-2.5 text-amber-700">Sedang</th>
                                        <th class="text-right px-3 py-2.5 text-rose-700">Tinggi</th>
                                        <th class="text-right px-4 py-2.5 text-slate-700">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($matrices['type_vs_fraud'] as $c4Score => $row)
                                        <tr class="hover:bg-slate-50/80 transition-colors">
                                            <td class="px-4 py-3 font-medium text-slate-800">
                                                <a href="{{ route('spk.dashboard', array_merge($baseQuery, ['c4' => $c4Score])) }}" class="hover:text-blue-700">
                                                    {{ $row['label'] }}
                                                </a>
                                            </td>
                                            @foreach ([1 => 'blue', 3 => 'amber', 5 => 'rose'] as $c5Score => $tone)
                                                @php
                                                    $cnt = $row[$c5Score];
                                                    $isActiveCell = (string) $filters['c4'] === (string) $c4Score && (string) $filters['c5'] === (string) $c5Score;
                                                    $cellBg = $cnt > 0
                                                        ? ($tone === 'blue' ? 'bg-blue-50/60 text-blue-800 hover:bg-blue-100/80' : ($tone === 'amber' ? 'bg-amber-50/60 text-amber-800 hover:bg-amber-100/80' : 'bg-rose-50/50 text-rose-800 hover:bg-rose-100/70'))
                                                        : 'text-slate-300';
                                                @endphp
                                                <td class="p-0 text-right border-l border-slate-100">
                                                    <a href="{{ route('spk.dashboard', array_merge($baseQuery, ['c4' => $c4Score, 'c5' => $c5Score])) }}"
                                                       class="block px-3 py-3 font-mono-tabular transition-colors {{ $cellBg }} {{ $isActiveCell ? 'ring-2 ring-inset ring-blue-700 font-bold' : '' }}">
                                                        {{ number_format($cnt, 0, ',', '.') }}
                                                    </a>
                                                </td>
                                            @endforeach
                                            <td class="px-4 py-3 text-right font-mono-tabular font-semibold text-slate-900 border-l border-slate-100 bg-slate-50/50">
                                                {{ number_format($row['total'], 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    <div class="p-5 text-xs text-slate-600 bg-slate-50/60">
                        <div class="text-xs font-bold text-slate-800 mb-1">Mode Kriteria Kustom ({{ $criteria->count() }} Kriteria Aktif)</div>
                        <p class="leading-relaxed">Tabel ringkasan C4 &times; C5 disembunyikan sementara karena kriteria C4 atau C5 sedang tidak aktif. Seluruh skor kriteria aktif tetap tampil langsung pada tabel daftar pelanggan di bawah.</p>
                    </div>
                @endif

                {{-- Active AHP Weights Strip --}}
                <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/70">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-slate-700">
                            Bobot Kriteria Penilaian ({{ $criteria->count() }} Kriteria)
                        </span>
                        <a href="{{ route('spk.ahp.inspector') }}" class="text-[11px] font-semibold text-blue-700 hover:underline">
                            Ubah Bobot &rarr;
                        </a>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2 text-xs">
                        @foreach ($criteria as $criterion)
                            @php
                                $typeHint = match ($criterion->type) {
                                    'cost' => 'Risiko rendah lebih baik',
                                    'target' => 'Mendekati target ideal',
                                    'threshold' => 'Memenuhi batas minimal',
                                    default => 'Skor tinggi lebih baik',
                                };
                                $typeShort = match ($criterion->type) {
                                    'cost' => 'Cost',
                                    'target' => 'Target',
                                    'threshold' => 'Ambang',
                                    default => 'Benefit',
                                };
                            @endphp
                            <div class="px-2.5 py-2 bg-white border border-slate-200 rounded-lg" title="{{ $criterion->name }} — {{ $typeHint }}">
                                <div class="flex items-center justify-between gap-1 text-[11px] text-slate-500">
                                    <span class="font-mono-tabular font-semibold text-slate-700">{{ $criterion->code }}</span>
                                    <span class="{{ $criterion->type === 'cost' ? 'text-rose-600' : 'text-blue-700' }} text-[10px]">{{ $typeShort }}</span>
                                </div>
                                <div class="mt-0.5 font-mono-tabular font-bold text-slate-900">{{ number_format($criterion->weight * 100, 1) }}%</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 2: DAFTAR PERINGKAT PELANGGAN --}}
    <section aria-label="Daftar Peringkat Pelanggan" class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        {{-- Top Bar: Breadcrumbs & Mode Switcher --}}
        <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <h2 class="text-sm font-bold text-slate-900 mr-1">Daftar Peringkat Pelanggan</h2>
                @if (count($activeFilterBreadcrumbs) === 0)
                    <span class="px-2.5 py-1 rounded-full bg-white border border-slate-200 text-slate-700 font-medium">
                        Semua ({{ number_format($assessments->total(), 0, ',', '.') }})
                    </span>
                @else
                    @foreach ($activeFilterBreadcrumbs as $crumb)
                        <a href="{{ $crumb['remove_url'] }}"
                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-700 text-white hover:bg-blue-800 transition-colors font-medium">
                            <span>{{ $crumb['label'] }}</span>
                            <span class="opacity-80">&times;</span>
                        </a>
                    @endforeach
                    <a href="{{ route('spk.dashboard', $baseQuery) }}" class="ml-1 text-xs font-semibold text-blue-700 hover:underline">
                        Hapus Semua Filter
                    </a>
                @endif
            </div>

            {{-- View Mode Switcher & Compare Trigger --}}
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button"
                        x-show="compareList.length >= 2"
                        x-cloak
                        x-on:click="compareModalOpen = true"
                        class="px-3 py-1.5 rounded-lg bg-blue-700 text-white text-xs font-semibold hover:bg-blue-800 transition-colors cursor-pointer">
                    Bandingkan (<span class="font-mono-tabular" x-text="compareList.length"></span>)
                </button>

                <div class="inline-flex items-center bg-slate-100 p-1 rounded-lg border border-slate-200 text-xs" role="group" aria-label="Mode tampilan angka kriteria">
                    <button type="button"
                            x-on:click="matrixMode = 'raw'"
                            title="Menampilkan skor penilaian awal skala 1 sampai 5"
                            :class="matrixMode === 'raw' ? 'bg-white text-blue-700 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-md transition-all cursor-pointer">
                        Skor Kriteria (1–5)
                    </button>
                    <button type="button"
                            x-on:click="matrixMode = 'normalized'"
                            title="Menampilkan hasil normalisasi SAW skala 0 sampai 1"
                            :class="matrixMode === 'normalized' ? 'bg-white text-blue-700 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-md transition-all cursor-pointer">
                        Normalisasi (0–1)
                    </button>
                    <button type="button"
                            x-on:click="matrixMode = 'weighted'"
                            title="Menampilkan kontribusi poin tiap kriteria setelah dikali bobot AHP"
                            :class="matrixMode === 'weighted' ? 'bg-white text-blue-700 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-md transition-all cursor-pointer">
                        Poin Terbobot
                    </button>
                </div>
            </div>
        </div>

        {{-- Filter & Search Toolbar --}}
        <form method="GET" action="{{ route('spk.dashboard') }}" x-on:submit.prevent="submitFilterForm($event)" class="px-5 py-3.5 border-b border-slate-200 bg-white flex flex-wrap items-center gap-2.5 text-xs">
            @if ($selectedHistory)
                <input type="hidden" name="history_id" value="{{ $selectedHistory->id }}">
            @endif
            <div class="relative flex-1 min-w-[200px]">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
                <input type="text"
                       name="search"
                       x-ref="searchInput"
                       value="{{ $filters['search'] }}"
                       placeholder="Cari kode, nama perusahaan, PIC, atau NPWP..."
                       class="w-full pl-9 pr-10 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                <span class="hidden sm:inline-block absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-mono-tabular text-slate-400 border border-slate-200 px-1.5 py-0.5 rounded bg-white" title="Tekan tombol / untuk mencari cepat">/</span>
            </div>

            <select name="top" x-on:change="submitFilterForm($event.target.form)" class="py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:bg-white focus:outline-none focus:border-blue-600">
                <option value="">Semua Rekomendasi</option>
                <option value="NET_30" @selected($filters['top'] === 'NET_30')>Net 30 Hari (Layak)</option>
                <option value="NET_14" @selected($filters['top'] === 'NET_14')>Net 14 Hari (Bersyarat)</option>
                <option value="CBD" @selected($filters['top'] === 'CBD')>CBD / Wajib Tunai</option>
            </select>

            @if ($hasMatrixA)
                <select name="c1" x-on:change="submitFilterForm($event.target.form)" class="py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:bg-white focus:outline-none focus:border-blue-600">
                    <option value="">Semua Badan Usaha</option>
                    @foreach ($entityLabels as $score => $label)
                        <option value="{{ $score }}" @selected((string) $filters['c1'] === (string) $score)>{{ $label }} ({{ $score }})</option>
                    @endforeach
                </select>
            @endif

            @if (in_array('C4', $activeCodes, true))
                <select name="c4" x-on:change="submitFilterForm($event.target.form)" class="py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:bg-white focus:outline-none focus:border-blue-600">
                    <option value="">Semua Tipe</option>
                    <option value="5" @selected((string) $filters['c4'] === '5')>Reseller (Skor 5)</option>
                    <option value="3" @selected((string) $filters['c4'] === '3')>Enduser / Lainnya (Skor 3)</option>
                </select>
            @endif

            @if (in_array('C5', $activeCodes, true))
                <select name="c5" x-on:change="submitFilterForm($event.target.form)" class="py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:bg-white focus:outline-none focus:border-blue-600">
                    <option value="">Semua Tingkat Risiko</option>
                    @foreach ($fraudLabels as $score => $label)
                        <option value="{{ $score }}" @selected((string) $filters['c5'] === (string) $score)>{{ $label }}</option>
                    @endforeach
                </select>
            @endif

            <select name="policy_gap" x-on:change="submitFilterForm($event.target.form)" class="py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:bg-white focus:outline-none focus:border-blue-600">
                <option value="">Semua Status Term</option>
                <option value="upgrade_candidate" @selected($filters['policy_gap'] === 'upgrade_candidate')>Bisa Naik Kredit (CBD &rarr; Kredit)</option>
                <option value="risk_exposure" @selected($filters['policy_gap'] === 'risk_exposure')>Evaluasi Risiko (Tempo &rarr; CBD)</option>
            </select>

            <select name="per_page" x-on:change="submitFilterForm($event.target.form)" class="py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg font-mono-tabular text-slate-700 focus:bg-white focus:outline-none focus:border-blue-600">
                <option value="25" @selected((int) $filters['per_page'] === 25)>25 baris</option>
                <option value="50" @selected((int) $filters['per_page'] === 50)>50 baris</option>
                <option value="100" @selected((int) $filters['per_page'] === 100)>100 baris</option>
            </select>

            <button type="submit" class="px-4 py-2 bg-blue-700 text-white rounded-lg text-xs font-semibold hover:bg-blue-800 transition-colors cursor-pointer">
                Terapkan Filter
            </button>
        </form>

        {{-- Master Data Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/90 text-[11px] font-semibold text-slate-500">
                        <th class="w-9 px-2 py-2.5 text-center" title="Centang 2–3 pelanggan untuk membandingkan">Cmp</th>
                        <th class="px-2.5 py-2.5 text-right whitespace-nowrap">
                            <a href="{{ request()->fullUrlWithQuery(['sort' => 'rank', 'dir' => ($sortKey === 'rank' && $sortDir === 'asc') ? 'desc' : 'asc']) }}" class="hover:text-slate-900">
                                Rank {!! $sortKey === 'rank' ? ($sortDir === 'asc' ? '&uarr;' : '&darr;') : '' !!}
                            </a>
                        </th>
                        <th class="px-3 py-2.5 text-left">
                            <a href="{{ request()->fullUrlWithQuery(['sort' => 'customer_name', 'dir' => ($sortKey === 'customer_name' && $sortDir === 'asc') ? 'desc' : 'asc']) }}" class="hover:text-slate-900">
                                Pelanggan / Perusahaan {!! $sortKey === 'customer_name' ? ($sortDir === 'asc' ? '&uarr;' : '&darr;') : '' !!}
                            </a>
                        </th>
                        <th class="px-2.5 py-2.5 text-left whitespace-nowrap">Term Lama</th>
                        @foreach ($criteria as $criterion)
                            @php $cKey = strtolower($criterion->code); @endphp
                            <th class="px-2 py-2.5 text-right whitespace-nowrap" title="{{ $criterion->name }} ({{ $criterion->type }})">
                                <a href="{{ request()->fullUrlWithQuery(['sort' => $cKey, 'dir' => ($sortKey === $cKey && $sortDir === 'desc') ? 'asc' : 'desc']) }}" class="hover:text-slate-900">
                                    {{ $criterion->code }} <span class="font-mono-tabular font-normal text-slate-400">{{ number_format($criterion->weight * 100, 0) }}%</span>
                                </a>
                            </th>
                        @endforeach
                        <th class="px-2.5 py-2.5 text-right whitespace-nowrap">
                            <a href="{{ request()->fullUrlWithQuery(['sort' => 'preference_score', 'dir' => ($sortKey === 'preference_score' && $sortDir === 'desc') ? 'asc' : 'desc']) }}" class="hover:text-slate-900">
                                Skor Akhir {!! $sortKey === 'preference_score' ? ($sortDir === 'asc' ? '&uarr;' : '&darr;') : '' !!}
                            </a>
                        </th>
                        <th class="px-2.5 py-2.5 text-left whitespace-nowrap">Rekomendasi</th>
                        <th class="px-3 py-2.5 text-right whitespace-nowrap">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($assessments as $assessment)
                        @php
                            $cust = $assessment->customer;
                            $badgeClass = match ($assessment->recommended_top) {
                                'NET_30' => 'status-net30',
                                'NET_14' => 'status-net14',
                                default => 'status-cbd',
                            };
                            $badgeLabel = $topLabels[$assessment->recommended_top] ?? $assessment->recommended_top;
                            $isGapUpgrade = strtoupper(trim((string) $cust->current_payment_term)) === 'CBD' && in_array($assessment->recommended_top, ['NET_30', 'NET_14'], true);
                            $isGapExposure = $cust->current_payment_term && !in_array(strtoupper(trim((string) $cust->current_payment_term)), ['CBD', '0 DAYS'], true) && $assessment->recommended_top === 'CBD';
                        @endphp
                        <tr class="hover:bg-blue-50/40 transition-colors cursor-pointer"
                            x-on:click="openDossier({{ $cust->id }})"
                            :class="activeCustomerId === {{ $cust->id }} ? 'bg-blue-50/70' : ''">
                            <td class="px-2 py-2.5 text-center" x-on:click.stop>
                                <input type="checkbox"
                                       :checked="isCompared({{ $cust->id }})"
                                       x-on:change="toggleCompare({{ $cust->id }})"
                                       aria-label="Pilih {{ $cust->customer_name }} untuk dibandingkan"
                                       class="rounded border-slate-300 text-blue-700 focus:ring-blue-600 cursor-pointer">
                            </td>
                            <td class="px-2.5 py-2.5 text-right font-mono-tabular font-bold text-slate-800 whitespace-nowrap">
                                #{{ $assessment->rank }}
                            </td>
                            <td class="px-3 py-2.5 max-w-[230px]">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono-tabular text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 shrink-0">{{ $cust->customer_code }}</span>
                                    <span class="font-semibold text-slate-900 truncate">{{ $cust->customer_name }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 truncate">
                                    {{ strtoupper($cust->business_entity ?: '-') }} &middot; {{ strtoupper($cust->customer_type ?: '-') }}
                                    @if ($cust->pic)
                                        &middot; {{ $cust->pic }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-2.5 py-2.5 whitespace-nowrap">
                                <span class="font-mono-tabular text-[11px] text-slate-600">{{ $cust->current_payment_term ?: '-' }}</span>
                                @if ($isGapUpgrade)
                                    <span class="ml-1 inline-block px-1.5 py-0.5 text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 rounded-md">Naik</span>
                                @elseif ($isGapExposure)
                                    <span class="ml-1 inline-block px-1.5 py-0.5 text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200 rounded-md">Risiko</span>
                                @endif
                            </td>

                            @foreach ($criteria as $criterion)
                                @php
                                    $rawScore = $assessment->getScoreFor($criterion->code) ?? 0.0;
                                    $normVal = $assessment->getNormalizedFor($criterion->code);
                                    $weightedVal = $assessment->getWeightedFor($criterion->code);
                                    $rawDisplay = floor($rawScore) == $rawScore ? (int) $rawScore : number_format($rawScore, 2);
                                @endphp
                                <td class="px-2 py-2.5 text-right font-mono-tabular whitespace-nowrap {{ $criterion->type === 'cost' && $rawScore >= 5 ? 'text-rose-700 font-semibold' : 'text-slate-800' }}">
                                    <span x-show="matrixMode === 'raw'">{{ $rawDisplay }}</span>
                                    <span x-show="matrixMode === 'normalized'" x-cloak>{{ number_format($normVal, 3) }}</span>
                                    <span x-show="matrixMode === 'weighted'" x-cloak>{{ number_format($weightedVal, 3) }}</span>
                                </td>
                            @endforeach

                            <td class="px-2.5 py-2.5 text-right font-mono-tabular whitespace-nowrap">
                                <div class="font-bold text-slate-900">{{ number_format($assessment->preference_score, 4) }}</div>
                                <div class="mt-1 ml-auto w-14 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full {{ $assessment->recommended_top === 'NET_30' ? 'bg-blue-600' : ($assessment->recommended_top === 'NET_14' ? 'bg-amber-500' : 'bg-rose-600') }}"
                                         style="width: {{ min(100, round($assessment->preference_score * 100)) }}%"></div>
                                </div>
                            </td>
                            <td class="px-2.5 py-2.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $badgeClass }}">
                                    {{ $badgeLabel }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                <button type="button"
                                        x-on:click.stop="openDossier({{ $cust->id }})"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold text-blue-700 bg-blue-50/80 hover:bg-blue-100 transition-colors cursor-pointer">
                                    Detail &rarr;
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 7 + $criteria->count() }}" class="px-4 py-12 text-center text-sm text-slate-500">
                                Tidak ada pelanggan yang cocok dengan filter yang dipilih.
                                <a href="{{ route('spk.dashboard', $baseQuery) }}" class="font-semibold text-blue-700 hover:underline ml-1">Reset semua filter</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Footer --}}
        <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
            <div>
                Menampilkan <strong class="font-mono-tabular text-slate-900">{{ $assessments->firstItem() ?? 0 }}–{{ $assessments->lastItem() ?? 0 }}</strong> dari <strong class="font-mono-tabular text-slate-900">{{ number_format($assessments->total(), 0, ',', '.') }}</strong> pelanggan
            </div>
            <div>
                {{ $assessments->links() }}
            </div>
        </div>
    </section>

        @php
            $dashboardHistorySummary = [
                'sessionName' => $activeSession->name,
                'cr' => number_format($activeSession->cr, 4),
                'total' => number_format($macro['total'], 0, ',', '.'),
                'net30' => $macro['net_30'],
                'net14' => $macro['net_14'],
                'cbd' => $macro['cbd'],
            ];
            $dashboardPageState = [
                'pageCustomers' => $pageCustomersPayload,
                'criteriaMeta' => $criteriaPayload,
                'dossierUrlTemplate' => $selectedHistory
                    ? route('spk.histories.dossier', ['history' => $selectedHistory->id, 'item' => '__ID__'])
                    : route('spk.customers.dossier', ['customer' => '__ID__']),
                'selectedHistoryId' => $selectedHistory?->id,
                'historySummary' => $dashboardHistorySummary,
            ];
        @endphp
        <script type="application/json" id="dashboard-page-state">@json($dashboardPageState)</script>
    </div>

    {{-- SLIDE-OVER DRAWER: PROFIL & RINCIAN PENILAIAN PELANGGAN --}}
    <div x-show="dossierOpen"
         x-cloak
         class="fixed inset-0 z-50 flex justify-end"
         aria-modal="true"
         role="dialog">
        <div class="fixed inset-0 bg-slate-900/35 backdrop-blur-xs transition-opacity" x-on:click="closeDossier()"></div>

        <aside class="relative z-10 w-full max-w-2xl bg-white border-l border-slate-200 shadow-2xl h-full flex flex-col overflow-hidden">
            {{-- Drawer Header --}}
            <div class="px-6 py-4 border-b border-slate-200 bg-white flex items-center justify-between gap-3 shrink-0">
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-blue-700">
                        Profil &amp; Rincian Penilaian Pelanggan
                    </div>
                    <h2 class="text-lg font-bold text-slate-900 truncate" x-text="dossierData ? dossierData.customer.customer_name : 'Memuat data pelanggan...'"></h2>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button"
                            x-on:click="navigateDossier(-1)"
                            :disabled="!canNavigate(-1)"
                            class="px-2.5 py-1.5 text-xs font-medium border border-slate-200 rounded-lg hover:bg-slate-50 disabled:opacity-40 cursor-pointer"
                            title="Pelanggan sebelumnya">&larr;</button>
                    <button type="button"
                            x-on:click="navigateDossier(1)"
                            :disabled="!canNavigate(1)"
                            class="px-2.5 py-1.5 text-xs font-medium border border-slate-200 rounded-lg hover:bg-slate-50 disabled:opacity-40 cursor-pointer"
                            title="Pelanggan berikutnya">&rarr;</button>
                    <button type="button"
                            x-on:click="closeDossier()"
                            class="ml-1 px-3 py-1.5 text-xs font-semibold border border-slate-200 rounded-lg text-slate-700 hover:bg-slate-100 cursor-pointer">
                        Tutup (ESC)
                    </button>
                </div>
            </div>

            {{-- Drawer Body --}}
            <div class="flex-1 overflow-y-auto p-6 space-y-5 bg-slate-50/40">
                <template x-if="dossierLoading">
                    <div class="py-16 text-center text-sm text-slate-500">
                        Sedang memuat rincian penilaian dan data legalitas pelanggan...
                    </div>
                </template>

                <template x-if="dossierError">
                    <div class="p-4 border border-rose-200 bg-rose-50 text-rose-900 text-xs rounded-xl" x-text="dossierError"></div>
                </template>

                <template x-if="dossierData && !dossierLoading">
                    <div class="space-y-5">
                        {{-- Identity & Verdict Cards --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="p-4 bg-white border border-slate-200 rounded-xl">
                                <div class="text-xs font-medium text-slate-500">Peringkat Populasi</div>
                                <div class="mt-1 text-2xl font-bold font-mono-tabular text-slate-900">
                                    #<span x-text="dossierData.assessment.rank"></span>
                                    <span class="text-xs font-normal text-slate-400">/ <span x-text="dossierData.assessment.total_population"></span></span>
                                </div>
                                <div class="mt-1 text-xs font-mono-tabular text-slate-500" x-text="dossierData.customer.customer_code"></div>
                            </div>

                            <div class="p-4 bg-white border border-slate-200 rounded-xl">
                                <div class="text-xs font-medium text-slate-500">Skor Kelayakan Akhir</div>
                                <div class="mt-1 text-2xl font-bold font-mono-tabular text-slate-900" x-text="Number(dossierData.assessment.preference_score).toFixed(4)"></div>
                                <div class="mt-1 text-xs text-slate-500">
                                    Term Lama: <strong class="text-slate-800" x-text="dossierData.customer.current_payment_term"></strong>
                                </div>
                            </div>

                            <div class="p-4 bg-white border border-slate-200 rounded-xl flex flex-col justify-between">
                                <div class="text-xs font-medium text-slate-500">Rekomendasi Sistem</div>
                                <div class="mt-1">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold"
                                          :class="topBadgeClass(dossierData.assessment.recommended_top)"
                                          x-text="dossierData.assessment.recommended_top_label"></span>
                                </div>
                                <div class="mt-1 text-[11px] font-mono-tabular text-slate-400">
                                    CR Bobot: <span x-text="Number(dossierData.assessment.ahp_session.cr).toFixed(4)"></span>
                                </div>
                            </div>
                        </div>

                        {{-- Stacked Contribution Bar --}}
                        <div class="border border-slate-200 rounded-xl p-4 bg-white space-y-3">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-slate-900">Komposisi Poin dari Tiap Kriteria</span>
                                <span class="font-mono-tabular font-semibold text-blue-700" x-text="Number(dossierData.assessment.preference_score).toFixed(4) + ' / 1.0000'"></span>
                            </div>
                            <div class="h-3.5 w-full flex overflow-hidden rounded-full bg-slate-100">
                                <template x-for="(item, idx) in dossierData.criteria_details" :key="item.code">
                                    <div :style="'width:' + (item.weighted * 100).toFixed(2) + '%'"
                                         :class="segmentColor(idx)"
                                         class="h-full border-r border-white last:border-r-0"
                                         :title="item.name + ': ' + Number(item.weighted).toFixed(4)"></div>
                                </template>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs">
                                <template x-for="(item, idx) in dossierData.criteria_details" :key="item.code + '-legend'">
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-block w-2.5 h-2.5 shrink-0 rounded-full" :class="segmentColor(idx)"></span>
                                        <span class="text-slate-500 font-mono-tabular" x-text="item.code"></span>
                                        <span class="font-mono-tabular font-semibold text-slate-900" x-text="Number(item.weighted).toFixed(3)"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Automated Narrative Summary --}}
                        <div class="border border-slate-200 rounded-xl p-4 bg-white space-y-3 text-xs">
                            <div class="font-bold text-slate-900">Ringkasan Analisis</div>
                            <p class="font-medium text-slate-800 leading-relaxed" x-text="dossierData.underwriting_narrative.verdict_summary"></p>
                            <p class="text-slate-600 leading-relaxed" x-text="dossierData.underwriting_narrative.policy_comparison"></p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                                <div class="p-3 rounded-lg bg-blue-50/70 border border-blue-100">
                                    <div class="text-xs font-bold text-blue-800 mb-1.5">Faktor Pendukung</div>
                                    <ul class="space-y-1 text-slate-700 list-disc list-inside">
                                        <template x-for="(str, i) in dossierData.underwriting_narrative.strengths" :key="'str-' + i">
                                            <li x-text="str"></li>
                                        </template>
                                        <li x-show="dossierData.underwriting_narrative.strengths.length === 0" class="text-slate-500 list-none">Tidak ada kriteria dominan (&ge; 0.80)</li>
                                    </ul>
                                </div>
                                <div class="p-3 rounded-lg bg-rose-50/70 border border-rose-100">
                                    <div class="text-xs font-bold text-rose-800 mb-1.5">Hal yang Perlu Diperhatikan</div>
                                    <ul class="space-y-1 text-slate-700 list-disc list-inside">
                                        <template x-for="(risk, i) in dossierData.underwriting_narrative.risk_factors" :key="'risk-' + i">
                                            <li x-text="risk"></li>
                                        </template>
                                        <li x-show="dossierData.underwriting_narrative.risk_factors.length === 0" class="text-slate-500 list-none">Tidak ada catatan risiko signifikan</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {{-- LEVEL 3: DETAIL PER KRITERIA (DATA ASLI & RUMUS) --}}
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800">
                                    Rincian Penilaian per Kriteria <span class="font-normal text-slate-500">(klik untuk melihat data asli &amp; rumus)</span>
                                </span>
                                <button type="button"
                                        x-on:click="expandAllCriteria = !expandAllCriteria"
                                        class="text-xs font-semibold text-blue-700 hover:underline cursor-pointer"
                                        x-text="expandAllCriteria ? 'Tutup Semua' : 'Buka Semua Rincian'"></button>
                            </div>

                            <template x-for="detail in dossierData.criteria_details" :key="detail.code">
                                <div class="border border-slate-200 rounded-xl bg-white overflow-hidden">
                                    <button type="button"
                                            x-on:click="toggleCriterionTrace(detail.code)"
                                            class="w-full px-4 py-3 flex items-center justify-between gap-3 text-left hover:bg-slate-50 transition-colors cursor-pointer">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono-tabular text-xs font-bold px-2 py-0.5 bg-blue-50 text-blue-700 border border-blue-200 rounded-md" x-text="detail.code"></span>
                                                <span class="text-xs font-bold text-slate-900" x-text="detail.name"></span>
                                                <span class="text-[10px] font-medium uppercase px-1.5 py-0.5 rounded bg-slate-100 text-slate-600" x-text="detail.type"></span>
                                            </div>
                                            <div class="mt-1 text-xs text-slate-500 truncate" x-text="detail.rule_trace.rule_matched || ''"></div>
                                        </div>
                                        <div class="flex items-center gap-4 shrink-0 font-mono-tabular text-xs text-right">
                                            <div>
                                                <div class="text-[10px] text-slate-400">Skor</div>
                                                <div class="font-bold text-slate-900" x-text="detail.score"></div>
                                            </div>
                                            <div>
                                                <div class="text-[10px] text-slate-400">Norm</div>
                                                <div class="text-slate-700" x-text="Number(detail.normalized).toFixed(3)"></div>
                                            </div>
                                            <div>
                                                <div class="text-[10px] text-slate-400">Poin</div>
                                                <div class="font-bold text-blue-700" x-text="Number(detail.weighted).toFixed(4)"></div>
                                            </div>
                                            <span class="text-slate-400 text-sm font-bold" x-text="isCriterionExpanded(detail.code) ? '−' : '+'"></span>
                                        </div>
                                    </button>

                                    {{-- Expanded Trace Body --}}
                                    <div x-show="isCriterionExpanded(detail.code)"
                                         x-cloak
                                         class="border-t border-slate-200 bg-slate-50/70 p-4 space-y-3 text-xs">
                                        <div class="bg-white border border-slate-200 rounded-lg p-3 font-mono-tabular text-[11px] space-y-1">
                                            <div class="text-[11px] text-slate-500 font-sans font-semibold">Perhitungan Matematis SAW &amp; Bobot AHP</div>
                                            <template x-if="detail.type === 'benefit'">
                                                <div class="text-slate-800">
                                                    r = x<sub>ij</sub> / max(X) = <span x-text="detail.score"></span> / <span x-text="detail.saw_trace.extremum_value"></span> = <strong x-text="Number(detail.normalized).toFixed(6)"></strong>
                                                </div>
                                            </template>
                                            <template x-if="detail.type === 'cost'">
                                                <div class="text-slate-800">
                                                    r = min(X) / x<sub>ij</sub> = <span x-text="detail.saw_trace.extremum_value"></span> / <span x-text="detail.score"></span> = <strong x-text="Number(detail.normalized).toFixed(6)"></strong>
                                                </div>
                                            </template>
                                            <template x-if="detail.type === 'target'">
                                                <div class="text-slate-800">
                                                    r = 1 &minus; |x<sub>ij</sub> &minus; T| / max|X &minus; T| (T = <span x-text="detail.saw_trace.target_value ?? detail.target_value"></span>, dev<sub>max</sub> = <span x-text="detail.saw_trace.max_deviation ?? 0"></span>) = <strong x-text="Number(detail.normalized).toFixed(6)"></strong>
                                                </div>
                                            </template>
                                            <template x-if="detail.type === 'threshold'">
                                                <div class="text-slate-800">
                                                    r = (x<sub>ij</sub> = <span x-text="detail.score"></span> &ge; T = <span x-text="detail.saw_trace.target_value ?? detail.target_value"></span>) ? 1 : 0 = <strong x-text="Number(detail.normalized).toFixed(6)"></strong>
                                                </div>
                                            </template>
                                            <div class="text-slate-800">
                                                Kontribusi = w<sub>j</sub> &times; r = <span x-text="Number(detail.weight).toFixed(6)"></span> &times; <span x-text="Number(detail.normalized).toFixed(6)"></span> = <strong class="text-blue-700" x-text="Number(detail.weighted).toFixed(6)"></strong>
                                            </div>
                                        </div>

                                        <div class="space-y-1.5">
                                            <div class="text-[11px] text-slate-600 font-semibold">Data Asli Pelanggan (CSV)</div>

                                            <template x-if="detail.rule_type === 'builtin_c1'">
                                                <div class="border border-slate-200 bg-white rounded-lg divide-y divide-slate-100 font-mono-tabular text-[11px]">
                                                    <div class="px-3 py-2 flex justify-between gap-2"><span class="text-slate-500">businessEntity</span><span class="text-slate-900" x-text="detail.rule_trace.raw_inputs?.businessEntity || 'null'"></span></div>
                                                    <div class="px-3 py-2 flex justify-between gap-2"><span class="text-slate-500">businessEntityName</span><span class="text-slate-900 text-right" x-text="detail.rule_trace.raw_inputs?.businessEntityName || 'null'"></span></div>
                                                    <div class="px-3 py-2 flex justify-between gap-2"><span class="text-slate-500">Sumber Deteksi</span><span class="font-semibold text-slate-900" x-text="detail.rule_trace.source_used"></span></div>
                                                </div>
                                            </template>

                                            <template x-if="detail.rule_type === 'builtin_c2'">
                                                <div class="border border-slate-200 bg-white rounded-lg divide-y divide-slate-100 font-mono-tabular text-[11px]">
                                                    <template x-for="(docInfo, docKey) in detail.rule_trace.documents" :key="docKey">
                                                        <div class="px-3 py-2 flex items-center justify-between gap-2">
                                                            <span class="text-slate-500 uppercase" x-text="docKey"></span>
                                                            <div class="flex items-center gap-2 min-w-0">
                                                                <span class="truncate text-slate-900" x-text="docInfo.raw || 'kosong'"></span>
                                                                <span class="px-2 py-0.5 text-[10px] rounded-full shrink-0"
                                                                      :class="docInfo.is_valid ? 'status-net30' : 'status-cbd'"
                                                                      x-text="docInfo.is_valid ? 'VALID' : 'KOSONG'"></span>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>

                                            <template x-if="detail.rule_type === 'builtin_c3'">
                                                <div class="border border-slate-200 bg-white rounded-lg divide-y divide-slate-100 font-mono-tabular text-[11px]">
                                                    <template x-for="(attrInfo, attrKey) in detail.rule_trace.attributes" :key="attrKey">
                                                        <div class="px-3 py-2 flex items-center justify-between gap-2">
                                                            <span class="text-slate-500" x-text="attrKey"></span>
                                                            <div class="flex items-center gap-2 min-w-0 max-w-[72%]">
                                                                <span class="truncate text-slate-900" x-text="attrInfo.raw || 'kosong'"></span>
                                                                <span class="px-2 py-0.5 text-[10px] rounded-full shrink-0"
                                                                      :class="attrInfo.is_valid ? 'status-net30' : 'status-cbd'"
                                                                      x-text="attrInfo.is_valid ? 'VALID' : 'KOSONG'"></span>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>

                                            <template x-if="detail.rule_type === 'builtin_c4'">
                                                <div class="border border-slate-200 bg-white rounded-lg divide-y divide-slate-100 font-mono-tabular text-[11px]">
                                                    <div class="px-3 py-2 flex justify-between gap-2"><span class="text-slate-500">customerType</span><span class="text-slate-900" x-text="detail.rule_trace.raw_inputs?.customerType || 'null'"></span></div>
                                                    <div class="px-3 py-2 flex justify-between gap-2"><span class="text-slate-500">TYPE</span><span class="text-slate-900" x-text="detail.rule_trace.raw_inputs?.TYPE || 'null'"></span></div>
                                                </div>
                                            </template>

                                            <template x-if="detail.rule_type === 'builtin_c5'">
                                                <div class="border border-slate-200 bg-white rounded-lg divide-y divide-slate-100 text-[11px]">
                                                    <div class="p-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                        <div>
                                                            <div class="text-[10px] font-semibold uppercase text-slate-400 mb-1">Alamat Pengiriman</div>
                                                            <div class="text-slate-800 leading-relaxed" x-text="detail.rule_trace.raw_inputs?.['DELIVERY ADDRESS'] || 'kosong'"></div>
                                                        </div>
                                                        <div>
                                                            <div class="text-[10px] font-semibold uppercase text-slate-400 mb-1">Alamat Penagihan</div>
                                                            <div class="text-slate-800 leading-relaxed" x-text="detail.rule_trace.raw_inputs?.billingAddress || 'kosong'"></div>
                                                        </div>
                                                    </div>
                                                    <div class="px-3 py-2 flex flex-wrap items-center justify-between gap-2 font-mono-tabular">
                                                        <span class="px-2 py-0.5 text-[10px] rounded-full"
                                                              :class="detail.rule_trace.checks?.is_same_address ? 'status-net30' : 'status-cbd'"
                                                              x-text="detail.rule_trace.checks?.is_same_address ? 'ALAMAT COCOK' : 'ALAMAT BERBEDA'"></span>
                                                        <span class="text-slate-500">Telp: <strong class="text-slate-900" x-text="detail.rule_trace.raw_inputs?.deliveryPhone || 'kosong'"></strong></span>
                                                        <span class="text-slate-500">Email: <strong class="text-slate-900" x-text="detail.rule_trace.raw_inputs?.email || 'kosong'"></strong></span>
                                                    </div>
                                                </div>
                                            </template>

                                            <template x-if="!String(detail.rule_type || '').startsWith('builtin_')">
                                                <div class="border border-slate-200 bg-white rounded-lg divide-y divide-slate-100 font-mono-tabular text-[11px]">
                                                    <template x-for="(fieldVal, fieldKey) in (detail.rule_trace.raw_inputs || {})" :key="fieldKey">
                                                        <div class="px-3 py-2 flex items-center justify-between gap-2">
                                                            <span class="text-slate-500" x-text="fieldKey"></span>
                                                            <div class="flex items-center gap-2 min-w-0 max-w-[72%]">
                                                                <span class="truncate text-slate-900" x-text="fieldVal || 'kosong'"></span>
                                                                <template x-if="detail.rule_trace.fields && detail.rule_trace.fields[fieldKey]">
                                                                    <span class="px-2 py-0.5 text-[10px] rounded-full shrink-0"
                                                                          :class="detail.rule_trace.fields[fieldKey].is_valid ? 'status-net30' : 'status-cbd'"
                                                                          x-text="detail.rule_trace.fields[fieldKey].is_valid ? 'VALID' : 'KOSONG'"></span>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </aside>
    </div>

    {{-- MODAL PERBANDINGAN ANTAR PELANGGAN --}}
    <div x-show="compareModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/35 backdrop-blur-xs" x-on:click="compareModalOpen = false"></div>
        <div class="relative z-10 w-full max-w-4xl bg-white border border-slate-200 rounded-2xl shadow-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-blue-700">Perbandingan Pelanggan</span>
                    <h3 class="text-base font-bold text-slate-900">Komparasi Skor &amp; Rekomendasi Kredit</h3>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" x-on:click="compareList = []; compareModalOpen = false" class="text-xs font-medium text-slate-500 hover:text-slate-900 underline cursor-pointer">Kosongkan Pilihan</button>
                    <button type="button" x-on:click="compareModalOpen = false" class="px-3 py-1.5 text-xs font-semibold border border-slate-200 rounded-lg hover:bg-slate-50 cursor-pointer">Tutup</button>
                </div>
            </div>
            <div class="overflow-x-auto p-5">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] font-semibold text-slate-500">
                            <th class="text-left py-2.5 pr-3">Parameter Penilaian</th>
                            <template x-for="cust in comparedCustomers()" :key="'cmp-h-' + cust.id">
                                <th class="text-right py-2.5 px-3">
                                    <div class="font-mono-tabular text-[11px] text-slate-400" x-text="cust.code"></div>
                                    <div class="text-xs font-bold text-slate-900" x-text="cust.name"></div>
                                </th>
                            </template>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono-tabular">
                        <tr>
                            <td class="py-3 pr-3 font-sans text-slate-600">Peringkat &amp; Rekomendasi</td>
                            <template x-for="cust in comparedCustomers()" :key="'cmp-r-' + cust.id">
                                <td class="py-3 px-3 text-right">
                                    #<span x-text="cust.rank"></span> &middot;
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" :class="topBadgeClass(cust.recommended_top)" x-text="cust.recommended_top"></span>
                                </td>
                            </template>
                        </tr>
                        <tr class="bg-slate-50/60">
                            <td class="py-3 pr-3 font-sans font-bold text-slate-900">Skor Kelayakan Akhir</td>
                            <template x-for="cust in comparedCustomers()" :key="'cmp-v-' + cust.id">
                                <td class="py-3 px-3 text-right font-bold text-blue-700" x-text="Number(cust.preference_score).toFixed(4)"></td>
                            </template>
                        </tr>
                        <template x-for="crit in criteriaMeta" :key="'cmp-c-' + crit.code">
                            <tr>
                                <td class="py-3 pr-3 font-sans text-slate-600" x-text="crit.code + ' — ' + crit.name + ' (Skor / Poin)'"></td>
                                <template x-for="cust in comparedCustomers()" :key="'cmp-' + crit.code + '-' + cust.id">
                                    <td class="py-3 px-3 text-right">
                                        <span class="font-semibold text-slate-900" x-text="cust.scores[crit.code] ?? '-'"></span>
                                        <span class="text-slate-400 text-[11px]" x-text="' (' + Number(cust.weighted[crit.code] ?? 0).toFixed(4) + ')'"></span>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($isAdmin)
        {{-- MODAL IMPOR CSV --}}
        <div x-show="csvModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/35 backdrop-blur-xs" x-on:click="csvModalOpen = false"></div>
            <div class="relative z-10 w-full max-w-lg bg-white border border-slate-200 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-blue-700">Pembaruan Data Pelanggan</span>
                        <h3 class="text-base font-bold text-slate-900">Impor CSV Pelanggan &amp; Hitung Ulang</h3>
                    </div>
                    <button type="button" x-on:click="csvModalOpen = false" class="px-3 py-1.5 text-xs font-semibold border border-slate-200 rounded-lg hover:bg-slate-50 cursor-pointer">Tutup</button>
                </div>
                <form method="POST"
                      action="{{ route('spk.import.csv') }}"
                      enctype="multipart/form-data"
                      x-on:submit.prevent="submitModalForm($event, 'csv')"
                      class="p-5 space-y-4 text-xs">
                    @csrf
                    <div x-show="modalError" x-cloak class="px-3.5 py-2.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium" x-text="modalError"></div>
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1.5">Unggah File CSV Baru (Opsional)</label>
                        <input type="file"
                               name="csv_file"
                               accept=".csv,text/csv"
                               class="w-full p-2.5 border border-slate-200 rounded-xl bg-slate-50 text-xs file:mr-3 file:py-1.5 file:px-3 file:border-0 file:bg-blue-700 file:text-white file:rounded-lg file:font-semibold file:text-xs cursor-pointer">
                        <p class="mt-1.5 text-[11px] text-slate-500">
                            Kosongkan jika ingin menyinkronkan ulang menggunakan dataset bawaan <span class="font-mono-tabular text-slate-700">Asets/Customer (3).csv</span>.
                        </p>
                    </div>

                    <div>
                        <span class="block font-semibold text-slate-800 mb-1.5">Metode Pembaruan Data</span>
                        <div class="space-y-2">
                            <label class="flex items-start gap-3 p-3 border border-slate-200 rounded-xl bg-slate-50/70 hover:bg-blue-50/40 cursor-pointer">
                                <input type="radio"
                                       name="import_mode"
                                       value="replace"
                                       checked
                                       class="mt-0.5 border-slate-300 text-blue-700 focus:ring-blue-600">
                                <div>
                                    <div class="font-semibold text-slate-900">Ganti Seluruh Dataset (Replace)</div>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Menghapus daftar pelanggan lama lalu memuat dan menilai ulang seluruh data dari CSV.</p>
                                </div>
                            </label>
                            <label class="flex items-start gap-3 p-3 border border-slate-200 rounded-xl bg-slate-50/70 hover:bg-blue-50/40 cursor-pointer">
                                <input type="radio"
                                       name="import_mode"
                                       value="upsert"
                                       class="mt-0.5 border-slate-300 text-blue-700 focus:ring-blue-600">
                                <div>
                                    <div class="font-semibold text-slate-900">Gabung &amp; Perbarui (Upsert)</div>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Menambahkan data baru dan memperbarui pelanggan dengan kode yang sama.</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" x-on:click="csvModalOpen = false" class="px-4 py-2 border border-slate-200 rounded-lg font-medium text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                        <button type="submit"
                                :disabled="submittingForm"
                                class="px-4 py-2 bg-blue-700 text-white rounded-lg font-semibold hover:bg-blue-800 cursor-pointer disabled:opacity-60 disabled:cursor-wait"
                                x-text="submittingForm ? 'Mengimpor...' : 'Jalankan Impor & Evaluasi'"></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL SIMPAN HISTORY --}}
        <div x-show="historyModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/35 backdrop-blur-xs" x-on:click="historyModalOpen = false"></div>
            <div class="relative z-10 w-full max-w-lg bg-white border border-slate-200 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-blue-700">Arsip Perhitungan</span>
                        <h3 class="text-base font-bold text-slate-900">Simpan Snapshot Perhitungan</h3>
                    </div>
                    <button type="button" x-on:click="historyModalOpen = false" class="px-3 py-1.5 text-xs font-semibold border border-slate-200 rounded-lg hover:bg-slate-50 cursor-pointer">Tutup</button>
                </div>
                <form method="POST"
                      action="{{ route('spk.histories.store') }}"
                      x-on:submit.prevent="submitModalForm($event, 'history')"
                      class="p-5 space-y-4 text-xs">
                    @csrf
                    <div x-show="modalError" x-cloak class="px-3.5 py-2.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium" x-text="modalError"></div>
                    <div class="p-3.5 rounded-xl border border-blue-200 bg-blue-50/70 text-blue-950 space-y-1.5">
                        <div class="font-bold">Ringkasan Kondisi Saat Ini:</div>
                        <div class="font-mono-tabular text-[11px] flex flex-wrap gap-x-3 gap-y-1">
                            <span>Kebijakan: <strong x-text="historySummary.sessionName">{{ $activeSession->name }}</strong></span>
                            <span>CR: <strong x-text="historySummary.cr">{{ number_format($activeSession->cr, 4) }}</strong></span>
                            <span>Total: <strong x-text="historySummary.total">{{ number_format($macro['total'], 0, ',', '.') }}</strong></span>
                        </div>
                        <div class="font-mono-tabular text-[11px] text-blue-900">
                            Net 30: <strong x-text="historySummary.net30">{{ $macro['net_30'] }}</strong> &middot;
                            Net 14: <strong x-text="historySummary.net14">{{ $macro['net_14'] }}</strong> &middot;
                            CBD: <strong x-text="historySummary.cbd">{{ $macro['cbd'] }}</strong>
                        </div>
                    </div>

                    <div>
                        <label for="history_name" class="block font-semibold text-slate-800 mb-1.5">Nama Arsip History <span class="text-rose-600">*</span></label>
                        <input id="history_name"
                               type="text"
                               name="name"
                               required
                               maxlength="150"
                               value="Snapshot AHP-SAW — {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB"
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                    </div>

                    <div>
                        <label for="history_notes" class="block font-semibold text-slate-800 mb-1.5">Catatan (Opsional)</label>
                        <textarea id="history_notes"
                                  name="notes"
                                  rows="2"
                                  maxlength="500"
                                  placeholder="Misal: Evaluasi setelah penyesuaian bobot legalitas atau batch CSV baru..."
                                  class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" x-on:click="historyModalOpen = false" class="px-4 py-2 border border-slate-200 rounded-lg font-medium text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                        <button type="submit"
                                :disabled="submittingForm"
                                class="px-4 py-2 bg-blue-700 text-white rounded-lg font-semibold hover:bg-blue-800 cursor-pointer disabled:opacity-60 disabled:cursor-wait"
                                x-text="submittingForm ? 'Menyimpan...' : 'Simpan ke Arsip'"></button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
    window.__SPK_PAGE_CUSTOMERS__ = @js($pageCustomersPayload);
    window.__SPK_CRITERIA__ = @js($criteriaPayload);
    window.__SPK_DOSSIER_URL_TEMPLATE__ = @js(
        $selectedHistory
            ? route('spk.histories.dossier', ['history' => $selectedHistory->id, 'item' => '__ID__'])
            : route('spk.customers.dossier', ['customer' => '__ID__'])
    );

    function spkDashboard() {
        return {
            matrixMode: 'raw',
            criteriaMeta: window.__SPK_CRITERIA__ || [],
            pageCustomers: window.__SPK_PAGE_CUSTOMERS__ || [],
            dossierUrlTemplate: window.__SPK_DOSSIER_URL_TEMPLATE__ || '/customers/__ID__/dossier',
            dossierOpen: false,
            dossierLoading: false,
            dossierError: null,
            dossierData: null,
            activeCustomerId: null,
            expandedCriteria: {},
            expandAllCriteria: false,
            compareList: [],
            compareModalOpen: false,
            csvModalOpen: false,
            historyModalOpen: false,
            navLoading: false,
            submittingForm: false,
            modalError: null,
            selectedHistoryId: @js($selectedHistory?->id),
            historySummary: @js($dashboardHistorySummary),
            _navAbort: null,

            init() {
                window.addEventListener('popstate', () => {
                    this.loadUrl(window.location.href, false);
                });
            },

            handleLiveClick(e) {
                const anchor = e.target.closest('a[href]');
                if (!window.spkShouldInterceptLink(e, anchor)) return;
                e.preventDefault();
                this.loadUrl(anchor.href, true);
            },

            selectHistory(historyId) {
                const base = '{{ route('spk.dashboard') }}';
                const url = historyId ? `${base}?history_id=${encodeURIComponent(historyId)}` : base;
                this.loadUrl(url, true);
            },

            submitFilterForm(formOrEvent) {
                const form = formOrEvent?.target?.tagName === 'FORM' ? formOrEvent.target : formOrEvent;
                if (!form) return;
                const url = window.spkBuildGetUrl(form);
                this.loadUrl(url, true);
            },

            applyFetchedDoc(result, pushHistory = true) {
                try {
                    const destPath = new URL(result.url, window.location.origin).pathname;
                    if (destPath === '/login') {
                        window.location.href = result.url;
                        return false;
                    }
                } catch {
                    // ignore
                }

                const fresh = result.doc.getElementById('dashboard-live-region');
                const current = document.getElementById('dashboard-live-region');
                if (!fresh || !current) {
                    window.location.href = result.url;
                    return false;
                }

                current.innerHTML = fresh.innerHTML;
                window.spkSyncLayoutSlots(result.doc);

                const stateEl = result.doc.getElementById('dashboard-page-state');
                if (stateEl) {
                    try {
                        const state = JSON.parse(stateEl.textContent);
                        const historyChanged = this.selectedHistoryId !== state.selectedHistoryId;
                        this.pageCustomers = state.pageCustomers || [];
                        this.criteriaMeta = state.criteriaMeta || [];
                        this.dossierUrlTemplate = state.dossierUrlTemplate || this.dossierUrlTemplate;
                        this.selectedHistoryId = state.selectedHistoryId ?? null;
                        if (state.historySummary) {
                            this.historySummary = state.historySummary;
                        }
                        if (historyChanged) {
                            this.compareList = [];
                            this.compareModalOpen = false;
                            this.dossierOpen = false;
                        } else {
                            const validIds = new Set(this.pageCustomers.map(c => c.id));
                            this.compareList = this.compareList.filter(id => validIds.has(id));
                        }
                    } catch {
                        // ignore JSON parse error
                    }
                }

                if (pushHistory && result.url && result.url !== window.location.href) {
                    window.history.pushState({}, '', result.url);
                }

                return true;
            },

            async loadUrl(url, pushHistory = true) {
                if (this._navAbort) {
                    this._navAbort.abort();
                }
                const controller = new AbortController();
                this._navAbort = controller;
                this.navLoading = true;

                try {
                    const result = await window.spkFetchDocument(url, { signal: controller.signal });
                    this.applyFetchedDoc(result, pushHistory);
                } catch (err) {
                    if (err.name === 'AbortError') return;
                    window.location.href = url;
                } finally {
                    if (this._navAbort === controller) {
                        this.navLoading = false;
                        this._navAbort = null;
                    }
                }
            },

            async submitActionForm(e, confirmMessage = null) {
                if (confirmMessage && !window.confirm(confirmMessage)) return;
                const form = e.target;
                this.navLoading = true;

                try {
                    const result = await window.spkFetchDocument(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                    });
                    this.applyFetchedDoc(result, true);
                } catch {
                    form.submit();
                } finally {
                    this.navLoading = false;
                }
            },

            async submitModalForm(e, modalKey) {
                const form = e.target;
                if (this.submittingForm) return;
                this.submittingForm = true;
                this.modalError = null;

                try {
                    const result = await window.spkFetchDocument(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                    });
                    const errEl = result.doc.querySelector('[data-flash-error]');
                    if (errEl) {
                        this.modalError = errEl.textContent.trim();
                        return;
                    }

                    if (modalKey === 'csv') this.csvModalOpen = false;
                    if (modalKey === 'history') this.historyModalOpen = false;
                    form.reset();
                    this.applyFetchedDoc(result, true);
                } catch {
                    this.modalError = 'Gagal memproses permintaan. Silakan coba lagi.';
                } finally {
                    this.submittingForm = false;
                }
            },

            handleGlobalKeydown(e) {
                if (e.key === 'Escape') {
                    this.dossierOpen = false;
                    this.compareModalOpen = false;
                    this.csvModalOpen = false;
                    this.historyModalOpen = false;
                    return;
                }
                if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
                    e.preventDefault();
                    this.$refs.searchInput?.focus();
                }
            },

            async openDossier(customerId) {
                this.activeCustomerId = customerId;
                this.dossierOpen = true;
                this.dossierLoading = true;
                this.dossierError = null;
                this.expandedCriteria = {};
                this.expandAllCriteria = false;

                try {
                    const url = this.dossierUrlTemplate.replace('__ID__', customerId);
                    const response = await fetch(url, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!response.ok) {
                        throw new Error('Gagal memuat detail dossier pelanggan.');
                    }
                    this.dossierData = await response.json();
                } catch (err) {
                    this.dossierError = err.message || 'Terjadi kesalahan saat mengambil dossier.';
                } finally {
                    this.dossierLoading = false;
                }
            },

            closeDossier() {
                this.dossierOpen = false;
            },

            canNavigate(delta) {
                if (!this.activeCustomerId || this.pageCustomers.length === 0) return false;
                const idx = this.pageCustomers.findIndex(c => c.id === this.activeCustomerId);
                return idx >= 0 && (idx + delta) >= 0 && (idx + delta) < this.pageCustomers.length;
            },

            navigateDossier(delta) {
                const idx = this.pageCustomers.findIndex(c => c.id === this.activeCustomerId);
                if (idx >= 0 && this.pageCustomers[idx + delta]) {
                    this.openDossier(this.pageCustomers[idx + delta].id);
                }
            },

            toggleCriterionTrace(code) {
                if (this.expandAllCriteria) {
                    this.expandAllCriteria = false;
                    this.expandedCriteria = { [code]: false };
                    return;
                }
                this.expandedCriteria[code] = !this.expandedCriteria[code];
            },

            isCriterionExpanded(code) {
                return this.expandAllCriteria || Boolean(this.expandedCriteria[code]);
            },

            toggleCompare(customerId) {
                const idx = this.compareList.indexOf(customerId);
                if (idx >= 0) {
                    this.compareList.splice(idx, 1);
                } else if (this.compareList.length < 3) {
                    this.compareList.push(customerId);
                }
            },

            isCompared(customerId) {
                return this.compareList.includes(customerId);
            },

            comparedCustomers() {
                return this.pageCustomers.filter(c => this.compareList.includes(c.id));
            },

            topBadgeClass(top) {
                if (top === 'NET_30') return 'status-net30';
                if (top === 'NET_14') return 'status-net14';
                return 'status-cbd';
            },

            segmentColor(idx) {
                return ['bg-blue-700', 'bg-indigo-600', 'bg-sky-500', 'bg-blue-500', 'bg-amber-500', 'bg-slate-600', 'bg-cyan-600'][idx % 7];
            }
        };
    }
</script>
@endsection
