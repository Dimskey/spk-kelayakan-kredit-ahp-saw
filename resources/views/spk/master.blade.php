@extends('layouts.app')

@section('title', 'Master & Konfigurasi SPK — SPK Kredit B2B (AHP & SAW)')

@section('header_status')
    <div class="hidden md:flex items-center gap-2 px-2.5 py-1 rounded-sm border border-hairline bg-canvas text-[11px] font-mono-tabular">
        <span class="text-muted">KRITERIA AKTIF:</span>
        <span class="font-semibold text-ink">{{ $activeCriteriaCount }} / {{ $maxCriteria }}</span>
        <span class="text-zinc-300">|</span>
        <span class="text-muted">NET30 &ge;</span>
        <span class="font-semibold text-ink">{{ number_format($thresholds['net_30'], 2) }}</span>
        <span class="text-zinc-300">|</span>
        <span class="text-muted">NET14 &ge;</span>
        <span class="font-semibold text-ink">{{ number_format($thresholds['net_14'], 2) }}</span>
    </div>
@endsection

@section('nav_actions')
    <a href="{{ route('spk.ahp.inspector') }}"
       class="px-2.5 py-1.5 text-xs font-medium rounded-sm border border-hairline bg-surface hover:bg-subtle text-ink transition-colors">
        Buka AHP Inspector ({{ $activeCriteriaCount }}&times;{{ $activeCriteriaCount }})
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

<div x-data="masterConsole()" class="space-y-5">

    @if (session('status'))
        <div class="border border-emerald-300 bg-emerald-50 text-emerald-900 px-3.5 py-2.5 rounded-sm text-xs font-medium flex items-center justify-between">
            <span>{{ session('status') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 font-mono-tabular text-[11px] cursor-pointer">TUTUP</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="border border-rose-300 bg-rose-50 text-rose-900 px-3.5 py-2.5 rounded-sm text-xs font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Page Title & Sub-navigation Tabs --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Pusat Konfigurasi Dinamis — AHP &amp; SAW Engine</p>
            <h1 class="text-lg font-bold tracking-tight text-ink">Master &amp; Konfigurasi SPK</h1>
        </div>

        <div class="inline-flex items-center bg-subtle p-0.5 rounded-sm border border-hairline text-xs">
            <a href="{{ route('spk.master.index', ['tab' => 'criteria']) }}"
               class="px-3 py-1.5 rounded-xs transition-colors {{ $activeTab === 'criteria' ? 'bg-surface text-ink font-semibold border border-hairline' : 'text-muted hover:text-ink border border-transparent' }}">
                1. Master Kriteria ({{ $criteria->count() }})
            </a>
            <a href="{{ route('spk.master.index', ['tab' => 'thresholds']) }}"
               class="px-3 py-1.5 rounded-xs transition-colors {{ $activeTab === 'thresholds' ? 'bg-surface text-ink font-semibold border border-hairline' : 'text-muted hover:text-ink border border-transparent' }}">
                2. Ambang Keputusan (ToP)
            </a>
            <a href="{{ route('spk.master.index', ['tab' => 'customers']) }}"
               class="px-3 py-1.5 rounded-xs transition-colors {{ $activeTab === 'customers' ? 'bg-surface text-ink font-semibold border border-hairline' : 'text-muted hover:text-ink border border-transparent' }}">
                3. Master Pelanggan ({{ number_format($customers->total(), 0, ',', '.') }})
            </a>
        </div>
    </div>

    {{-- TAB 1: MASTER KRITERIA FLEKSIBEL (2-10 KRITERIA, 4 TIPE) --}}
    @if ($activeTab === 'criteria')
        <div class="space-y-4">
            {{-- Criteria Telemetry Strip --}}
            <div class="bg-surface border border-hairline rounded-md grid grid-cols-2 md:grid-cols-4 divide-y md:divide-y-0 md:divide-x divide-hairline">
                <div class="p-3.5">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-muted">Kriteria Aktif (Matriks AHP)</div>
                    <div class="mt-1 text-xl font-semibold font-mono-tabular text-ink">{{ $activeCriteriaCount }} <span class="text-xs font-normal text-muted">/ {{ $minCriteria }}–{{ $maxCriteria }}</span></div>
                </div>
                <div class="p-3.5">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-muted">Komposisi Tipe Aktif</div>
                    <div class="mt-1 text-xs font-mono-tabular text-ink flex flex-wrap gap-1.5">
                        <span>Ben: <strong>{{ $criteria->where('is_active', true)->where('type', 'benefit')->count() }}</strong></span>
                        <span>&bull; Cost: <strong>{{ $criteria->where('is_active', true)->where('type', 'cost')->count() }}</strong></span>
                        <span>&bull; Target: <strong>{{ $criteria->where('is_active', true)->where('type', 'target')->count() }}</strong></span>
                        <span>&bull; Ambang: <strong>{{ $criteria->where('is_active', true)->where('type', 'threshold')->count() }}</strong></span>
                    </div>
                </div>
                <div class="p-3.5">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-muted">Sesi AHP Aktif</div>
                    <div class="mt-1 text-xs font-medium text-ink truncate">{{ $activeSession?->name ?? '-' }}</div>
                    <div class="text-[11px] font-mono-tabular text-muted">CR = {{ number_format((float) ($activeSession?->cr ?? 0), 4) }}</div>
                </div>
                <div class="p-3.5 flex items-center justify-end">
                    <button type="button"
                            x-on:click="openNewCriterion()"
                            class="px-3.5 py-2 bg-zinc-950 text-white text-xs font-semibold rounded-sm hover:bg-zinc-800 transition-colors cursor-pointer">
                        + Tambah Kriteria Baru
                    </button>
                </div>
            </div>

            {{-- Criteria Table --}}
            <section class="bg-surface border border-hairline rounded-md overflow-hidden">
                <div class="px-4 py-2.5 border-b border-hairline bg-subtle/40 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-muted">Daftar Kriteria SPK</span>
                        <h2 class="text-xs font-semibold text-ink">Setiap perubahan otomatis menyinkronkan matriks AHP (N&times;N) dan menghitung ulang peringkat SAW</h2>
                    </div>
                    <form method="POST" action="{{ route('spk.ahp.reset') }}">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 text-[11px] font-medium border border-hairline bg-surface hover:bg-subtle rounded-xs cursor-pointer">
                            Kembalikan 5 Kriteria Baseline
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-hairline bg-canvas text-[10px] uppercase tracking-wider text-muted">
                                <th class="text-left font-semibold px-3.5 py-2.5">Urutan &amp; Kode</th>
                                <th class="text-left font-semibold px-3 py-2.5">Nama &amp; Deskripsi</th>
                                <th class="text-left font-semibold px-3 py-2.5">Tipe Normalisasi</th>
                                <th class="text-left font-semibold px-3 py-2.5">Aturan &amp; Kolom CSV</th>
                                <th class="text-right font-semibold px-3 py-2.5">Bobot AHP</th>
                                <th class="text-center font-semibold px-3 py-2.5">Status</th>
                                <th class="text-right font-semibold px-3.5 py-2.5">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline">
                            @foreach ($criteria as $criterion)
                                <tr class="hover:bg-zinc-50/70 {{ ! $criterion->is_active ? 'opacity-60 bg-canvas/60' : '' }}">
                                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                                        <span class="font-mono-tabular text-[11px] text-muted mr-1.5">#{{ $criterion->sort_order }}</span>
                                        <span class="font-mono-tabular font-semibold px-1.5 py-0.5 bg-subtle border border-hairline rounded-xs text-ink">{{ $criterion->code }}</span>
                                    </td>
                                    <td class="px-3 py-2.5 max-w-[280px]">
                                        <div class="font-semibold text-ink">{{ $criterion->name }}</div>
                                        <div class="text-[11px] text-muted truncate">{{ $criterion->description ?: '-' }}</div>
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap font-mono-tabular">
                                        <span class="px-1.5 py-0.5 text-[10px] uppercase rounded-xs border {{ $criterion->type === 'cost' ? 'status-cbd' : ($criterion->type === 'benefit' ? 'status-net30' : 'status-net14') }}">
                                            {{ $criterion->type }}
                                        </span>
                                        @if (in_array($criterion->type, ['target', 'threshold'], true) && $criterion->target_value !== null)
                                            <span class="ml-1 text-[11px] text-muted">T={{ number_format($criterion->target_value, 2) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <div class="font-mono-tabular text-[11px] text-ink">{{ $criterion->rule_type }}</div>
                                        <div class="font-mono-tabular text-[10px] text-muted truncate max-w-[220px]">
                                            {{ implode(', ', $criterion->source_columns ?? []) }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono-tabular font-semibold text-ink whitespace-nowrap">
                                        {{ $criterion->is_active ? number_format($criterion->weight * 100, 2) . '%' : '0.00%' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                        <form method="POST" action="{{ route('spk.master.criteria.toggle', $criterion) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="px-2 py-0.5 text-[10px] font-mono-tabular rounded-xs cursor-pointer {{ $criterion->is_active ? 'status-net30' : 'border border-hairline bg-canvas text-muted' }}">
                                                {{ $criterion->is_active ? 'AKTIF' : 'NONAKTIF' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right whitespace-nowrap space-x-2">
                                        <button type="button"
                                                x-on:click="openEditCriterion({{ $criterion->id }})"
                                                class="text-[11px] font-medium text-ink hover:underline cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST"
                                              action="{{ route('spk.master.criteria.destroy', $criterion) }}"
                                              onsubmit="return confirm('Hapus kriteria {{ $criterion->code }}?')"
                                              class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-[11px] font-medium text-rose-700 hover:underline cursor-pointer">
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

    {{-- TAB 2: MASTER AMBANG KEPUTUSAN (THRESHOLD TERM OF PAYMENT) --}}
    @if ($activeTab === 'thresholds')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <section class="lg:col-span-7 bg-surface border border-hairline rounded-md overflow-hidden">
                <div class="px-4 py-3 border-b border-hairline bg-subtle/40">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-muted">Kebijakan Klasifikasi ToP</span>
                    <h2 class="text-xs font-semibold text-ink">Konfigurasi Ambang Skor Preferensi SAW (V<sub>i</sub>)</h2>
                </div>

                <form method="POST" action="{{ route('spk.master.thresholds.update') }}" class="p-4 space-y-4 text-xs">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="net_30" class="block font-medium text-ink mb-1.5">Minimal Skor Net 30 Hari (Layak Kredit)</label>
                            <input id="net_30"
                                   type="number"
                                   name="net_30"
                                   step="0.01"
                                   min="0.02"
                                   max="1"
                                   x-model.number="thresholdNet30"
                                   required
                                   class="w-full px-3 py-2 font-mono-tabular bg-canvas border border-hairline rounded-sm focus:outline-none focus:border-zinc-950">
                            <p class="mt-1 text-[11px] text-muted">Default: <span class="font-mono-tabular">0.80</span> (V &ge; ambang masuk NET_30).</p>
                        </div>

                        <div>
                            <label for="net_14" class="block font-medium text-ink mb-1.5">Minimal Skor Net 14 Hari (Bersyarat)</label>
                            <input id="net_14"
                                   type="number"
                                   name="net_14"
                                   step="0.01"
                                   min="0.01"
                                   max="0.99"
                                   x-model.number="thresholdNet14"
                                   required
                                   class="w-full px-3 py-2 font-mono-tabular bg-canvas border border-hairline rounded-sm focus:outline-none focus:border-zinc-950">
                            <p class="mt-1 text-[11px] text-muted">Default: <span class="font-mono-tabular">0.60</span> (harus lebih kecil dari NET_30).</p>
                        </div>
                    </div>

                    <div class="p-3 bg-canvas border border-hairline rounded-sm space-y-1.5">
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-muted">Pratinjau Rentang Klasifikasi</div>
                        <div class="grid grid-cols-3 gap-2 font-mono-tabular text-[11px]">
                            <div class="p-2 bg-surface border border-hairline rounded-xs">
                                <span class="px-1.5 py-0.5 rounded-xs status-net30 text-[10px]">NET_30</span>
                                <div class="mt-1 text-ink">V &ge; <span x-text="Number(thresholdNet30).toFixed(2)"></span></div>
                            </div>
                            <div class="p-2 bg-surface border border-hairline rounded-xs">
                                <span class="px-1.5 py-0.5 rounded-xs status-net14 text-[10px]">NET_14</span>
                                <div class="mt-1 text-ink"><span x-text="Number(thresholdNet14).toFixed(2)"></span> – <span x-text="Math.max(0, Number(thresholdNet30) - 0.0001).toFixed(4)"></span></div>
                            </div>
                            <div class="p-2 bg-surface border border-hairline rounded-xs">
                                <span class="px-1.5 py-0.5 rounded-xs status-cbd text-[10px]">CBD</span>
                                <div class="mt-1 text-ink">V &lt; <span x-text="Number(thresholdNet14).toFixed(2)"></span></div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-hairline">
                        <button type="submit" class="px-4 py-2 bg-zinc-950 text-white font-semibold rounded-sm hover:bg-zinc-800 cursor-pointer">
                            Simpan &amp; Hitung Ulang Pelanggan
                        </button>
                    </div>
                </form>

                <div class="px-4 py-3 border-t border-hairline bg-canvas flex items-center justify-between text-xs">
                    <span class="text-muted">Ingin mengembalikan ke kebijakan awal (0.80 / 0.60)?</span>
                    <form method="POST" action="{{ route('spk.master.thresholds.reset') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 border border-hairline bg-surface hover:bg-subtle rounded-sm font-medium cursor-pointer">
                            Reset Default (0.80 / 0.60)
                        </button>
                    </form>
                </div>
            </section>

            <section class="lg:col-span-5 bg-surface border border-hairline rounded-md p-4 space-y-3 text-xs">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-muted">Catatan Akademik &amp; Bisnis</div>
                <h3 class="text-sm font-bold text-ink">Dampak Pengaturan Threshold</h3>
                <ul class="space-y-2 text-muted list-disc list-inside leading-relaxed">
                    <li><strong class="text-ink">Kebijakan Konservatif (misal 0.85 / 0.65):</strong> Memperketat syarat tempo kredit sehingga lebih banyak pelanggan diarahkan ke <span class="font-mono-tabular">CBD</span> untuk menekan risiko piutang macet.</li>
                    <li><strong class="text-ink">Kebijakan Ekspansif (misal 0.75 / 0.55):</strong> Melonggarkan akses fasilitas <span class="font-mono-tabular">NET_14</span> / <span class="font-mono-tabular">NET_30</span> bagi pelanggan baru guna mendorong volume penjualan B2B.</li>
                    <li>Setiap penyimpanan langsung memperbarui peringkat populasi di Dashboard Level 0–3, narasi Dossier, serta hasil ekspor CSV.</li>
                </ul>
            </section>
        </div>
    @endif

    {{-- TAB 3: MASTER PELANGGAN (ALTERNATIF MANUAL CRUD) --}}
    @if ($activeTab === 'customers')
        <section class="bg-surface border border-hairline rounded-md overflow-hidden">
            <div class="px-4 py-3 border-b border-hairline bg-subtle/40 flex flex-wrap items-center justify-between gap-3">
                <form method="GET" action="{{ route('spk.master.index') }}" class="flex items-center gap-2 flex-1 min-w-[240px]">
                    <input type="hidden" name="tab" value="customers">
                    <input type="text"
                           name="customer_search"
                           value="{{ $customerSearch }}"
                           placeholder="Cari kode, nama pelanggan, PIC, NPWP..."
                           class="flex-1 max-w-md px-3 py-1.5 text-xs bg-surface border border-hairline rounded-sm focus:outline-none focus:border-zinc-950">
                    <button type="submit" class="px-3 py-1.5 bg-zinc-950 text-white text-xs rounded-sm font-medium hover:bg-zinc-800 cursor-pointer">
                        Cari
                    </button>
                </form>

                <button type="button"
                        x-on:click="openNewCustomer()"
                        class="px-3.5 py-1.5 bg-zinc-950 text-white text-xs font-semibold rounded-sm hover:bg-zinc-800 cursor-pointer">
                    + Tambah Pelanggan Manual
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-hairline bg-canvas text-[10px] uppercase tracking-wider text-muted">
                            <th class="text-left font-semibold px-3.5 py-2.5">Kode &amp; Nama</th>
                            <th class="text-left font-semibold px-3 py-2.5">Badan Usaha / Tipe</th>
                            <th class="text-left font-semibold px-3 py-2.5">NPWP / NIB / SPPKP</th>
                            <th class="text-left font-semibold px-3 py-2.5">PIC / Kontak</th>
                            <th class="text-right font-semibold px-3 py-2.5">Rank &amp; Skor SAW</th>
                            <th class="text-right font-semibold px-3.5 py-2.5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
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
                            <tr class="hover:bg-zinc-50/70">
                                <td class="px-3.5 py-2.5">
                                    <div class="font-mono-tabular text-[11px] text-muted">{{ $cust->customer_code }}</div>
                                    <div class="font-semibold text-ink">{{ $cust->customer_name }}</div>
                                </td>
                                <td class="px-3 py-2.5 font-mono-tabular text-[11px]">
                                    <div>{{ strtoupper($cust->business_entity ?: '-') }}</div>
                                    <div class="text-muted">{{ strtoupper($cust->customer_type ?: '-') }}</div>
                                </td>
                                <td class="px-3 py-2.5 font-mono-tabular text-[10px] text-muted">
                                    <div>NPWP: {{ $cust->npwp ?: '-' }}</div>
                                    <div>NIB: {{ $cust->nib ?: '-' }}</div>
                                </td>
                                <td class="px-3 py-2.5 text-[11px]">
                                    <div class="text-ink">{{ $cust->pic ?: '-' }}</div>
                                    <div class="font-mono-tabular text-muted">{{ $cust->delivery_phone ?: '-' }}</div>
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono-tabular whitespace-nowrap">
                                    @if ($assess)
                                        <span class="font-semibold text-ink">#{{ $assess->rank }}</span>
                                        <span class="text-muted ml-1">({{ number_format($assess->preference_score, 4) }})</span>
                                        <span class="ml-1 px-1.5 py-0.5 text-[10px] rounded-xs {{ $assess->recommended_top === 'NET_30' ? 'status-net30' : ($assess->recommended_top === 'NET_14' ? 'status-net14' : 'status-cbd') }}">
                                            {{ $assess->recommended_top }}
                                        </span>
                                    @else
                                        <span class="text-muted">Belum dinilai</span>
                                    @endif
                                </td>
                                <td class="px-3.5 py-2.5 text-right whitespace-nowrap space-x-2">
                                    <button type="button"
                                            x-on:click='openEditCustomer(@json($custJson))'
                                            class="text-[11px] font-medium text-ink hover:underline cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST"
                                          action="{{ route('spk.master.customers.destroy', $cust) }}"
                                          onsubmit="return confirm('Hapus pelanggan {{ $cust->customer_code }}?')"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-[11px] font-medium text-rose-700 hover:underline cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-xs text-muted">Belum ada data pelanggan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-2.5 border-t border-hairline bg-canvas">
                {{ $customers->links() }}
            </div>
        </section>
    @endif

    {{-- MODAL TAMBAH / EDIT KRITERIA --}}
    <div x-show="criterionModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-zinc-950/30" x-on:click="criterionModalOpen = false"></div>
        <div class="relative z-10 w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-surface border border-hairline rounded-md">
            <div class="px-4 py-3 border-b border-hairline flex items-center justify-between sticky top-0 bg-surface z-10">
                <div>
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-muted">Master Kriteria Fleksibel</span>
                    <h3 class="text-sm font-bold text-ink" x-text="editingCriterionId ? 'Edit Kriteria SPK' : 'Tambah Kriteria SPK Baru'"></h3>
                </div>
                <button type="button" x-on:click="criterionModalOpen = false" class="px-2 py-1 text-xs font-mono-tabular border border-hairline rounded-xs hover:bg-subtle cursor-pointer">ESC</button>
            </div>

            <form method="POST"
                  :action="editingCriterionId ? '/master/criteria/' + editingCriterionId : '{{ route('spk.master.criteria.store') }}'"
                  class="p-4 space-y-4 text-xs">
                @csrf
                <template x-if="editingCriterionId">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-medium text-ink mb-1">Kode Kriteria</label>
                        <input type="text" name="code" x-model="cForm.code" required placeholder="Misal: C6"
                               class="w-full px-2.5 py-1.5 font-mono-tabular uppercase bg-canvas border border-hairline rounded-sm focus:outline-none focus:border-zinc-950">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-medium text-ink mb-1">Nama Kriteria</label>
                        <input type="text" name="name" x-model="cForm.name" required placeholder="Misal: Kelengkapan Kontak Digital"
                               class="w-full px-2.5 py-1.5 bg-canvas border border-hairline rounded-sm focus:outline-none focus:border-zinc-950">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-medium text-ink mb-1">Tipe Normalisasi</label>
                        <select name="type" x-model="cForm.type" class="w-full px-2.5 py-1.5 bg-canvas border border-hairline rounded-sm focus:outline-none focus:border-zinc-950">
                            <option value="benefit">benefit (x / max)</option>
                            <option value="cost">cost (min / x)</option>
                            <option value="target">target (Ideal Point T)</option>
                            <option value="threshold">threshold (Ambang T Pass/Fail)</option>
                        </select>
                    </div>
                    <div x-show="cForm.type === 'target' || cForm.type === 'threshold'">
                        <label class="block font-medium text-ink mb-1">Nilai Target (T)</label>
                        <input type="number" step="0.01" min="0" name="target_value" x-model="cForm.target_value"
                               :required="cForm.type === 'target' || cForm.type === 'threshold'"
                               class="w-full px-2.5 py-1.5 font-mono-tabular bg-canvas border border-hairline rounded-sm focus:outline-none focus:border-zinc-950">
                    </div>
                    <div>
                        <label class="block font-medium text-ink mb-1">Urutan Tampil</label>
                        <input type="number" min="1" max="99" name="sort_order" x-model="cForm.sort_order"
                               class="w-full px-2.5 py-1.5 font-mono-tabular bg-canvas border border-hairline rounded-sm focus:outline-none focus:border-zinc-950">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-ink mb-1">Mesin Aturan Skoring</label>
                        <select name="rule_type" x-model="cForm.rule_type" class="w-full px-2.5 py-1.5 bg-canvas border border-hairline rounded-sm focus:outline-none focus:border-zinc-950">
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
                        <label class="block font-medium text-ink mb-1">Kolom Sumber CSV (pisahkan koma)</label>
                        <input type="text" name="source_columns" x-model="cForm.source_columns" required
                               placeholder="Misal: email, web, mobile1"
                               class="w-full px-2.5 py-1.5 font-mono-tabular bg-canvas border border-hairline rounded-sm focus:outline-none focus:border-zinc-950">
                        <div class="mt-1 flex flex-wrap gap-1">
                            @foreach (array_slice($availableColumns, 0, 10) as $colName)
                                <button type="button"
                                        x-on:click="appendColumn('{{ $colName }}')"
                                        class="px-1.5 py-0.5 text-[10px] font-mono-tabular bg-subtle border border-hairline rounded-xs hover:bg-zinc-200 cursor-pointer">
                                    +{{ $colName }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block font-medium text-ink mb-1">Deskripsi</label>
                    <input type="text" name="description" x-model="cForm.description"
                           class="w-full px-2.5 py-1.5 bg-canvas border border-hairline rounded-sm focus:outline-none focus:border-zinc-950">
                </div>

                <div>
                    <label class="block font-medium text-ink mb-1">Konfigurasi Aturan JSON (<span class="font-mono-tabular">rule_config</span>)</label>
                    <textarea name="rule_config_json" x-model="cForm.rule_config_json" rows="4"
                              placeholder='Contoh keyword_map: {"mappings":[{"keyword":"Active","score":5}],"default_score":1}'
                              class="w-full px-2.5 py-1.5 font-mono-tabular text-[11px] bg-canvas border border-hairline rounded-sm focus:outline-none focus:border-zinc-950"></textarea>
                    <p class="mt-1 text-[10px] text-muted">
                        <strong>presence_count:</strong> <code>{"score_map":{"0":1,"1":3,"2":5}}</code> &bull;
                        <strong>keyword_map:</strong> <code>{"mappings":[{"keyword":"Active","score":5}],"default_score":1}</code> &bull;
                        <strong>numeric_range:</strong> <code>{"ranges":[{"min":10,"max":100,"score":5}],"use_raw_numeric":false}</code>
                    </p>
                </div>

                <div>
                    <label class="block font-medium text-ink mb-1">Rubrik Penilaian JSON</label>
                    <textarea name="rubric_json" x-model="cForm.rubric_json" rows="3"
                              class="w-full px-2.5 py-1.5 font-mono-tabular text-[11px] bg-canvas border border-hairline rounded-sm focus:outline-none focus:border-zinc-950"></textarea>
                </div>

                <div class="p-3 bg-canvas border border-hairline rounded-sm space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-muted">Simulasi Uji Aturan pada Sampel Pelanggan</span>
                        <div class="flex items-center gap-2">
                            <select x-model="previewCustomerId" class="px-2 py-1 text-[11px] bg-surface border border-hairline rounded-xs">
                                @foreach ($sampleCustomers as $sample)
                                    <option value="{{ $sample->id }}">{{ $sample->customer_code }} — {{ Str::limit($sample->customer_name, 22) }}</option>
                                @endforeach
                            </select>
                            <button type="button" x-on:click="runRulePreview()" class="px-2.5 py-1 bg-surface border border-hairline rounded-xs text-[11px] font-medium hover:bg-subtle cursor-pointer">
                                Uji Aturan
                            </button>
                        </div>
                    </div>
                    <div x-show="previewOutput" x-cloak class="text-[11px] font-mono-tabular text-ink bg-surface border border-hairline rounded-xs p-2">
                        Skor Hasil: <strong x-text="previewOutput?.score"></strong> &mdash; <span x-text="previewOutput?.trace?.rule_matched"></span>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-ink cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="cForm.is_active" class="rounded-xs border-zinc-300 text-zinc-950 focus:ring-0">
                    <span>Aktifkan kriteria ini dalam matriks AHP &amp; perankingan SAW</span>
                </label>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-hairline">
                    <button type="button" x-on:click="criterionModalOpen = false" class="px-3 py-1.5 border border-hairline rounded-sm text-muted hover:text-ink cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-1.5 bg-zinc-950 text-white rounded-sm font-semibold hover:bg-zinc-800 cursor-pointer">
                        Simpan &amp; Sinkronkan SPK
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL TAMBAH / EDIT PELANGGAN MANUAL --}}
    <div x-show="customerModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-zinc-950/30" x-on:click="customerModalOpen = false"></div>
        <div class="relative z-10 w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-surface border border-hairline rounded-md">
            <div class="px-4 py-3 border-b border-hairline flex items-center justify-between sticky top-0 bg-surface z-10">
                <div>
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-muted">Master Pelanggan (Alternatif)</span>
                    <h3 class="text-sm font-bold text-ink" x-text="editingCustomerId ? 'Edit Pelanggan' : 'Tambah Pelanggan Baru Manual'"></h3>
                </div>
                <button type="button" x-on:click="customerModalOpen = false" class="px-2 py-1 text-xs font-mono-tabular border border-hairline rounded-xs hover:bg-subtle cursor-pointer">ESC</button>
            </div>

            <form method="POST"
                  :action="editingCustomerId ? '/master/customers/' + editingCustomerId : '{{ route('spk.master.customers.store') }}'"
                  class="p-4 space-y-3 text-xs">
                @csrf
                <template x-if="editingCustomerId">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-medium text-ink mb-1">Kode Pelanggan *</label>
                        <input type="text" name="customer_code" x-model="custForm.customer_code" required placeholder="C-9901"
                               class="w-full px-2.5 py-1.5 font-mono-tabular bg-canvas border border-hairline rounded-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-medium text-ink mb-1">Nama Perusahaan / Pelanggan *</label>
                        <input type="text" name="customer_name" x-model="custForm.customer_name" required
                               class="w-full px-2.5 py-1.5 bg-canvas border border-hairline rounded-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-medium text-ink mb-1">Badan Usaha</label>
                        <select name="business_entity" x-model="custForm.business_entity" class="w-full px-2.5 py-1.5 bg-canvas border border-hairline rounded-sm">
                            <option value="pt">PT</option>
                            <option value="cv">CV</option>
                            <option value="koperasi">Koperasi</option>
                            <option value="yayasan">Yayasan</option>
                            <option value="toko">Toko / UD</option>
                            <option value="individu">Individu</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-ink mb-1">Tipe Pelanggan</label>
                        <select name="customer_type" x-model="custForm.customer_type" class="w-full px-2.5 py-1.5 bg-canvas border border-hairline rounded-sm">
                            <option value="reseller">reseller</option>
                            <option value="enduser">enduser</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-ink mb-1">Term Eksisting</label>
                        <input type="text" name="current_payment_term" x-model="custForm.current_payment_term" placeholder="CBD / 14 Days / 30 Days"
                               class="w-full px-2.5 py-1.5 bg-canvas border border-hairline rounded-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-medium text-ink mb-1">NPWP</label>
                        <input type="text" name="npwp" x-model="custForm.npwp" class="w-full px-2.5 py-1.5 font-mono-tabular bg-canvas border border-hairline rounded-sm">
                    </div>
                    <div>
                        <label class="block font-medium text-ink mb-1">NIB</label>
                        <input type="text" name="nib" x-model="custForm.nib" class="w-full px-2.5 py-1.5 font-mono-tabular bg-canvas border border-hairline rounded-sm">
                    </div>
                    <div>
                        <label class="block font-medium text-ink mb-1">SPPKP</label>
                        <input type="text" name="sppkp" x-model="custForm.sppkp" class="w-full px-2.5 py-1.5 font-mono-tabular bg-canvas border border-hairline rounded-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-medium text-ink mb-1">Nama PIC</label>
                        <input type="text" name="pic" x-model="custForm.pic" class="w-full px-2.5 py-1.5 bg-canvas border border-hairline rounded-sm">
                    </div>
                    <div>
                        <label class="block font-medium text-ink mb-1">NIK PIC</label>
                        <input type="text" name="nik" x-model="custForm.nik" class="w-full px-2.5 py-1.5 font-mono-tabular bg-canvas border border-hairline rounded-sm">
                    </div>
                    <div>
                        <label class="block font-medium text-ink mb-1">URL Dokumen KTP</label>
                        <input type="text" name="img_ktp" x-model="custForm.img_ktp" class="w-full px-2.5 py-1.5 font-mono-tabular bg-canvas border border-hairline rounded-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-ink mb-1">Telepon Pengiriman</label>
                        <input type="text" name="delivery_phone" x-model="custForm.delivery_phone" class="w-full px-2.5 py-1.5 font-mono-tabular bg-canvas border border-hairline rounded-sm">
                    </div>
                    <div>
                        <label class="block font-medium text-ink mb-1">Email</label>
                        <input type="email" name="email" x-model="custForm.email" class="w-full px-2.5 py-1.5 bg-canvas border border-hairline rounded-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-ink mb-1">Alamat Pengiriman (DELIVERY ADDRESS)</label>
                        <textarea name="delivery_address" x-model="custForm.delivery_address" rows="2" class="w-full px-2.5 py-1.5 bg-canvas border border-hairline rounded-sm"></textarea>
                    </div>
                    <div>
                        <label class="block font-medium text-ink mb-1">Alamat Penagihan (billingAddress)</label>
                        <textarea name="billing_address" x-model="custForm.billing_address" rows="2" class="w-full px-2.5 py-1.5 bg-canvas border border-hairline rounded-sm"></textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-hairline">
                    <button type="button" x-on:click="customerModalOpen = false" class="px-3 py-1.5 border border-hairline rounded-sm text-muted hover:text-ink cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-1.5 bg-zinc-950 text-white rounded-sm font-semibold hover:bg-zinc-800 cursor-pointer">
                        Simpan &amp; Evaluasi Pelanggan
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
        };
    }
</script>
@endsection
