<?php

namespace App\Http\Controllers\Spk;

use App\Http\Controllers\Controller;
use App\Models\AhpSession;
use App\Models\Criterion;
use App\Models\Customer;
use App\Models\CustomerAssessment;
use App\Models\SpkCalculationHistory;
use App\Models\SpkCalculationHistoryItem;
use App\Models\SpkSetting;
use App\Services\Spk\AhpCalculatorService;
use App\Services\Spk\CsvCustomerImporterService;
use App\Services\Spk\SpkAssessmentOrchestratorService;
use App\Services\Spk\SpkHistoryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\SpkCriteriaSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpkDashboardController extends Controller
{
    private const ENTITY_LABELS = [
        5 => 'PT (Perseroan Terbatas)',
        4 => 'CV (Persekutuan Komanditer)',
        3 => 'Koperasi / Yayasan',
        2 => 'PD / Toko / UD',
        1 => 'Individu / Perorangan',
    ];

    private const TOP_LABELS = [
        'NET_30' => 'Net 30 Hari',
        'NET_14' => 'Net 14 Hari',
        'CBD' => 'CBD (Tunai)',
    ];

    private const FRAUD_LABELS = [
        1 => 'Risiko Rendah (1)',
        3 => 'Risiko Sedang (3)',
        5 => 'Risiko Tinggi (5)',
    ];

    private const REPEAT_LABELS = [
        5 => 'Reseller (5)',
        3 => 'Enduser / Lainnya (3)',
    ];

    public function __construct(
        private readonly CsvCustomerImporterService $importer,
        private readonly SpkAssessmentOrchestratorService $orchestrator
    ) {}

    public function index(Request $request): View
    {
        $histories = SpkCalculationHistory::orderByDesc('saved_at')
            ->orderByDesc('id')
            ->get();

        $selectedHistory = $this->resolveSelectedHistory($request);
        $filters = $this->extractFilters($request);

        if ($selectedHistory !== null) {
            $activeSession = $selectedHistory->toSessionViewObject();
            $criteria = $selectedHistory->toCriteriaCollection();
            $thresholds = $selectedHistory->thresholds_snapshot ?? SpkSetting::getTopThresholds();
            $macro = $selectedHistory->macro_summary ?? [];
            $matrices = $selectedHistory->matrices_snapshot ?? ['entity_vs_top' => [], 'type_vs_fraud' => []];

            $query = SpkCalculationHistoryItem::query()
                ->where('history_id', $selectedHistory->id);

            $this->applyHistoryFilters($query, $filters);

            $sortMap = [
                'rank' => 'spk_calculation_history_items.rank',
                'preference_score' => 'spk_calculation_history_items.preference_score',
                'customer_code' => 'spk_calculation_history_items.customer_code',
                'customer_name' => 'spk_calculation_history_items.customer_name',
            ];
            $legacySortCols = [
                'C1' => 'spk_calculation_history_items.c1_score',
                'C2' => 'spk_calculation_history_items.c2_score',
                'C3' => 'spk_calculation_history_items.c3_score',
                'C4' => 'spk_calculation_history_items.c4_score',
                'C5' => 'spk_calculation_history_items.c5_score',
            ];
            foreach ($criteria as $criterion) {
                $cCode = $criterion->code;
                $cKey = strtolower($cCode);
                $sortMap[$cKey] = $legacySortCols[$cCode]
                    ?? DB::raw("CAST(json_extract(spk_calculation_history_items.criteria_scores, '$.\"{$cCode}\"') AS REAL)");
            }

            $sortKey = array_key_exists($filters['sort'], $sortMap) ? $filters['sort'] : 'rank';
            $sortDir = strtolower($filters['dir']) === 'desc' ? 'desc' : 'asc';
            $query->orderBy($sortMap[$sortKey], $sortDir)
                ->orderBy('spk_calculation_history_items.rank', 'asc');

            $perPage = max(10, min(100, (int) $filters['per_page']));
            $assessments = $query->paginate($perPage)->withQueryString();
        } else {
            [$activeSession, $criteria] = $this->ensureInitialized();
            $thresholds = SpkSetting::getTopThresholds();

            $macro = $this->buildMacroOverview($activeSession);
            $matrices = $this->buildCrossTabulationMatrices($activeSession);

            $query = CustomerAssessment::query()
                ->select('customer_assessments.*')
                ->join('customers', 'customers.id', '=', 'customer_assessments.customer_id')
                ->with('customer')
                ->where('customer_assessments.ahp_session_id', $activeSession->id);

            $this->applyLevel1Filters($query, $filters);

            $sortMap = [
                'rank' => 'customer_assessments.rank',
                'preference_score' => 'customer_assessments.preference_score',
                'customer_code' => 'customers.customer_code',
                'customer_name' => 'customers.customer_name',
            ];
            $legacySortCols = [
                'C1' => 'customer_assessments.c1_score',
                'C2' => 'customer_assessments.c2_score',
                'C3' => 'customer_assessments.c3_score',
                'C4' => 'customer_assessments.c4_score',
                'C5' => 'customer_assessments.c5_score',
            ];
            foreach ($criteria as $criterion) {
                $cCode = $criterion->code;
                $cKey = strtolower($cCode);
                $sortMap[$cKey] = $legacySortCols[$cCode]
                    ?? DB::raw("CAST(json_extract(customer_assessments.criteria_scores, '$.\"{$cCode}\"') AS REAL)");
            }

            $sortKey = array_key_exists($filters['sort'], $sortMap) ? $filters['sort'] : 'rank';
            $sortDir = strtolower($filters['dir']) === 'desc' ? 'desc' : 'asc';
            $query->orderBy($sortMap[$sortKey], $sortDir)
                ->orderBy('customer_assessments.rank', 'asc');

            $perPage = max(10, min(100, (int) $filters['per_page']));
            $assessments = $query->paginate($perPage)->withQueryString();
        }

        $activeFilterBreadcrumbs = $this->buildFilterBreadcrumbs($filters, $request);

        return view('spk.dashboard', [
            'activeSession' => $activeSession,
            'criteria' => $criteria,
            'activeCodes' => $criteria->pluck('code')->all(),
            'thresholds' => $thresholds,
            'macro' => $macro,
            'matrices' => $matrices,
            'assessments' => $assessments,
            'filters' => $filters,
            'sortKey' => $sortKey,
            'sortDir' => $sortDir,
            'activeFilterBreadcrumbs' => $activeFilterBreadcrumbs,
            'entityLabels' => self::ENTITY_LABELS,
            'topLabels' => self::TOP_LABELS,
            'fraudLabels' => self::FRAUD_LABELS,
            'repeatLabels' => self::REPEAT_LABELS,
            'histories' => $histories,
            'selectedHistory' => $selectedHistory,
        ]);
    }

    public function storeHistory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        [$activeSession, $criteria] = $this->ensureInitialized();
        $thresholds = SpkSetting::getTopThresholds();
        $macro = $this->buildMacroOverview($activeSession);
        $matrices = $this->buildCrossTabulationMatrices($activeSession);

        try {
            $history = app(SpkHistoryService::class)->captureCurrentSnapshot(
                trim($validated['name']),
                isset($validated['notes']) && trim((string) $validated['notes']) !== '' ? trim((string) $validated['notes']) : null,
                $request->user()?->id,
                $activeSession,
                $criteria,
                $thresholds,
                $macro,
                $matrices
            );
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('spk.dashboard')
                ->withErrors(['history' => $e->getMessage()]);
        }

        return redirect()
            ->route('spk.dashboard')
            ->with('status', sprintf(
                'History "%s" berhasil disimpan (%d pelanggan, CR = %.4f). Pilih dari dropdown History untuk melihatnya kapan saja.',
                $history->name,
                $history->total_customers,
                $history->cr
            ));
    }

    public function destroyHistory(SpkCalculationHistory $history): RedirectResponse
    {
        $name = $history->name;
        app(SpkHistoryService::class)->deleteHistory($history);

        return redirect()
            ->route('spk.dashboard')
            ->with('status', "History \"{$name}\" berhasil dihapus dari database.");
    }

    public function historyDossier(SpkCalculationHistory $history, SpkCalculationHistoryItem $item): JsonResponse
    {
        if ((int) $item->history_id !== (int) $history->id) {
            return response()->json([
                'message' => 'Item history tidak ditemukan pada snapshot yang dipilih.',
            ], 404);
        }

        $activeSession = $history->toSessionViewObject();
        $criteria = $history->toCriteriaCollection();
        $thresholds = $history->thresholds_snapshot ?? SpkSetting::getTopThresholds();
        $totalPopulation = $history->total_customers ?: $history->items()->count();

        return response()->json(
            $this->buildDossierPayload($item->customer, $item, $activeSession, $criteria, $thresholds, $totalPopulation)
        );
    }

    public function dossier(Customer $customer): JsonResponse
    {
        [$activeSession, $criteria] = $this->ensureInitialized();
        $thresholds = SpkSetting::getTopThresholds();

        $assessment = CustomerAssessment::where('customer_id', $customer->id)
            ->where('ahp_session_id', $activeSession->id)
            ->first();

        if (! $assessment) {
            return response()->json([
                'message' => 'Data asesmen untuk pelanggan ini belum tersedia pada sesi AHP aktif.',
            ], 404);
        }

        $totalPopulation = CustomerAssessment::where('ahp_session_id', $activeSession->id)->count();

        return response()->json(
            $this->buildDossierPayload($customer, $assessment, $activeSession, $criteria, $thresholds, $totalPopulation)
        );
    }

    private function buildDossierPayload(
        object $customer,
        object $assessment,
        object $activeSession,
        Collection $criteria,
        array $thresholds,
        int $totalPopulation
    ): array {
        $trace = $assessment->evaluation_trace ?? [];
        $sawTrace = $trace['saw']['formula_trace'] ?? [];
        $sawExtrema = $trace['saw']['extrema'] ?? [];

        $scoreByCode = [];
        $normByCode = [];
        $weightedByCode = [];
        $criteriaDetails = [];

        foreach ($criteria as $criterion) {
            $code = $criterion->code;
            $rawScore = $assessment->getScoreFor($code) ?? 0.0;
            $normVal = $assessment->getNormalizedFor($code);
            $weightedVal = $assessment->getWeightedFor($code);

            $scoreByCode[$code] = $rawScore;
            $normByCode[$code] = $normVal;
            $weightedByCode[$code] = $weightedVal;

            $contribPct = $assessment->preference_score > 0
                ? round(($weightedVal / $assessment->preference_score) * 100, 2)
                : 0.0;

            $criteriaDetails[] = [
                'code' => $code,
                'name' => $criterion->name,
                'type' => $criterion->type,
                'rule_type' => $criterion->rule_type,
                'target_value' => $criterion->target_value,
                'weight' => (float) $criterion->weight,
                'weight_pct' => round((float) $criterion->weight * 100, 2),
                'score' => floor($rawScore) == $rawScore ? (int) $rawScore : $rawScore,
                'normalized' => $normVal,
                'weighted' => $weightedVal,
                'contribution_pct' => $contribPct,
                'rubric' => $criterion->rubric,
                'source_columns' => $criterion->source_columns,
                'rule_trace' => $trace[$code] ?? [],
                'saw_trace' => $sawTrace[$code] ?? [],
                'population_extremum' => $sawExtrema[$code] ?? [],
            ];
        }

        $narrative = $this->buildUnderwritingNarrative($customer, $assessment, $criteriaDetails, $thresholds);

        return [
            'customer' => [
                'id' => $customer->id,
                'customer_code' => $customer->customer_code,
                'customer_name' => $customer->customer_name,
                'type' => $customer->type,
                'company' => $customer->company,
                'business_entity' => $customer->business_entity,
                'business_entity_name' => $customer->business_entity_name,
                'customer_type' => $customer->customer_type,
                'current_payment_term' => $customer->current_payment_term ?: 'Tidak Tercatat',
                'status' => $customer->status,
                'pic' => $customer->pic,
                'nik' => $customer->nik,
                'img_ktp' => $customer->img_ktp,
                'npwp' => $customer->npwp,
                'nib' => $customer->nib,
                'sppkp' => $customer->sppkp,
                'delivery_address' => $customer->delivery_address,
                'billing_address' => $customer->billing_address,
                'delivery_phone' => $customer->delivery_phone,
                'email' => $customer->email,
            ],
            'assessment' => [
                'rank' => $assessment->rank,
                'total_population' => $totalPopulation,
                'preference_score' => (float) $assessment->preference_score,
                'recommended_top' => $assessment->recommended_top,
                'recommended_top_label' => self::TOP_LABELS[$assessment->recommended_top] ?? $assessment->recommended_top,
                'scores' => $scoreByCode,
                'normalized' => $normByCode,
                'weighted' => $weightedByCode,
                'thresholds' => $trace['saw']['thresholds'] ?? $thresholds,
                'ahp_session' => [
                    'id' => $activeSession->id,
                    'name' => $activeSession->name,
                    'cr' => (float) $activeSession->cr,
                ],
            ],
            'criteria_details' => $criteriaDetails,
            'underwriting_narrative' => $narrative,
        ];
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:20480'],
            'sync_default' => ['nullable', 'boolean'],
            'import_mode' => ['nullable', 'in:replace,upsert'],
        ]);

        [$activeSession, $criteria] = $this->ensureInitialized();

        $importMode = (string) $request->input('import_mode', 'replace');
        $replaceExisting = $importMode === 'replace';

        try {
            if ($request->hasFile('csv_file')) {
                $uploaded = $request->file('csv_file');
                $importResult = $this->importer->importFromFile($uploaded->getRealPath(), null, $replaceExisting);
            } else {
                $defaultPath = base_path('Asets/Customer (3).csv');
                $importResult = $this->importer->importFromFile($defaultPath, null, $replaceExisting);
            }
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('spk.dashboard')
                ->withErrors(['csv_file' => $e->getMessage()]);
        }

        $summary = $this->orchestrator->recalculateForActiveSession();
        $modeLabel = $importResult['mode'] === 'replace' ? 'Replace' : 'Upsert';

        return redirect()
            ->route('spk.dashboard')
            ->with('status', sprintf(
                'Impor (%s) selesai: %d baris CSV pada batch %s. Total populasi aktif: %d entitas (%d NET_30, %d NET_14, %d CBD).',
                $modeLabel,
                $importResult['imported_count'],
                $importResult['batch_id'],
                $summary['total'],
                $summary['net_30'],
                $summary['net_14'],
                $summary['cbd']
            ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $selectedHistory = $this->resolveSelectedHistory($request);
        $filters = $this->extractFilters($request);

        if ($selectedHistory !== null) {
            $criteria = $selectedHistory->toCriteriaCollection();
            $query = SpkCalculationHistoryItem::query()
                ->where('history_id', $selectedHistory->id);
            $this->applyHistoryFilters($query, $filters);
            $query->orderBy('rank', 'asc');
            $filename = 'spk-peringkat-kredit-history-' . $selectedHistory->id . '.csv';
        } else {
            [$activeSession, $criteria] = $this->ensureInitialized();
            $query = CustomerAssessment::query()
                ->select('customer_assessments.*')
                ->join('customers', 'customers.id', '=', 'customer_assessments.customer_id')
                ->with('customer')
                ->where('customer_assessments.ahp_session_id', $activeSession->id);

            $this->applyLevel1Filters($query, $filters);
            $query->orderBy('customer_assessments.rank', 'asc');
            $filename = 'spk-peringkat-kredit-ahp-saw.csv';
        }

        return response()->streamDownload(function () use ($query, $criteria): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for clean Excel opening
            fwrite($handle, "\xEF\xBB\xBF");

            $headers = [
                'Rank',
                'Customer Code',
                'Customer Name',
                'Business Entity',
                'Customer Type',
                'Current Payment Term',
            ];
            foreach ($criteria as $criterion) {
                $headers[] = "{$criterion->code} ({$criterion->name})";
            }
            foreach ($criteria as $criterion) {
                $headers[] = "r_{$criterion->code}";
            }
            foreach ($criteria as $criterion) {
                $headers[] = "w*r_{$criterion->code}";
            }
            $headers[] = 'Preference Score (V_i)';
            $headers[] = 'Recommended ToP';

            fputcsv($handle, $headers, ',', '"', '');

            foreach ($query->cursor() as $assessment) {
                $cust = $assessment->customer;
                $row = [
                    $assessment->rank,
                    $cust->customer_code,
                    $cust->customer_name,
                    $cust->business_entity,
                    $cust->customer_type,
                    $cust->current_payment_term,
                ];

                foreach ($criteria as $criterion) {
                    $score = $assessment->getScoreFor($criterion->code);
                    $row[] = $score === null ? '' : (floor($score) == $score ? (int) $score : $score);
                }
                foreach ($criteria as $criterion) {
                    $row[] = number_format($assessment->getNormalizedFor($criterion->code), 6, '.', '');
                }
                foreach ($criteria as $criterion) {
                    $row[] = number_format($assessment->getWeightedFor($criterion->code), 6, '.', '');
                }

                $row[] = number_format((float) $assessment->preference_score, 6, '.', '');
                $row[] = $assessment->recommended_top;

                fputcsv($handle, $row, ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $selectedHistory = $this->resolveSelectedHistory($request);
        $filters = $this->extractFilters($request);
        $activeFilterBreadcrumbs = $this->buildFilterBreadcrumbs($filters, $request);
        $ahpCalculator = app(AhpCalculatorService::class);

        if ($selectedHistory !== null) {
            $activeSession = $selectedHistory->toSessionViewObject();
            $criteria = $selectedHistory->toCriteriaCollection();
            $thresholds = $selectedHistory->thresholds_snapshot ?? SpkSetting::getTopThresholds();
            $macro = $selectedHistory->macro_summary ?? [];
            $matrices = $selectedHistory->matrices_snapshot ?? ['entity_vs_top' => [], 'type_vs_fraud' => []];

            $rawMatrix = $activeSession->raw_matrix_snapshot
                ?: $ahpCalculator->buildReciprocalMatrix($criteria->count(), []);
            $ahpCalculation = $ahpCalculator->calculate($rawMatrix);

            $query = SpkCalculationHistoryItem::query()
                ->where('history_id', $selectedHistory->id);
            $this->applyHistoryFilters($query, $filters);
            $query->orderBy('rank', 'asc');

            $totalFiltered = (clone $query)->count();
            $maxPdfRows = 200;
            $assessments = $query->take($maxPdfRows)->get();

            $allAssessments = SpkCalculationHistoryItem::where('history_id', $selectedHistory->id)->get();
            $pdfFilename = 'laporan-spk-ahp-saw-history-' . $selectedHistory->id . '.pdf';
        } else {
            [$activeSession, $criteria] = $this->ensureInitialized();
            $thresholds = SpkSetting::getTopThresholds();
            $macro = $this->buildMacroOverview($activeSession);
            $matrices = $this->buildCrossTabulationMatrices($activeSession);

            $rawMatrix = $activeSession->raw_matrix_snapshot
                ?: $ahpCalculator->buildReciprocalMatrix($criteria->count(), []);
            $ahpCalculation = $ahpCalculator->calculate($rawMatrix);

            $query = CustomerAssessment::query()
                ->select('customer_assessments.*')
                ->join('customers', 'customers.id', '=', 'customer_assessments.customer_id')
                ->with('customer')
                ->where('customer_assessments.ahp_session_id', $activeSession->id);

            $this->applyLevel1Filters($query, $filters);
            $query->orderBy('customer_assessments.rank', 'asc');

            $totalFiltered = (clone $query)->count();
            $maxPdfRows = 200;
            $assessments = $query->take($maxPdfRows)->get();

            $allAssessments = CustomerAssessment::where('ahp_session_id', $activeSession->id)->get();
            $pdfFilename = 'laporan-spk-ahp-saw-kredit-b2b.pdf';
        }

        // Compute SAW extrema across the active session or selected history population for formula transparency
        $sawExtrema = [];
        foreach ($criteria as $criterion) {
            $scores = $allAssessments
                ->map(fn ($a) => $a->getScoreFor($criterion->code))
                ->filter(fn ($v) => $v !== null);
            $sawExtrema[$criterion->code] = [
                'max' => $scores->isNotEmpty() ? (float) $scores->max() : 0.0,
                'min' => $scores->isNotEmpty() ? (float) $scores->min() : 0.0,
            ];
        }

        $pdf = Pdf::loadView('spk.report-pdf', [
            'activeSession' => $activeSession,
            'criteria' => $criteria,
            'thresholds' => $thresholds,
            'macro' => $macro,
            'matrices' => $matrices,
            'ahpCalculation' => $ahpCalculation,
            'assessments' => $assessments,
            'totalFiltered' => $totalFiltered,
            'maxPdfRows' => $maxPdfRows,
            'sawExtrema' => $sawExtrema,
            'activeFilterBreadcrumbs' => $activeFilterBreadcrumbs,
            'topLabels' => self::TOP_LABELS,
            'generatedAt' => now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
        ])->setPaper('a4', 'portrait');

        return $pdf->download($pdfFilename);
    }

    private function ensureInitialized(): array
    {
        if (Criterion::count() === 0 || ! AhpSession::where('is_active', true)->exists()) {
            app(SpkCriteriaSeeder::class)->run();
        }

        $criteria = Criterion::active()->orderBy('sort_order')->orderBy('id')->get();
        if ($criteria->count() < SpkAssessmentOrchestratorService::MIN_CRITERIA) {
            app(SpkCriteriaSeeder::class)->run();
            $criteria = Criterion::active()->orderBy('sort_order')->orderBy('id')->get();
        }

        $activeSession = AhpSession::where('is_active', true)->firstOrFail();

        return [$activeSession, $criteria];
    }

    private function buildMacroOverview(AhpSession $session): array
    {
        $base = CustomerAssessment::where('ahp_session_id', $session->id);
        $total = (clone $base)->count();

        $stats = (clone $base)
            ->selectRaw('AVG(preference_score) as avg_score, MIN(preference_score) as min_score, MAX(preference_score) as max_score')
            ->first();

        $topCountsRaw = (clone $base)
            ->selectRaw('recommended_top, COUNT(*) as cnt')
            ->groupBy('recommended_top')
            ->pluck('cnt', 'recommended_top')
            ->toArray();

        $net30 = (int) ($topCountsRaw['NET_30'] ?? 0);
        $net14 = (int) ($topCountsRaw['NET_14'] ?? 0);
        $cbd = (int) ($topCountsRaw['CBD'] ?? 0);

        $joined = CustomerAssessment::query()
            ->join('customers', 'customers.id', '=', 'customer_assessments.customer_id')
            ->where('customer_assessments.ahp_session_id', $session->id);

        $upgradeCandidates = (clone $joined)
            ->whereRaw("UPPER(COALESCE(customers.current_payment_term, '')) = 'CBD'")
            ->whereIn('customer_assessments.recommended_top', ['NET_30', 'NET_14'])
            ->count();

        $riskExposures = (clone $joined)
            ->whereRaw("UPPER(COALESCE(customers.current_payment_term, '')) NOT IN ('', 'CBD', '0 DAYS')")
            ->where('customer_assessments.recommended_top', 'CBD')
            ->count();

        $highFraudCount = (clone $base)->where('c5_score', 5)->count();

        return [
            'total' => $total,
            'avg_score' => $total > 0 ? round((float) $stats->avg_score, 4) : 0.0,
            'min_score' => $total > 0 ? round((float) $stats->min_score, 4) : 0.0,
            'max_score' => $total > 0 ? round((float) $stats->max_score, 4) : 0.0,
            'net_30' => $net30,
            'net_14' => $net14,
            'cbd' => $cbd,
            'net_30_pct' => $total > 0 ? round(($net30 / $total) * 100, 1) : 0.0,
            'net_14_pct' => $total > 0 ? round(($net14 / $total) * 100, 1) : 0.0,
            'cbd_pct' => $total > 0 ? round(($cbd / $total) * 100, 1) : 0.0,
            'upgrade_candidates' => $upgradeCandidates,
            'risk_exposures' => $riskExposures,
            'high_fraud_count' => $highFraudCount,
        ];
    }

    private function buildCrossTabulationMatrices(AhpSession $session): array
    {
        $entityRows = CustomerAssessment::where('ahp_session_id', $session->id)
            ->whereNotNull('c1_score')
            ->selectRaw('c1_score, recommended_top, COUNT(*) as cnt')
            ->groupBy('c1_score', 'recommended_top')
            ->get();

        $entityVsTop = [];
        foreach ([5, 4, 3, 2, 1] as $c1) {
            $entityVsTop[$c1] = [
                'label' => self::ENTITY_LABELS[$c1],
                'NET_30' => 0,
                'NET_14' => 0,
                'CBD' => 0,
                'total' => 0,
            ];
        }
        foreach ($entityRows as $row) {
            $c1 = (int) $row->c1_score;
            $top = $row->recommended_top;
            if (isset($entityVsTop[$c1][$top])) {
                $entityVsTop[$c1][$top] = (int) $row->cnt;
                $entityVsTop[$c1]['total'] += (int) $row->cnt;
            }
        }

        $typeRows = CustomerAssessment::where('ahp_session_id', $session->id)
            ->whereNotNull('c4_score')
            ->whereNotNull('c5_score')
            ->selectRaw('c4_score, c5_score, COUNT(*) as cnt')
            ->groupBy('c4_score', 'c5_score')
            ->get();

        $typeVsFraud = [];
        foreach ([5, 3] as $c4) {
            $typeVsFraud[$c4] = [
                'label' => self::REPEAT_LABELS[$c4],
                1 => 0,
                3 => 0,
                5 => 0,
                'total' => 0,
            ];
        }
        foreach ($typeRows as $row) {
            $c4 = (int) $row->c4_score;
            $c5 = (int) $row->c5_score;
            if (isset($typeVsFraud[$c4][$c5])) {
                $typeVsFraud[$c4][$c5] = (int) $row->cnt;
                $typeVsFraud[$c4]['total'] += (int) $row->cnt;
            }
        }

        return [
            'entity_vs_top' => $entityVsTop,
            'type_vs_fraud' => $typeVsFraud,
        ];
    }

    private function extractFilters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'top' => strtoupper(trim((string) $request->query('top', ''))),
            'c1' => $request->query('c1', ''),
            'c2' => $request->query('c2', ''),
            'c3' => $request->query('c3', ''),
            'c4' => $request->query('c4', ''),
            'c5' => $request->query('c5', ''),
            'policy_gap' => trim((string) $request->query('policy_gap', '')),
            'sort' => trim((string) $request->query('sort', 'rank')),
            'dir' => trim((string) $request->query('dir', 'asc')),
            'per_page' => (int) $request->query('per_page', 25),
        ];
    }

    private function applyLevel1Filters($query, array $filters): void
    {
        if ($filters['search'] !== '') {
            $term = '%' . $filters['search'] . '%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('customers.customer_code', 'like', $term)
                    ->orWhere('customers.customer_name', 'like', $term)
                    ->orWhere('customers.business_entity_name', 'like', $term)
                    ->orWhere('customers.pic', 'like', $term)
                    ->orWhere('customers.npwp', 'like', $term)
                    ->orWhere('customers.email', 'like', $term);
            });
        }

        if (in_array($filters['top'], ['NET_30', 'NET_14', 'CBD'], true)) {
            $query->where('customer_assessments.recommended_top', $filters['top']);
        }

        foreach (['c1', 'c2', 'c3', 'c4', 'c5'] as $criterionKey) {
            if ($filters[$criterionKey] !== '' && is_numeric($filters[$criterionKey])) {
                $query->where("customer_assessments.{$criterionKey}_score", (int) $filters[$criterionKey]);
            }
        }

        if ($filters['policy_gap'] === 'upgrade_candidate') {
            $query->whereRaw("UPPER(COALESCE(customers.current_payment_term, '')) = 'CBD'")
                ->whereIn('customer_assessments.recommended_top', ['NET_30', 'NET_14']);
        } elseif ($filters['policy_gap'] === 'risk_exposure') {
            $query->whereRaw("UPPER(COALESCE(customers.current_payment_term, '')) NOT IN ('', 'CBD', '0 DAYS')")
                ->where('customer_assessments.recommended_top', 'CBD');
        }
    }

    private function resolveSelectedHistory(Request $request): ?SpkCalculationHistory
    {
        $historyId = $request->query('history_id');
        if ($historyId === null || $historyId === '' || ! is_numeric($historyId)) {
            return null;
        }

        return SpkCalculationHistory::find((int) $historyId);
    }

    private function applyHistoryFilters($query, array $filters): void
    {
        if ($filters['search'] !== '') {
            $term = '%' . $filters['search'] . '%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('customer_code', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('business_entity_name', 'like', $term)
                    ->orWhere('pic', 'like', $term)
                    ->orWhere('npwp', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        if (in_array($filters['top'], ['NET_30', 'NET_14', 'CBD'], true)) {
            $query->where('recommended_top', $filters['top']);
        }

        foreach (['c1', 'c2', 'c3', 'c4', 'c5'] as $criterionKey) {
            if ($filters[$criterionKey] !== '' && is_numeric($filters[$criterionKey])) {
                $query->where("{$criterionKey}_score", (int) $filters[$criterionKey]);
            }
        }

        if ($filters['policy_gap'] === 'upgrade_candidate') {
            $query->whereRaw("UPPER(COALESCE(current_payment_term, '')) = 'CBD'")
                ->whereIn('recommended_top', ['NET_30', 'NET_14']);
        } elseif ($filters['policy_gap'] === 'risk_exposure') {
            $query->whereRaw("UPPER(COALESCE(current_payment_term, '')) NOT IN ('', 'CBD', '0 DAYS')")
                ->where('recommended_top', 'CBD');
        }
    }

    private function buildFilterBreadcrumbs(array $filters, Request $request): array
    {
        $breadcrumbs = [];
        $allQuery = $request->query();
        unset($allQuery['page']);

        $labels = [
            'search' => fn ($v) => "Pencarian: \"{$v}\"",
            'top' => fn ($v) => 'Rekomendasi: ' . (self::TOP_LABELS[$v] ?? $v),
            'c1' => fn ($v) => 'C1 Badan Usaha: ' . (self::ENTITY_LABELS[(int) $v] ?? $v),
            'c2' => fn ($v) => "C2 Legalitas Skor: {$v}",
            'c3' => fn ($v) => "C3 Identitas PIC Skor: {$v}",
            'c4' => fn ($v) => 'C4 Tipe: ' . (self::REPEAT_LABELS[(int) $v] ?? $v),
            'c5' => fn ($v) => 'C5 Anomali: ' . (self::FRAUD_LABELS[(int) $v] ?? $v),
            'policy_gap' => fn ($v) => $v === 'upgrade_candidate'
                ? 'Audit Gap: Kandidat Upgrade Kredit (Saat ini CBD)'
                : 'Audit Gap: Eksposur Risiko (Kredit Eksisting -> SPK CBD)',
        ];

        foreach ($labels as $key => $formatter) {
            if (($filters[$key] ?? '') !== '') {
                $withoutThis = $allQuery;
                unset($withoutThis[$key]);
                $breadcrumbs[] = [
                    'key' => $key,
                    'label' => $formatter($filters[$key]),
                    'remove_url' => route('spk.dashboard', $withoutThis),
                ];
            }
        }

        return $breadcrumbs;
    }

    private function buildUnderwritingNarrative(
        object $customer,
        object $assessment,
        array $criteriaDetails,
        array $thresholds
    ): array {
        $strengths = [];
        $riskFactors = [];

        foreach ($criteriaDetails as $detail) {
            $ruleText = $detail['rule_trace']['rule_matched'] ?? '';
            if ($detail['normalized'] >= 0.80) {
                $strengths[] = "{$detail['code']} ({$detail['name']}): {$ruleText}";
            } elseif ($detail['normalized'] < 0.60 || ($detail['type'] === 'cost' && $detail['score'] >= 3)) {
                $riskFactors[] = "{$detail['code']} ({$detail['name']}): {$ruleText}";
            }
        }

        $verdictLabel = self::TOP_LABELS[$assessment->recommended_top] ?? $assessment->recommended_top;
        $net30 = (float) ($thresholds['net_30'] ?? 0.80);
        $net14 = (float) ($thresholds['net_14'] ?? 0.60);

        $verdictSummary = match ($assessment->recommended_top) {
            'NET_30' => sprintf(
                'Pelanggan meraih skor preferensi V = %.4f (≥ %.2f), memenuhi ambang batas tertinggi untuk fasilitas kredit %s.',
                $assessment->preference_score,
                $net30,
                $verdictLabel
            ),
            'NET_14' => sprintf(
                'Pelanggan meraih skor preferensi V = %.4f (%.2f – %.2f), layak memperoleh fasilitas kredit bersyarat %s dengan pemantauan dokumen.',
                $assessment->preference_score,
                $net14,
                max(0, $net30 - 0.0001),
                $verdictLabel
            ),
            default => sprintf(
                'Pelanggan meraih skor preferensi V = %.4f (< %.2f), sehingga sistem merekomendasikan pembayaran %s untuk mitigasi risiko gagal bayar.',
                $assessment->preference_score,
                $net14,
                $verdictLabel
            ),
        };

        $currentTerm = strtoupper(trim((string) $customer->current_payment_term));
        if ($currentTerm === 'CBD' && in_array($assessment->recommended_top, ['NET_30', 'NET_14'], true)) {
            $policyComparison = "Kandidat Upgrade: Saat ini tercatat CBD, namun profil matematis layak diberikan {$verdictLabel}.";
        } elseif ($currentTerm !== '' && ! in_array($currentTerm, ['CBD', '0 DAYS'], true) && $assessment->recommended_top === 'CBD') {
            $policyComparison = "Peringatan Eksposur: Saat ini tercatat '{$customer->current_payment_term}', namun skor SPK menuntut peninjauan ulang ke CBD.";
        } else {
            $policyComparison = 'Selaras dengan kebijakan pembayaran historis (' . ($customer->current_payment_term ?: 'Tidak Tercatat') . ').';
        }

        return [
            'verdict_summary' => $verdictSummary,
            'strengths' => $strengths,
            'risk_factors' => $riskFactors,
            'policy_comparison' => $policyComparison,
        ];
    }
}
