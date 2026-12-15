@extends('layouts.app')

@section('title', 'Master & Konfigurasi SPK — SPK Kredit B2B')

@section('header_status')
    <div class="hidden xl:inline-flex items-center gap-2 px-3 py-1.5 rounded-full border border-slate-200 bg-slate-50 text-xs text-slate-600 whitespace-nowrap shrink-0">
        <span>Kriteria: <strong class="font-mono-tabular text-slate-900">{{ $activeCriteriaCount }}/{{ $maxCriteria }}</strong></span>
        <span class="text-slate-300">&bull;</span>
        <span>Net 30 &ge; <strong class="font-mono-tabular text-slate-900">{{ number_format($thresholds['net_30'], 2) }}</strong></span>
        <span class="text-slate-300">&bull;</span>
        <span>Net 14 &ge; <strong class="font-mono-tabular text-slate-900">{{ number_format($thresholds['net_14'], 2) }}</strong></span>
    </div>
@endsection

@section('nav_actions')
    <a href="{{ route('spk.ahp.inspector') }}"
       class="px-3 py-2 text-xs font-semibold rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition-colors">
        Atur Bobot AHP ({{ $activeCriteriaCount }}&times;{{ $activeCriteriaCount }})
    </a>
@endsection

@section('content')
@php
    $criteriaJsPayload = $criteria->map(fn ($c) => [
        'id' => $c->id,
        'code' => $c->code,
        'name' => $c->name,
        'type' => $c->type,
        'rule_type' => $c->rule_type,
        'target_value' => $c->target_value,
        'description' => $c->description,
        'source_columns' => implode(', ', $c->source_columns ?? []),
        'rubric_json' => json_encode($c->rubric ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        'rule_config_json' => json_encode($c->rule_config ?? new stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        'sort_order' => $c->sort_order,
        'is_active' => (bool) $c->is_active,
    ])->values();
@endphp

<div x-data="masterConsole()"
     x-on:master-navigate.window="loadUrl($event.detail.url)"
     class="space-y-6">

    <div x-show="navLoading" x-cloak class="fixed top-0 left-0 right-0 z-50 h-0.5 bg-blue-600 animate-pulse"></div>

    <div id="master-live-region"
         x-on:click="handleLiveClick($event)"
         :class="navLoading ? 'opacity-65 pointer-events-none transition-opacity duration-150' : 'transition-opacity duration-150'"
         class="space-y-6">

    @if (session('status'))
        <div class="border border-blue-200 bg-blue-50 text-blue-900 px-4 py-3 rounded-xl text-sm font-medium flex items-center justify-between gap-3">
            <span>{{ session('status') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-xs font-semibold text-blue-700 hover:text-blue-950 cursor-pointer">Tutup</button>
        </div>
    @endif

    @if (session('error'))
        <div data-flash-error="1" class="border border-rose-200 bg-rose-50 text-rose-900 px-4 py-3 rounded-xl text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div data-flash-error="1" class="border border-rose-200 bg-rose-50 text-rose-900 px-4 py-3 rounded-xl text-sm font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Page Title & Clean Tabs --}}
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200/80 text-[11px] font-semibold text-blue-800">
                Pengaturan Sistem
            </div>
            <h1 class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Master &amp; Konfigurasi SPK</h1>
            <p class="mt-1 text-sm text-slate-600">Kelola daftar kriteria penilaian, batas kelayakan tempo (ToP), data pelanggan, serta akun pengguna sistem.</p>
        </div>

        <div class="inline-flex flex-wrap items-center bg-slate-100 p-1 rounded-xl border border-slate-200 text-xs">
            <a href="{{ route('spk.master.index', ['tab' => 'criteria']) }}"
               class="px-3.5 py-2 rounded-lg transition-all {{ $activeTab === 'criteria' ? 'bg-white text-blue-700 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                1. Kriteria Penilaian ({{ $criteria->count() }})
            </a>
            <a href="{{ route('spk.master.index', ['tab' => 'thresholds']) }}"
               class="px-3.5 py-2 rounded-lg transition-all {{ $activeTab === 'thresholds' ? 'bg-white text-blue-700 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                2. Batas Nilai Tempo (ToP)
            </a>
            <a href="{{ route('spk.master.index', ['tab' => 'customers']) }}"
               class="px-3.5 py-2 rounded-lg transition-all {{ $activeTab === 'customers' ? 'bg-white text-blue-700 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                3. Data Pelanggan ({{ number_format($customers->total(), 0, ',', '.') }})
            </a>
            <a href="{{ route('spk.master.index', ['tab' => 'users']) }}"
               class="px-3.5 py-2 rounded-lg transition-all {{ $activeTab === 'users' ? 'bg-white text-blue-700 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                4. Master User ({{ number_format($userStats['total'], 0, ',', '.') }})
            </a>
        </div>
    </div>

    {{-- TAB 1: MASTER KRITERIA FLEKSIBEL --}}
    @if ($activeTab === 'criteria')
        <div class="space-y-5">
            {{-- Telemetry Cards (3 Clean Cards) --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
                    <div class="text-xs font-medium text-slate-500">Kriteria Aktif</div>
                    <div class="mt-1.5 text-2xl font-bold font-mono-tabular text-slate-900">{{ $activeCriteriaCount }} <span class="text-xs font-normal text-slate-400">/ {{ $minCriteria }}–{{ $maxCriteria }} maks</span></div>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
                    <div class="text-xs font-medium text-slate-500">Jenis Kriteria Aktif</div>
                    <div class="mt-2 text-xs text-slate-700 flex flex-wrap gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold border border-blue-200">Benefit: {{ $criteria->where('is_active', true)->where('type', 'benefit')->count() }}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 font-semibold border border-rose-200">Cost: {{ $criteria->where('is_active', true)->where('type', 'cost')->count() }}</span>
                        @if ($criteria->where('is_active', true)->whereIn('type', ['target', 'threshold'])->count() > 0)
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold border border-amber-200">Target/Ambang: {{ $criteria->where('is_active', true)->whereIn('type', ['target', 'threshold'])->count() }}</span>
                        @endif
                    </div>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
                    <div class="text-xs font-medium text-slate-500">Kebijakan AHP Aktif</div>
                    <div class="mt-1.5 text-xs font-semibold text-slate-900 truncate">{{ $activeSession?->name ?? '-' }}</div>
                    <div class="text-[11px] font-mono-tabular text-slate-500 mt-0.5">CR = {{ number_format((float) ($activeSession?->cr ?? 0), 4) }}</div>
                </div>
            </div>

            {{-- Criteria Table --}}
            <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Daftar Kriteria Penilaian</h2>
                        <p class="text-xs text-slate-500">Setiap perubahan otomatis menyinkronkan matriks bobot AHP dan peringkat pelanggan</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('spk.ahp.reset') }}" x-on:submit.prevent="submitActionForm($event)">
                            @csrf
                            <input type="hidden" name="return_to" value="master">
                            <button type="submit" class="px-3 py-2 text-xs font-semibold border border-slate-200 bg-white hover:bg-slate-100 rounded-lg text-slate-700 cursor-pointer">
                                Kembalikan 5 Kriteria Awal
                            </button>
                        </form>
                        <button type="button"
                                x-on:click="openNewCriterion()"
                                class="px-3.5 py-2 bg-blue-700 text-white text-xs font-semibold rounded-lg hover:bg-blue-800 transition-colors cursor-pointer">
                            + Tambah Kriteria Baru
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-semibold text-slate-500">
                                <th class="text-left px-3 py-2.5 whitespace-nowrap">Kode</th>
                                <th class="text-left px-2.5 py-2.5">Nama &amp; Keterangan</th>
                                <th class="text-left px-2.5 py-2.5 whitespace-nowrap">Sifat</th>
                                <th class="text-left px-2.5 py-2.5">Aturan &amp; Kolom Data</th>
                                <th class="text-right px-2.5 py-2.5 whitespace-nowrap">Bobot</th>
                                <th class="text-center px-2.5 py-2.5 whitespace-nowrap">Status</th>
                                <th class="text-right px-3 py-2.5 whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($criteria as $criterion)
                                <tr class="hover:bg-slate-50/70 {{ ! $criterion->is_active ? 'opacity-60 bg-slate-50/60' : '' }}">
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <span class="font-mono-tabular text-[11px] text-slate-400 mr-1">#{{ $criterion->sort_order }}</span>
                                        <span class="font-mono-tabular font-bold px-2 py-0.5 bg-blue-50 text-blue-700 border border-blue-200 rounded-md">{{ $criterion->code }}</span>
                                    </td>
                                    <td class="px-2.5 py-2.5 max-w-[220px]">
                                        <div class="font-semibold text-slate-900">{{ $criterion->name }}</div>
                                        <div class="text-[11px] text-slate-500 truncate">{{ $criterion->description ?: '-' }}</div>
                                    </td>
                                    <td class="px-2.5 py-2.5 whitespace-nowrap">
                                        @php
                                            $typeExplain = match ($criterion->type) {
                                                'cost' => 'Cost (Makin kecil makin baik)',
                                                'target' => 'Target ideal',
                                                'threshold' => 'Batas ambang',
                                                default => 'Benefit (Makin besar makin baik)',
                                            };
                                        @endphp
                                        <span class="px-2 py-0.5 text-[10px] font-semibold uppercase rounded-full border {{ $criterion->type === 'cost' ? 'status-cbd' : ($criterion->type === 'benefit' ? 'status-net30' : 'status-net14') }}" title="{{ $typeExplain }}">
                                            {{ $criterion->type }}
                                        </span>
                                        @if (in_array($criterion->type, ['target', 'threshold'], true) && $criterion->target_value !== null)
                                            <span class="ml-1 font-mono-tabular text-[11px] text-slate-500">T={{ number_format($criterion->target_value, 2) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-2.5 py-2.5">
                                        <div class="font-mono-tabular text-[11px] text-slate-800">{{ $criterion->rule_type }}</div>
                                        <div class="font-mono-tabular text-[10px] text-slate-500 truncate max-w-[170px]">
                                            {{ implode(', ', $criterion->source_columns ?? []) }}
                                        </div>
                                    </td>
                                    <td class="px-2.5 py-2.5 text-right font-mono-tabular font-bold text-slate-900 whitespace-nowrap">
                                        {{ $criterion->is_active ? number_format($criterion->weight * 100, 2) . '%' : '0.00%' }}
                                    </td>
                                    <td class="px-2.5 py-2.5 text-center whitespace-nowrap">
                                        <form method="POST" action="{{ route('spk.master.criteria.toggle', $criterion) }}" x-on:submit.prevent="submitActionForm($event)" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="px-2.5 py-0.5 text-[10px] font-semibold rounded-full cursor-pointer {{ $criterion->is_active ? 'status-net30' : 'border border-slate-200 bg-slate-100 text-slate-500' }}">
                                                {{ $criterion->is_active ? 'AKTIF' : 'NONAKTIF' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-2">
                                        <button type="button"
                                                x-on:click="openEditCriterion({{ $criterion->id }})"
                                                class="text-xs font-semibold text-blue-700 hover:underline cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST"
                                              action="{{ route('spk.master.criteria.destroy', $criterion) }}"
                                              x-on:submit.prevent="submitActionForm($event, 'Hapus kriteria {{ $criterion->code }}?')"
                                              class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    @endif

    {{-- TAB 2: MASTER AMBANG KEPUTUSAN --}}
    @if ($activeTab === 'thresholds')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <section class="lg:col-span-7 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70">
                    <span class="text-xs font-semibold text-blue-700">Batas Klasifikasi Rekomendasi</span>
                    <h2 class="text-sm font-bold text-slate-900">Pengaturan Skor Minimal Net 30, Net 14, dan CBD</h2>
                </div>

                <form method="POST" action="{{ route('spk.master.thresholds.update') }}" x-on:submit.prevent="submitActionForm($event)" class="p-5 space-y-5 text-xs">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="net_30" class="block font-semibold text-slate-800 mb-1.5">Minimal Skor Net 30 Hari (Layak Kredit)</label>
                            <input id="net_30"
                                   type="number"
                                   name="net_30"
                                   step="0.01"
                                   min="0.02"
                                   max="1"
                                   x-model.number="thresholdNet30"
                                   required
                                   class="w-full px-3.5 py-2.5 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                            <p class="mt-1.5 text-[11px] text-slate-500">Standar awal: <span class="font-mono-tabular font-semibold">0.80</span></p>
                        </div>

                        <div>
                            <label for="net_14" class="block font-semibold text-slate-800 mb-1.5">Minimal Skor Net 14 Hari (Bersyarat)</label>
                            <input id="net_14"
                                   type="number"
                                   name="net_14"
                                   step="0.01"
                                   min="0.01"
                                   max="0.99"
                                   x-model.number="thresholdNet14"
                                   required
                                   class="w-full px-3.5 py-2.5 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                            <p class="mt-1.5 text-[11px] text-slate-500">Standar awal: <span class="font-mono-tabular font-semibold">0.60</span> (harus di bawah Net 30).</p>
                        </div>
                    </div>

                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2.5">
                        <div class="text-xs font-semibold text-slate-700">Pratinjau Rentang Keputusan</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 font-mono-tabular text-xs">
                            <div class="p-3 bg-white border border-slate-200 rounded-lg">
                                <span class="px-2 py-0.5 rounded-full status-net30 text-[10px] font-semibold">NET_30</span>
                                <div class="mt-1.5 font-semibold text-slate-900">Skor &ge; <span x-text="Number(thresholdNet30).toFixed(2)"></span></div>
                            </div>
                            <div class="p-3 bg-white border border-slate-200 rounded-lg">
                                <span class="px-2 py-0.5 rounded-full status-net14 text-[10px] font-semibold">NET_14</span>
                                <div class="mt-1.5 font-semibold text-slate-900"><span x-text="Number(thresholdNet14).toFixed(2)"></span> – <span x-text="Math.max(0, Number(thresholdNet30) - 0.0001).toFixed(4)"></span></div>
                            </div>
                            <div class="p-3 bg-white border border-slate-200 rounded-lg">
                                <span class="px-2 py-0.5 rounded-full status-cbd text-[10px] font-semibold">CBD</span>
                                <div class="mt-1.5 font-semibold text-slate-900">Skor &lt; <span x-text="Number(thresholdNet14).toFixed(2)"></span></div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                        <button type="submit" class="px-4 py-2.5 bg-blue-700 text-white font-semibold rounded-lg hover:bg-blue-800 cursor-pointer">
                            Simpan &amp; Hitung Ulang Pelanggan
                        </button>
                    </div>
                </form>

                <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/70 flex items-center justify-between text-xs">
                    <span class="text-slate-600">Kembalikan ke batas nilai standar (0.80 / 0.60)?</span>
                    <form method="POST" action="{{ route('spk.master.thresholds.reset') }}" x-on:submit.prevent="submitActionForm($event)">
                        @csrf
                        <button type="submit" class="px-3.5 py-1.5 border border-slate-200 bg-white hover:bg-slate-100 rounded-lg font-semibold text-slate-700 cursor-pointer">
                            Reset Default (0.80 / 0.60)
                        </button>
                    </form>
                </div>
            </section>

            <section class="lg:col-span-5 bg-white border border-slate-200 rounded-xl p-5 shadow-2xs space-y-3 text-xs">
                <div class="text-xs font-semibold text-blue-700">Panduan Kebijakan</div>
                <h3 class="text-sm font-bold text-slate-900">Dampak Mengubah Batas Nilai</h3>
                <ul class="space-y-2.5 text-slate-600 list-disc list-inside leading-relaxed">
                    <li><strong class="text-slate-900">Lebih Ketat (misal 0.85 / 0.65):</strong> Lebih banyak pelanggan diarahkan ke bayar tunai (<span class="font-mono-tabular">CBD</span>) untuk menekan risiko piutang bermasalah.</li>
                    <li><strong class="text-slate-900">Lebih Longgar (misal 0.75 / 0.55):</strong> Membuka akses fasilitas tempo <span class="font-mono-tabular">NET_14</span> dan <span class="font-mono-tabular">NET_30</span> lebih luas untuk mendorong penjualan.</li>
                    <li>Perubahan langsung memperbarui status seluruh pelanggan di Dashboard maupun ekspor laporan.</li>
                </ul>
            </section>
        </div>
    @endif

    {{-- TAB 3: MASTER PELANGGAN --}}
    @if ($activeTab === 'customers')
        <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
                <form method="GET" action="{{ route('spk.master.index') }}" x-on:submit.prevent="submitFilterForm($event)" class="flex items-center gap-2 flex-1 min-w-[240px]">
                    <input type="hidden" name="tab" value="customers">
                    <input type="text"
                           name="customer_search"
                           value="{{ $customerSearch }}"
                           placeholder="Cari kode, nama perusahaan, PIC, atau NPWP..."
                           class="flex-1 max-w-md px-3.5 py-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-blue-600">
                    <button type="submit" class="px-4 py-2 bg-blue-700 text-white text-xs rounded-lg font-semibold hover:bg-blue-800 cursor-pointer">
                        Cari
                    </button>
                </form>

                <button type="button"
                        x-on:click="openNewCustomer()"
                        class="px-4 py-2 bg-blue-700 text-white text-xs font-semibold rounded-lg hover:bg-blue-800 cursor-pointer">
                    + Tambah Pelanggan Manual
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-semibold text-slate-500">
                            <th class="text-left px-4 py-3">Kode &amp; Perusahaan</th>
                            <th class="text-left px-3 py-3">Badan Usaha / Tipe</th>
                            <th class="text-left px-3 py-3">Legalitas</th>
                            <th class="text-left px-3 py-3">PIC / Telepon</th>
                            <th class="text-right px-3 py-3">Peringkat &amp; Rekomendasi</th>
                            <th class="text-right px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($customers as $cust)
                            @php
                                $assess = $cust->activeAssessment;
                                $custJson = [
                                    'id' => $cust->id,
                                    'customer_code' => $cust->customer_code,
                                    'customer_name' => $cust->customer_name,
                                    'business_entity' => $cust->business_entity,
                                    'business_entity_name' => $cust->business_entity_name,
                                    'customer_type' => $cust->customer_type,
                                    'npwp' => $cust->npwp,
                                    'nib' => $cust->nib,
                                    'sppkp' => $cust->sppkp,
                                    'pic' => $cust->pic,
                                    'nik' => $cust->nik,
                                    'img_ktp' => $cust->img_ktp,
                                    'delivery_address' => $cust->delivery_address,
                                    'billing_address' => $cust->billing_address,
                                    'delivery_phone' => $cust->delivery_phone,
                                    'email' => $cust->email,
                                    'current_payment_term' => $cust->current_payment_term,
                                    'status' => $cust->status,
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="font-mono-tabular text-[11px] text-slate-500">{{ $cust->customer_code }}</div>
                                    <div class="font-semibold text-slate-900">{{ $cust->customer_name }}</div>
                                </td>
                                <td class="px-3 py-3 font-mono-tabular text-[11px]">
                                    <div class="font-semibold text-slate-800">{{ strtoupper($cust->business_entity ?: '-') }}</div>
                                    <div class="text-slate-500">{{ strtoupper($cust->customer_type ?: '-') }}</div>
                                </td>
                                <td class="px-3 py-3 font-mono-tabular text-[11px] text-slate-500">
                                    <div>NPWP: {{ $cust->npwp ?: '-' }}</div>
                                    <div>NIB: {{ $cust->nib ?: '-' }}</div>
                                </td>
                                <td class="px-3 py-3 text-[11px]">
                                    <div class="text-slate-900 font-medium">{{ $cust->pic ?: '-' }}</div>
                                    <div class="font-mono-tabular text-slate-500">{{ $cust->delivery_phone ?: '-' }}</div>
                                </td>
                                <td class="px-3 py-3 text-right font-mono-tabular whitespace-nowrap">
                                    @if ($assess)
                                        <span class="font-bold text-slate-900">#{{ $assess->rank }}</span>
                                        <span class="text-slate-500 ml-1">({{ number_format($assess->preference_score, 4) }})</span>
                                        <span class="ml-1.5 px-2 py-0.5 text-[10px] font-semibold rounded-full {{ $assess->recommended_top === 'NET_30' ? 'status-net30' : ($assess->recommended_top === 'NET_14' ? 'status-net14' : 'status-cbd') }}">
                                            {{ $assess->recommended_top }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">Belum dinilai</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <button type="button"
                                            x-on:click='openEditCustomer(@json($custJson))'
                                            class="text-xs font-semibold text-blue-700 hover:underline cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST"
                                          action="{{ route('spk.master.customers.destroy', $cust) }}"
                                          x-on:submit.prevent="submitActionForm($event, 'Hapus pelanggan {{ $cust->customer_code }}?')"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-xs text-slate-500">Belum ada data pelanggan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/70">
                {{ $customers->links() }}
            </div>
        </section>
    @elseif ($activeTab === 'users')
        {{-- TAB 4: MASTER USER --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
                <div class="text-xs font-medium text-slate-500">Total Akun Terdaftar</div>
                <div class="mt-1 text-2xl font-bold font-mono-tabular text-slate-900">{{ number_format($userStats['total'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[11px] text-slate-500">Seluruh akun dibuat oleh Admin tanpa registrasi publik.</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
                <div class="text-xs font-medium text-slate-500">Akun Admin</div>
                <div class="mt-1 text-2xl font-bold font-mono-tabular text-indigo-700">{{ number_format($userStats['admin'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[11px] text-slate-500">Akses penuh termasuk Master Kriteria, Pelanggan, dan User.</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
                <div class="text-xs font-medium text-slate-500">Akun Manager</div>
                <div class="mt-1 text-2xl font-bold font-mono-tabular text-blue-700">{{ number_format($userStats['manager'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[11px] text-slate-500">Akses portofolio, drilldown, history, What-If, dan Inspector AHP.</div>
            </div>
        </div>

        <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
                <form method="GET" action="{{ route('spk.master.index') }}" x-on:submit.prevent="submitFilterForm($event)" class="flex flex-wrap items-center gap-2 flex-1 min-w-[260px]">
                    <input type="hidden" name="tab" value="users">
                    <input type="text"
                           name="user_search"
                           value="{{ $userSearch }}"
                           placeholder="Cari nama atau email pengguna..."
                           class="flex-1 min-w-[180px] max-w-sm px-3.5 py-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-blue-600">
                    <select name="user_role"
                            x-on:change="submitFilterForm($event.target.form)"
                            class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-blue-600">
                        <option value="">Semua Role</option>
                        <option value="{{ \App\Models\User::ROLE_ADMIN }}" @selected($userRoleFilter === \App\Models\User::ROLE_ADMIN)>Admin</option>
                        <option value="{{ \App\Models\User::ROLE_MANAGER }}" @selected($userRoleFilter === \App\Models\User::ROLE_MANAGER)>Manager</option>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-blue-700 text-white text-xs rounded-lg font-semibold hover:bg-blue-800 cursor-pointer">
                        Filter
                    </button>
                    @if ($userSearch !== '' || $userRoleFilter !== '')
                        <a href="{{ route('spk.master.index', ['tab' => 'users']) }}"
                           class="px-3 py-2 text-xs font-medium text-slate-600 border border-slate-200 rounded-lg hover:bg-white">
                            Reset
                        </a>
                    @endif
                </form>

                <button type="button"
                        x-on:click="openNewUser()"
                        class="px-4 py-2 bg-blue-700 text-white text-xs font-semibold rounded-lg hover:bg-blue-800 cursor-pointer">
                    + Tambah User
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-semibold text-slate-500">
                            <th class="text-left px-4 py-3">Nama Pengguna</th>
                            <th class="text-left px-3 py-3">Email</th>
                            <th class="text-left px-3 py-3">Role</th>
                            <th class="text-left px-3 py-3">Terdaftar</th>
                            <th class="text-right px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $managedUser)
                            @php
                                $isCurrentUser = auth()->id() === $managedUser->id;
                                $isLastAdmin = $managedUser->isAdmin() && $userStats['admin'] <= 1;
                                $userJson = [
                                    'id' => $managedUser->id,
                                    'name' => $managedUser->name,
                                    'email' => $managedUser->email,
                                    'role' => $managedUser->role,
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-slate-900">{{ $managedUser->name }}</span>
                                        @if ($isCurrentUser)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                                Akun Anda
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-3 font-mono-tabular text-slate-700">{{ $managedUser->email }}</td>
                                <td class="px-3 py-3">
                                    @if ($managedUser->isAdmin())
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            Admin
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                            Manager
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-slate-500 font-mono-tabular">
                                    {{ $managedUser->created_at?->format('d/m/Y H:i') ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <button type="button"
                                            x-on:click='openEditUser(@json($userJson))'
                                            class="text-xs font-semibold text-blue-700 hover:underline cursor-pointer">
                                        Edit
                                    </button>
                                    @if ($isCurrentUser || $isLastAdmin)
                                        <span class="text-xs font-semibold text-slate-300 cursor-not-allowed"
                                              title="{{ $isCurrentUser ? 'Tidak dapat menghapus akun yang sedang aktif' : 'Minimal harus ada satu akun Admin' }}">
                                            Hapus
                                        </span>
                                    @else
                                        <form method="POST"
                                              action="{{ route('spk.master.users.destroy', $managedUser) }}"
                                              x-on:submit.prevent="submitActionForm($event, 'Hapus akun {{ $managedUser->name }} ({{ $managedUser->email }})?')"
                                              class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-xs text-slate-500">Tidak ada akun pengguna yang sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/70">
                {{ $users->links() }}
            </div>
        </section>
    @endif

        @php
            $masterPageState = [
                'criteriaList' => $criteriaJsPayload,
                'thresholdNet30' => (float) $thresholds['net_30'],
                'thresholdNet14' => (float) $thresholds['net_14'],
                'previewCustomerId' => (string) ($sampleCustomers->first()?->id ?? ''),
            ];
        @endphp
        <script type="application/json" id="master-page-state">@json($masterPageState)</script>
    </div>

    {{-- MODAL TAMBAH / EDIT KRITERIA --}}
    <div x-show="criterionModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/35 backdrop-blur-xs" x-on:click="criterionModalOpen = false"></div>
        <div class="relative z-10 w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white border border-slate-200 rounded-2xl shadow-xl">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between sticky top-0 bg-white z-10">
                <div>
                    <span class="text-xs font-semibold text-blue-700">Konfigurasi Kriteria</span>
                    <h3 class="text-base font-bold text-slate-900" x-text="editingCriterionId ? 'Edit Kriteria Penilaian' : 'Tambah Kriteria Baru'"></h3>
                </div>
                <button type="button" x-on:click="criterionModalOpen = false" class="px-3 py-1.5 text-xs font-semibold border border-slate-200 rounded-lg hover:bg-slate-50 cursor-pointer">Tutup</button>
            </div>

            <form method="POST"
                  :action="editingCriterionId ? '/master/criteria/' + editingCriterionId : '{{ route('spk.master.criteria.store') }}'"
                  x-on:submit.prevent="submitModalForm($event, 'criterion')"
                  class="p-5 space-y-4 text-xs">
                @csrf
                <template x-if="editingCriterionId">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div x-show="modalError" x-cloak class="px-3.5 py-2.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium" x-text="modalError"></div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Kode Kriteria</label>
                        <input type="text" name="code" x-model="cForm.code" required placeholder="Misal: C6"
                               class="w-full px-3 py-2 font-mono-tabular uppercase bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-800 mb-1">Nama Kriteria</label>
                        <input type="text" name="name" x-model="cForm.name" required placeholder="Misal: Kelengkapan Kontak Digital"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Sifat Penilaian</label>
                        <select name="type" x-model="cForm.type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                            <option value="benefit">benefit (makin besar makin baik)</option>
                            <option value="cost">cost (makin kecil makin baik)</option>
                            <option value="target">target (mendekati nilai T)</option>
                            <option value="threshold">threshold (batas minimal T)</option>
                        </select>
                    </div>
                    <div x-show="cForm.type === 'target' || cForm.type === 'threshold'">
                        <label class="block font-semibold text-slate-800 mb-1">Nilai Target (T)</label>
                        <input type="number" step="0.01" min="0" name="target_value" x-model="cForm.target_value"
                               :required="cForm.type === 'target' || cForm.type === 'threshold'"
                               class="w-full px-3 py-2 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Urutan Tampil</label>
                        <input type="number" min="1" max="99" name="sort_order" x-model="cForm.sort_order"
                               class="w-full px-3 py-2 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Metode Penilaian Otomatis</label>
                        <select name="rule_type" x-model="cForm.rule_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                            <option value="presence_count">presence_count (Hitung kolom terisi)</option>
                            <option value="keyword_map">keyword_map (Cocokkan kata kunci)</option>
                            <option value="numeric_range">numeric_range (Rentang / angka langsung)</option>
                            <option value="builtin_c1">builtin_c1 (Badan Usaha)</option>
                            <option value="builtin_c2">builtin_c2 (Legalitas NPWP/NIB/SPPKP)</option>
                            <option value="builtin_c3">builtin_c3 (Identitas PIC)</option>
                            <option value="builtin_c4">builtin_c4 (Repeat Order)</option>
                            <option value="builtin_c5">builtin_c5 (Risiko Anomali)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Kolom Sumber CSV (pisahkan koma)</label>
                        <input type="text" name="source_columns" x-model="cForm.source_columns" required
                               placeholder="Misal: email, web, mobile1"
                               class="w-full px-3 py-2 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                        <div class="mt-1.5 flex flex-wrap gap-1">
                            @foreach (array_slice($availableColumns, 0, 10) as $colName)
                                <button type="button"
                                        x-on:click="appendColumn('{{ $colName }}')"
                                        class="px-2 py-0.5 text-[10px] font-mono-tabular bg-slate-100 border border-slate-200 rounded hover:bg-blue-50 hover:border-blue-200 cursor-pointer">
                                    +{{ $colName }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-800 mb-1">Deskripsi</label>
                    <input type="text" name="description" x-model="cForm.description"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                </div>

                <div>
                    <label class="block font-semibold text-slate-800 mb-1">Konfigurasi Aturan JSON (<span class="font-mono-tabular">rule_config</span>)</label>
                    <textarea name="rule_config_json" x-model="cForm.rule_config_json" rows="4"
                              placeholder='Contoh keyword_map: {"mappings":[{"keyword":"Active","score":5}],"default_score":1}'
                              class="w-full px-3 py-2 font-mono-tabular text-[11px] bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600"></textarea>
                    <p class="mt-1 text-[10px] text-slate-500">
                        <strong>presence_count:</strong> <code>{"score_map":{"0":1,"1":3,"2":5}}</code> &bull;
                        <strong>keyword_map:</strong> <code>{"mappings":[{"keyword":"Active","score":5}],"default_score":1}</code> &bull;
                        <strong>numeric_range:</strong> <code>{"ranges":[{"min":10,"max":100,"score":5}],"use_raw_numeric":false}</code>
                    </p>
                </div>

                <div>
                    <label class="block font-semibold text-slate-800 mb-1">Rubrik Penilaian JSON</label>
                    <textarea name="rubric_json" x-model="cForm.rubric_json" rows="3"
                              class="w-full px-3 py-2 font-mono-tabular text-[11px] bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600"></textarea>
                </div>

                <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-700">Uji Aturan pada Sampel Pelanggan</span>
                        <div class="flex items-center gap-2">
                            <select x-model="previewCustomerId" class="px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg">
                                @foreach ($sampleCustomers as $sample)
                                    <option value="{{ $sample->id }}">{{ $sample->customer_code }} — {{ Str::limit($sample->customer_name, 22) }}</option>
                                @endforeach
                            </select>
                            <button type="button" x-on:click="runRulePreview()" class="px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold hover:bg-slate-100 cursor-pointer">
                                Uji Aturan
                            </button>
                        </div>
                    </div>
                    <div x-show="previewOutput" x-cloak class="text-xs font-mono-tabular text-slate-900 bg-white border border-slate-200 rounded-lg p-2.5">
                        Skor Hasil: <strong class="text-blue-700" x-text="previewOutput?.score"></strong> &mdash; <span x-text="previewOutput?.trace?.rule_matched"></span>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-slate-800 cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="cForm.is_active" class="rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                    <span>Aktifkan kriteria ini dalam pembobotan AHP &amp; pemeringkatan pelanggan</span>
                </label>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" x-on:click="criterionModalOpen = false" class="px-4 py-2 border border-slate-200 rounded-lg text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit"
                            :disabled="submittingForm"
                            class="px-4 py-2 bg-blue-700 text-white rounded-lg font-semibold hover:bg-blue-800 cursor-pointer disabled:opacity-60 disabled:cursor-wait"
                            x-text="submittingForm ? 'Menyimpan...' : 'Simpan & Sinkronkan SPK'">
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL TAMBAH / EDIT PELANGGAN MANUAL --}}
    <div x-show="customerModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/35 backdrop-blur-xs" x-on:click="customerModalOpen = false"></div>
        <div class="relative z-10 w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white border border-slate-200 rounded-2xl shadow-xl">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between sticky top-0 bg-white z-10">
                <div>
                    <span class="text-xs font-semibold text-blue-700">Data Pelanggan</span>
                    <h3 class="text-base font-bold text-slate-900" x-text="editingCustomerId ? 'Edit Data Pelanggan' : 'Tambah Pelanggan Baru Manual'"></h3>
                </div>
                <button type="button" x-on:click="customerModalOpen = false" class="px-3 py-1.5 text-xs font-semibold border border-slate-200 rounded-lg hover:bg-slate-50 cursor-pointer">Tutup</button>
            </div>

            <form method="POST"
                  :action="editingCustomerId ? '/master/customers/' + editingCustomerId : '{{ route('spk.master.customers.store') }}'"
                  x-on:submit.prevent="submitModalForm($event, 'customer')"
                  class="p-5 space-y-3.5 text-xs">
                @csrf
                <template x-if="editingCustomerId">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div x-show="modalError" x-cloak class="px-3.5 py-2.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium" x-text="modalError"></div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Kode Pelanggan *</label>
                        <input type="text" name="customer_code" x-model="custForm.customer_code" required placeholder="C-9901"
                               class="w-full px-3 py-2 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-800 mb-1">Nama Perusahaan / Pelanggan *</label>
                        <input type="text" name="customer_name" x-model="custForm.customer_name" required
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Badan Usaha</label>
                        <select name="business_entity" x-model="custForm.business_entity" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg">
                            <option value="pt">PT</option>
                            <option value="cv">CV</option>
                            <option value="koperasi">Koperasi</option>
                            <option value="yayasan">Yayasan</option>
                            <option value="toko">Toko / UD</option>
                            <option value="individu">Individu</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Tipe Pelanggan</label>
                        <select name="customer_type" x-model="custForm.customer_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg">
                            <option value="reseller">reseller</option>
                            <option value="enduser">enduser</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Term Eksisting</label>
                        <input type="text" name="current_payment_term" x-model="custForm.current_payment_term" placeholder="CBD / 14 Days / 30 Days"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">NPWP</label>
                        <input type="text" name="npwp" x-model="custForm.npwp" class="w-full px-3 py-2 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">NIB</label>
                        <input type="text" name="nib" x-model="custForm.nib" class="w-full px-3 py-2 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">SPPKP</label>
                        <input type="text" name="sppkp" x-model="custForm.sppkp" class="w-full px-3 py-2 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Nama PIC</label>
                        <input type="text" name="pic" x-model="custForm.pic" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">NIK PIC</label>
                        <input type="text" name="nik" x-model="custForm.nik" class="w-full px-3 py-2 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">URL Dokumen KTP</label>
                        <input type="text" name="img_ktp" x-model="custForm.img_ktp" class="w-full px-3 py-2 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Telepon Pengiriman</label>
                        <input type="text" name="delivery_phone" x-model="custForm.delivery_phone" class="w-full px-3 py-2 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Email</label>
                        <input type="email" name="email" x-model="custForm.email" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Alamat Pengiriman</label>
                        <textarea name="delivery_address" x-model="custForm.delivery_address" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Alamat Penagihan</label>
                        <textarea name="billing_address" x-model="custForm.billing_address" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg"></textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" x-on:click="customerModalOpen = false" class="px-4 py-2 border border-slate-200 rounded-lg text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit"
                            :disabled="submittingForm"
                            class="px-4 py-2 bg-blue-700 text-white rounded-lg font-semibold hover:bg-blue-800 cursor-pointer disabled:opacity-60 disabled:cursor-wait"
                            x-text="submittingForm ? 'Menyimpan...' : 'Simpan & Evaluasi Pelanggan'">
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL TAMBAH / EDIT USER --}}
    <div x-show="userModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/35 backdrop-blur-xs" x-on:click="userModalOpen = false"></div>
        <div class="relative z-10 w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white border border-slate-200 rounded-2xl shadow-xl">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between sticky top-0 bg-white z-10">
                <div>
                    <span class="text-xs font-semibold text-blue-700">Manajemen Akun Sistem</span>
                    <h3 class="text-base font-bold text-slate-900" x-text="editingUserId ? 'Edit Akun Pengguna' : 'Tambah Akun Pengguna'"></h3>
                </div>
                <button type="button" x-on:click="userModalOpen = false" class="px-3 py-1.5 text-xs font-semibold border border-slate-200 rounded-lg hover:bg-slate-50 cursor-pointer">Tutup</button>
            </div>

            <form method="POST"
                  :action="editingUserId ? '/master/users/' + editingUserId : '{{ route('spk.master.users.store') }}'"
                  x-on:submit.prevent="submitModalForm($event, 'user')"
                  class="p-5 space-y-4 text-xs">
                @csrf
                <template x-if="editingUserId">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div x-show="modalError" x-cloak class="px-3.5 py-2.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium" x-text="modalError"></div>

                <div>
                    <label class="block font-semibold text-slate-800 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" x-model="userForm.name" required placeholder="Misal: Budi Santoso"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                </div>

                <div>
                    <label class="block font-semibold text-slate-800 mb-1">Alamat Email</label>
                    <input type="email" name="email" x-model="userForm.email" required placeholder="nama@perusahaan.com"
                           class="w-full px-3 py-2 font-mono-tabular bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                </div>

                <div>
                    <label class="block font-semibold text-slate-800 mb-1">Role Akses</label>
                    <select name="role" x-model="userForm.role" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                        <option value="admin">Admin (Akses penuh termasuk Master &amp; User)</option>
                        <option value="manager">Manager (Portofolio, History, What-If, Inspector AHP)</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">
                            Password
                            <span x-show="editingUserId" class="font-normal text-slate-500">(Opsional)</span>
                        </label>
                        <input type="password" name="password" x-model="userForm.password"
                               :required="!editingUserId" minlength="8" autocomplete="new-password"
                               placeholder="Minimal 8 karakter"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-800 mb-1">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" x-model="userForm.password_confirmation"
                               :required="!editingUserId || userForm.password.length > 0" minlength="8" autocomplete="new-password"
                               placeholder="Ulangi password"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-blue-600">
                    </div>
                </div>
                <p x-show="editingUserId" class="text-[11px] text-slate-500">
                    Kosongkan kolom password jika tidak ingin mengganti password akun ini.
                </p>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" x-on:click="userModalOpen = false" class="px-4 py-2 border border-slate-200 rounded-lg text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit"
                            :disabled="submittingForm"
                            class="px-4 py-2 bg-blue-700 text-white rounded-lg font-semibold hover:bg-blue-800 cursor-pointer disabled:opacity-60 disabled:cursor-wait"
                            x-text="submittingForm ? 'Menyimpan...' : (editingUserId ? 'Simpan Perubahan User' : 'Buat Akun User')">
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    window.__MASTER_CRITERIA__ = @js($criteriaJsPayload);

    function masterConsole() {
        return {
            criteriaList: window.__MASTER_CRITERIA__ || [],
            thresholdNet30: {{ (float) $thresholds['net_30'] }},
            thresholdNet14: {{ (float) $thresholds['net_14'] }},
            criterionModalOpen: false,
            editingCriterionId: null,
            previewCustomerId: '{{ $sampleCustomers->first()?->id }}',
            previewOutput: null,
            cForm: {
                code: '',
                name: '',
                type: 'benefit',
                rule_type: 'presence_count',
                target_value: '3',
                source_columns: '',
                description: '',
                rule_config_json: '{"score_map":{"0":1,"1":3,"2":5}}',
                rubric_json: '{"5":"Sangat baik","3":"Cukup","1":"Kurang"}',
                sort_order: {{ (int) ($criteria->max('sort_order') ?? 5) + 1 }},
                is_active: true,
            },
            customerModalOpen: false,
            editingCustomerId: null,
            userModalOpen: false,
            editingUserId: null,
            navLoading: false,
            submittingForm: false,
            modalError: null,
            _navAbort: null,
            userForm: {
                name: '',
                email: '',
                role: 'manager',
                password: '',
                password_confirmation: '',
            },
            custForm: {
                customer_code: '',
                customer_name: '',
                business_entity: 'pt',
                customer_type: 'reseller',
                current_payment_term: 'CBD',
                npwp: '',
                nib: '',
                sppkp: '',
                pic: '',
                nik: '',
                img_ktp: '',
                delivery_phone: '',
                email: '',
                delivery_address: '',
                billing_address: '',
            },

            openNewCriterion() {
                this.modalError = null;
                this.editingCriterionId = null;
                this.previewOutput = null;
                this.cForm = {
                    code: 'C' + (this.criteriaList.length + 1),
                    name: '',
                    type: 'benefit',
                    rule_type: 'presence_count',
                    target_value: '3',
                    source_columns: 'email, web, mobile1',
                    description: '',
                    rule_config_json: '{"score_map":{"0":1,"1":2,"2":4,"3":5}}',
                    rubric_json: '{"5":"Lengkap","3":"Sebagian","1":"Kosong"}',
                    sort_order: this.criteriaList.length + 1,
                    is_active: true,
                };
                this.criterionModalOpen = true;
            },

            openEditCriterion(id) {
                const found = this.criteriaList.find(c => c.id === id);
                if (!found) return;
                this.modalError = null;
                this.editingCriterionId = id;
                this.previewOutput = null;
                this.cForm = {
                    code: found.code,
                    name: found.name,
                    type: found.type,
                    rule_type: found.rule_type,
                    target_value: found.target_value ?? '3',
                    source_columns: found.source_columns,
                    description: found.description || '',
                    rule_config_json: found.rule_config_json === '{}' ? '' : found.rule_config_json,
                    rubric_json: found.rubric_json,
                    sort_order: found.sort_order,
                    is_active: found.is_active,
                };
                this.criterionModalOpen = true;
            },

            appendColumn(col) {
                const current = (this.cForm.source_columns || '').split(',').map(s => s.trim()).filter(Boolean);
                if (!current.includes(col)) {
                    current.push(col);
                    this.cForm.source_columns = current.join(', ');
                }
            },

            async runRulePreview() {
                try {
                    const res = await fetch('{{ route('spk.master.criteria.preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        },
                        body: JSON.stringify({
                            customer_id: this.previewCustomerId || null,
                            code: this.cForm.code || 'PREVIEW',
                            name: this.cForm.name || 'Preview',
                            type: this.cForm.type,
                            rule_type: this.cForm.rule_type,
                            source_columns: this.cForm.source_columns,
                            rule_config_json: this.cForm.rule_config_json,
                        }),
                    });
                    if (res.ok) {
                        this.previewOutput = await res.json();
                    }
                } catch (e) {
                    // ignore
                }
            },

            openNewCustomer() {
                this.modalError = null;
                this.editingCustomerId = null;
                this.custForm = {
                    customer_code: '',
                    customer_name: '',
                    business_entity: 'pt',
                    customer_type: 'reseller',
                    current_payment_term: 'CBD',
                    npwp: '',
                    nib: '',
                    sppkp: '',
                    pic: '',
                    nik: '',
                    img_ktp: '',
                    delivery_phone: '',
                    email: '',
                    delivery_address: '',
                    billing_address: '',
                };
                this.customerModalOpen = true;
            },

            openEditCustomer(cust) {
                this.modalError = null;
                this.editingCustomerId = cust.id;
                this.custForm = {
                    customer_code: cust.customer_code || '',
                    customer_name: cust.customer_name || '',
                    business_entity: cust.business_entity || 'pt',
                    customer_type: cust.customer_type || 'reseller',
                    current_payment_term: cust.current_payment_term || 'CBD',
                    npwp: cust.npwp || '',
                    nib: cust.nib || '',
                    sppkp: cust.sppkp || '',
                    pic: cust.pic || '',
                    nik: cust.nik || '',
                    img_ktp: cust.img_ktp || '',
                    delivery_phone: cust.delivery_phone || '',
                    email: cust.email || '',
                    delivery_address: cust.delivery_address || '',
                    billing_address: cust.billing_address || '',
                };
                this.customerModalOpen = true;
            },

            openNewUser() {
                this.modalError = null;
                this.editingUserId = null;
                this.userForm = {
                    name: '',
                    email: '',
                    role: 'manager',
                    password: '',
                    password_confirmation: '',
                };
                this.userModalOpen = true;
            },

            openEditUser(u) {
                this.modalError = null;
                this.editingUserId = u.id;
                this.userForm = {
                    name: u.name || '',
                    email: u.email || '',
                    role: u.role || 'manager',
                    password: '',
                    password_confirmation: '',
                };
                this.userModalOpen = true;
            },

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

                const fresh = result.doc.getElementById('master-live-region');
                const current = document.getElementById('master-live-region');
                if (!fresh || !current) {
                    window.location.href = result.url;
                    return false;
                }

                current.innerHTML = fresh.innerHTML;
                window.spkSyncLayoutSlots(result.doc);

                const stateEl = result.doc.getElementById('master-page-state');
                if (stateEl) {
                    try {
                        const state = JSON.parse(stateEl.textContent);
                        if (Array.isArray(state.criteriaList)) {
                            this.criteriaList = state.criteriaList;
                        }
                        if (typeof state.thresholdNet30 === 'number') {
                            this.thresholdNet30 = state.thresholdNet30;
                        }
                        if (typeof state.thresholdNet14 === 'number') {
                            this.thresholdNet14 = state.thresholdNet14;
                        }
                        if (typeof state.previewCustomerId === 'string') {
                            this.previewCustomerId = state.previewCustomerId;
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

                    if (modalKey === 'criterion') this.criterionModalOpen = false;
                    if (modalKey === 'customer') this.customerModalOpen = false;
                    if (modalKey === 'user') this.userModalOpen = false;
                    this.applyFetchedDoc(result, true);
                } catch {
                    this.modalError = 'Gagal menyimpan perubahan. Silakan coba lagi.';
                } finally {
                    this.submittingForm = false;
                }
            },
        };
    }
</script>
@endsection
